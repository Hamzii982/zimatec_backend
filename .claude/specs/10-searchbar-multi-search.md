# Spec: Searchbar Multi-Search

## Overview
Replace ZiMaTech's project-only admin search with a unified, German-first search across Projects, Users, and Materials. The admin navbar will provide a debounced dropdown with type scopes, compact grouped suggestions, and power-user prefixes; the directly openable full-results page will show counts, grouped results, paginated single-type lists, relevant filters, and actionable no-result guidance. Selecting a primary type tab reveals its text search and related filters, and the page also supports browsing a type with filters when no search text is supplied. Exact project order numbers and email addresses receive an exact-match boost. Related records contribute searchable text to their parent result so users can find a project or material through its associated data without creating duplicate result types.

## Module flag
No module flag. This is a cross-module admin utility, not a feature owned by one module. Search only entities whose modules are enabled and available to the current admin: Projects (`projects`), Users (`teams`), and Materials (`tablar`). Do not change any module defaults.

## Depends on
- Existing admin authentication and `role:admin` middleware.
- Existing `projects`, `teams`, and `tablar` module flags and module read-access middleware.
- Existing `Project`, `User`, `Material`, `MaterialType`, `Shelf`, `Lager`, `Supplier`, `Position`, `Bauteil`, `Process`, `ProjectStatus`, and workflow-project models/relationships.
- Existing admin destinations for project details, user profiles, and material/Lager views.
- Existing admin navbar and full-results route/view. Preserve the current `keyword` query parameter as a backward-compatible input while making `q` the canonical search parameter.
- Existing German and English translation directories and Pest feature-test conventions.

## Routes
All search routes remain within the existing `Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')` group.

- `GET /admin/search` (`admin.search`) — replace the project-only search with a directly openable full-results/search-and-filter page; accept optional canonical `q`, optional `type` (`all`, `projects`, `users`, `materials`), supported entity filters, sort, and pagination; allow a type tab to browse/filter without text; continue accepting legacy `keyword` — `admin`.
- `GET /admin/search/suggestions` (`admin.search.suggestions`) — return a bounded JSON payload for the navbar dropdown, including scoped suggestion rows and per-type counts — `admin`.

The existing `/admin/search` route is reused; no unauthenticated or public search endpoint is added.

## Database changes
No database changes. Use existing fields and relations; verify exact searchable columns against the existing migrations/models during implementation. Free-text search prioritizes these direct fields:
- Projects: `project_name`, `auftragsnummer_zt`, and `auftragsnummer_zf`.
- Users: `name` and `email` only. Department, company, and role remain filters/display details, not free-text search fields.
- Materials: `name`, `description`, and `code`.

To support the earlier cross-entity search requirement, Projects may also match status names and names/labels on related Processes, Positions, ProjectServices, and Bauteile; Materials may also match related MaterialType, Shelf, Lager, and supplier names.
- Search description/notes fields on related records only where those columns actually exist; do not query assumed or nonexistent columns.

Use the existing project order-number fields for exact business-ID matching (including `PRJ-1042`-style identifiers where stored), and exact email lookup for email-shaped input. Do not treat database primary keys as business identifiers or expose user password fields.

## Eloquent models
- No new models or model changes. Reuse existing models and their relationships.
- Implement relation-based search with grouped, parameterized Eloquent queries. Escape wildcard characters in user-provided LIKE terms; never interpolate search input into raw SQL.
- Keep all result access URLs and edit URLs aligned with existing route bindings and the module permissions already required by those destinations.

## Controllers
- **Create:** `App\Http\Requests\AdminSearchRequest` — validate and normalize optional `q`/legacy `keyword`, `type`, supported filters, sort (`relevance` or `newest`), and bounded pagination inputs. Permit a blank query for direct filter-page browsing. Reject malformed scope, sort, date, and identifier values through standard validation.
- **Create:** `App\Services\Admin\GlobalSearchService` — parse `p:`, `u:`, and `m:` prefixes; normalize scope and query; detect exact project-order-number/email searches; construct per-entity search or browse queries; calculate counts, relevance ranking, match snippets, and bounded suggestion results; omit disabled or unavailable modules; and expose only display-safe result data.
- **Modify:** `App\Http\Controllers\Admin\HomeController`
  - Replace `search()`'s Project-only query with the validated cross-entity full-results flow and render `admin.home.search`.
  - Add a `suggestions()` action for the dropdown JSON response.
  - Accept `q` as canonical and fall back to `keyword` so existing inbound links continue working.
  - Keep the existing controller authentication and route-level admin middleware intact.

## Middleware / Policies
No new middleware or policy changes. Both routes remain behind `auth` and `role:admin`. Before querying or linking a result, respect its owning module flag and existing read/write access. Hide edit actions unless the current admin is authorized for the owning module's write action; do not create a route that bypasses existing resource authorization.

