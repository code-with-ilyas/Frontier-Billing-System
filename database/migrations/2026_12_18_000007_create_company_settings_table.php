<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('business_name')->default('FRONTIER TRADERS');
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('bill_footer')->nullable();
            $table->timestamps();
        });

        // Single settings row with the current print defaults.
        DB::table('company_settings')->insert([
            'business_name' => 'FRONTIER TRADERS',
            'bill_footer' => 'Thank you for your business',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
