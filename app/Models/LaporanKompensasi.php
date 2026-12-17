<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LaporanKompensasi extends Model {
    protected $table = 'laporan_kompensasi';
    protected $guarded = [];
    protected $casts = ['tanggal_laporan'=>'date'];
    public function transaksi() { return $this->belongsTo(TransaksiLaundry::class,'transaksi_laundry_id'); }
    public function detailPakaian() { return $this->belongsTo(DetailPakaian::class, 'detail_pakaian_id'); }
}
