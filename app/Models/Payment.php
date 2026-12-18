<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    public const METHODS = [
        'cash' => 'Cash',
        'bank' => 'Bank Transfer',
        'cheque' => 'Cheque',
    ];

    protected $fillable = [
        'receipt_no',
        'customer_id',
        'amount',
        'payment_date',
        'method',
        'note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date:Y-m-d',
        ];
    }

    public static function formatReceiptNo(int $id): string
    {
        return 'RCV-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst((string) $this->method);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
