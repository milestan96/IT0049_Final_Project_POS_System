<form class="card form-card" method="POST" enctype="multipart/form-data" action="{{ isset($staff) ? route('staff.update', $staff) : route('staff.store') }}" novalidate>
    @csrf
    @isset($staff) @method('PUT') @endisset
    <div class="form-grid">
        <div class="field">
            <label for="full_name">Full name</label>
            <input id="full_name" name="full_name" minlength="2" maxlength="100" required autocomplete="name" value="{{ old('full_name', $staff->full_name ?? '') }}" aria-invalid="{{ $errors->has('full_name') ? 'true' : 'false' }}" @error('full_name') aria-describedby="full-name-error" @enderror>
            @error('full_name')<p id="full-name-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" minlength="2" maxlength="50" required autocomplete="username" value="{{ old('username', $staff->username ?? '') }}" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}" @error('username') aria-describedby="username-error" @enderror>
            @error('username')<p id="username-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="role">Role</label>
            @isset($staff)
                <input id="role" name="role" value="{{ $staff->role }}" readonly required aria-invalid="{{ $errors->has('role') ? 'true' : 'false' }}" @error('role') aria-describedby="role-error" @enderror>
            @else
                <select id="role" name="role" required aria-invalid="{{ $errors->has('role') ? 'true' : 'false' }}" @error('role') aria-describedby="role-error" @enderror>
                    <option value="{{ \App\Models\User::ROLE_USER }}" @selected(old('role', \App\Models\User::ROLE_USER) === \App\Models\User::ROLE_USER)>User</option>
                    <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected(old('role') === \App\Models\User::ROLE_ADMIN)>Admin</option>
                </select>
            @endisset
            @error('role')<p id="role-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" {{ isset($staff) ? '' : 'required' }} minlength="8" autocomplete="new-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-help @error('password') password-error @enderror">
            <p id="password-help" class="muted text-xs">{{ isset($staff) ? 'Leave blank to keep the current password.' : 'Use at least 8 characters.' }}</p>
            @error('password')<p id="password-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" {{ isset($staff) ? '' : 'required' }} minlength="8" autocomplete="new-password" aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" @error('password_confirmation') aria-describedby="password-confirmation-error" @enderror>
            @error('password_confirmation')<p id="password-confirmation-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="profile" class="sm:self-start sm:pt-2">Avatar <span class="font-normal text-slate-500">(optional)</span></label>
            <div class="grid min-w-0 gap-1">
                <input id="profile" type="file" name="profile" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-image-input data-image-target="staff-profile-preview" aria-invalid="{{ $errors->has('profile') ? 'true' : 'false' }}" aria-describedby="profile-help @error('profile') profile-error @enderror">
                <p id="profile-help" class="muted text-xs">JPEG or PNG. Maximum size: 2 MB.</p>
                @error('profile')<p id="profile-error" class="field-error">{{ $message }}</p>@enderror
                <img id="staff-profile-preview" class="mt-2 size-24 rounded-md border border-slate-600 object-cover" @if(isset($staff) && $staff->profile) src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($staff->profile) }}" @else hidden @endif alt="Staff avatar preview">
            </div>
        </div>
    </div>
    <div class="actions mt-7 border-t border-slate-200 pt-5">
        <button class="button" type="submit">{{ isset($staff) ? 'Save changes' : 'Add user' }}</button>
        <a class="button secondary" href="{{ route('staff.index') }}">Cancel</a>
    </div>
</form>
