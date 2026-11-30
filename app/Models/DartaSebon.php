<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DartaSebon extends Model
{
    protected $connection = 'sqlsrv';

    protected $table = 'Darta_SEBON';

    protected $primaryKey = 'Darta_SEBON_ID';

    public $timestamps = false;

    protected $fillable = [
        'DARTA_NUMBER',
        'DARTA_MITI',
        'DARTA_PATRA_SANKHYA',
        'DARTA_PATRA_MITI',
        'OfficeList_id',
        'darta_subject',
        'fiscal_year_master_id',
        'createon',
        'darta_user_id',
    ];
}
