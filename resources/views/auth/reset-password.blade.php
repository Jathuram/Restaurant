@extends('layouts.guest')
@section('title', 'Reset Password')
@section('content')
<div class="flex min-h-screen items-center justify-center bg-slate-100 p-6">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-xl font-bold text-slate-900">Reset Password</h1>
        @if($errors->any())
            <div class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div><label class="r365-label">Email</label><input type="email" name="email" value="{{ old('email', $email) }}" required class="r365-input"></div>
            <div><label class="r365-label">New Password</label><input type="password" name="password" required class="r365-input"></div>
            <div><label class="r365-label">Confirm Password</label><input type="password" name="password_confirmation" required class="r365-input"></div>
            <button type="submit" class="r365-btn-primary w-full">Update Password</button>
        </form>
    </div>
</div>
@endsection
