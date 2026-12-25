<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'orders'] as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->renameColumn('commission_rate', 'platform_fee_rate'));
        }

        // Pencairan manual lama dipindah ke withdraw "selesai" supaya saldo EO tidak muncul lagi.
        foreach (DB::table('eo_payouts')->orderBy('id')->get() as $p) {
            DB::table('withdrawals')->insert([
                'eo_id' => $p->eo_id, 'user_id' => $p->eo_id,
                'beneficiary_name' => Crypt::encryptString('-'), 'beneficiary_account' => Crypt::encryptString('-'),
                'beneficiary_bank' => '-', 'amount' => $p->amount, 'status' => 'completed',
                'admin_note' => trim('Pencairan manual lama. '.$p->note),
                'paid_at' => $p->paid_at, 'created_at' => $p->created_at, 'updated_at' => $p->updated_at,
            ]);
        }
        Schema::drop('eo_payouts');

        DB::table('orders')->whereIn('status', ['pending_verification', 'rejected'])->update(['status' => 'cancelled']);

        Schema::create('fee_settlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('eo_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('amount', 15, 2);
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::table('orders', fn (Blueprint $t) => $t->foreignId('fee_settlement_id')->nullable()->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak bisa dibatalkan; pulihkan dari backup database.');
    }
};
