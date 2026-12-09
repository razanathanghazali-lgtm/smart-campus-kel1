<?php

namespace App\Models;

use Database\Factories\LetterTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LetterType extends Model
{
    /** @use HasFactory<LetterTypeFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'requires_active_status', 'is_active'];

    protected function casts(): array
    {
        return [
            'requires_active_status' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
