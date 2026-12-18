<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The license system has been removed from the application, so its
     * tables are dropped. Guarded so fresh installs and installs where
     * the tables were already removed both succeed.
     */
    public function up(): void
    {
        Schema::dropIfExists('licenses');
        Schema::dropIfExists('license');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('license')) {
            Schema::create('license', function (Blueprint $table) {
                $table->id();
                $table->date('expiry_date');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('licenses')) {
            Schema::create('licenses', function (Blueprint $table) {
                $table->id();
                $table->timestamp('installed_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->string('signature', 255)->nullable();
                $table->text('meta')->nullable();
                $table->timestamps();
            });
        }
    }
};
