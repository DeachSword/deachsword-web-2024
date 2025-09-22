<?php

namespace App\Models;

use App\Models\Model;
use DB;

class WebPageCounterV2 extends Model
{
    protected $connection = 'counter';
    protected $table = 'webpagev2';
    public $timestamps = false;
}