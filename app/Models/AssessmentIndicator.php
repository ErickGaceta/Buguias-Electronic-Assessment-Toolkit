<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentIndicator extends Model
{
    protected $fillable = [
        'module', 'indicator_name', 'indicator_description',
        'sort_order', 'max_points', 'scoring_method', 'component',
    ];

    public function results(): HasMany
    {
        return $this->hasMany(
            AssessmentResult::class,
            'assessment_indicator_id'
        );
    }
}
