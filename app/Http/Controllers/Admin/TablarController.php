<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialQrCodeIndexRequest;
use App\Http\Requests\PrintMaterialQrCodesRequest;
use App\Models\Lager;
use App\Models\Material;
use App\Models\MaterialConsumption;
use App\Models\MaterialSheet;
use App\Models\MaterialType;
use App\Models\Shelf;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TablarController extends Controller
{
    public function qrCodes(MaterialQrCodeIndexRequest $request)
    {
        $filters = $request->validated();
        $selectedIds = array_map('intval', $filters['selected'] ?? []);

        $query = Material::with(['lager:id,name', 'shelf:id,name', 'materialType']);
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $searchPattern = '%'.$this->escapeLikeWildcards($search).'%';
            $qrMaterialId = $this->materialIdFromQrPayload($search);

            $query->where(function ($query) use ($searchPattern, $qrMaterialId) {
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$searchPattern])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$searchPattern])
                    ->orWhereRaw("code LIKE ? ESCAPE '!'", [$searchPattern]);

                if ($qrMaterialId !== null) {
                    $query->orWhere('id', $qrMaterialId);
                }
            });
        }

        foreach (['type', 'lager', 'shelf'] as $filter) {
            $value = trim((string) ($filters[$filter] ?? ''));

            if ($value === '') {
                continue;
            }

            $pattern = '%'.$this->escapeLikeWildcards($value).'%';

            if ($filter === 'type') {
                $query->whereHas('materialType', fn ($typeQuery) => $typeQuery
                    ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]));
            } elseif ($filter === 'lager') {
                $query->whereHas('lager', fn ($lagerQuery) => $lagerQuery->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]));
            } else {
                $query->where(function ($shelfQuery) use ($pattern) {
                    $shelfQuery->whereHas('shelf', fn ($relatedShelfQuery) => $relatedShelfQuery->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]))
                        ->orWhereRaw("tablar LIKE ? ESCAPE '!'", [$pattern]);
                });
            }
        }

        $materials = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.tablar.qr-codes.index', compact('materials', 'selectedIds', 'filters'));
    }

    public function printQrCodes(PrintMaterialQrCodesRequest $request)
    {
        $selectedIds = array_map('intval', $request->validated('selected'));
        $materials = Material::with(['lager:id,name', 'shelf:id,name'])
            ->whereIn('id', $selectedIds)
            ->get()
            ->keyBy('id');

        if ($materials->count() !== count($selectedIds)) {
            abort(404);
        }

        $labels = collect($selectedIds)->map(function (int $id) use ($materials) {
            $material = $materials->get($id);
            $qrPayload = route('materials.scan', ['material' => $material->id]);

            return [
                'material' => $material,
                'qrPayload' => $qrPayload,
                'qrSvg' => QrCode::format('svg')
                    ->size(240)
                    ->generate($qrPayload),
            ];
        });

        $pages = $labels->chunk(50);

        return view('admin.tablar.qr-codes.print', compact('pages', 'selectedIds'));
    }

    private function materialIdFromQrPayload(string $value): ?int
    {
        $path = parse_url($value, PHP_URL_PATH);
        $path = is_string($path) ? $path : $value;

        if (preg_match('~/materials/(\d+)/scan/?$~', $path, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function escapeLikeWildcards(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    public function index(Request $request, int $lager_id)
    {
        $lager = Lager::findOrFail($lager_id);

        $query = Material::with(['suppliers', 'shelf', 'materialType'])
            ->where('lager_id', $lager_id)
            ->orderBy('name');

        $name = trim((string) $request->input('name', ''));
        if ($name !== '') {
            $query->where(function ($q) use ($name) {
                $q->where('name', 'like', '%'.$name.'%')
                    ->orWhere('description', 'like', '%'.$name.'%');
            });
        }
        if ($request->filled('code')) {
            $query->where('code', 'like', '%'.$request->code.'%');
        }
        if ($request->filled('material_type_id')) {
            $query->where('material_type_id', $request->input('material_type_id'));
        }
        $legacyType = trim((string) $request->input('type', ''));
        if ($legacyType !== '') {
            $query->whereHas('materialType', fn ($typeQuery) => $typeQuery
                ->where('name', 'like', '%'.$legacyType.'%'));
        }
        if ($request->filled('shelf')) {
            $shelf = $request->shelf;
            $query->where(function ($q) use ($shelf) {
                $q->whereHas('shelf', function ($q) use ($shelf) {
                    $q->where('name', 'like', '%'.$shelf.'%');
                })->orWhere('tablar', 'like', '%'.$shelf.'%');
            });
        }
        if ($request->filled('max_qty')) {
            $query->where('quantity', '<=', $request->max_qty);
        }

        if ($request->boolean('low_stock')) {
            $query->lowStock();
        }
        if ($request->boolean('empty')) {
            $query->empty();
        }
        if ($request->filled('status') && in_array($request->status, ['notified', 'ordered', 'blocked', 'delivered'], true)) {
            $query->forStatus($request->status);
        }

        // Deep-link resolver: ONLY run if an explicit target `id` or `highlight` is provided
        // (e.g. returning from a show page or deep link), NOT during standard page navigation.
        if ($request->filled('name') && $request->filled('page') && ($request->filled('id') || $request->filled('highlight'))) {
            $unpaginated = (clone $query)->get();
            $targetId = $request->integer('id') ?: $request->integer('highlight');

            if ($targetId) {
                $offset = $unpaginated->search(fn ($m) => $m->id === $targetId);

                // Note: Check your per-page limit here. You use ->paginate(1) lower down,
                // so change 30 to your actual per-page number if needed.
                $perPage = 30;
                $targetPage = $offset === false ? 1 : (int) (intdiv((int) $offset, $perPage) + 1);
                $currentPage = (int) $request->input('page', 1);

                if ($targetPage !== $currentPage) {
                    $params = $request->except(['page']);
                    $params['page'] = $targetPage;
                    $params['highlight'] = $targetId;
                    $params['name'] = $request->name;
                    $params['id'] = $targetId;

                    return redirect()->to(
                        route('admin.tablar.index', ['lager_id' => $lager_id])
                        .'?'.http_build_query($params)
                        .'#material-'.$targetId
                    );
                }
            }
        }

        $materials = $query->paginate(30)->withQueryString();
        $maxQuantity = Material::where('lager_id', $lager_id)->max('quantity') ?? 0;
        $shelves = Shelf::where('lager_id', $lager_id)->orderBy('name')->get();
        $materialTypes = MaterialType::orderBy('name')->get();

        return view('admin.tablar.index', compact('materials', 'maxQuantity', 'lager', 'shelves', 'materialTypes'));
    }

    public function show(Request $request, int $lager_id, int $id)
    {
        $lager = Lager::findOrFail($lager_id);
        $material = Material::where('lager_id', $lager_id)
            ->with([
                'materialType',
                'suppliers' => fn ($q) => $q->orderByDesc('material_suppliers.created_at'),
            ])
            ->findOrFail($id);

        $recentSupplier = $material->suppliers->first();

        $supplierListUrl = $recentSupplier
            ? route('admin.tablar.supplier-list', [
                'lager_id' => $lager_id,
                'id' => $id,
                'supplier' => $recentSupplier->id,
            ])
            : null;

        $backToListUrl = route('admin.tablar.index', [
            'lager_id' => $lager_id,
            'name' => $material->name,
            'id' => $material->id,
            'page' => (int) $request->input('page', 1),
        ]);

        $logs = MaterialConsumption::where('material_id', $material->id)
            ->orderByDesc('consumption_time')
            ->paginate(10, ['*'], 'logs_page')
            ->withQueryString();

        $qrSvg = QrCode::format('svg')
            ->size(240)
            ->generate(route('materials.scan', ['material' => $material->id]));

        $stockTrend = $this->getStockTrend($material, 30);
        $consumptionForecast = $this->getConsumptionForecast($material, 30);

        return view('admin.tablar.show', compact(
            'material', 'lager', 'recentSupplier', 'supplierListUrl', 'backToListUrl', 'logs',
            'stockTrend', 'consumptionForecast', 'qrSvg'
        ));
    }

    public function downloadQr(Material $material)
    {
        $qrSvg = QrCode::format('svg')
            ->size(240)
            ->generate(route('materials.scan', ['material' => $material->id]));

        return response($qrSvg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="material-'.$material->id.'-qr.svg"',
        ]);
    }

    /**
     * Reconstruct daily closing stock quantity for the last $days days,
     * working backward from the material's current quantity.
     */
    private function getStockTrend(Material $material, int $days = 30): array
    {
        $end = Carbon::now()->endOfDay();
        $start = Carbon::now()->subDays($days - 1)->startOfDay();

        // Sign convention: restock/delivery/return increase physical stock,
        // use decreases it, reserve only touches on_hold_quantity (ignored here),
        // audit_adjust's quantity is treated as an already-signed delta.
        $signMap = [
            'restock' => 1,
            'delivery' => 1,
            'return' => 1,
            'use' => -1,
            'reserve' => 0,
        ];

        $events = MaterialConsumption::where('material_id', $material->id)
            ->whereBetween('consumption_time', [$start, $end])
            ->orderBy('consumption_time')
            ->get();

        $netChangeInWindow = $events->sum(function ($e) use ($signMap) {
            $sign = $signMap[$e->consumption_type] ?? 1; // audit_adjust and unknowns: raw signed value

            return $sign * $e->quantity;
        });

        // Quantity at the very start of the window, before any of these events.
        $runningQty = $material->quantity - $netChangeInWindow;

        $eventsByDay = $events->groupBy(fn ($e) => $e->consumption_time->format('Y-m-d'));

        $labels = [];
        $data = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dayKey = $cursor->format('Y-m-d');
            if ($eventsByDay->has($dayKey)) {
                foreach ($eventsByDay[$dayKey] as $e) {
                    $sign = $signMap[$e->consumption_type] ?? 1;
                    $runningQty += $sign * $e->quantity;
                }
            }
            $labels[] = $cursor->format('d.m.');
            $data[] = $runningQty;
            $cursor->addDay();
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * Average daily usage over the last $days days and estimated days until depletion.
     */
    private function getConsumptionForecast(Material $material, int $days = 30): array
    {
        $start = Carbon::now()->subDays($days);

        $totalUsed = MaterialConsumption::where('material_id', $material->id)
            ->where('consumption_type', 'use')
            ->where('consumption_time', '>=', $start)
            ->sum('quantity');

        $avgDailyUsage = $totalUsed / $days;

        $daysLeft = $avgDailyUsage > 0
            ? (int) floor($material->quantity / $avgDailyUsage)
            : null;

        $severity = match (true) {
            $daysLeft === null => 'none',
            $daysLeft <= 7 => 'critical',
            $daysLeft <= 14 => 'warning',
            default => 'ok',
        };

        return [
            'avg_daily_usage' => round($avgDailyUsage, 2),
            'days_left' => $daysLeft,
            'severity' => $severity,
        ];
    }

    public function updateQuantity(Request $request, int $lager_id, int $id)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:0',
            'reason' => 'nullable|in:add,audit',
            'sheet_length_mm' => 'nullable|numeric|min:1',
            'sheet_width_mm' => 'nullable|numeric|min:1',
            'sheet_thickness_mm' => 'nullable|numeric|min:0.1',
        ]);

        $material = DB::transaction(function () use ($data, $lager_id, $id, $request) {
            $material = Material::where('lager_id', $lager_id)
                ->lockForUpdate()
                ->findOrFail($id);

            $oldQuantity = $material->quantity;
            $newQuantity = $data['quantity'];
            $delta = $newQuantity - $oldQuantity;

            $material->quantity = $newQuantity;
            $material->save();

            if ($delta !== 0) {
                $type = ($data['reason'] ?? null) === 'audit'
                    ? 'adjust'
                    : ($delta > 0 ? 'restock' : 'adjust');

                MaterialConsumption::create([
                    'material_id' => $material->id,
                    'quantity' => abs($delta),
                    'consumption_type' => $type,
                    'consumption_time' => now(),
                ]);

                if ($delta > 0 && $type === 'restock') {
                    $this->createFullSheets($material, $delta, $request->all());
                }
            }

            return $material;
        });

        return response()->json([
            'success' => true,
            'quantity' => $material->quantity,
            'status' => $material->status,
        ]);
    }

    public function updateStatus(Request $request, int $lager_id, int $id)
    {
        $material = Material::where('lager_id', $lager_id)->findOrFail($id);

        $data = $request->validate([
            'order_status' => 'nullable|in:notified,ordered,blocked,delivered',
            'order_quantity' => 'nullable|integer|min:1|required_if:order_status,ordered',
        ]);

        $newStatus = $data['order_status'] ?? null;

        DB::transaction(function () use ($material, $newStatus, $data) {
            $locked = Material::where('id', $material->id)->lockForUpdate()->first();

            if ($newStatus === 'ordered') {
                // Store how many units were ordered; not yet in stock.
                $locked->order_quantity = $data['order_quantity'];
            } elseif ($newStatus === 'delivered') {
                // Merge the previously ordered quantity into actual stock.
                $orderedAmount = $locked->order_quantity ?? 0;
                if ($orderedAmount > 0) {
                    $locked->quantity += $orderedAmount;

                    // NEW: log the delivery
                    MaterialConsumption::create([
                        'material_id' => $locked->id,
                        'quantity' => $orderedAmount,
                        'consumption_type' => 'delivery',
                        'consumption_time' => now(),
                    ]);
                }
                $locked->order_quantity = 0;
            } else {
                // notified / blocked / cleared — no pending order quantity
                $locked->order_quantity = 0;
            }

            $locked->order_status = $newStatus;
            $locked->save();
        });

        $material->refresh();

        return response()->json([
            'success' => true,
            'order_status' => $material->order_status,
            'status_label' => $material->status_label,
            'order_quantity' => $material->order_quantity,
            'quantity' => $material->quantity,
        ]);
    }

    public function supplierList(Request $request, int $lager_id, int $id)
    {
        $data = $request->validate([
            'supplier' => 'required|integer|exists:suppliers,id',
        ]);

        $lager = Lager::findOrFail($lager_id);
        $supplier = Supplier::findOrFail($data['supplier']);

        $materials = Material::where('lager_id', $lager_id)
            ->whereHas('suppliers', fn ($q) => $q->where('suppliers.id', $data['supplier']))
            ->with(['suppliers' => fn ($q) => $q->where('suppliers.id', $data['supplier'])])
            ->orderBy('name')
            ->get();

        $materials->each(function ($m) use ($data) {
            $pivot = $m->suppliers->firstWhere('id', $data['supplier'])?->pivot;
            $m->setAttribute('pivot_attached_at', $pivot?->created_at);
        });

        return view('admin.tablar.supplier-list', compact('lager', 'supplier', 'materials'));
    }

    public function store(Request $request, int $lager_id)
    {
        Lager::findOrFail($lager_id);

        // Normalize empty strings to null before validation
        $request->merge([
            'code' => $request->input('code') ?: null,
            'threshold' => $request->input('threshold') ?: null,
            'material_type_id' => $request->input('material_type_id') ?: null,
            'unit' => $request->input('unit') ?: 'Stück',
            'order_status' => $request->input('order_status') ?: null,
            'description' => $request->input('description') ?: null,
            'tablar' => $request->input('tablar') ?: ($request->filled('shelf_id') ? Shelf::find($request->input('shelf_id'))?->name : null),
            'shelf_id' => $request->input('shelf_id') ?: null,
        ]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:64', Rule::unique('materials', 'code')->whereNotNull('code')],
            'description' => 'nullable|string|max:2000',
            'quantity' => 'required|integer|min:0',
            'tablar' => 'nullable|string|max:50',
            'shelf_id' => ['nullable', 'integer', 'exists:shelves,id'],
            'threshold' => 'nullable|integer|min:0',
            'material_type_id' => 'nullable|integer|exists:material_types,id',
            'unit' => 'nullable|string|max:50',
            'order_status' => 'nullable|in:notified,ordered,blocked,delivered',
            'is_werkzeug' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'image' => 'nullable|image|max:4096',
            'sheet_length_mm' => 'nullable|numeric|min:1',
            'sheet_width_mm' => 'nullable|numeric|min:1',
            'sheet_thickness_mm' => 'nullable|numeric|min:0.1',
        ]);

        $data['lager_id'] = $lager_id;
        $data['is_werkzeug'] = $request->boolean('is_werkzeug');
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('materials', 'public');
        }

        $material = Material::create($data);

        // NEW: log initial stock
        if ($material->quantity > 0) {
            MaterialConsumption::create([
                'material_id' => $material->id,
                'quantity' => $material->quantity,
                'consumption_type' => 'restock',
                'consumption_time' => now(),
            ]);

            $this->createFullSheets($material, $material->quantity, $request->all());
        }

        return response()->json($material);
    }

    public function update(Request $request, int $lager_id, int $id)
    {
        $material = Material::where('lager_id', $lager_id)->findOrFail($id);

        $request->merge([
            'code' => $request->input('code') ?: null,
            'threshold' => $request->input('threshold') ?: null,
            'material_type_id' => $request->input('material_type_id') ?: null,
            'unit' => $request->input('unit') ?: ($material->unit ?: 'Stück'),
            'order_status' => $request->input('order_status') ?: null,
            'description' => $request->input('description') ?: null,
            'tablar' => $request->input('tablar') ?: ($request->filled('shelf_id') ? Shelf::find($request->input('shelf_id'))?->name : null),
            'shelf_id' => $request->input('shelf_id') ?: null,
        ]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:64', Rule::unique('materials', 'code')->ignore($material->id)->whereNotNull('code')],
            'description' => 'nullable|string|max:2000',
            'quantity' => 'required|integer|min:0',
            'tablar' => 'nullable|string|max:50',
            'shelf_id' => ['nullable', 'integer', 'exists:shelves,id'],
            'threshold' => 'nullable|integer|min:0',
            'material_type_id' => 'nullable|integer|exists:material_types,id',
            'unit' => 'nullable|string|max:50',
            'order_status' => 'nullable|in:notified,ordered,blocked,delivered',
            'is_werkzeug' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'image' => 'nullable|image|max:4096',
            'remove_image' => 'nullable|boolean',
            'sheet_length_mm' => 'nullable|numeric|min:1',
            'sheet_width_mm' => 'nullable|numeric|min:1',
            'sheet_thickness_mm' => 'nullable|numeric|min:0.1',
        ]);

        $data['lager_id'] = $lager_id;
        $data['is_werkzeug'] = $request->boolean('is_werkzeug');
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            if ($material->image) {
                Storage::disk('public')->delete($material->image);
            }
            $data['image'] = $request->file('image')->store('materials', 'public');
        } elseif ($request->boolean('remove_image')) {
            if ($material->image) {
                Storage::disk('public')->delete($material->image);
            }
            $data['image'] = null;
        }

        $oldQuantity = $material->quantity;

        $material->update($data);

        // NEW: log the quantity change, if any
        $delta = $material->quantity - $oldQuantity;
        if ($delta !== 0) {
            MaterialConsumption::create([
                'material_id' => $material->id,
                'quantity' => abs($delta),
                'consumption_type' => $delta > 0 ? 'restock' : 'audit_adjust',
                'consumption_time' => now(),
            ]);

            if ($delta > 0) {
                $this->createFullSheets($material, $delta, $request->all());
            }
        }

        return response()->json($material);
    }

    public function destroy(int $lager_id, int $id)
    {
        $material = Material::where('lager_id', $lager_id)->findOrFail($id);
        $material->delete();

        return response()->json(['success' => true]);
    }

    public function getSuppliers(int $lager_id, int $id)
    {
        $material = Material::where('lager_id', $lager_id)->with('suppliers')->findOrFail($id);

        $suppliers = $material->suppliers
            ->sortByDesc(fn ($s) => $s->pivot->created_at)
            ->values();

        foreach ($suppliers as $index => $supplier) {
            $supplier->setAttribute('is_current', $index === 0);
        }

        return response()->json($suppliers);
    }

    public function attach(Request $request, int $lager_id, Material $material)
    {
        abort_unless($material->lager_id === $lager_id, 404);
        $material->suppliers()->syncWithoutDetaching([$request->input('supplier_id')]);

        return response()->json(['success' => true]);
    }

    public function detach(int $lager_id, Material $material, Supplier $supplier)
    {
        abort_unless($material->lager_id === $lager_id, 404);
        $material->suppliers()->detach($supplier->id);

        return response()->json(['success' => true]);
    }

    public function overview(int $lager_id)
    {
        $lager = Lager::findOrFail($lager_id);

        $totalMaterials = Material::where('lager_id', $lager_id)->count();

        $lowStockMaterials = Material::where('lager_id', $lager_id)
            ->whereNotNull('threshold')->where('threshold', '>', 0)
            ->whereRaw(
                '(quantity + COALESCE(on_hold_quantity, 0) + COALESCE(order_quantity, 0)) <= threshold'
            )
            ->orderByRaw('(quantity + COALESCE(on_hold_quantity, 0) + COALESCE(order_quantity, 0))')
            ->get();

        $highestStock = Material::where('lager_id', $lager_id)
            ->orderByDesc('quantity')->take(10)->get();

        $lowestStock = Material::where('lager_id', $lager_id)
            ->orderBy('quantity')->where('quantity', '>', 0)->take(10)->get();

        $topUsed10Days = MaterialConsumption::select('material_id', DB::raw('SUM(quantity) as total_used'))
            ->whereHas('material', fn ($q) => $q->where('lager_id', $lager_id))
            ->where('created_at', '>=', now()->subDays(10))
            ->groupBy('material_id')->orderByDesc('total_used')->with('material')->take(10)->get();

        $topUsed30Days = MaterialConsumption::select('material_id', DB::raw('SUM(quantity) as total_used'))
            ->whereHas('material', fn ($q) => $q->where('lager_id', $lager_id))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('material_id')->orderByDesc('total_used')->with('material')->take(10)->get();

        $recentLogs = MaterialConsumption::with('material')
            ->whereHas('material', fn ($q) => $q->where('lager_id', $lager_id))
            ->orderByDesc('created_at')->paginate(10, ['*'], 'audit_page');

        $shelfActivity = MaterialConsumption::select(
            'shelves.name as tablar',
            DB::raw('SUM(material_consumption.quantity) as total_used')
        )
            ->join('materials', 'materials.id', '=', 'material_consumption.material_id')
            ->leftJoin('shelves', 'shelves.id', '=', 'materials.shelf_id')
            ->whereHas('material', fn ($q) => $q->where('lager_id', $lager_id))
            ->groupBy('shelves.name')
            ->orderByDesc('total_used')
            ->get();

        return view('admin.tablar.overview', compact(
            'lager', 'totalMaterials', 'lowStockMaterials', 'highestStock',
            'lowestStock', 'topUsed10Days', 'topUsed30Days', 'recentLogs', 'shelfActivity'
        ));
    }

    /**
     * Global dashboard across all lagers.
     */
    public function dashboard()
    {
        $lagersCount = Lager::count();
        $totalMaterials = Material::count();
        $totalUnits = Material::sum(DB::raw('COALESCE(quantity,0) + COALESCE(on_hold_quantity,0) + COALESCE(order_quantity,0)'));

        // Low stock materials (top 10)
        $lowStockMaterials = Material::whereNotNull('threshold')->where('threshold', '>', 0)
            ->whereRaw('(quantity + COALESCE(on_hold_quantity, 0) + COALESCE(order_quantity, 0)) <= threshold')
            ->orderByRaw('(quantity + COALESCE(on_hold_quantity, 0) + COALESCE(order_quantity, 0))')
            ->take(10)->get();

        $lowStockCount = Material::whereNotNull('threshold')->where('threshold', '>', 0)
            ->whereRaw('(quantity + COALESCE(on_hold_quantity, 0) + COALESCE(order_quantity, 0)) <= threshold')
            ->count();

        // Top used materials (30 days)
        $topUsed30Days = MaterialConsumption::select('material_id', DB::raw('SUM(quantity) as total_used'))
            ->where('consumption_time', '>=', now()->subDays(30))
            ->groupBy('material_id')
            ->orderByDesc('total_used')
            ->with('material')
            ->take(10)->get();

        // Tools count (is_werkzeug flag)
        $toolsCount = Material::where('is_werkzeug', true)->count();

        // Pending orders
        $pendingOrders = Material::where('order_status', 'ordered')->count();

        // Consumption over last 30 days (per day totals)
        $start = now()->subDays(29)->startOfDay();
        $end = now()->endOfDay();

        $consumptionByDay = MaterialConsumption::select(DB::raw('DATE(consumption_time) as day'), DB::raw('SUM(quantity) as total'))
            ->whereBetween('consumption_time', [$start, $end])
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day')
            ->toArray();

        $consumptionLabels = [];
        $consumptionData = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $dayKey = $cursor->format('Y-m-d');
            $consumptionLabels[] = $cursor->format('d.m.');
            $consumptionData[] = (int) ($consumptionByDay[$dayKey] ?? 0);
            $cursor->addDay();
        }

        // Stock by type (for doughnut)
        $stockTypeRows = Material::query()
            ->leftJoin('material_types', 'materials.material_type_id', '=', 'material_types.id')
            ->select('material_types.name as type_name', 'material_types.color as type_color')
            ->selectRaw('SUM(materials.quantity) as total')
            ->groupBy('material_types.id', 'material_types.name', 'material_types.color')
            ->orderByDesc('total')
            ->get();
        $stockTypeBreakdown = $stockTypeRows
            ->map(fn ($row) => [
                'name' => $row->type_name ?? __('tablar.material_type.unassigned'),
                'total' => (int) $row->total,
                'color' => $row->type_color ?? '#64748B',
            ])
            ->all();

        return view('admin.tablar.dashboard', compact(
            'lagersCount', 'totalMaterials', 'totalUnits', 'lowStockMaterials', 'topUsed30Days',
            'toolsCount', 'pendingOrders', 'lowStockCount', 'consumptionLabels', 'consumptionData',
            'stockTypeBreakdown'
        ));
    }

    private function createFullSheets(Material $material, int $qty, array $data): void
    {
        if ($qty <= 0 || $material->lager?->type !== 'holz') {
            return;
        }

        if (empty($data['sheet_length_mm']) || empty($data['sheet_width_mm']) || empty($data['sheet_thickness_mm'])) {
            abort(422, 'Plattengröße (Länge, Breite, Dicke) ist für dieses Lager erforderlich.');
        }

        for ($i = 0; $i < $qty; $i++) {
            MaterialSheet::create([
                'material_id' => $material->id,
                'code' => MaterialSheet::generateCode(),
                'length_mm' => $data['sheet_length_mm'],
                'width_mm' => $data['sheet_width_mm'],
                'thickness_mm' => $data['sheet_thickness_mm'],
                'status' => 'in_stock',
                'parent_sheet_id' => null,
            ]);
        }
    }
}
