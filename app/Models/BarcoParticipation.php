<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarcoParticipation extends Model
{
    protected $fillable = [
        'assessment_id', 'report_year', 'report_month',
        'total_officials', 'participants',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}