<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('detail_pengantaran', function(Blueprint $t) {
            $t->string('alasan_gagal')->nullable();
            $t->timestamp('diterima_pada')->nullable();
        });
    }
    public function down(): void {
        Schema::table('detail_pengantaran', fn(Blueprint $t) => $t->dropColumn(['alasan_gagal','diterima_pada']));
    }
};
