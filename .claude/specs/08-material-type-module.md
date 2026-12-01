# Spec: Material Type Module

## Overview
Add an admin Material Types page under Lager management so administrators can review existing types and create types with a name, description, and color. Migrate the current nullable `materials.type` text values into a dedicated `material_types` table, merge legacy values that differ only by capitalization or surrounding whitespace as requested, and replace the text column with a nullable foreign key. Update material create/edit, filters, dashboards, QR export, material search, and frontend payloads to use the relation while preserving the existing display name in the `type` response field for compatibility.

## Module flag
`tablar` — already enabled in `config/modules.php`. Keep it enabled and guard the new routes with the existing `config('modules.tablar')` check.

## Depends on
- Existing `materials` table and `App\Models\Material`.
- Existing Lager admin routes, dashboard, and admin material CRUD under the `tablar` module.
- Existing `auth`, `role:admin`, and `module:tablar,read` / `module:tablar,write` middleware.
- Existing Bootstrap 5, ZT styling, and `lang/de/tablar.php` / `lang/en/tablar.php`.

## Routes
Register within the existing `if (config('modules.tablar'))` block and admin route group:

- `GET /admin/lager/types` (`admin.lager.types.index`) — list material types and display the create form — `admin`, `module:tablar,read`.
- `GET /admin/lager/types/{materialType}/edit` (`admin.lager.types.edit`) — show the selected type in the right-side edit form — `admin`, `module:tablar,read`.
- `POST /admin/lager/types` (`admin.lager.types.store`) — validate and create a material type — `admin`, `module:tablar,write`.
- `PUT /admin/lager/types/{materialType}` (`admin.lager.types.update`) — validate and update a material type — `admin`, `module:tablar,write`.
- `DELETE /admin/lager/types/{materialType}` (`admin.lager.types.destroy`) — delete a type and clear its `materials.material_type_id` references without deleting materials — `admin`, `module:tablar,write`.

Place these routes before the existing `GET /admin/lager/{id}` route so the literal `types` path is not captured as a Lager ID. Keep the existing foreign-key constraint with `nullOnDelete`; deleting a type must not delete its materials.

## Database changes
Create one migration after the latest existing migration (`2026_11_27_090000_add_damaged_to_material_consumption_type_enum.php`):
- `2026_12_01_110510_normalize_material_types.php`
  - Create `material_types` with an ID, unique `name` (maximum 100 characters), nullable `description`, required `color` (7-character hex value), timestamps, and a unique index on the normalized type name.
  - Add nullable `material_type_id` to `materials`, indexed and constrained to `material_types.id` with `nullOnDelete`.
  - Backfill existing non-empty `materials.type` values into `material_types`, trimming surrounding whitespace and merging names case-insensitively. Preserve a deterministic display name from the first encountered legacy value. Assign all matching materials to that type. Leave null/empty legacy values unassigned.
  - Use a neutral gray such as `#64748B` for migrated types; newly created types must provide a valid `#RRGGBB` color.
  - Drop the old `materials.type` text column only after the backfill and foreign key assignments succeed.
  - `down()` must restore the text column from each related type name before removing the foreign key, ID column, and `material_types` table.

No existing migration creates `material_types`; do not change `Lager.type`, which describes the warehouse category rather than a material type.

## Eloquent models
- **Create:** `App\Models\MaterialType`
  - Fillable: `name`, `description`, `color`.
  - `hasMany(Material::class)`.
- **Modify:** `App\Models\Material`
  - Replace `type` in `$fillable` with `material_type_id`.
  - Add a `belongsTo(MaterialType::class)` relationship named `materialType`.
  - Do not add a compatibility accessor named `type`; callers must use the relation or an explicitly shaped response value.

