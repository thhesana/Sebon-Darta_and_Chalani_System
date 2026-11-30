<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/**
 * Ported from debug_columns.php. The legacy version had NO auth check at
 * all (publicly exposed schema info) — this route sits behind the 'auth'
 * middleware group in routes/web.php, closing that hole while keeping the
 * same diagnostic output for logged-in users.
 */
class DebugController extends Controller
{
    public function columns()
    {
        $tables = [
            'Chalani_SEBON',
            'Chalani_SEBON_Requester',
            'Employee_Information',
            'fiscal_year_master',
            'inv_department',
            'inv_division',
            'inv_Section',
            'DartaChalaniUsers',
        ];

        $output = [];
        $errors = [];
        foreach ($tables as $tbl) {
            try {
                $row = DB::selectOne("SELECT TOP 1 * FROM $tbl");
                $cols = $row ? array_keys((array) $row) : ['(empty table)'];
                $output[$tbl] = $cols;
            } catch (\Throwable $e) {
                $errors[$tbl] = $e->getMessage();
            }
        }

        return view('debug.columns', compact('tables', 'output', 'errors'));
    }
}
