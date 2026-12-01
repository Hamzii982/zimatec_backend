# Spec: Material QR Code Export

## Overview
Add a Lagerverwaltung entry point for a global, paginated material selector with filters for material name, description, article number/QR scan value, type, Lager, and Fach/Tablar. Type and Lager filters use select controls populated from existing records. Admins can select materials across pages and open a print-ready A4 label sheet with each material's existing QR code. Print both Artikelnummer and material name when the article number exists; otherwise print only the name. The layout targets about 50 compact labels per page (around 0.5-inch QR codes where legibility permits), but scan reliability takes priority over an exact count. This gives the shop floor a practical way to produce small, scannable labels without changing the existing material-scanning flow.

## Module flag
`tablar` — already enabled in `config/modules.php`. Keep it enabled; guard the new routes with the existing `config('modules.tablar')` check and `module:tablar,read` middleware.

## Depends on
- Existing `materials` catalogue fields: `name`, `description`, `code` (Artikelnummer), `type`, `lager_id`, and `shelf_id`.
- Existing `Material`, `MaterialType`, `Lager`, and `Shelf` models and their relationships.
- Existing `materials.scan` route and individual QR generation in `App\Http\Controllers\Admin\TablarController`; printed codes must encode the same `route('materials.scan', ['material' => $material->id])` value.
- Existing admin routes protected by `auth` and `role:admin`, and the `tablar` read-access gate.

## Routes
Register inside the existing admin group and the `if (config('modules.tablar'))` / `module:tablar,read` block:

- `GET /admin/materials/qr-codes` (`admin.materials.qr-codes.index`) — display the searchable, paginated, global material selector — `admin`.
- `POST /admin/materials/qr-codes/print` (`admin.materials.qr-codes.print`) — validate selected material IDs and render their print-ready QR labels — `admin`.

The existing individual QR download route remains unchanged.

## Database changes
No database changes. The existing materials table already contains the required article number, description, type, Lager, and shelf fields; no QR value needs to be persisted because it is generated from the existing scanner route.

## Eloquent models
- No model changes. Reuse `Material`, `Lager`, and `Shelf` and their existing relationships.

## Controllers
- **Modify:** `App\Http\Controllers\Admin\TablarController`
  - Add a QR-export index action that filters across all materials by name/description, article number and the existing QR scan URL/value, selected MaterialType and Lager IDs, and shelf/Tablar name; eager-load related data and provide MaterialType and Lager options for dropdowns.
  - Add a print action that receives validated selected material IDs, loads the corresponding materials with Lager/shelf data, and generates SVG QR codes using the existing scan URL payload.
- **Create:** `App\Http\Requests\PrintMaterialQrCodesRequest` — validate a non-empty array of distinct existing material IDs with a reasonable maximum selection size; reject malformed or empty submissions with standard validation errors.
- **Create:** `App\Http\Requests\MaterialQrCodeIndexRequest` — validate selector filter inputs and selected IDs retained across pagination.

## Middleware / Policies
No new middleware or policy changes. Both routes must remain behind `auth`, `role:admin`, and the existing `module:tablar,read` gate.

## Views
- **Create:** `resources/views/admin/tablar/qr-codes/index.blade.php` — extends `admin.layouts.index`; German-first, searchable/paginated material cards with type and Lager select controls, shelf filter, and selection count. Preserve selected materials across pagination and filters; provide a print action for the complete selection. Use the same zt design and bootstrap styling.
- **Create:** `resources/views/admin/tablar/qr-codes/print.blade.php` — extends `admin.layouts.index`; renders selected QR codes with the Artikelnummer and material name beneath each QR when the code exists, and the name alone otherwise. Use a naturally flowing A4 table layout that moves intact rows to the next page only when they do not fit; do not hard-break pages every 50 labels. Include print-only styles and a control to invoke browser printing.
- **Modify:** `resources/views/admin/partials/sidebar.blade.php` — add a QR label export link inside the existing Lager Management menu.
- **Modify:** `resources/views/admin/tablar/show.blade.php` — add a button in the existing material QR panel linking to the global QR label selector.
- Add German and English labels/help text to `lang/de/tablar.php` and `lang/en/tablar.php`.
- Aim for approximately 50 labels per A4 page and QR images around 0.5 inch where possible; use tight but printable spacing and let QR dimensions/page count grow as needed for reliable scanning. Do not silently crop labels or QR codes. Avoid fixed 50-label page groups and forced page breaks.
- Consistent styling

