<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChalaniSebon extends Model
{
    protected $connection = 'sqlsrv';

    protected $table = 'Chalani_SEBON';

    protected $primaryKey = 'Chalani_SEBON_id';

    public $timestamps = false;

    protected $fillable = [
        'chalani_number',
        'chalani_date',
        'chalani_patra_sankhya',
        'chalani_patra_date',
        'chalani_subject',
        'patra_receiver_for_chalani',
        'patra_receiver_for_chalani_AS_CC',
        'chalani_approved_datetime',
        'chalani_requested_datetime',
        'fiscal_year_master_id',
        'sebon_user',
    ];
}
