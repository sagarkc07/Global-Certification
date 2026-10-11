{{-- Invisible to people; bots that fill every field or submit instantly are rejected (see PublicFormRequest). --}}
<div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
    <label for="field-company_website">{{ __('Leave this field empty') }}</label>
    <input type="text" id="field-company_website" name="company_website" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="form_token" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) now()->timestamp) }}">
@error('form_token')
    <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
        {{ $message }}
    </div>
@enderror
