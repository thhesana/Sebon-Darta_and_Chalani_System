<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Edit Chalani module — Super Admin only (see 'superadmin' middleware).
 *
 * Flow: pick Fiscal Year (defaults to the current FY) + enter Chalani Number
 *       → exactly one assigned Chalani is located → its letter details can be edited.
 *
 * Nothing is listed until a search is made, and records are addressed only by
 * (FY, Chalani Number) — never by raw database ID.
 *
 * Strict checks on every save:
 *   - FY and Chalani Number in the URL must be well-formed and resolve to exactly one record;
 *   - the posted record_id must match that record;
 *   - only the expected form fields may be posted (anything else is rejected);
 *   - every field must be a plain string within its length limit, without control characters;
 *   - the record must not have been changed by someone else since the form was opened
 *     (fingerprint of the original values is compared).
 *
 * Chalani Number, Chalani Miti and Fiscal Year are NOT editable.
 * Every change is written to the Laravel log with old/new values and the editing user.
 */
class ChalaniEditController extends Controller
{
    /** Editable column => [label, max length (null = no limit), required, multiline] */
    private const FIELDS = [
        'chalani_patra_sankhya' => ['पत्र संख्या', 100, true, false],
        'chalani_patra_date' => ['पत्र मिति', 10, true, false],
        'chalani_subject' => ['विषय', 500, true, true],
        'patra_receiver_for_chalani' => ['पत्र चलान गर्ने कार्यालय', 4000, true, true], // nvarchar(max)
        'patra_receiver_for_chalani_AS_CC' => ['बोधार्थ', 255, false, true],
        'remarks' => ['कैफियत', 1000, false, true],
    ];

    /** Non-field keys a save request may carry. */
    private const ALLOWED_META = ['_token', 'record_id', 'fingerprint'];

    private const MAX_CHALANI_NUMBER = 999999;

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function fixEncoding($val)
    {
        if (! is_string($val)) {
            return $val;
        }
        if (mb_check_encoding($val, 'UTF-8')) {
            return $val;
        }
        $c = @mb_convert_encoding($val, 'UTF-8', 'UTF-16LE');
        if ($c !== false && mb_check_encoding($c, 'UTF-8')) {
            return $c;
        }

        return @mb_convert_encoding($val, 'UTF-8', 'Windows-1252');
    }

    private function toYmd($val): string
    {
        if ($val instanceof \DateTimeInterface) {
            return $val->format('Y-m-d');
        }
        $val = trim((string) $val);

        return $val === '' ? '' : substr($val, 0, 10);
    }

    /** Positive integer given as a plain digit string, within range — else null. */
    private function strictInt($val, int $max): ?int
    {
        if (! is_string($val) && ! is_int($val)) {
            return null;
        }
        $val = (string) $val;
        if ($val === '' || strlen($val) > 9 || ! ctype_digit($val) || $val[0] === '0') {
            return null;
        }
        $n = (int) $val;

        return ($n >= 1 && $n <= $max) ? $n : null;
    }

