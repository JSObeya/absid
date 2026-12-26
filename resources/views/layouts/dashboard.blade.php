<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Portal Dashboard — ABSID')</title>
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
    @stack('head')
</head>
<body class="h-full bg-[#F8FAFC] dark:bg-slate-950 text-[#0F172A] dark:text-slate-100 antialiased" x-data="{ sidebarOpen: false }">
    @include('partials.activity-indicator')
    <a href="#dashboard-main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-[#14532D] focus:px-4 focus:py-2 focus:text-white">
        Skip to dashboard content
    </a>

    @php
        $user = auth()->user();
        $isAdminArea = request()->routeIs('admin.*');
        $unreadNotifications = $user ? $user->unreadNotifications()->count() : 0;
    @endphp

    <div class="min-h-full flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/60 lg:hidden"></div>

        {{-- Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-68 bg-[#0F172A] text-slate-200 flex flex-col transition-transform duration-200 lg:static lg:inset-auto shrink-0">
            <div class="h-16 px-5 flex items-center justify-between border-b border-slate-800">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <img src="{{ $absidBrand['logo_url'] }}" alt="ABSID Official Logo" class="h-9 w-9 object-contain rounded-full shrink-0">
                    <div>
                        <span class="block text-sm font-extrabold text-white tracking-tight">ABSID Portal</span>
                        <span class="block text-[10px] uppercase tracking-wider text-emerald-400">
                            {{ $isAdminArea ? 'Administration' : ($user?->isActiveMember() ? 'Registered Member' : 'Applicant Portal') }}
                        </span>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1 text-slate-400 hover:text-white" aria-label="Close sidebar">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <nav aria-label="Dashboard navigation" class="flex-1 overflow-y-auto px-3 py-4 space-y-6 text-sm">
                @if($isAdminArea && $user?->can('admin.access'))
                    <div>
                        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Executive &amp; Membership</p>
                        <div class="space-y-1">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                <i data-lucide="bar-chart-3" class="w-4 h-4"></i> Executive Dashboard
                            </a>
                            @can('applications.view_all')
                                <a href="{{ route('admin.applications.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.applications.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="file-check-2" class="w-4 h-4"></i> Applications &amp; Endorsements
                                </a>
                            @endcan
                            @can('applications.nominate_honorary')
                                <a href="{{ route('admin.honorary.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.honorary.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="award" class="w-4 h-4"></i> Honorary Nominations
                                </a>
                            @endcan
                            @can('members.view_all')
                                <a href="{{ route('admin.members.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.members.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="users" class="w-4 h-4"></i> Registered Members
                                </a>
                            @endcan
                            @can('directory.approve')
                                <a href="{{ route('admin.directory.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.directory.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="book-user" class="w-4 h-4"></i> Directory Approvals
                                </a>
                            @endcan
                        </div>
                    </div>

                    <div>
                        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Finance &amp; Documents</p>
                        <div class="space-y-1">
                            @can('finance.view')
                                <a href="{{ route('admin.finance.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.finance.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="wallet" class="w-4 h-4"></i> Payments &amp; Finance
                                </a>
                            @endcan
                            @if($user->can('certificates.issue') || $user->can('certificates.approve_templates'))
                                <a href="{{ route('admin.certificates.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.certificates.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="badge-check" class="w-4 h-4"></i> Certificates &amp; Signatories
                                </a>
                            @endif
                        </div>
                    </div>

                    <div>
                        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operations &amp; CMS</p>
                        <div class="space-y-1">
                            @can('training.manage')
                                <a href="{{ route('admin.training.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.training.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="graduation-cap" class="w-4 h-4"></i> Training &amp; Events
                                </a>
                            @endcan
                            @canany(['resources.manage','resources.approve_safety','resources.manage_categories'])
                                <a href="{{ route('admin.resources.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.resources.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="book-open" class="w-4 h-4"></i> Technical Resources
                                </a>
                            @endcanany
                            @can('partners.manage')
                                <a href="{{ route('admin.partners.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.partners.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="handshake" class="w-4 h-4"></i> Stakeholders &amp; Partners
                                </a>
                            @endcan
                            @if($user->can('welfare.view_cases') || $user->can('welfare.authorize_disbursement'))
                                <a href="{{ route('admin.welfare.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.welfare.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="heart-handshake" class="w-4 h-4"></i> Welfare Cases
                                </a>
                            @endif
                            @canany(['cms.manage','cms.dashboard.view'])
                                <a href="{{ route('admin.cms.overview') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.cms.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="newspaper" class="w-4 h-4"></i> CMS, News &amp; Enquiries
                                </a>
                            @endcanany
                        </div>
                    </div>

                    <div>
                        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Governance &amp; Security</p>
                        <div class="space-y-1">
                            @cannot('cms.manage')
                                @can('cms.layout.manage')<a class="block p-3" href="{{ route('admin.cms.layout') }}">Homepage and navigation</a>@endcan
                                @can('cms.media.manage')<a class="block p-3" href="{{ route('admin.cms.media.index') }}">Media library</a>@endcan
                            @endcannot
                            @can('users.manage_roles')
                                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="shield" class="w-4 h-4"></i> Users, Roles &amp; Executives
                                </a>
                            @endcan
                            @can('settings.manage')
                                <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.settings.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="settings" class="w-4 h-4"></i> System Settings
                                </a>
                            @endcan
                            @can('audit_logs.view')
                                <a href="{{ route('admin.audit.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.audit.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="scroll-text" class="w-4 h-4"></i> Audit Logs
                                </a>
                            @endcan
                        </div>
                    </div>
                @else
                    <div>
                        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">My Portal</p>
                        <div class="space-y-1">
                            <a href="{{ route('member.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('member.dashboard') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Overview
                            </a>
                            <a href="{{ route('member.application.form') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('member.application.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                <i data-lucide="file-text" class="w-4 h-4"></i> Application Form
                            </a>
                            <a href="{{ route('member.invoices.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('member.invoices.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                <i data-lucide="receipt" class="w-4 h-4"></i> Invoices &amp; Receipts
                            </a>
                            @if($user?->isActiveMember())
                                <a href="{{ route('member.documents.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('member.documents.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="award" class="w-4 h-4"></i> Certificate &amp; ID Card
                                </a>
                                <a href="{{ route('member.directory.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('member.directory.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="globe" class="w-4 h-4"></i> Public Directory Profile
                                </a>
                                <a href="{{ route('member.training.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('member.training.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="graduation-cap" class="w-4 h-4"></i> Training &amp; Attendance
                                </a>
                                <a href="{{ route('resources.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-slate-800 text-slate-300">
                                    <i data-lucide="book-open" class="w-4 h-4"></i> Technical Resources
                                </a>
                                <a href="{{ route('member.welfare.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('member.welfare.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                    <i data-lucide="heart-handshake" class="w-4 h-4"></i> Welfare Requests
                                </a>
                            @endif
                            <a href="{{ route('member.notifications.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg {{ request()->routeIs('member.notifications.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                <span class="flex items-center gap-2.5"><i data-lucide="bell" class="w-4 h-4"></i> Notifications</span>
                                @if($unreadNotifications > 0)
                                    <span class="rounded-full bg-[#FACC15] text-[#0F172A] px-2 py-0.5 text-[11px] font-bold">{{ $unreadNotifications }}</span>
                                @endif
                            </a>
                            <a href="{{ route('member.support.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('member.support.*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                <i data-lucide="life-buoy" class="w-4 h-4"></i> Support Tickets
                            </a>
                            <a href="{{ route('account.security') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('account.security*') ? 'bg-[#14532D] text-white font-semibold' : 'hover:bg-slate-800 text-slate-300' }}">
                                <i data-lucide="lock" class="w-4 h-4"></i> Account &amp; 2FA Security
                            </a>
                        </div>
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-800 space-y-1">
                    @if($user?->can('admin.access'))
                        <a href="{{ $isAdminArea ? route('member.dashboard') : route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-emerald-300 hover:bg-slate-800">
                            <i data-lucide="repeat" class="w-4 h-4"></i>
                            {{ $isAdminArea ? 'Switch to Member View' : 'Switch to Admin Portal' }}
                        </a>
                    @endif
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white">
                        <i data-lucide="external-link" class="w-4 h-4"></i> Public Website
                    </a>
                </div>
            </nav>

            <div class="p-4 border-t border-slate-800 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-white truncate">{{ $user?->name }}</p>
                    <p class="text-[11px] text-slate-400 truncate">{{ $user?->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="p-2 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-rose-400 transition" title="Sign out" aria-label="Sign out">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-16 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Open menu">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-[#0F172A] dark:text-white truncate">@yield('page_title', 'Dashboard')</h1>
                        @hasSection('breadcrumbs')
                            <nav aria-label="Breadcrumb" class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                @yield('breadcrumbs')
                            </nav>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('member.notifications.index') }}" class="relative p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition" title="Notifications" aria-label="Notifications ({{ $unreadNotifications }} unread)">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        @if($unreadNotifications > 0)
                            <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#FACC15] text-[#0F172A] text-[10px] font-extrabold flex items-center justify-center leading-none">
                                {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                            </span>
                        @endif
                    </a>
                    <button type="button" data-theme-toggle onclick="window.toggleAbsidTheme()" class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition" title="Toggle light/dark mode" aria-label="Toggle light or dark mode">
                        <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
                        <i data-lucide="sun" class="w-4 h-4 hidden dark:block text-[#FACC15]"></i>
                    </button>
                    <a href="{{ route('account.security') }}" class="hidden sm:inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 {{ $user?->hasTwoFactorEnabled() ? 'text-emerald-600' : 'text-amber-500' }}"></i>
                        {{ $user?->hasTwoFactorEnabled() ? '2FA On' : '2FA Off' }}
                    </a>
                </div>
            </header>

            <main id="dashboard-main" class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                @foreach(['success' => 'emerald', 'error' => 'rose', 'warning' => 'amber', 'info' => 'sky'] as $type => $color)
                    @if(session($type))
                        <div role="alert" class="mb-5 rounded-xl border border-{{ $color }}-200 dark:border-{{ $color }}-900 bg-{{ $color }}-50 dark:bg-{{ $color }}-950/50 px-4 py-3 text-sm text-{{ $color }}-900 dark:text-{{ $color }}-200">
                            {{ session($type) }}
                        </div>
                    @endif
                @endforeach

                @if($errors->any())
                    <div role="alert" class="mb-5 rounded-xl border border-rose-200 dark:border-rose-900 bg-rose-50 dark:bg-rose-950/50 px-4 py-3 text-sm text-rose-900 dark:text-rose-200">
                        <p class="font-semibold mb-1">Please correct the following errors:</p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(!$isAdminArea)
                    @include('layouts.site-menu',['menu'=>\App\Http\Controllers\Admin\SiteLayoutController::visibleMenu(\App\Http\Controllers\Admin\SiteLayoutController::layout())->where('location','member')])
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
