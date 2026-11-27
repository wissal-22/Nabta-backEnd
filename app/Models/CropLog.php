<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CropLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'parcel_id',
        'date',
        'operation_type',
        'title',
        'product_used',
        'dosage',
        'observations',
        'technician_verified',
    ];

    protected $casts = [
        'technician_verified' => 'boolean',
    ];

    public function parcel()
    {
        return $this->belongsTo(Parcel::class);
    }
}
