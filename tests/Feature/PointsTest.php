<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Content;
use App\Models\PointCorrectionRequest;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class PointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function user(string $role = 'member', ?string $division = 'Kreatif', array $extra = []): User
    {
        return User::factory()->create(['role' => $role, 'division' => $division, 'is_active' => true] + $extra);
    }

    private function rule(string $source = 'content', int $points = 10, bool $active = true): PointRule
    {
        return PointRule::create(['name' => 'Aturan '.$source, 'source_type' => $source, 'points' => $points, 'is_active' => $active]);
    }

    private function content(User $assignee, string $status = 'published', string $title = 'Reels kampus'): Content
    {
        $content = new Content(['title' => $title, 'platform' => 'Instagram', 'assigned_to' => $assignee->id]);
        $content->forceFill(['status' => $status, 'created_by' => $assignee->id,
            'published_at' => $status === 'published' ? now() : null])->save();

        return $content;
    }

    private function item(PointRule $rule, User $member, int $sourceId): string
    {
        return implode(':', [$rule->id, $sourceId, $member->id]);
    }

    /** Records a content award through the real verification endpoint. */
    private function award(User $member, int $points = 10): PointTransaction
    {
        $rule = $this->rule('content', $points);
        $this->actingAs($this->user('admin', null))->post(route('points.verification.store'),
            ['items' => [$this->item($rule, $member, $this->content($member)->id)]])->assertSessionHasNoErrors();

        return PointTransaction::query()->latest('id')->firstOrFail();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['points.index', 'points.summary', 'points.verification.index', 'points.corrections.index', 'points.rules.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_members_cannot_open_or_use_management_features(): void
    {
        $member = $this->user();
        $rule = $this->rule();
        $this->actingAs($member);

        foreach (['points.summary', 'points.verification.index', 'points.corrections.index', 'points.rules.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->post(route('points.verification.store'), ['items' => ['1:1:1']])->assertForbidden();
        $this->post(route('points.rules.store'), [])->assertForbidden();
        $this->put(route('points.rules.update', $rule), [])->assertForbidden();
        $this->post(route('points.adjustments.store'), [])->assertForbidden();
        $this->get(route('points.members.show', $member))->assertForbidden();
    }

    public function test_coordinator_cannot_manage_rules_corrections_or_adjustments(): void
    {
        $transaction = $this->award($this->user());
        $correction = PointCorrectionRequest::create(['point_transaction_id' => $transaction->id,
            'requested_by' => $transaction->user_id, 'reason' => 'Nilai keliru']);
        $this->actingAs($this->user('coordinator'));

        $this->get(route('points.rules.index'))->assertForbidden();
        $this->get(route('points.corrections.index'))->assertForbidden();
        $this->patch(route('points.corrections.update', $correction), [])->assertForbidden();
        $this->post(route('points.adjustments.store'), [])->assertForbidden();
    }

    public function test_admin_rule_changes_are_audited_and_do_not_recalculate_old_transactions(): void
    {
        $admin = $this->user('admin', null);
        $this->actingAs($admin)->post(route('points.rules.store'),
            ['name' => 'Konten terbit', 'source_type' => 'content', 'points' => 10, 'is_active' => '1'])->assertSessionHasNoErrors();
        $rule = PointRule::query()->sole();
        $member = $this->user();
        $this->post(route('points.verification.store'), ['items' => [$this->item($rule, $member, $this->content($member)->id)]]);

        $this->put(route('points.rules.update', $rule),
            ['name' => 'Konten tayang', 'points' => 25, 'is_active' => '1', 'source_type' => 'attendance'])->assertSessionHasNoErrors();

        $rule->refresh();
        $this->assertSame(25, $rule->points);
        $this->assertSame('content', $rule->source_type);
        $transaction = PointTransaction::query()->sole();
        $this->assertSame(10, $transaction->amount);
        $this->assertSame('Konten terbit', $transaction->activity);

        $this->assertSame(['point_rule.created', 'point_rule.updated'], AuditLog::query()->orderBy('id')->pluck('action')->all());
        $log = AuditLog::query()->latest('id')->first();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame(10, $log->old_values['points']);
        $this->assertSame(25, $log->new_values['points']);
        $this->get(route('points.rules.index'))->assertOk()->assertSee('Konten tayang')->assertSee('10 → 25');
    }

    public function test_rule_input_is_validated(): void
    {
        $this->actingAs($this->user('admin', null))->post(route('points.rules.store'),
            ['name' => '', 'source_type' => 'login', 'points' => 0, 'is_active' => '1'])
            ->assertSessionHasErrors(['name', 'source_type', 'points']);
        $this->assertDatabaseCount('point_rules', 0);
    }

    public function test_coordinator_verifies_published_content_of_own_division(): void
    {
        $coordinator = $this->user('coordinator', 'kreatif');
        $member = $this->user('member', 'Kreatif');
        $rule = $this->rule();
        $content = $this->content($member);

        $this->actingAs($coordinator)->get(route('points.verification.index'))->assertOk()->assertSee('Reels kampus');
        $this->assertDatabaseCount('point_transactions', 0);
        $this->post(route('points.verification.store'), ['items' => [$this->item($rule, $member, $content->id)]])
            ->assertSessionHasNoErrors();

        $transaction = PointTransaction::query()->sole();
        $this->assertSame([$member->id, 10, 'award', 'content', $content->id, 'Reels kampus', 'Kreatif', $coordinator->id],
            [$transaction->user_id, $transaction->amount, $transaction->kind, $transaction->source_type,
                $transaction->source_id, $transaction->source_label, $transaction->division, $transaction->verified_by]);
        $this->get(route('points.verification.index'))->assertDontSee('Reels kampus');
    }

    public function test_coordinator_cannot_verify_self_or_other_divisions(): void
    {
        $coordinator = $this->user('coordinator', 'Kreatif');
        $other = $this->user('member', 'Produksi');
        $rule = $this->rule();
        $own = $this->content($coordinator, 'published', 'Karya sendiri');
        $foreign = $this->content($other, 'published', 'Karya divisi lain');

        $this->actingAs($coordinator)->get(route('points.verification.index'))
            ->assertDontSee('Karya sendiri')->assertDontSee('Karya divisi lain');
        $this->post(route('points.verification.store'), ['items' => [
            $this->item($rule, $coordinator, $own->id), $this->item($rule, $other, $foreign->id)]])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('point_transactions', 0);
    }

    public function test_coordinator_without_division_cannot_verify(): void
    {
        $this->actingAs($this->user('coordinator', null))->get(route('points.verification.index'))->assertForbidden();
    }

    public function test_unfinished_content_inactive_rules_and_wrong_members_are_not_awarded(): void
    {
        $member = $this->user();
        $active = $this->rule();
        $inactive = $this->rule('content', 5, false);
        $attendance = $this->rule('attendance');
        $ready = $this->content($member, 'ready');
        $published = $this->content($member);

        $this->actingAs($this->user('admin', null))->post(route('points.verification.store'), ['items' => [
            $this->item($active, $member, $ready->id),
            $this->item($inactive, $member, $published->id),
            $this->item($attendance, $member, $published->id),
            $this->item($active, $this->user(), $published->id),
        ]])->assertSessionHasErrors('items');
        $this->post(route('points.verification.store'), ['items' => ['bukan-item']])->assertSessionHasErrors('items.0');
        $this->assertDatabaseCount('point_transactions', 0);
    }

    public function test_same_activity_cannot_be_awarded_twice(): void
    {
        $member = $this->user();
        $rule = $this->rule();
        $first = $this->item($rule, $member, $this->content($member)->id);
        $second = $this->item($rule, $member, $this->content($member)->id);
        $this->actingAs($this->user('admin', null));

        $this->post(route('points.verification.store'), ['items' => [$first]])->assertSessionHasNoErrors();
        $this->post(route('points.verification.store'), ['items' => [$first]])->assertSessionHasErrors('items');
        $this->post(route('points.verification.store'), ['items' => [$first, $second]])
            ->assertSessionHas('success', '1 aktivitas dicatat. 1 dilewati karena sudah tercatat atau tidak lagi memenuhi syarat.');
        $this->assertDatabaseCount('point_transactions', 2);

        $this->expectException(UniqueConstraintViolationException::class);
        PointTransaction::query()->firstOrFail()->replicate()->save();
    }

    public function test_attendance_check_in_can_be_verified(): void
    {
        $member = $this->user();
        $admin = $this->user('admin', null);
        $rule = $this->rule('attendance', 5);
        $session = DB::table('attendance_sessions')->insertGetId(['code' => 'ABCDEFGH', 'created_by' => $admin->id, 'expires_at' => now()]);
        $checkIn = DB::table('attendance_check_ins')->insertGetId(
            ['attendance_session_id' => $session, 'user_id' => $member->id, 'created_at' => now()]);

        $this->actingAs($admin)->get(route('points.verification.index'))->assertSee('Sesi absensi #'.$session);
        $this->post(route('points.verification.store'), ['items' => [$this->item($rule, $member, $checkIn)]])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('point_transactions', ['user_id' => $member->id, 'amount' => 5,
            'source_type' => 'attendance', 'source_id' => $checkIn, 'source_label' => 'Sesi absensi #'.$session]);
    }

    public function test_member_sees_only_own_balance_history_and_active_rules(): void
    {
        $member = $this->user();
        $this->award($member, 10);
        $this->award($member, 7);
        $other = $this->user('member', 'Kreatif', ['name' => 'Anggota Lain']);

        $this->actingAs($member)->get(route('points.index'))->assertOk()->assertSee('data-balance="17"', false)
            ->assertSee('Reels kampus')->assertSee('Aturan content')->assertDontSee('Anggota Lain');
        $this->actingAs($other)->get(route('points.index'))->assertOk()->assertSee('data-balance="0"', false)
            ->assertDontSee('Reels kampus');
    }

    public function test_member_can_request_one_open_correction_for_own_transaction_only(): void
    {
        $member = $this->user();
        $transaction = $this->award($member);
        $url = route('points.corrections.store', $transaction);

        $this->actingAs($this->user())->post($url, ['reason' => 'Bukan milik saya'])->assertNotFound();
        $this->actingAs($member)->post($url, ['reason' => ' '])->assertSessionHasErrors('reason');
        $this->post($url, ['reason' => 'Nilai seharusnya 5'])->assertSessionHasNoErrors();
        $this->post($url, ['reason' => 'Lagi'])->assertSessionHasErrors('reason');

        $this->assertSame('submitted', PointCorrectionRequest::query()->sole()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'point_correction.submitted', 'actor_id' => $member->id]);
        $this->get(route('points.index'))->assertSee('Koreksi diajukan')->assertSee('Nilai seharusnya 5');
    }

    public function test_approved_correction_adds_a_linked_transaction_and_keeps_the_original(): void
    {
        $member = $this->user();
        $original = $this->award($member);
        $this->actingAs($member)->post(route('points.corrections.store', $original), ['reason' => 'Nilai keliru']);
        $correction = PointCorrectionRequest::query()->sole();
        $admin = $this->user('admin', null);
        $url = route('points.corrections.update', $correction);

        $this->actingAs($admin)->get(route('points.corrections.index'))->assertOk()->assertSee('Nilai keliru');
        $this->patch($url, ['decision' => 'approved', 'amount' => 0, 'decision_reason' => ''])
            ->assertSessionHasErrors(['amount', 'decision_reason']);
        $this->patch($url, ['decision' => 'approved', 'amount' => -4, 'decision_reason' => 'Sesuai bukti'])->assertSessionHasNoErrors();
        $this->patch($url, ['decision' => 'approved', 'amount' => -4, 'decision_reason' => 'Ulang'])->assertSessionHasErrors('decision');

        $this->assertDatabaseCount('point_transactions', 2);
        $result = PointTransaction::query()->latest('id')->first();
        $this->assertSame(['correction', -4, $original->id, 'Sesuai bukti', $admin->id],
            [$result->kind, $result->amount, $result->corrects_id, $result->reason, $result->verified_by]);
        $this->assertSame(10, $original->fresh()->amount);
        $this->assertSame('approved', $correction->fresh()->status);
        $this->assertSame($result->id, $correction->fresh()->result_transaction_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'point_correction.approved', 'reason' => 'Sesuai bukti']);
        $this->actingAs($member)->get(route('points.index'))->assertSee('data-balance="6"', false)
            ->assertSee('Sesuai bukti')->assertSee('Reels kampus');
    }

    public function test_rejected_correction_records_reason_without_changing_balance(): void
    {
        $member = $this->user();
        $original = $this->award($member);
        $this->actingAs($member)->post(route('points.corrections.store', $original), ['reason' => 'Kurang']);

        $this->actingAs($this->user('admin', null))->patch(route('points.corrections.update', PointCorrectionRequest::query()->sole()),
            ['decision' => 'rejected', 'decision_reason' => 'Sudah sesuai aturan'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('point_transactions', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'point_correction.rejected']);
        $this->actingAs($member)->get(route('points.index'))->assertSee('data-balance="10"', false)
            ->assertSee('Koreksi ditolak')->assertSee('Sudah sesuai aturan');
    }

    public function test_admin_adjustment_requires_reason_and_is_labelled_and_audited(): void
    {
        $member = $this->user();
        $admin = $this->user('admin', null);
        $url = route('points.adjustments.store');

        $this->actingAs($admin)->post($url, ['user_id' => $member->id, 'amount' => 0])->assertSessionHasErrors(['amount', 'reason']);
        $this->post($url, ['user_id' => $admin->id, 'amount' => 5, 'reason' => 'Diri sendiri'])->assertSessionHasErrors('user_id');
        $this->post($url, ['user_id' => $member->id, 'amount' => -3, 'reason' => 'Salah input rekap lama'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('point_transactions', ['user_id' => $member->id, 'kind' => 'adjustment', 'amount' => -3, 'verified_by' => $admin->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'point_adjustment.created', 'reason' => 'Salah input rekap lama']);
        $this->actingAs($member)->get(route('points.index'))->assertSee('Penyesuaian')->assertSee('Salah input rekap lama')
            ->assertDontSee('Sanksi');
    }

    public function test_ledger_rows_cannot_be_updated(): void
    {
        $transaction = $this->award($this->user());
        $this->expectException(LogicException::class);
        $transaction->forceFill(['amount' => 99])->save();
    }

    public function test_ledger_rows_cannot_be_deleted(): void
    {
        $transaction = $this->award($this->user());
        $this->expectException(LogicException::class);
        $transaction->delete();
    }

    public function test_coordinator_summary_follows_the_division_recorded_on_each_transaction(): void
    {
        $moved = $this->user('member', 'Kreatif', ['name' => 'Anggota Pindah']);
        $this->award($moved, 10);
        $moved->update(['division' => 'Produksi']);
        $this->award($moved, 3);
        $outsider = $this->user('member', 'Humas', ['name' => 'Anggota Humas']);
        $this->award($outsider);

        $this->actingAs($this->user('coordinator', 'Kreatif'));
        $this->get(route('points.summary'))->assertOk()->assertSee('Anggota Pindah')->assertSee('data-total="10"', false)
            ->assertDontSee('Anggota Humas');
        $this->get(route('points.members.show', $moved))->assertOk()->assertSee('data-balance="10"', false);
        $this->get(route('points.members.show', $outsider))->assertNotFound();
    }

    public function test_admin_summary_keeps_archived_members_and_filters_by_division(): void
    {
        $archived = $this->user('member', 'Kreatif', ['name' => 'Anggota Arsip']);
        $this->award($archived);
        $this->award($this->user('member', 'Humas', ['name' => 'Anggota Humas']), 4);
        $archived->update(['is_active' => false]);
        $archived->delete();

        $this->get(route('points.summary'))->assertOk()->assertSee('Anggota Arsip')->assertSee('Anggota Humas');
        $this->get(route('points.summary', ['division' => 'humas']))->assertDontSee('Anggota Arsip')->assertSee('data-total="4"', false);
        $this->get(route('points.members.show', $archived))->assertOk()->assertSee('data-balance="10"', false);
    }

    public function test_admin_is_sent_to_the_summary_instead_of_a_personal_balance(): void
    {
        $this->actingAs($this->user('admin', null))->get(route('points.index'))->assertRedirect(route('points.summary'));
    }
}
