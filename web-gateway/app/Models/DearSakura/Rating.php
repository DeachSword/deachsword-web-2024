<?php

namespace App\Models\DearSakura;

use App\Models\Model;

class Rating extends Model
{

    protected $connection = 'deachsword';
    protected $table = 'deachsword.dearsakura_rating';
    protected $primaryKey = 'id';

    const CREATED_AT = 'createdTime';
}
