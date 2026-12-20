<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\DetailOrder;
use App\Models\Order;
use App\Models\Tiket;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Riwayat pembelian milik user yang sedang login.
     */
    public function index()
    {
        $user = Auth::user();

        $orders = Order::where('user_id', $user->id)
            ->with('event')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('orders.index', compact('orders'));
    }

    /**
     * Detail satu pesanan (hanya boleh dilihat oleh pemiliknya).
     */
    public function show(Order $order)
    {
        abort_if((int) $order->user_id !== (int) Auth::id(), 403, 'Pesanan ini bukan milik Anda.');

        $order->load('detailOrders.tiket.tipeTiket', 'event'); // SOAL 2: muat tipe tiket

        return view('orders.show', compact('order'));
    }

    /**
     * Menyimpan pesanan dari halaman detail event (AJAX POST).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'event_id' => 'required|exists:events,id',
            'items' => 'required|array|min:1',
            'items.*.tiket_id' => 'required|integer|exists:tikets,id',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        $user = Auth::user();

        // Gabungkan item dengan tiket yang sama supaya pengecekan stok akurat
        $items = collect($data['items'])
            ->groupBy('tiket_id')
            ->map(fn ($rows, $tiketId) => [
                'tiket_id' => (int) $tiketId,
                'jumlah' => $rows->sum('jumlah'),
            ])
            ->values();

        try {
            // transaction
            $order = DB::transaction(function () use ($data, $items, $user) {
                $total = 0;
                $tickets = [];

                // validate stock and calculate total
                foreach ($items as $it) {
                    $t = Tiket::lockForUpdate()->findOrFail($it['tiket_id']);

                    if ((int) $t->event_id !== (int) $data['event_id']) {
                        throw new \Exception('Tiket tidak sesuai dengan event yang dipilih.');
                    }

                    if ($t->stok < $it['jumlah']) {
                        $namaTipe = $t->tipeTiket?->nama ?? 'tiket'; // SOAL 2
                        throw new \Exception("Stok tidak cukup untuk tipe: {$namaTipe}");
                    }

                    $total += ($t->harga ?? 0) * $it['jumlah'];
                    $tickets[$t->id] = $t;
                }

                $order = Order::create([
                    'user_id' => $user->id,
                    'event_id' => $data['event_id'],
                    'order_date' => Carbon::now(),
                    'total_harga' => $total,
                ]);

                foreach ($items as $it) {
                    $t = $tickets[$it['tiket_id']];
                    $subtotal = ($t->harga ?? 0) * $it['jumlah'];

                    DetailOrder::create([
                        'order_id' => $order->id,
                        'tiket_id' => $t->id,
                        'jumlah' => $it['jumlah'],
                        'subtotal_harga' => $subtotal,
                    ]);

                    // reduce stock
                    $t->stok = max(0, $t->stok - $it['jumlah']);
                    $t->save();
                }

                return $order;
            });

            // flash success message to session so it appears after redirect
            session()->flash('success', 'Pesanan berhasil dibuat.');

            return response()->json([
                'ok' => true,
                'order_id' => $order->id,
                'redirect' => route('orders.index'),
            ]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
