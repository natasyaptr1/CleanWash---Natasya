<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $guarded = [];

    public function petugas() { return $this->belongsTo(User::class, 'user_id'); }
}
