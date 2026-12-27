<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(SettingService $settings): View
    {
        return view('auth.register', [
            'registrationOpen' => $settings->bool('allow_student_registration', true),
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
