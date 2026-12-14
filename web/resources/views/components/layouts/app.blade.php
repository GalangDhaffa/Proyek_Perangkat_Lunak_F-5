<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Rekap Biaya' }} - ERP Anaheim Nimbus</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col font-sans text-slate-800 antialiased selection:bg-blue-500 selection:text-white">

    {{-- Top Bar: Penanda Mode Demo --}}
    <header class="bg-blue-50/70 border-b border-blue-100/80 text-xs px-4 md:px-6 py-2 flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-2.5">
            <button type="button" id="btn-mobile-menu" class="md:hidden inline-flex items-center justify-center p-1.5 rounded-lg text-blue-900 hover:bg-blue-100 focus:outline-none" aria-label="Buka menu navigasi" aria-expanded="false">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="inline-flex items-center gap-1.5 font-semibold text-blue-900">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                Lingkungan Uji F-5 &middot; Penyimpanan SQLite (Data Fiktif)
            </span>
        </div>
        <div class="flex items-center gap-2 text-slate-500">
            <span>{{ $sessionUser ?? 'Manajemen · Sesi demo' }}</span>
        </div>
    </header>

    {{-- App Container --}}
    <div class="flex flex-1 overflow-hidden relative">

        {{-- Backdrop Mobile --}}
        <div id="mobile-sidebar-backdrop" class="fixed inset-0 bg-slate-900/40 z-30 hidden md:hidden" aria-hidden="true"></div>

        {{-- Sidebar (Sesuai Figma Anaheim Nimbus) --}}
        <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200/90 flex flex-col justify-between shrink-0 -translate-x-full transition-transform duration-200 ease-in-out md:static md:translate-x-0">
            <div>
                {{-- Brand Header --}}
                <div class="p-6 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-blue-600 text-white font-bold text-lg flex items-center justify-center shadow-xs">
                            A
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 text-sm leading-tight tracking-tight">Anaheim Nimbus</div>
                            <div class="text-[10px] uppercase font-semibold text-slate-400 tracking-wider">UNIVERSAL &middot; ERP</div>
                        </div>
                    </div>
                </div>

                {{-- Navigation --}}
                @php
                    $activePid = request('periodeId');
                    $activeEmpId = request('employeeId');
                    $navParams = array_filter([
                        'periodeId' => $activePid,
                        'employeeId' => $activeEmpId,
                    ]);
                    $navQuery = !empty($navParams) ? '?' . http_build_query($navParams) : '';
                    $periodeOnlyQuery = $activePid ? '?periodeId=' . urlencode($activePid) : '';
                @endphp
                <div class="p-4">
                    <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider px-3 mb-2">
                        Payroll &amp; Pembayaran
                    </div>
                    <nav class="space-y-1">
                        <a href="{{ url('/periode-payroll' . $periodeOnlyQuery) }}" class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ request()->is('periode-payroll*') ? 'text-blue-700 bg-blue-50/80 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            Periode payroll
                        </a>
                        <a href="{{ url('/komponen-gaji' . $navQuery) }}" class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ request()->is('komponen-gaji*') ? 'text-blue-700 bg-blue-50/80 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            Komponen gaji
                        </a>
                        <a href="{{ url('/aturan-bpjs' . $periodeOnlyQuery) }}" class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ request()->is('aturan-bpjs*') ? 'text-blue-700 bg-blue-50/80 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            Aturan BPJS
                        </a>
                        <a href="{{ url('/pratinjau-perhitungan' . $navQuery) }}" class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ request()->is('pratinjau-perhitungan*') ? 'text-blue-700 bg-blue-50/80 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            Pratinjau perhitungan
                        </a>
                        <a href="{{ url('/persetujuan-payroll' . $navQuery) }}" class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ request()->is('persetujuan-payroll*') ? 'text-blue-700 bg-blue-50/80 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            Persetujuan payroll
                        </a>
                        <a href="{{ url('/slip-gaji' . $navQuery) }}" class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ request()->is('slip-gaji*') ? 'text-blue-700 bg-blue-50/80 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            Slip gaji
                        </a>
                        <a href="{{ url('/termin-tenaga-ahli' . $periodeOnlyQuery) }}" class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ request()->is('termin-tenaga-ahli*') ? 'text-blue-700 bg-blue-50/80 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            Termin tenaga ahli
                        </a>
                        <a href="{{ url('/rekap-biaya' . $periodeOnlyQuery) }}" class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ request()->is('rekap-biaya*') ? 'text-blue-700 bg-blue-50/80 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            Rekap biaya
                        </a>
                    </nav>
                </div>
            </div>

            {{-- Sidebar Footer --}}
            <div class="p-4 border-t border-slate-100 text-xs text-slate-400">
                Kelompok 5 &middot; Kelas F
            </div>
        </aside>

        {{-- Main Content Area --}}
        <main class="flex-1 overflow-y-auto flex flex-col justify-between">
            <div class="p-4 sm:p-6 md:p-8 max-w-6xl mx-auto w-full">
                {{-- Breadcrumb --}}
                <div class="text-xs text-slate-500 mb-3 flex items-center gap-1.5 font-medium">
                    <span>Payroll &amp; pembayaran</span>
                    <span>/</span>
                    <span class="text-slate-700">{{ $breadcrumb ?? 'Rekap biaya' }}</span>
                </div>

                {{-- Page Header --}}
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6 md:mb-8">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ $pageTitle ?? 'Rekap biaya' }}</h1>
                        <p class="text-sm text-slate-500 mt-1">{{ $pageSubtitle ?? 'Tinjau biaya payroll dan pembayaran tenaga ahli per periode.' }}</p>
                    </div>
                    @if(isset($headerActions))
                        <div class="flex items-center gap-3">
                            {{ $headerActions }}
                        </div>
                    @endif
                </div>

                {{-- Page Body --}}
                {{ $slot }}
            </div>

            {{-- Footer --}}
            <footer class="mt-auto border-t border-slate-200/80 bg-white/60 px-4 md:px-8 py-3 text-xs text-slate-400 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                <div>Kelompok 5 &middot; Kelas F</div>
                <div>Seluruh nama, tanggal, dan angka adalah data contoh.</div>
            </footer>
        </main>
    </div>

    <script>
        (() => {
            const btn = document.getElementById('btn-mobile-menu');
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            if (!btn || !sidebar || !backdrop) return;

            const toggleMenu = (open) => {
                sidebar.classList.toggle('-translate-x-full', !open);
                backdrop.classList.toggle('hidden', !open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            };

            btn.addEventListener('click', () => {
                const isClosed = sidebar.classList.contains('-translate-x-full');
                toggleMenu(isClosed);
            });
            backdrop.addEventListener('click', () => toggleMenu(false));
        })();
    </script>
    @stack('scripts')
</body>
</html>