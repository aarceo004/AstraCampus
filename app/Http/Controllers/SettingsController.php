<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(SettingsService $settingsService): Response
    {
        return Inertia::render('Settings/Edit', [
            'settings' => $settingsService->all(),
            'gradingModes' => ['period_weighted' => 'Period weighted', 'manual_final' => 'Manual final grade'],
        ]);
    }

    public function update(Request $request, SettingsService $settingsService): RedirectResponse
    {
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:120'],
            'school_address' => ['nullable', 'string', 'max:255'],
            'school_contact_no' => ['nullable', 'string', 'max:50'],
            'school_email' => ['nullable', 'email', 'max:120'],
            'school_year_label' => ['nullable', 'string', 'max:30'],
            'enrollment_require_payment' => ['boolean'],
            'grading_mode' => ['required', Rule::in(['period_weighted', 'manual_final'])],
            'prefix_student' => ['required', 'alpha_dash', 'max:10'],
            'prefix_application' => ['required', 'alpha_dash', 'max:10'],
            'prefix_enrollment' => ['required', 'alpha_dash', 'max:10'],
            'prefix_billing' => ['required', 'alpha_dash', 'max:10'],
            'prefix_payment' => ['required', 'alpha_dash', 'max:10'],
            'report_rows_per_page' => ['required', 'integer', 'min:5', 'max:100'],
            'report_show_company_header' => ['boolean'],
        ]);

        $data['enrollment_require_payment'] = $request->boolean('enrollment_require_payment') ? '1' : '0';
        $data['report_show_company_header'] = $request->boolean('report_show_company_header') ? '1' : '0';
        foreach (['prefix_student', 'prefix_application', 'prefix_enrollment', 'prefix_billing', 'prefix_payment'] as $key) {
            $data[$key] = strtoupper((string) $data[$key]);
        }

        $settingsService->update($data);

        return redirect()->route('settings.edit')->with('success', 'School settings saved successfully.');
    }
}
