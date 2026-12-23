<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Kategori;
use App\Models\Order;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * Display the dashboard.
     */
    public function index()
    {
        $totalEvents = Event::count();
        $totalCategories = Kategori::count();
        $totalOrders = Order::count();
        $activeEvents = Event::with('kategori')
            ->where('tanggal_waktu', '>=', Carbon::today())
            ->orderBy('tanggal_waktu')
            ->get();

        return view('admin.dashboard', compact('totalEvents', 'totalCategories', 'totalOrders', 'activeEvents'));
    }
}
