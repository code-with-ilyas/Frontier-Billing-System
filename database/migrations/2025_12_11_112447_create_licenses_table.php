<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('signature', 255)->nullable();
            $table->text('meta')->nullable(); // json for extra info
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
