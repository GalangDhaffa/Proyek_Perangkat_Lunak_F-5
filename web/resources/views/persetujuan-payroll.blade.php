<x-layouts.app>
    <x-slot:title>Persetujuan Payroll - Universal ERP</x-slot:title>
    <x-slot:sessionUser>Autentikasi simulasi &middot; API Laravel</x-slot:sessionUser>
    <x-slot:breadcrumb>Persetujuan payroll</x-slot:breadcrumb>
    <x-slot:pageTitle>Persetujuan payroll</x-slot:pageTitle>
    <x-slot:pageSubtitle>Hitung payroll periode, ajukan persetujuan, dan catat keputusan setuju atau tolak beserta riwayatnya.</x-slot:pageSubtitle>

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
                id="btn-nav-pratinjau"
                href="{{ url('/pratinjau-perhitungan' . $periodeQuery) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-2xs"
            >
                <span>Pratinjau perhitungan</span>
            </a>
            <a
                id="btn-nav-slip-gaji"
                href="{{ url('/slip-gaji' . $periodeQuery) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-2xs"
            >
                <span>Slip gaji</span>
            </a>
            <button
                type="button"
                id="btn-refresh-persetujuan"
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
        id="persetujuan-payroll-app"
        class="space-y-6"
        data-initial-periods='@json($periods ?? [])'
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
                <div class="font-semibold text-emerald-900" id="title-sukses">Operasi berhasil</div>
                <div id="text-sukses" class="text-xs text-emerald-700 mt-0.5">Status persetujuan payroll berhasil diperbarui.</div>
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
                <div class="font-semibold text-rose-900" id="title-error">Gagal memproses persetujuan</div>
                <div id="text-error" class="text-xs text-rose-700 mt-0.5">Periksa status periode, catatan keputusan, atau peran uji Anda.</div>
                <ul id="list-error" class="hidden mt-2 text-xs text-rose-700 list-disc list-inside space-y-1"></ul>
            </div>
            <button type="button" id="btn-close-alert-error" class="text-rose-500 hover:text-rose-700 text-xs font-bold px-2 py-1" aria-label="Tutup pesan galat">
                &times;
            </button>
        </div>

        {{-- Pemilih Periode & Peran Uji --}}
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs p-5 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                <div class="space-y-1.5">
                    <label for="select-periode" class="block text-xs font-semibold text-slate-700">
                        Periode payroll
                    </label>
                    <select
                        id="select-periode"
                        class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors cursor-pointer shadow-2xs"
                    >
                        @forelse($periods ?? [] as $p)
                            @php
                                $pUuid = $p->uuid ?: $p->id;
                                $isSelected = ($selectedPeriodeId && strtolower($selectedPeriodeId) === strtolower($pUuid)) || (!$selectedPeriodeId && $loop->first);
                            @endphp
                            <option value="{{ $pUuid }}" data-status="{{ $p->status }}" {{ $isSelected ? 'selected' : '' }}>
                                {{ $p->nama_periode ?: \App\Models\PayrollPeriod::generateNamaPeriode($p->tanggal_mulai) }} ({{ $p->status }})
                            </option>
                        @empty
                            <option value="" disabled selected>Belum ada periode tersimpan</option>
                        @endforelse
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
                        <option value="mock-payroll" selected>mock-payroll &mdash; Petugas Payroll (Hitung &amp; Ajukan)</option>
                        <option value="mock-approver">mock-approver &mdash; Approver Payroll (Setujui &amp; Tolak)</option>
                        <option value="mock-admin-payroll">mock-admin-payroll &mdash; Admin Payroll (Semua Aksi)</option>
                        <option value="mock-manajemen">mock-manajemen &mdash; Manajemen (Mode Baca-Saja)</option>
                    </select>
                </div>
            </div>

            <div id="banner-role-info" class="p-3 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-blue-900 flex items-start gap-2.5">
                <svg class="w-4 h-4 text-current shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p id="text-role-info" class="text-blue-800/90 leading-relaxed">
                    Peran <strong>mock-payroll</strong> (Petugas Payroll) dapat menjalankan aksi Hitung dan Ajukan persetujuan.
                </p>
            </div>
        </div>

        {{-- Panel Status & Aksi Persetujuan --}}
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 tracking-tight">Alur persetujuan periode</h2>
                    <p id="text-periode-ringkasan" class="text-xs text-slate-500 mt-0.5">Pilih periode untuk melihat status dan mencatat aksi persetujuan.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-slate-500 font-medium">Status periode:</span>
                    <span
                        id="badge-status-periode"
                        class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200"
                    >
                        -
                    </span>
                </div>
            </div>

            <div class="p-6 space-y-5">
                {{-- Ringkasan Hasil Hitung (muncul setelah Hitung berhasil) --}}
                <div id="panel-hasil-hitung" class="hidden p-4 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-blue-900">
                    <div class="font-semibold text-blue-950">Ringkasan perhitungan periode</div>
                    <p id="text-hasil-hitung" class="mt-1 text-blue-800"></p>
                </div>

                {{-- Catatan Keputusan --}}
                <div id="wrapper-catatan-keputusan" class="space-y-1.5">
                    <label for="textarea-catatan-keputusan" class="block text-sm font-medium text-slate-700">
                        Catatan keputusan
                        <span class="text-xs font-normal text-slate-500">(wajib diisi saat menolak persetujuan)</span>
                    </label>
                    <textarea
                        id="textarea-catatan-keputusan"
                        rows="3"
                        maxlength="2000"
                        placeholder="Contoh: Komponen lembur dan BPJS sudah diverifikasi, atau tulis alasan penolakan jika ditolak..."
                        class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                    ></textarea>
                    <p id="error-catatan-keputusan" class="hidden text-xs text-rose-600 font-medium"></p>
                </div>

                {{-- Tombol Aksi Alur Kerja --}}
                <div id="wrapper-aksi-keputusan" class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            id="btn-hitung-payroll"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 hover:text-blue-600 transition-colors shadow-2xs disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span>Hitung</span>
                        </button>
                        <button
                            type="button"
                            id="btn-ajukan-payroll"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 active:bg-blue-800 transition-colors shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span>Ajukan</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            id="btn-tolak-payroll"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-lg hover:bg-rose-100 transition-colors shadow-2xs disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span>Tolak</span>
                        </button>
                        <button
                            type="button"
                            id="btn-setujui-payroll"
                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 active:bg-emerald-800 transition-colors shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span>Setujui</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel Riwayat Keputusan --}}
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 tracking-tight">Riwayat keputusan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Catatan persetujuan dan penolakan yang tercatat pada periode terpilih.</p>
                </div>
                <span id="badge-total-keputusan" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                    0 entri
                </span>
            </div>

            <div id="state-riwayat-loading" class="hidden p-8 text-center text-sm text-slate-500">
                Memuat riwayat keputusan...
            </div>

            <div id="state-riwayat-kosong" class="hidden p-8 text-center text-sm text-slate-500">
                Belum ada riwayat keputusan untuk periode ini.
            </div>

            <div id="state-riwayat-tabel" class="overflow-x-auto">
                <table id="table-riwayat-keputusan" class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="px-6 py-3">Waktu</th>
                            <th class="px-6 py-3">Keputusan</th>
                            <th class="px-6 py-3">Diputuskan Oleh</th>
                            <th class="px-6 py-3">Catatan</th>
                            <th class="px-6 py-3">Request ID</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-riwayat-keputusan" class="divide-y divide-slate-100 text-sm text-slate-700"></tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    @endpush
</x-layouts.app>
