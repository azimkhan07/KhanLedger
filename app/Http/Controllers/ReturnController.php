<?php

namespace App\Http\Controllers;

class ReturnController extends Controller
{
    public function index()
    {
        return view('returns.index');
    }
}
