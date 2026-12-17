<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifLayanan extends Model
{
    protected $table = 'tarif_layanan';
    protected $guarded = [];
    protected $casts = [
        'berlaku_mulai' => 'date',
        'berlaku_sampai' => 'date',
        'harga_satuan' => 'float',
    ];

    public function layanan() { return $this->belongsTo(JenisLayanan::class, 'jenis_layanan_id'); }
}
