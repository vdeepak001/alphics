<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_number',
    'student_phone_no',
    'student_name',
    'student_class',
    'student_school',
    'student_type',
    'contact_person',
    'course_studying',
    'teacher_assigned',
    'start_date',
    'end_date',
])]
class Student extends Model
{
    public const TYPES = [
        'online' => 'Online',
        'offline' => 'Offline',
    ];

    protected $table = 'students';

    protected $primaryKey = 'student_id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function courseAssignments(): HasMany
    {
        return $this->hasMany(CourseAssigned::class, 'student_id', 'student_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'student_id', 'student_id');
    }
}