## Controllers
- **Create:** `App\Http\Controllers\Admin\MaterialTypeController`
  - `index()` — list material types in stable name order and render the admin page.
  - `edit()` — render the same page with the selected type loaded into the right-side form.
  - `store(SaveMaterialTypeRequest $request)` — create the validated name, description, and color; return to the list with the repository-standard success message.
  - `update()` — validate and update the selected type.
  - `destroy()` — transactionally detach its materials and delete the type.
- **Create:** `App\Http\Requests\SaveMaterialTypeRequest`
  - Validate a required unique name (case-insensitive after trimming, maximum 100 characters), nullable description, and required six-digit hex color; exclude the current type from duplicate validation during updates.
- **Modify:** `App\Http\Controllers\Admin\TablarController`
  - Material index filters: filter on the related material type name, pass available types to the view, and eager-load the relation.
  - Material store/update: accept and validate nullable `material_type_id` against `material_types.id`; remove string `type` validation and storage.
  - QR selector: keep its existing text filter behavior, but search `materialType.name` through the relation; eager-load the type for cards.
  - Dashboard: group stock totals by related material type, include an explicit unassigned bucket for null types, and provide category names/colors to the chart.
- **Modify:** `App\Http\Controllers\TablarController`
  - Eager-load `materialType` where material payloads are built.
  - Keep `type` as the material type name in existing JSON payloads; add `material_type_id` and `type_color` for clients that need the ID/color. Do not expose `Lager.type` as the material type.
- **Modify:** `App\Services\AI\Tools\MaterialSearchTool`
  - Filter the requested type against `materialType.name` and return the related type name in the existing `type` response key, with the type ID/color available in additional response keys.

## Middleware / Policies
No new middleware or policy changes. Keep all five routes behind `auth` and `role:admin`; list/edit require `module:tablar,read`, while create/update/delete require `module:tablar,write`. Do not register these routes when `config('modules.tablar')` is false.

## Views
- **Create:** `resources/views/admin/lager/types/index.blade.php`
  - Extends `admin.layouts.index`.
  - Show the type list on the left and create/edit form on the right. Edit actions populate that form with the selected type; list rows include edit and confirmed delete actions.
  - German-first form for type name, description, and color; show the saved color as a swatch/badge.
  - Use Bootstrap 5 and existing ZT patterns with dark blue, gray, and black as the page palette.
- **Modify:** `resources/views/admin/tablar/dashboard.blade.php`
  - Add a prominent `Lagerverwaltung Materialientypen` button linking to `admin.lager.types.index`.
  - Render stock-by-type labels/colors from the related type data.
- **Modify:** `resources/views/admin/tablar/index.blade.php`
  - Replace the free-text type filter and material form input with type selectors populated from `material_types`; add a `Neu hinzufügen` link beside the form selector that opens the material type management page.
  - Submit `material_type_id` when creating/updating materials; display the related type name with its color; include the type ID in the row data used by the edit modal.
- **Modify:** `resources/views/admin/tablar/show.blade.php`
  - Display the related type name and color, or the existing empty marker when no type is assigned.
- **Modify:** `resources/views/admin/tablar/qr-codes/index.blade.php`
  - Continue showing the type name in material cards and render its configured color. Keep the existing type text filter URL usable.
- Add German and English keys for the page title, navigation button, form labels, validation/success messages, unassigned type, and type filter in `lang/de/tablar.php` and `lang/en/tablar.php`.

## Files to change
- `routes/web.php`
- `app/Models/Material.php`
- `app/Http/Controllers/Admin/TablarController.php`
- `app/Http/Controllers/TablarController.php`
- `app/Services/AI/Tools/MaterialSearchTool.php`
- `resources/views/admin/tablar/dashboard.blade.php`
- `resources/views/admin/tablar/index.blade.php`
- `resources/views/admin/tablar/show.blade.php`
- `resources/views/admin/tablar/qr-codes/index.blade.php`
- `public/js/admin/tablar/index.js`
- `lang/de/tablar.php`
- `lang/en/tablar.php`

