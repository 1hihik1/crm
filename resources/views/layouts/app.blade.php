<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'АвтоМастер') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div x-data="{ mobileNav: false }" class="min-h-screen">
            <header class="sticky top-0 z-40 border-b border-stone-200/80 bg-[#f4f6f2]/90 backdrop-blur">
                @include('layouts.navigation')
            </header>

            {{-- Мобильное меню --}}
            <div x-cloak x-show="mobileNav" class="fixed inset-0 z-50 lg:hidden">
                <div class="absolute inset-0 bg-stone-900/40 backdrop-blur-sm" @click="mobileNav = false"></div>
                <div x-show="mobileNav"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="-translate-y-4 opacity-0"
                     x-transition:enter-end="translate-y-0 opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="translate-y-0 opacity-100"
                     x-transition:leave-end="-translate-y-4 opacity-0"
                     class="relative mx-3 mt-3 max-h-[85vh] overflow-y-auto rounded-3xl bg-white p-4 shadow-2xl">
                    @include('layouts.navigation', ['mobile' => true])
                </div>
            </div>

            <main class="mx-auto w-full max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                @if (session('message'))
                    <div class="mb-5 alert-success">{{ session('message') }}</div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </body>
</html>
