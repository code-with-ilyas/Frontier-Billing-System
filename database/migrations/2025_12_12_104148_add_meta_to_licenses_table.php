<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The `meta` column is already created by
     * 2025_12_11_112447_create_licenses_table, so this migration only
     * adds it when it is missing (older installs). Previously it added
     * the column unconditionally, which made every fresh install fail
     * with a "duplicate column name: meta" error.
     */
    public function up(): void
    {
        if (Schema::hasTable('licenses') && ! Schema::hasColumn('licenses', 'meta')) {
            Schema::table('licenses', function (Blueprint $table) {
                $table->json('meta')->nullable()->after('signature');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * Intentionally a no-op: the column belongs to the create-table
     * migration, which drops it together with the table.
     */
    public function down(): void
    {
        //
    }
};
