# Implementation Plan: Material Type Module

**Date**: 2026-12-01 | **Spec**: `.claude/specs/08-material-type-module.md`

## Summary

Replace the material catalogue's free-text type with a managed `MaterialType` relation. Backfill existing values into a new table, provide an admin list/create screen and dashboard entry point, then update existing material workflows, filters, charts, QR cards, and search payloads without changing warehouse `Lager.type` or breaking the current JSON `type` name.

## Technical Context

**Language/Version**: PHP 8.3, Laravel 12  
**Primary Dependencies**: Laravel routing, Eloquent, Form Requests, Blade, Pest, Laravel Pint; no new Composer packages  
**Storage**: MySQL; add `material_types`, add nullable `materials.material_type_id`, backfill, and remove `materials.type`  
**Testing**: `composer run test`; focused `php artisan test --filter=MaterialTypeModuleTest`; configured MySQL test database `zimatech_test`  
**Target Platform**: Server-rendered Laravel application with JSON material-search endpoints  
**Performance Goals**: Eager-load material types on list/search results; perform aggregate stock-by-type query without N+1 reads  
**Constraints**: Preserve existing JSON `type` display value; keep null/blank materials unassigned; merge legacy values by trim + case-insensitive comparison; do not modify `Lager.type`; all management endpoints stay under `tablar` feature and access gates.

## Constitution Check

- **Existing architecture**: PASS — use existing Laravel MVC, Eloquent, Form Requests, Blade, and centralized `routes/web.php`.
- **Authorization**: PASS — admin group remains `auth` + `role:admin`; list uses `module:tablar,read`, create uses `module:tablar,write`.
- **Data integrity**: PASS — nullable FK preserves untyped materials; backfill precedes dropping the old column; rollback restores display values.
- **Localization and UI**: PASS — German-first and English strings in existing tablar translation files; Bootstrap 5 and existing ZT patterns.
- **Scope and compatibility**: PASS — no packages, service providers, or module default changes; do not alter warehouse type semantics.
- No standalone `constitution.md` exists. This check follows repository guidance in `CLAUDE.md` and the approved feature spec.

## Applied Guidelines

- No matching migration/transformation guideline applies; this is a Laravel schema/data migration, not a framework migration.
- Use parameterized query-builder operations for legacy type data; validate new colors as six-digit hex values.
- Follow existing route flag/middleware, Pest, translation, and Pint conventions.

## Implementation Steps

### Phase 1: Foundational persistence

#### Step 1.1: Add focused behavior tests
- **Requirements**: REQ-001, REQ-002, REQ-003, REQ-004, REQ-005, REQ-007, REQ-008, REQ-009, REQ-011
- **Design inputs**: Approved spec; existing `MaterialModuleTest`, `MaterialQrCodeExportTest`, and `TablarFilterTest` conventions.
- **Description**: Create `tests/Feature/MaterialTypeModuleTest.php` with coverage for migration/backfill where safely testable, route/middleware access, type creation and validation, material assignment/filtering, QR selector behavior, and preservation of the JSON type-name field. Record known unrelated baseline failures separately rather than changing those behaviors.

#### Step 1.2: Create material type schema and Eloquent relationship
- **Requirements**: REQ-002, REQ-003, REQ-007
- **Design inputs**: Existing `materials` migration and `Material` model; legacy matching decision in `research.md`.
- **Description**: Add `MaterialType` and the migration that creates the table, adds nullable `material_type_id`, performs deterministic case-insensitive/trimmed backfill, and only then drops `materials.type`. Implement rollback that restores each material's type name before removing the new relation. Do not change `Lager.type`.

### Phase 2: Admin type management

#### Step 2.1: Add protected material type CRUD routes and controller
- **Requirements**: REQ-001, REQ-004, REQ-005, REQ-012
- **Design inputs**: Existing admin route group and `config('modules.tablar')` routing pattern.
- **Description**: Add `SaveMaterialTypeRequest`, `Admin\MaterialTypeController`, and list/edit/create/update/delete routes under the tablar flag. Use read/write module middleware, and register literal `/lager/types` before `/lager/{id}` to avoid route capture. Deletion must detach materials within a transaction.

