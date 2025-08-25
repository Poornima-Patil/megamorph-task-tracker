<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Factory;
use Illuminate\Database\Eloquent\SoftDeletes;


class KPIRating extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'kpi_ratings';

    protected $fillable = [
        'kpi_id',
        'user_id',
        'rating',
        'comments',
        'factory_id',
    ];

    public function kpi()
    {
        return $this->belongsTo(KPI::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
}
