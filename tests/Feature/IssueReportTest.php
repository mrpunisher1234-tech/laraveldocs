<?php

namespace Tests\Feature;

use App\Models\IssueReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssueReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_submit_a_report(): void
    {
        $response = $this->postJson(route('docs.report.store'), [
            'email' => 'user@example.com',
            'message' => 'صفحهٔ ساخت اندروید خطای ۵۰۰ می‌دهد.',
            'page_title' => 'آموزش ساخت اندروید',
            'page_url' => 'http://127.0.0.1:8080/docs/build/android',
        ]);

        $response->assertCreated()
            ->assertJson(['message' => 'گزارش شما ثبت شد. برنامه‌نویس به زودی مشکل را بررسی می‌کند']);

        $this->assertDatabaseHas('issue_reports', [
            'email' => 'user@example.com',
            'page_title' => 'آموزش ساخت اندروید',
        ]);
    }

    public function test_email_and_message_are_required(): void
    {
        $this->postJson(route('docs.report.store'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'message']);
    }

    public function test_message_length_is_validated(): void
    {
        $this->postJson(route('docs.report.store'), [
            'email' => 'user@example.com',
            'message' => 'اب',
        ])->assertStatus(422)->assertJsonValidationErrors('message');
    }

    public function test_docs_page_contains_the_report_button_and_modal(): void
    {
        $this->seed(\Database\Seeders\DocsSeeder::class);

        $this->get(route('docs.page', ['group' => 'start', 'page' => 'welcome']))
            ->assertOk()
            ->assertSee('id="reportOpen"', false)
            ->assertSee('id="reportOpenSidebar"', false)
            ->assertSeeText('گزارش مشکل')
            ->assertSee('id="reportModal"', false)
            ->assertSee('id="reportSuccess"', false)
            ->assertSee('dir="auto"', false);
    }

    public function test_guests_cannot_open_the_reports_page(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_see_and_delete_reports(): void
    {
        $report = IssueReport::create([
            'email' => 'reporter@example.com',
            'message' => 'دکمهٔ دانلود در موبایل دیده نمی‌شود.',
        ]);

        $admin = User::factory()->create(['email' => 'owner@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('reporter@example.com')
            ->assertSeeText('دکمهٔ دانلود در موبایل دیده نمی‌شود.');

        $this->actingAs($admin)
            ->delete(route('admin.reports.destroy', $report))
            ->assertRedirect();

        $this->assertDatabaseMissing('issue_reports', ['id' => $report->id]);
    }
}