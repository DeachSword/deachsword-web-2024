<?php

namespace App\Models\D4DJ;

use App\Models\Model;

class D4MstTable extends Model
{
    protected $table = 'mst_tables';
    protected $connection = 'd4dj';

    protected $casts = [
        'data' => 'array',
    ];
}