## Views
- **Modify:** `resources/views/admin/partials/navbar.blade.php` — change desktop/mobile forms to submit `q`; add an accessible dropdown with `All`, `Projects`, `Users`, and `Materials` chips, result region, type badges, loading/empty states, and a link to the full-results page. Preserve a clear “search everywhere” option when a page context preselects a type.
- **Modify:** `public/css/admin.css` — constrain the desktop navbar search width so it does not occupy the full navbar.
- **Modify:** `resources/views/admin/home/search.blade.php` — extend `admin.layouts.index`; use the time page's ZT card/header/tab language; place count tabs across the top and a responsive two-column layout below with filters on the left and results on the right; render:
  - Count tabs for All, Projects, Users, and Materials.
  - The All tab as grouped sections with up to five results per enabled entity and a “See all” link that opens that type tab.
  - Each single-type tab as an entity-appropriate paginated set of clickable Bootstrap cards, with type badge, title, subtitle, and escaped matched snippet. Cards navigate directly to project show, material show, or the authorized user edit page; do not render separate Open/Edit buttons.
  - A visible text-search field on each type tab, prefilled from `q`; submitting text and filters together updates that type's results. The page must also be directly usable at `/admin/search` and with a selected type such as `/admin/search?type=materials`, including when `q` is blank.
  - Entity-specific filters: Projects status/date/current workflow assignee and with/without Positions and Bauteile; Users admin/user type, role, company, and department; Materials Lager, material type/category, quantity range or stock quantity state, date, supplier, and active/inactive state. Keep filters compatible with the existing schema, and do not add a user activation field or migration solely to expose an active/inactive filter.
  - Relevance sorting by default and a newest-first option. Preserve query, scope, filters, and sort across tabs and pagination.
  - A German-first no-results state with spelling/phrase guidance, data-backed “Did you mean?” suggestions when available, and a one-click “search in all types” action when the current scope is limited.
  - Use the same ZT visual language, Bootstrap card patterns, and existing color grading as other admin index pages. Reuse colors already present in the admin UI; do not introduce a new palette, arbitrary bright colors, or decorative color treatments.
- **Create:** `resources/views/admin/home/partials/search-result-card.blade.php` — render a reusable, escaped result card with type label and authorized quick actions.
- **Create:** `resources/views/admin/partials/global-search-control.blade.php` — render the shared accessible search dropdown control used by the navbar.
- **Create:** `public/js/admin/search.js` — debounce input, request suggestions, switch scopes and re-run the query, handle stale requests, support keyboard navigation/selection and Escape, and submit to the full-results route. Parse/preserve the prefix and scope behavior consistently with the backend.
- **Modify:** `public/js/admin/tablar/index.js` — support opening an existing material edit modal when navigating from a search result, without adding a separate CRUD route.
- **Modify:** `resources/views/admin/layouts/index.blade.php` — load the navbar search script using the existing static asset convention and expose the current search context safely.
- Add German and English search translation files: `lang/de/search.php` and `lang/en/search.php`. Use German-first labels and provide English equivalents for scope chips, placeholders, filters, statuses, empty states, counts, actions, and accessibility text.

The navbar defaults to `All`. On existing Materials/Lager pages, it may preselect `Materials` based on the current admin route while keeping `All` visible and selectable. A typed prefix selects its matching scope and searches only the remaining term. The current context must not silently prevent the user from searching everywhere. The full search-and-filter page must remain directly navigable independently of the dropdown and support both searching and filter-only browsing.

## Files to change
- `routes/web.php` — add the admin suggestions route alongside the existing search route.
- `app/Http/Controllers/Admin/HomeController.php` — replace project-only search and add the suggestions action.
- `resources/views/admin/partials/navbar.blade.php` — update desktop/mobile forms and add the scoped dropdown.
- `resources/views/admin/home/search.blade.php` — implement count tabs, grouped and paginated results, filters, and no-results states.
- `resources/views/admin/partials/navbar.blade.php` — update desktop/mobile forms and add the scoped dropdown.
- `resources/views/admin/layouts/index.blade.php` — load the search frontend asset and supply current-page context.
- `public/js/admin/tablar/index.js` — handle the material edit deep link from search results.

## Files to create
- `app/Http/Requests/AdminSearchRequest.php`
- `app/Services/Admin/GlobalSearchService.php`
- `public/js/admin/search.js`
- `lang/de/search.php`
- `lang/en/search.php`
- `tests/Feature/AdminGlobalSearchTest.php`
- `resources/views/admin/home/partials/search-result-card.blade.php`
- `resources/views/admin/partials/global-search-control.blade.php`

