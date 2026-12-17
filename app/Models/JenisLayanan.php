<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisLayanan extends Model
{
    protected $table = 'jenis_layanan';
    protected $guarded = [];
    protected $casts = ['perlu_setrika' => 'boolean', 'daftar_tahap_proses' => 'array'];

    public function tarif() { return $this->hasMany(TarifLayanan::class); }

    /** Tarif yang sedang berlaku untuk kecepatan tertentu. */
    public function tarifBerlaku(string $kecepatan): ?TarifLayanan
    {
        $hariIni = now()->toDateString();
        $q = $this->tarif()
            ->where('tingkat_kecepatan', $kecepatan)
            ->whereDate('berlaku_mulai', '<=', $hariIni)
            ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $hariIni))
            ->latest('berlaku_mulai');
        return $q->first();
    }

    public function isSepatu(): bool
    {
        return (bool) preg_match('/(sepatu|shoes|sneaker|sandal|boot)/i', $this->nama);
    }

    public function satuan(): string
    {
        if ($this->metode_hitung === 'BERAT') {
            return 'kg';
        }
        if ($this->isSepatu()) {
            return 'pasang';
        }
        return 'potong';
    }
}
