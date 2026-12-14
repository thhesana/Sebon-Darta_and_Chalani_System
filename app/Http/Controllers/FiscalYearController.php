<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ported 1:1 from fiscal_year.php, add_fiscal_year.php and edit_fiscal_year.php.
 */
class FiscalYearController extends Controller
{
    private const FY_FORMAT_MESSAGE = 'Fiscal Year must be in the format NN/NN, e.g. 86/87 (two digits / two digits only).';

    /** Fiscal year name must be exactly two ASCII digits, a slash, and two ASCII digits (e.g. 86/87). */
    private function isValidFyName(string $fy): bool
    {
        return preg_match('/^[0-9]{2}\/[0-9]{2}$/D', $fy) === 1;
    }

    /** Strict YYYY-MM-DD (AD) check; returns the normalised date or null. */
    private function parseYmd(string $value): ?string
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return $value;
    }

    private function formFromRequest(Request $request): array
    {
        return [
            'fy' => trim((string) $request->input('fy', '')),
            'fy_startdate' => trim((string) $request->input('fy_startdate', '')),
            'fy_enddate' => trim((string) $request->input('fy_enddate', '')),
            'fy_status' => trim((string) $request->input('fy_status', '')),
        ];
    }

    /**
     * Shared validation for add, edit and the live AJAX check.
     * $id is the record being edited (excluded from the duplicate/overlap checks), null when adding.
     *
     * @return array<string,string> field => message
     */
    private function validateForm(array $form, ?int $id): array
    {
        $errors = [];

        // When editing, values that are unchanged from what is stored are not re-checked for
        // format/overlap, so older records (e.g. "2081/82" or overlapping legacy dates) stay editable.
        $current = $id === null ? null : DB::selectOne(
            'SELECT LTRIM(RTRIM(fy)) AS fy, CONVERT(varchar(10), fy_startdate, 23) AS s, CONVERT(varchar(10), fy_enddate, 23) AS e
             FROM fiscal_year_master WHERE fiscal_year_master_id = ?',
            [$id]
        );
        $fyUnchanged = $current !== null && $form['fy'] === (string) $current->fy;
        $datesUnchanged = $current !== null
            && $form['fy_startdate'] === (string) $current->s
            && $form['fy_enddate'] === (string) $current->e;

        // Fiscal year name
        if ($form['fy'] === '') {
            $errors['fy'] = 'Fiscal Year is required.';
        } elseif (! $fyUnchanged && ! $this->isValidFyName($form['fy'])) {
            $errors['fy'] = self::FY_FORMAT_MESSAGE;
        } else {
            $dup = DB::selectOne(
                'SELECT TOP 1 fiscal_year_master_id FROM fiscal_year_master
                 WHERE LTRIM(RTRIM(fy)) = ? AND fiscal_year_master_id <> ?',
                [$form['fy'], $id ?? 0]
            );
            if ($dup) {
                $errors['fy'] = 'Fiscal Year '.$form['fy'].' already exists.';
            }
        }

        // Dates
        $start = $form['fy_startdate'] === '' ? null : $this->parseYmd($form['fy_startdate']);
        $end = $form['fy_enddate'] === '' ? null : $this->parseYmd($form['fy_enddate']);

        if ($form['fy_startdate'] === '') {
            $errors['fy_startdate'] = 'Start Date is required.';
        } elseif ($start === null) {
            $errors['fy_startdate'] = 'Start Date is not a valid date.';
        }

        if ($form['fy_enddate'] === '') {
            $errors['fy_enddate'] = 'End Date is required.';
        } elseif ($end === null) {
            $errors['fy_enddate'] = 'End Date is not a valid date.';
        } elseif ($start !== null && $end <= $start) {
            $errors['fy_enddate'] = 'End Date must be after Start Date.';
        }

        if ($start !== null && $end !== null && ! isset($errors['fy_enddate']) && ! $datesUnchanged) {
            $overlap = DB::selectOne(
                'SELECT TOP 1 fy FROM fiscal_year_master
                 WHERE fiscal_year_master_id <> ?
                   AND CAST(fy_startdate AS date) <= ?
                   AND CAST(fy_enddate AS date) >= ?',
                [$id ?? 0, $end, $start]
            );
            if ($overlap) {
                $errors['fy_enddate'] = 'These dates overlap Fiscal Year '.trim((string) $overlap->fy).'.';
            }
        }

        // Status
        if (! in_array($form['fy_status'], ['Active', 'Inactive'], true)) {
            $errors['fy_status'] = 'Please select a valid status.';
        }

        return $errors;
    }

    /** Live AJAX validation for the add/edit forms. POST: fy, fy_startdate, fy_enddate, fy_status, id (optional). */
    public function validateAjax(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $errors = $this->validateForm($this->formFromRequest($request), $id > 0 ? $id : null);

        return response()->json(['valid' => empty($errors), 'errors' => (object) $errors]);
    }

    private function toADStr($val)
    {
        if ($val === null || $val === '') {
            return '';
        }
        if ($val instanceof \DateTimeInterface) {
            return $val->format('Y-m-d');
        }
        if (is_string($val)) {
            $t = trim($val);
            if ($t === '') {
                return '';
            }

            return substr($t, 0, 10);
        }

        return '';
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $sql = 'SELECT fiscal_year_master_id, fy, fy_startdate, fy_enddate, fy_status, created_date
                FROM [Darta_Chalani_Centralise_System].[dbo].[fiscal_year_master]
                WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND fy LIKE ?';
            $params[] = '%'.$search.'%';
        }
        $sql .= ' ORDER BY fiscal_year_master_id DESC';

        $rows = DB::select($sql, $params);

        $successMsg = session('success');
        $errorMsg = session('error');

        return view('fiscal_year.index', [
            'rows' => $rows,
            'search' => $search,
            'successMsg' => $successMsg,
            'errorMsg' => $errorMsg,
            'toADStr' => fn ($v) => $this->toADStr($v),
        ]);
    }

    public function create()
    {
        return view('fiscal_year.create', [
            'errors' => [],
            'form' => ['fy' => '', 'fy_startdate' => '', 'fy_enddate' => '', 'fy_status' => 'Active'],
        ]);
    }

    public function store(Request $request)
    {
        $form = $this->formFromRequest($request);
        $errors = $this->validateForm($form, null);

        if (empty($errors)) {
            try {
                DB::insert(
                    'INSERT INTO fiscal_year_master (fy, fy_startdate, fy_enddate, fy_status, created_date) VALUES (?, ?, ?, ?, GETDATE())',
                    [$form['fy'], $form['fy_startdate'], $form['fy_enddate'], $form['fy_status']]
                );
                session(['success' => 'Fiscal Year added successfully']);

                return redirect()->route('fiscal-years.index');
            } catch (\Throwable $e) {
                $errors['db'] = 'Insert failed';
            }
        }

        return view('fiscal_year.create', compact('errors', 'form'));
    }

    public function edit($id)
    {
        $data = DB::selectOne('SELECT * FROM fiscal_year_master WHERE fiscal_year_master_id = ?', [$id]);
        abort_if(! $data, 404, 'Record not found');

        $form = [
            'fy' => $data->fy,
            'fy_startdate' => date('Y-m-d', strtotime($data->fy_startdate)),
            'fy_enddate' => date('Y-m-d', strtotime($data->fy_enddate)),
            'fy_status' => $data->fy_status,
        ];

        return view('fiscal_year.edit', ['id' => $id, 'form' => $form, 'errors' => []]);
    }

    public function update(Request $request, $id)
    {
        $form = $this->formFromRequest($request);
        $errors = $this->validateForm($form, (int) $id);

        if (empty($errors)) {
            try {
                DB::update(
                    'UPDATE fiscal_year_master SET fy=?, fy_startdate=?, fy_enddate=?, fy_status=? WHERE fiscal_year_master_id=?',
                    [$form['fy'], $form['fy_startdate'], $form['fy_enddate'], $form['fy_status'], $id]
                );
                session(['success' => 'Fiscal Year updated successfully']);

                return redirect()->route('fiscal-years.index');
            } catch (\Throwable $e) {
                $errors['db'] = 'Update failed';
            }
        }

        return view('fiscal_year.edit', compact('id', 'form', 'errors'));
    }
}
