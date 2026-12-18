<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_id',
        'entry_date',
        'bill_month',
        'bill_year',
        'issue_date',
        'customer_id',
        'customer_name',
        'head_id',
        'product_id',
        'quantity',
        'rate',
        'vehicle_id',
        'vehicle_number',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'rate' => 'decimal:2',
        ];
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function head()
    {
        return $this->belongsTo(Head::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getTotalAmountAttribute()
    {
        return $this->quantity * $this->rate;
    }

    public function getDisplayCustomerNameAttribute(): string
    {
        return $this->customer_name ?: ($this->customer?->customer_name ?? '-');
    }

    public function getDisplayVehicleNumberAttribute(): ?string
    {
        return $this->vehicle_number ?: $this->vehicle?->vehicle_number;
    }
}
