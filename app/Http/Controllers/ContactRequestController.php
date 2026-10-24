<?php

namespace App\Http\Controllers;

use App\Mail\ContactRequestSubmittedMail;
use App\Models\ContactRequest;
use App\Models\NotificationEvent;
use App\Models\User;
use App\Services\FcmService;
use App\Services\NotificationEventService;
use App\Support\PhilippineMobileNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class ContactRequestController extends Controller
{
    public function __construct(
        private FcmService $fcmService
    ) {
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('features.public_contact_requests'), 404);

        // The optional phone follows the same Philippine mobile format as every other phone field.
        if ($request->filled('phone')) {
            $request->merge(['phone' => PhilippineMobileNumber::normalize($request->input('phone'))]);
        }

        $validator = Validator::make($request->all(), [
            'barangay_office_name' => 'nullable|string|max:255',
            'contact_person' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => ['nullable', 'regex:/^09\d{9}$/'],
            'message' => 'required|string|max:2000',
        ], [
            'phone.regex' => 'Phone must start with 09 and be exactly 11 digits.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            if (!$request->filled('email') && !$request->filled('phone')) {
                $validator->errors()->add('contact_method', 'Please provide either an email address or phone number.');
            }
        });

        $validated = $validator->validate();

        $contactRequest = ContactRequest::create([
            'barangay_office_name' => $validated['barangay_office_name'] ?? null,
            'contact_person' => $validated['contact_person'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'message' => $validated['message'],
            'status' => 'unread',
        ]);

        $this->notifySuperAdmins($contactRequest);

        $recipient = config('mail.contact_requests.to.address', config('mail.from.address'));

        if ($recipient) {
            try {
                Mail::to($recipient)->send(new ContactRequestSubmittedMail($contactRequest));
            } catch (\Throwable $exception) {
                Log::warning('Contact request email notification failed.', [
                    'contact_request_id' => $contactRequest->id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return redirect()
            ->to(url('/#contact-us'))
            ->with('contact_success', 'Your contact request has been submitted. We will contact you soon.');
    }

    private function notifySuperAdmins(ContactRequest $contactRequest): void
    {
        $superAdmins = User::where('role', 'super_admin')
            ->where('is_active', true)
            ->get(['id']);

        foreach ($superAdmins as $superAdmin) {
            $title = 'New Contact Request';
            $body = "{$contactRequest->contact_person} submitted a contact request. Open or refresh the inbox to view it.";
            $data = [
                'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
                'contact_request_id' => $contactRequest->id,
                'click_action' => '/superadmin/contact-requests',
            ];
            $notificationEvent = $this->createContactRequestNotificationEvent($contactRequest, $superAdmin->id, $title, $body, $data);

            if ($notificationEvent && !$notificationEvent->wasRecentlyCreated) {
                Log::info('Skipping duplicate contact request FCM notification.', [
                    'contact_request_id' => $contactRequest->id,
                    'super_admin_user_id' => $superAdmin->id,
                    'notification_event_id' => $notificationEvent->id,
                ]);

                continue;
            }

            try {
                $result = $this->fcmService->sendToUser(
                    $superAdmin->id,
                    $title,
                    $body,
                    $data
                );

                $this->recordContactRequestNotificationSendResult($notificationEvent, $result);

                if ((int) ($result['failed'] ?? 0) > 0) {
                    Log::warning('Contact request FCM notification had failed deliveries.', [
                        'contact_request_id' => $contactRequest->id,
                        'super_admin_user_id' => $superAdmin->id,
                        'result' => $result,
                    ]);
                }
            } catch (\Throwable $exception) {
                Log::warning('Contact request FCM notification failed.', [
                    'contact_request_id' => $contactRequest->id,
                    'super_admin_user_id' => $superAdmin->id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function createContactRequestNotificationEvent(
        ContactRequest $contactRequest,
        int $superAdminUserId,
        string $title,
        string $body,
        array $data
    ): ?NotificationEvent {
        $dedupeKey = $this->contactRequestNotificationDedupeKey($contactRequest->id, $superAdminUserId);

        try {
            return NotificationEvent::firstOrCreate(
                ['dedupe_key' => $dedupeKey],
                [
                    'barangay_id' => null,
                    'user_id' => $superAdminUserId,
                    'type' => NotificationEventService::TYPE_CONTACT_REQUEST_ALERT,
                    'title' => $title,
                    'body' => $body,
                    'data' => $data,
                ]
            );
        } catch (\Throwable $exception) {
            Log::warning('Contact request notification event creation failed.', [
                'contact_request_id' => $contactRequest->id,
                'super_admin_user_id' => $superAdminUserId,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function recordContactRequestNotificationSendResult(?NotificationEvent $notificationEvent, array $result): void
    {
        if (!$notificationEvent || !$notificationEvent->wasRecentlyCreated) {
            return;
        }

        $sent = (int) ($result['sent'] ?? 0);
        $failed = (int) ($result['failed'] ?? 0);
        $skippedReason = $result['skipped_reason'] ?? null;

        if ($sent > 0) {
            $updates = ['sent_at' => now()];

            if ($failed > 0) {
                $updates['failed_at'] = now();
                $updates['failure_reason'] = "Partial FCM failure. Sent {$sent}, failed {$failed}.";
            }

            $notificationEvent->update($updates);

            return;
        }

        $reason = $skippedReason
            ? "FCM skipped: {$skippedReason}"
            : "FCM failed. Sent {$sent}, failed {$failed}.";

        $notificationEvent->update([
            'failed_at' => now(),
            'failure_reason' => $reason,
        ]);
    }

    private function contactRequestNotificationDedupeKey(int $contactRequestId, int $superAdminUserId): string
    {
        return "contact_request:{$contactRequestId}:user:{$superAdminUserId}:type:" . NotificationEventService::TYPE_CONTACT_REQUEST_ALERT;
    }
}
