<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->dropUnique(['request_key']);
                $table->dropUnique(['reference_no']);
                $table->dropColumn(['request_key', 'reference_no', 'failure_note']);
            });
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

        if (! Schema::hasColumn('withdrawals', 'request_key')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->uuid('request_key')->nullable()->unique();
                $table->string('reference_no')->nullable()->unique();
                $table->string('failure_note')->nullable();
            });
        }
    }
};
