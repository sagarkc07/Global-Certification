<?php

namespace App\Http\Requests\Site;

class StoreContactMessageRequest extends PublicFormRequest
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
            'subject' => $this->textRules(max: 150),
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
        ];
    }
}
