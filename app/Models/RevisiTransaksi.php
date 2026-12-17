<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RevisiTransaksi extends Model {
    protected $table = 'revisi_transaksi';
    protected $guarded = [];
    public function transaksi() { return $this->belongsTo(TransaksiLaundry::class,'transaksi_laundry_id'); }
}
