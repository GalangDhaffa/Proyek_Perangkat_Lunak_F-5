<x-layouts.app>
    <x-slot:title>Aturan BPJS - Universal ERP</x-slot:title>
    <x-slot:sessionUser>Admin / Petugas payroll &middot; Autentikasi simulasi</x-slot:sessionUser>
    <x-slot:breadcrumb>Aturan BPJS</x-slot:breadcrumb>
    <x-slot:pageTitle>Aturan BPJS</x-slot:pageTitle>
    <x-slot:pageSubtitle>Kelola konfigurasi tarif porsi karyawan dan perusahaan untuk program BPJS serta pantau riwayat perubahannya.</x-slot:pageSubtitle>

    <x-slot:headerActions>
        @php
            $periodeQuery = $selectedPeriodeId ? '?periodeId=' . urlencode($selectedPeriodeId) : '';
        @endphp
        <div class="flex flex-wrap items-center gap-2">
            <span id="badge-api-mode" class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-full">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span>
                API Laravel &middot; autentikasi simulasi
            </span>
            <a
                id="btn-nav-ke-komponen"
                href="{{ url('/komponen-gaji' . $periodeQuery) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-2xs"
                title="Buka halaman Komponen Gaji"
            >
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Komponen gaji</span>
            </a>
            <button
                type="button"
                id="btn-refresh-bpjs"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 active:bg-blue-800 transition-colors shadow-xs disabled:opacity-50"
            >
                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Muat ulang</span>
            </button>
        </div>
    </x-slot:headerActions>

    <div
        id="aturan-bpjs-app"
        class="space-y-6"
        data-selected-periode-id="{{ $selectedPeriodeId ?? '' }}"
    >
        {{-- Banner Alert Sukses --}}
        <div
            id="alert-sukses"
            class="hidden p-4 text-sm font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl items-center gap-3 transition-all"
            role="status"
            aria-live="polite"
        >
            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div class="flex-1">
                <div class="font-semibold text-emerald-900">Perubahan tarif BPJS tersimpan</div>
                <div id="text-sukses" class="text-xs text-emerald-700 mt-0.5">Aturan BPJS dan riwayat perubahan berhasil diperbarui.</div>
            </div>
            <button type="button" id="btn-close-alert-sukses" class="text-emerald-500 hover:text-emerald-700 text-xs font-bold px-2 py-1" aria-label="Tutup pesan sukses">
                &times;
            </button>
        </div>

        {{-- Banner Alert Galat --}}
        <div
            id="alert-error"
            class="hidden p-4 text-sm font-medium text-rose-800 bg-rose-50 border border-rose-200 rounded-xl items-start gap-3 transition-all"
            role="alert"
        >
            <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="flex-1">
                <div class="font-semibold text-rose-900" id="title-error">Gagal memproses aturan BPJS</div>
                <div id="text-error" class="text-xs text-rose-700 mt-0.5">Silakan periksa kembali nilai tarif atau hak akses peran Anda.</div>
                <ul id="list-error" class="hidden mt-2 text-xs text-rose-700 list-disc list-inside space-y-1"></ul>
            </div>
            <button type="button" id="btn-close-alert-error" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1" aria-label="Tutup pesan galat">
                &times;
            </button>
        </div>

        {{-- Pemilih Peran Uji --}}
        <x-ui.card>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <div class="space-y-1.5">
                    <label for="select-auth-role" class="block text-xs font-semibold text-slate-700">
                        Peran uji (Bearer token mock)
                    </label>
                    <select
                        id="select-auth-role"
                        class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors cursor-pointer shadow-2xs"
                    >
                        <option value="mock-admin-payroll" selected>mock-admin-payroll &mdash; Admin Payroll (Baca &amp; Ubah)</option>
                        <option value="mock-payroll">mock-payroll &mdash; Petugas Payroll (Mode Baca-Saja)</option>
                        <option value="mock-manajemen">mock-manajemen &mdash; Manajemen (Mode Baca-Saja)</option>
                        <option value="mock-keuangan">mock-keuangan &mdash; Petugas Keuangan (Mode Baca-Saja)</option>
                    </select>
                </div>
                <div id="banner-role-info" class="p-3 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-blue-900 flex items-start gap-2.5 md:mt-5">
                    <svg class="w-4 h-4 text-current shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p id="text-role-info" class="text-blue-800/90 leading-relaxed">
                        Peran <strong>mock-admin-payroll</strong> dapat membaca daftar aturan, melihat riwayat, dan menyimpan perubahan tarif ke <span class="font-mono">PUT /api/payroll/v1/bpjs/{id}</span>.
                    </p>
                </div>
            </div>
        </x-ui.card>

        {{-- Bagian Kartu Edit Aturan Tarif BPJS --}}
        <section aria-labelledby="heading-aturan-bpjs" class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 id="heading-aturan-bpjs" class="text-base font-semibold text-slate-900 tracking-tight">
                        Konfigurasi tarif program BPJS
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tarif porsi karyawan dan perusahaan wajib berada pada rentang 0% hingga 100% (maksimal dua angka desimal).
                    </p>
                </div>
                <span id="badge-total-rules" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                    Memuat...
                </span>
            </div>

            {{-- Loading Rules --}}
            <div id="rules-state-loading" class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-10 text-center">
                <div class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-600">
                    <svg class="w-5 h-5 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Memuat daftar aturan BPJS dari server...</span>
                </div>
            </div>

            {{-- Error Rules --}}
            <div id="rules-state-error" class="hidden bg-white rounded-xl border border-rose-200 shadow-xs p-8 text-center space-y-3">
                <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="rules-error-title" class="text-sm font-semibold text-slate-900">Gagal memuat aturan BPJS</h3>
                    <p id="rules-error-message" class="text-xs text-slate-500 mt-1">Tidak dapat mengambil data aturan dari endpoint /api/payroll/v1/bpjs.</p>
                </div>
                <button
                    type="button"
                    id="btn-retry-rules"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-rose-600 rounded-lg hover:bg-rose-700 transition-colors shadow-2xs"
                >
                    Coba lagi
                </button>
            </div>

            {{-- Empty Rules --}}
            <div id="rules-state-empty" class="hidden bg-white rounded-xl border border-slate-200/90 shadow-xs p-8 text-center space-y-3">
                <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Belum ada aturan BPJS tersedia</h3>
                    <p class="text-xs text-slate-500 mt-1">Data master program BPJS di database masih kosong. Jalankan seeder BPJS atau periksa koneksi backend.</p>
                </div>
                <button
                    type="button"
                    id="btn-retry-rules-empty"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors shadow-2xs"
                >
                    Muat ulang
                </button>
            </div>

            {{-- Grid Kartu Form Edit Aturan BPJS --}}
            <div id="rules-list-grid" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-6"></div>
        </section>

        {{-- Bagian Tabel Riwayat Perubahan Tarif BPJS --}}
        <div id="riwayat-card-wrapper">
        <x-ui.card title="Riwayat perubahan tarif" badge="0 catatan" badgeType="neutral">
            <x-slot:headerRight>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        id="btn-refresh-riwayat"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-2xs disabled:opacity-50"
                    >
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Muat ulang riwayat</span>
                    </button>
                </div>
            </x-slot:headerRight>

            {{-- State Loading Riwayat --}}
            <div id="riwayat-state-loading" class="py-10 text-center">
                <div class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-600">
                    <svg class="w-5 h-5 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Memuat riwayat perubahan tarif BPJS...</span>
                </div>
            </div>

            {{-- State Kosong Riwayat --}}
            <div id="riwayat-state-empty" class="hidden py-10 text-center space-y-2">
                <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="text-sm font-semibold text-slate-900">Belum ada riwayat perubahan tarif</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Riwayat perubahan bersifat append-only dan akan muncul secara otomatis setelah admin payroll menyimpan perubahan tarif.
                </p>
            </div>

            {{-- State Error Riwayat --}}
            <div id="riwayat-state-error" class="hidden py-8 text-center space-y-3">
                <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="riwayat-error-title" class="text-sm font-semibold text-slate-900">Gagal memuat riwayat perubahan tarif</h3>
                    <p id="riwayat-error-message" class="text-xs text-slate-500 mt-1">Tidak dapat menghubungi endpoint /api/payroll/v1/bpjs/riwayat.</p>
                </div>
                <button
                    type="button"
                    id="btn-retry-riwayat"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-rose-600 rounded-lg hover:bg-rose-700 transition-colors shadow-2xs"
                >
                    Coba lagi
                </button>
            </div>

            {{-- State Sukses Riwayat --}}
            <div id="riwayat-state-content" class="hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-xs text-slate-500">
                    <span id="text-riwayat-summary">Menampilkan riwayat perubahan tarif BPJS terbaru.</span>
                    <span class="font-mono text-[11px] text-slate-400">GET /api/payroll/v1/bpjs/riwayat</span>
                </div>
                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table id="table-riwayat-bpjs" class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="px-4 py-3">Waktu Perubahan</th>
                                <th scope="col" class="px-4 py-3">Program</th>
                                <th scope="col" class="px-4 py-3">Porsi Karyawan</th>
                                <th scope="col" class="px-4 py-3">Porsi Perusahaan</th>
                                <th scope="col" class="px-4 py-3">Diubah Oleh</th>
                                <th scope="col" class="px-4 py-3">Request ID</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-riwayat-bpjs" class="divide-y divide-slate-100 bg-white"></tbody>
                    </table>
                </div>
            </div>
        </x-ui.card>
        </div>
    </div>
</x-layouts.app>
