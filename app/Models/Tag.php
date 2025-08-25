<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Factory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tag extends Model
{
    use HasFactory,SoftDeletes;

    protected $fillable = [
        'name',
        'color',
        'description',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Relationship with TaskTemplate
    public function taskTemplates()
    {
        return $this->belongsToMany(TaskTemplate::class, 'task_template_tag');
    }

    // Relationship with the user who created the tag
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scope for active tags
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
}
