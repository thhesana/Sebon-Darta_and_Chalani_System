<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Creates the NEW Darta objects (additive only; nothing existing is altered):
 *
 *   dbo.fn_Get_Darta_Edit_Hash        row version for the edit screen
 *   dbo.usp_Insert_Darta_SEBON_v2     create a Darta (the original usp_Insert_Darta_SEBON stays unchanged)
 *   dbo.usp_Get_Darta_For_Edit_SEBON  read one Darta + RowHash for the edit screen
 *   dbo.usp_Update_Darta_SEBON        save the edit screen
 *
 * Each object is created from database/sql/<name>.sql only if it does not exist yet.
 * Skipped on any connection other than SQL Server (the tests use SQLite).
 */
return new class extends Migration
{
    /** Creation order matters: the function is used by the procedures. */
    private const OBJECTS = [
        'fn_Get_Darta_Edit_Hash' => 'FN',
        'usp_Insert_Darta_SEBON_v2' => 'P',
        'usp_Get_Darta_For_Edit_SEBON' => 'P',
        'usp_Update_Darta_SEBON' => 'P',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            return;
        }

        foreach (self::OBJECTS as $name => $type) {
            $row = DB::selectOne('SELECT OBJECT_ID(?) AS id', ['dbo.'.$name]);
            if (($row->id ?? null) === null) {
                DB::unprepared(file_get_contents(database_path('sql/'.$name.'.sql')));
            }
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            return;
        }

        // Drops only the objects this migration creates, procedures before the function.
        foreach (array_reverse(self::OBJECTS, true) as $name => $type) {
            $kind = $type === 'FN' ? 'FUNCTION' : 'PROCEDURE';
            DB::unprepared("IF OBJECT_ID(N'dbo.{$name}') IS NOT NULL DROP {$kind} dbo.{$name};");
        }
    }
};
