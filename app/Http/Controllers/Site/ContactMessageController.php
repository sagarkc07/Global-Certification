<?php

namespace App\Http\Controllers\Site;

use App\Actions\NotifyCompanyOfSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Notifications\NewSubmissionReceived;
use Illuminate\Http\RedirectResponse;

class ContactMessageController extends Controller
{
    public function store(StoreContactMessageRequest $request, NotifyCompanyOfSubmission $notify): RedirectResponse
    {
        $message = ContactMessage::query()->create($request->fields());

        $notify->handle($message, new NewSubmissionReceived(
            title: __('New contact message'),
            reference: $message->reference(),
            fields: [
                __('Subject') => $message->subject,
                __('Name') => $message->name,
                __('Email') => $message->email,
                __('Phone') => $message->phone,
                __('Message') => $message->message,
            ],
            replyToEmail: $message->email,
            replyToName: $message->name,
        ));

        return redirect()->route('thank-you')->with('submission', [
            'type' => 'contact',
            'reference' => $message->reference(),
            'email' => $message->email,
        ]);
    }
}
