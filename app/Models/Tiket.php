<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tiket extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'tipe_tiket_id', // SOAL 2: menggantikan kolom enum 'tipe'
        'harga',
        'stok',
    ];

    /**
     * SOAL 2 - tipe tiket (Reguler, Premium, VIP, Early Bird, ...)
     */
    public function tipeTiket()
    {
        return $this->belongsTo(TipeTiket::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function detailOrders()
    {
        return $this->hasMany(DetailOrder::class);
    }

    public function orders()
    {
        return $this->belongsToMany(Order::class, 'detail_orders')
            ->withPivot('jumlah', 'subtotal_harga');
    }
}
