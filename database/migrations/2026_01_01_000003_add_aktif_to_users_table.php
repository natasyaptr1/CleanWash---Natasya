<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('aktif')->default(true)->after('peran');
        });
        // Peran lama ADMIN kini bernama SUPERADMIN
        DB::table('users')->where('peran', 'ADMIN')->update(['peran' => 'SUPERADMIN']);
    }

    public function down(): void
    {
        DB::table('users')->where('peran', 'SUPERADMIN')->update(['peran' => 'ADMIN']);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('aktif'));
    }
};
