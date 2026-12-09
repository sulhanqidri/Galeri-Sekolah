<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\AccountActivationService;
use App\Support\Accounts\UsernamePolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ActivationController extends Controller
{
    public function create(): View
    {
        return view('auth.activate');
    }

    public function store(
        Request $request,
        AccountActivationService $service
    ): RedirectResponse {
        $request->merge([
            'username' => UsernamePolicy::normalize(
                (string) $request->input('username', '')
            ),
        ]);

        $validated = $request->validate([
            'token' => [
                'required',
                'string',
                'size:64',
                'regex:/\A[a-f0-9]{64}\z/',
            ],
            'username' => UsernamePolicy::rules(),
            'password' => [
                'required',
                'string',
                Password::default(),
                'confirmed',
            ],
        ]);

        $service->activate(
            $validated['token'],
            $validated['username'],
            $validated['password']
        );

        return to_route('login')->with(
            'status',
            'Aktivasi kredensial berhasil. Akun masih menunggu verifikasi identitas sekolah sebelum dapat digunakan.'
        );
    }
}
