<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BarcoInspection extends Model
{
    protected $fillable = ['assessment_id', 'inspected_by', 'inspected_at', 'remarks'];

    protected function casts(): array
    {
        return ['inspected_at' => 'datetime'];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(BarcoInspectionFinding::class);
    }
}