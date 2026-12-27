<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingService $settings
    ) {}

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => $this->settings->all(),
        ]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $payload = [
            'academy_name' => $validated['academy_name'],
            'academy_tagline' => $validated['academy_tagline'],
            'academy_description' => $validated['academy_description'] ?? '',
            'academy_address' => $validated['academy_address'] ?? '',
            'academy_email' => $validated['academy_email'] ?? '',
            'academy_phone' => $validated['academy_phone'] ?? '',
            'academy_hours' => $validated['academy_hours'] ?? '',
            'active_period' => $validated['active_period'],
            'allow_teacher_grading' => (bool) $validated['allow_teacher_grading'],
            'allow_student_registration' => (bool) $validated['allow_student_registration'],
        ];

        if ($request->hasFile('academy_logo')) {
            $oldLogo = $this->settings->get('academy_logo');
            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }

            $payload['academy_logo'] = $request->file('academy_logo')->store('logos', 'public');
        }

        $this->settings->update($payload, $request->user());

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}
