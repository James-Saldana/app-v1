<?php

namespace App\Http\Requests;

use Kite\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function rules()
    {
        return [
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:150',
            'message' => 'required|string|min:10|max:2000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'message.min' => 'Please write at least :min characters so we can help.',
            'email.email' => 'Please enter a valid email address so we can reply.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes()
    {
        return [
            'name' => 'full name',
            'email' => 'email address',
        ];
    }
}
