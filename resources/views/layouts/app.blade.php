@props(['title' => 'SambungKarya'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Fav-icon.png') }}">
    <title>{{ $title }} · {{ config('app.name', 'SambungKarya') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream-50 text-forest-900 antialiased">
    <x-flash/>
    @include('layouts.navigation')

    @isset($header)
        <header class="border-b border-line bg-white">
            <div class="content-shell px-4 py-6 sm:px-6 lg:px-8">{{ $header }}</div>
        </header>
    @endisset

    <main class="content-shell py-8">{{ $slot }}</main>
</body>
</html>
