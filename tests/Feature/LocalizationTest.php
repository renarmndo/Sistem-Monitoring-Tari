<?php

use Illuminate\Support\Facades\Validator;

it('uses Indonesian locale and Jakarta timezone', function () {
    expect(config('app.name'))->toBe('Akademi Tari')
        ->and(config('app.locale'))->toBe('id')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta');
});

it('returns validation and auth messages in Indonesian', function () {
    $validator = Validator::make(
        ['email' => 'bukan-email', 'date_of_birth' => '', 'start_time' => ''],
        ['email' => ['required', 'email'], 'date_of_birth' => ['required', 'date'], 'start_time' => ['required']]
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('email'))->toBe('email harus berupa alamat email yang valid.')
        ->and($validator->errors()->first('date_of_birth'))->toBe('tanggal lahir wajib diisi.')
        ->and($validator->errors()->first('start_time'))->toBe('jam mulai wajib diisi.')
        ->and(__('auth.failed'))->toBe('Email atau password tidak sesuai.');
});
