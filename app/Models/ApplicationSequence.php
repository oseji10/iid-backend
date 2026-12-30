<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ApplicationSequence extends Model
{
    protected $fillable = ['name', 'current_value'];

    /**
     * Atomically increments and returns the next value for a named
     * sequence (row-locked so concurrent requests can't hand out the
     * same number twice).
     */
    public static function next(string $name): int
    {
        return DB::transaction(function () use ($name) {
            $sequence = static::where('name', $name)->lockForUpdate()->first();

            if (! $sequence) {
                $sequence = static::create(['name' => $name, 'current_value' => 0]);
            }

            $sequence->increment('current_value');

            return (int) $sequence->fresh()->current_value;
        });
    }
}