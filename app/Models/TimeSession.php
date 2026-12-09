<?php

namespace App\Models;

use Database\Factories\TimeSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeSession extends Model
{
    /** @use HasFactory<TimeSessionFactory> */
    use HasFactory;

    protected $fillable = ['name', 'start_time', 'end_time', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function timeRange(): string
    {
        return substr($this->start_time, 0, 5).'-'.substr($this->end_time, 0, 5);
    }
}
