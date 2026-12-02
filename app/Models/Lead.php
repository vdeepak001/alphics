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

    protected $table = 'leads';

    protected $primaryKey = 'lead_id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lead_date' => 'date',
        ];
    }
}
