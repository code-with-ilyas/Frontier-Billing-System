<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase A2: real bills + customer/vehicle links.
     *
     * - Creates the `bills` table (one row per saved bill, with a stable
     *   INV-#### number that never changes on reprint).
     * - Links sales to their bill, customer and vehicle by ID (the old
     *   customer_name / vehicle_number snapshots are kept for history).
     * - Links vehicles to customers by ID.
     * - Backfills the new links from the legacy name strings
     *   (case-insensitive, trimmed match; unmatched rows keep a null
     *   link but retain their snapshot name).
     * - Groups legacy sales into bills so old sales appear in Saved
     *   Bills with real bill numbers after the upgrade.
     */
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_no')->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('vehicle_number')->nullable();
            $table->date('bill_date');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('bill_id')->nullable()->after('id')->constrained('bills')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->after('customer_name')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->after('vehicle_number')->constrained('vehicles')->nullOnDelete();
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('id')->constrained('customers')->restrictOnDelete();
        });

        $this->backfillCustomerLinks();
        $this->backfillVehicleLinks();
        $this->backfillLegacyBills();
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bill_id');
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('vehicle_id');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });

        Schema::dropIfExists('bills');
    }

    private function normalize(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    private function backfillCustomerLinks(): void
    {
        $customerIdsByName = [];

        foreach (DB::table('customers')->orderBy('id')->get(['id', 'customer_name']) as $customer) {
            $key = $this->normalize($customer->customer_name);

            if ($key !== '' && ! array_key_exists($key, $customerIdsByName)) {
                $customerIdsByName[$key] = $customer->id;
            }
        }

        if ($customerIdsByName === []) {
            return;
        }

        foreach (['sales', 'vehicles'] as $table) {
            DB::table($table)
                ->whereNull('customer_id')
                ->whereNotNull('customer_name')
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($table, $customerIdsByName) {
                    foreach ($rows as $row) {
                        $customerId = $customerIdsByName[$this->normalize($row->customer_name)] ?? null;

                        if ($customerId) {
                            DB::table($table)->where('id', $row->id)->update(['customer_id' => $customerId]);
                        }
                    }
                });
        }
    }

    private function backfillVehicleLinks(): void
    {
        $vehicleIdsByNumber = [];

        foreach (DB::table('vehicles')->orderBy('id')->get(['id', 'vehicle_number']) as $vehicle) {
            $key = $this->normalize($vehicle->vehicle_number);

            if ($key !== '' && ! array_key_exists($key, $vehicleIdsByNumber)) {
                $vehicleIdsByNumber[$key] = $vehicle->id;
            }
        }

        if ($vehicleIdsByNumber === []) {
            return;
        }

        DB::table('sales')
            ->whereNull('vehicle_id')
            ->whereNotNull('vehicle_number')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($vehicleIdsByNumber) {
                foreach ($rows as $row) {
                    $vehicleId = $vehicleIdsByNumber[$this->normalize($row->vehicle_number)] ?? null;

                    if ($vehicleId) {
                        DB::table('sales')->where('id', $row->id)->update(['vehicle_id' => $vehicleId]);
                    }
                }
            });
    }

    private function backfillLegacyBills(): void
    {
        $legacySales = DB::table('sales')
            ->whereNull('bill_id')
            ->orderBy('id')
            ->get();

        if ($legacySales->isEmpty()) {
            return;
        }

        $groups = $legacySales->groupBy(function ($sale) {
            $billDate = $sale->issue_date ?: ($sale->entry_date ?: substr((string) $sale->created_at, 0, 10));

            return implode('|', [
                $sale->customer_id ?? '',
                $this->normalize($sale->customer_name),
                $this->normalize($sale->vehicle_number),
                $billDate,
                $sale->bill_month ?? '',
                $sale->bill_year ?? '',
            ]);
        });

        foreach ($groups as $group) {
            $first = $group->first();
            $billDate = $first->issue_date ?: ($first->entry_date ?: substr((string) $first->created_at, 0, 10));
            $total = $group->sum(fn ($sale) => (float) $sale->quantity * (float) $sale->rate);

            $billId = DB::table('bills')->insertGetId([
                'bill_no' => 'TMP-'.uniqid('', true),
                'customer_id' => $first->customer_id,
                'customer_name' => $first->customer_name,
                'vehicle_number' => $first->vehicle_number,
                'bill_date' => $billDate ?: now()->toDateString(),
                'total_amount' => round($total, 2),
                'created_by' => null,
                'created_at' => $first->created_at ?? now(),
                'updated_at' => now(),
            ]);

            DB::table('bills')->where('id', $billId)->update([
                'bill_no' => 'INV-'.str_pad((string) $billId, 4, '0', STR_PAD_LEFT),
            ]);

            DB::table('sales')
                ->whereIn('id', $group->pluck('id')->all())
                ->update(['bill_id' => $billId]);
        }
    }
};
