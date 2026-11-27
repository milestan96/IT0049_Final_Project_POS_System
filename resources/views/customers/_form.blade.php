<form class="card" method="POST" action="{{ isset($customer) ? route('customers.update', $customer) : route('customers.store') }}">
    @csrf
    @isset($customer) @method('PUT') @endisset
    <div class="form-grid">
        <div class="field">
            <label for="full_name">Full name</label>
            <input id="full_name" name="full_name" maxlength="100" required value="{{ old('full_name', $customer->full_name ?? '') }}">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" maxlength="100" required value="{{ old('email', $customer->email ?? '') }}">
        </div>
        <div class="field">
            <label for="phone">Phone (optional)</label>
            <input id="phone" name="phone" maxlength="20" value="{{ old('phone', $customer->phone ?? '') }}">
        </div>
    </div>
    <div class="actions" style="margin-top:20px">
        <button type="submit">{{ isset($customer) ? 'Save changes' : 'Add customer' }}</button>
        <a class="button secondary" href="{{ route('customers.index') }}">Cancel</a>
    </div>
</form>
