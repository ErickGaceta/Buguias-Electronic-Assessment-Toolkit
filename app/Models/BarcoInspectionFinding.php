<?php

namespace App\Models;

use App\Enums\ObstructionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarcoInspectionFinding extends Model
{
    protected $fillable = [
        'barco_inspection_id',
        'obstruction_type',
        'location',
        'google_drive_file_id',
    ];

    protected function casts(): array
    {
        return ['obstruction_type' => ObstructionType::class];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(BarcoInspection::class, 'barco_inspection_id');
    }
}