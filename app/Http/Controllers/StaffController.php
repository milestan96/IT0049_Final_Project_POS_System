<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        $staff = User::query()->orderBy('full_name')->paginate(10);

        return view('pages.main.users', compact('staff'));
    }

    public function create(): View
    {
        return view('pages.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        if ($request->hasFile('profile')) {
            $validated['profile'] = $request->file('profile')->store('avatars', 'public');
        }

        User::create($validated);

        return redirect()->route('staff.index')->with('success', 'Staff account created.');
    }

    public function edit(User $staff): View
    {
        return view('pages.users.edit', compact('staff'));
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $validated = $request->validate($this->rules($staff));

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($request->hasFile('profile')) {
            if ($staff->profile) {
                Storage::disk('public')->delete($staff->profile);
            }

            $validated['profile'] = $request->file('profile')->store('avatars', 'public');
        }

        $staff->update($validated);

        return redirect()->route('staff.index')->with('success', 'Staff account updated.');
    }

    public function destroy(User $staff): RedirectResponse
    {
        if ($staff->is(auth()->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($staff->sales()->exists()) {
            return back()->with('error', 'This staff member has sales history and cannot be deleted.');
        }

        $staff->delete();

        if ($staff->profile) {
            Storage::disk('public')->delete($staff->profile);
        }

        return redirect()->route('staff.index')->with('success', 'Staff account deleted.');
    }

    private function rules(?User $staff = null): array
    {
        return [
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($staff)],
            'full_name' => ['required', 'string', 'max:100'],
            'password' => [$staff ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'profile' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ];
    }
}
