# Research: Material Type Module

## Legacy type equivalence
- **Decision:** Trim surrounding whitespace and merge values case-insensitively during backfill, using the first encountered non-empty value as the display name.
- **Rationale:** The user confirmed that capitalization and whitespace variants should represent one material type.
- **Alternative considered:** Preserve every exact stored string as a separate type. Rejected per user preference.

## Existing repository constraints
- Material categories currently use nullable `materials.type`; warehouse categories use the separate `lagers.type` column.
- Admin routes are in `routes/web.php` under the `tablar` flag. The literal `/admin/lager/types` route must precede `/admin/lager/{id}`.
- Current test command is `composer run test`, running Pest against configured MySQL test database `zimatech_test`.
- No standalone `constitution.md`, knowledge graph, topology, or feature-specific architecture artifact exists. Use the approved feature spec, root `CLAUDE.md`, and the existing MVC patterns as design inputs.
- Docker daemon and Node.js are available. Baseline `composer run test`: 96 passed, 2 failed (pre-existing `MachineLogsTest::it_displays_machine_weekly_records_for_the_selected_week` and `TablarSheetCutTest::cut_no_remainder_when_one_axis_full`); 468 assertions.
- Existing tests are Pest feature tests; no Playwright suite or browser-E2E assets were found.
