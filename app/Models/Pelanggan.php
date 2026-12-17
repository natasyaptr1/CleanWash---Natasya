<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';
    protected $guarded = [];
    protected $casts = ['boleh_bayar_tempo' => 'boolean'];

    public function transaksi() { return $this->hasMany(TransaksiLaundry::class); }
}
