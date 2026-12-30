<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $fillable = [
        'company_id',
        'reference_note',
        'evaluation_date',
        'prepared_by',
    ];

    protected $casts = [
        'evaluation_date' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id', 'companyId');
    }

    public function years()
    {
        return $this->hasMany(EvaluationYear::class)->orderBy('sort_order');
    }
}