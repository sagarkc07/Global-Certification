<?php

namespace App\Http\Controllers\Site;

use App\Actions\NotifyCompanyOfSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreEnquiryRequest;
use App\Models\Enquiry;
use App\Notifications\NewSubmissionReceived;
use Illuminate\Http\RedirectResponse;

class EnquiryController extends Controller
{
    public function store(StoreEnquiryRequest $request, NotifyCompanyOfSubmission $notify): RedirectResponse
    {
        $enquiry = new Enquiry($request->fields());
        $enquiry->user()->associate($request->user());
        $enquiry->save();
        $enquiry->load('product');

        $notify->handle($enquiry, new NewSubmissionReceived(
            title: __('New general enquiry'),
            reference: $enquiry->reference(),
            fields: [
                __('Service') => $enquiry->service->getLabel(),
                __('Product') => $enquiry->product ? "{$enquiry->product->name} (".route('products.show', $enquiry->product).')' : null,
                __('Name') => $enquiry->name,
                __('Company') => $enquiry->company,
                __('Email') => $enquiry->email,
                __('Phone') => $enquiry->phone,
                __('Message') => $enquiry->message,
            ],
            replyToEmail: $enquiry->email,
            replyToName: $enquiry->name,
        ));

        return redirect()->route('thank-you')->with('submission', [
            'type' => 'enquiry',
            'reference' => $enquiry->reference(),
            'email' => $enquiry->email,
        ]);
    }
}
