<?php

namespace App\Models\DearSakura;

use App\Models\Model;

class Favourite extends Model
{

    protected $connection = 'deachsword';
    protected $table = 'deachsword.dearsakura_favourites';
    protected $primaryKey = 'id';

    const CREATED_AT = 'createdTime';

}
