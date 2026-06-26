<?php

namespace App\Services;

use App\Models\AppSetting;

class SettingsService
{
    public const DEFAULTS = [
        'school_name' => 'AstraCampus',
        'school_address' => '',
        'school_contact_no' => '',
        'school_email' => '',
        'school_year_label' => '',
        'enrollment_require_payment' => '0',
        'grading_mode' => 'period_weighted',
        'prefix_student' => 'STU',
        'prefix_application' => 'APP',
        'prefix_enrollment' => 'ENR',
        'prefix_billing' => 'BIL',
        'prefix_payment' => 'PAY',
        'report_rows_per_page' => '15',
        'report_show_company_header' => '1',
    ];

    public function all(): array
    {
        $settings = AppSetting::query()
            ->pluck('value', 'key')
            ->all();

        $settings = array_replace(self::DEFAULTS, $settings);
        return $settings;
    }

    public function get(string $key): string
    {
        return (string) ($this->all()[$key] ?? '');
    }

    public function bool(string $key): bool
    {
        return $this->get($key) === '1';
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    public function update(array $values): void
    {
        foreach ($values as $key => $value) {
            AppSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value],
            );
        }
    }

    public function publicSettings(): array
    {
        $settings = $this->all();

        return [
            'school_name' => $settings['school_name'],
            'school_address' => $settings['school_address'],
            'school_contact_no' => $settings['school_contact_no'],
            'school_email' => $settings['school_email'],
            'school_year_label' => $settings['school_year_label'],
            'report_show_company_header' => $settings['report_show_company_header'] === '1',
        ];
    }

    public function rowsPerPage(): int
    {
        return min(max($this->int('report_rows_per_page'), 5), 100);
    }

}