#### Step 2.2: Build the admin type list/create/edit screen
- **Requirements**: REQ-004, REQ-005, REQ-010, REQ-012
- **Design inputs**: Existing `admin.layouts.index`, Lager dashboard styles, German and English tablar translations.
- **Description**: Create `resources/views/admin/lager/types/index.blade.php` with the type list on the left and create/edit form on the right. Add edit and confirmed delete row actions, localized feedback, and the dashboard button. Use Bootstrap/ZT styling and the established palette.

### Phase 3: Relational material type integration

#### Step 3.1: Update admin material CRUD, filters, and displays
- **Requirements**: REQ-007, REQ-010, REQ-013
- **Design inputs**: Existing admin material controller, form modal, dashboard, material show view, and row-edit JavaScript.
- **Description**: Replace string `type` input/persistence/filtering with `material_type_id`; display related type name/color; provide a quick-add link beside the type selector; eager-load available types and material relations. Update dashboard stock aggregation and chart colors, and keep unassigned stock explicit.

#### Step 3.2: Update QR and search integrations
- **Requirements**: REQ-008, REQ-009
- **Design inputs**: Existing QR selector query/view, public material search response, and AI `MaterialSearchTool`.
- **Description**: Search/filter through `materialType.name`, render the configured color in QR cards, and keep the existing response key `type` as the display name while adding the related ID/color. Avoid confusing material type with `Lager.type`.

### Phase 4: Verification and polish

#### Step 4.1: Verify feature behavior and regressions
- **Requirements**: REQ-001 through REQ-013
- **Design inputs**: All feature journeys and the baseline in `research.md`.
- **Description**: Run the focused feature test, relevant material/QR/filter test files, route-list checks, and Pint for changed PHP. Confirm migration up/down behavior on a safe test database. Do not fix or conceal the two documented baseline failures unless this feature introduces a regression.

## Project Structure

```text
app/
  Http/Controllers/Admin/MaterialTypeController.php
  Http/Requests/SaveMaterialTypeRequest.php
  Models/MaterialType.php
database/migrations/
  2026_12_01_110510_normalize_material_types.php
resources/views/admin/lager/types/index.blade.php
tests/Feature/MaterialTypeModuleTest.php
```

## Testing Strategy

- **appType**: Mixed server-rendered HTML and JSON responses.
- **Critical user journeys**:
  1. Admin opens Material Types, creates a valid named/color-coded type, and sees it in the list.
  2. Admin edits a type from the left-hand list using the right-side form, then deletes a type and verifies linked material rows remain with null `material_type_id`.
  3. Existing material type values are migrated to a foreign key, including merging whitespace/case variants; rollback restores the old text values.
  4. Admin assigns the new type to a material, edits it, filters by it, and sees its colored label on list/show/QR views.
  5. Public material search and AI material search return the related type name under the existing `type` response key.
  6. Non-admin or insufficiently authorized users cannot view/create/edit/delete types.
- **primaryValidationStack**: Pest feature tests against configured MySQL, plus Playwright browser smoke flow for the admin HTML page if Playwright is installed/configured; route-list and Laravel Pint checks.
- **fallbackMatrix**:
  - `infra-tier`: configured MySQL test database (Docker daemon is available) → do not downgrade to SQLite for this migration; document any MySQL availability failure rather than treating SQLite as equivalent.
  - `browser-tier`: Playwright (Node.js is available) → Laravel/Pest HTTP feature tests if browser installation/configuration fails; gap: actual browser rendering and interaction remain unverified.
- **Environment requirements**: PHP 8.3, Composer dependencies, MySQL `zimatech_test`, Docker daemon available, Node.js v24 available. No external API or message broker is used.
- **knownGaps**: No existing browser-E2E suite. Current baseline has two unrelated failures: MachineLogs weekly record property assertion and Tablar sheet remainder `sibling_group_id`; baseline full suite is not green.
- **Test data strategy**: Use Pest test database and per-test `RefreshDatabase`/transaction patterns already in the feature suite; create unique type names and clean through database rollback. Do not inspect or mutate production records for migration checks.
- **Acceptance criteria**: Every listed journey must pass its focused feature/browser test; migration and rollback preserve category names; deleting a type preserves materials and clears the FK; route and formatting checks pass; no newly failing existing material tests.
- **Validation review expectations**: Confirm all `REQ-001`–`REQ-013` map to executable tests or schema/route checks; compare failures to the recorded baseline; ensure `Lager.type` behavior remains unchanged.
- **Unit/integration infrastructure**: Reuse Pest/Laravel and existing MySQL configuration; no new packages. Use factory/fixture setup per test and built-in authenticated-user helpers. Migration tests must run only on the test database.
- **Legacy Test Assets**: Existing Pest feature suites are discovered. No legacy browser E2E assets found; migration decision: N/A.

