<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawal_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('withdrawal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['withdrawal_id', 'payment_id']);
            $table->index(['payment_id', 'withdrawal_id']);
        });

        if (Schema::hasColumn('withdrawals', 'payment_id')) {
            DB::table('withdrawals')
                ->whereNotNull('payment_id')
                ->orderBy('id')
                ->chunk(200, function ($rows) {
                    $links = $rows->map(fn ($row) => [
                        'withdrawal_id' => $row->id,
                        'payment_id' => $row->payment_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])->all();

                    DB::table('withdrawal_payments')->insert($links);
                });

            Schema::table('withdrawals', function (Blueprint $table) {
                $table->dropIndex(['payment_id', 'status']);
                $table->dropConstrainedForeignId('payment_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('withdrawals', 'payment_id')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            });

            DB::table('withdrawal_payments')
                ->selectRaw('withdrawal_id, MIN(payment_id) as payment_id')
                ->groupBy('withdrawal_id')
                ->get()
                ->each(fn ($row) => DB::table('withdrawals')->where('id', $row->withdrawal_id)->update([
                    'payment_id' => $row->payment_id,
                ]));
        }

        Schema::dropIfExists('withdrawal_payments');
    }
};
