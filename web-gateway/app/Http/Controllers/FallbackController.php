<?php
namespace App\Http\Controllers;

class FallbackController extends Controller
{
    public function __construct()
    {
        $this->middleware('web');
    }

    public function index($catchall)
    {
        return ext_view('layouts.error', ['statusCode' => 404], 'html', 404);
    }
}