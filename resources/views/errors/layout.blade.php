<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Error — ABSID Membership Portal')</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-[#F8FAFC] text-[#0F172A] flex items-center justify-center p-6">
    <main class="max-w-lg w-full bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center">
        <p class="inline-flex items-center justify-center rounded-xl bg-[#14532D] text-[#FACC15] font-extrabold text-lg px-4 py-2 font-mono">
            HTTP @yield('code')
        </p>
        <h1 class="text-2xl font-extrabold text-[#0F172A] mt-4">@yield('heading')</h1>
        <p class="text-sm text-slate-600 mt-2 leading-relaxed">@yield('message')</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/') }}" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-5 py-2.5 text-sm transition">
                Return to Homepage
            </a>
            <a href="{{ url('/contact') }}" class="rounded-xl border border-slate-300 text-slate-700 font-semibold px-5 py-2.5 text-sm hover:bg-slate-50 transition">
                Contact Secretariat
            </a>
        </div>
    </main>
</body>
</html>
