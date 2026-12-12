@extends('layouts.public')
@section('title', 'Admin sign in')
@section('panel-text', 'Events, registrations and confirmations — all in one place.')
@section('content')
    <h1 class="text-4xl font-extrabold tracking-tight text-gray-900">Welcome back</h1>
    <p class="mt-2 text-gray-500">Admin sign in — please enter your details</p>
    @if($errors->any())
        <div class="mt-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif
    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" id="loginForm">
        @csrf
        <div>
            <label for="login" class="mb-1.5 block text-sm font-medium text-gray-800">Email or phone</label>
            <input id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                   class="block w-full rounded-md border px-3.5 py-3 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100 {{ $errors->has('login') ? 'border-red-400' : 'border-gray-300' }}">
        </div>
        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-gray-800">Password</label>
            <div class="relative">
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="block w-full rounded-md border border-gray-300 px-3.5 py-3 pr-11 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100">
                <button type="button" id="togglePw" aria-label="Show password" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-400 hover:text-gray-600"><i class="fas fa-eye"></i></button>
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-gray-300 text-brand-600"> Keep me signed in</label>
        <button type="submit" class="flex w-full items-center justify-center rounded-md bg-brand-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-300 disabled:opacity-70">Sign in</button>
        <a href="{{ route('home') }}" class="flex w-full items-center justify-center gap-2 rounded-md border border-gray-300 px-4 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50"><i class="fas fa-calendar-check text-brand-600"></i> Go to the registration page</a>
    </form>
    <p class="mt-8 text-center text-sm text-gray-500">No account yet? Ask an administrator to create one for you.</p>
    <script>
        document.getElementById('togglePw').addEventListener('click', function () {
            var i = document.getElementById('password'), show = i.type === 'password';
            i.type = show ? 'text' : 'password';
            this.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
        document.getElementById('loginForm').addEventListener('submit', function () {
            var b = this.querySelector('button[type=submit]');
            b.disabled = true;
            b.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Please wait…';
        });
    </script>
@endsection
