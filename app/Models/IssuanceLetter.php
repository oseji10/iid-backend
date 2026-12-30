<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssuanceLetter extends Model
{
    protected $fillable = [
        'final_brief_id',
        'letter_reference',
        'letter_date',
        'cc_name',
        'cc_address',
    ];

    protected $casts = [
        'letter_date' => 'date',
    ];

    public function finalBrief()
    {
        return $this->belongsTo(FinalBrief::class);
    }
}