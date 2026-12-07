<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_id',
    'course_id',
    'course_name',
    'teacher_id',
    'teacher_name',
    'lead_id',
    'start_date',
    'end_date',
    'feedbacks',
])]
class CourseAssigned extends Model
{
    protected $table = 'course_assigned';

    protected $primaryKey = 'course_assigned_id';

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

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'teacher_id', 'admin_user_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id', 'lead_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'course_assigned_id', 'course_assigned_id');
    }
}
