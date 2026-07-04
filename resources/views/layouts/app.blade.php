<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2563eb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="PantauLamtim">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/images/logo-lamtim.png">
    <title>@yield('title', 'Pantau Lampung Timur') - Pantau Lampung Timur</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="font-sans antialiased @yield('bodyClass', 'bg-gray-100 dark:bg-gray-900 text-gray-900 dark:text-gray-100')">
    @yield('content')
    @stack('scripts')
</body>
</html>
