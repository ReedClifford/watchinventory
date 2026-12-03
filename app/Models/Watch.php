<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Watch extends Model
{
    protected $fillable = ['brand', 'name', 'serial', 'rfid', 'reseller_price', 'status', 'eta', 'photo_path', 'reserved_by', 'buyer_name', 'owner_name', 'remarks', 'reference_number'];

    protected function casts(): array
    {
        return ['reseller_price' => 'decimal:2'];
    }
}
