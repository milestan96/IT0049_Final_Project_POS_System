<form class="card form-card" method="POST" action="{{ isset($customer) ? route('customers.update', $customer) : route('customers.store') }}" novalidate>
    @csrf
    @isset($customer) @method('PUT') @endisset
    <div class="form-grid">
        <div class="field">
            <label for="full_name">Full name</label>
            <input id="full_name" name="full_name" minlength="2" maxlength="100" required autocomplete="name" value="{{ old('full_name', $customer->full_name ?? '') }}" aria-invalid="{{ $errors->has('full_name') ? 'true' : 'false' }}" @error('full_name') aria-describedby="full-name-error" @enderror>
            @error('full_name')<p id="full-name-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" maxlength="100" required pattern="[^@\s]+@[^@\s.]+(?:\.[^@\s.]+)+" autocomplete="email" value="{{ old('email', $customer->email ?? '') }}" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="phone">Phone</label>
            <input id="phone" type="tel" name="phone" minlength="10" maxlength="10" required inputmode="numeric" pattern="0[0-9]{9}" placeholder="0912345678" autocomplete="tel" value="{{ old('phone', $customer->phone ?? '') }}" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" aria-describedby="phone-help @error('phone') phone-error @enderror">
            <p id="phone-help" class="muted text-xs">10 digits starting with 0.</p>
            @error('phone')<p id="phone-error" class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="actions mt-7 border-t border-slate-200 pt-5">
        <button class="button" type="submit">{{ isset($customer) ? 'Save changes' : 'Add customer' }}</button>
        <a class="button secondary" href="{{ route('customers.index') }}">Cancel</a>
    </div>
</form>
