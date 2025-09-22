<?php

namespace App\Models\D4DJ;

use App\Models\Model;
use DB;

class ViewCount extends Model
{
    protected $connection = 'd4dj';
    protected $table = 'view_count';
    const UPDATED_AT = 'updatedTime';
}