## New composer packages
No new dependencies.

## Rules for implementation
- Follow MVC: routes → controllers (Form Requests for validation) → Eloquent models/services → Blade views.
- Use route model binding where possible for destination links; do not add new CRUD or detail routes solely for search.
- All admin routes wrapped in `role:admin`.
- Check `config('modules.<flag>')` before searching module-scoped data; omit results and counts from disabled modules and respect their read/write access.
- Use Laravel Pint style (`./vendor/bin/pint`) before commit.
- Parameterised Eloquent queries only — no raw SQL strings with user input; escape LIKE wildcard characters and group OR conditions so filters cannot be bypassed.
- German UI strings first; add English translations.
- Use Bootstrap 5 + Tailwind v4 utilities already in the project; do not introduce a new CSS framework.
- No new service providers unless absolutely required.
- Preserve `keyword` compatibility while switching the navbar and generated links to `q`.
- Implement only the three defined result types: Projects, Users, and Materials. Related entities contribute matches to their parent result and do not produce duplicate standalone rows.
- `p:`, `u:`, and `m:` prefixes mean project, user, and material. A recognized prefix determines the active scope and is removed from the search text; retain a visible All option.
- Exact project order-number and email matches rank above partial matches and appear first in their result group; they must still obey the active module scope and access rules.
- Use deterministic relevance ranking and tie-breaking. Paginate only single-type tabs; the All tab shows at most five results per enabled type.
- Matched snippets must be escaped in Blade; any highlighting must not render user input as HTML.
- Dropdown responses must be bounded and contain only fields needed for display and navigation. Never return credentials, password data, or unrestricted model serialization.
- Display quick actions only when their existing destination is available and the current admin has the corresponding module permission.
- Do not add an `is_active` field or change user lifecycle behavior. Apply active/inactive filtering only to entities with an existing active-state field.
- Use existing schema fields and relationships; do not add search tables, migrations, or indexes in this feature.
- Match the existing ZT admin card styling and Bootstrap conventions for results and filters. Reuse the repository's existing color grading; do not invent a separate palette or make the search page more colorful than other admin index pages.

## Definition of done
1. `php artisan route:list` shows the existing admin full-results route and the new admin suggestions route; unauthenticated and non-admin users cannot access either.
2. The navbar submits `q`; a request using the legacy `keyword` parameter still returns equivalent results.
3. Full-results All tab displays grouped Projects, Users, and Materials results, counts, at most five initial rows per enabled type, and working type-specific “See all” tabs.
4. `/admin/search` opens directly as a usable search-and-filter page; `/admin/search?type=projects`, `/admin/search?type=users`, and `/admin/search?type=materials` open their selected type with its text-search field and related filters, even when `q` is blank.
5. Each single-type tab filters to its selected type, reports the correct count, paginates without losing query/filter/sort state, and supports relevance/newest sorting.
6. Free-text search matches Projects `project_name`/`auftragsnummer_zt`/`auftragsnummer_zf`, Users `name`/`email` only, and Materials `name`/`description`/`code`, plus the documented related Project and Material names/labels. User department/company are available as filters only. Missing/disabled module data is neither queried nor counted.
7. Projects can be filtered by status, date, workflow assignee, and presence/absence of Positions and Bauteile; Users by admin/user type, role, company, and department; and Materials by Lager, material type, quantity, and existing active state. Applying filters works both with and without a text query.
8. `p:`, `u:`, and `m:` inputs select the correct scope and search the remaining query; changing a scope chip reruns the current query only for that scope.
9. An exact stored project order number and an exact user email are ranked ahead of partial matches in All and single-type results.
10. Material/Lager pages can default the chip to Materials while All remains visible and immediately usable; other pages default to All.
11. Result cards render type badge, title, subtitle, and escaped matched snippet; clicking the card opens the project/material show page or authorized user edit page, with no separate Open/Edit buttons. The page follows the existing time page's ZT/Bootstrap tabs, card styling, two-column filter/results layout, and color grading without adding a new palette. Existing search links continue to respect their existing route and module access.
12. Empty results show German-first spelling/phrase guidance, display a data-backed spelling suggestion when one is available, and provide a working all-types action for a scoped search.
13. `php artisan test --filter=AdminGlobalSearchTest` passes Pest coverage for both controller actions, validation, all entity scopes, relation-field matches, exact-match ranking, prefixes, counts, filters (including filter-only browsing), pagination, empty-state behavior, and admin/module access.
14. Browser smoke testing confirms dropdown debounce, scope-chip reruns, keyboard accessibility, mobile and desktop behavior, and navigation to the full-results page.
15. `./vendor/bin/pint` reports no formatting changes for modified PHP files.
