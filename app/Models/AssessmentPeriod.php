<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentPeriod extends Model
{
    protected $fillable = [
        'period_name',
        'start_date',
        'end_date',
        'validation_date'
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'validation_date' => 'date',
        ];
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(
            Assessment::class,
            'assessment_period_id'
        );
    }

    public static function current(): self
    {
        $now = now();

        return self::firstOrCreate(
            ['period_name' => 'Q'.$now->quarter.' '.$now->year],
            [
                'start_date' => $now->startOfQuarter()->toDateString(),
                'end_date' => $now->endOfQuarter()->toDateString(),
            ],
        );
    }
}
