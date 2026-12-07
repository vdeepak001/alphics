<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'course_assigned_id',
    'teacher_id',
    'activity_date',
    'activity_details',
    'status',
])]
class Activity extends Model
{
    public const STATUSES = [
        'booked' => 'Booked',
        'course_completed' => 'Course Completed',
    ];

    protected $table = 'activities';

    protected $primaryKey = 'activity_id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function courseAssigned(): BelongsTo
    {
        return $this->belongsTo(CourseAssigned::class, 'course_assigned_id', 'course_assigned_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'teacher_id', 'admin_user_id');
    }
}
