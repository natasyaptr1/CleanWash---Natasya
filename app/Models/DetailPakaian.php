<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPakaian extends Model
{
    protected $table = 'detail_pakaian';
    protected $guarded = [];

    public function transaksi() { return $this->belongsTo(TransaksiLaundry::class, 'transaksi_laundry_id'); }
}
