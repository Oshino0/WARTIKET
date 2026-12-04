<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // eo_staff rows point at their owning EO account; commission is set on the EO row.
            $table->foreignId('eo_id')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
            $table->string('organization_name', 150)->nullable()->after('eo_id');
            $table->decimal('commission_rate', 5, 2)->default(0)->after('organization_name');
        });

        // NULL eo_id = platform-owned (Super Admin) record.
        foreach (['categories', 'products'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('eo_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_multi_day')->default(false)->after('is_featured');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('eo_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->string('source', 10)->default('online')->after('eo_id')->index(); // online | ots
            $table->index(['eo_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['eo_id', 'status']);
            $table->dropConstrainedForeignId('eo_id');
            $table->dropColumn('source');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('is_multi_day');
            $table->dropConstrainedForeignId('eo_id');
        });
        Schema::table('categories', fn (Blueprint $t) => $t->dropConstrainedForeignId('eo_id'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('eo_id');
            $table->dropColumn(['organization_name', 'commission_rate']);
        });
    }
};
