<?php

namespace App\Models\DearSakura;

use App\Models\Model;

class Post extends Model
{

    protected $connection = 'deachsword';
    protected $table = 'deachsword.dearsakura';
    protected $primaryKey = 'id';

}
