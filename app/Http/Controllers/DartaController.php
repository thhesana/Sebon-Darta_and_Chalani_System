<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Ported 1:1 from darta_view.php, add_darta.php, edit_darta.php and PRINT.php.
 */
class DartaController extends Controller
{
    // ── darta_view.php ──────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $fyFilter = trim((string) $request->query('fy', ''));
        $officeFilter = trim((string) $request->query('office', ''));

        // Default to the current fiscal year = the highest fiscal_year_master_id.
        $currentFy = DB::selectOne('
            SELECT TOP 1 fiscal_year_master_id, fy
            FROM dbo.fiscal_year_master
            ORDER BY fiscal_year_master_id DESC
        ');
        if ($fyFilter === '' && $currentFy) {
            $fyFilter = (string) $currentFy->fiscal_year_master_id;
        }

        $sql = "
            SELECT
                d.Darta_SEBON_ID,
                d.DARTA_NUMBER,
                CONVERT(varchar, d.DARTA_MITI, 23)       AS DARTA_MITI,
                d.DARTA_PATRA_SANKHYA,
                CONVERT(varchar, d.DARTA_PATRA_MITI, 23) AS DARTA_PATRA_MITI,
                d.darta_subject,
                d.createon,
                ISNULL(f.fy, 'N/A')                       AS fy,
                d.fiscal_year_master_id,
                ISNULL(o.officeList_engName, 'N/A')        AS OfficeName,
                ISNULL(o.officeList_NepaliName, '')         AS OfficeNepali,
                d.OfficeList_id
            FROM dbo.Darta_SEBON d
            LEFT JOIN dbo.fiscal_year_master f ON d.fiscal_year_master_id = f.fiscal_year_master_id
            LEFT JOIN dbo.OfficeList         o ON d.OfficeList_id         = o.OfficeList_id
            WHERE 1=1
        ";
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (
                d.darta_subject LIKE ?
                OR d.DARTA_PATRA_SANKHYA LIKE ?
                OR d.DARTA_NUMBER LIKE ?
             )';
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($fyFilter !== '') {
            $sql .= ' AND d.fiscal_year_master_id = ?';
            $params[] = $fyFilter;
        }
        if ($officeFilter !== '') {
            $sql .= ' AND d.OfficeList_id = ?';
            $params[] = $officeFilter;
        }

        // Server-side pagination: only the visible page is fetched and rendered
        // (rendering all ~8k rows produced ~12 MB of HTML and took 4+ seconds).
        $perPage = 25;
        $total = (int) (DB::selectOne("SELECT COUNT(*) AS c FROM ($sql) t", $params)->c ?? 0);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $request->query('page', 1)), $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql .= ' ORDER BY d.fiscal_year_master_id DESC, d.DARTA_NUMBER DESC';
        $sql .= " OFFSET $offset ROWS FETCH NEXT $perPage ROWS ONLY";

        $records = DB::select($sql, $params);

