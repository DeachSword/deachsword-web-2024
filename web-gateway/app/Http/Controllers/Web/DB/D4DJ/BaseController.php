<?php

namespace App\Http\Controllers\Web\DB\D4DJ;

use App\Http\Controllers\Controller;

class BaseController extends Controller {

    public function __construct(){
        parent::__construct();

        // date_default_timezone_set('asia/tokyo');
        // date_default_timezone_set('UTC');
    }
}
