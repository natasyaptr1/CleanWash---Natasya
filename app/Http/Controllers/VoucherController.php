<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        $data = Voucher::latest()->paginate(10);
        return view('voucher.index', compact('data'));
    }

    public function store(Request $r)
    {
        $r->merge(['nomor_voucher' => strtoupper(trim((string) $r->nomor_voucher))]);
        $v = $r->validate([
            'nomor_voucher' => 'required|string|max:30|unique:voucher,nomor_voucher',
            'nilai' => 'required|numeric|min:1',
            'berlaku_sampai' => 'required|date|after_or_equal:today',
        ]);
        Voucher::create($v + ['status' => 'AKTIF']);
        return back()->with('ok', 'Voucher disimpan.');
    }

    public function destroy(Voucher $voucher)
    {
        if ($voucher->status === 'TERPAKAI') {
            return back()->withErrors(['hapus' => 'Voucher yang sudah terpakai tidak bisa dihapus.']);
        }
        $voucher->delete();
        return back()->with('ok', 'Voucher dihapus.');
    }
}
