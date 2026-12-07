<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'email',
    'phone_no',
    'password',
    'role',
    'type',
    'teaching_courses',
    'active_status',
])]
#[Hidden(['password'])]
class AdminUser extends Model
{
    protected $table = 'admin_users';

    protected $primaryKey = 'admin_user_id';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'teaching_courses' => 'array',
            'active_status' => 'boolean',
        ];
    }

    public function courseAssignments(): HasMany
    {
        return $this->hasMany(CourseAssigned::class, 'teacher_id', 'admin_user_id');
    }
}
