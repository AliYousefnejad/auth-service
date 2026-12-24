<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRolesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('updateRoles', $this->route('user'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role_ids' => ['array', 'max:50'],
            'role_ids.*' => ['integer', 'distinct', Rule::exists(Role::class, 'id')],
        ];
    }

    /**
     * An empty list means that every role was unchecked.
     *
     * @return list<int>
     */
    public function roleIds(): array
    {
        return array_map(intval(...), array_values($this->validated('role_ids', [])));
    }
}
