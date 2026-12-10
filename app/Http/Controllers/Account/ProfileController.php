<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $rolesTable = config('permission.table_names.roles', 'roles');

        $roles = Schema::hasTable($rolesTable)
            ? $user->getRoleNames()
            : collect();

        return view('account.profile', compact('user', 'roles'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->fill($validated)->save();

        return to_route('profile.edit')
            ->with('status', 'Nama akun berhasil diperbarui.');
    }

    public function updatePassword(
        Request $request,
        UpdatesUserPasswords $passwords
    ): RedirectResponse {
        $passwords->update($request->user(), $request->all());

        return to_route('profile.edit')
            ->with('status', 'Password berhasil diperbarui.');
    }
}
