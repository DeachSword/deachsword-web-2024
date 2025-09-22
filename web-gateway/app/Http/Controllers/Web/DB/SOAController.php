<?php

namespace App\Http\Controllers\Web\DB;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\EncResponse;

class SOAController extends Controller
{
    
    public function __construct()
    {
        parent::__construct();
    }
    
    public function test()
    {
        return $this->RESP->jsonResponseData(200, 'success', [
            "e" => [
                "code" => 7,
                "message" => "Missing params"
            ]
        ]);
    }
}
