<?php

namespace Tests\Feature;

use App\Mail\EventReminderMail;
use App\Mail\InvitationMail;
use App\Mail\RegistrationApprovedMail;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TicketInviteSystemTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'super_admin', string $username = 'admin'): User
    {
        return User::create([
            'username' => $username,
            'name' => 'User '.$username,
            'email' => $username.'@example.test',
            'password' => Hash::make('secret123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_public_pages_render_successfully(): void
    {
        $event = Event::create([
            'event_name' => 'Konferensi Uji Coba',
            'category' => 'Konferensi',
            'event_date' => now()->addDays(5)->toDateString(),
            'event_time' => '09:00:00',
            'event_location' => 'Jakarta',
            'quota' => 50,
            'status' => 'active',
            'registration_open' => true,
        ]);

        $this->get('/')->assertStatus(200);
        $this->get("/events/{$event->slug}")->assertStatus(200);
        $this->get('/registration-status')->assertStatus(200);
        $this->get('/login')->assertStatus(200);

        // Authenticated user visiting /login should redirect to /admin/dashboard
        $admin = $this->createUser('admin', 'tester');
        $this->actingAs($admin)->get('/login')->assertRedirect('/admin/dashboard');
    }

    public function test_guest_can_register_and_admin_can_approve_and_checkin(): void
    {
        $admin = $this->createUser('admin', 'panitia');
        $event = Event::create([
            'event_name' => 'Workshop Laravel React',
            'category' => 'Workshop',
            'event_date' => now()->addDays(3)->toDateString(),
            'event_time' => '10:00:00',
            'event_location' => 'Bandung',
            'quota' => 10,
            'status' => 'active',
            'registration_open' => true,
        ]);

        // Public registration
        $this->post("/events/{$event->slug}/register", [
            'name' => 'Dewi Sartika',
            'email' => 'dewi@example.test',
            'phone' => '081234567890',
            'organization' => 'Studio Web',
        ])->assertRedirect('/registration-status?email=dewi%40example.test');

        $registration = Registration::where('email', 'dewi@example.test')->firstOrFail();
        $this->assertSame('pending', $registration->status);

        // Admin approves registration -> QR generated
        $this->actingAs($admin)
            ->post("/admin/registrations/{$registration->id}/approve")
            ->assertRedirect();

        $registration->refresh();
        $this->assertSame('approved', $registration->status);
        $this->assertNotNull($registration->qr_code);

        // Public ticket pass accessible
        $this->get("/ticket/{$registration->qr_code}")->assertStatus(200);

        // First QR check-in succeeds
        $this->actingAs($admin)
            ->postJson('/admin/scanner/validate', [
                'code' => $registration->qr_code,
                'event_id' => $event->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'checked_in');

        $this->assertEquals(1, Attendance::where('registration_id', $registration->id)->count());

        // Second QR check-in returns already_checked_in (no duplicate row)
        $this->actingAs($admin)
            ->postJson('/admin/scanner/validate', [
                'code' => $registration->qr_code,
                'event_id' => $event->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'already_checked_in');

        $this->assertEquals(1, Attendance::where('registration_id', $registration->id)->count());
    }

    public function test_invitation_rsvp_and_rbac_permissions(): void
    {
        $operator = $this->createUser('operator', 'scanner');
        $superAdmin = $this->createUser('super_admin', 'boss');

        $event = Event::create([
            'event_name' => 'Gala Dinner',
            'category' => 'Forum Eksekutif',
            'event_date' => now()->addDays(4)->toDateString(),
            'event_time' => '19:00:00',
            'event_location' => 'Surabaya',
            'status' => 'active',
        ]);

        $invitation = Invitation::create([
            'event_id' => $event->id,
            'invitation_code' => 'INV-TEST-001',
            'guest_name' => 'Bambang',
            'guest_email' => 'bambang@example.test',
            'ticket_tier' => 'VIP',
            'rsvp_status' => 'pending',
        ]);

        // Guest updates RSVP
        $this->post("/ticket/{$invitation->invitation_code}/rsvp", [
            'rsvp_status' => 'confirmed',
            'rsvp_notes' => 'Hadir tepat waktu',
        ])->assertRedirect();

        $this->assertSame('confirmed', $invitation->fresh()->rsvp_status);

        // Operator can access dashboard, scanner, reports, but NOT users or events
        $this->actingAs($operator)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($operator)->get('/admin/scanner')->assertStatus(200);
        $this->actingAs($operator)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($operator)->get('/admin/users')->assertRedirect('/admin/dashboard');

        // Super admin can access users & export CSV
        $this->actingAs($superAdmin)->get('/admin/users')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/admin/reports/export')->assertStatus(200);

        // REST API v1 endpoints
        $this->getJson('/api/v1/health')->assertStatus(200)->assertJsonPath('status', 'ok');
        $this->getJson('/api/v1/events')->assertStatus(200);
        $this->getJson("/api/v1/ticket/{$invitation->invitation_code}")->assertStatus(200);
    }

    public function test_email_sending_for_invitations_reminders_and_registrations(): void
    {
        Mail::fake();

        $admin = $this->createUser('admin', 'mailer');
        $event = Event::create([
            'event_name' => 'Seminar Email Otomatis',
            'category' => 'Seminar',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '09:00:00',
            'event_location' => 'Jakarta',
            'status' => 'active',
        ]);

        // Create invitation with auto send_email=true
        $this->actingAs($admin)
            ->post('/admin/invitations', [
                'event_id' => $event->id,
                'guest_name' => 'Rina Kartika',
                'guest_email' => 'rina@example.test',
                'ticket_tier' => 'VIP',
                'send_email' => true,
            ])
            ->assertRedirect();

        Mail::assertSent(InvitationMail::class, fn ($mail) => $mail->hasTo('rina@example.test'));

        $invitation = Invitation::where('guest_email', 'rina@example.test')->firstOrFail();
        $this->assertNotNull($invitation->email_sent_at);

        // Send H-1 reminder (and ensure second run skips duplicate)
        $this->actingAs($admin)
            ->post('/admin/invitations/send-reminders', [
                'event_id' => $event->id,
                'reminder_type' => 'H-1',
            ])
            ->assertRedirect();

        Mail::assertSent(EventReminderMail::class, 1);

        $this->actingAs($admin)
            ->post('/admin/invitations/send-reminders', [
                'event_id' => $event->id,
                'reminder_type' => 'H-1',
            ])
            ->assertRedirect();

        Mail::assertSent(EventReminderMail::class, 1);

        // Approving registration sends RegistrationApprovedMail
        $reg = Registration::create([
            'event_id' => $event->id,
            'name' => 'Hadi Saputra',
            'email' => 'hadi@example.test',
            'status' => 'pending',
            'registered_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/registrations/{$reg->id}/approve")
            ->assertRedirect();

        Mail::assertSent(RegistrationApprovedMail::class, fn ($mail) => $mail->hasTo('hadi@example.test'));
    }
}
