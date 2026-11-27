<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'student_number',
    'student_phone_no',
    'student_name',
    'student_class',
    'student_school',
    'contact_person',
    'course_studying',
    'teacher_assigned',
    'start_date',
    'end_date',
])]
class Student extends Model
{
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
}
