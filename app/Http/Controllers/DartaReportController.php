<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ported 1:1 from darta_report.php.
 */
class DartaReportController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $fyFilter = trim((string) $request->query('fy', ''));
        $officeFilter = trim((string) $request->query('office', ''));
        $dartaMitiFrom = trim((string) $request->query('darta_miti_from', ''));
        $dartaMitiTo = trim((string) $request->query('darta_miti_to', ''));
        $userFilter = trim((string) $request->query('darta_user', ''));

        $records = [];
        $sqlErrors = [];

        // No date chosen → default range (yesterday). Results are always shown.
        if ($dartaMitiFrom === '' && $dartaMitiTo === '') {
            [$dartaMitiFrom, $dartaMitiTo] = \App\Support\ReportDates::defaultRange();
        }
        $hasFilter = true;

        if ($hasFilter) {
            $sql = "
                SELECT
                    d.Darta_SEBON_ID,
                    d.DARTA_NUMBER,
                    CONVERT(varchar, d.DARTA_MITI, 23)       AS DARTA_MITI,
                    d.DARTA_PATRA_SANKHYA,
                    CONVERT(varchar, d.DARTA_PATRA_MITI, 23) AS DARTA_PATRA_MITI,
                    d.darta_subject,
                    d.createon,
                    d.darta_user_id,
                    ISNULL(f.fy, 'N/A')                       AS fy,
                    d.fiscal_year_master_id,
                    ISNULL(o.officeList_engName,    'N/A')    AS OfficeName,
                    ISNULL(o.officeList_NepaliName, '')        AS OfficeNepali,
                    d.OfficeList_id,
                    ISNULL(u.username, 'N/A')                  AS EnteredBy
                FROM dbo.Darta_SEBON d
                LEFT JOIN dbo.fiscal_year_master  f ON d.fiscal_year_master_id = f.fiscal_year_master_id
                LEFT JOIN dbo.OfficeList          o ON d.OfficeList_id         = o.OfficeList_id
                LEFT JOIN dbo.DartaChalaniUsers   u ON d.darta_user_id         = u.user_id
                WHERE 1=1";

            $params = [];

            if ($search !== '') {
                $sql .= ' AND (d.darta_subject LIKE ? OR d.DARTA_PATRA_SANKHYA LIKE ? OR CAST(d.DARTA_NUMBER AS NVARCHAR(50)) LIKE ?)';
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
            if ($dartaMitiFrom !== '') {
                $sql .= ' AND d.DARTA_MITI >= ?';
                $params[] = $dartaMitiFrom;
            }
            if ($dartaMitiTo !== '') {
                $sql .= ' AND d.DARTA_MITI <= ?';
                $params[] = $dartaMitiTo;
            }
            if ($userFilter !== '') {
                $sql .= ' AND d.darta_user_id = ?';
                $params[] = $userFilter;
            }

            $sql .= ' ORDER BY d.fiscal_year_master_id DESC, d.DARTA_NUMBER asc';

            try {
                $records = DB::select($sql, $params);
            } catch (\Throwable $e) {
                $records = [];
                $sqlErrors = [$e->getMessage()];
            }
        }

        $fyList = [];
        $fyErrors = [];
        try {
            $fyList = DB::select('SELECT fiscal_year_master_id, fy FROM dbo.fiscal_year_master ORDER BY fy_startdate DESC');
        } catch (\Throwable $e) {
            $fyErrors = [$e->getMessage()];
        }

        $officeList = [];
        $officeErrors = [];
        try {
            $officeList = DB::select("
                SELECT OfficeList_id,
                       ISNULL(CAST(officeList_engName    AS NVARCHAR(500)),'') AS officeList_engName,
                       ISNULL(CAST(officeList_NepaliName AS NVARCHAR(500)),'') AS officeList_NepaliName
                FROM dbo.OfficeList
                ORDER BY officeList_engName
            ");
            foreach ($officeList as $o) {
                $o->officeDisplayName = trim($o->officeList_engName).' — '.trim($o->officeList_NepaliName);
            }
        } catch (\Throwable $e) {
            $officeErrors = [$e->getMessage()];
        }

        $userList = [];
        $userErrors = [];
        try {
            $userList = DB::select("
                SELECT CAST(user_id AS VARCHAR(50)) AS darta_user_id,
                       ISNULL(CAST(username AS NVARCHAR(200)),'') AS username
                FROM dbo.DartaChalaniUsers
                ORDER BY username
            ");
        } catch (\Throwable $e) {
            $userErrors = [$e->getMessage()];
        }

        $dbConnected = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $dbConnected = false;
        }

        return view('darta.report', compact(
            'records', 'search', 'fyFilter', 'officeFilter',
            'dartaMitiFrom', 'dartaMitiTo', 'userFilter', 'hasFilter',
            'fyList', 'officeList', 'userList',
            'sqlErrors', 'fyErrors', 'officeErrors', 'userErrors', 'dbConnected'
        ));
    }
}
