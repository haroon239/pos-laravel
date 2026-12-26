<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
        <header class="bg-white border-b border-gray-200">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between">
                <a href="{{ url('/categories') }}" class="text-lg font-semibold text-indigo-600">
                    POS System
                </a>
                <nav class="flex items-center gap-4 text-sm font-medium text-gray-600">
                    <a href="{{ url('/categories') }}" class="{{ request()->is('categories') ? 'text-indigo-600 font-semibold' : 'hover:text-indigo-600' }}">Categories</a>
                    <a href="{{ url('/products') }}" class="{{ request()->is('products') ? 'text-indigo-600 font-semibold' : 'hover:text-indigo-600' }}">Products</a>
                    <a href="{{ url('/customers') }}" class="{{ request()->is('customers') ? 'text-indigo-600 font-semibold' : 'hover:text-indigo-600' }}">Customers</a>
                    <a href="{{ url('/sales') }}" class="{{ request()->is('sales') ? 'text-indigo-600 font-semibold' : 'hover:text-indigo-600' }}">Sales</a>
                    <span class="h-5 w-px bg-gray-200"></span>
                    <livewire:sync-status />
                </nav>
            </div>
        </header>

        <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
            {{ $slot }}
        </main>

        @livewireScripts
    </body>
</html>
