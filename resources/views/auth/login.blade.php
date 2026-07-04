@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="min-h-screen flex items-center justify-center">
    <div class="w-full max-w-sm bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-8">
        <div class="text-center mb-6">
            <img src="{{ asset('images/logo-lamtim.png') }}" alt="Pantau Lampung Timur" class="h-12 mx-auto">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white mt-2">Pantau Lampung Timur</h1>
        </div>
        <form method="POST" action="{{ url('/login') }}">
            @csrf
            <div class="space-y-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                        class="mt-1 block w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Password</label>
                    <input type="password" name="password" id="password" required
                        class="mt-1 block w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    @error('password') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Security Check</label>
                    <div class="flex items-center gap-3">
                        <img id="captcha-img" src="" alt="Captcha"
                            class="rounded-lg border border-gray-300 dark:border-gray-600" style="width:180px;height:50px">
                        <button type="button" id="captcha-reload"
                            class="text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-400 shrink-0" title="Reload captcha">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="captcha_token" id="captcha_token" value="">
                    <input type="text" name="captcha_answer" id="captcha_answer" required placeholder="Enter result"
                        class="mt-2 block w-full rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        autocomplete="off">
                    @error('captcha') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-center">
                    <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 dark:border-gray-600">
                        Remember me
                    </label>
                </div>
                <button type="submit"
                    class="w-full bg-blue-600 text-white rounded-lg px-4 py-2 text-sm font-medium hover:bg-blue-700">
                    Login
                </button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
function loadCaptcha() {
    fetch('/captcha?t=' + Date.now())
        .then(function(r) {
            var token = r.headers.get('X-Captcha-Token');
            document.getElementById('captcha_token').value = token || '';
            return r.blob();
        })
        .then(function(blob) {
            var url = URL.createObjectURL(blob);
            var img = document.getElementById('captcha-img');
            img.src = url;
        });
}
document.getElementById('captcha-reload').addEventListener('click', function(e) {
    e.preventDefault();
    loadCaptcha();
});
document.addEventListener('DOMContentLoaded', loadCaptcha);
</script>
@endpush
@endsection
