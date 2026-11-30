<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ported 1:1 from fiscal_year.php, add_fiscal_year.php and edit_fiscal_year.php.
 */
class FiscalYearController extends Controller
{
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
        $form = [
            'fy' => trim((string) $request->input('fy', '')),
            'fy_startdate' => $request->input('fy_startdate', ''),
            'fy_enddate' => $request->input('fy_enddate', ''),
            'fy_status' => $request->input('fy_status', ''),
        ];
        $errors = [];

        if ($form['fy'] === '') {
            $errors['fy'] = 'Fiscal Year is required';
        }
        if ($form['fy_startdate'] === '') {
            $errors['fy_startdate'] = 'Start Date required';
        }
        if ($form['fy_enddate'] === '') {
            $errors['fy_enddate'] = 'End Date required';
        }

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
        $form = [
            'fy' => trim((string) $request->input('fy', '')),
            'fy_startdate' => $request->input('fy_startdate', ''),
            'fy_enddate' => $request->input('fy_enddate', ''),
            'fy_status' => $request->input('fy_status', ''),
        ];
        $errors = [];

        if ($form['fy'] === '') {
            $errors['fy'] = 'Required';
        }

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
