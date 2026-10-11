<?php

namespace App\Http\Controllers\Site;

use App\Actions\NotifyCompanyOfSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreIsoRequestRequest;
use App\Models\IsoRequest;
use App\Models\IsoStandard;
use App\Notifications\NewSubmissionReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IsoRequestController extends Controller
{
    public function create(Request $request): View
    {
        $standards = IsoStandard::query()->visible()->get();

        return view('site.iso-request', [
            'standards' => $standards,
            'selectedStandard' => $standards->firstWhere('slug', $request->query('standard')),
        ]);
    }

    public function store(StoreIsoRequestRequest $request, NotifyCompanyOfSubmission $notify): RedirectResponse
    {
        $isoRequest = new IsoRequest($request->fields());
        $isoRequest->user()->associate($request->user());
        $isoRequest->save();
        $isoRequest->load('standard');

        $notify->handle($isoRequest, new NewSubmissionReceived(
            title: __('New ISO certification request'),
            reference: $isoRequest->reference(),
            fields: [
                __('Standard') => $isoRequest->standard
                    ? "{$isoRequest->standard->code} – {$isoRequest->standard->name}"
                    : 'Not sure yet (please advise)',
                __('Organisation') => $isoRequest->company_name,
                __('Contact person') => $isoRequest->contact_name,
                __('Email') => $isoRequest->email,
                __('Phone') => $isoRequest->phone,
                __('Address') => $isoRequest->address,
                __('Industry') => $isoRequest->industry,
                __('Employees') => $isoRequest->employees,
                __('Message') => $isoRequest->message,
            ],
            replyToEmail: $isoRequest->email,
            replyToName: $isoRequest->contact_name,
        ));

        return redirect()->route('thank-you')->with('submission', [
            'type' => 'iso',
            'reference' => $isoRequest->reference(),
            'email' => $isoRequest->email,
        ]);
    }
}
