<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_types', function (Blueprint $table) {
            // single = normal ticket, daily = valid on valid_date only, full = valid on every event day.
            $table->string('pass_type', 10)->default('single')->after('name');
            $table->date('valid_date')->nullable()->after('pass_type');
            $table->boolean('is_sold_out')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_types', fn (Blueprint $t) => $t->dropColumn(['pass_type', 'valid_date', 'is_sold_out']));
    }
};
