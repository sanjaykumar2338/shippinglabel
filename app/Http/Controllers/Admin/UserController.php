<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->with('customer')
            ->orderByDesc('created_at')
            ->paginate(20);

        $defaultMargin = (float) Setting::get('default_margin_percent', 0);

        return view('admin.users.index', compact('users', 'defaultMargin'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'is_approved' => ['nullable', 'boolean'],
            'margin_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        if ($user->role === User::ROLE_ADMIN) {
            return back()->with('status', 'Admins cannot be modified.');
        }

        $user->is_approved = (bool) ($validated['is_approved'] ?? false);
        $user->save();

        if ($user->role === User::ROLE_CUSTOMER) {
            $user->customer()->updateOrCreate(
                ['user_id' => $user->id],
                ['margin_percent' => $validated['margin_percent'] ?? Setting::get('default_margin_percent', 0)]
            );
        }

        return back()->with('status', 'User updated successfully.');
    }
}
