<?php

namespace App\Http\Requests\Site;

class StoreOrderRequest extends PublicFormRequest
{
    /**
     * @return array<string, mixed>
     */
    protected function fieldRules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'name' => $this->personNameRules(),
            'company' => $this->textRules(required: false),
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => $this->phoneRules(),
            'address' => $this->textRules(min: 5),
            'notes' => $this->textRules(required: false, max: 2000),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'quantity.integer' => __('Please enter how many you need as a whole number, e.g. 1.'),
            'quantity.min' => __('Please order at least 1.'),
            'quantity.max' => __('You can order up to 100 at a time. For more, mention it in the notes or call us.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('your name'),
            'address' => __('delivery or office address'),
        ];
    }
}
