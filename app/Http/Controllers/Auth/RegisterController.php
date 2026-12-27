<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        $setting = SystemSetting::query()
            ->where('key', 'allow_student_registration')
            ->value('value');

        $registrationOpen = $setting === null
            ? true
            : filter_var($setting, FILTER_VALIDATE_BOOLEAN);

        return view('auth.register', [
            'registrationOpen' => $registrationOpen,
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => UserRole::Student,
                'is_active' => true,
            ]);

            StudentProfile::query()->create([
                'user_id' => $user->id,
                'date_of_birth' => $validated['date_of_birth'],
            ]);
        });

        return redirect()
            ->route('login')
            ->with('success', 'Registrasi berhasil, silakan login menggunakan akun Anda.');
    }
}
