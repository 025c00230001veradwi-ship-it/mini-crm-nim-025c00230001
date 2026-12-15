<?php

namespace App\Http\Controllers;

use App\Services\Crm\DashboardStats;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Controller tipis: seluruh agregasi metrik dan query ringkasan ada di DashboardStats. */
class DashboardController extends Controller
{
    public function index(Request $request, DashboardStats $dashboard): View
    {
        return view('dashboard', $dashboard->overview($request->user()));
    }
}
