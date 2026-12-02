# Implementation Plan: Searchbar Multi-Search

**Date**: 2026-12-02 | **Spec**: `.claude/specs/10-searchbar-multi-search.md`

## Summary

Replace the admin Project-only search with a directly openable, filterable page and an AJAX navbar dropdown for Projects, Users, and Materials. Free-text search prioritizes Projects `project_name`/`auftragsnummer_zt`/`auftragsnummer_zf`, Users `name`/`email` only, and Materials `name`/`description`/`code`, with documented related names retained for Projects and Materials; Users' department/company are filters only. Reuse existing Eloquent models and module/access conventions; add a focused request validator and search service to centralize query parsing, scope prefixes, exact-match ranking, grouped counts, filters, and suggestions. Keep `keyword` compatible while making `q` canonical, and do not add schema or dependencies.

The source spec has 15 testable Definition-of-Done entries but no `REQ-XXX` labels. For end-to-end traceability, this plan labels those entries `REQ-001` through `REQ-015` in their original order without changing the source spec.

## Technical Context

**Language/Version**: PHP 8.3, Laravel 12  
**Primary Dependencies**: Laravel routing, Form Requests, Eloquent, Blade, vanilla JavaScript, Bootstrap 5, Pest, Laravel Pint; no new Composer packages  
**Storage**: Existing MySQL tables/models for Projects, Users, Materials, and relations; no schema changes  
**Testing**: Pest feature tests using the configured MySQL test database; targeted PHPUnit/Pest commands and Laravel Pint  
**Target Platform**: Server-rendered Laravel admin interface with an AJAX JSON suggestion endpoint  
**Performance Goals**: Bound dropdown result sizes; eager-load only display relations; avoid N+1 queries; paginate type results; avoid counts or queries against disabled modules  
**Constraints**: All endpoints remain under `auth` + `role:admin`; honor `projects`, `teams`, and `tablar` feature/module access; use German-first UI and existing ZT colors/cards; preserve legacy `keyword`; no new user active-state schema, search index, service provider, CSS framework, or dependency.

## Constitution Check

- **Existing architecture**: PASS — centralized Laravel routes, controller/Form Request/service/Eloquent/Blade flow.
- **Authorization and module availability**: PASS — retain admin middleware and only search enabled/readable modules; gate edit links by write access.
- **Query safety and data minimization**: PASS — bind and escape user terms, group OR expressions, return bounded display fields, and never serialize credentials.
- **Localization and UI**: PASS — German-first and English translations; Bootstrap 5 and existing ZT styling/palette only.
- **Scope and compatibility**: PASS — no database changes or packages; keep `keyword` as a compatibility alias and do not add user activation state.
- No standalone `constitution.md` exists. This check follows repository rules in `CLAUDE.md`, the approved feature spec, and existing Laravel patterns.

## Applied Guidelines

- No matching migration/transformation guideline applies; this is a Laravel feature addition, not a framework migration.
- Follow `CLAUDE.md` conventions for route grouping, module flags, German-first text, Bootstrap/Tailwind usage, Pest, and Pint.
- The source spec contains the feature-specific search, privacy, query-parameterization, and visual constraints; no design artifacts or new technology choices are required.

## Implementation Steps

### Phase 1: Foundational tests and request contract

#### Step 1.1: Capture admin search route and input behavior
- **Requirements**: REQ-001, REQ-002, REQ-004, REQ-013
- **Design inputs**: Feature spec; existing `routes/web.php`, `Admin\HomeController`, and Pest feature-test conventions.
- **Description**: Add focused tests for admin-only access, the existing `/admin/search` route, `q` and legacy `keyword`, optional type scope, and direct filter-only browsing. Keep the tests constrained to feature behavior; use existing module/role fixtures.

#### Step 1.2: Add validated search request and shared query service
- **Requirements**: REQ-002, REQ-006, REQ-007, REQ-008, REQ-009, REQ-013
- **Design inputs**: Existing Project/User/Material schemas and relationships; searchable fields and filter limits in the feature spec.
- **Description**: Create `app/Http/Requests/AdminSearchRequest.php` and `app/Services/Admin/GlobalSearchService.php`. Validate optional text/scope/sort/filter/page inputs; normalize prefixes; build per-type queries against existing columns/relations; rank exact IDs/emails; produce bounded suggestions, counts, and display-safe snippets. Support filter-only queries and omit disabled modules.

### Phase 2: Backend routes and search result contracts

