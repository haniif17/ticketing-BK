<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;

class HistoriesController extends Controller
{
    /**
     * Menampilkan seluruh transaksi pembelian.
     */
    public function index()
    {
        $histories = Order::with(['user', 'event'])->latest()->get();

        return view('admin.history.index', compact('histories'));
    }

    /**
     * Menampilkan detail satu transaksi.
     */
    public function show(string $history)
    {
        $order = Order::with(['detailOrders.tiket.tipeTiket', 'event', 'user'])->findOrFail($history); // SOAL 2

        return view('admin.history.show', compact('order'));
    }
}
