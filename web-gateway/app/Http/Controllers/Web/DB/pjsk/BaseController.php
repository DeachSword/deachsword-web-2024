<?php

namespace App\Http\Controllers\Web\DB\pjsk;

use App\Http\Controllers\Controller;
use App\Models\pjsk\ProjectSekai;

class BaseController extends Controller {

    public function __construct(){
        parent::__construct();

        date_default_timezone_set('Asia/Taipei');
        // ProjectSekai::checkSystemVersion();
    }
}
