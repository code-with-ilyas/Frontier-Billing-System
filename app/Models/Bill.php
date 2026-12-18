<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bill extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_no',
        'customer_id',
        'customer_name',
        'vehicle_number',
        'bill_date',
        'total_amount',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
        ];
    }

    public static function formatBillNo(int $id): string
    {
        return 'INV-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sales()
    {
        return $this->hasMany(Sale::class)->orderBy('id');
    }

    public function recalculateTotal(): void
    {
        $total = $this->sales()->get()->sum(fn (Sale $sale) => (float) $sale->quantity * (float) $sale->rate);

        $this->update(['total_amount' => round($total, 2)]);
    }
}
