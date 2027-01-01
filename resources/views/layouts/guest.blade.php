<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.head')

        <title>{{ $attributes->get('title') ? $attributes->get('title').' - ' : '' }}{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="grid min-h-screen bg-white lg:grid-cols-2">
            <main class="flex flex-col px-6 py-8 sm:px-12">
                <a href="/" class="w-fit rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                    <x-wordmark />
                </a>
                <div class="m-auto w-full max-w-sm py-10">
                    @if ($attributes->get('title'))
                        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">{{ $attributes->get('title') }}</h1>
                    @endif
                    @if ($attributes->get('subtitle'))
                        <p class="mt-1.5 text-sm text-gray-600">{{ $attributes->get('subtitle') }}</p>
                    @endif
                    <div class="mt-6">{{ $slot }}</div>
                </div>
            </main>

            <aside class="hidden bg-brand-900 p-12 text-white lg:flex lg:flex-col lg:justify-center" aria-hidden="true">
                <div class="mx-auto w-full max-w-md">
                    <p class="mb-6 text-2xl font-semibold leading-snug tracking-tight">Family and personal money, kept apart.</p>
                    <x-demo-ring />
                </div>
            </aside>
        </div>
    </body>
</html>
