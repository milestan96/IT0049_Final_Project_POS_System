<form class="card" method="POST" enctype="multipart/form-data" action="{{ isset($staff) ? route('staff.update', $staff) : route('staff.store') }}">
    @csrf
    @isset($staff) @method('PUT') @endisset
    <div class="form-grid">
        <div class="field">
            <label for="full_name">Full name</label>
            <input id="full_name" name="full_name" maxlength="100" required value="{{ old('full_name', $staff->full_name ?? '') }}">
        </div>
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" maxlength="50" required autocomplete="username" value="{{ old('username', $staff->username ?? '') }}">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" maxlength="255" required value="{{ old('email', $staff->email ?? '') }}">
        </div>
        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role" required>
                <option value="cashier" @selected(old('role', $staff->role ?? 'cashier') === 'cashier')>Cashier</option>
                <option value="admin" @selected(old('role', $staff->role ?? '') === 'admin')>Administrator</option>
            </select>
        </div>
        <div class="field">
            <label for="password">Password {{ isset($staff) ? '(leave blank to keep current)' : '(at least 8 characters)' }}</label>
            <input id="password" type="password" name="password" {{ isset($staff) ? '' : 'required' }} minlength="8" autocomplete="new-password">
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" {{ isset($staff) ? '' : 'required' }} minlength="8" autocomplete="new-password">
        </div>
        <div class="field">
            <label for="avatar">Avatar (JPEG, PNG, or WebP; max 2 MB)</label>
            <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
            @if(isset($staff) && $staff->avatar)
                <img class="thumb" src="{{ \Illuminate\Support\Facades\Storage::url($staff->avatar) }}" alt="{{ $staff->full_name }}">
            @endif
        </div>
    </div>
    <div class="actions" style="margin-top:20px">
        <button type="submit">{{ isset($staff) ? 'Save changes' : 'Create staff account' }}</button>
        <a class="button secondary" href="{{ route('staff.index') }}">Cancel</a>
    </div>
</form>
