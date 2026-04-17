<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function announce()
    {
        return view('layouts.announcement');
    }
}
