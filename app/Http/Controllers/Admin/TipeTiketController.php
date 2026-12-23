<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TipeTiket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * SOAL 2 - CRUD Tipe Tiket untuk admin.
 * Polanya sama dengan CategoryController (Module 8): satu halaman + modal tambah/edit/hapus.
 */
class TipeTiketController extends Controller
{
    /**
     * READ - menampilkan daftar tipe tiket beserta jumlah tiket yang memakainya.
     */
    public function index()
    {
        $ticketTypes = TipeTiket::orderBy('nama')->get();

        return view('admin.ticket-type.index', compact('ticketTypes'));
    }

    /**
     * CREATE - menyimpan tipe tiket baru.
     */
    public function store(Request $request)
    {
        $payload = $request->validate([
            'nama' => 'required|string|max:255|unique:tipe_tikets,nama',
        ], [
            'nama.required' => 'Nama tipe tiket wajib diisi.',
            'nama.unique' => 'Tipe tiket ":input" sudah ada.',
        ]);

        TipeTiket::create([
            'nama' => $payload['nama'],
        ]);

        return redirect()->route('admin.ticket-types.index')->with('success', 'Tipe tiket berhasil ditambahkan.');
    }

    /**
     * UPDATE - mengubah nama tipe tiket.
     * Master tipe tiket dikelola terpisah dari kolom tipe Modul 10 pada tiket.
     */
    public function update(Request $request, string $id)
    {
        $tipeTiket = TipeTiket::findOrFail($id);

        $payload = $request->validate([
            // unique, tapi abaikan data yang sedang diedit
            'nama' => ['required', 'string', 'max:255', Rule::unique('tipe_tikets', 'nama')->ignore($tipeTiket->id)],
        ], [
            'nama.required' => 'Nama tipe tiket wajib diisi.',
            'nama.unique' => 'Tipe tiket ":input" sudah ada.',
        ]);

        $tipeTiket->nama = $payload['nama'];
        $tipeTiket->save();

        return redirect()->route('admin.ticket-types.index')->with('success', 'Tipe tiket berhasil diperbarui.');
    }

    /**
     * DELETE - menghapus tipe tiket yang sudah tidak digunakan.
     * Master tipe tiket dikelola terpisah dari kolom tipe Modul 10.
     */
    public function destroy(string $id)
    {
        $tipeTiket = TipeTiket::findOrFail($id);
        $tipeTiket->delete();

        return redirect()->route('admin.ticket-types.index')->with('success', 'Tipe tiket berhasil dihapus.');
    }
}
