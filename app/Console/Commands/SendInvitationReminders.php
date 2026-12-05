<?php

namespace App\Console\Commands;

use App\Enums\PartnerStudentStatus;
use App\Mail\InvitationReminderMail;
use App\Mail\PartnerInvitationReminderMail;
use App\Models\PartnerStudent;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendInvitationReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invitation:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminder emails to students with pending invitations that are 7 days old, and notify the partner';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Target invitations where 7 days have passed since sending (i.e., 23 days left on a 30-day invitation).
        // We match DATE(invitation_expires_at) = today + 23 days.
        $targetDate = Carbon::now()->addDays(23)->format('Y-m-d');

        $this->info("Looking for PENDING invitations expiring on {$targetDate} (7 days old, 23 days remaining)...");

        $invitations = PartnerStudent::where('status', PartnerStudentStatus::PENDING->value)
            ->whereDate('invitation_expires_at', $targetDate)
            ->with(['student.profile', 'partner.profile'])
            ->get();

        if ($invitations->isEmpty()) {
            $this->info('No pending invitations found for reminder.');
            return Command::SUCCESS;
        }

        $this->info("Found {$invitations->count()} invitation(s) to remind.");

        $successCount = 0;
        $failureCount = 0;

        foreach ($invitations as $invitation) {
            try {
                $student = $invitation->student;
                $partner = $invitation->partner;

                if (!$student || !$student->email) {
                    $this->warn("  Skipping invitation {$invitation->id}: student or email missing.");
                    $failureCount++;
                    continue;
                }

                if (!$partner || !$partner->email) {
                    $this->warn("  Skipping invitation {$invitation->id}: partner or email missing.");
                    $failureCount++;
                    continue;
                }

                // Resolve locale for student email
                $locale = $student->profile->locale ?? 'nl';
                app()->setLocale($locale);

                $studentName = trim(($student->profile->first_name ?? '') . ' ' . ($student->profile->last_name ?? ''));
                $partnerName = $partner->profile->partner_name ?? $partner->email;
                $invitedOn = $invitation->created_at->format('d-m-Y');
                $expiresOn = $invitation->invitation_expires_at->format('d-m-Y');

                $this->info("  Sending reminder to student: {$student->email}");

                // Send reminder to student
                Mail::to($student->email)->send(
                    new InvitationReminderMail($studentName, $partnerName, $invitation->id, $locale)
                );

                $this->info("  Notifying partner: {$partner->email}");

                // Notify partner (use partner's locale)
                $partnerLocale = $partner->profile->locale ?? 'nl';
                app()->setLocale($partnerLocale);

                Mail::to($partner->email)->send(
                    new PartnerInvitationReminderMail(
                        $partnerName,
                        $studentName,
                        $student->email,
                        $invitedOn,
                        $expiresOn
                    )
                );

                // Restore student locale for next iteration
                app()->setLocale('nl');

                $successCount++;
                $this->info("  Done for invitation {$invitation->id}.");
            } catch (\Exception $e) {
                $failureCount++;
                Log::error('Failed to send invitation reminder', [
                    'invitation_id' => $invitation->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                $this->error("  Failed for invitation {$invitation->id}: {$e->getMessage()}");
            }
        }

        $this->info("Completed. Success: {$successCount}, Failed: {$failureCount}.");

        return Command::SUCCESS;
    }
}
