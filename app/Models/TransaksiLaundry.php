<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiLaundry extends Model
{
    protected $table = 'transaksi_laundry';
    protected $guarded = [];
    protected $casts = ['tanggal_terima' => 'date'];

    public function pelanggan() { return $this->belongsTo(Pelanggan::class); }
    public function layanan()   { return $this->belongsTo(JenisLayanan::class, 'jenis_layanan_id'); }
    public function petugas()   { return $this->belongsTo(User::class, 'user_id'); }
    public function voucher()   { return $this->belongsTo(Voucher::class); }
    public function detail()    { return $this->hasMany(DetailPakaian::class); }
    public function pembayaran(){ return $this->hasMany(Pembayaran::class); }
    public function revisi() { return $this->hasMany(RevisiTransaksi::class); }
    public function insiden() { return $this->hasMany(LaporanKompensasi::class); }
    public function detailPengantaran() { return $this->hasMany(DetailPengantaran::class); }
    public function riwayat()   { return $this->hasMany(RiwayatStatus::class)->orderBy('waktu_ubah'); }

    /** Tahap yang akan datang setelah status sekarang (null kalau sudah terakhir). */
    public function tahapBerikutnya(): ?string
    {
        $tahap = $this->layanan?->daftar_tahap_proses ?? [];
        $i = array_search($this->status, $tahap, true);
        return ($i === false) ? null : ($tahap[$i + 1] ?? null);
    }

    public function catatStatus(string $status, int $userId, ?string $catatan = null): void
    {
        $this->update(['status' => $status]);
        $this->riwayat()->create(['status' => $status, 'user_id' => $userId, 'catatan' => $catatan, 'waktu_ubah' => now()]);
    }

    public function kelas(): string
    {
        return 'st-' . strtolower((string) $this->status);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'DITERIMA'    => 'Diterima',
            'DICUCI'      => 'Dicuci',
            'DIKERINGKAN' => 'Dikeringkan',
            'DISETRIKA'   => 'Disetrika',
            'SELESAI'     => 'Siap Diambil',
            'DIAMBIL'     => 'Sudah Diambil',
            'DIBATALKAN'  => 'Dibatalkan',
            'DIKIRIM'     => 'Sudah Diantar',
            default       => ucfirst(strtolower((string) $this->status)),
        };
    }

    public function badge(): string
    {
        return $this->kelas();
    }
}
