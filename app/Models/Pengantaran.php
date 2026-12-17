<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pengantaran extends Model {
    protected $table = 'pengantaran';
    protected $guarded = [];
    protected $casts = ['tanggal_jadwal'=>'datetime', 'tanggal_jadwal_ulang'=>'datetime'];
    public function detail() { return $this->hasMany(DetailPengantaran::class); }
    public function kurir() { return $this->belongsTo(User::class, 'user_id'); }
}
