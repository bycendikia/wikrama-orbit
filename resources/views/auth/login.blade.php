@extends('layouts.app')
@section('title', 'Masuk')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900">Masuk ke WIKRAMA-ORBIT</h1>
        <p class="text-sm text-slate-600 mt-2">Akun pengurus atau warga SMKS Wikrama Bogor.</p>
    </div>

    <form method="POST" action="/login" class="space-y-5">
        @csrf

        <div>
            <label class="form-label" for="username">Username</label>
            <input type="text" id="username" name="username"
                   value="{{ old('username') }}"
                   placeholder="Username akun"
                   class="form-input @error('username') border-red-400 @enderror"
                   autocomplete="username"
                   required>
            @error('username')
                <p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="form-label" for="password">Password</label>
            <div class="relative">
                <input type="password" id="password" name="password"
                       placeholder="Password"
                       class="form-input pr-12 @error('password') border-red-400 @enderror"
                       autocomplete="current-password"
                       required>
                <button type="button"
                        onclick="togglePwd('password')"
                        aria-label="Tampilkan atau sembunyikan password"
                        class="absolute right-0 top-0 min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </button>
            </div>
            @error('password')
                <p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="w-full btn-primary">
            Masuk
        </button>
    </form>

    <div class="mt-8 pt-6 border-t border-slate-200 text-sm text-slate-600">
        Belum punya akun? <a href="/register" class="font-semibold text-[#00175c] underline">Daftar di sini</a>
    </div>

    <div class="mt-8 pt-6 border-t border-slate-200 text-xs text-slate-500 space-y-1">
        <p class="font-semibold text-slate-700">Akun demo:</p>
        <p>Pembina: <code>rizal</code> / <code>password123</code></p>
        <p>Pengurus: <code>ketua1</code> / <code>password123</code></p>
    </div>
</div>
@endsection

@push('scripts')
<script>
function togglePwd(id) {
    const input = document.getElementById(id);
    if (input) input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
@endpush