    private function fiscalYears(): array
    {
        return DB::select("
            SELECT fiscal_year_master_id, fy, fy_startdate, fy_enddate
            FROM [Darta_Chalani_Centralise_System].[dbo].[fiscal_year_master]
            WHERE LTRIM(RTRIM(fy)) <> ''
            ORDER BY fiscal_year_master_id DESC
        ");
    }

    /** FY whose date range contains today; falls back to the latest FY. */
    private function currentFyId(array $fyOptions): ?int
    {
        $today = now()->format('Y-m-d');
        foreach ($fyOptions as $fy) {
            if ($this->toYmd($fy->fy_startdate) <= $today && $today <= $this->toYmd($fy->fy_enddate)) {
                return (int) $fy->fiscal_year_master_id;
            }
        }

        return isset($fyOptions[0]) ? (int) $fyOptions[0]->fiscal_year_master_id : null;
    }

    /**
     * Find the single assigned Chalani for (FY, number).
     * Returns [record|null, errorMessage|null].
     */
    private function findByFyAndNumber(int $fyId, int $number): array
    {
        $dbEmp = '['.config('database.employee_db_bracket').']';

        $rows = DB::select("
            SELECT TOP 2
                cs.Chalani_SEBON_id,
                cs.fiscal_year_master_id,
                cs.chalani_number,
                cs.chalani_date,
                CAST(cs.chalani_patra_sankhya AS NVARCHAR(100)) AS chalani_patra_sankhya,
                cs.chalani_patra_date,
                cs.chalani_subject,
                cs.patra_receiver_for_chalani,
                cs.patra_receiver_for_chalani_AS_CC,
                cs.remarks,
                cs.chalani_requested_datetime,
                cs.chalani_approved_datetime,
                fym.fy,
                csr.chalani_requester_empCode,
                ei.EmpName
            FROM [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON] cs
            INNER JOIN [Darta_Chalani_Centralise_System].[dbo].[fiscal_year_master] fym
                ON cs.fiscal_year_master_id = fym.fiscal_year_master_id
            LEFT JOIN [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON_Requester] csr
                ON cs.Chalani_SEBON_id = csr.Chalani_SEBON_id
            LEFT JOIN {$dbEmp}.[dbo].[Employee_Information] ei
                ON csr.chalani_requester_empCode = ei.EmpPersonalCode
            WHERE cs.fiscal_year_master_id = ?
              AND cs.chalani_number = ?
              AND cs.chalani_approved_datetime IS NOT NULL
        ", [$fyId, $number]);

        if (count($rows) === 0) {
            return [null, null];
        }
        if (count($rows) > 1 || count(array_unique(array_map(fn ($r) => $r->Chalani_SEBON_id, $rows))) > 1) {
            return [null, 'More than one record has this Chalani Number in the selected fiscal year. Editing is blocked — please contact IT.'];
        }

        $row = $rows[0];
        foreach ($row as $k => $v) {
            $row->$k = $this->fixEncoding($v);
        }

        return [$row, null];
    }

    /** Comparison form of a value: line endings unified to \n, outer whitespace trimmed. */
    private function norm($val): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", (string) $val));
    }

    /** Current editable values of a record, exactly as stored (null → ''). */
    private function currentValues($record): array
    {
        $vals = [];
        foreach (array_keys(self::FIELDS) as $col) {
            $vals[$col] = $col === 'chalani_patra_date'
                ? $this->toYmd($record->$col)
                : (string) ($record->$col ?? '');
        }

        return $vals;
    }

    private function fingerprint($record): string
    {
        return hash_hmac('sha256',
            $record->Chalani_SEBON_id.'|'.json_encode($this->currentValues($record), JSON_UNESCAPED_UNICODE),
            (string) config('app.key'));
    }

    /** Resolve route params strictly; returns [fyId, number] or null. */
    private function routeParams($fy, $number): ?array
    {
        $fyId = $this->strictInt($fy, PHP_INT_MAX >> 1);
        $num = $this->strictInt($number, self::MAX_CHALANI_NUMBER);

        return ($fyId && $num) ? [$fyId, $num] : null;
    }

    private function renderEdit($record, array $form, array $errors, $fingerprint = null)
    {
        return view('chalani_edit.edit', [
            'record' => $record,
            'form' => $form,
            'fields' => self::FIELDS,
            'errors' => $errors,
            'fingerprint' => $fingerprint ?? $this->fingerprint($record),
        ]);
    }

    // ── Search page ─────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $fyOptions = $this->fiscalYears();
        $fyIds = array_map(fn ($f) => (int) $f->fiscal_year_master_id, $fyOptions);

        // A search happens only when the form is submitted (chalani_number present).
        // ?fy=… alone (e.g. after a save) just preselects the fiscal year.
        $searched = $request->has('chalani_number');
        $fyInput = $request->query('fy');
        $numInput = $request->query('chalani_number');
        $numInput = is_string($numInput) ? trim($numInput) : '';

        $fyId = $this->strictInt($fyInput, PHP_INT_MAX >> 1);
        if (! $searched && (! $fyId || ! in_array($fyId, $fyIds, true))) {
            $fyId = $this->currentFyId($fyOptions);
        }
        $errors = [];

        if ($searched) {
            if (! $fyId || ! in_array($fyId, $fyIds, true)) {
                $errors['fy'] = 'Please select a valid fiscal year.';
            }

            // Accept Nepali digits as well (०-९).
            $numAscii = strtr($numInput, ['०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4',
                '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9']);
            $num = $this->strictInt($numAscii, self::MAX_CHALANI_NUMBER);

            if ($numInput === '') {
                $errors['chalani_number'] = 'Chalani Number is required.';
            } elseif (! $num) {
                $errors['chalani_number'] = 'Chalani Number must be a whole number between 1 and '.self::MAX_CHALANI_NUMBER.' (no leading zeros, spaces or symbols).';
            }

            if (empty($errors)) {
                [$record, $err] = $this->findByFyAndNumber($fyId, $num);

                if ($err) {
                    $errors['lookup'] = $err;
                } elseif (! $record) {
                    $fyLabel = collect($fyOptions)->firstWhere('fiscal_year_master_id', $fyId)->fy ?? '';
                    $errors['lookup'] = "No assigned Chalani with number {$num} was found in fiscal year {$fyLabel}.";
                } else {
                    return redirect()->route('chalani-edit.edit', ['fy' => $fyId, 'number' => $num]);
                }
            }
        }

        return view('chalani_edit.index', [
            'fyOptions' => $fyOptions,
            'fyId' => $fyId,
            'numInput' => $numInput,
            'errors' => $errors,
        ]);
    }

