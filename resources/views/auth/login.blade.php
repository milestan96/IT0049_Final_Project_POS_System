@extends('layouts.app')

@section('title', 'Staff sign in')

@section('content')
    <p class="auth-brand">POS Manager</p>
    <p class="muted">Sign in with your staff account to continue.</p>
    <section class="card auth-card">
        <h1 style="font-size:23px;margin-bottom:20px">Staff sign in</h1>
        <form class="stack" method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-weight:400">
                <input type="checkbox" name="remember" value="1" style="width:auto"> Remember me
            </label>
            <button type="submit">Sign in</button>
        </form>
    </section>
@endsection
