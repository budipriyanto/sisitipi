@extends('layouts.dashboard')

@section('title', 'Ganti Password')

@section('dashboard-content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Ganti Password</h2>
    <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Perbarui password akun Anda</p>
</div>

@if(session('success'))
<div class="mb-4 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl flex items-center gap-3">
    <span class="w-3 h-3 bg-green-500 rounded-full shrink-0"></span>
    <p class="text-sm font-medium text-green-800 dark:text-green-200">{{ session('success') }}</p>
</div>
@endif

@if($errors->any())
<div class="mb-4 p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl">
    @foreach($errors->all() as $error)
    <p class="text-sm text-red-700 dark:text-red-300 flex items-center gap-2 {{ !$loop->first ? 'mt-1' : '' }}">
        <span class="w-1.5 h-1.5 bg-red-500 rounded-full shrink-0"></span>
        {{ $error }}
    </p>
    @endforeach
</div>
@endif

<div class="max-w-lg">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
        <form method="POST" action="{{ url('/dashboard/change-password') }}" class="p-5 space-y-4">
            @csrf

            <div>
                <label for="current_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password Saat Ini</label>
                <input type="password" name="current_password" id="current_password" required autocomplete="current-password"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>

            <div>
                <label for="new_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password Baru</label>
                <input type="password" name="new_password" id="new_password" required autocomplete="new-password"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>

            <div>
                <label for="new_password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Konfirmasi Password Baru</label>
                <input type="password" name="new_password_confirmation" id="new_password_confirmation" required autocomplete="new-password"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ url('/dashboard') }}"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">Batal</a>
                <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Simpan Password</button>
            </div>
        </form>
    </div>
</div>
@endsection
