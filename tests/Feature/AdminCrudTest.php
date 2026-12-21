<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\AdminUser;
use App\Models\Course;
use App\Models\CourseAssigned;
use App\Models\Lead;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_creates_super_admin_in_users_and_admin_users(): void
    {
        $this->seed(AdminSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@alphics.test',
            'role' => 'super_admin',
        ]);

        $this->assertDatabaseHas('admin_users', [
            'email' => 'admin@alphics.test',
            'role' => 'super_admin',
            'active_status' => true,
        ]);
    }

    public function test_authenticated_admin_can_access_all_crud_pages(): void
    {
        $this->seed(AdminSeeder::class);
        $admin = User::where('email', 'admin@alphics.test')->firstOrFail();

        $this->actingAs($admin);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('admin-users.index'))->assertOk();
        $this->get(route('courses.index'))->assertOk();
        $this->get(route('leads.index'))->assertOk();
        $this->get(route('students.index'))->assertOk();
    }

    public function test_admin_can_create_and_delete_course_lead_student_and_admin_user(): void
    {
        $this->seed(AdminSeeder::class);
        $admin = User::where('email', 'admin@alphics.test')->firstOrFail();
        $this->actingAs($admin);

        // Course CRUD
        Livewire::test('pages::admin.courses')
            ->call('openCreate')
            ->set('category', 'Adults')
            ->set('course_language', 'English')
            ->set('course_name', 'IELTS Intensive')
            ->set('course_description', '8-week preparation course')
            ->set('time_period', '8 Weeks')
            ->set('active_status', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('course', [
            'category' => 'Adults',
            'course_name' => 'IELTS Intensive',
        ]);

        // AdminUser CRUD
        Livewire::test('pages::admin.admin-users')
            ->call('openCreate')
            ->set('name', 'Sarah Teacher')
            ->set('email', 'sarah@alphics.test')
            ->set('phone_no', '+15551234567')
            ->set('password', 'password123')
            ->set('role', 'teacher')
            ->set('type', 'full_time')
            ->set('teaching_courses', ['IELTS Intensive'])
            ->set('active_status', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('admin_users', [
            'email' => 'sarah@alphics.test',
            'role' => 'teacher',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'sarah@alphics.test',
            'role' => 'teacher',
        ]);

        // Lead CRUD
        Livewire::test('pages::admin.leads')
            ->call('openCreate')
            ->set('lead_number', 'LD-0001')
            ->set('lead_date', '2026-11-26')
            ->set('student_phone_no', '+15559990000')
            ->set('student_name', 'Maya Patel')
            ->set('student_class', 'Grade 10')
            ->set('student_school', 'Oakridge High')
            ->set('contact_person', 'Raj Patel')
            ->set('category', 'Adults')
            ->set('course_interested', 'IELTS Intensive')
            ->set('email_id', 'maya@example.com')
            ->set('lead_from', 'Whatsapp')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leads', [
            'lead_number' => 'LD-0001',
            'student_class' => 'Grade 10',
            'student_school' => 'Oakridge High',
            'category' => 'Adults',
            'course_interested' => 'IELTS Intensive',
            'lead_from' => 'Whatsapp',
            'status' => 'open',
        ]);

        $lead = Lead::where('lead_number', 'LD-0001')->firstOrFail();

        Livewire::test('pages::admin.leads')
            ->call('openEdit', $lead->lead_id)
            ->assertSeeHtml('<option value="booked">Booked</option>')
            ->set('status', 'call_later')
            ->set('call_later_comment', 'Parent requested callback')
            ->set('call_later_date', '2026-12-10')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leads', [
            'lead_id' => $lead->lead_id,
            'status' => 'call_later',
            'call_later_comment' => 'Parent requested callback',
        ]);

        Livewire::test('pages::admin.leads')
            ->call('openEdit', $lead->lead_id)
            ->set('status', 'not_interested')
            ->set('not_interested_reason', 'Schedule mismatch')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leads', [
            'lead_id' => $lead->lead_id,
            'status' => 'not_interested',
            'not_interested_reason' => 'Schedule mismatch',
        ]);

        Livewire::test('pages::admin.leads')
            ->call('openEdit', $lead->lead_id)
            ->set('status', 'block')
            ->set('demo_datetime', '2026-12-12T15:30')
            ->set('class_days', ['Monday', 'Wednesday'])
            ->set('class_from_time', '16:00')
            ->set('class_to_time', '17:00')
            ->call('save')
            ->assertHasNoErrors();

        $lead->refresh();
        $this->assertSame('block', $lead->status);
        $this->assertSame(['Monday', 'Wednesday'], $lead->class_days);
        $this->assertTrue(str_starts_with((string) $lead->class_from_time, '16:00'));
        $this->assertTrue(str_starts_with((string) $lead->class_to_time, '17:00'));

        // Student CRUD
        Livewire::test('pages::admin.students')
            ->call('openCreate')
            ->set('student_number', 'ST-0001')
            ->set('student_name', 'Maya Patel')
            ->set('student_phone_no', '+15559990000')
            ->set('student_class', 'Grade 10')
            ->set('student_school', 'Oakridge High')
            ->set('contact_person', 'Raj Patel')
            ->set('course_studying', 'IELTS Intensive')
            ->set('teacher_assigned', 'Sarah Teacher')
            ->set('start_date', '2026-12-01')
            ->set('end_date', '2027-02-01')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'student_number' => 'ST-0001',
            'student_name' => 'Maya Patel',
            'student_class' => 'Grade 10',
            'student_school' => 'Oakridge High',
            'course_studying' => 'IELTS Intensive',
            'teacher_assigned' => 'Sarah Teacher',
        ]);
    }

    public function test_teacher_and_sales_cannot_access_admin_users_management(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $sales = User::factory()->create(['role' => 'sales']);

        $this->actingAs($teacher)
            ->get(route('admin-users.index'))
            ->assertForbidden();

        $this->actingAs($sales)
            ->get(route('admin-users.index'))
            ->assertForbidden();
    }

    public function test_leads_course_interested_filters_by_selected_category(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        Course::create([
            'category' => 'Kids',
            'course_language' => 'English',
            'course_name' => 'Php',
            'time_period' => '4 Weeks',
            'active_status' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test('pages::admin.leads')
            ->call('openCreate')
            ->set('category', 'Adults')
            ->assertDontSeeHtml('<option value="Php">Php</option>')
            ->set('category', 'Kids')
            ->assertSeeHtml('<option value="Php">Php</option>');
    }

    public function test_admin_users_supports_admin_role_and_shows_courses_only_for_teacher(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        Course::create([
            'category' => 'Kids',
            'course_language' => 'English',
            'course_name' => 'Kids Phonics',
            'time_period' => '4 Weeks',
            'active_status' => true,
        ]);

        $this->actingAs($superAdmin);

        Livewire::test('pages::admin.admin-users')
            ->call('openCreate')
            ->set('role', 'admin')
            ->assertDontSee('Teaching Courses (by Category)')
            ->set('role', 'teacher')
            ->assertSee('Teaching Courses (by Category)')
            ->assertSee('Kids Phonics')
            ->set('role', 'admin')
            ->set('name', 'Operations Admin')
            ->set('email', 'opsadmin@alphics.test')
            ->set('password', 'password123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('admin_users', [
            'email' => 'opsadmin@alphics.test',
            'role' => 'admin',
        ]);
    }

    public function test_teacher_cannot_access_leads_while_sales_can(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $sales = User::factory()->create(['role' => 'sales']);

        $this->actingAs($teacher)
            ->get(route('leads.index'))
            ->assertForbidden();

        $this->actingAs($sales)
            ->get(route('leads.index'))
            ->assertOk();
    }

    public function test_sales_can_view_lead_details_page_and_assign_teacher_when_booking(): void
    {
        $sales = User::factory()->create(['role' => 'sales']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        AdminUser::create([
            'name' => 'Demo Teacher',
            'email' => 'demoteacher@alphics.test',
            'password' => 'password123',
            'role' => 'teacher',
            'active_status' => true,
        ]);
        $lead = Lead::create([
            'lead_number' => 'LD-0099',
            'lead_date' => '2026-12-04',
            'student_phone_no' => '9876543210',
            'student_name' => 'Aarav',
            'status' => 'demo',
            'sales_person_name' => $sales->name,
        ]);

        $this->actingAs($teacher)
            ->get(route('leads.show', $lead->lead_id))
            ->assertForbidden();

        $this->actingAs($sales)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertDontSee(route('leads.show', $lead->lead_id));

        $lead->update(['demo_completed_at' => now()]);

        $this->actingAs($sales)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee(route('leads.show', $lead->lead_id))
            ->assertSee('Booked');

        $this->actingAs($sales)
            ->get(route('leads.show', $lead->lead_id))
            ->assertOk()
            ->assertSee('LD-0099');

        Livewire::actingAs($sales)
            ->test('pages::admin.lead-details', ['lead' => $lead->lead_id])
            ->set('status', 'booked')
            ->set('selected_courses', ['Kids Alphics', 'Spoken English'])
            ->set('class_days', ['Tuesday', 'Thursday'])
            ->set('class_from_time', '17:00')
            ->set('class_to_time', '18:00')
            ->call('save')
            ->assertHasNoErrors();

        $lead->refresh();
        $this->assertSame('booked', $lead->status);
        $this->assertSame('Kids Alphics, Spoken English', $lead->course_interested);
        $this->assertSame(['Tuesday', 'Thursday'], $lead->class_days);
    }

    public function test_booking_creates_online_student_and_course_assigned_and_teacher_panel_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $sales = User::factory()->create(['role' => 'sales']);
        $teacher = User::factory()->create(['name' => 'Panel Teacher', 'email' => 'panelteacher@alphics.test', 'role' => 'teacher']);
        $teacherAdmin = AdminUser::create([
            'name' => 'Panel Teacher',
            'email' => 'panelteacher@alphics.test',
            'password' => 'password123',
            'role' => 'teacher',
            'active_status' => true,
        ]);

        $course = Course::create([
            'category' => 'Kids',
            'course_language' => 'English',
            'course_name' => 'Phonics Pro',
            'time_period' => '4 Weeks',
            'active_status' => true,
        ]);

        $lead = Lead::create([
            'lead_number' => 'AP10050',
            'lead_date' => '2026-12-04',
            'student_phone_no' => '9876500001',
            'student_name' => 'Ananya',
            'status' => 'demo',
            'demo_teacher_name' => 'Panel Teacher',
            'sales_person_name' => $sales->name,
        ]);

        // Booking from lead details creates an online student and course_assigned row
        Livewire::actingAs($sales)
            ->test('pages::admin.lead-details', ['lead' => $lead->lead_id])
            ->set('status', 'booked')
            ->set('selected_courses', ['Phonics Pro'])
            ->set('demo_teacher_name', 'Panel Teacher')
            ->call('save')
            ->assertHasNoErrors();

        $student = Student::where('student_phone_no', '9876500001')->firstOrFail();
        $this->assertSame('online', $student->student_type);

        $assignment = CourseAssigned::where('student_id', $student->student_id)
            ->where('course_name', 'Phonics Pro')
            ->firstOrFail();
        $this->assertSame($teacherAdmin->admin_user_id, $assignment->teacher_id);
        $this->assertSame($course->course_id, $assignment->course_id);
        $this->assertNotNull($assignment->start_date);
        $this->assertNull($assignment->end_date);

        // Offline student created by Super Admin from Students page; Sales is view-only on Students & Courses
        Livewire::actingAs($admin)
            ->test('pages::admin.students')
            ->call('openCreate')
            ->set('student_number', 'ST-9001')
            ->set('student_name', 'Offline Learner')
            ->set('student_phone_no', '9876500002')
            ->set('student_type', 'offline')
            ->set('course_studying', 'Phonics Pro')
            ->set('teacher_assigned', 'Panel Teacher')
            ->set('start_date', '2026-12-04')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'student_number' => 'ST-9001',
            'student_type' => 'offline',
        ]);

        Livewire::actingAs($sales)
            ->test('pages::admin.students')
            ->call('openCreate')
            ->assertForbidden();

        Livewire::actingAs($sales)
            ->test('pages::admin.courses')
            ->call('openCreate')
            ->assertForbidden();

        $this->actingAs($sales)
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('Teacher Teaching')
            ->assertDontSee('Add Student');

        $this->actingAs($sales)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertDontSee('Add Course');

        // Sales can view Teacher Panel (read-only), cannot complete courses
        $this->actingAs($sales)
            ->get(route('teacher-panel.index'))
            ->assertOk()
            ->assertSee('View Only')
            ->assertSee('Ananya');

        Livewire::actingAs($sales)
            ->test('pages::admin.teacher-panel')
            ->call('openCompleteModal', $assignment->course_assigned_id)
            ->assertForbidden();

        $today = now()->toDateString();

        // Teacher can complete the course with end_date and feedbacks
        Livewire::actingAs($teacher)
            ->test('pages::admin.teacher-panel')
            ->call('openCompleteModal', $assignment->course_assigned_id)
            ->set('end_date', $today)
            ->set('feedbacks', 'Great progress in blending and reading.')
            ->call('saveCompletion')
            ->assertHasNoErrors();

        $assignment->refresh();
        $this->assertSame($today, $assignment->end_date?->toDateString());
        $this->assertSame('Great progress in blending and reading.', $assignment->feedbacks);

        // Teacher Activity Updater: record daily activity (booked) then complete course (course_completed)
        Livewire::actingAs($teacher)
            ->test('teacher-activity-updater')
            ->call('open', $lead->lead_id)
            ->assertSet('status', 'course_completed')
            ->set('status', 'booked')
            ->set('activity_date', $today)
            ->set('activity_details', 'Covered vowel blends and sight words.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('activities', [
            'student_id' => $student->student_id,
            'course_assigned_id' => $assignment->course_assigned_id,
            'activity_details' => 'Covered vowel blends and sight words.',
            'status' => 'booked',
        ]);

        Livewire::actingAs($teacher)
            ->test('teacher-activity-updater')
            ->call('open', $lead->lead_id)
            ->set('status', 'course_completed')
            ->set('activity_date', $today)
            ->set('feedbacks', 'Completed all modules with distinction.')
            ->call('save')
            ->assertHasNoErrors();

        $assignment->refresh();
        $this->assertSame($today, $assignment->end_date?->toDateString());
        $this->assertSame('Completed all modules with distinction.', $assignment->feedbacks);
        $this->assertDatabaseHas('activities', [
            'student_id' => $student->student_id,
            'status' => 'course_completed',
            'activity_details' => 'Completed all modules with distinction.',
        ]);
    }

    public function test_teacher_has_view_only_access_to_active_courses(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        Course::create([
            'category' => 'Kids',
            'course_language' => 'English',
            'course_name' => 'Active Course',
            'time_period' => '4 Weeks',
            'active_status' => true,
        ]);

        Course::create([
            'category' => 'Kids',
            'course_language' => 'English',
            'course_name' => 'Inactive Course',
            'time_period' => '4 Weeks',
            'active_status' => false,
        ]);

        $this->actingAs($teacher)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Active Course')
            ->assertDontSee('Inactive Course')
            ->assertDontSee('Add Course')
            ->assertDontSee('Operations • Curriculum');

        Livewire::actingAs($teacher)
            ->test('pages::admin.courses')
            ->call('openCreate')
            ->assertForbidden();
    }

    public function test_teacher_has_view_only_access_to_students_and_status_filter_works(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        Student::create([
            'student_number' => 'ST-101',
            'student_name' => 'Booked Student',
            'student_phone_no' => '9000000001',
            'student_type' => 'online',
            'course_studying' => 'Phonics',
            'start_date' => '2026-12-01',
            'end_date' => null,
        ]);

        Student::create([
            'student_number' => 'ST-102',
            'student_name' => 'Completed Student',
            'student_phone_no' => '9000000002',
            'student_type' => 'online',
            'course_studying' => 'Phonics',
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-01',
        ]);

        $this->actingAs($teacher)
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('Booked Student')
            ->assertSee('Completed Student')
            ->assertDontSee('Add Student')
            ->assertDontSee('Operations • Enrollments');

        Livewire::actingAs($teacher)
            ->test('pages::admin.students')
            ->call('openCreate')
            ->assertForbidden();

        Livewire::actingAs($teacher)
            ->test('pages::admin.students')
            ->set('statusFilter', 'booked')
            ->assertSee('Booked Student')
            ->assertDontSee('Completed Student')
            ->set('statusFilter', 'completed')
            ->assertSee('Completed Student')
            ->assertDontSee('Booked Student');

        $admin = User::factory()->create(['role' => 'super_admin']);
        $bookedStudent = Student::where('student_number', 'ST-101')->firstOrFail();

        Livewire::actingAs($admin)
            ->test('pages::admin.students')
            ->call('confirmDelete', $bookedStudent->student_id)
            ->assertForbidden();
    }

    public function test_super_admin_can_view_weekly_and_monthly_reports_and_others_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $sales = User::factory()->create(['role' => 'sales']);
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($sales)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('reports.index'))->assertForbidden();

        $oldStudent = Student::create([
            'student_number' => 'AP10001',
            'student_name' => 'Old Student',
            'student_phone_no' => '9000000010',
            'student_type' => 'online',
            'course_studying' => 'Phonics',
            'teacher_assigned' => 'Trainer One',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => null,
        ]);

        $newStudent = Student::create([
            'student_number' => 'AP10002',
            'student_name' => 'New Student',
            'student_phone_no' => '9000000011',
            'student_type' => 'online',
            'course_studying' => 'Spoken English',
            'teacher_assigned' => 'Trainer One',
            'start_date' => now()->toDateString(),
            'end_date' => null,
        ]);

        $lead = Lead::create([
            'lead_number' => 'AP10002',
            'lead_date' => now()->toDateString(),
            'student_phone_no' => '9000000011',
            'student_name' => 'New Student',
            'status' => 'booked',
            'course_interested' => 'Spoken English',
            'demo_teacher_name' => 'Trainer One',
            'booked_by_name' => 'Sales Rep One',
        ]);

        CourseAssigned::create([
            'student_id' => $newStudent->student_id,
            'course_name' => 'Spoken English',
            'teacher_name' => 'Trainer One',
            'lead_id' => $lead->lead_id,
            'start_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Weekly & Monthly Reports')
            ->assertSee('New Student')
            ->assertSee('Old Student')
            ->assertSee('Spoken English')
            ->assertSee('Trainer One')
            ->assertSee('Sales Rep One');

        Livewire::actingAs($admin)
            ->test('pages::admin.reports')
            ->set('period', 'monthly')
            ->assertSee('Spoken English')
            ->assertSee('Trainer One');

        $accounts = User::factory()->create(['role' => 'accounts']);

        $this->actingAs($accounts)
            ->get(route('home'))
            ->assertRedirect(route('reports.index'));

        $this->actingAs($accounts)
            ->get(route('dashboard'))
            ->assertRedirect(route('reports.index'));

        $this->actingAs($accounts)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Weekly & Monthly Reports')
            ->assertDontSee(route('dashboard'))
            ->assertDontSee(route('leads.index'))
            ->assertDontSee(route('students.index'))
            ->assertDontSee(route('courses.index'));

        $this->actingAs($accounts)->get(route('admin-users.index'))->assertForbidden();
        $this->actingAs($accounts)->get(route('leads.index'))->assertForbidden();
        $this->actingAs($accounts)->get(route('students.index'))->assertForbidden();
        $this->actingAs($accounts)->get(route('courses.index'))->assertForbidden();
    }

    public function test_admin_user_ids_start_at_one_without_a_hash_and_tables_page_twenty(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $first = AdminUser::create([
            'name' => 'First Admin',
            'email' => 'first-admin@alphics.test',
            'password' => 'password123',
            'role' => 'sales',
            'active_status' => true,
        ]);
        $latest = AdminUser::create([
            'name' => 'Latest Admin',
            'email' => 'latest-admin@alphics.test',
            'password' => 'password123',
            'role' => 'teacher',
            'active_status' => true,
        ]);

        $this->actingAs($superAdmin);

        $component = Livewire::test('pages::admin.admin-users')
            ->assertSee($first->admin_user_id)
            ->assertDontSee('#'.$first->admin_user_id)
            ->assertDontSee('#'.$latest->admin_user_id);

        $adminUsers = $component->instance()->adminUsers;
        $this->assertSame(20, $adminUsers->perPage());
        $this->assertSame($first->admin_user_id, $adminUsers->first()->admin_user_id);

        $this->assertSame(20, Livewire::test('pages::admin.leads')->instance()->leads->perPage());
        $this->assertSame(20, Livewire::test('pages::admin.students')->instance()->students->perPage());
        $this->assertSame(20, Livewire::test('pages::admin.courses')->instance()->courses->perPage());
    }

    public function test_called_lead_is_locked_to_the_sales_person_who_updated_it(): void
    {
        $salesA = User::factory()->create(['name' => 'Sales Alpha', 'role' => 'sales']);
        $salesB = User::factory()->create(['name' => 'Sales Beta', 'role' => 'sales']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $lead = Lead::create([
            'lead_number' => 'AP10900',
            'lead_date' => now()->toDateString(),
            'student_phone_no' => '9876540001',
            'student_name' => 'Shared Open Student',
            'status' => 'open',
        ]);

        // Both Sales A and Sales B can see an open lead
        $this->actingAs($salesA)->get(route('leads.index'))->assertOk()->assertSee('Shared Open Student');
        $this->actingAs($salesB)->get(route('leads.index'))->assertOk()->assertSee('Shared Open Student');

        // Sales A calls and updates the lead to call_later
        Livewire::actingAs($salesA)
            ->test('pages::admin.leads')
            ->call('openEdit', $lead->lead_id)
            ->set('status', 'call_later')
            ->set('call_later_date', now()->toDateString())
            ->set('call_later_comment', 'Called once')
            ->call('save')
            ->assertHasNoErrors();

        $lead->refresh();
        $this->assertSame('Sales Alpha', $lead->sales_person_name);

        // Sales A can still view and update it; Sales B cannot see or edit it
        $this->actingAs($salesA)->get(route('leads.index'))->assertOk()->assertSee('Shared Open Student');
        $this->actingAs($salesA)->get(route('leads.show', $lead->lead_id))->assertOk();

        $this->actingAs($salesB)->get(route('leads.index'))->assertOk()->assertDontSee('Shared Open Student');
        $this->actingAs($salesB)->get(route('dashboard'))->assertOk()->assertDontSee('Shared Open Student');
        $this->actingAs($salesB)->get(route('leads.show', $lead->lead_id))->assertForbidden();

        Livewire::actingAs($salesB)
            ->test('pages::admin.leads')
            ->call('openEdit', $lead->lead_id)
            ->assertForbidden();

        // Super Admin still sees all leads
        $this->actingAs($superAdmin)->get(route('leads.index'))->assertOk()->assertSee('Shared Open Student');
    }

    public function test_sales_dashboard_shows_open_and_own_blocked_leads_but_hides_others_blocks(): void
    {
        $salesA = User::factory()->create(['name' => 'Sales Block A', 'role' => 'sales']);
        $salesB = User::factory()->create(['name' => 'Sales Block B', 'role' => 'sales']);

        Lead::create([
            'lead_number' => 'AP10910',
            'lead_date' => now()->toDateString(),
            'student_phone_no' => '9876540010',
            'student_name' => 'Open Lead Visible',
            'status' => 'open',
        ]);

        $blockedLead = Lead::create([
            'lead_number' => 'AP10911',
            'lead_date' => now()->toDateString(),
            'student_phone_no' => '9876540011',
            'student_name' => 'Blocked By Sales A',
            'status' => 'open',
        ]);

        Livewire::actingAs($salesA)
            ->test('pages::admin.leads')
            ->call('openEdit', $blockedLead->lead_id)
            ->set('status', 'block')
            ->set('demo_datetime', now()->addDay()->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertHasNoErrors();

        $this->actingAs($salesA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Open Lead Visible')
            ->assertSee('Blocked By Sales A');

        $this->actingAs($salesB)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Open Lead Visible')
            ->assertDontSee('Blocked By Sales A');

        $this->actingAs($salesB)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee('Open Lead Visible')
            ->assertDontSee('Blocked By Sales A');
    }

    public function test_sales_can_view_active_teachers_menu_and_page(): void
    {
        $sales = User::factory()->create(['role' => 'sales']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $accounts = User::factory()->create(['role' => 'accounts']);

        AdminUser::create([
            'name' => 'Active Teacher One',
            'email' => 'activeteacher@alphics.test',
            'password' => 'password123',
            'role' => 'teacher',
            'type' => 'full_time',
            'teaching_courses' => ['Kids Alphics'],
            'active_status' => true,
        ]);

        AdminUser::create([
            'name' => 'Inactive Teacher Two',
            'email' => 'inactiveteacher@alphics.test',
            'password' => 'password123',
            'role' => 'teacher',
            'type' => 'part_time',
            'active_status' => false,
        ]);

        AdminUser::create([
            'name' => 'Sales Colleague',
            'email' => 'salescolleague@alphics.test',
            'password' => 'password123',
            'role' => 'sales',
            'type' => 'full_time',
            'active_status' => true,
        ]);

        Student::create([
            'student_number' => 'AP90001',
            'student_phone_no' => '9999900001',
            'student_name' => 'Student One',
            'student_type' => 'online',
            'course_studying' => 'Kids Alphics',
            'teacher_assigned' => 'Active Teacher One',
            'start_date' => now()->toDateString(),
            'end_date' => null,
        ]);

        Student::create([
            'student_number' => 'AP90002',
            'student_phone_no' => '9999900002',
            'student_name' => 'Completed Student',
            'student_type' => 'online',
            'course_studying' => 'Kids Alphics',
            'teacher_assigned' => 'Active Teacher One',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->toDateString(),
        ]);

        $this->actingAs($sales)
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee('Active Students')
            ->assertSee('Active Teacher One')
            ->assertSee('Kids Alphics')
            ->assertSee('>1<', false)
            ->assertDontSee('Inactive Teacher Two')
            ->assertDontSee('Sales Colleague');

        $this->actingAs($sales)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('teachers.index'));

        $this->actingAs($teacher)
            ->get(route('teachers.index'))
            ->assertForbidden();

        $this->actingAs($accounts)
            ->get(route('teachers.index'))
            ->assertForbidden();
    }

    public function test_teacher_can_manage_teaching_courses_in_settings(): void
    {
        $teacherUser = User::factory()->create([
            'name' => 'Settings Teacher',
            'email' => 'settingsteacher@alphics.test',
            'role' => 'teacher',
        ]);

        $adminTeacher = AdminUser::create([
            'name' => 'Settings Teacher',
            'email' => 'settingsteacher@alphics.test',
            'password' => 'password123',
            'role' => 'teacher',
            'active_status' => true,
            'teaching_courses' => ['Kids Alphics'],
        ]);

        Course::create([
            'category' => 'Kids',
            'course_language' => 'English',
            'course_name' => 'Kids Alphics',
            'time_period' => '4 Weeks',
            'active_status' => true,
        ]);

        Course::create([
            'category' => 'Adults',
            'course_language' => 'English',
            'course_name' => 'Spoken English',
            'time_period' => '8 Weeks',
            'active_status' => true,
        ]);

        Course::create([
            'category' => 'Kids',
            'course_language' => 'English',
            'course_name' => 'Spoken English',
            'time_period' => '8 Weeks',
            'active_status' => true,
        ]);

        Course::create([
            'category' => 'Kids',
            'course_language' => 'English',
            'course_name' => 'Inactive Course',
            'time_period' => '4 Weeks',
            'active_status' => false,
        ]);

        $this->actingAs($teacherUser)
            ->get(route('courses.edit'))
            ->assertOk()
            ->assertSee('Kids Alphics')
            ->assertSee('Spoken English')
            ->assertDontSee('Inactive Course');

        Livewire::actingAs($teacherUser)
            ->test('pages::settings.courses')
            ->set('teaching_courses', ['Kids - Kids Alphics', 'Adults - Spoken English'])
            ->call('saveCourses')
            ->assertHasNoErrors();

        $adminTeacher->refresh();
        $this->assertSame(['Kids - Kids Alphics', 'Adults - Spoken English'], $adminTeacher->teaching_courses);

        $sales = User::factory()->create(['role' => 'sales']);
        $this->actingAs($sales)
            ->get(route('courses.edit'))
            ->assertForbidden();
    }

    public function test_leads_date_filter_and_pdf_export(): void
    {
        $salesAdmin = User::factory()->create(['role' => 'sales_admin']);

        Lead::create([
            'lead_number' => 'AP-DATE-1',
            'lead_date' => '2026-12-01',
            'student_phone_no' => '9111100011',
            'student_name' => 'Early Lead',
            'status' => 'open',
        ]);

        Lead::create([
            'lead_number' => 'AP-DATE-2',
            'lead_date' => '2026-12-15',
            'student_phone_no' => '9111100012',
            'student_name' => 'Mid Lead',
            'status' => 'open',
        ]);

        Livewire::actingAs($salesAdmin)
            ->test('pages::admin.leads')
            ->set('fromDate', '2026-12-10')
            ->set('toDate', '2026-12-20')
            ->assertSee('AP-DATE-2')
            ->assertDontSee('AP-DATE-1')
            ->call('exportPdf')
            ->assertFileDownloaded('leads-' . now()->format('Y-m-d') . '.pdf');
    }

    public function test_super_admin_and_admin_can_assign_sales_person_when_adding_lead_to_lock_immediately(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $admin = User::factory()->create(['role' => 'admin']);
        $asha = User::factory()->create(['role' => 'sales', 'name' => 'Asha Sales']);
        $usha = User::factory()->create(['role' => 'sales', 'name' => 'Usha Sales']);

        AdminUser::create([
            'name' => 'Asha Sales',
            'email' => 'asha.sales@alphics.test',
            'password' => 'password123',
            'role' => 'sales',
            'active_status' => true,
        ]);

        Livewire::actingAs($superAdmin)
            ->test('pages::admin.leads')
            ->call('openCreate')
            ->set('student_name', 'Assigned To Asha')
            ->set('student_phone_no', '9222200001')
            ->set('sales_person_name', 'Asha Sales')
            ->call('save')
            ->assertHasNoErrors();

        $lead = Lead::where('student_phone_no', '9222200001')->firstOrFail();
        $this->assertSame('block', $lead->status);
        $this->assertSame('Asha Sales', $lead->sales_person_name);

        $this->actingAs($asha)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee('Assigned To Asha');

        $this->actingAs($usha)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertDontSee('Assigned To Asha');

        Livewire::actingAs($admin)
            ->test('pages::admin.leads')
            ->call('openCreate')
            ->set('student_name', 'Open From Admin')
            ->set('student_phone_no', '9222200002')
            ->call('save')
            ->assertHasNoErrors();

        $openLead = Lead::where('student_phone_no', '9222200002')->firstOrFail();
        $this->assertSame('open', $openLead->status);
        $this->assertNull($openLead->sales_person_name);
    }
}
