<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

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
    'demo_taken_at',
    'demo_completed_at',
])]
class Lead extends Model
{
    public const STATUSES = [
        'open' => 'Open',
        'call_later' => 'Call Later',
        'not_interested' => 'Not Interested',
        'block' => 'Block',
        'demo' => 'Demo',
        'booked' => 'Booked',
    ];

    public const LEAD_SOURCES = [
        'Whatsapp',
        'Instagram',
        'Facebook',
        'Website',
        'Linkedin',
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
}