## Files to create
- `database/migrations/2026_12_01_110510_normalize_material_types.php`
- `app/Models/MaterialType.php`
- `app/Http/Controllers/Admin/MaterialTypeController.php`
- `app/Http/Requests/SaveMaterialTypeRequest.php`
- `resources/views/admin/lager/types/index.blade.php`
- `tests/Feature/MaterialTypeModuleTest.php`

## New composer packages
No new dependencies.

## Rules for implementation
- Follow MVC: routes → controllers (Form Requests for validation) → Eloquent models → Blade views.
- Use route model binding where possible.
- All admin routes wrapped in `role:admin`.
- Check `config('modules.tablar')` before registering module-scoped routes.
- Use Laravel Pint style (`./vendor/bin/pint`) before commit.
- Parameterised Eloquent queries only — no raw SQL strings with user input.
- German UI strings first; add English translations.
- Use Bootstrap 5 + Tailwind v4 utilities already in the project; do not introduce a new CSS framework.
- No new service providers unless absolutely required.
- Preserve existing `type` display names in JSON response fields consumed by frontend/client code, but migrate persistence and filtering to `material_type_id` / `materialType`.
- Legacy type merging trims surrounding whitespace and compares case-insensitively, as requested. Keep null/blank material types unassigned and do not invent type names.
- Do not alter `Lager.type` or other unrelated `type` fields such as notification, consumption, workflow, and scheduler types.
- Keep type-management edit/delete in the list page; deleting a type nulls `materials.material_type_id` without deleting material rows.
- The database migration must backfill successfully before dropping the legacy text column, and its rollback must restore each material's type name.
- New type colors must be validated as `#RRGGBB`; render user-provided colors safely in the UI.

## Definition of done
1. **REQ-001:** `php artisan route:list` shows the five material type routes under admin middleware, with the read/write module gates; disabling `tablar` removes all five routes.
2. **REQ-002:** The migration creates `material_types`, merges legacy values differing only by case/outer whitespace, preserves one deterministic display name, assigns each existing typed material a valid foreign key, leaves blank/null values unassigned, and removes `materials.type`.
3. **REQ-003:** Rolling back the migration restores the legacy `materials.type` strings from their related types and removes the new schema cleanly.
4. **REQ-004:** An admin with `tablar` read access can load `/admin/lager/types` and see the existing type list and create form; unauthorized users receive the existing access-denied response.
5. **REQ-005:** Valid type creation persists its name, nullable description, and hex color; duplicate normalized names and invalid colors are rejected with validation errors.
6. **REQ-006:** `/admin/lager/dashboard` displays the new `Lagerverwaltung Materialientypen` button and the dashboard chart labels each material type correctly, including unassigned materials.
7. **REQ-007:** Admin material create/edit persists `material_type_id`; list/show pages display the matching type name and configured color; filtering by type returns only materials assigned to that type.
8. **REQ-008:** The QR selector's existing textual type filter still works against `material_types.name` and its material cards display the configured type color.
9. **REQ-009:** Existing public material-search JSON and AI material-search responses continue to expose the type name through `type`, with the related ID/color available without breaking existing consumers.
10. **REQ-010:** German and English UI strings use the existing translation files and the new admin pages follow the Bootstrap/ZT styling and dark-blue/gray/black palette.
11. **REQ-011:** `php artisan test --filter=MaterialTypeModuleTest` passes Pest tests covering listing, successful creation, validation, authorization, material type assignment/filtering, and migration/backfill behavior; `./vendor/bin/pint` reports no formatting changes for modified PHP files.
12. **REQ-012:** An admin can load a selected type into the right-side form, update its name/description/color without a false duplicate error, and delete it; deletion preserves linked material rows while nulling their `material_type_id`.
13. **REQ-013:** The material create/edit type selector has a `Neu hinzufügen` link beside it that opens the material type management page; public material search continues to expose the related type name and color in its payload.
