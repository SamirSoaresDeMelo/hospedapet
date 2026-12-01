<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A problem reported by anyone, signed in or not, through the footer link.
 */
class ReportProblemRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(__('pages.report.categories')))],
            'page' => ['nullable', 'string', 'max:255'],
            'feedback' => ['required', 'string', 'min:10', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category' => mb_strtolower(__('pages.report.category')),
            'feedback' => 'relato',
        ];
    }

    /**
     * What goes along with the report, for the team to follow it up.
     *
     * @return array{category: string, page: string|null, email: string|null, user_id: int|null, user_agent: string|null}
     */
    public function informedData(): array
    {
        return [
            'category' => $this->validated('category'),
            'page' => $this->validated('page'),
            'email' => $this->validated('email'),
            'user_id' => $this->user()?->id,
            'user_agent' => $this->userAgent(),
        ];
    }
}
