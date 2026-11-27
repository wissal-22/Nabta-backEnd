<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgriculturalAdvice extends Model
{
    use HasFactory;

    protected $table = 'agricultural_advices';

    protected $fillable = [
        'season',
        'category',
        'title_fr',
        'title_ar',
        'content_fr',
        'content_ar',
        'content_darija',
        'source',
        'priority',
    ];

    protected $casts = [
        'priority' => 'integer',
    ];
}
