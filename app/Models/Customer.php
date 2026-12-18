<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_name',
        'phone',
        'description',
        'starting_date',
        'opening_balance',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
        ];
    }


    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * WhatsApp-ready international number (digits only, e.g.
     * 923001234567), or null when the stored phone cannot be
     * normalized to a Pakistani mobile number.
     *
     * Accepted inputs: 0300-1234567, 03001234567, +92 300 1234567,
     * 923001234567, 3001234567.
     */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);

        if ($digits === '') {
            return null;
        }

        // Pakistani mobiles are 03xx-xxxxxxx locally and
        // 923xxxxxxxxx internationally — landlines (042-…, 021-…)
        // must not become WhatsApp numbers.
        if (str_starts_with($digits, '92') && strlen($digits) === 12) {
            $normalized = $digits;
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $normalized = '92'.substr($digits, 1);
        } elseif (str_starts_with($digits, '3') && strlen($digits) === 10) {
            $normalized = '92'.$digits;
        } else {
            return null;
        }

        return preg_match('/^923\d{9}$/', $normalized) ? $normalized : null;
    }

    /**
     * wa.me reminder link for the given outstanding amount, or null
     * when there is no usable WhatsApp number or nothing is owed.
     * The link only OPENS WhatsApp with a ready message — sending
     * is always the user's own tap.
     */
    public function whatsappReminderUrl(float $outstanding): ?string
    {
        $number = $this->whatsappNumber();

        if ($number === null || $outstanding <= 0) {
            return null;
        }

        $amount = rtrim(rtrim(number_format($outstanding, 2), '0'), '.');
        $business = CompanySetting::current()->business_name;

        $message = "Assalam-o-Alaikum {$this->customer_name}, this is a friendly reminder from {$business}. "
            ."Your outstanding balance is Rs {$amount}. Please arrange payment at your convenience. Thank you.";

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }
}
