<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Event;

class EventController extends Controller
{
    public function show(Event $event)
    {
        // SOAL 2: ikut muat tipe tiket dari setiap tiket
        $event->load(['tikets.tipeTiket', 'kategori', 'user']);

        return view('events.show', compact('event'));
    }
}
