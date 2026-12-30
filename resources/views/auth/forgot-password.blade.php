@extends('layouts.guest')
@section('title', 'Forgot Password')
@section('content')
<div class="flex min-h-screen items-center justify-center bg-[#eef1fa] p-6">
    <div class="w-full max-w-md rounded-2xl border border-indigo-100 bg-white p-8 shadow-sm">
        <div class="mb-5"><x-brand-logo :compact="true" /></div>
        <h1 class="text-xl font-bold text-[#1a1c42]">Forgot your password?</h1>
        <p class="mt-1 text-sm text-slate-500">Enter your account email and we will send a password reset link.</p>
        @if(session('success'))
            <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="r365-label">Email Address</label>
                <input type="email" name="email" required class="r365-input" placeholder="you@restaurant365.lk">
            </div>
            <button type="submit" class="r365-btn-primary w-full">Send Reset Link</button>
        </form>
        <div class="mt-5 text-center text-xs"><a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:underline">← Back to Sign In</a></div>
    </div>
</div>
@endsection
