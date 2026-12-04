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
            ->assertSee('Update');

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
        $this->actingAs($sales)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('LD-0002');
    }
}
