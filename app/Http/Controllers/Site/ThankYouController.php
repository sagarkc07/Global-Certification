<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThankYouController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $submission = $request->session()->get('submission');

        if (! is_array($submission) || ! isset($submission['type'], $submission['reference'])) {
            return redirect()->route('home');
        }

        return view('site.thank-you', [
            'type' => (string) $submission['type'],
            'reference' => (string) $submission['reference'],
            'email' => (string) ($submission['email'] ?? ''),
        ]);
    }
}
