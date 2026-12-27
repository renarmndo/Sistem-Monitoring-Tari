<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilePasswordRequest;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->load(['studentProfile', 'teacherProfile']);

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($request, $user, $validated): void {
            $userData = [
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
            ];

            if ($request->hasFile('avatar')) {
                if ($user->avatar_path) {
                    Storage::disk('public')->delete($user->avatar_path);
                }

                $userData['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
            }

            $user->update($userData);

            if ($user->isStudent()) {
                $user->studentProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'date_of_birth' => $validated['date_of_birth'],
                        'address' => $validated['address'] ?? null,
                    ]
                );
            }

            if ($user->isTeacher()) {
                $user->teacherProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'specialization' => $validated['specialization'] ?? null,
                        'bio' => $validated['bio'] ?? null,
                    ]
                );
            }
        });

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function updatePassword(ProfilePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated()['password'],
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Password akun berhasil diubah.');
    }
}
