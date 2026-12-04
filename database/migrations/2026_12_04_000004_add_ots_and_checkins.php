<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('sold_by')->nullable()->after('source')->constrained('users')->nullOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            // The cashier who took the money on site (OTS / upgrade).
            $table->foreignId('collected_by')->nullable()->after('order_id')->constrained('users')->nullOnDelete();
        });

        // One row per ticket per day, so a full pass can be used again on the next day.
        Schema::create('ticket_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->date('checkin_date');
            $table->dateTime('checked_in_at');
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ticket_id', 'checkin_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_checkins');
        Schema::table('payments', fn (Blueprint $t) => $t->dropConstrainedForeignId('collected_by'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropConstrainedForeignId('sold_by'));
    }
};
