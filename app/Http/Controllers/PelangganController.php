<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $r)
    {
        $data = Pelanggan::withCount('transaksi')
            ->when($r->q, fn ($q, $s) => $q->where('nama', 'like', "%$s%")->orWhere('no_telp', 'like', "%$s%"))
            ->latest()->paginate(10)->withQueryString();
        return view('pelanggan.index', compact('data'));
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'nama' => 'required|string|max:100',
            'no_telp' => 'required|string|max:20',
            'alamat' => 'nullable|string|max:255',
        ]);
        $v['boleh_bayar_tempo'] = $r->boolean('boleh_bayar_tempo');
        Pelanggan::create($v);
        return back()->with('ok', 'Pelanggan disimpan.');
    }

    public function destroy(Pelanggan $pelanggan)
    {
        if ($pelanggan->transaksi()->exists()) {
            return back()->withErrors(['hapus' => 'Pelanggan punya transaksi, tidak bisa dihapus.']);
        }
        $pelanggan->delete();
        return back()->with('ok', 'Pelanggan dihapus.');
    }
}
