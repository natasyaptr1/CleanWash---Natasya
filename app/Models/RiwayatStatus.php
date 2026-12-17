<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['waktu_ubah' => 'datetime'];

    public function petugas() { return $this->belongsTo(User::class, 'user_id'); }
}
