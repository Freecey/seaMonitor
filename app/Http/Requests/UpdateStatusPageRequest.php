<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('status_page'));
    }

    public function rules(): array
    {
        $statusPage = $this->route('status_page');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9\-]+$/', Rule::unique('status_pages', 'slug')->ignore($statusPage->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['nullable', 'boolean'],
            'history_minutes' => ['nullable', 'integer', Rule::in(array_keys(\App\Models\StatusPage::historyMinutesOptions()))],
            'history_bars' => ['nullable', 'integer', Rule::in(array_keys(\App\Models\StatusPage::historyBarsOptions()))],
            'monitor_ids' => ['nullable', 'array'],
            'monitor_ids.*' => ['integer', Rule::exists('monitors', 'id')],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', Rule::exists('monitor_groups', 'id')->where('user_id', $this->user()->id)],
            'public_options' => ['nullable', 'array'],
            'public_options.theme' => ['nullable', 'string', Rule::in(['light', 'dark', 'auto'])],
            'public_options.primary_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'public_options.hide_branding' => ['nullable', 'boolean'],
            'public_options.logo_url' => ['nullable', 'string', 'url', 'max:500'],
            'public_options.template' => ['nullable', 'string', Rule::in(array_keys(\App\Models\StatusPage::publicTemplateOptions()))],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('monitor_ids') && is_string($this->monitor_ids)) {
            $this->merge(['monitor_ids' => array_filter(array_map('intval', (array) $this->monitor_ids))]);
        }
    }
}
