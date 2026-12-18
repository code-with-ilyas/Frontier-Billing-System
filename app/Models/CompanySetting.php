<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'business_name',
        'address',
        'phone',
        'email',
        'bill_footer',
    ];

    /** Per-request cache so prints don't query repeatedly. */
    protected static ?self $current = null;

    /**
     * The single company settings row, created with defaults on first
     * use so prints always have a business name.
     */
    public static function current(): self
    {
        if (static::$current === null) {
            static::$current = static::firstOrCreate([], [
                'business_name' => 'FRONTIER TRADERS',
                'bill_footer' => 'Thank you for your business',
            ]);
        }

        return static::$current;
    }

    /** Forget the cached row (after an update). */
    public static function forgetCurrent(): void
    {
        static::$current = null;
    }
}
