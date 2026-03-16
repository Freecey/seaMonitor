<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\StatusPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStatusPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9\-]+$/', Rule::unique('status_pages', 'slug')],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['nullable', 'boolean'],
            'history_minutes' => ['nullable', 'integer', Rule::in(array_keys(StatusPage::historyMinutesOptions()))],
            'history_bars' => ['nullable', 'integer', Rule::in(array_keys(StatusPage::historyBarsOptions()))],
            'monitor_ids' => ['nullable', 'array'],
            'monitor_ids.*' => ['integer', Rule::exists('monitors', 'id')],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', Rule::exists('monitor_groups', 'id')->where('user_id', $this->user()->id)],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('monitor_ids') && is_string($this->monitor_ids)) {
            $this->merge(['monitor_ids' => array_filter(array_map('intval', (array) $this->monitor_ids))]);
        }
    }
}
