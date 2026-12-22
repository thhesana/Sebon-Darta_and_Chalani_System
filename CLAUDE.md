# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

SEBON's Darta (incoming letter register) and Chalani (outgoing letter register) system: a Laravel 12 / PHP 8.2 port of a legacy plain-PHP app. It runs under XAMPP on Windows (`http://localhost/Darta_and_Chalani_System/`; the root `.htaccess` redirects to `public/`). `README.md` is the stock Laravel README and has nothing project-specific in it.

## RULE: this is the LIVE PRODUCTION database and application

When adding a feature or module:

- **Never delete, drop, truncate, rename or alter an existing table**: no column changes, no new columns, no constraint, index or trigger changes. The same applies to existing stored procedures and views.
- **Never run destructive commands** against this database: `migrate:fresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`, or a seeder that deletes or overwrites data.
- **Allowed:** create **new** tables (and new views or procedures, if needed) for the feature, and link them to existing tables in queries (JOIN on existing keys such as `user_id`, `fiscal_year_master_id` or `OfficeList_id`). Don't add a foreign key constraint onto a legacy table, because that changes the legacy table's behaviour.
- Every new migration must be additive only and guarded (`Schema::hasTable(...)` for tables, an `OBJECT_ID` check for procedures/functions). Its `down()` may drop only the objects that the migration itself created.
- Reading existing tables is fine. Write to them only through the paths the app already uses (the existing stored procedures and the existing update screens), unless the user explicitly asks otherwise.

## RULE: all business logic goes in stored procedures

**All** database access in this app goes through stored procedures, and every new feature or module must keep it that way: **all business logic lives in SQL Server stored procedures**, not in PHP. Business logic covers inserts, updates, deletes, numbering, fiscal-year lookup, status changes, business-rule checks, transactions and audit writes. Listings and reports with logic (filters, aggregations) go in a stored procedure or a view.

**Laravel does only this:** authenticate and authorize the user; validate the request's shape (required, type, length); call the procedure with bound parameters; render the result or the error. Don't write SQL of any kind (no `DB::select`/`DB::table`/Eloquent queries or saves), or business decisions, in controllers, models or support classes.

Call procedures only through `App\Support\StoredProcedure`:
- `select($proc, $params)` / `first(...)`: result rows.
- `paged($proc, $params, $page, $perPage)`: for list procedures that return `TotalRows` and the clamped `PageNumber` on every row.
- `execute($proc, $params, ['New_x' => 'INT'])`: write procedures; returns the OUTPUT parameters.
- `errorNumber($e)` / `userMessage($e)`: map a `THROW` from a procedure to a form field or a message on screen.

Laravel's own user lookups go through `App\Auth\StoredProcedureUserProvider` (`usp_Get_User_Credentials_SEBON`). Models are only hydrated from procedure rows (`fromProcedureRow()`), never queried or saved.

**Naming** (follows the existing `usp_Insert_Darta_SEBON`, `usp_Approve_Chalani_SEBON`, `vw_Chalani_Report`):

| Object | Pattern | Example |
|---|---|---|
| Procedure that changes data | `dbo.usp_<Verb>_<Entity>_SEBON` with Verb = Insert / Update / Delete / Approve / Request / Cancel … | `usp_Update_Office_SEBON` |
| Procedure that reads data | `dbo.usp_Get_<Entity>_<Purpose>_SEBON` | `usp_Get_Darta_Report_SEBON` |
| View | `dbo.vw_<Entity>_<Purpose>` | `vw_Darta_Report` |
| Function | `dbo.fn_<Purpose>` | `fn_Get_Current_FY` |
| New table | `DartaChalani<Entity>` (PascalCase) | `DartaChalaniUserProfile` |
| Parameters | same name as the column they map to. OUTPUT parameters that return a new ID or number get a `New_` prefix; other outputs say what they are (`Prev_`, `Rows_Affected`, `Is_`) | `@OfficeList_id`, `@New_Darta_SEBON_ID OUTPUT` |

Always use the `dbo.` schema and one entity per name, in English.

**ACID is mandatory: every procedure that writes data must meet all four properties:**
- **Atomicity.** One business operation equals one procedure call equals one transaction. All of its writes commit together, or none commit. Use `SET XACT_ABORT ON;` and this skeleton:
  ```sql
  SET NOCOUNT ON; SET XACT_ABORT ON;
  BEGIN TRY
      BEGIN TRANSACTION;
      -- validate, then write
      COMMIT TRANSACTION;
  END TRY
  BEGIN CATCH
      IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
      THROW;
  END CATCH
  ```
  Never commit part of the work midway, never swallow an error in `CATCH`, and never split one operation across several procedure calls from PHP.
