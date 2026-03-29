<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DriverDashboardController extends Controller
{
    public function index(): View
    {
        return view('driver.dashboard');
    }
}