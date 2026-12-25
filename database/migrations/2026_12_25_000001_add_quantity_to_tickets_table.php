<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jumlah orang yang masuk dengan satu QR. Tiket lama tetap 1 orang.
        Schema::table('tickets', fn (Blueprint $table) => $table->unsignedInteger('quantity')->default(1));
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn('quantity'));
    }
};