## Files to change
- `routes/web.php` — register the guarded list and print routes.
- `app/Http/Controllers/Admin/TablarController.php` — add selector filtering/pagination and print rendering actions.
- `resources/views/admin/partials/sidebar.blade.php` — add the Lager Management entry.
- `resources/views/admin/tablar/show.blade.php` — add the export button beside the existing individual QR download.
- `lang/de/tablar.php` — add German QR export strings.
- `lang/en/tablar.php` — add matching English strings.

## Files to create
- `app/Http/Requests/PrintMaterialQrCodesRequest.php`
- `app/Http/Requests/MaterialQrCodeIndexRequest.php`
- `resources/views/admin/tablar/qr-codes/index.blade.php`
- `resources/views/admin/tablar/qr-codes/print.blade.php`
- `tests/Feature/MaterialQrCodeExportTest.php`

## New composer packages
No new dependencies. Reuse the installed `simplesoftwareio/simple-qrcode` package.

## Rules for implementation
- Follow MVC: routes → controllers (Form Requests for validation) → Eloquent models → Blade views.
- Use route model binding where possible.
- All admin routes wrapped in `role:admin`.
- Check `config('modules.tablar')` before registering module-scoped routes.
- Use Laravel Pint style (`./vendor/bin/pint`) before commit.
- Parameterised Eloquent queries only — no raw SQL strings with user input. Escape wildcard characters where needed for LIKE filters.
- German UI strings first; add English translations.
- Use Bootstrap 5 + Tailwind v4 utilities already in the project; do not introduce a new CSS framework.
- No new service providers unless absolutely required.
- Preserve the current QR payload exactly: generate from `route('materials.scan', ['material' => $material->id])`; do not introduce a second QR format or change the individual download behavior.
- Search should support name/description, article number, and the current QR scan URL/value, plus separate type, Lager-name, and Fach/Tablar filters.
- Keep selected material IDs when navigating pagination or changing filters. Validate IDs server-side and render only selected materials in the print view.
- Print the value from `materials.code` and the material name when the code is present; if it is absent, print only the name.
- Print with A4 page sizing and sufficient quiet space around QR modules. Treat 50 labels and 0.5-inch QR codes as targets, not hard limits; scanning reliability takes priority, and labels must not be clipped. Use natural page flow without a forced page break after each fixed-size batch.

## Definition of done
1. `php artisan route:list` shows the two new admin routes, and both are absent when the `tablar` module is disabled.
2. Unauthenticated users and authenticated non-admin or tablar-read-denied users cannot access either route.
3. The selector renders all materials across Lagern, is paginated, and filters correctly by name, description, article number/current QR scan value, type, Lager, and Fach/Tablar.
4. Selecting materials and navigating to another page or changing filters retains the selection; the displayed count and print submission match the selected IDs.
5. Empty, duplicate, malformed, or nonexistent selection IDs are rejected with validation errors; unrelated materials are never included in the print sheet.
6. The print view generates the same scanner URL value as the existing individual QR download and shows each selected article number beneath its QR, with a clear marker when `code` is missing.
7. Print CSS targets A4 and approximately 50 labels per page without clipping or creating a mostly empty page because a fixed 50-label block overflows. Long names wrap compactly; browser pagination moves a complete row to the next page when needed, and a manual print/scan check confirms labels remain scannable.
8. The Lager Management link and material detail QR panel button both open the global selector.
9. `php artisan test --filter=MaterialQrCodeExportTest` passes, including at least one Pest test for each new controller action and coverage for filters, pagination selection retention, authorization, QR payload, and article-number labels.
10. `./vendor/bin/pint` reports no formatting changes for modified PHP files.
