<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Ported 1:1 from dashboard.php — last-7-days Darta vs Chalani counts,
 * rendered with the same Chart.js line chart.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $username = Auth::user()->username;

        $labels = [];
        $dartaCounts = [];
        $chalaniCounts = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $labels[] = now()->subDays($i)->format('D, d M');

            $dartaRow = DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM [Darta_Chalani_Centralise_System].[dbo].[Darta_SEBON] WHERE CAST(createon AS DATE) = ?',
                [$date]
            );
            $dartaCounts[] = $dartaRow ? (int) $dartaRow->cnt : 0;

            $chalaniRow = DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM [Darta_Chalani_Centralise_System].[dbo].[Chalani_SEBON] WHERE CAST(chalani_requested_datetime AS DATE) = ?',
                [$date]
            );
            $chalaniCounts[] = $chalaniRow ? (int) $chalaniRow->cnt : 0;
        }

        return view('dashboard.index', [
            'username' => $username,
            'labelsJson' => json_encode($labels),
            'dartaJson' => json_encode($dartaCounts),
            'chalaniJson' => json_encode($chalaniCounts),
            'totalDarta' => array_sum($dartaCounts),
            'totalChalani' => array_sum($chalaniCounts),
        ]);
    }
}
