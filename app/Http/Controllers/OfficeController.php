<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ported 1:1 from officeLIst.php, office_add.php, office_edit.php and
 * ajax_add_office.php.
 */
class OfficeController extends Controller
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

    // ── officeLIst.php ──────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));

        $whereSql = ' WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $whereSql .= " AND ([officeList_engName] LIKE ? OR [officeList_NepaliName] LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $countSql = 'SELECT COUNT(*) AS total FROM [Darta_Chalani_Centralise_System].[dbo].[OfficeList]'.$whereSql;
        $totalRows = (int) (DB::selectOne($countSql, $params)->total ?? 0);

        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT [OfficeList_id],[officeList_engName],[officeList_NepaliName]
                FROM [Darta_Chalani_Centralise_System].[dbo].[OfficeList]'
                .$whereSql.
                ' ORDER BY [OfficeList_id] DESC
                  OFFSET ? ROWS FETCH NEXT ? ROWS ONLY';

        $queryParams = array_merge($params, [$offset, $perPage]);
        $rows = DB::select($sql, $queryParams);

        foreach ($rows as $r) {
            foreach ($r as $k => $v) {
                $r->$k = $this->fixEncoding($v);
            }
        }

        return view('office.index', compact('rows', 'search', 'page', 'totalPages', 'totalRows', 'offset'));
    }

    // ── office_add.php (GET) ────────────────────────────────────────────────
    public function create()
    {
        return view('office.create', ['errors' => [], 'engName' => '', 'nepaliName' => '']);
    }

    // ── office_add.php (POST) ───────────────────────────────────────────────
    public function store(Request $request)
    {
        $engName = trim((string) $request->input('engName', ''));
        $nepaliName = trim((string) $request->input('nepaliName', ''));
        $errors = [];

        if ($engName === '') {
            $errors[] = 'English name is required.';
        }
        if ($nepaliName === '') {
            $errors[] = 'Nepali name is required.';
        }

        if (empty($errors)) {
            try {
                DB::insert(
                    'INSERT INTO [Darta_Chalani_Centralise_System].[dbo].[OfficeList] ([officeList_engName],[officeList_NepaliName]) VALUES (?,?)',
                    [$engName, $nepaliName]
                );
                session(['success' => 'Office added successfully.']);

                return redirect()->route('offices.index');
            } catch (\Throwable $e) {
                $errors[] = 'DB Error: '.$e->getMessage();
            }
        }

        return view('office.create', compact('errors', 'engName', 'nepaliName'));
    }

    // ── office_edit.php (GET) ───────────────────────────────────────────────
    public function edit($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            session(['error' => 'Invalid office ID.']);

            return redirect()->route('offices.index');
        }

        $row = DB::selectOne(
            'SELECT [OfficeList_id],[officeList_engName],[officeList_NepaliName]
             FROM [Darta_Chalani_Centralise_System].[dbo].[OfficeList]
             WHERE [OfficeList_id]=?', [$id]
        );

        if (! $row) {
            session(['error' => 'Office record not found.']);

            return redirect()->route('offices.index');
        }

        $engName = $this->fixEncoding($row->officeList_engName);
        $nepaliName = $this->fixEncoding($row->officeList_NepaliName);

        return view('office.edit', ['id' => $id, 'engName' => $engName, 'nepaliName' => $nepaliName, 'errors' => []]);
    }

    // ── office_edit.php (POST) ──────────────────────────────────────────────
    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $engName = trim((string) $request->input('engName', ''));
        $nepaliName = trim((string) $request->input('nepaliName', ''));
        $errors = [];

        if ($engName === '') {
            $errors[] = 'English name is required.';
        }
        if ($nepaliName === '') {
            $errors[] = 'Nepali name is required.';
        }

        if (empty($errors)) {
            try {
                DB::update(
                    'UPDATE [Darta_Chalani_Centralise_System].[dbo].[OfficeList]
                     SET [officeList_engName]=?, [officeList_NepaliName]=?
                     WHERE [OfficeList_id]=?',
                    [$engName, $nepaliName, $id]
                );
                session(['success' => 'Office updated successfully.']);

                return redirect()->route('offices.index');
            } catch (\Throwable $e) {
                $errors[] = 'DB Error: '.$e->getMessage();
            }
        }

        return view('office.edit', compact('id', 'engName', 'nepaliName', 'errors'));
    }

    // ── office_delete.php (referenced but missing in the legacy app — now implemented) ──
    public function destroy($id)
    {
        $id = (int) $id;

        try {
            DB::delete('DELETE FROM [Darta_Chalani_Centralise_System].[dbo].[OfficeList] WHERE [OfficeList_id]=?', [$id]);
            session(['success' => 'Office deleted successfully.']);
        } catch (\Throwable $e) {
            session(['error' => 'DB Error: '.$e->getMessage()]);
        }

        return redirect()->route('offices.index');
    }

    // ── ajax_add_office.php ─────────────────────────────────────────────────
    public function ajaxAdd(Request $request)
    {
        $officeName = trim((string) $request->input('officeName', ''));
        if ($officeName === '') {
            return response()->json(['ok' => false, 'error' => 'Office name is required.'], 400);
        }

        $dupSql = "
            SELECT TOP 1
                OfficeList_id,
                officeList_engName,
                officeList_NepaliName
            FROM dbo.OfficeList
            WHERE LTRIM(RTRIM(CAST(officeList_engName AS NVARCHAR(500)))) = ?
               OR LTRIM(RTRIM(CAST(officeList_NepaliName AS NVARCHAR(500)))) = ?
        ";

        try {
            $existing = DB::selectOne($dupSql, [$officeName, $officeName]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }

        if ($existing) {
            $eng = (string) $existing->officeList_engName;
            $nep = (string) $existing->officeList_NepaliName;

            return response()->json([
                'ok' => true,
                'existing' => true,
                'OfficeList_id' => (int) $existing->OfficeList_id,
                'officeList_engName' => $eng,
                'officeList_NepaliName' => $nep,
                'officeDisplayName' => $eng.($nep !== '' && $nep !== $eng ? ' — '.$nep : ''),
            ]);
        }

        $insSql = "
            INSERT INTO dbo.OfficeList (officeList_engName, officeList_NepaliName, active)
            OUTPUT INSERTED.OfficeList_id, INSERTED.officeList_engName, INSERTED.officeList_NepaliName
            VALUES (?, ?, 1)
        ";

        try {
            $row = DB::selectOne($insSql, [$officeName, $officeName]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }

        if (! $row) {
            return response()->json(['ok' => false, 'error' => 'Insert succeeded but ID was not returned.'], 500);
        }

        $eng = (string) $row->officeList_engName;
        $nep = (string) $row->officeList_NepaliName;

        return response()->json([
            'ok' => true,
            'existing' => false,
            'OfficeList_id' => (int) $row->OfficeList_id,
            'officeList_engName' => $eng,
            'officeList_NepaliName' => $nep,
            'officeDisplayName' => $eng.($nep !== '' && $nep !== $eng ? ' — '.$nep : ''),
        ]);
    }
}
