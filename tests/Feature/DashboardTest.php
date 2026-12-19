<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_teacher_can_update_blocked_or_demo_lead_from_dashboard(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $lead = Lead::create([
            'lead_number' => 'LD-0002',
            'lead_date' => '2026-12-03',
            'student_phone_no' => '9841310733',
            'student_name' => 'Palanivel',
            'status' => 'block',
        ]);

        $this->actingAs($teacher);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Blocked & Demo Leads')
            ->assertSee('Update')
            ->assertDontSee('tel:+919841310733', false)
            ->assertDontSee('https://wa.me/919841310733', false);

        Livewire::test('teacher-lead-updater')
            ->call('open', $lead->lead_id)
            ->assertSee('Yes, I can take')
            ->call('accept')
            ->assertHasNoErrors();

        $lead->refresh();
        $this->assertSame('block', $lead->status);
        $this->assertSame($teacher->name, $lead->demo_teacher_name);
        $this->assertNotNull($lead->demo_taken_at);
        $this->assertNull($lead->demo_completed_at);

        // Teacher can mark demo completed
        Livewire::actingAs($teacher)
            ->test('teacher-lead-updater')
            ->call('open', $lead->lead_id)
            ->assertSee('Demo Completed')
            ->call('markDemoCompleted')
            ->assertHasNoErrors();

        $lead->refresh();
        $this->assertNotNull($lead->demo_completed_at);

        // Other teachers cannot see or open the claimed demo, while Sales still sees it
        $otherTeacher = User::factory()->create(['role' => 'teacher', 'name' => 'Other Teacher']);
        $this->actingAs($otherTeacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('LD-0002');

        Livewire::actingAs($otherTeacher)
            ->test('teacher-lead-updater')
            ->call('open', $lead->lead_id)
            ->assertForbidden();

        $sales = User::factory()->create(['role' => 'sales']);
        $lead->update(['sales_person_name' => $sales->name]);
        $this->actingAs($sales)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('LD-0002')
            ->assertSee('tel:+919841310733', false)
            ->assertSee('https://wa.me/919841310733', false);
    }

    public function test_sales_only_sees_open_leads_and_own_blocked_leads(): void
    {
        $asha = User::factory()->create(['role' => 'sales', 'name' => 'Asha']);
        $usha = User::factory()->create(['role' => 'sales', 'name' => 'Usha']);

        Lead::create([
            'lead_number' => 'AP-OPEN',
            'lead_date' => '2026-12-18',
            'student_phone_no' => '9000000001',
            'student_name' => 'Open Student',
            'status' => 'open',
        ]);

        $ashaBlock = Lead::create([
            'lead_number' => 'AP-ASHA',
            'lead_date' => '2026-12-18',
            'student_phone_no' => '9000000002',
            'student_name' => 'Asha Block Student',
            'status' => 'block',
            'sales_person_name' => $asha->name,
        ]);

        $nullBlock = Lead::create([
            'lead_number' => 'AP-NULL',
            'lead_date' => '2026-12-18',
            'student_phone_no' => '9000000003',
            'student_name' => 'Legacy Null Block',
            'status' => 'block',
            'sales_person_name' => null,
        ]);

        $ushaBoth = Lead::create([
            'lead_number' => 'AP-USHA-BOTH',
            'lead_date' => '2026-12-18',
            'student_phone_no' => '9000000004',
            'student_name' => 'Usha Both Match',
            'status' => 'block',
            'sales_person_name' => $usha->name,
            'booked_by_name' => $usha->name,
        ]);

        $mismatch = Lead::create([
            'lead_number' => 'AP-MISMATCH',
            'lead_date' => '2026-12-18',
            'student_phone_no' => '9000000005',
            'student_name' => 'Mismatch Owner',
            'status' => 'block',
            'sales_person_name' => $usha->name,
            'booked_by_name' => $asha->name,
        ]);

        $this->actingAs($asha)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('AP-OPEN')
            ->assertSee('AP-ASHA')
            ->assertDontSee('AP-USHA-BOTH')
            ->assertDontSee('AP-MISMATCH')
            ->assertDontSee('AP-NULL');

        $this->actingAs($usha)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('AP-OPEN')
            ->assertSee('AP-USHA-BOTH')
            ->assertDontSee('AP-ASHA')
            ->assertDontSee('AP-MISMATCH')
            ->assertDontSee('AP-NULL');

        $this->actingAs($usha)
            ->get(route('leads.index'))
            ->assertOk()
            ->assertSee('AP-OPEN')
            ->assertSee('AP-USHA-BOTH')
            ->assertDontSee('AP-ASHA')
            ->assertDontSee('AP-MISMATCH')
            ->assertDontSee('AP-NULL');

        $this->actingAs($usha)
            ->get(route('leads.show', $ashaBlock->lead_id))
            ->assertForbidden();

        $this->actingAs($usha)
            ->get(route('leads.show', $nullBlock->lead_id))
            ->assertForbidden();

        $ushaBookedLead = Lead::create([
            'lead_number' => 'AP-USHA-STU',
            'lead_date' => '2026-12-18',
            'student_phone_no' => '9000000006',
            'student_name' => 'Usha Booked Student',
            'status' => 'booked',
            'sales_person_name' => $usha->name,
            'booked_by_name' => $usha->name,
            'course_interested' => 'Kids Alphics',
        ]);
        $ushaBookedLead->syncBookedStudentAndCourses();

        $this->actingAs($usha)
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('AP-USHA-STU');

        $this->actingAs($asha)
            ->get(route('students.index'))
            ->assertOk()
            ->assertDontSee('AP-USHA-STU');
    }

    public function test_super_admin_dashboard_shows_leads_for_the_selected_date(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $today = now()->toDateString();

        Lead::create([
            'lead_number' => 'LD-0101',
            'lead_date' => $today,
            'student_phone_no' => '9000000001',
            'student_name' => 'Chart Lead',
            'status' => 'open',
        ]);
        Lead::create([
            'lead_number' => 'LD-0102',
            'lead_date' => $today,
            'student_phone_no' => '9000000002',
            'student_name' => 'Booked Lead',
            'status' => 'booked',
        ]);
        Lead::create([
            'lead_number' => 'LD-0103',
            'lead_date' => now()->subDay()->toDateString(),
            'student_phone_no' => '9000000003',
            'student_name' => 'Yesterday Lead',
            'status' => 'demo',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', ['leads_chart_date' => $today]))
            ->assertOk()
            ->assertSee('Leads by date')
            ->assertSee('Leads on '.now()->format('d/m/Y'))
            ->assertSee(now()->format('d/m/Y').':', false)
            ->assertSee(now()->subDay()->format('d/m/Y').':', false)
            ->assertSee('Open')
            ->assertSee('Booked')
            ->assertDontSee('Recent Leads');
    }

    public function test_sales_admin_dashboard_shows_sales_cards_with_all_sales_totals(): void
    {
        $salesAdmin = User::factory()->create(['role' => 'sales_admin', 'name' => 'Sales Head']);
        $asha = User::factory()->create(['role' => 'sales', 'name' => 'Asha']);
        $usha = User::factory()->create(['role' => 'sales', 'name' => 'Usha']);

        Lead::create([
            'lead_number' => 'AP-SA-1',
            'lead_date' => '2026-12-19',
            'student_phone_no' => '9111100001',
            'student_name' => 'Locked Student One',
            'status' => 'block',
            'sales_person_name' => $asha->name,
            'demo_teacher_name' => 'Gayathri Teacher',
        ]);

        Lead::create([
            'lead_number' => 'AP-SA-2',
            'lead_date' => '2026-12-19',
            'student_phone_no' => '9111100002',
            'student_name' => 'Locked Student Two',
            'status' => 'block',
            'sales_person_name' => $usha->name,
            'demo_teacher_name' => 'Deepak Teacher',
        ]);

        Lead::create([
            'lead_number' => 'AP-SA-3',
            'lead_date' => '2026-12-19',
            'student_phone_no' => '9111100003',
            'student_name' => 'Usha Booked',
            'status' => 'booked',
            'sales_person_name' => $usha->name,
            'booked_by_name' => $usha->name,
        ]);

        $this->actingAs($salesAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sales Admin Workspace')
            ->assertSee('Lock')
            ->assertSee('Demo')
            ->assertSee('Booked')
            ->assertSee('Call Later')
            ->assertSee('Not Interested / No Response')
            ->assertSee('AP-SA-1')
            ->assertSee('AP-SA-2')
            ->assertSee('Gayathri Teacher')
            ->assertSee('Deepak Teacher')
            ->assertSee($asha->name)
            ->assertSee($usha->name)
            ->assertSee('tel:+919111100001', false)
            ->assertSee('https://wa.me/919111100001', false)
            ->assertSee(route('teachers.index'));
    }
}
