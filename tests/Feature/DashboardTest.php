<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_keeps_content_and_member_summary_scoped(): void
    {
        $this->withoutVite();
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        foreach (['Konten anggota' => $member, 'Konten privat admin' => $admin] as $title => $owner) {
            $content = new Content(['title' => $title, 'platform' => 'Instagram', 'assigned_to' => $owner->id, 'scheduled_at' => now()->addDay()]);
            $content->forceFill(['status' => 'draft', 'created_by' => $owner->id])->save();
        }

        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/modul/absensi')->assertRedirect('/login');
        $this->actingAs($member)->get('/dashboard')->assertOk()->assertSee('Konten anggota')
            ->assertDontSee('Konten privat admin')->assertDontSee('Member aktif');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Konten privat admin')->assertSee('Member aktif');

        $this->get('/modul/absensi')->assertOk()->assertSee('Buat kode absensi');

        foreach (['poin-keaktifan', 'plotting-job'] as $module) {
            $this->get('/modul/'.$module)->assertOk()->assertSee('Pratinjau fitur yang masih disiapkan.');
        }
        $this->get('/modul/tidak-ada')->assertNotFound();
    }
}
