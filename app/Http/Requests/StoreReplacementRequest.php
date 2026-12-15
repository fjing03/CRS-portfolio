<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Input rules for submitting a replacement request. Page components validate the
 * payload with these rules; state and ownership checks live in the submit action.
 */
final class StoreReplacementRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'class_session_id' => ['required', 'integer', 'exists:class_sessions,id'],
            'week_number' => ['required', 'integer', 'min:1', 'max:14'],
            'replacement_time_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
