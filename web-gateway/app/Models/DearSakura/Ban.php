<?php

namespace App\Models\DearSakura;

use App\Models\Model;

class Ban extends Model
{

    protected $connection = 'deachsword';
    protected $table = 'deachsword.dearsakura_bans';
    protected $primaryKey = 'id';

}
