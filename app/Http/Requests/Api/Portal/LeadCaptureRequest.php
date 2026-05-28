<?php

namespace App\Http\Requests\Api\Portal;

use Illuminate\Foundation\Http\FormRequest;

class LeadCaptureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name'   => 'nullable|string|max:80',
            'last_name'    => 'nullable|string|max:80',
            'email'        => 'required_without:phone|nullable|email|max:255',
            'phone'        => 'required_without:email|nullable|string|max:40',
            'country_code' => 'required|string|size:2',
            'utm_source'   => 'nullable|string|max:120',
            'utm_medium'   => 'nullable|string|max:120',
            'utm_campaign' => 'nullable|string|max:120',
            'utm_content'  => 'nullable|string|max:120',
            'utm_term'     => 'nullable|string|max:120',
            'referrer'     => 'nullable|string|max:2048',
            'landing_page' => 'nullable|string|max:2048',
            'cookie_id'    => 'nullable|string|max:120',
            'partner_click_id' => 'nullable|string|max:120',
        ];
    }
}
