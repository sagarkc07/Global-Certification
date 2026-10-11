<?php

namespace App\Http\Requests\Site;

use App\Enums\EnquiryService;
use Illuminate\Validation\Rule;

class StoreEnquiryRequest extends PublicFormRequest
{
    /**
     * @return array<string, mixed>
     */
    protected function fieldRules(): array
    {
        return [
            'name' => $this->personNameRules(),
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => $this->phoneRules(required: false),
            'company' => $this->textRules(required: false),
            'service' => ['required', Rule::enum(EnquiryService::class)],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'message' => $this->textRules(min: 10, max: 3000),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('your name'),
            'service' => __('service'),
        ];
    }
}
