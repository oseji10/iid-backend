<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvaluationCostCentre extends Model
{
    protected $fillable = [
        'evaluation_year_id',
        'cost_centre_name',
        'local_content_value',
        'foreign_content_value',
        'sort_order',
    ];

    protected $casts = [
        'local_content_value' => 'decimal:2',
        'foreign_content_value' => 'decimal:2',
    ];

    public function evaluationYear()
    {
        return $this->belongsTo(EvaluationYear::class);
    }

    public function getTotalAttribute()
    {
        return $this->local_content_value + $this->foreign_content_value;
    }
}