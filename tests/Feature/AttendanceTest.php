<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_opens_and_closes_sessions_and_members_only_see_their_own_check_ins(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'coordinator', 'is_active' => true]);
        $page = route('attendance.index');
        $start = route('attendance.store');
        $checkIn = route('attendance.check-in');

        $this->actingAs($member)->post($start)->assertForbidden();
        $this->actingAs($admin)->from($page)->post($start)->assertRedirect($page);
        $session = AttendanceSession::query()->sole();
        $close = route('attendance.close', $session);

        $this->get($page)->assertOk()->assertSee($session->code);
        $this->post($checkIn, ['code' => $session->code])->assertForbidden();
        $this->actingAs($member)->get($page)->assertOk()->assertDontSee($session->code);
        $this->patch($close)->assertForbidden();
        $this->from($page)->post($checkIn, ['code' => strtolower($session->code)])->assertRedirect($page)->assertSessionHasNoErrors();
        $this->from($page)->post($checkIn, ['code' => $session->code])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('attendance_check_ins', 1);
        $this->get($page)->assertSee('Sesi #'.$session->id);

        $this->actingAs($other)->get($page)->assertDontSee('Sesi #'.$session->id);
        $this->travel(11)->minutes();
        $this->from($page)->post($checkIn, ['code' => $session->code])->assertSessionHasErrors('code');

        $this->actingAs($admin)->get($page)->assertSee($member->name);
        $this->from($page)->post($start)->assertRedirect($page);
        $next = AttendanceSession::query()->latest('id')->firstOrFail();
        $this->from($page)->patch(route('attendance.close', $next))->assertRedirect($page);
        $this->actingAs($other)->from($page)->post($checkIn, ['code' => $next->code])->assertSessionHasErrors('code');
        $this->assertDatabaseCount('attendance_check_ins', 1);
    }
}