- **Consistency.** Check every business rule inside the transaction, before the first write. Rules include: the referenced rows exist, the fiscal year is valid and active, the status allows the change, no duplicates, and lengths and required values are correct. On any failure, `THROW`; leave nothing half-written. New tables must also enforce rules in the schema (`NOT NULL`, `UNIQUE`, `CHECK`, foreign keys between **new** tables).
- **Isolation.** Read-then-write logic must lock what it reads, so two concurrent users can't get the same result. Generate numbers with `MAX(...)` (Darta/Chalani numbers per fiscal year) under `WITH (UPDLOCK, HOLDLOCK)`, or with a sequence or counter table. Status changes such as approve or cancel re-check the current status under `UPDLOCK` inside the transaction. Edits take the original values or a row version and fail if the row changed since it was read. Never use `NOLOCK` / `READ UNCOMMITTED` in a procedure that writes.
- **Durability.** The operation is complete only when `COMMIT` succeeds. PHP must treat a successful procedure call as the only source of truth, and must not do any database write of its own before or after it as part of the same operation. Don't wrap the call in `DB::transaction()` together with other writes. Side effects outside the database (such as email) happen in PHP only **after** the commit, and their failure must not undo or repeat the committed operation.

**Other procedure conventions:**
- Business-rule failures use `THROW <number>, N'<message for the user>', 1;`. Messages must be readable by the user, because the controller shows them. Each entity has its own range of error numbers, listed in the header comment of each `.sql` file: 501xx fiscal year, 502xx office, 503xx Darta, 504xx Chalani, 505xx users/login, 509xx other.
- Each `.sql` file starts with a header comment saying what the object does, its ACID notes and its error numbers.
- Search parameters are `NVARCHAR(4000)`, and the `LIKE` pattern is built as `N'%' + LEFT(@Search, 3998) + N'%'` (NVARCHAR maxes out at 4000). Text parameters are wider than their columns and checked with `LEN()`, so long input fails with a clear error instead of being silently truncated.
- Return new IDs and numbers through OUTPUT parameters, read back with `SELECT` in the same batch (the pattern in `DartaController::store`).
- Timestamps come from `GETDATE()` inside the procedure.
- Record the acting user's `user_id` (passed as a parameter) on every write to a table that has a column for it. `Darta_SEBON`, `OfficeList` and `fiscal_year_master` have no "changed by" column, and they must not be altered. If editor tracking is needed there, add a new audit table.
- Cross-database joins use the literal name `[Employee Insurance Detail ]` (with the trailing space), the same as the existing `vw_Chalani_Report`. A procedure can't take a database name from config.

**Deploying procedures (the production rule above still applies):**
- Each object's T-SQL lives in `database/sql/<object_name>.sql`: one `CREATE PROCEDURE`/`CREATE FUNCTION dbo.<object_name>` per file, with no `GO`.
- A migration creates the objects. It lists the object names and, for each one, runs the file with `DB::unprepared()` **only if `OBJECT_ID` is null**. See `2026_12_16_000001_create_business_logic_stored_procedures.php`; copy that pattern into a **new** migration for new objects, and don't edit a migration that has already run.
- Never use `CREATE OR ALTER`, and never `ALTER` or `DROP` any existing procedure, view or function.
- If the logic of an already-deployed procedure has to change, create a new version (`usp_<Verb>_<Entity>_SEBON_v2`) and point the code at it. Leave the old one in place.
- The pre-existing procedures `usp_Insert_Darta_SEBON` and `usp_Approve_Chalani_SEBON` are called as they are and must not be modified. (`usp_Approve_Chalani_SEBON` runs its checks before its transaction starts; a stricter version would have to be a new `_v2`.)

## Commands

```bash
composer test                                   # config:clear + php artisan test
php artisan test --filter=NoCdnTest             # run one test class or method
php artisan test tests/Unit/NoCdnTest.php       # run one file
vendor/bin/pint                                 # format (Laravel Pint)
vendor/bin/pint --test                          # check formatting only
php artisan route:list                          # all routes
```

There is no Vite build in practice: the layout loads static files from `public/` with `asset()`, not `@vite`. The `package.json`/Tailwind setup is leftover scaffolding.

## Database: existing SQL Server schema

