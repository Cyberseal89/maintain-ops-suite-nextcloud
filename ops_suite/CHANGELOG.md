# Changelog

All notable changes to Maintain Ops Suite are documented here.

## [Unreleased]

## [3.36.1] - 2026-11-22
### Fixed — Mandatory `shop_id` and cascading asset code regeneration
- `AssetController::create()` now requires `shop_id` to be a positive integer (`400 Bad Request` `{"message": "shop_id is required"}` when missing, empty, or zero), ensuring every newly created asset receives an asset code.
- `AssetController::update()` now rejects attempts to clear `shop_id` (`null`, empty, or `0`) once set (`400 Bad Request` `{"message": "shop_id cannot be cleared once set"}`).
- Added `AssetCodeService::cascadeRegenerate()` so changing `asset_type`, `shop_id`, or `parent_id` on an existing asset regenerates its own `asset_code`, `system_position`, `depth`, and `hierarchy_path` (consuming one sequence number) and recursively cascades the new prefix, path, and depth across all descendants in a single DB transaction without consuming new sequence numbers for descendants.

## [3.36.0] - 2026-11-20
### Fixed — S1000D information code conformance
MOS info codes were realigned to the S1000D Issue 7 standard, verified against the
Chapter 8.4.1 (Information codes) spec text. Several codes previously used by MOS
denoted entirely different information types in the spec.

| Old code | Old MOS label | New code | S1000D Issue 7 meaning | Spec source |
|---|---|---|---|---|
| 040 | Description and Operation | 040 | Description (relabel only) | unchanged |
| 200 | Maintenance Procedure | 913 | General maintenance procedure | Table 12, Code 900 Miscellaneous |
| 300 | Illustrated Parts Data | 941 | Illustrated parts data (IPD) | Table 12 |
| 900 | Fault Isolation / Fault Description | 410 | General fault description | Table 7, Code 400 |
| 520 | Troubleshooting | 420 | General fault isolation procedure | Table 7, Code 400 |
| 720 | Removal Procedure | 520 | Remove procedure | Table 8, Code 500 |
| 730 | Installation Procedure | 720 | Install procedure | Table 10, Code 700 |

- Operation is the separate 1xx band and is not used by MOS; 040 is now labelled "Description" only.
- 730 (spec meaning: "Connect procedure") is now unused and reserved for future use.
- 300 (spec meaning: "Examinations, tests and checks") is freed by the IPD move and is now the
  default info code for the `test_plan` document category (previously mapped to 520).
- Document category → info code defaults: `sop` → 913, `test_plan` → 300, `fmea` → 410.
- Updated everywhere info codes drive behaviour: `DmcService::INFO_CODES` / `CATEGORY_TO_INFO_CODE`,
  DM type picker and labels, DM templates, step-editor routing, DM renderers, asset S1000D card,
  PM / deficiency / FMEA DM-picker filters, RCM "Generate PM + DM" stub (now creates a 913 DM),
  DocumentationSeeder (seeded MOS SM/OM DMs and their prose), and the in-app User Manual.
- `DmcService::getAssetSns()` queried a non-existent `ops_assets.asset_id_label` column
  (that value is computed at serialization time in `Asset::jsonSerialize()`). It now reads the real
  `asset_code` column and falls back to `ASSET-%04d` when it is null/empty.
  `getUsedVariants()` now uses the `IResult::fetchAll()` API.

**Note:** existing Data Module rows in `ops_documents` still carry the old codes. Migrating them
is a separate, out-of-band DB cleanup step and is not performed by this release.

## [3.35.0] - 2026-11-06
### Changed
- Nextcloud compatibility raised to 27–35 (was capped at 33, so NC34/35 refused to enable the app)
- Main page no longer uses `\OC::$server->get*()` shortcuts (removed in NC34 — page fataled); URLs now passed from PageController
- Offline banner / service worker registration moved from inline `<script>` to `js/ops_suite-sw.js` (no private CSP nonce manager)
- Controller `@NoAdminRequired` / `@NoCSRFRequired` / `@PublicPage` docblock annotations replaced with PHP attributes (298 endpoints)
- Login hook moved from private `\OC\User::postLogin` emitter to a `UserLoggedInEvent` listener
- Migrations no longer use Doctrine `changeColumn()` / `Doctrine\DBAL\Types` (NC35 schema wrapper); use `OCP\DB\Types` and column setters
- ReportController uses `getDatabaseProvider()` on NC28+ instead of deprecated `getDatabasePlatform()`
- Service worker cache key bumped so clients drop stale JS after upgrade

