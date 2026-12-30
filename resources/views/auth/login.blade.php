@extends('layouts.guest')
@section('title', 'Sign In')
@section('content')
<div class="relative flex min-h-screen w-full items-center justify-center overflow-hidden bg-slate-950 px-4 py-8 sm:px-6">
    {{-- Same Full-Screen Background Image (no blue filter) --}}
    <img src="/images/hero-restaurant.jpg" alt="Restaurant365 dining"
         class="fixed inset-0 h-full w-full object-cover">

    {{-- Centered Floating Split Card (Urbee-inspired layout) --}}
    <div class="relative z-10 grid w-full max-w-4xl overflow-hidden rounded-xl bg-white shadow-[0_25px_70px_rgba(0,0,0,0.45)] md:grid-cols-12">
        {{-- Left Panel: Crisp White Sign-In Form --}}
        <div class="flex flex-col justify-center bg-white px-7 py-10 sm:px-10 md:col-span-5">
            <div class="mb-7">
                <x-brand-logo :compact="true" />
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Welcome Back</h1>
            <p class="mt-1 text-xs text-slate-400">Sign in with your email address and password.</p>

            @if(session('success'))
                <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" autocomplete="off" class="mt-6 space-y-4"
                  x-data="{ email: '{{ old('email', '') }}', password: '', showPassword: false, get validEmail() { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email); } }">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-[11px] font-medium text-slate-500">Email Address</label>
                    <div class="relative">
                        <input id="email" name="email" type="email" x-model="email" required autofocus autocomplete="off"
                               class="w-full rounded-md border border-slate-200/80 bg-[#f4f6fa] px-3.5 py-2.5 pr-9 text-sm text-slate-800 placeholder-slate-400 transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
                               placeholder="you@restaurant365.lk">
                        <span x-show="validEmail" x-cloak
                              class="pointer-events-none absolute right-2.5 top-1/2 flex h-5 w-5 -translate-y-1/2 items-center justify-center rounded-full bg-emerald-500 text-[11px] font-bold text-white">
                            ✓
                        </span>
                    </div>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-[11px] font-medium text-slate-500">Password</label>
                    <div class="relative">
                        <input id="password" name="password" :type="showPassword ? 'text' : 'password'" x-model="password" required autocomplete="new-password"
                               class="w-full rounded-md border border-slate-200/80 bg-[#f4f6fa] px-3.5 py-2.5 pr-10 text-sm text-slate-800 placeholder-slate-400 transition focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
                               placeholder="••••••••••">
                        <button type="button" @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                :title="showPassword ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-md text-base transition hover:bg-indigo-50"
                                x-text="showPassword ? '🙈' : '👁️'"></button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" name="remember" class="h-4 w-4 rounded-full border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Remember me
                    </label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-slate-400 transition hover:text-indigo-600 hover:underline">
                        Forgot Password?
                    </a>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="inline-flex min-w-[140px] items-center justify-center gap-2 rounded-md bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-700 hover:to-violet-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                        Sign In
                    </button>
                </div>

                @if(app()->environment('local'))
                    @php
                        $quickUsers = \App\Models\User::with('role')->where('is_active', true)->orderBy('id')->limit(6)->get();
                    @endphp
                    @if($quickUsers->isNotEmpty())
                        <div class="mt-3 rounded-lg border border-indigo-100 bg-indigo-50/40 p-2.5">
                            <div class="mb-1.5 text-[9px] font-bold uppercase tracking-wider text-indigo-600">Quick Fill</div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($quickUsers as $qu)
                                    <button type="button" @click="email = '{{ $qu->email }}'; password = ''"
                                            class="rounded border border-indigo-200 bg-white px-2 py-0.5 text-[11px] font-medium text-slate-700 transition hover:border-indigo-500 hover:text-indigo-700">
                                        {{ $qu->role?->name ?? $qu->name }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            </form>

            <div class="mt-6 text-xs text-slate-400">
                Customer ordering?
                <a href="{{ route('online.menu') }}" class="font-semibold text-indigo-600 hover:underline">Open Digital Menu</a>
            </div>
        </div>

        {{-- Right Panel: Bright Light-Theme Restaurant & POS Photo --}}
        <div class="relative hidden min-h-[480px] overflow-hidden bg-slate-100 md:col-span-7 md:block">
            <img src="/images/login-card-light.jpg?v=2" alt="Modern Restaurant365 dining & POS counter"
                 class="h-full w-full object-cover">
        </div>
    </div>
</div>
@endsection
