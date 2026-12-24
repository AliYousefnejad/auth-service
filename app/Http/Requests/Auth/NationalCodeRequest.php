<?php

namespace App\Http\Requests\Auth;

use App\Rules\NationalCode;
use App\Support\Digits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class NationalCodeRequest extends FormRequest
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
            'national_code' => ['bail', 'required', 'string', new NationalCode],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('national_code'))) {
            $this->merge(['national_code' => trim(Digits::toEnglish($this->input('national_code')))]);
        }
    }
}
