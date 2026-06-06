<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalysisHistory extends Model
{
    protected $fillable = [
        'filename',
        'language',
        'analyzed_at'
    ];

    public $timestamps = true;

    // Default timestamp mapping for analyzed_at if needed
    protected $casts = [
        'analyzed_at' => 'datetime',
    ];

    public function metricResult()
    {
        return $this->hasOne(MetricResult::class, 'analysis_id');
    }
}
