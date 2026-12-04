<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f4c81">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="DMS">
    <meta name="application-name" content="DMS">
    <meta name="format-detection" content="telephone=no">

    <title>@yield('title', config('app.name', 'DMS'))</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('icons/icon-512.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <x-vite-assets />
    <link rel="stylesheet" href="{{ asset('css/pwa-mobile.css') }}?v=20261204c">
    <link rel="stylesheet" href="{{ asset('css/phone-directory.css') }}?v=20261116c">
    <style>
        input.uppercase, textarea.uppercase { text-transform: uppercase; }
        /* Cap runaway SVGs without forcing every icon/chevron to the same size */
        .dms-sidebar svg,
        header svg,
        button svg,
        a svg {
            max-width: 1.5rem;
            max-height: 1.5rem;
            flex-shrink: 0;
        }
        .dms-sidebar {
            font-size: 13px;
        }
        .dms-sidebar .sidebar-section-item > div > button {
            min-height: 2rem;
        }
        .dms-sidebar .sidebar-chevron {
            width: 0.875rem !important;
            height: 0.875rem !important;
            max-width: 0.875rem !important;
            max-height: 0.875rem !important;
        }
        .dms-sidebar .sidebar-section-icon {
            width: 1rem !important;
            height: 1rem !important;
            max-width: 1rem !important;
            max-height: 1rem !important;
        }
        .dms-sidebar .sidebar-item-icon {
            width: 1.15rem !important;
            height: 1.15rem !important;
            max-width: 1.15rem !important;
            max-height: 1.15rem !important;
        }
    </style>
    @stack('styles')
    @livewireStyles
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-900 overflow-hidden dms-pwa">
    <div
        x-data="{
            sidebarOpen: false,
            // Keep DMS sidebar expanded when Accounting Books aside opens (secondary panel).
            sidebarCollapsed: {{ books_show_aside() ? 'false' : 'localStorage.getItem(\'dmsSidebarCollapsed\') === \'true\'' }},
            sidebarAnimate: false,
            booksAsideCollapsed: false,
            hasBooksAside: {{ books_show_aside() ? 'true' : 'false' }},
            installPrompt: null,
            showInstall: false,
            tooltipText: '',
            tooltipTop: 0,
            tooltipLeft: 0,
            tooltipVisible: false,
            showTooltip(el, text) {
                if (!this.sidebarCollapsed || !text) return;
                const rect = el.getBoundingClientRect();
                this.tooltipText = text;
                this.tooltipTop = rect.top + (rect.height / 2);
                this.tooltipLeft = rect.right + 12;
                this.tooltipVisible = true;
            },
            hideTooltip() {
                this.tooltipVisible = false;
            },
            toggleCollapsed() {
                this.sidebarAnimate = true;
                this.booksAsideCollapsed = false;
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('dmsSidebarCollapsed', this.sidebarCollapsed ? 'true' : 'false');
            },
            init() {
                this.booksAsideCollapsed = false;
                if (this.hasBooksAside) {
                    // Primary nav stays labeled; books-aside is the secondary panel.
                    this.sidebarCollapsed = false;
                } else {
                    this.sidebarCollapsed = localStorage.getItem('dmsSidebarCollapsed') === 'true';
                    this.sidebarAnimate = true;
                }

                window.addEventListener('beforeinstallprompt', (e) => {
                    e.preventDefault();
                    this.installPrompt = e;
                    this.showInstall = true;
                });
            },
            async installApp() {
                if (!this.installPrompt) return;
                this.installPrompt.prompt();
                await this.installPrompt.userChoice;
                this.installPrompt = null;
                this.showInstall = false;
            }
        }"
        class="flex h-[100dvh] w-full overflow-hidden"
    >
        @include('partials.sidebar')

        @if(books_show_aside())
            @include('partials.books-aside')
        @endif

        <div class="relative flex flex-1 flex-col min-w-0 h-[100dvh] overflow-hidden bg-slate-100">
            <header class="shrink-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/80 shadow-sm pt-[env(safe-area-inset-top)]">
                <div class="flex items-center justify-between h-14 sm:h-16 px-3 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden inline-flex items-center justify-center rounded-lg p-2.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition"
                        >
                            <span class="sr-only">Open menu</span>
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <button
                            type="button"
                            @click="toggleCollapsed()"
                            class="hidden lg:inline-flex items-center justify-center rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700 transition"
                            :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        >
                            <span class="sr-only">Toggle sidebar</span>
                            {{-- Expanded: sidebar panel with menu dots --}}
                            <svg x-show="!sidebarCollapsed" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <rect x="3.75" y="4.5" width="16.5" height="15" rx="3" />
                                <rect x="5.75" y="6.5" width="4.5" height="11" rx="1.5" />
                                <circle cx="8" cy="9.25" r="0.85" fill="currentColor" stroke="none" />
                                <circle cx="8" cy="12" r="0.85" fill="currentColor" stroke="none" />
                                <circle cx="8" cy="14.75" r="0.85" fill="currentColor" stroke="none" />
                            </svg>
                            {{-- Collapsed: content panel, dots in left rail --}}
                            <svg x-show="sidebarCollapsed" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <rect x="3.75" y="4.5" width="16.5" height="15" rx="3" />
                                <rect x="9.5" y="6.5" width="9" height="11" rx="1.5" />
                                <circle cx="6.75" cy="9.25" r="0.85" fill="currentColor" stroke="none" />
                                <circle cx="6.75" cy="12" r="0.85" fill="currentColor" stroke="none" />
                                <circle cx="6.75" cy="14.75" r="0.85" fill="currentColor" stroke="none" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            @hasSection('breadcrumbs')
                                @yield('breadcrumbs')
                            @else
                                <p class="hidden sm:block text-xs font-medium uppercase tracking-wider text-slate-400">Overview</p>
                                <h1 class="truncate text-base sm:text-lg font-semibold text-slate-900">{{ \App\Support\TitleCase::format($__env->yieldContent('title') ?: 'Dashboard') }}</h1>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-4">
                        @include('partials.period-switcher')

                        <button
                            type="button"
                            x-show="showInstall"
                            x-cloak
                            @click="installApp()"
                            class="hidden sm:inline-flex items-center rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white"
                        >
                            Install App
                        </button>

                        <div class="hidden md:flex items-center rounded-lg bg-slate-50 border border-slate-200 px-3 py-1.5">
                            <input type="search" placeholder="Search..." class="w-40 lg:w-52 bg-transparent border-0 text-sm text-slate-700 placeholder:text-slate-400 focus:ring-0 p-0" />
                        </div>

                        @php
                            $roleName = Auth::user()->roles->first()?->name ?? 'User';
                            $roleLabel = str($roleName)->replace('-', ' ')->title();
                        @endphp
                        <x-ui.badge variant="primary" class="hidden xs:inline-flex sm:inline-flex">{{ $roleLabel }}</x-ui.badge>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto overflow-x-hidden dms-content">
                <div class="px-3 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-4 sm:space-y-6 max-w-[1600px] mx-auto w-full pb-24 lg:pb-6">
                    @if (session('status'))
                        <x-ui.alert type="success" :message="session('status')" />
                    @endif

                    @if (session('error'))
                        <x-ui.alert type="error" :message="session('error')" />
                    @endif

                    @if ($errors->any())
                        <x-ui.alert type="error">
                            <ul class="list-disc list-inside space-y-1 text-sm">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif

                    <div class="sm:hidden" x-show="showInstall" x-cloak>
                        <button type="button" @click="installApp()" class="w-full rounded-xl bg-teal-600 px-4 py-3 text-sm font-semibold text-white shadow">
                            Install DMS on this phone
                        </button>
                    </div>

                    @yield('content')
                </div>
            </main>

            @include('partials.mobile-bottom-nav')
        </div>
    </div>

    @livewireScripts
    <script>
        (function() {
            function registerGlobalAlpineTooltips() {
                if (typeof window.Alpine !== 'undefined' && typeof Alpine.data === 'function') {
                    if (!window.__DMS_ALPINE_TOOLTIPS_REGISTERED__) {
                        window.__DMS_ALPINE_TOOLTIPS_REGISTERED__ = true;
                        Alpine.data('tooltip', (defaultText = '') => ({
                            tooltipVisible: false,
                            tooltipText: defaultText,
                            showTooltip(text) {
                                if (text) this.tooltipText = text;
                                this.tooltipVisible = true;
                            },
                            hideTooltip() {
                                this.tooltipVisible = false;
                            },
                            toggleTooltip(text) {
                                if (text) this.tooltipText = text;
                                this.tooltipVisible = !this.tooltipVisible;
                            }
                        }));
                    }
                }
            }

            if (typeof window.Alpine !== 'undefined') {
                registerGlobalAlpineTooltips();
            } else {
                document.addEventListener('alpine:init', registerGlobalAlpineTooltips);
            }
        })();
    </script>
    <script src="{{ asset('js/dms-dialogs.js') }}?v=20261204b" defer></script>
    <script src="{{ asset('js/dynamic-tables.js') }}?v=20261105" defer></script>
    <script src="{{ asset('js/title-case.js') }}" defer></script>
    <script src="{{ asset('js/searchable-select.js') }}?v=20261204c" defer></script>
    @stack('scripts')
    @include('partials.sync-conflict')
    <x-ui.image-lightbox />
</body>
</html>
