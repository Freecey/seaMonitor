<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMonitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('monitor'));
    }

    public function rules(): array
    {
        $type = $this->input('type', $this->route('monitor')->type ?? 'http');
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(['http', 'keyword', 'ping', 'port'])],
            'target' => ['required', 'string', 'max:2048'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'interval_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'retries' => ['nullable', 'integer', 'min:0', 'max:10'],
            'retry_interval_seconds' => ['nullable', 'integer', 'min:10', 'max:600'],
            'timeout_seconds' => ['nullable', 'integer', 'min:5', 'max:120'],
            'expected_status_code' => ['nullable', 'integer', 'min:100', 'max:599'],
            'expected_keyword' => ['nullable', 'string', 'max:500'],
            'notify_on_down' => ['nullable', 'boolean'],
            'notify_on_recovery' => ['nullable', 'boolean'],
            'webhook_url' => ['nullable', 'string', 'url', 'max:2048'],
            'webhook_type' => ['nullable', 'string', Rule::in(['generic', 'slack', 'discord'])],
            'notify_cert_expiry' => ['nullable', 'boolean'],
            'cert_expiry_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'ignore_ssl_errors' => ['nullable', 'boolean'],
            'monitor_group_id' => ['nullable', 'integer', Rule::exists('monitor_groups', 'id')->where('user_id', $this->user()->id)],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', Rule::exists('tags', 'id')->where('user_id', $this->user()->id)],
        ];
        if (in_array($type, ['http', 'keyword'], true)) {
            $rules['target'][] = 'url';
        }
        if ($type === 'port') {
            $rules['port'] = ['required', 'integer', 'min:1', 'max:65535'];
        }
        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $type = $this->input('type', $this->route('monitor')->type ?? 'http');
        if (in_array($type, ['http', 'keyword'], true) && $this->has('target') && ! str_starts_with((string) $this->target, 'http')) {
            $this->merge(['target' => 'https://' . $this->target]);
        }
    }
}