### Fixed
- `AltofleetOfflineCheck` background job and `SeedFailureModes` repair step are now declared in `info.xml` — the previous `registerBackgroundJob`/`registerRepairStep` calls never existed on any NC version, so the repair step never ran and the job was re-queued on every request
- AltoFleet agent upload/download now honours `datadirectory` from config.php instead of assuming `SERVERROOT/data`
- 3D models can be saved without a linked document (`document_id` nullable)

## [2.5.1] - 2026-06-18
### Added
- The Library: "📂 Browse" button on document create/edit form opens a full Nextcloud file browser to attach a file to the revision
- Generic showFileBrowser() helper replaces the SOP-picker-specific pattern — reusable across any form that needs to pick a Nextcloud file
- Revision history table now shows the attached filename as a clickable link to open/view the file

## [2.5.0] - 2026-06-18
### Added
- Sprint 0D: MBSE Stubs — Requirements, Interfaces, and Traceability
- ops_requirements table with auto-generated REQ-{SHOP}-{ASSET}-{SEQ} codes, req types, threshold/objective/unit, verification tracking, and met/degraded/not_met/untested status
- ops_interfaces table with auto-generated IF-{SHOP}-{ASSET}-{SEQ} codes, directed from/to asset linkage, type, specification, standard, canvas ref (populated Sprint 0F)
- ops_req_traceability table linking requirements to any record type with trace type (satisfies/verified_by/allocated_to/derived_from/breaks)
- Requirements list, detail, and form views under new Systems sidebar section
- Interfaces list and form views
- Traceability panel on requirement detail with add/remove links
- MbseController handles all three resources; SystemInterface class named to avoid PHP keyword collision

## [2.4.2] - 2026-06-18
### Changed
- Document form now shows asset dropdown (searchable by asset code and name) for linking
- Revision is now fully automatic — every save auto-advances Rev A→B→C; create starts at Rev A
- Edit form shows "what changed?" field and saves a revision record on every update
- Separate "Add Revision" button removed from document detail — revisions are implicit in edits
- Edit button on detail page relabeled "Edit & Advance Revision" to make behavior clear

## [2.4.1] - 2026-06-18
### Fixed
- Document forms now use correct DOM helpers (formBuilder() reference removed — was causing silent failure on New Document button)
### Changed
- Document Registry renamed to "The Library"
- Shops moved into Platforms page as a second tab — sidebar entry consolidated to "Platforms & Shops"

## [2.4.0] - 2026-06-18
### Added
- Sprint 0C: Document Registry — formal document management with doc numbers, categories, revision history, and approval tracking
- ops_documents and ops_document_revisions tables
- Full CRUD API at /api/documents with nested /revisions endpoints
- Document Registry page in sidebar (Configuration section)
- Documents tab on asset detail panels with inline doc list
- Idempotent POST (local_uuid) for offline sync readiness

## [2.3.3] - 2026-06-18
### Fixed
- Added missing local_uuid property to Deficiency and Procedure entities — SELECT * after migration returned the new column but undeclared properties caused PHP 8.2 dynamic-property errors (HTTP 500 on dashboard and asset creation)

## [2.3.2] - 2026-06-18
### Fixed
- Removed ORDER BY asset_code from AssetMapper::findAll() — column doesn't exist until migrations run, causing HTTP 500 on all asset queries including dashboard

## [2.3.1] - 2026-06-18
### Added
- Shop Registry — disciplines within platforms (C1, IT1, HV1, etc.) with CRUD management page
- Asset coding system — auto-generated TYPE-SHOP-POSITION codes (HW-C1-001, SW-IT1-003, etc.)
- Asset hierarchy — parent_id, depth, system_position, hierarchy_path for nested asset trees
- Criticality codes — CR / DE / RD / SP / AD on assets with readiness engine
- Readiness engine — calculates FULL-OP / DEG-OP-MIN / DEG-OP-BEL / DOWN-OP per asset from open deficiencies and bypass state; plain-English narrative auto-generated
- local_uuid on assets, deficiencies, procedures — foundation for offline-first sync (SYNC-006 idempotent POST)
- GET /api/assets/{id}/readiness and PUT /api/assets/{id}/criticality endpoints

