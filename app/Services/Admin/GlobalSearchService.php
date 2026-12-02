<?php

namespace App\Services\Admin;

use App\Models\Lager;
use App\Models\Material;
use App\Models\MaterialType;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class GlobalSearchService
{
    private const MODULES = [
        'projects' => 'projects',
        'users' => 'teams',
        'materials' => 'tablar',
    ];

    private const PAGE_SIZE = 20;

    /**
     * Build the data needed by either the full-results page or the navbar dropdown.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function search(array $input, User $user, bool $suggestionsOnly = false): array
    {
        $rawQuery = trim((string) ($input['q'] ?? $input['keyword'] ?? ''));
        $requestedType = $suggestionsOnly
            ? (string) ($input['scope'] ?? $input['type'] ?? 'all')
            : (string) ($input['type'] ?? 'all');

        [$query, $prefixType] = $this->parsePrefix($rawQuery);
        $activeType = $prefixType ?? $requestedType;
        $activeType = in_array($activeType, ['all', 'projects', 'users', 'materials'], true)
            ? $activeType
            : 'all';

        $availableTypes = $this->availableTypes($user);
        $counts = ['all' => 0, 'projects' => 0, 'users' => 0, 'materials' => 0];
        $results = ['projects' => [], 'users' => [], 'materials' => []];
        $paginator = null;
        $queries = [];

        foreach ($availableTypes as $type) {
            $typeFilters = $this->filtersForType($input, $type);
            $queries[$type] = $this->makeQuery($type, $query, $typeFilters);
            $counts[$type] = (clone $queries[$type])->count();
        }

        $resultTypes = $activeType === 'all' ? $availableTypes : [$activeType];

        foreach ($resultTypes as $type) {
            if (! isset($queries[$type])) {
                continue;
            }

            $ordered = $this->orderQuery(clone $queries[$type], $type, $query, $input['sort'] ?? 'relevance');

            if ($suggestionsOnly) {
                $results[$type] = $this->presentResults($ordered->limit(5)->get(), $type, $query, $user);

                continue;
            }

            if ($activeType === 'all') {
                $results[$type] = $this->presentResults($ordered->limit(5)->get(), $type, $query, $user);

                continue;
            }

            $paginator = $ordered->paginate(self::PAGE_SIZE)->withQueryString();
            $results[$type] = $this->presentResults(
                collect($paginator->items()),
                $type,
                $query,
                $user
            );
        }

        $counts['all'] = array_sum(array_intersect_key($counts, array_flip($availableTypes)));
        $total = $activeType === 'all' ? $counts['all'] : ($counts[$activeType] ?? 0);
        $hasResults = $total > 0;

        return [
            'keyword' => $rawQuery,
            'query' => $query,
            'activeType' => $activeType,
            'counts' => $counts,
            'results' => $results,
            'paginator' => $paginator,
            'filterOptions' => $suggestionsOnly ? [] : $this->filterOptions($activeType, $availableTypes),
            'filters' => $input,
            'sort' => $input['sort'] ?? 'relevance',
            'availableTypes' => $availableTypes,
            'hasResults' => $hasResults,
            'spellingHints' => $suggestionsOnly || $hasResults || $query === ''
                ? []
                : $this->spellingHints($query, $availableTypes),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{string, ?string}
     */
    private function parsePrefix(string $input): array
    {
        if (preg_match('/^([pum]):\s*(.*)$/iu', $input, $matches) !== 1) {
            return [$input, null];
        }

        $type = match (mb_strtolower($matches[1])) {
            'p' => 'projects',
            'u' => 'users',
            'm' => 'materials',
        };

        return [trim($matches[2]), $type];
    }

    /**
     * @return list<string>
     */
    private function availableTypes(User $user): array
    {
        return collect(self::MODULES)
            ->filter(fn (string $module) => config("modules.{$module}") && $user->canAccessModule($module, 'read'))
            ->keys()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function filtersForType(array $input, string $type): array
    {
        $keys = match ($type) {
            'projects' => ['project_status_id', 'date_from', 'date_to', 'assignee_id', 'has_positions', 'has_bauteile'],
            'users' => ['user_type', 'role_id', 'company', 'department', 'date_from', 'date_to'],
            'materials' => [
                'material_status', 'date_from', 'date_to', 'lager_id', 'material_type_id',
                'supplier_id', 'quantity_min', 'quantity_max', 'is_active',
            ],
            default => [],
        };

        return array_intersect_key($input, array_flip($keys));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function makeQuery(string $type, string $searchTerm, array $filters): Builder
    {
        $query = match ($type) {
            'projects' => $this->projectQuery($searchTerm),
            'users' => $this->userQuery($searchTerm),
            'materials' => $this->materialQuery($searchTerm),
        };

        $this->applyDateFilters($query, $filters);

        if ($type === 'projects') {
            if (isset($filters['project_status_id'])) {
                $query->where('project_status_id', (int) $filters['project_status_id']);
            }

            if (isset($filters['assignee_id'])) {
                $query->whereHas('workflowProject', fn (Builder $workflow) => $workflow
                    ->where('current_assignee_id', $filters['assignee_id']));
            }

            $this->applyPresenceFilter($query, 'positions', $filters['has_positions'] ?? null);
            $this->applyPresenceFilter($query, 'bauteile', $filters['has_bauteile'] ?? null);
        }

        if ($type === 'users') {
            if (isset($filters['user_type'])) {
                $this->applyUserTypeFilter($query, $filters['user_type']);
            }

            if (isset($filters['role_id'])) {
                $query->where('role_id', $filters['role_id']);
            }

            if (isset($filters['company'])) {
                $query->where('company', $filters['company']);
            }

            if (isset($filters['department'])) {
                $query->where('department', 'like', $this->likePattern($filters['department']));
            }
        }

        if ($type === 'materials') {
            foreach (['lager_id', 'material_type_id', 'is_active'] as $column) {
                if (isset($filters[$column])) {
                    $query->where($column, $filters[$column]);
                }
            }

            if (isset($filters['material_status'])) {
                $query->where('order_status', $filters['material_status']);
            }

            if (isset($filters['quantity_min'])) {
                $query->where('quantity', '>=', $filters['quantity_min']);
            }

            if (isset($filters['quantity_max'])) {
                $query->where('quantity', '<=', $filters['quantity_max']);
            }

            if (isset($filters['supplier_id'])) {
                $query->whereHas('suppliers', fn (Builder $suppliers) => $suppliers
                    ->where('suppliers.id', $filters['supplier_id']));
            }
        }

        return $query;
    }

    private function projectQuery(string $term): Builder
    {
        $query = Project::query()->with([
            'status',
            'positions.projectService',
            'bauteile',
            'processes',
            'workflowProject.currentAssignee',
        ]);

        if ($term === '') {
            return $query;
        }

        $like = $this->likePattern($term);

        return $query->where(function (Builder $projects) use ($like) {
            $projects->where('project_name', 'like', $like)
                ->orWhere('auftragsnummer_zt', 'like', $like)
                ->orWhere('auftragsnummer_zf', 'like', $like)
                ->orWhereHas('status', fn (Builder $status) => $status->where('name', 'like', $like))
                ->orWhereHas('processes', fn (Builder $processes) => $processes->where('name', 'like', $like))
                ->orWhereHas('positions', fn (Builder $positions) => $positions
                    ->where('name', 'like', $like)
                    ->orWhereHas('projectService', fn (Builder $services) => $services->where('name', 'like', $like)))
                ->orWhereHas('bauteile', fn (Builder $bauteile) => $bauteile->where('name', 'like', $like));
        });
    }

    private function userQuery(string $term): Builder
    {
        $query = User::query()->with('role');

        if ($term === '') {
            return $query;
        }

        $like = $this->likePattern($term);

        return $query->where(function (Builder $users) use ($like) {
            $users->where('name', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    private function materialQuery(string $term): Builder
    {
        $query = Material::query()->with(['materialType', 'shelf', 'lager', 'suppliers']);

        if ($term === '') {
            return $query;
        }

        $like = $this->likePattern($term);

        return $query->where(function (Builder $materials) use ($like) {
            $materials->where('name', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('materialType', fn (Builder $types) => $types->where('name', 'like', $like))
                ->orWhereHas('shelf', fn (Builder $shelves) => $shelves
                    ->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like))
                ->orWhereHas('lager', fn (Builder $lagers) => $lagers->where('name', 'like', $like))
                ->orWhereHas('suppliers', fn (Builder $suppliers) => $suppliers
                    ->where('name', 'like', $like)
                    ->orWhere('company', 'like', $like));
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyDateFilters(Builder $query, array $filters): void
    {
        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
    }

    private function applyPresenceFilter(Builder $query, string $relation, ?string $value): void
    {
        if ($value === 'yes') {
            $query->whereHas($relation);
        } elseif ($value === 'no') {
            $query->whereDoesntHave($relation);
        }
    }

    private function applyUserTypeFilter(Builder $query, string $type): void
    {
        if ($type === 'admin') {
            $query->where(function (Builder $users) {
                $users->where('role', 'admin')
                    ->orWhereHas('role', fn (Builder $role) => $role->where('is_admin', true));
            });

            return;
        }

        $query->where(function (Builder $users) {
            $users->whereNull('role')->orWhere('role', '!=', 'admin');
        })->whereDoesntHave('role', fn (Builder $role) => $role->where('is_admin', true));
    }

    private function orderQuery(Builder $query, string $type, string $term, string $sort): Builder
    {
        if ($sort === 'newest' || $term === '') {
            return $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $like = $this->likePattern($term);

        $ordering = match ($type) {
            'projects' => [
                'CASE WHEN auftragsnummer_zt = ? OR auftragsnummer_zf = ? THEN 0 WHEN project_name = ? THEN 1 WHEN project_name LIKE ? OR auftragsnummer_zt LIKE ? OR auftragsnummer_zf LIKE ? THEN 2 ELSE 3 END',
                [$term, $term, $term, $like, $like, $like],
            ],
            'users' => [
                'CASE WHEN email = ? THEN 0 WHEN name = ? THEN 1 WHEN email LIKE ? OR name LIKE ? THEN 2 ELSE 3 END',
                [$term, $term, $like, $like],
            ],
            default => [
                'CASE WHEN code = ? THEN 0 WHEN name = ? THEN 1 WHEN code LIKE ? OR name LIKE ? THEN 2 ELSE 3 END',
                [$term, $term, $like, $like],
            ],
        };

        return $query->orderByRaw($ordering[0], $ordering[1])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @param  Collection<int, mixed>  $models
     * @return list<array<string, mixed>>
     */
    private function presentResults(Collection $models, string $type, string $term, User $user): array
    {
        return $models
            ->map(fn ($model) => $this->presentResult($model, $type, $term, $user))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function presentResult(Project|User|Material $model, string $type, string $term, User $user): array
    {
        [$fields, $subtitle] = match ($type) {
            'projects' => $this->projectFields($model),
            'users' => $this->userFields($model),
            default => $this->materialFields($model),
        };

        return [
            'id' => $model->getKey(),
            'type' => $type,
            'type_label' => __("search.types.{$type}"),
            'title' => $this->resultTitle($model, $type),
            'subtitle' => $subtitle,
            'snippet' => $this->findSnippet($fields, $term),
            'created_at' => $model->created_at,
            'open_url' => $this->openUrl($model, $type),
            'edit_url' => $this->editUrl($model, $type, $user),
        ];
    }

    private function resultTitle(Project|User|Material $model, string $type): string
    {
        return match ($type) {
            'projects' => (string) $model->project_name,
            'users' => (string) $model->name,
            default => (string) $model->name,
        };
    }

    /**
     * @return array{array<int, string|null>, string}
     */
    private function projectFields(Project|User|Material $model): array
    {
        $fields = [
            $model->project_name,
            $model->auftragsnummer_zt,
            $model->auftragsnummer_zf,
            $model->status?->name,
        ];

        foreach ($model->processes as $process) {
            $fields[] = $process->name;
        }

        foreach ($model->positions as $position) {
            $fields[] = $position->name;
            $fields[] = $position->projectService?->name;
        }

        foreach ($model->bauteile as $bauteil) {
            $fields[] = $bauteil->name;
        }

        $orderNumbers = collect([$model->auftragsnummer_zt, $model->auftragsnummer_zf])
            ->filter()
            ->implode(' / ');
        $subtitle = collect([$orderNumbers, $model->status?->name])
            ->filter()
            ->implode(' · ');

        return [$fields, $subtitle];
    }

    /**
     * @return array{array<int, string|null>, string}
     */
    private function userFields(Project|User|Material $model): array
    {
        $role = $model->getRelationValue('role');
        $fields = [
            $model->name,
            $model->email,
            $model->department,
            $model->company,
            $model->role,
            $role?->name,
            $role?->label,
        ];
        $subtitle = collect([$model->email, $model->company, $model->department])
            ->filter()
            ->implode(' · ');

        return [$fields, $subtitle];
    }

    /**
     * @return array{array<int, string|null>, string}
     */
    private function materialFields(Project|User|Material $model): array
    {
        $fields = [
            $model->name,
            $model->code,
            $model->description,
            $model->materialType?->name,
            $model->shelf?->name,
            $model->shelf?->code,
            $model->lager?->name,
        ];

        foreach ($model->suppliers as $supplier) {
            $fields[] = $supplier->name;
            $fields[] = $supplier->company;
        }

        $subtitle = collect([
            $model->code,
            $model->materialType?->name,
            $model->lager?->name,
            $model->shelf?->name,
        ])->filter()->implode(' · ');

        return [$fields, $subtitle];
    }

    /**
     * @param  array<int, string|null>  $fields
     */
    private function findSnippet(array $fields, string $term): ?string
    {
        if ($term === '') {
            return null;
        }

        foreach ($fields as $field) {
            if (! is_string($field) || mb_stripos($field, $term) === false) {
                continue;
            }

            $position = mb_stripos($field, $term);
            $start = max(0, $position - 35);
            $snippet = mb_substr($field, $start, 120);

            return ($start > 0 ? '…' : '').$snippet.(mb_strlen($field) > $start + 120 ? '…' : '');
        }

        return null;
    }

    private function openUrl(Project|User|Material $model, string $type): ?string
    {
        $route = match ($type) {
            'projects' => ['admin.projects.show', ['project' => $model]],
            'users' => ['admin.users.profile', ['user' => $model]],
            default => $model->lager_id
                ? ['admin.tablar.show', ['lager_id' => $model->lager_id, 'id' => $model->id]]
                : null,
        };

        return $this->makeUrl($route);
    }

    private function editUrl(Project|User|Material $model, string $type, User $user): ?string
    {
        $module = self::MODULES[$type];
        if (! $user->canWriteModule($module)) {
            return null;
        }

        $route = match ($type) {
            'projects' => ['admin.projects.edit', ['project' => $model]],
            'users' => ['admin.users.edit', ['user' => $model]],
            default => $model->lager_id
                ? ['admin.tablar.index', [
                    'lager_id' => $model->lager_id,
                    'name' => $model->name,
                    'id' => $model->id,
                    'page' => 1,
                    'edit_material' => $model->id,
                    'highlight' => $model->id,
                ]]
                : null,
        };

        $url = $this->makeUrl($route);

        if ($type === 'materials' && $url !== null) {
            return $url.'#material-'.$model->id;
        }

        return $url;
    }

    /**
     * @param  array{string, array<string, mixed>}|null  $route
     */
    private function makeUrl(?array $route): ?string
    {
        if ($route === null || ! Route::has($route[0])) {
            return null;
        }

        return route($route[0], $route[1]);
    }

    private function likePattern(string $value): string
    {
        return '%'.addcslashes($value, '\\%_').'%';
    }

    /**
     * @param  list<string>  $availableTypes
     * @return array<string, mixed>
     */
    private function filterOptions(string $activeType, array $availableTypes): array
    {
        $options = [];

        if ($activeType === 'all' || $activeType === 'projects') {
            if (in_array('projects', $availableTypes, true)) {
                $options['projects'] = [
                    'statuses' => ProjectStatus::query()->orderBy('name')->get(['id', 'name']),
                    'assignees' => User::query()
                        ->whereHas('assignedWorkflowProjects')
                        ->orderBy('name')
                        ->get(['id', 'name']),
                ];
            }
        }

        if ($activeType === 'all' || $activeType === 'users') {
            if (in_array('users', $availableTypes, true)) {
                $options['users'] = [
                    'roles' => Role::query()->orderBy('label')->get(['id', 'name', 'label', 'is_admin']),
                    'companies' => User::query()->whereNotNull('company')->distinct()->orderBy('company')->pluck('company'),
                    'departments' => User::query()->whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
                ];
            }
        }

        if ($activeType === 'all' || $activeType === 'materials') {
            if (in_array('materials', $availableTypes, true)) {
                $options['materials'] = [
                    'lagers' => Lager::query()->orderBy('name')->get(['id', 'name']),
                    'materialTypes' => MaterialType::query()->orderBy('name')->get(['id', 'name']),
                    'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
                    'statuses' => Material::query()
                        ->whereNotNull('order_status')
                        ->distinct()
                        ->orderBy('order_status')
                        ->pluck('order_status'),
                ];
            }
        }

        return $options;
    }

    /**
     * @param  list<string>  $availableTypes
     * @return list<string>
     */
    private function spellingHints(string $term, array $availableTypes): array
    {
        if (mb_strlen($term) < 4 || str_contains($term, ' ')) {
            return [];
        }

        $candidates = collect();

        if (in_array('projects', $availableTypes, true)) {
            $candidates = $candidates->merge(Project::query()
                ->orderByDesc('updated_at')
                ->limit(100)
                ->get(['project_name', 'auftragsnummer_zt', 'auftragsnummer_zf'])
                ->flatMap(fn (Project $project) => [
                    $project->project_name,
                    $project->auftragsnummer_zt,
                    $project->auftragsnummer_zf,
                ]));
        }

        if (in_array('users', $availableTypes, true)) {
            $candidates = $candidates->merge(User::query()
                ->orderByDesc('updated_at')
                ->limit(100)
                ->pluck('name'));
        }

        if (in_array('materials', $availableTypes, true)) {
            $candidates = $candidates->merge(Material::query()
                ->orderByDesc('updated_at')
                ->limit(100)
                ->get(['name', 'code'])
                ->flatMap(fn (Material $material) => [$material->name, $material->code]));
        }

        $normalizedTerm = mb_strtolower($term);
        $maxDistance = max(1, (int) floor(mb_strlen($term) / 4));

        return $candidates
            ->filter(fn ($candidate) => is_string($candidate) && $candidate !== '')
            ->unique()
            ->map(fn (string $candidate) => [
                'value' => $candidate,
                'distance' => levenshtein($normalizedTerm, mb_strtolower($candidate)),
            ])
            ->filter(fn (array $candidate) => $candidate['distance'] > 0 && $candidate['distance'] <= $maxDistance)
            ->sortBy('distance')
            ->pluck('value')
            ->take(3)
            ->values()
            ->all();
    }
}
