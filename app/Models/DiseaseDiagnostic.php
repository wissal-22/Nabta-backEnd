<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiseaseDiagnostic extends Model
{
    use HasFactory;

    protected $fillable = [
        'parcel_id',
        'crop_name',
        'disease_name',
        'disease_name_ar',
        'pathogen',
        'confidence',
        'severity',
        'symptoms',
        'symptoms_ar',
        'bio_treatment',
        'bio_treatment_ar',
        'conventional_treatment',
        'conventional_treatment_ar',
        'image_url',
    ];

    protected $casts = [
        'confidence' => 'float',
    ];

    public function parcel()
    {
        return $this->belongsTo(Parcel::class);
    }
}
