<?php

namespace App\Models\SINoALICE;

use App\Models\Model;

class MstTable extends Model
{
    protected $table = 'mst_tables';
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
    protected $connection = 'sinoalice';

    protected $casts = [
        'data' => 'array',
    ];
}
