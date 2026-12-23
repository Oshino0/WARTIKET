<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('withdrawals', 'reviewed_by')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->foreignId('reviewed_by')->nullable()->after('payment_id')->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->text('admin_note')->nullable();
            });
        }

        if (Schema::hasColumn('withdrawals', 'request_key')) {
            DB::table('withdrawals')->whereIn('status', ['pending', 'queued'])->update([
                'status' => 'legacy_pending',
                'admin_note' => DB::raw("COALESCE(admin_note, failure_note, 'Withdraw lama perlu diverifikasi sebelum transfer manual.')"),
            ]);
            DB::table('withdrawals')->where('status', 'failed')->update([
                'status' => 'rejected',
                'admin_note' => DB::raw("COALESCE(admin_note, failure_note, 'Permintaan withdraw lama gagal.')"),
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('withdrawals', 'reviewed_by')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->dropConstrainedForeignId('reviewed_by');
                $table->dropColumn(['reviewed_at', 'paid_at', 'admin_note']);
            });
        }

    }
};