#### Step 2.1: Wire the full-results and suggestion controller actions
- **Requirements**: REQ-001, REQ-002, REQ-003, REQ-006, REQ-009, REQ-012, REQ-013
- **Design inputs**: Existing admin route group and `HomeController::search`; shared request/service from Step 1.2.
- **Description**: Update `routes/web.php` with the protected suggestions route while reusing `/admin/search`. Update `app/Http/Controllers/Admin/HomeController.php` to render grouped/type results and return bounded JSON suggestions. Preserve `keyword`, apply module availability/access before querying, and pass filters/counts/snippets/available actions to views.

### Phase 3: User story 1 — directly openable full search/filter page

#### Step 3.1: Implement per-type filtering, counts, pagination, and sorting
- **Requirements**: REQ-003, REQ-004, REQ-005, REQ-006, REQ-007, REQ-009
- **Design inputs**: Existing tables and relations; filter definitions from the feature spec.
- **Description**: Build All and single-type datasets in the search service/controller. Limit direct free-text fields to Projects `project_name`/`auftragsnummer_zt`/`auftragsnummer_zf`, Users `name`/`email`, and Materials `name`/`description`/`code`; retain documented related-name matching for Projects and Materials. Support Projects status/date/assignee/has-Positions/has-Bauteile filters; Users admin/user type, role, company, and department (not free-text search); Materials Lager/type/quantity/date/supplier/active-state filters. Preserve all query state across tabs/pagination; apply relevance or newest ordering; keep the All view limited to five per enabled type.

#### Step 3.2: Build the results cards, filter controls, and empty states
- **Requirements**: REQ-003, REQ-004, REQ-005, REQ-007, REQ-011, REQ-012
- **Design inputs**: Existing `resources/views/admin/home/search.blade.php`, admin index card patterns, established ZT palette, and translation conventions.
- **Description**: Update `resources/views/admin/home/search.blade.php` with top count tabs, grouped All sections, per-type clickable cards, a left filter column, right results column, integrated text/filter forms, sort controls, pagination, and no-results/spelling suggestions. Cards navigate directly to the entity destination rather than showing separate Open/Edit buttons. Add `lang/de/search.php` and `lang/en/search.php`. Match the time page's ZT tabs/card treatment and existing colors; do not introduce a palette.

### Phase 4: User story 2 — scoped navbar search dropdown

#### Step 4.1: Add accessible dropdown interactions and context defaults
- **Requirements**: REQ-003, REQ-008, REQ-009, REQ-010, REQ-011, REQ-014
- **Design inputs**: Existing desktop/mobile search forms in `resources/views/admin/partials/navbar.blade.php`; existing `admin.layouts.index` asset loading; suggestion JSON from Step 2.1.
- **Description**: Update the navbar forms to use `q`, constrain the desktop search width in `public/css/admin.css`, add scope chips and a bounded results region, and implement `public/js/admin/search.js` for debounced queries, stale-request cancellation, keyboard interaction, prefix parsing, and full-results navigation. Expose a safe current-route context from `resources/views/admin/layouts/index.blade.php` so Materials/Lager screens can default to Materials without hiding All.

### Phase 5: Polish and verification

#### Step 5.1: Complete focused Pest coverage and browser smoke checks
- **Requirements**: REQ-001 through REQ-014
- **Design inputs**: All feature journeys and acceptance checks in the approved spec.
- **Description**: Complete `tests/Feature/AdminGlobalSearchTest.php` for both controller actions, authorization/module behavior, all scopes/relations/filters, exact ranking, prefixes, pagination, filter-only browsing, empty state, and compatibility. Run browser smoke coverage for desktop/mobile dropdown and direct full-page access where browser tooling is available.

#### Step 5.2: Run formatting and regression verification
- **Requirements**: REQ-001 through REQ-015
- **Design inputs**: Focused Pest results, route-list checks, and modified-file list.
- **Description**: Run the targeted feature test, relevant existing material/project/user tests if their fixtures overlap, `php artisan route:list` checks, `git diff --check`, and `./vendor/bin/pint` on changed PHP. Confirm no migration/dependency changes and report any environment-limited browser checks.

## Project Structure

```text
app/
  Http/Controllers/Admin/HomeController.php
  Http/Requests/AdminSearchRequest.php
  Services/Admin/GlobalSearchService.php
lang/
  de/search.php
  en/search.php
public/js/admin/search.js
resources/views/
  admin/home/search.blade.php
  admin/layouts/index.blade.php
  admin/partials/navbar.blade.php
routes/web.php
tests/Feature/AdminGlobalSearchTest.php
```

