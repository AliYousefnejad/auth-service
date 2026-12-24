<?php

namespace App\Http\Requests\Auth;

use App\Rules\Recaptcha;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OtpLoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['bail', 'required', 'string', 'regex:'.PhoneNumber::PATTERN],
            'g-recaptcha-response' => ['bail', 'required', 'string', new Recaptcha],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['phone.regex' => __('validation.phone')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['g-recaptcha-response' => 'captcha'];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
        }
    }
}
