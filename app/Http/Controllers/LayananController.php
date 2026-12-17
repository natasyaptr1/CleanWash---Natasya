<?php

namespace App\Http\Controllers;

use App\Models\JenisLayanan;
use App\Models\TransaksiLaundry;
use Illuminate\Http\Request;

class LayananController extends Controller
{
    public function index()
    {
        $data = JenisLayanan::with('tarif')->get();
        return view('layanan.index', compact('data'));
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'nama' => 'required|string|max:80',
            'metode_hitung' => 'required|in:BERAT,JUMLAH',
            'harga_reguler' => 'required|numeric|min:0',
            'harga_express' => 'required|numeric|min:0',
        ]);
        $setrika = $r->boolean('perlu_setrika');
        $tahap = array_values(array_filter(['DITERIMA', 'DICUCI', 'DIKERINGKAN', $setrika ? 'DISETRIKA' : null, 'SELESAI', 'DIAMBIL']));

        $layanan = JenisLayanan::create([
            'nama' => $v['nama'],
            'metode_hitung' => $v['metode_hitung'],
            'perlu_setrika' => $setrika,
            'daftar_tahap_proses' => $tahap,
        ]);
        foreach (['REGULER' => $v['harga_reguler'], 'EXPRESS' => $v['harga_express']] as $k => $h) {
            $layanan->tarif()->create(['tingkat_kecepatan' => $k, 'harga_satuan' => $h, 'berlaku_mulai' => today()]);
        }
        return redirect()->route('layanan.index')->with('ok', 'Layanan berhasil ditambahkan.');
    }

    public function edit(JenisLayanan $layanan)
    {
        $data = JenisLayanan::with('tarif')->get();
        $editLayanan = $layanan;
        $reguler = (float) ($layanan->tarifBerlaku('REGULER')?->harga_satuan ?? 0);
        $express = (float) ($layanan->tarifBerlaku('EXPRESS')?->harga_satuan ?? 0);

        return view('layanan.index', compact('data', 'editLayanan', 'reguler', 'express'));
    }

    public function update(Request $r, JenisLayanan $layanan)
    {
        $v = $r->validate([
            'nama' => 'required|string|max:80',
            'metode_hitung' => 'required|in:BERAT,JUMLAH',
            'harga_reguler' => 'required|numeric|min:0',
            'harga_express' => 'required|numeric|min:0',
        ]);
        $setrika = $r->boolean('perlu_setrika');
        $tahap = array_values(array_filter(['DITERIMA', 'DICUCI', 'DIKERINGKAN', $setrika ? 'DISETRIKA' : null, 'SELESAI', 'DIAMBIL']));

        $layanan->update([
            'nama' => $v['nama'],
            'metode_hitung' => $v['metode_hitung'],
            'perlu_setrika' => $setrika,
            'daftar_tahap_proses' => $tahap,
        ]);

        $hariIni = today()->toDateString();
        foreach (['REGULER' => $v['harga_reguler'], 'EXPRESS' => $v['harga_express']] as $k => $h) {
            $tarif = $layanan->tarifBerlaku($k);
            if ($tarif && (float) $tarif->harga_satuan === (float) $h) {
                continue;
            }
            if ($tarif && $tarif->berlaku_mulai && $tarif->berlaku_mulai->format('Y-m-d') === $hariIni) {
                $tarif->update(['harga_satuan' => $h]);
            } else {
                if ($tarif) {
                    $tarif->update(['berlaku_sampai' => today()->subDay()]);
                }
                $layanan->tarif()->create([
                    'tingkat_kecepatan' => $k,
                    'harga_satuan' => $h,
                    'berlaku_mulai' => today(),
                ]);
            }
        }

        return redirect()->route('layanan.index')->with('ok', "Layanan {$layanan->nama} berhasil diperbarui.");
    }

    public function destroy(JenisLayanan $layanan)
    {
        if (TransaksiLaundry::where('jenis_layanan_id', $layanan->id)->exists()) {
            return back()->withErrors(['hapus' => 'Layanan sudah dipakai transaksi, tidak bisa dihapus.']);
        }
        $layanan->delete();
        return back()->with('ok', 'Layanan dihapus.');
    }
}

