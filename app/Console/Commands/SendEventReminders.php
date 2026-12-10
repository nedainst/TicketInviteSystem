<?php

namespace App\Console\Commands;

use App\Mail\EventReminderMail;
use App\Models\Event;
use App\Models\ReminderLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Kirim pengingat email otomatis H-3 dan H-1 untuk acara yang akan berlangsung';

    public function handle(): int
    {
        $targets = [
            'H-3' => now()->addDays(3)->toDateString(),
            'H-1' => now()->addDay()->toDateString(),
        ];

        $today = now()->toDateString();
        $totalSent = 0;

        foreach ($targets as $type => $date) {
            $events = Event::with(['invitations' => function ($q) {
                $q->where('rsvp_status', '!=', 'declined')
                    ->whereNotNull('guest_email')
                    ->where('guest_email', '!=', '');
            }])
                ->where('status', 'active')
                ->whereDate('event_date', $date)
                ->get();

            foreach ($events as $event) {
                foreach ($event->invitations as $invitation) {
                    $exists = ReminderLog::where([
                        'event_id' => $event->id,
                        'invitation_id' => $invitation->id,
                        'reminder_type' => $type,
                        'sent_date' => $today,
                    ])->exists();

                    if ($exists) {
                        continue;
                    }

                    try {
                        Mail::to($invitation->guest_email)->send(new EventReminderMail($invitation, $type));
                        ReminderLog::create([
                            'event_id' => $event->id,
                            'invitation_id' => $invitation->id,
                            'reminder_type' => $type,
                            'sent_date' => $today,
                            'created_at' => now(),
                        ]);
                        $totalSent++;
                    } catch (Throwable $e) {
                        $this->warn("Gagal mengirim {$type} ke {$invitation->guest_email}: {$e->getMessage()}");
                    }
                }
            }
        }

        $this->info("Selesai mengirim {$totalSent} email pengingat acara.");

        return self::SUCCESS;
    }
}
