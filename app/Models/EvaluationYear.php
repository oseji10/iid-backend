<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationYear extends Model
{
    protected $table = 'evaluation_years';

    protected $fillable = [
        'evaluation_id',
        'year',
        'disallowance_amount',
        'disallowance_comment',
        'sort_order',
    ];

    protected $casts = [
        'disallowance_amount' => 'float',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function costCentres(): HasMany
    {
        return $this->hasMany(EvaluationCostCentre::class)->orderBy('sort_order');
    }

    // Accessors for computed totals
    public function getTotalLocalContentAttribute(): float
    {
        return (float) $this->costCentres->sum('local_content_value');
    }

    public function getTotalForeignContentAttribute(): float
    {
        return (float) $this->costCentres->sum('foreign_content_value');
    }

    public function getGrandTotalAttribute(): float
    {
        return $this->total_local_content + $this->total_foreign_content;
    }
}