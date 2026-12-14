<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Hospital extends Model
{
    /**
     * Allowed values for hospital_type (matches the Public/Private
     * convention used by infrastructure audits).
     */
    public const TYPES = ['Public', 'Private'];

    protected $fillable = [
        'name',
        'hospital_code',
        'hospital_type',
        'district_id',
    ];

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function treatments()
    {
        return $this->hasMany(PmjayTreatment::class);
    }

    /**
     * Search by hospital name or hospital code.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('hospital_code', 'like', "%{$term}%");
        });
    }
}