- The default connection is `sqlsrv`, which points at the existing production-style database `Darta_Chalani_Centralise_System`. Every model sets `$connection = 'sqlsrv'` and `$timestamps = false`, and maps to a **legacy table whose name, keys and columns must not change** (`Darta_SEBON`, `Chalani_SEBON`, `DartaChalaniUsers`, `OfficeList`, `fiscal_year_master`).
- The app's procedures are in `database/sql/`. The pre-existing ones are `usp_Insert_Darta_SEBON` (create Darta, numbers per fiscal year), `usp_Approve_Chalani_SEBON` (assign the Chalani number) and the view `vw_Chalani_Report`. Chalani requests are created by another system (`usp_Request_Chalani_SEBON`); this app only lists, approves, reports and (for super admins) edits them. Reference copies of the old procedures are in `resources/legacy-reference/D& CH sp/`.
- Existing triggers write audit rows: `trg_Darta_SEBON_Insert/Update/Delete` into `Darta_SEBON_Audit` (note that `ActionBy` is the creator, `darta_user_id`), and `trg_Chalani_SEBON_Audit` into `Chalani_SEBON_Audit`. `OfficeList` is system-versioned (history in `OfficeList_History`). `Darta_SEBON` has a unique index on `(fiscal_year_master_id, DARTA_NUMBER)`. There are no foreign keys.
- Employee and department data comes from a **second database** on the same server, `[Employee Insurance Detail ]` (also named in `config('database.employee_db_bracket')`): `Employee_Information`, `inv_department`, `inv_division`, `inv_Section`.
- Migrations only create **new** objects: the tables `DartaChalaniUserProfile` and `DartaChalaniLoginAudit`, and the procedures. Never write a migration that alters a legacy object.
- Timezone: the app runs on UTC, but the DB stores Nepal time. Timestamps are set with `GETDATE()` inside procedures, never with PHP `now()`. "Today" in the dashboard counts is the database date.
- Tests use in-memory SQLite (`phpunit.xml`), and the procedure migration skips itself there, so procedures can't be feature-tested with `php artisan test`. Validate them against SQL Server **inside a transaction that is rolled back**: create the objects, call them, roll back. Don't make test writes that consume identity values or fire the audit triggers.

## Fiscal year and dates

- Records are numbered per fiscal year. The "current FY" is the row with the **highest `fiscal_year_master_id`**, and many screens default to it. Chalani records are addressed by `(fiscal_year_master_id, chalani_number)`, never by raw ID, in the edit module.
- Dates are stored in AD. The UI shows and accepts BS (Bikram Sambat). `App\Support\NepaliDate` converts AD→BS on the server using a table generated from the bundled Nepali Datepicker v5.0.6, so the two must stay in sync. Report date presets live in `App\Support\ReportDates` (labels are in Nepali).

## Auth

- The auth provider model is `App\Models\DartaChalaniUser` (`DartaChalaniUsers` table, password column `password_hash`, `active` is either `1` or `'Y'`).
- Legacy accounts may still hold **plain-text passwords**. On login, a plain-text match sends the user to the forced change-password flow (session keys `force_change_user_id`/`force_change_username`), which stores a bcrypt hash. Normal logins use `Hash::check`.
- Login attempts are recorded by `App\Support\LoginActivity` (`usp_Insert_LoginAudit_SEBON`). For an unknown username, the typed text is **never** stored (it is often a password typed into the wrong box). It must never throw, so that a logging failure cannot block a login. Password changes go through `usp_Update_User_Password_SEBON`, which takes the stored hash that PHP verified and refuses the change if the password changed in the meantime.
- Authenticated routes use `auth` + `auth.session`. `superadmin` middleware (`DartaChalaniUsers.IsSuperAdmin = 1`) gates `/chalani-edit`. That module is deliberately strict: whitelisted fields, length and control-character checks, a check that nobody else changed the record, and old/new values written to the Laravel log on every change. The "changed by someone else" check uses `RowHash` (`fn_Get_Chalani_Edit_Hash`), signed with the app key in the form, which `usp_Update_Chalani_Details_SEBON` re-checks under lock. Keep these checks when changing it.
- `ChalaniController::sendApprovalEmail` is private and runs only right after an approval commits. It doesn't check `mail_sent_to_requester_emp`, so add that check before building any "resend" feature.

## Front end: no CDN policy

All third-party JS, CSS and fonts (Bootstrap 5.3, jQuery, Select2, Chart.js, Nepali Datepicker, fonts) are vendored under `public/vendor/<lib>/<version>/` and loaded with `asset('vendor/...')`. `BlockExternalAssets` middleware sends a CSP of `'self'` only, and `tests/Unit/NoCdnTest.php` fails if any Blade view references an external URL. Views are Blade with Bootstrap. Shared report partials are in `resources/views/reports/partials/`.