        return view('darta.index', [
            'records' => $records,
            'search' => $search,
            'fyFilter' => $fyFilter,
            'officeFilter' => $officeFilter,
            'currentFy' => $currentFy,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
            'offset' => $offset,
        ]);
    }

    // ── add_darta.php (GET) ─────────────────────────────────────────────────
    public function create()
    {
        $officeList = DB::select("
            SELECT OfficeList_id,
                   officeList_engName,
                   officeList_NepaliName,
                   CONCAT(officeList_engName, ' — ', officeList_NepaliName) AS officeDisplayName
            FROM dbo.OfficeList
            WHERE active = 1
            ORDER BY officeList_engName
        ");

        $today = now()->format('Y-m-d');

        return view('darta.create', [
            'officeList' => $officeList,
            'today' => $today,
            'form' => [
                'DARTA_MITI' => $today,
                'DARTA_PATRA_SANKHYA' => '',
                'DARTA_PATRA_MITI' => $today,
                'OfficeList_id' => '',
                'darta_subject' => '',
            ],
            'errors' => [],
        ]);
    }

    // ── add_darta.php (POST) ────────────────────────────────────────────────
    public function store(Request $request)
    {
        $today = now()->format('Y-m-d');

        $form = [
            'DARTA_MITI' => $today,
            'DARTA_PATRA_SANKHYA' => trim((string) $request->input('DARTA_PATRA_SANKHYA', '')),
            'DARTA_PATRA_MITI' => trim((string) $request->input('DARTA_PATRA_MITI', '')),
            'OfficeList_id' => trim((string) $request->input('OfficeList_id', '')),
            'darta_subject' => trim((string) $request->input('darta_subject', '')),
        ];

        $errors = [];

        if ($form['DARTA_PATRA_SANKHYA'] === '') {
            $errors['DARTA_PATRA_SANKHYA'] = 'Patra Sankhya is required.';
        }
        if ($form['DARTA_PATRA_MITI'] === '') {
            $errors['DARTA_PATRA_MITI'] = 'Patra Miti is required.';
        }
        if ($form['OfficeList_id'] === '' || ! is_numeric($form['OfficeList_id'])) {
            $errors['OfficeList_id'] = 'Please select an office.';
        }
        if ($form['darta_subject'] === '') {
            $errors['darta_subject'] = 'Subject is required.';
        } elseif (mb_strlen($form['darta_subject']) > 500) {
            $errors['darta_subject'] = 'Subject must be under 500 characters.';
        }

        if (empty($errors)) {
            $spSql = "
                DECLARE @NewID BIGINT, @NewNum INT;
                EXEC dbo.usp_Insert_Darta_SEBON
                    @DARTA_MITI          = ?,
                    @DARTA_PATRA_SANKHYA = ?,
                    @DARTA_PATRA_MITI    = ?,
                    @OfficeList_id       = ?,
                    @darta_subject       = ?,
                    @darta_user_id       = ?,
                    @New_Darta_SEBON_ID  = @NewID  OUTPUT,
                    @New_DARTA_NUMBER    = @NewNum OUTPUT;
                SELECT @NewID AS New_Darta_SEBON_ID, @NewNum AS New_DARTA_NUMBER;
            ";
            $params = [
                $form['DARTA_MITI'], $form['DARTA_PATRA_SANKHYA'],
                $form['DARTA_PATRA_MITI'], (int) $form['OfficeList_id'],
                $form['darta_subject'], Auth::user()->user_id,
            ];

            try {
                $result = DB::select($spSql, $params);
                $newDartaNo = $result[0]->New_DARTA_NUMBER ?? null;

                return redirect()->route('darta.index', ['saved' => 1, 'no' => $newDartaNo]);
            } catch (\Throwable $e) {
                $errors['db'] = 'Failed to save: '.$e->getMessage();
            }
        }

        $officeList = DB::select("
            SELECT OfficeList_id,
                   officeList_engName,
                   officeList_NepaliName,
                   CONCAT(officeList_engName, ' — ', officeList_NepaliName) AS officeDisplayName
            FROM dbo.OfficeList
            WHERE active = 1
            ORDER BY officeList_engName
        ");

        return view('darta.create', compact('officeList', 'today', 'form', 'errors'));
    }

    // ── edit_darta.php (GET) ────────────────────────────────────────────────
    public function edit($id)
    {
        $record = DB::selectOne('
            SELECT
                d.Darta_SEBON_ID,
                d.DARTA_NUMBER,
                d.DARTA_MITI,
                d.DARTA_PATRA_SANKHYA,
                d.DARTA_PATRA_MITI,
                d.OfficeList_id,
                d.darta_subject,
                d.fiscal_year_master_id,
                d.createon,
                f.fy
            FROM dbo.Darta_SEBON d
            LEFT JOIN dbo.fiscal_year_master f
                   ON d.fiscal_year_master_id = f.fiscal_year_master_id
            WHERE d.Darta_SEBON_ID = ?
        ', [(int) $id]);

        if (! $record) {
            return redirect()->route('darta.index', ['error' => 'notfound']);
        }

        $officeList = DB::select('
            SELECT OfficeList_id, officeList_engName, officeList_NepaliName
            FROM dbo.OfficeList
            WHERE active = 1
            ORDER BY officeList_engName
        ');

        $form = [
            'DARTA_MITI' => date('Y-m-d', strtotime($record->DARTA_MITI)),
            'DARTA_PATRA_SANKHYA' => $record->DARTA_PATRA_SANKHYA,
            'DARTA_PATRA_MITI' => date('Y-m-d', strtotime($record->DARTA_PATRA_MITI)),
            'OfficeList_id' => $record->OfficeList_id,
            'darta_subject' => $record->darta_subject,
        ];

        return view('darta.edit', [
            'record' => $record,
            'officeList' => $officeList,
            'form' => $form,
            'errors' => [],
            'recordId' => (int) $id,
        ]);
    }

    // ── edit_darta.php (POST) ───────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $recordId = (int) $id;

        $record = DB::selectOne('
            SELECT
                d.Darta_SEBON_ID, d.DARTA_NUMBER, d.DARTA_MITI, d.DARTA_PATRA_SANKHYA,
                d.DARTA_PATRA_MITI, d.OfficeList_id, d.darta_subject, d.fiscal_year_master_id,
                d.createon, f.fy
            FROM dbo.Darta_SEBON d
            LEFT JOIN dbo.fiscal_year_master f ON d.fiscal_year_master_id = f.fiscal_year_master_id
            WHERE d.Darta_SEBON_ID = ?
        ', [$recordId]);

        if (! $record) {
            return redirect()->route('darta.index', ['error' => 'notfound']);
        }

        $form = [
            'DARTA_MITI' => trim((string) $request->input('DARTA_MITI', '')),
            'DARTA_PATRA_SANKHYA' => trim((string) $request->input('DARTA_PATRA_SANKHYA', '')),
            'DARTA_PATRA_MITI' => trim((string) $request->input('DARTA_PATRA_MITI', '')),
            'OfficeList_id' => trim((string) $request->input('OfficeList_id', '')),
            'darta_subject' => trim((string) $request->input('darta_subject', '')),
        ];

        $errors = [];

        if ($form['DARTA_MITI'] === '') {
            $errors['DARTA_MITI'] = 'Darta Miti is required.';
        } elseif (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['DARTA_MITI'])) {
            $errors['DARTA_MITI'] = 'Darta Miti must be a valid date (YYYY-MM-DD).';
        }

        if ($form['DARTA_PATRA_SANKHYA'] === '') {
            $errors['DARTA_PATRA_SANKHYA'] = 'Patra Sankhya is required.';
        } elseif (mb_strlen($form['DARTA_PATRA_SANKHYA']) > 255) {
            $errors['DARTA_PATRA_SANKHYA'] = 'Patra Sankhya must be under 255 characters.';
        }

        if ($form['DARTA_PATRA_MITI'] === '') {
            $errors['DARTA_PATRA_MITI'] = 'Patra Miti is required.';
        } elseif (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['DARTA_PATRA_MITI'])) {
            $errors['DARTA_PATRA_MITI'] = 'Patra Miti must be a valid date (YYYY-MM-DD).';
        }

        if ($form['OfficeList_id'] === '' || ! ctype_digit($form['OfficeList_id'])) {
            $errors['OfficeList_id'] = 'Please select an office.';
        }

        if ($form['darta_subject'] === '') {
            $errors['darta_subject'] = 'Subject is required.';
        } elseif (mb_strlen($form['darta_subject']) > 500) {
            $errors['darta_subject'] = 'Subject must be under 500 characters.';
        }

        $newFiscalYearId = $record->fiscal_year_master_id;

        if (empty($errors) && $form['DARTA_MITI'] !== date('Y-m-d', strtotime($record->DARTA_MITI))) {
            $newFY = DB::selectOne('
                SELECT fiscal_year_master_id, fy
                FROM dbo.fiscal_year_master
                WHERE ? BETWEEN fy_startdate AND fy_enddate
            ', [$form['DARTA_MITI']]);

            if (! $newFY) {
                $errors['DARTA_MITI'] = 'No fiscal year found for this Darta Miti date.';
            } else {
                $newFiscalYearId = $newFY->fiscal_year_master_id;
            }
        }

        if (empty($errors)) {
            try {
                DB::beginTransaction();

                $cnt = (int) DB::selectOne(
                    'SELECT COUNT(*) AS cnt FROM dbo.Darta_SEBON WHERE Darta_SEBON_ID = ?',
                    [$recordId]
                )->cnt;

                if ($cnt !== 1) {
                    DB::rollBack();
                    $errors['db'] = 'Record not found. It may have been removed. No changes were made.';
                } else {
                    $affected = DB::update('
                        UPDATE dbo.Darta_SEBON
                        SET
                            DARTA_MITI            = ?,
                            DARTA_PATRA_SANKHYA   = ?,
                            DARTA_PATRA_MITI      = ?,
                            OfficeList_id         = ?,
                            darta_subject         = ?,
                            fiscal_year_master_id = ?
                        WHERE Darta_SEBON_ID = ?
                    ', [
                        $form['DARTA_MITI'],
                        $form['DARTA_PATRA_SANKHYA'],
                        $form['DARTA_PATRA_MITI'],
                        (int) $form['OfficeList_id'],
                        $form['darta_subject'],
                        $newFiscalYearId,
                        $recordId,
                    ]);

                    if ($affected === 0 || $affected === 1) {
                        DB::commit();

                        return redirect()->route('darta.index', ['updated' => 1]);
                    } else {
                        DB::rollBack();
                        $errors['db'] = 'Unexpected error: more than one row would have been affected. '
                            .'Transaction rolled back. No data was changed.';
                    }
                }
            } catch (\Throwable $e) {
                if (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }
                report($e);
                $errors['db'] = 'Update failed due to a database error. Transaction rolled back. No data was changed.';
            }
        }

        $officeList = DB::select('
            SELECT OfficeList_id, officeList_engName, officeList_NepaliName
            FROM dbo.OfficeList
            WHERE active = 1
            ORDER BY officeList_engName
        ');

        return view('darta.edit', compact('record', 'officeList', 'form', 'errors', 'recordId'));
    }

    // ── PRINT.php ────────────────────────────────────────────────────────────
    public function print($id)
    {
        $row = DB::selectOne('
            SELECT d.DARTA_NUMBER, f.fy AS FY_NAME,
                   CONVERT(varchar, d.DARTA_MITI, 23) AS DARTA_MITI_STR,
                   CONVERT(varchar, d.createon, 108) AS CREATEON_TIME_STR
            FROM dbo.Darta_SEBON d
            LEFT JOIN dbo.fiscal_year_master f ON d.fiscal_year_master_id = f.fiscal_year_master_id
            WHERE d.Darta_SEBON_ID = ?
        ', [(int) $id]);

        abort_if(! $row, 404, 'Record not found.');

        $formattedDate = ! empty($row->DARTA_MITI_STR) ? trim($row->DARTA_MITI_STR) : '';

        $formattedTime = '';
        if (! empty($row->CREATEON_TIME_STR)) {
            $timeParts = explode(':', trim($row->CREATEON_TIME_STR));
            $formattedTime = isset($timeParts[0], $timeParts[1])
                ? $timeParts[0].':'.$timeParts[1]
                : trim($row->CREATEON_TIME_STR);

            if (isset($timeParts[0]) && (int) $timeParts[0] >= 17) {
                $formattedTime = '17:00';
            }
        }

        return view('darta.print', [
            'row' => $row,
            'formattedDate' => $formattedDate,
            'formattedTime' => $formattedTime,
        ]);
    }
}