## Implementation Tasks

### Phase 1: Foundational persistence
- [x] T001 [Plan:1.1] Add focused feature tests in `tests/Feature/MaterialTypeModuleTest.php` for admin type list/create/edit/delete, validation, authorization, FK detachment, material type assignment/filtering, and JSON type-name compatibility.
- [x] T002 [Plan:1.2] Create `App\Models\MaterialType`, add the `Material::materialType()` relation, and write `database/migrations/2026_12_01_110510_normalize_material_types.php` with safe backfill, foreign key, legacy-column removal, and rollback restoration.

### Phase 2: Admin type management
- [x] T003 [Plan:2.1] Add `SaveMaterialTypeRequest`, `Admin\MaterialTypeController` list/edit/create/update/delete actions, and guarded routes in `routes/web.php`; detach materials on type deletion.
- [x] T004 [Plan:2.2] Create `resources/views/admin/lager/types/index.blade.php` with list-left/form-right layout and edit/delete actions; update translations and dashboard button.

### Phase 3: Relational material type integration
- [x] T005 [Plan:3.1] Update `app/Http/Controllers/Admin/TablarController.php`, `resources/views/admin/tablar/index.blade.php`, `resources/views/admin/tablar/show.blade.php`, `resources/views/admin/tablar/dashboard.blade.php`, and `public/js/admin/tablar/index.js` to store, filter, edit, and display related types and colors; add the type quick-add link.
- [x] T006 [Plan:3.2] Update `app/Http/Controllers/TablarController.php`, QR filtering/card rendering in `resources/views/admin/tablar/qr-codes/index.blade.php`, and `app/Services/AI/Tools/MaterialSearchTool.php` to query/display related types while retaining the existing JSON `type` name.

### Phase 4: Verification and polish
- [x] T007 [Plan:4.1] Run `php artisan test --filter=MaterialTypeModuleTest` and relevant material, QR, and Tablar filter Pest suites; verify migration/rollback only against the test database and record any baseline-only failures.
- [x] T008 [Plan:4.1] Run `php artisan route:list` checks and `./vendor/bin/pint` on changed PHP; verify the new routes are module-gated and the dashboard/material pages render without changing warehouse type behavior.

## Requirement Mapping

| REQ ID | Description | Plan Items | Implementation Evidence |
|--------|-------------|------------|------------------------|
| REQ-001 | Guard material type list/edit/create/update/delete routes by admin and tablar read/write gates | 2.1, 4.1 | `routes/web.php`, `MaterialTypeModuleTest.php` |
| REQ-002 | Backfill normalized legacy values to `material_types` FK | 1.1, 1.2, 4.1 | migration, `MaterialTypeModuleTest.php` |
| REQ-003 | Restore legacy text type values during migration rollback | 1.2, 4.1 | migration and migration verification |
| REQ-004 | Admin can list types and create one | 1.1, 2.1, 2.2 | controller, request, list view, feature tests |
| REQ-005 | Reject normalized duplicate names and invalid colors | 1.1, 2.1 | Form Request and feature tests |
| REQ-006 | Add dashboard button and typed stock chart | 2.2, 3.1 | dashboard Blade/controller and feature tests |
| REQ-007 | Store/filter/show material types via FK | 1.1, 3.1 | Material model, admin controller/views/JS, feature tests |
| REQ-008 | Keep QR type filter usable and display type color | 3.2 | QR controller/view and feature tests |
| REQ-009 | Preserve type name in public/AI search output with ID/color additions | 3.2 | public controller, AI search tool, feature tests |
| REQ-010 | German/English strings and Bootstrap/ZT visual conventions | 2.2, 3.1 | translation files and Blade views |
| REQ-011 | Focused Pest coverage and Pint validation | 1.1, 4.1 | `MaterialTypeModuleTest.php`, test results, Pint |
| REQ-012 | Edit/delete types with right-side form and material FK detachment | 1.1, 2.1, 2.2, 4.1 | `MaterialTypeController.php`, `SaveMaterialTypeRequest.php`, type list view, feature tests |
| REQ-013 | Add material form quick-add link and verify public type payload compatibility | 1.1, 3.1, 3.2, 4.1 | material form view, public material search controller, feature tests |
