<?php

namespace App\Http\Controllers;

use App\Mail\ContactRequestSubmittedMail;
use App\Models\ContactRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class ContactRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'barangay_office_name' => 'nullable|string|max:255',
            'contact_person' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'message' => 'required|string|max:2000',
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
}
