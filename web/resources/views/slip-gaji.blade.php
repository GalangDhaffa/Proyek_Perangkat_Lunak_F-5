<x-layouts.app>
    <x-slot:title>Slip Gaji - Universal ERP</x-slot:title>
    <x-slot:sessionUser>Autentikasi simulasi &middot; API Laravel</x-slot:sessionUser>
    <x-slot:breadcrumb>Slip gaji</x-slot:breadcrumb>
    <x-slot:pageTitle>Slip gaji</x-slot:pageTitle>
    <x-slot:pageSubtitle>Terbitkan slip gaji periode yang disetujui, terbitkan ulang dengan alasan koreksi, dan unduh PDF slip.</x-slot:pageSubtitle>

    <x-slot:headerActions>
        @php
            $periodeQuery = $selectedPeriodeId ? '?periodeId=' . urlencode($selectedPeriodeId) : '';
        @endphp
        <div class="flex flex-wrap items-center gap-2">
            <span id="badge-api-mode" class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-700 bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-full">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span>
                API Laravel &middot; SQLite
            </span>
            <a
                id="btn-nav-persetujuan"
                href="{{ url('/persetujuan-payroll' . $periodeQuery) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-2xs"
            >
                <span>Persetujuan payroll</span>
            </a>
            <button
                type="button"
                id="btn-refresh-slip"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-2xs disabled:opacity-50"
            >
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Muat ulang</span>
            </button>
            <button
                type="button"
                id="btn-terbitkan-slip"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 active:bg-blue-800 transition-colors shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Terbitkan Slip</span>
            </button>
        </div>
    </x-slot:headerActions>

    <div
        id="slip-gaji-app"
        class="space-y-6"
        data-initial-periods='@json($periods ?? [])'
        data-selected-periode-id="{{ $selectedPeriodeId ?? '' }}"
        data-selected-employee-id="{{ $selectedEmployeeId ?? '' }}"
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
                <div class="font-semibold text-emerald-900" id="title-sukses">Operasi berhasil</div>
                <div id="text-sukses" class="text-xs text-emerald-700 mt-0.5">Data slip gaji berhasil diperbarui.</div>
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
                <div class="font-semibold text-rose-900" id="title-error">Gagal memproses slip gaji</div>
                <div id="text-error" class="text-xs text-rose-700 mt-0.5">Periksa status periode, alasan koreksi, atau peran uji Anda.</div>
                <ul id="list-error" class="hidden mt-2 text-xs text-rose-700 list-disc list-inside space-y-1"></ul>
            </div>
            <button type="button" id="btn-close-alert-error" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1" aria-label="Tutup pesan galat">
                &times;
            </button>
        </div>

        {{-- Filter Periode & Peran Uji --}}
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <div class="space-y-1.5">
                    <label for="select-periode" class="block text-xs font-semibold text-slate-700">
                        Filter periode
                    </label>
                    <select
                        id="select-periode"
                        class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors cursor-pointer shadow-2xs"
                    >
                        <option value="semua" {{ !$selectedPeriodeId && ($periods ?? collect())->isEmpty() ? 'selected' : '' }}>
                            Semua periode
                        </option>
                        @foreach($periods ?? [] as $p)
                            @php
                                $pUuid = $p->uuid ?: $p->id;
                                $isSelected = ($selectedPeriodeId && strtolower($selectedPeriodeId) === strtolower($pUuid)) || (!$selectedPeriodeId && $loop->first);
                            @endphp
                            <option value="{{ $pUuid }}" {{ $isSelected ? 'selected' : '' }}>
                                {{ $p->nama_periode ?: \App\Models\PayrollPeriod::generateNamaPeriode($p->tanggal_mulai) }} ({{ $p->status }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="select-auth-role" class="block text-xs font-semibold text-slate-700">
                        Peran uji (Bearer token mock)
                    </label>
                    <select
                        id="select-auth-role"
                        class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors cursor-pointer shadow-2xs"
                    >
                        <option value="mock-payroll" selected>mock-payroll &mdash; Petugas Payroll (Terbitkan, Koreksi &amp; Baca)</option>
                        <option value="mock-admin-payroll">mock-admin-payroll &mdash; Admin Payroll (Terbitkan, Koreksi &amp; Baca)</option>
                        <option value="mock-manajemen">mock-manajemen &mdash; Manajemen (Mode Baca-Saja &amp; Unduh PDF)</option>
                        <option value="mock-keuangan">mock-keuangan &mdash; Petugas Keuangan (Mode Baca-Saja &amp; Unduh PDF)</option>
                        <option value="mock-approver">mock-approver &mdash; Approver Payroll (Mode Baca-Saja &amp; Unduh PDF)</option>
                        <option value="mock-karyawan">mock-karyawan &mdash; Karyawan 1 (Baca &amp; Unduh Milik Sendiri)</option>
                        <option value="mock-karyawan-2">mock-karyawan-2 &mdash; Karyawan 2 (Baca &amp; Unduh Milik Sendiri)</option>
                    </select>
                </div>
            </div>

            <div id="banner-role-info" class="p-3 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-blue-900 flex items-start gap-2.5">
                <svg class="w-4 h-4 text-current shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p id="text-role-info" class="text-blue-800/90 leading-relaxed">
                    Peran <strong>mock-payroll</strong> (Petugas Payroll) dapat menerbitkan slip, menerbitkan ulang (koreksi), serta membaca dan mengunduh PDF.
                </p>
            </div>
        </div>

        {{-- Panel Inline Koreksi / Terbitkan Ulang Slip --}}
        <div id="panel-koreksi-slip" class="hidden bg-amber-50/60 border border-amber-200 rounded-xl p-5 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-amber-950">Terbitkan Ulang Slip (Koreksi)</h3>
                    <p id="text-target-koreksi" class="text-xs text-amber-800 mt-0.5">Masukkan alasan koreksi untuk menerbitkan versi baru slip.</p>
                </div>
                <button type="button" id="btn-batal-koreksi" class="text-xs font-semibold text-amber-700 hover:text-amber-900 px-2 py-1">
                    Batal
                </button>
            </div>
            <div class="space-y-1.5">
                <label for="input-alasan-koreksi" class="block text-xs font-semibold text-slate-700">
                    Alasan koreksi <span class="text-rose-600">*</span>
                </label>
                <textarea
                    id="input-alasan-koreksi"
                    rows="2"
                    maxlength="2000"
                    placeholder="Contoh: Penyesuaian nominal tunjangan lembur setelah verifikasi ulang."
                    class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                ></textarea>
                <p id="error-alasan-koreksi" class="hidden text-xs text-rose-600 font-medium"></p>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button
                    type="button"
                    id="btn-konfirmasi-koreksi"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-amber-600 rounded-lg hover:bg-amber-700 transition-colors shadow-xs disabled:opacity-50"
                >
                    <span>Terbitkan Ulang</span>
                </button>
            </div>
        </div>

        {{-- Tabel Slip Gaji Terbit --}}
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 tracking-tight">Daftar slip gaji terbit</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Menampilkan versi aktif terbaru setiap slip beserta aksi koreksi dan unduh PDF.</p>
                </div>
                <span id="badge-total-slip" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                    0 slip
                </span>
            </div>

            <div id="state-slip-loading" class="hidden p-8 text-center text-sm text-slate-500">
                Memuat daftar slip gaji...
            </div>

            <div id="state-slip-kosong" class="hidden p-8 text-center text-sm text-slate-500">
                Belum ada slip gaji yang diterbitkan untuk filter dan peran terpilih.
            </div>

            <div id="state-slip-tabel" class="overflow-x-auto">
                <table id="table-slip-gaji" class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="px-6 py-3">Karyawan</th>
                            <th class="px-6 py-3">Periode</th>
                            <th class="px-6 py-3">Versi Aktif</th>
                            <th class="px-6 py-3">Gaji Bersih</th>
                            <th class="px-6 py-3">Alasan Koreksi</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-slip-gaji" class="divide-y divide-slate-100 text-sm text-slate-700"></tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    @endpush
</x-layouts.app>
