<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Quick date-range presets shared by the Darta and Chalani reports.
 * All values are AD (Y-m-d); labels are Nepali.
 */
class ReportDates
{
    /** Default range when the user has not chosen any date: yesterday. */
    public static function defaultRange(): array
    {
        $y = now()->subDay()->format('Y-m-d');

        return [$y, $y];
    }

    /** @return array<string, array{label:string, from:string, to:string}> */
    public static function presets(): array
    {
        $today = now()->startOfDay();
        $t = $today->format('Y-m-d');

        // Start of the current BS month = today minus (BS day - 1)
        $bsToday = NepaliDate::adToBs($t, '');
        $bsDay = $bsToday !== '' ? (int) substr($bsToday, 8, 2) : 1;
        $monthStart = $today->copy()->subDays(max(0, $bsDay - 1))->format('Y-m-d');

        // Start of the current fiscal year (highest fiscal_year_master_id)
        $fyStart = null;
        try {
            $fy = DB::selectOne('SELECT TOP 1 CONVERT(varchar, fy_startdate, 23) AS s FROM dbo.fiscal_year_master ORDER BY fiscal_year_master_id DESC');
            $fyStart = $fy->s ?? null;
        } catch (\Throwable $e) {
            // presets still work without the FY option
        }

        $presets = [
            'today' => ['label' => 'आज', 'from' => $t, 'to' => $t],
            'yesterday' => ['label' => 'हिजो', 'from' => $today->copy()->subDay()->format('Y-m-d'), 'to' => $today->copy()->subDay()->format('Y-m-d')],
            'last7' => ['label' => 'पछिल्लो ७ दिन', 'from' => $today->copy()->subDays(6)->format('Y-m-d'), 'to' => $t],
            'month' => ['label' => 'यो महिना', 'from' => $monthStart, 'to' => $t],
        ];
        if ($fyStart) {
            $presets['fy'] = ['label' => 'यो आ.व.', 'from' => $fyStart, 'to' => $t];
        }

        return $presets;
    }
}
