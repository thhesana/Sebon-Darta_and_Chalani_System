<?php

namespace App\Http\Controllers;

use App\Support\StoredProcedure;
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

        $today = $this->nepalToday();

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
    // Laravel checks only the request's shape; every business rule, the fiscal
    // year, the numbering and the transaction are in usp_Insert_Darta_SEBON_v2.
    public function store(Request $request)
    {
        $today = $this->nepalToday();

        $form = [
            'DARTA_MITI' => $today,   // display only: the procedure uses the DB date
            'DARTA_PATRA_SANKHYA' => trim((string) $request->input('DARTA_PATRA_SANKHYA', '')),
            'DARTA_PATRA_MITI' => trim((string) $request->input('DARTA_PATRA_MITI', '')),
            'OfficeList_id' => trim((string) $request->input('OfficeList_id', '')),
            'darta_subject' => trim((string) $request->input('darta_subject', '')),
        ];

        $errors = $this->shapeErrors($form);

        if (empty($errors)) {
            try {
                $out = StoredProcedure::execute('usp_Insert_Darta_SEBON_v2', [
                    'DARTA_PATRA_SANKHYA' => $form['DARTA_PATRA_SANKHYA'],
                    'DARTA_PATRA_MITI' => $form['DARTA_PATRA_MITI'],
                    'OfficeList_id' => (int) $form['OfficeList_id'],
                    'darta_subject' => $form['darta_subject'],
                    'darta_user_id' => (int) Auth::user()->user_id,
                ], ['New_Darta_SEBON_ID' => 'INT', 'New_DARTA_NUMBER' => 'INT']);

                return redirect()->route('darta.index', ['saved' => 1, 'no' => $out['New_DARTA_NUMBER']]);
            } catch (\Throwable $e) {
                $errors += $this->procedureError($e,
                    'Failed to save the Darta due to a database error. No record was created. Please try again or contact IT.');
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
        $record = StoredProcedure::first('usp_Get_Darta_For_Edit_SEBON', ['Darta_SEBON_ID' => (int) $id]);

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
            'rowHash' => $record->RowHash,
        ]);
    }

    // ── edit_darta.php (POST) ───────────────────────────────────────────────
    // Laravel checks only the request's shape; the lock, the "changed by someone
    // else" check, the business rules and the transaction are in usp_Update_Darta_SEBON.
    public function update(Request $request, $id)
    {
        $recordId = (int) $id;

        $record = StoredProcedure::first('usp_Get_Darta_For_Edit_SEBON', ['Darta_SEBON_ID' => $recordId]);

        if (! $record) {
            return redirect()->route('darta.index', ['error' => 'notfound']);
        }

        $form = [
            'DARTA_MITI' => date('Y-m-d', strtotime($record->DARTA_MITI)),   // not editable
            'DARTA_PATRA_SANKHYA' => trim((string) $request->input('DARTA_PATRA_SANKHYA', '')),
            'DARTA_PATRA_MITI' => trim((string) $request->input('DARTA_PATRA_MITI', '')),
            'OfficeList_id' => trim((string) $request->input('OfficeList_id', '')),
            'darta_subject' => trim((string) $request->input('darta_subject', '')),
        ];

        // The RowHash the screen was opened with (not the current one), so a
        // change by someone else in the meantime is detected.
        $rowHash = trim((string) $request->input('RowHash', ''));

        $errors = $this->shapeErrors($form);
        if (! preg_match('/^[0-9A-Fa-f]{64}$/', $rowHash)) {
            $errors['db'] = 'The edit form is incomplete. Please open the record again and retry.';
        }

        if (empty($errors)) {
            try {
                StoredProcedure::execute('usp_Update_Darta_SEBON', [
                    'Darta_SEBON_ID' => $recordId,
                    'DARTA_PATRA_SANKHYA' => $form['DARTA_PATRA_SANKHYA'],
                    'DARTA_PATRA_MITI' => $form['DARTA_PATRA_MITI'],
                    'OfficeList_id' => (int) $form['OfficeList_id'],
                    'darta_subject' => $form['darta_subject'],
                    'RowHash' => $rowHash,
                ], ['Rows_Affected' => 'INT']);

                return redirect()->route('darta.index', ['updated' => 1]);
            } catch (\Throwable $e) {
                $errors += $this->procedureError($e,
                    'Update failed due to a database error. No data was changed. Please try again or contact IT.');
            }
        }

        $officeList = DB::select('
            SELECT OfficeList_id, officeList_engName, officeList_NepaliName
            FROM dbo.OfficeList
            WHERE active = 1
            ORDER BY officeList_engName
        ');

        return view('darta.edit', compact('record', 'officeList', 'form', 'errors', 'recordId', 'rowHash'));
    }

    /**
     * Today's date in Nepal, for display and the date picker's limit only
     * (the app runs on UTC; the procedures use the DB's GETDATE(), Nepal time).
     */
    private function nepalToday(): string
    {
        return now('Asia/Kathmandu')->format('Y-m-d');
    }

    /** True for a real calendar date written as YYYY-MM-DD. */
    private function isValidYmd(string $value): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** Request-shape checks only (required, type, length); business rules are in the procedures. */
    private function shapeErrors(array $form): array
    {
        $errors = [];

        if ($form['DARTA_PATRA_SANKHYA'] === '') {
            $errors['DARTA_PATRA_SANKHYA'] = 'Patra Sankhya is required.';
        } elseif (mb_strlen($form['DARTA_PATRA_SANKHYA']) > 255) {
            $errors['DARTA_PATRA_SANKHYA'] = 'Patra Sankhya must be 255 characters or fewer.';
        }

        if ($form['DARTA_PATRA_MITI'] === '') {
            $errors['DARTA_PATRA_MITI'] = 'Patra Miti is required.';
        } elseif (! $this->isValidYmd($form['DARTA_PATRA_MITI'])) {
            $errors['DARTA_PATRA_MITI'] = 'Patra Miti must be a valid date.';
        }

        if ($form['OfficeList_id'] === '' || ! ctype_digit($form['OfficeList_id'])) {
            $errors['OfficeList_id'] = 'Please select an office.';
        }

        if ($form['darta_subject'] === '') {
            $errors['darta_subject'] = 'Subject is required.';
        } elseif (mb_strlen($form['darta_subject']) > 500) {
            $errors['darta_subject'] = 'Subject must be 500 characters or fewer.';
        }

        return $errors;
    }

    /**
     * Maps a failed procedure call to [field => message]. A procedure's own
     * THROW (50000+) is shown as written, next to its field; any other error
     * shows $generic and its details go only to the log.
     */
    private function procedureError(\Throwable $e, string $generic): array
    {
        $message = StoredProcedure::userMessage($e);

        if ($message === null) {
            report($e);

            return ['db' => $generic];
        }

        $field = match (StoredProcedure::errorNumber($e)) {
            50301, 50302 => 'DARTA_PATRA_SANKHYA',
            50303, 50304 => 'DARTA_PATRA_MITI',
            50306, 50307 => 'darta_subject',
            50308 => 'OfficeList_id',
            default => 'db',
        };

        return [$field => $message];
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
