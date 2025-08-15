<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KPIRating extends Model
{
    use HasFactory;
    protected $table = 'kpi_ratings';

    protected $fillable = [
        'kpi_id',
        'user_id',
        'rating',
        'comments',
    ];

    public function kpi()
    {
        return $this->belongsTo(KPI::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
