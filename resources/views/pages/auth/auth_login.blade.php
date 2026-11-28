@extends('layouts.auth')

@section('title', 'Log In')

@section('content')
    <form class="flex flex-1 flex-col gap-6 py-6" method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf
        <div class="grid gap-6">
            <div class="grid gap-6">
                <div class="grid gap-3">
                    <header class="min-w-0">
                        <h1 class="auth-login-title">LOG IN</h1>
                        <span class="block">Welcome to {{ config('app.name', 'CORP') }}</span>
                    </header>
                    @if(session('success'))<div class="text-sm font-medium text-green-700" role="status">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="text-sm font-medium text-red-600" role="alert">{{ session('error') }}</div>@endif
                    @if($errors->any())
                        <div id="login-errors" class="text-sm font-medium text-red-600" role="alert" tabindex="-1" data-validation-summary>
                            <span class="sr-only">Please correct the following:</span>
                            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                </div>
                <div class="grid gap-5">
                    <div class="grid gap-1">
                        <label for="username">Username:</label>
                        <input id="username" name="username" class="w-full min-w-0 rounded-lg border border-gray-400 bg-white p-3 text-base text-black outline-offset-2 focus:border-slate-600 focus:outline-2 focus:outline-slate-600 aria-invalid:border-red-600 aria-invalid:bg-red-50" placeholder="Enter your username" value="{{ old('username') }}" required autofocus autocomplete="username" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}" @error('username') aria-describedby="login-errors" @enderror>
                    </div>
                    <div class="grid gap-1">
                        <label for="password">Password:</label>
                        <input id="password" type="password" name="password" class="w-full min-w-0 rounded-lg border border-gray-400 bg-white p-3 text-base text-black outline-offset-2 focus:border-slate-600 focus:outline-2 focus:outline-slate-600 aria-invalid:border-red-600 aria-invalid:bg-red-50" placeholder="Enter your password" required autocomplete="current-password" aria-invalid="{{ $errors->has('password') || $errors->has('username') ? 'true' : 'false' }}" @if($errors->has('password')) aria-describedby="password-error" @elseif($errors->has('username')) aria-describedby="login-errors" @endif>
                        @error('password')<span id="password-error" class="text-sm text-red-700">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
            <button class="w-full cursor-pointer rounded-lg bg-slate-800 p-3 text-base text-white transition-colors hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700" type="submit">Log In</button>
        </div>
        <footer class="mt-auto text-center"><span>{{ config('app.name', 'CORP') }} &copy; {{ date('Y') }}</span></footer>
    </form>
@endsection