    // ── Edit form ───────────────────────────────────────────────────────────
    public function edit($fy, $number)
    {
        $params = $this->routeParams($fy, $number);
        if (! $params) {
            return redirect()->route('chalani-edit.index')->with('error', 'Invalid fiscal year or Chalani Number in the link.');
        }

        [$record, $err] = $this->findByFyAndNumber(...$params);
        if ($err || ! $record) {
            return redirect()->route('chalani-edit.index')->with('error', $err ?? 'Chalani record not found.');
        }

        return $this->renderEdit($record, $this->currentValues($record), []);
    }

    // ── Save ────────────────────────────────────────────────────────────────
    public function update(Request $request, $fy, $number)
    {
        $params = $this->routeParams($fy, $number);
        if (! $params) {
            return redirect()->route('chalani-edit.index')->with('error', 'Invalid fiscal year or Chalani Number in the link. No data was changed.');
        }

        [$record, $err] = $this->findByFyAndNumber(...$params);
        if ($err || ! $record) {
            return redirect()->route('chalani-edit.index')->with('error', ($err ?? 'Chalani record not found.').' No data was changed.');
        }

        $backToForm = fn (string $msg) => redirect()
            ->route('chalani-edit.edit', ['fy' => $params[0], 'number' => $params[1]])
            ->with('error', $msg.' No data was changed.');

        // 1. Only expected keys may be posted.
        $allowed = array_merge(array_keys(self::FIELDS), self::ALLOWED_META);
        $unexpected = array_diff(array_keys($request->post()), $allowed);
        if (! empty($unexpected) || ! empty($request->query())) {
            Log::warning('Chalani edit rejected: unexpected parameters', [
                'user' => Auth::user()->username, 'fy' => $params[0], 'number' => $params[1],
                'post_keys' => array_values($unexpected), 'query_keys' => array_keys($request->query()),
            ]);

            return $backToForm('The request contained unexpected parameters and was rejected.');
        }

        // 2. Posted record_id must match the record resolved from FY + number.
        $postedId = $this->strictInt($request->post('record_id'), PHP_INT_MAX >> 1);
        if ($postedId === null || $postedId !== (int) $record->Chalani_SEBON_id) {
            Log::warning('Chalani edit rejected: record_id mismatch', [
                'user' => Auth::user()->username, 'fy' => $params[0], 'number' => $params[1],
                'posted_record_id' => $request->post('record_id'), 'actual_record_id' => $record->Chalani_SEBON_id,
            ]);

            return $backToForm('The form does not match this Chalani record.');
        }

        // 3. Record must not have changed since the form was opened.
        $postedFp = $request->post('fingerprint');
        if (! is_string($postedFp) || ! hash_equals($this->fingerprint($record), $postedFp)) {
            return $backToForm('This Chalani was changed by someone else after you opened it. The latest values are shown below — please re-apply your changes.');
        }

        // 4. Field validation. Type / required / length are always enforced; the
        //    content rules (control chars, date range) apply to changed fields only,
        //    so a legacy value that predates these rules never blocks other edits.
        $original = $this->currentValues($record);
        $form = [];
        $errors = [];

        foreach (self::FIELDS as $col => [$label, $max, $required, $multiline]) {
            $raw = $request->post($col, '');

            if (! is_string($raw)) {
                $errors[$col] = "$label has an invalid value.";
                $form[$col] = '';

                continue;
            }

            $val = $this->norm($raw);
            $form[$col] = $val;
            $isChanged = $val !== $this->norm($original[$col]);

            if (! mb_check_encoding($val, 'UTF-8')) {
                $errors[$col] = "$label contains invalid characters.";
            } elseif ($required && $val === '') {
                $errors[$col] = "$label is required.";
            } elseif ($max !== null && mb_strlen($val) > $max) {
                $errors[$col] = "$label must be at most $max characters (currently ".mb_strlen($val).').';
            } elseif ($isChanged
                && preg_match($multiline ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', $val)) {
                $errors[$col] = "$label contains control characters that are not allowed.";
            }
        }

        if (! isset($errors['chalani_patra_date'])) {
            $d = \DateTime::createFromFormat('!Y-m-d', $form['chalani_patra_date']);
            if (! $d || $d->format('Y-m-d') !== $form['chalani_patra_date']) {
                $errors['chalani_patra_date'] = 'पत्र मिति must be a valid date (YYYY-MM-DD).';
            } elseif ($form['chalani_patra_date'] !== $original['chalani_patra_date']
                && ($form['chalani_patra_date'] < '2000-01-01' || $form['chalani_patra_date'] > now()->format('Y-m-d'))) {
                $errors['chalani_patra_date'] = 'पत्र मिति must be between 2000-01-01 and today.';
            }
        }

        if (! empty($errors)) {
            return $this->renderEdit($record, $form, $errors);
        }

        // 5. Diff — both sides normalised identically (trim + line endings), so a
        //    field the user did not touch is never rewritten. Only changed
        //    columns are written; unchanged ones keep their exact stored bytes.
        $changes = [];
        $set = [];
        foreach ($original as $col => $old) {
            if ($this->norm($old) === $form[$col]) {
                continue;
            }
            $changes[$col] = ['old' => $old, 'new' => $form[$col]];

            $new = $form[$col];
            if ($new === '' && ! self::FIELDS[$col][2]) {
                $new = null;                                   // optional field cleared
            } elseif (self::FIELDS[$col][3]) {
                $new = str_replace("\n", "\r\n", $new);        // store CRLF like existing rows
            }
            $set[$col] = $new;
        }

        $label = 'Chalani #'.$record->chalani_number.' ('.$record->fy.')';

        if (empty($changes)) {
            return redirect()->route('chalani-edit.index', ['fy' => $params[0]])
                ->with('success', "No changes were made to {$label}.");
        }

        // 6. Update — guarded by id + FY + number + approved, inside a transaction.
        try {
            DB::transaction(function () use ($record, $set) {
                // Column names come only from the FIELDS whitelist — never from input.
                $assignments = implode(', ', array_map(fn ($c) => "[$c] = ?", array_keys($set)));

                $affected = DB::update("
                    UPDATE [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON]
                    SET {$assignments}
                    WHERE Chalani_SEBON_id      = ?
                      AND fiscal_year_master_id = ?
                      AND chalani_number        = ?
                      AND chalani_approved_datetime IS NOT NULL
                ", array_merge(array_values($set), [
                    (int) $record->Chalani_SEBON_id,
                    (int) $record->fiscal_year_master_id,
                    (int) $record->chalani_number,
                ]));

                if ($affected !== 1) {
                    throw new \RuntimeException("Chalani update expected 1 row, got {$affected}.");
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return $this->renderEdit($record, $form, [
                'db' => 'Update failed due to a database error. Transaction rolled back. No data was changed.',
            ]);
        }

        Log::info('Chalani edited by Super Admin', [
            'Chalani_SEBON_id' => (int) $record->Chalani_SEBON_id,
            'fy' => $record->fy,
            'chalani_number' => (int) $record->chalani_number,
            'edited_by_user_id' => Auth::user()->user_id,
            'edited_by_username' => Auth::user()->username,
            'ip' => $request->ip(),
            'changes' => $changes,
        ]);

        return redirect()->route('chalani-edit.index', ['fy' => $params[0]])
            ->with('success', "{$label} updated successfully.");
    }
}
