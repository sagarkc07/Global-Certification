@props([
    // Form field name => label, in the order they are listed.
    'fields' => [],
    'note' => __('We will use these to reply to you. Please make sure your email and phone number are correct.'),
    'sendLabel' => __('Yes, send'),
])

@php
    $id = 'confirm-'.\Illuminate\Support\Str::random(8);
    $icons = [
        'name' => 'users', 'contact_name' => 'users', 'email' => 'mail', 'phone' => 'phone',
        'company' => 'building', 'company_name' => 'building', 'address' => 'map-pin', 'quantity' => 'box',
    ];
@endphp

{{-- Without JavaScript the form submits directly and this stays hidden. --}}
<dialog class="sheet" data-confirm-dialog data-empty-text="{{ __('Not given') }}" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-note">
    <div class="rounded-t-2xl bg-white shadow-menu sm:rounded-2xl">
        <div class="flex items-start gap-3 px-4 pt-5 pb-3 sm:px-6">
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-accent-50 text-accent-600">
                <x-site.icon name="clipboard-check" class="size-5" />
            </span>
            <div>
                <h2 id="{{ $id }}-title" class="text-[17px] font-semibold">{{ __('Are these details correct?') }}</h2>
                <p id="{{ $id }}-note" class="mt-0.5 text-[13px] leading-snug text-mute">{{ $note }}</p>
            </div>
        </div>

        <dl class="mx-4 divide-y divide-black/[0.06] rounded-xl bg-paper sm:mx-6">
            @foreach ($fields as $name => $label)
                <div class="flex items-center gap-3 px-3.5 py-2.5">
                    @isset($icons[$name])
                        <x-site.icon :name="$icons[$name]" class="size-4 shrink-0 text-mute" />
                    @endisset
                    <div class="min-w-0">
                        <dt class="text-[12px] text-mute">{{ $label }}</dt>
                        <dd @class([
                            'break-words',
                            'text-[16px] font-semibold tracking-[-0.01em]' => in_array($name, ['email', 'phone'], true),
                            'text-[14px] font-medium' => ! in_array($name, ['email', 'phone'], true),
                        ]) data-confirm-value="{{ $name }}"></dd>
                    </div>
                </div>
            @endforeach
        </dl>

        <div class="flex flex-col-reverse gap-2 px-4 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:flex-row sm:justify-end sm:px-6 sm:pb-5">
            <button type="button" class="btn btn-secondary" data-confirm-edit>{{ __('Edit details') }}</button>
            <button type="button" class="btn btn-primary" data-confirm-send>{{ $sendLabel }}</button>
        </div>
    </div>
</dialog>
