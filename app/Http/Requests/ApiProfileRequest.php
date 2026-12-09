<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApiProfileRequest extends FormRequest
{
    public function rules(): array
    {
        $email = Rule::unique('users', 'email');

        if ($this->isMethod('PUT')) {
            $email->ignore($this->user()->id);
        }

        $rules = [
            'fio' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email', 'min:4', 'max:50', $email],
            'birthday' => ['required', 'date_format:Y-m-d'],
            'gender_id' => ['required', 'integer', 'exists:genders,id'],
        ];

        if ($this->isMethod('POST')) {
            $rules['password'] = ['required', 'string', 'min:6', 'max:65536'];
        }

        return $rules;
    }
}
