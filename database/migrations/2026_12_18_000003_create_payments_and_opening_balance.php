<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase B1: Payments + customer khata (baqaya ledger).
     *
     * - Creates the `payments` table (one row per payment received from
     *   a customer, with a stable RCV-#### receipt number).
     * - Adds `customers.opening_balance`: the baqaya a customer already
     *   owed before this system started tracking payments. It is the
     *   oldest debit in the customer's khata.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->enum('method', ['cash', 'bank', 'cheque'])->default('cash');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('opening_balance', 12, 2)->default(0)->after('starting_date');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('opening_balance');
        });

        Schema::dropIfExists('payments');
    }
};
