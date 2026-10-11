<?php

namespace App\Http\Requests\Site;

use App\Models\IsoRequest;
use Illuminate\Validation\Rule;

class StoreIsoRequestRequest extends PublicFormRequest
{
    /**
     * @return array<string, mixed>
     */
    protected function fieldRules(): array
    {
        return [
            'iso_standard_id' => ['nullable', 'integer', Rule::exists('iso_standards', 'id')->where('is_active', true)],
            'company_name' => $this->textRules(),
            'contact_name' => $this->personNameRules(),
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => $this->phoneRules(),
            'address' => $this->textRules(required: false, min: 5),
            'industry' => $this->textRules(required: false, max: 100),
            'employees' => ['nullable', Rule::in(IsoRequest::EMPLOYEE_RANGES)],
            'message' => $this->textRules(required: false, max: 3000),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'iso_standard_id' => __('ISO standard'),
            'company_name' => __('organisation name'),
            'contact_name' => __('your name'),
            'employees' => __('number of employees'),
        ];
    }
}