## Testing Strategy

- **appType**: Server-rendered HTML with a JSON suggestion endpoint and vanilla JavaScript interactions.
- **Critical user journeys**:
  1. An admin opens `/admin/search` directly, enters text, and sees grouped results/counts.
  2. An admin opens a single entity tab, applies its filters with or without text, sorts, and paginates without losing state.
  3. An admin searches with `p:`, `u:`, or `m:` and sees results restricted to the matching type.
  4. An exact project order number or email ranks its record first.
  5. An admin uses the navbar dropdown on desktop/mobile and navigates to a selected suggestion or full results.
  6. Disabled modules do not appear in results; unauthenticated/non-admin users cannot reach either endpoint.
- **primaryValidationStack**: Pest against configured MySQL and route checks; browser smoke test with available Playwright/browser tooling.
- **fallbackMatrix**:
  - `infra-tier`: configured MySQL test database → do not substitute SQLite for relation/query assertions if the MySQL service is unavailable; report the blocked test clearly.
  - `browser-tier`: configured Playwright/browser tooling → Pest HTTP/JSON and Blade assertions; gap: real keyboard/mobile rendering remains unverified.
- **Environment requirements**: PHP 8.3, Composer dependencies, configured MySQL `zimatech_test`; browser validation requires installed/available Playwright tooling. No Docker or external service is required by the feature itself.
- **knownGaps**: No standalone `constitution.md`, knowledge graph, or architecture artifact was present; repository research and constraints are grounded in `CLAUDE.md`, the feature spec, and existing source. No schema flag supports User active/inactive, so that filter is intentionally omitted rather than adding lifecycle behavior.
- **Test data strategy**: Use Pest `RefreshDatabase`; create per-test projects, users, materials, and related records with unique names/order numbers; authenticate admins and explicitly toggle module config for disabled-module checks.
- **Acceptance criteria**: Every REQ mapped below has at least one route, feature-test, UI, or formatting proof. Targeted tests and Pint must pass; no migrations or new dependencies are introduced.
- **Validation review expectations**: Check scoped and global result counts, query-state persistence, safely escaped snippets, route-level authorization, and no exposure of password/credential fields. Confirm styling uses existing admin conventions.
- **Legacy Test Assets**: Existing Pest feature suites are available. No search-specific browser suite or test file exists; create the focused Pest feature suite and use browser smoke validation only when tooling is available.

## Implementation Tasks

### Phase 1: Foundational tests and request contract
- [x] T001 [Plan:1.1] Create `tests/Feature/AdminGlobalSearchTest.php` with focused route/auth tests and baseline assertions for `q`, legacy `keyword`, empty direct open, and `type`-scoped browse.
- [x] T002 [Plan:1.2] Create `app/Http/Requests/AdminSearchRequest.php` to validate optional `q`/`keyword`, scope, entity filters, sort, and bounded pagination while allowing filter-only browse requests.
- [x] T003 [Plan:1.2] Create `app/Services/Admin/GlobalSearchService.php` with safe query normalization, `p:`/`u:`/`m:` parsing, escaped parameterized terms, module-aware query builders, and safe result shaping.
- [x] T004 [Plan:1.2] Add exact project order-number/email matching, deterministic relevance ranking, match snippets, counts, and bounded suggestion results to `app/Services/Admin/GlobalSearchService.php`.

### Phase 2: Backend routes and search result contracts
- [x] T005 [Plan:2.1] Register `GET /admin/search/suggestions` in `routes/web.php` under the existing `auth` + `role:admin` group; keep the existing `/admin/search` route and name.
- [x] T006 [Plan:2.1] Update `app/Http/Controllers/Admin/HomeController.php` to validate through `AdminSearchRequest`, delegate search/suggestions to `GlobalSearchService`, return bounded JSON for suggestions, and pass the full-results contract to `admin.home.search`.

### Phase 3: User story 1 — directly openable full search/filter page
- [x] T007 [Plan:3.1] Implement grouped All counts/top-five results and single-type result pagination/sort in `app/Services/Admin/GlobalSearchService.php`, preserving query/filter state and suppressing disabled modules.
- [x] T008 [Plan:3.1] Implement Projects status/date/assignee/relationship-presence filters, Users admin/user-role/company/department filters, and Materials Lager/type/quantity/date/supplier/active filters in the search service using existing schema only.
- [x] T009 [Plan:3.2] Update `resources/views/admin/home/search.blade.php` with direct-open text/filter forms, top count tabs, left filters/right results columns, grouped sections, clickable entity cards, sort/pagination, and actionable empty/spelling states using the time page's ZT/Bootstrap styling.
- [x] T010 [Plan:3.2] Add German and English search strings in `lang/de/search.php` and `lang/en/search.php` for scopes, filters, controls, counts, accessibility, and empty states.

