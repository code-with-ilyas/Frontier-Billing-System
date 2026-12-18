<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_name',
        'description',
        'starting_date',
    ];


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
}
