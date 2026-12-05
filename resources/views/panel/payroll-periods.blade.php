<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur Periode — AIKu Studio</title>
    <link rel="icon" href="/favicon.ico">
    <link rel="stylesheet" href="/assets/style.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="portal admin-theme flex min-h-screen bg-slate-50 text-slate-900"
      x-data="{ sidebarOpen: window.innerWidth >= 768 && localStorage.getItem('aiku_sidebar_open') !== 'false' }">
    @include('layouts.sidebar')

    <main id="admin-content" class="h-screen min-w-0 flex-1 overflow-y-auto">
        <header class="flex min-h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
            <button type="button" @click="sidebarOpen = !sidebarOpen" aria-controls="workspace-sidebar"
                    :aria-expanded="sidebarOpen" aria-label="Buka atau tutup menu"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg hover:bg-slate-100">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="text-sm font-semibold text-slate-600">Payroll &amp; Keuangan</span>
        </header>

        <div class="mx-auto max-w-4xl space-y-5 px-4 py-6 sm:px-6">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Atur Periode</h1>
                <p class="mt-1 text-sm text-slate-600">Ubah tanggal akhir periode. Slip, pembayaran, dan bagi hasil yang sudah tersimpan tetap utuh.</p>
            </div>

            @if (session('status'))
                <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <ul role="alert" class="list-inside list-disc rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif

            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="current-period">
                <p class="text-sm font-semibold text-emerald-800">Periode berjalan</p>
                <h2 id="current-period" class="mt-1 text-xl font-bold">{{ $current['name'] }}</h2>
                <p class="mt-1 text-sm text-slate-600">Jadwal normal tanggal 16–15. Hari setelah tanggal akhir masuk periode berikutnya.</p>

                @if ($restriction)
                    <p role="alert" class="mt-4 text-sm font-semibold text-amber-900">{{ $restriction }}</p>
                    <a href="{{ route('payroll.calendar') }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-bold text-emerald-800 underline">Kembali ke Atur Periode</a>
                @elseif ($cancel)
                    <div class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                        <h3 class="font-bold">Batalkan penyesuaian?</h3>
                        <p class="text-sm text-slate-700">Batas periode akan kembali ke {{ $cancel->original_end_date }} (WITA). Riwayat pembatalan tetap tercatat.</p>
                        <form method="post" action="{{ route('payroll.calendar.destroy', $cancel) }}" class="flex flex-wrap gap-3">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="revision" value="{{ $cancel->revision }}">
                            <button class="min-h-11 rounded-xl bg-red-700 px-4 text-sm font-bold text-white hover:bg-red-800">Ya, batalkan penyesuaian</button>
                            <a href="{{ route('payroll.calendar') }}" class="inline-flex min-h-11 items-center px-2 text-sm font-bold text-slate-700">Kembali</a>
                        </form>
                    </div>
                @else
                    <div class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                        <h3 class="font-bold">{{ $edit ? 'Edit tanggal akhir periode' : 'Akhiri periode lebih awal' }}</h3>
                        @if ($original['startDate'] > $maxDate)
                            <p class="text-sm text-slate-600">Belum ada hari yang selesai dalam periode ini.</p>
                        @else
                            <form method="get" action="{{ route('payroll.calendar') }}#pratinjau" class="flex flex-wrap items-end gap-3">
                                @if ($edit)<input type="hidden" name="edit" value="{{ $edit->id }}">@endif
                                <div>
                                    <label for="end-date" class="mb-1 block text-sm font-semibold">Tanggal akhir (WITA)</label>
                                    <input id="end-date" type="date" name="end_date" required min="{{ $original['startDate'] }}" max="{{ $maxDate }}"
                                           value="{{ request('end_date', $edit?->end_date ?? $maxDate) }}"
                                           class="min-h-11 rounded-lg border border-slate-300 bg-white px-3 text-sm">
                                    <p class="mt-1 text-xs text-slate-600">Pilih hari yang sudah selesai.</p>
                                </div>
                                <button class="min-h-11 rounded-xl bg-slate-100 px-4 text-sm font-bold hover:bg-slate-200">Lihat Pratinjau</button>
                                @if ($edit)<a href="{{ route('payroll.calendar') }}" class="inline-flex min-h-11 items-center px-2 text-sm font-bold text-slate-700">Batal Edit</a>@endif
                            </form>
                        @endif
                    </div>
                @endif
            </section>

            @if ($plan && !$cancel)
                <section id="pratinjau" class="scroll-mt-4 rounded-2xl border border-emerald-200 bg-white p-5 sm:p-6" aria-labelledby="preview-title">
                    <h2 id="preview-title" class="text-lg font-bold">Pratinjau batas periode</h2>
                    <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50 p-3"><dt class="text-sm text-slate-600">Periode yang diakhiri</dt><dd class="mt-1 font-bold">{{ $plan['period']['name'] }}</dd></div>
                        <div class="rounded-xl bg-emerald-50 p-3"><dt class="text-sm text-emerald-900">Periode berikutnya</dt><dd class="mt-1 font-bold">{{ $plan['next']['name'] }}</dd></div>
                    </dl>
                    @if ($plan['overlaps'])
                        <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
                            Ada {{ $plan['overlaps'] }} rentang dokumen tersimpan yang bersinggungan. Dokumen itu tetap di arsipnya. Cek sebelum memproses pembayaran baru.
                        </p>
                    @endif
                    <form class="mt-4 space-y-3" method="post" action="{{ $edit ? route('payroll.calendar.update', $edit) : route('payroll.calendar.store') }}">
                        @csrf
                        @if ($edit) @method('PATCH') @endif
                        <input type="hidden" name="version" value="{{ $plan['version'] }}">
                        <input type="hidden" name="end_date" value="{{ $plan['period']['endDate'] }}">
                        <div>
                            <label for="period-reason" class="mb-1 block text-sm font-semibold">Alasan perubahan</label>
                            <input id="period-reason" name="reason" required maxlength="500" value="{{ old('reason', $edit?->reason) }}"
                                   class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm">
                        </div>
                        <button class="min-h-11 rounded-xl bg-emerald-800 px-4 text-sm font-bold text-white hover:bg-emerald-900">{{ $edit ? 'Simpan Revisi' : 'Simpan Tanggal Akhir' }}</button>
                    </form>
                </section>
            @endif

            <section id="riwayat" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="history-title">
                <h2 id="history-title" class="text-lg font-bold">Riwayat penyesuaian</h2>
                <ul class="mt-2 divide-y divide-slate-200">
                    @forelse ($history as $rule)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $rule->start_date }} — {{ $rule->end_date }} <span class="text-xs text-slate-600">{{ $rule->trashed() ? '(Dibatalkan)' : '' }}</span></p>
                                <p class="break-words text-sm text-slate-600">{{ $rule->reason }} @if ($rule->revision > 1) · Revisi {{ $rule->revision }} @endif</p>
                                @if (!$rule->trashed() && $rule->id === $latest?->id && $latestRestriction)
                                    <p class="mt-1 text-xs text-slate-600">{{ $latestRestriction }}</p>
                                @endif
                            </div>
                            @if (!$rule->trashed() && $rule->id === $latest?->id && !$latestRestriction)
                                <div class="flex gap-2">
                                    <a href="{{ route('payroll.calendar', ['edit' => $rule->id]) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 px-3 text-sm font-semibold">Edit</a>
                                    <a href="{{ route('payroll.calendar', ['cancel' => $rule->id]) }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-red-700">Batalkan</a>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-600">Belum ada penyesuaian periode.</li>
                    @endforelse
                </ul>
                {{ $history->links() }}
            </section>
        </div>
    </main>
</body>
</html>
