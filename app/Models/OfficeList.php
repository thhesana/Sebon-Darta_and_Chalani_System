<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfficeList extends Model
{
    protected $connection = 'sqlsrv';

    protected $table = 'OfficeList';

    protected $primaryKey = 'OfficeList_id';

    public $timestamps = false;

    protected $fillable = [
        'officeList_engName',
        'officeList_NepaliName',
        'active',
    ];
}
