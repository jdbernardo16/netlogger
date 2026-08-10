<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserAdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Users', [
            'users' => User::query()
                ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'callsign' => $user->callsign,
                    'email' => $user->email,
                    'location' => $user->location,
                    'group_affiliation' => $user->group_affiliation,
                    'role' => $user->role,
                    'status' => $user->status,
                    'created_at' => $user->created_at?->format('M d, Y'),
                ]),
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        $user->forceFill(['status' => User::STATUS_APPROVED])->save();

        return back();
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            abort(403);
        }

        $user->forceFill(['status' => User::STATUS_REJECTED])->save();

        return back();
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $request->validate(['role' => ['required', 'in:admin,user']]);

        if ($user->is($request->user())) {
            abort(403);
        }

        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() === 1) {
            abort(403);
        }

        $user->forceFill(['role' => $request->role])->save();

        return back();
    }
}
