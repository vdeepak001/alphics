<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'lead_number',
    'lead_date',
    'student_phone_no',
    'student_name',
    'student_class',
    'student_school',
    'contact_person',
    'course_interested',
    'email_id',
    'lead_from',
    'category',
    'status',
    'call_later_comment',
    'call_later_date',
    'not_interested_reason',
    'demo_datetime',
    'class_days',
    'class_from_time',
    'class_to_time',
    'demo_teacher_name',
    'booked_by_name',
    'sales_person_name',
    'demo_taken_at',
    'demo_completed_at',
])]
class Lead extends Model
{
    public const STATUSES = [
        'open' => 'Open',
        'call_later' => 'Call Later',
        'details_shared' => 'Details Shared',
        'not_interested' => 'Not Interested',
        'no_response' => 'No Response',
        'block' => 'Block',
        'block' => 'Lock',
        'demo' => 'Demo',
        'booked' => 'Booked',
    ];

    public const LEAD_SOURCES = [
        'Whatsapp',
        'Instagram',
        'Facebook',
        'Website',
        'Linkedin',
        'Reference',
        'School',
        'Offline',
        'Vacancy',
    ];

    public const WEEKDAYS = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
        'Sunday',
    ];

    protected $table = 'leads';

    protected $primaryKey = 'lead_id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lead_date' => 'date',
            'call_later_date' => 'date',
            'demo_datetime' => 'datetime',
            'demo_taken_at' => 'datetime',
            'demo_completed_at' => 'datetime',
            'class_days' => 'array',
        ];
    }

    public function courseAssignments(): HasMany
    {
        return $this->hasMany(CourseAssigned::class, 'lead_id', 'lead_id');
    }

    public function scopeVisibleToUser(Builder $query, ?User $user): Builder
    {
        if (! $user || ! $user->isSales()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('status', 'open')
                ->orWhere(function (Builder $owned) use ($user) {
                    $owned->where('sales_person_name', $user->name)
                        ->where(function (Builder $b) use ($user) {
                            $b->whereNull('booked_by_name')
                                ->orWhere('booked_by_name', $user->name);
                        });
                })
                ->orWhere(function (Builder $legacyBooked) use ($user) {
                    $legacyBooked->whereNull('sales_person_name')
                        ->where('booked_by_name', $user->name);
                });
        });
    }

    public function isAccessibleBy(?User $user): bool
    {
        if (! $user || ! $user->isSales()) {
            return true;
        }

        if ($this->status === 'open') {
            return true;
        }

        if ($this->sales_person_name && $this->booked_by_name) {
            return $this->sales_person_name === $user->name
                && $this->booked_by_name === $user->name;
        }

        return $this->sales_person_name === $user->name
            || $this->booked_by_name === $user->name;
    }

    public function syncBookedStudentAndCourses(): void
    {
        if ($this->status !== 'booked') {
            return;
        }

        $student = CourseAssigned::query()
            ->where('lead_id', $this->lead_id)
            ->with('student')
            ->first()?->student
            ?? Student::query()->where('student_phone_no', $this->student_phone_no)->first();

        $studentPayload = [
            'student_number' => $this->lead_number,
            'student_phone_no' => $this->student_phone_no,
            'student_name' => $this->student_name ?: $this->student_phone_no,
            'student_class' => $this->student_class,
            'student_school' => $this->student_school,
            'student_type' => 'online',
            'contact_person' => $this->contact_person,
            'course_studying' => $this->course_interested ?: 'TBD',
            'teacher_assigned' => $this->demo_teacher_name,
        ];

        if ($student) {
            $student->update($studentPayload);
        } else {
            $studentPayload['start_date'] = now()->toDateString();
            $student = Student::create($studentPayload);
        }

        $courseNames = array_values(array_filter(array_map('trim', explode(',', (string) $this->course_interested))));
        $teacherId = $this->demo_teacher_name
            ? AdminUser::query()->where('role', 'teacher')->where('name', $this->demo_teacher_name)->value('admin_user_id')
            : null;

        foreach ($courseNames as $courseName) {
            $courseId = Course::query()->where('course_name', $courseName)->value('course_id');

            $assignment = CourseAssigned::firstOrNew([
                'student_id' => $student->student_id,
                'course_name' => $courseName,
            ]);

            $assignment->course_id = $courseId;
            $assignment->teacher_id = $teacherId;
            $assignment->teacher_name = $this->demo_teacher_name;
            $assignment->lead_id = $this->lead_id;
            $assignment->start_date = $assignment->start_date ?: ($student->start_date ?? now()->toDateString());
            $assignment->save();
        }
    }
}
