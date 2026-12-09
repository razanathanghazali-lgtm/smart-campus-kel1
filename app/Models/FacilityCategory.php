<?php

namespace App\Models;

use Database\Factories\FacilityCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityCategory extends Model
{
    /** @use HasFactory<FacilityCategoryFactory> */
    use HasFactory;

    protected $fillable = ['name', 'max_sessions_per_day', 'requires_approval', 'is_active'];

    protected function casts(): array
    {
        return [
            'max_sessions_per_day' => 'integer',
            'requires_approval' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class, 'facility_category_id');
    }
}
