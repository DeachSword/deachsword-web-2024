<?php

namespace App\Models\SINoALICE;

use App\Models\Model;

class Webhook extends Model
{
    protected $connection = 'sinoalice';
    protected $table = 'webhooks';
    public $timestamps = false;
}