<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Factory;
use Illuminate\Database\Eloquent\SoftDeletes;


class KPI extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'kpis';

    protected $fillable = [
        'name',
        'designation_id',
        'description',
        'weightage',
        'department_id',
        'factory_id',
    ];

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }
    public function ratings()
    {
        return $this->hasMany(KPIRating::class);
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }


    public function department()
    {
        return $this->belongsTo(\App\Models\Department::class);
    }
}
