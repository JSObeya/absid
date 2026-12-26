<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $siteDefaults=\App\Models\SystemSetting::getValue('website_defaults',[]);
        $defaultDescription=$siteDefaults['description']??'Official website and membership management portal of the Association of Benue Solar Installers and Dealers (ABSID).';
        $defaultTitle=$siteDefaults['title']??$absidBrand['org_short_name'].' — Association of Benue Solar Installers and Dealers';
    @endphp
    <title>@yield('title', e($defaultTitle))</title>
    <meta name="description" content="@yield('meta_description', e($defaultDescription))">
    @php
        $seoItem = request()->routeIs('page.show') ? ($page ?? null) : (request()->routeIs('news.show') ? ($post ?? null) : ($cmsPage ?? null));
    @endphp
    @if(($seoItem && !$seoItem->indexable) || request()->routeIs('admin.*') || (isset($resource) && $resource->access_level !== 'public'))
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if($seoItem?->social_image_id)
        <meta property="og:image" content="{{ route('media.file',$seoItem->social_image_id) }}">
    @endif
    @if($seoItem && $seoItem->indexable)
        <script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>request()->routeIs('news.show')?'Article':'WebPage','name'=>$seoItem->title,'url'=>url()->current(),'datePublished'=>$seoItem->published_at?->toIso8601String()],JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR) !!}</script>
    @endif
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', $absidBrand['org_full_name'])">
    <meta property="og:description" content="@yield('meta_description', e($defaultDescription))">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    <script>
        if (localStorage.getItem('absid-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        :root {
            --absid-primary: {{ $absidBrand['primary_color'] ?? '#14532D' }};
            --absid-secondary: {{ $absidBrand['secondary_color'] ?? '#16A34A' }};
            --absid-accent: {{ $absidBrand['accent_color'] ?? '#FACC15' }};
            --absid-navy: {{ $absidBrand['navy_color'] ?? '#0F172A' }};
        }
    </style>
    @stack('head')
</head>
<body class="absid-public-site min-h-full flex flex-col bg-[#F8FAFC] dark:bg-slate-950 text-[#0F172A] dark:text-slate-100 antialiased">
    @include('partials.activity-indicator')
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-[#14532D] focus:px-4 focus:py-2 focus:text-white focus:shadow-lg">
        Skip to main content
    </a>

    {{-- Top Utility Bar --}}
    <div class="bg-[#0F172A] text-slate-200 text-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-3 flex-wrap">
                <span class="font-medium text-slate-300">Association of Benue Solar Installers and Dealers (ABSID)</span>
                @if($absidBrand['contact_approved'] && $absidBrand['contact_email'])
                    <span class="hidden sm:inline text-slate-500">|</span>
                    <a href="mailto:{{ $absidBrand['contact_email'] }}" class="hidden sm:inline hover:text-[#FACC15] transition">{{ $absidBrand['contact_email'] }}</a>
                @endif
                @if($absidBrand['contact_approved'] && $absidBrand['contact_phone'])
                    <span class="hidden md:inline text-slate-500">|</span>
                    <span class="hidden md:inline text-slate-300">{{ $absidBrand['contact_phone'] }}</span>
                @endif
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('verify.index') }}" class="hover:text-[#FACC15] font-medium inline-flex items-center gap-1 transition">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#FACC15]"></i>
                    Verify a Member
                </a>
                @auth
                    @php
                        $editablePage = $page ?? $cmsPage ?? null;
                    @endphp
                    @if($editablePage && auth()->user()->can('cms.manage'))
                        <a href="{{ route('admin.cms.pages.edit', $editablePage) }}" class="rounded bg-emerald-700 hover:bg-emerald-600 px-2.5 py-0.5 text-white font-semibold transition">
                            Edit This Page
                        </a>
                    @endif
                    <a href="{{ auth()->user()->can('admin.access') ? route('admin.dashboard') : route('member.dashboard') }}" class="text-[#FACC15] font-semibold hover:underline">
                        Portal Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hover:text-white transition">Member Login</a>
                @endauth
            </div>
        </div>
    </div>

    {{-- Main Navigation --}}
    <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
        <nav aria-label="Main navigation" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-3 group shrink-0">
                    <img src="{{ $absidBrand['logo_url'] }}" alt="ABSID Official Logo" class="h-11 w-11 object-contain rounded-full">
                    <div>
                        <span class="block text-base font-extrabold tracking-tight text-[#0F172A] leading-tight">ABSID</span>
                        <span class="block text-[11px] font-medium text-slate-500 leading-tight hidden sm:block">Benue Solar Installers &amp; Dealers</span>
                    </div>
                </a>

                {{-- Desktop Links --}}
                <div class="hidden lg:flex items-center gap-1 text-sm font-medium">
                    @php
                        $customLinks = \App\Http\Controllers\Admin\SiteLayoutController::visibleMenu($siteLayout ?? \App\Http\Controllers\Admin\SiteLayoutController::layout());
                        $headerMenu = $customLinks->where('location','header');
                        $navLinks = [
                            ['route' => 'home', 'label' => 'Home'],
                            ['route' => 'about', 'label' => 'About'],
                            ['route' => 'membership.info', 'label' => 'Membership'],
                            ['route' => 'directory.index', 'label' => 'Directory'],
                            ['route' => 'training.index', 'label' => 'Training & Events'],
                            ['route' => 'resources.index', 'label' => 'Resources'],
                            ['route' => 'news.index', 'label' => 'News'],
                            ['route' => 'partners.index', 'label' => 'Partners'],
                            ['route' => 'contact.show', 'label' => 'Contact'],
                        ];
                    @endphp
                    @if($headerMenu->whereNull('parent')->isNotEmpty())
                    @include('layouts.site-menu', ['menu'=>$headerMenu])
                @else
                    @foreach($navLinks as $item)
                        <a href="{{ route($item['route']) }}"
                           class="px-3 py-2 rounded-lg transition {{ request()->routeIs($item['route'].'*') ? 'bg-emerald-50 text-[#14532D] font-semibold' : 'text-slate-700 hover:bg-slate-100 hover:text-[#0F172A]' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                @endif
                </div>

                {{-- Desktop Actions --}}
                <div class="hidden lg:flex items-center gap-2 shrink-0">
                    <button type="button" data-theme-toggle onclick="window.toggleAbsidTheme()" class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition" title="Toggle light/dark mode" aria-label="Toggle light or dark mode">
                        <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
                        <i data-lucide="sun" class="w-4 h-4 hidden dark:block text-[#FACC15]"></i>
                    </button>
                    @auth
                        <a href="{{ auth()->user()->can('admin.access') ? route('admin.dashboard') : route('member.dashboard') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-[#14532D] px-4 py-2 text-sm font-semibold text-white hover:bg-[#16A34A] transition shadow-xs">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg px-3.5 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                            Sign In
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#14532D] px-4 py-2 text-sm font-semibold text-white hover:bg-[#16A34A] transition shadow-xs">
                            Become a Member
                        </a>
                    @endauth
                </div>

                {{-- Mobile Theme Toggle & Hamburger --}}
                <div class="lg:hidden flex items-center gap-1.5">
                    <button type="button" data-theme-toggle onclick="window.toggleAbsidTheme()" class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition" title="Toggle light/dark mode" aria-label="Toggle light or dark mode">
                        <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
                        <i data-lucide="sun" class="w-4 h-4 hidden dark:block text-[#FACC15]"></i>
                    </button>
                    <button type="button"
                            @click="mobileOpen = !mobileOpen"
                            :aria-expanded="mobileOpen.toString()"
                            aria-controls="mobile-menu"
                            aria-label="Toggle navigation menu"
                            class="inline-flex items-center justify-center rounded-lg p-2 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <i data-lucide="menu" class="w-6 h-6" x-show="!mobileOpen"></i>
                        <i data-lucide="x" class="w-6 h-6" x-show="mobileOpen" x-cloak></i>
                    </button>
                </div>
            </div>

            {{-- Mobile Menu --}}
            @if($customLinks->where('location','mobile')->whereNull('parent')->isNotEmpty())
                @php
                    $headerMenu = $customLinks->where('location', 'mobile');
                @endphp
            @endif
            <div id="mobile-menu" x-show="mobileOpen" x-transition x-cloak class="lg:hidden border-t border-slate-200 py-3 space-y-1">
                @if($headerMenu->whereNull('parent')->isNotEmpty())
                    @include('layouts.site-menu', ['menu'=>$headerMenu])
                @else
                    @foreach($navLinks as $item)
                    <a href="{{ route($item['route']) }}" class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs($item['route'].'*') ? 'bg-emerald-50 text-[#14532D] font-semibold' : 'text-slate-700 hover:bg-slate-100' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
                @endif
                <a href="{{ route('verify.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Verify Membership
                </a>
                <div class="pt-3 mt-2 border-t border-slate-200 flex flex-col gap-2">
                    @auth
                        <a href="{{ auth()->user()->can('admin.access') ? route('admin.dashboard') : route('member.dashboard') }}" class="w-full text-center rounded-lg bg-[#14532D] px-4 py-2.5 text-sm font-semibold text-white">
                            Open Dashboard
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="w-full text-center rounded-lg bg-[#14532D] px-4 py-2.5 text-sm font-semibold text-white">
                            Become a Member
                        </a>
                        <a href="{{ route('login') }}" class="w-full text-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">
                            Sign In
                        </a>
                    @endauth
                </div>
            </div>
        </nav>
    </header>

    {{-- Flash Alerts --}}
    @if(session('success') || session('error') || session('warning') || session('info'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-4" role="status" aria-live="polite">
            @foreach(['success' => 'emerald', 'error' => 'rose', 'warning' => 'amber', 'info' => 'sky'] as $type => $color)
                @if(session($type))
                    <div class="mb-2 rounded-xl border border-{{ $color }}-200 bg-{{ $color }}-50 px-4 py-3 text-sm text-{{ $color }}-900 flex items-center justify-between gap-3">
                        <span>{{ session($type) }}</span>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    {{-- Institutional Footer --}}
    <footer class="bg-[#0F172A] text-slate-300 border-t border-slate-800 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <img src="{{ $absidBrand['logo_url'] }}" alt="ABSID Official Logo" class="h-11 w-11 object-contain rounded-full bg-white/5 p-0.5">
                    <div>
                        <span class="block text-lg font-extrabold text-white tracking-tight leading-tight">ABSID</span>
                        <span class="block text-[11px] text-slate-400">A Professional, Non-Profit &amp; Non-Partisan Association</span>
                    </div>
                </div>
                <p class="text-sm text-slate-400 leading-relaxed">
                    Association of Benue Solar Installers and Dealers — a professional, non-profit, and non-partisan association advancing technical standards and sustainable solar adoption.
                </p>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Association</h2>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('about') }}" class="hover:text-[#FACC15] transition">About ABSID</a></li>
                    <li><a href="{{ route('membership.info') }}" class="hover:text-[#FACC15] transition">Membership &amp; Fees</a></li>
                    <li><a href="{{ route('directory.index') }}" class="hover:text-[#FACC15] transition">Professional Directory</a></li>
                    <li><a href="{{ route('verify.index') }}" class="hover:text-[#FACC15] transition">Verify a Member</a></li>
                    <li><a href="{{ route('welfare.public') }}" class="hover:text-[#FACC15] transition">Member Welfare Information</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Knowledge &amp; Media</h2>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('training.index') }}" class="hover:text-[#FACC15] transition">Training &amp; Events</a></li>
                    <li><a href="{{ route('resources.index') }}" class="hover:text-[#FACC15] transition">Technical Resources</a></li>
                    <li><a href="{{ route('news.index') }}" class="hover:text-[#FACC15] transition">News &amp; Announcements</a></li>
                    <li><a href="{{ route('gallery.index') }}" class="hover:text-[#FACC15] transition">Media Gallery</a></li>
                    <li><a href="{{ route('partners.index') }}" class="hover:text-[#FACC15] transition">Stakeholders &amp; Partners</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Governance &amp; Contact</h2>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('contact.show') }}" class="hover:text-[#FACC15] transition">Contact Us</a></li>
                    <li><a href="{{ route('page.show', 'privacy-policy') }}" class="hover:text-[#FACC15] transition">Privacy Policy (NDPA 2023)</a></li>
                    <li><a href="{{ route('page.show', 'terms-of-use') }}" class="hover:text-[#FACC15] transition">Terms of Use</a></li>
                    <li><a href="{{ route('page.show', 'accessibility') }}" class="hover:text-[#FACC15] transition">Accessibility Statement</a></li>
                    <li><a href="{{ route('page.show', 'code-of-conduct') }}" class="hover:text-[#FACC15] transition">Code of Conduct</a></li>
                </ul>
                @if($absidBrand['contact_approved'])
                    <div class="mt-4 pt-4 border-t border-slate-800 text-xs text-slate-400 space-y-1">
                        @if($absidBrand['contact_address'])<p>{{ $absidBrand['contact_address'] }}</p>@endif
                        @if($absidBrand['contact_phone'])<p>{{ $absidBrand['contact_phone'] }}</p>@endif
                        @if($absidBrand['contact_email'])<p>{{ $absidBrand['contact_email'] }}</p>@endif
                    </div>
                @endif
            </div>
        </div>

        <div class="border-t border-slate-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
                <p>&copy; {{ now()->year }} Association of Benue Solar Installers and Dealers (ABSID). All rights reserved.</p>
                <p>Non-profit &bull; Non-partisan &bull; Accessible Web (WCAG 2.2 AA)</p>
            </div>
        </div>
        <nav aria-label="Additional links" class="mx-auto flex max-w-7xl flex-wrap px-4">
            @include('layouts.site-menu', ['menu'=>$customLinks->where('location','footer')])
            @include('layouts.site-menu', ['menu'=>$customLinks->where('location','quick')])
        </nav>
    </footer>

    @livewireScripts
    @stack('scripts')
</body>
</html>
