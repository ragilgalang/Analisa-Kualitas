<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetricResult extends Model
{
    protected $fillable = [
        'analysis_id',
        'loc',
        'kloc',
        'vocabulary',
        'length_metric',
        'volume',
        'difficulty',
        'effort',
        'complexity',
        'source_code'
    ];

    public function analysisHistory()
    {
        return $this->belongsTo(AnalysisHistory::class, 'analysis_id');
    }
}
