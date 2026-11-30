<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ported 1:1 from subject_suggest.php.
 */
class SubjectSuggestController extends Controller
{
    public function index(Request $request)
    {
        $q = '%'.trim((string) $request->query('q', '')).'%';

        $sql = "
            SELECT DISTINCT TOP 10 subject
            FROM (
                SELECT chalani_subject AS subject FROM [dbo].[Chalani_SEBON]
                UNION ALL
                SELECT darta_subject   AS subject FROM [dbo].[Darta_SEBON]
            ) AS AllSubjects
            WHERE subject IS NOT NULL
              AND LTRIM(RTRIM(subject)) <> ''
              AND subject LIKE ?
            ORDER BY subject
        ";

        $rows = collect(DB::select($sql, [$q]))->pluck('subject')->values();

        return response()->json($rows);
    }
}
