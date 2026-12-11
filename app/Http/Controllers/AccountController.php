<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    // Show the account settings form.
    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    // Save name, email and (optionally) a new password.
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ]);

        $emailChanged = $data['email'] !== $user->email;

        $user->name = $data['name'];
        $user->email = $data['email'];
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        // Customers must verify a changed address; staff addresses are admin-managed.
        if ($emailChanged && $user->isCustomer()) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged && $user->isCustomer()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('account.edit')->with('status', 'Your account has been updated.');
    }
}