### Phase 4: User story 2 — scoped navbar search dropdown
- [x] T011 [Plan:4.1] Update `resources/views/admin/partials/navbar.blade.php` and `public/css/admin.css` with desktop/mobile `q` forms, a compact desktop search width, scope chips, accessible suggestions region, and full-results links.
- [x] T012 [Plan:4.1] Add `public/js/admin/search.js` to debounce input, abort stale requests, rerun by selected scope, support prefixes and keyboard controls, and navigate to result/full-search URLs.
- [x] T013 [Plan:4.1] Update `resources/views/admin/layouts/index.blade.php` to load the search script and expose a safely encoded page context for defaulting Materials/Lager screens to Materials while retaining All.

### Phase 5: Polish and verification
- [x] T014 [Plan:5.1] Expand `tests/Feature/AdminGlobalSearchTest.php` to cover documented free-text fields (including Users name/email only), related Project/Material fields, exact-match priority, prefixes, module filters, entity filters, pagination, filter-only access, suggestions, no-results actions, and authorization.
- [ ] T015 [Plan:5.1] Smoke-test direct page and desktop/mobile dropdown flows; confirm existing ZT color grading/card patterns and no unintended edit/open access. (Browser smoke test not run: permission to start the local app was denied.)
- [x] T016 [Plan:5.2] Run targeted Pest tests and relevant regression tests, verify route middleware with `php artisan route:list`, run `git diff --check`, and format changed PHP with `./vendor/bin/pint`.

## Requirement Mapping

| REQ ID | Description | Plan Items | Implementation Evidence |
|--------|-------------|------------|------------------------|
| REQ-001 | Keep both search endpoints admin-only | 1.1, 2.1, 5.1, 5.2 | `routes/web.php`, `AdminGlobalSearchTest.php` |
| REQ-002 | Use `q` while preserving legacy `keyword` | 1.1, 1.2, 2.1 | `AdminSearchRequest.php`, `HomeController.php`, navbar, feature test |
| REQ-003 | All tab groups enabled entity results with counts and top-five sections | 2.1, 3.1, 3.2 | `GlobalSearchService.php`, search view, feature test |
| REQ-004 | Direct-open full search/filter page and type tabs, including blank-text browse | 1.1, 1.2, 3.1, 3.2 | Request/service, search view, feature test |
| REQ-005 | Type counts, pagination state, and relevance/newest sorting | 1.2, 3.1, 3.2 | Service/controller, search view, feature test |
| REQ-006 | Search specified direct fields (Users name/email only) and documented Project/Material related names; respect module availability | 1.2, 2.1, 3.1, 5.1 | Service, `routes/web.php`, relation fixtures/tests |
| REQ-007 | Provide entity-specific filters for Project/User/Material | 1.2, 3.1, 3.2, 5.1 | Service, search view, feature tests |
| REQ-008 | Parse prefixes and rerun scope chips | 1.2, 4.1 | Service, navbar, JavaScript, feature/browser tests |
| REQ-009 | Rank exact business order number/email matches first | 1.2, 3.1, 5.1 | Service and exact-match feature tests |
| REQ-010 | Default Materials on Materials pages while preserving All | 4.1 | Admin layout context, navbar JavaScript, browser test |
| REQ-011 | Render safe result details and authorized quick actions | 2.1, 3.2, 4.1, 5.1 | Controller/service, search Blade, authorization tests |
| REQ-012 | Show spelling guidance and all-types action for empty scoped results | 3.2, 5.1 | Search Blade/translations and empty-state feature tests |
| REQ-013 | Pest coverage for controller, query, filter, scope, and access behavior | 1.1, 5.1, 5.2 | `tests/Feature/AdminGlobalSearchTest.php`, test results |
| REQ-014 | Verify keyboard, mobile, desktop dropdown and direct navigation | 4.1, 5.1 | Navbar, `public/js/admin/search.js`, browser smoke evidence |
| REQ-015 | Pass Pint on changed PHP | 5.2 | Pint validation result |
