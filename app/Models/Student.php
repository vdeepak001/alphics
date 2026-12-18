<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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

    public function scopeVisibleToUser(Builder $query, ?User $user): Builder
    {
        if (! $user || ! $user->isSales()) {
            return $query;
        }

        $visibleOwnedLeads = Lead::query()
            ->visibleToUser($user)
            ->where('status', '!=', 'open');

        $visibleLeadIds = (clone $visibleOwnedLeads)->select('lead_id');
        $visibleLeadNumbers = (clone $visibleOwnedLeads)->whereNotNull('lead_number')->select('lead_number');
        $visibleLeadPhones = (clone $visibleOwnedLeads)->whereNotNull('student_phone_no')->select('student_phone_no');

        return $query->where(function (Builder $q) use ($visibleLeadIds, $visibleLeadNumbers, $visibleLeadPhones) {
            $q->whereHas('courseAssignments', fn (Builder $cq) => $cq->whereIn('lead_id', $visibleLeadIds))
                ->orWhereIn('student_number', $visibleLeadNumbers)
                ->orWhereIn('student_phone_no', $visibleLeadPhones);
        });
    }
}
