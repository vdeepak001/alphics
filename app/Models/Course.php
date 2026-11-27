<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'course_language',
    'course_name',
    'course_description',
    'time_period',
    'active_status',
])]
class Course extends Model
{
    protected $table = 'course';

    protected $primaryKey = 'course_id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active_status' => 'boolean',
        ];
    }
}
