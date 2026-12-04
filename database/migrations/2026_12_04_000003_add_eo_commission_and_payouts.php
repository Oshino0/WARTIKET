<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Snapshot of the EO's commission at order time, so later rate changes never rewrite history.
            $table->decimal('commission_rate', 5, 2)->default(0)->after('total');
        });

        DB::statement('UPDATE orders SET commission_rate = COALESCE((SELECT commission_rate FROM users WHERE users.id = orders.eo_id), 0) WHERE eo_id IS NOT NULL');

        Schema::create('eo_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eo_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('paid_at');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['eo_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eo_payouts');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('commission_rate'));
    }
};