## [2.2.3] - 2026-06-01
### Changed
- Bumped Nextcloud max-version to 33 (Hub 10 Winter)

## [2.2.2] - 2026-05-11
### Fixed
- File links now use DAV URL directly, removing dependency on internal serve endpoint

## [2.2.1] - 2026-05-11
### Fixed
- Direct DAV URL used for TDP file links to bypass CSP restrictions on serve endpoint

## [2.2.0] - 2026-05-11
### Changed
- TDP file viewer simplified to open files in a new tab instead of inline modal

## [2.1.0] - 2026-05-11
### Added
- Inline file viewer modal for PDFs and images in TDP section
- Custom file serve endpoint for inline PDF/image rendering

## [2.0.5] - 2026-05-10
### Added
- TDP folder structure auto-created per asset with categorized subfolders on asset creation

## [2.0.4] - 2026-05-10
### Added
- Organization settings panel (org name, address, contact — used in RFQ exports)
- About page in sidebar
### Changed
- PM SOP field renamed for clarity

## [2.0.3] - 2026-05-10
### Added
- App Store screenshots
- Comprehensive README with module overviews, API docs, standards alignment, and roadmap

## [2.0.2] - 2026-05-10
### Added
- Supply requests linked on deficiency and modernization detail panels
- Mobile supply request status tracking

## [2.0.0] - 2026-05-10
### Added
- Supply/Warehouse module fully integrated into web UI

## [1.9.0] - 2026-05-10
### Added
- Asset verification workflow with 18-month cycle tracking
- UII auto-generation on asset creation (ISO 15459 compliant)
- CAGE code, IUID, and UII fields on assets
- Inventory cycle count classification (A/B/C) and stock transaction history
- Validations due view for overdue verifications

## [1.8.0] - 2026-05-10
### Added
- Work Packages module: bundle PMs and modernizations for external quoting
- Auto-generated RFQ numbers and one-click professional RFQ PDF export
- One-to-one item assignment constraint to prevent double-booking
- Supply/Warehouse module: requisitions, inventory management, stock transactions
- NSN, CAGE code, manufacturer, and UOM fields on supply items
- Supply RFQ export for vendor quoting
- Inventory cycle counting with A/B/C classification and revalidation tracking

## [1.7.0] - 2026-05-10
### Added
- Availability Projects module with visual Gantt chart
- Add PMs, modernizations, deficiencies, and milestones to availability windows
- Color-coded bars with dependency arrows and detail popups
- Out-of-window warnings for schedule realism
- User Manual served from sidebar

## [1.6.0] - 2026-05-10
### Added
- Modernizations module: full lifecycle management for asset upgrade projects
- Five-stage workflow (Design → Planning → Approval → Execution → Complete)
- Technical Data Package (TDP) management with document category subfolders
- Link deficiencies and supply requests to modernization projects
- Create Modernization directly from asset or deficiency detail views

## [1.5.0] - 2026-05-10
### Added
- Platform filtering applied across all list endpoints (assets, procedures, deficiencies)
- Platform selector on dashboard for scoped stats view

## [1.4.0] - 2026-05-09
### Added
- Platform Management module with multi-site support
- Nextcloud group-based access control per platform
- Users see only data for their assigned platforms
- Platform dropdown on asset, procedure, and deficiency forms

## [1.3.0] - 2026-05-09
### Added
- Deficiency closeout workflow (root cause, corrective action, actual costs)
- Closeout modal in web UI with closed-by and closed-at tracking
- Closeout details card in deficiency detail view

## [1.2.0] - 2026-05-09
### Added
- PM closeout fields (actual hours, parts cost, labor cost, completion notes)
- PM closeout modal in web UI
- Procedure detail view with closeout data display

## [1.1.0] - 2026-05-09
### Added
- Per-user dashboard stats endpoint
- assigned_to filter on procedures and deficiencies
- Field workflow routes (Log Deficiency, Schedule Maintenance)

## [1.0.4] - 2026-05-08
### Added
- Initial release
- Configuration Tracker with UII/IUID support and warranty tracking
- Preventive Maintenance scheduling with next-due date calculation
- Deficiency Tracking with SEV-1 through SEV-5 severity levels
- REST API for Android mobile client
