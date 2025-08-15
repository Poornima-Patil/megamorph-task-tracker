<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KPI extends Model
{
    use HasFactory;
    protected $table = 'kpis';

    protected $fillable = [
        'name',
        'designation_id',
        'description',
        'weightage',
    ];

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }
    public function ratings()
    {
        return $this->hasMany(KPIRating::class);
    }

}
