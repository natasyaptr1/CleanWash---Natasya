<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $table = 'voucher';
    protected $guarded = [];
    protected $casts = ['berlaku_sampai' => 'date'];

    /** Voucher sah: status AKTIF dan belum lewat masa berlaku. */
    public function sah(): bool
    {
        return $this->status === 'AKTIF' && $this->berlaku_sampai->endOfDay()->isFuture();
    }
}
