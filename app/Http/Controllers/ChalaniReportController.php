<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ported 1:1 from chalani_report.php.
 */
class ChalaniReportController extends Controller
{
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

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $filterFY = trim((string) $request->query('fy', ''));
        $filterEmpCode = trim((string) $request->query('empCode', ''));
        $filterDateFrom = trim((string) $request->query('date_from', ''));
        $filterDateTo = trim((string) $request->query('date_to', ''));

        // No date chosen → default range (yesterday), same as the Darta report.
        if ($filterDateFrom === '' && $filterDateTo === '') {
            [$filterDateFrom, $filterDateTo] = \App\Support\ReportDates::defaultRange();
        }
        $filterDept = trim((string) $request->query('department', ''));
        $filterDivision = trim((string) $request->query('division', ''));
        $filterSection = trim((string) $request->query('section', ''));
        $filterSebonUser = trim((string) $request->query('sebon_user', ''));

        $dbMain = '[Darta_Chalani_Centralise_System]';
        $dbEmp = '['.config('database.employee_db_bracket').']';

        $fyOptions = DB::select("
            SELECT fiscal_year_master_id, fy
            FROM {$dbMain}.[dbo].[fiscal_year_master]
            WHERE LTRIM(RTRIM(fy))<>'' ORDER BY fy
        ");

        $empOptions = DB::select("
            SELECT [EmpPersonalCode],[EmpName]
            FROM {$dbEmp}.[dbo].[Employee_Information]
            WHERE LTRIM(RTRIM(EmpName))<>'' ORDER BY EmpName
        ");

        $deptOptions = DB::select("
            SELECT [department_id],[department_name]
            FROM {$dbEmp}.[dbo].[inv_department]
            WHERE LTRIM(RTRIM(department_name))<>'' ORDER BY department_name
        ");

        $divOptions = DB::select("
            SELECT [division_id],[name]
            FROM {$dbEmp}.[dbo].[inv_division]
            WHERE LTRIM(RTRIM(name))<>'' ORDER BY name
        ");

        $secOptions = DB::select("
            SELECT [Section_id],[SectionName]
            FROM {$dbEmp}.[dbo].[inv_Section]
            WHERE LTRIM(RTRIM(SectionName))<>'' ORDER BY SectionName
        ");

        $sebonOptions = DB::select("
            SELECT [user_id],[username]
            FROM {$dbMain}.[dbo].[DartaChalaniUsers]
            WHERE LTRIM(RTRIM(username))<>'' ORDER BY username
        ");

        $sql = "
            SELECT
                cs.Chalani_SEBON_id,
                cs.chalani_number,
                cs.chalani_date,
                CAST(cs.chalani_patra_sankhya AS NVARCHAR(100)) AS chalani_patra_sankhya,
                cs.chalani_patra_date,
                cs.chalani_subject,
                cs.patra_receiver_for_chalani,
                cs.patra_receiver_for_chalani_AS_CC,
                cs.chalani_approved_datetime,
                u.username          AS sebon_user,
                fym.fy,
                csr.chalani_requester_empCode,
                ei.EmpName,
                d.department_name,
                div.name            AS division_name,
                sec.SectionName
            FROM {$dbMain}.[dbo].[Chalani_SEBON] cs
            LEFT JOIN {$dbMain}.[dbo].[fiscal_year_master] fym
                ON cs.fiscal_year_master_id = fym.fiscal_year_master_id
            LEFT JOIN {$dbMain}.[dbo].[Chalani_SEBON_Requester] csr
                ON cs.Chalani_SEBON_id = csr.Chalani_SEBON_id
            LEFT JOIN {$dbMain}.[dbo].[DartaChalaniUsers] u
                ON cs.sebon_user = u.user_id
            LEFT JOIN {$dbEmp}.[dbo].[Employee_Information] ei
                ON csr.chalani_requester_empCode = ei.EmpPersonalCode
            LEFT JOIN {$dbEmp}.[dbo].[inv_department] d
                ON csr.emp_department_id = d.department_id
            LEFT JOIN {$dbEmp}.[dbo].[inv_division] div
                ON csr.emp_division_id = div.division_id
            LEFT JOIN {$dbEmp}.[dbo].[inv_Section] sec
                ON csr.emp_section_id = sec.Section_id
            WHERE 1=1";

        $params = [];

        if ($search !== '') {
            $sql .= ' AND (cs.chalani_subject LIKE ? OR CAST(cs.chalani_patra_sankhya AS NVARCHAR(100)) LIKE ?
                       OR CAST(cs.chalani_number AS NVARCHAR(50)) LIKE ? OR cs.patra_receiver_for_chalani LIKE ?)';
            array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
        }
        if ($filterFY !== '') {
            $sql .= ' AND cs.fiscal_year_master_id = ?';
            $params[] = (int) $filterFY;
        }
        if ($filterEmpCode !== '') {
            $sql .= ' AND csr.chalani_requester_empCode = ?';
            $params[] = $filterEmpCode;
        }
        if ($filterDateFrom !== '') {
            $sql .= ' AND CAST(cs.chalani_date AS DATE) >= ?';
            $params[] = $filterDateFrom;
        }
        if ($filterDateTo !== '') {
            $sql .= ' AND CAST(cs.chalani_date AS DATE) <= ?';
            $params[] = $filterDateTo;
        }
        if ($filterDept !== '') {
            $sql .= ' AND csr.emp_department_id = ?';
            $params[] = (int) $filterDept;
        }
        if ($filterDivision !== '') {
            $sql .= ' AND csr.emp_division_id = ?';
            $params[] = (int) $filterDivision;
        }
        if ($filterSection !== '') {
            $sql .= ' AND csr.emp_section_id = ?';
            $params[] = (int) $filterSection;
        }
        if ($filterSebonUser !== '') {
            $sql .= ' AND cs.sebon_user = ?';
            $params[] = (int) $filterSebonUser;
        }

        $sql .= '
            ORDER BY
                CASE WHEN cs.chalani_approved_datetime IS NULL THEN 0 ELSE 1 END,
                fym.fy,
                cs.chalani_number asc';

        $rows = [];
        $sqlErrors = [];

        try {
            $rows = DB::select($sql, $params);

            foreach ($rows as $r) {
                foreach (['chalani_date', 'chalani_patra_date', 'chalani_approved_datetime'] as $d) {
                    if (isset($r->$d) && $r->$d instanceof \DateTimeInterface) {
                        $r->$d = $r->$d->format('Y-m-d');
                    }
                }
                foreach ($r as $k => $v) {
                    $r->$k = $this->fixEncoding($v);
                }
            }
        } catch (\Throwable $e) {
            $rows = [];
            $sqlErrors = [$e->getMessage()];
        }

        return view('chalani.report', compact(
            'rows', 'sqlErrors', 'search', 'filterFY', 'filterEmpCode', 'filterDateFrom', 'filterDateTo',
            'filterDept', 'filterDivision', 'filterSection', 'filterSebonUser',
            'fyOptions', 'empOptions', 'deptOptions', 'divOptions', 'secOptions', 'sebonOptions'
        ));
    }
}
