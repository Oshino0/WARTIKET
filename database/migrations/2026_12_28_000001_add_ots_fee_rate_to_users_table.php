<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->decimal('platform_fee_rate_ots', 5, 2)->default(0));
        // Fee lama dipakai untuk keduanya sampai admin mengubahnya.
        DB::table('users')->update(['platform_fee_rate_ots' => DB::raw('COALESCE(platform_fee_rate, 0)')]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('platform_fee_rate_ots'));
    }
};
