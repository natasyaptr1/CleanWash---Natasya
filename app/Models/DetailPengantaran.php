<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DetailPengantaran extends Model {
    protected $table = 'detail_pengantaran';
    protected $guarded = [];
    protected $casts = ['diterima_pada'=>'datetime'];
    public function pengantaran() { return $this->belongsTo(Pengantaran::class); }
    public function transaksi() { return $this->belongsTo(TransaksiLaundry::class, 'transaksi_laundry_id'); }
}
