<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FiscalYearMaster extends Model
{
    protected $connection = 'sqlsrv';

    protected $table = 'fiscal_year_master';

    protected $primaryKey = 'fiscal_year_master_id';

    public $timestamps = false;

    protected $fillable = [
        'fy',
        'fy_startdate',
        'fy_enddate',
        'fy_status',
        'created_date',
    ];
}
