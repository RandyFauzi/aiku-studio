<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AIKu Studio - Rekaman Tugas</title>
    <meta name="theme-color" content="#edf6d9">
    <link rel="preload" href="/fonts/manrope-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="AIKu Studio">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    
    <style>
        [x-cloak] { display: none !important; }
        .tiket-datepicker-popover {
            width: 320px !important;
            max-width: calc(100vw - 2rem) !important;
        }
        @media (min-width: 768px) {
            .tiket-datepicker-popover {
                width: 640px !important;
                max-width: 640px !important;
            }
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        .badge-accepted {
            background-color: #E6F9F0;
            color: #059669;
            border: 1px solid #A7F3D0;
        }
        .badge-pending {
            background-color: #FFF7ED;
            color: #D97706;
            border: 1px solid #FDE68A;
        }
        .badge-canceled {
            background-color: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }
        .badge-paid {
            background-color: #E6F9F0;
            color: #059669;
            border: 1px solid #A7F3D0;
        }
        .badge-unpaid {
            background-color: #F8FAFC;
            color: #64748B;
            border: 1px solid #E2E8F0;
        }

        /* Synchronization progress animation */
        .progress-shimmer {
            background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.4) 50%, rgba(255,255,255,0) 100%);
            animation: shimmer 1.5s infinite;
        }
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        .pulse-path {
            stroke-dasharray: 60;
            stroke-dashoffset: 60;
            animation: dash 1.5s linear infinite;
        }
        @keyframes dash {
            to {
                stroke-dashoffset: 0;
            }
        }
    </style>
<meta name="csrf-token" content="{{ csrf_token() }}">
    <script>window.AIKU_CONFIG = { hourlyRate: @json(config('payroll.hourly_rate')) };</script>
    <script src="/assets/session.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="portal admin-theme bg-[#F4F6F8] text-[#1E293B] min-h-screen font-sans flex antialiased" x-data="modernRecordingsApp()" x-init="initApp()" @recording-owner-confirmed.window="selectedIds = []; fetchRecordings(pagination.page)" x-cloak>

    <!-- LEFT SIDEBAR -->
    @include('layouts.sidebar')

    <!-- MAIN APP CONTENT AREA -->
    <main id="admin-content" class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto bg-[#F4F6F8]">
        
        <!-- TOP APP HEADER -->
        <header class="h-20 bg-white border-b border-slate-200/80 px-4 sm:px-6 flex items-center justify-between shrink-0 sticky top-0 z-20">
            
            <!-- Left: Toggle Sidebar -->
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = !sidebarOpen" class="p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition" title="Buka atau tutup menu" aria-label="Buka atau tutup menu" aria-controls="workspace-sidebar" :aria-expanded="sidebarOpen">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
            </div>

            <!-- Right Header Controls: Bot, Auto-Sync, Exit, Admin -->
            <div class="flex items-center gap-3">

                <!-- REALTIME BOT RUNNING PILL (Click to open Bot progress tracker) -->
                <button x-show="isSyncing || botProgress.isRunning" 
                        @click="openConsoleModal()"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        class="flex items-center gap-2 bg-gradient-to-r from-emerald-950/90 to-slate-900 border border-emerald-500/50 hover:border-emerald-400 text-emerald-300 px-3 py-1.5 rounded-xl text-xs font-semibold shadow-lg shadow-emerald-950/50 transition cursor-pointer group"
                        title="Klik untuk melihat progress realtime & robot bot">
                    <!-- Mini beacon -->
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                    </span>
                    <span class="text-slate-300 group-hover:text-white transition hidden xs:inline">Bot Live:</span>
                    <span class="font-extrabold font-mono text-emerald-400 text-sm" x-text="(botProgress.percent || 0) + '%'"></span>
                    <span class="text-[11px] text-slate-400 font-mono hidden md:inline" x-show="botProgress.totalAccounts" x-text="'[' + (botProgress.currentIndex || 0) + '/' + botProgress.totalAccounts + ']'"></span>
                    <svg class="w-3.5 h-3.5 text-emerald-400 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </button>

                <!-- LAST SYNC TIME BADGE (Indikator Waktu Update Terakhir) -->
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-xs text-slate-700 hover:border-slate-300 transition"
                     :title="'Data rekaman terakhir ditarik bot pada: ' + formattedLastUpdateFull">
                    <div class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></div>
                    <div class="text-[11px] leading-tight">
                        <div class="text-[10px] text-slate-400 font-medium">Terakhir Update:</div>
                        <div class="font-bold text-slate-800 font-mono tracking-tight" x-text="formattedLastUpdate">--:-- WITA</div>
                    </div>
                </div>

                <!-- 1. Tombol Bot AIKu Studio & Auto-Sync Popover -->
                <div class="relative flex items-center bg-slate-900 rounded-xl p-0.5 shadow-xs border border-slate-800">
                    <!-- Main Action: Jalankan Bot Sekarang (Khusus 1618 Robotics) -->
                    <button @click="triggerSyncAtlas('1618')" :disabled="isSyncing" 
                            class="flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3.5 py-2 text-xs md:text-sm font-semibold text-white hover:text-emerald-300 transition disabled:opacity-50"
                            title="Jalankan Sinkronisasi Bot AIKu Studio (1618 Robotics)">
                        <svg :class="isSyncing ? 'animate-spin text-emerald-400' : 'text-emerald-400'" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        <span x-text="isSyncing ? ('Sinkron: ' + (botProgress.percent || 0) + '%') : (window.innerWidth < 640 ? 'Bot 1618' : 'Bot AIKu Studio')"></span>
                    </button>

                    <!-- Divider -->
                    <div class="h-5 w-[1px] bg-slate-700"></div>

                    <!-- Dropdown Toggle for Auto-Sync & Manual Source Selection -->
                    <button @click="showAutoSyncModal = !showAutoSyncModal" 
                            class="px-2 py-2 text-slate-300 hover:text-white transition flex items-center gap-1.5"
                            title="Menu Pilihan Sinkronisasi (Pilih Sumber / Auto-Sync)">
                        <span class="w-2 h-2 rounded-full" :class="autoSync.enabled ? 'bg-emerald-400 animate-pulse' : 'bg-slate-500'"></span>
                        <span x-show="pending1618Workers.length > 0" x-cloak
                              class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black leading-none"
                              x-text="pending1618Workers.length"
                              title="Ada email baru yang belum didaftarkan ke 1618"></span>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="showAutoSyncModal ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>

                    <!-- Auto-Sync & Manual Source Popover Menu -->
                    <div x-show="showAutoSyncModal" @click.outside="showAutoSyncModal = false"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="absolute right-0 top-12 w-80 bg-white rounded-2xl shadow-2xl border border-slate-100 p-4 z-50 text-slate-800 text-xs">
                        
                        <!-- 1. Pilihan Sumber Sinkron Manual -->
                        <div class="pb-3 border-b border-slate-100 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="font-bold text-slate-900 text-sm">Sinkronkan Manual</div>
                                <span class="text-[10px] text-slate-400">Pilih sumber</span>
                            </div>
                            <div class="space-y-1.5">
                                <!-- Opsi A: 1618 Robotics Saja (Utama / Default) -->
                                <button type="button" @click="showAutoSyncModal = false; triggerSyncAtlas('1618')" :disabled="isSyncing"
                                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold transition disabled:opacity-50 text-left shadow-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                                        <span>1618 Robotics (Utama)</span>
                                    </div>
                                    <span class="text-[10px] text-sky-400 font-mono font-bold">1618 Saja</span>
                                </button>
                                
                                <div class="grid grid-cols-2 gap-1.5">
                                    <!-- Opsi B: Verbos Saja (Manual) -->
                                    <button type="button" @click="showAutoSyncModal = false; triggerSyncAtlas('verbos')" :disabled="isSyncing"
                                            class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold transition disabled:opacity-50"
                                            title="Tarik data rekaman khusus Verbos secara manual">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span>Verbos (Manual)</span>
                                    </button>

                                    <!-- Opsi C: Semua Sumber (Manual) -->
                                    <button type="button" @click="showAutoSyncModal = false; triggerSyncAtlas('all')" :disabled="isSyncing"
                                            class="flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 font-bold transition disabled:opacity-50"
                                            title="Tarik data kedua sumber (Verbos + 1618) secara manual">
                                        <span class="text-amber-500 text-xs">⚡</span>
                                        <span>Semua Sumber</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- 1b. Daftarkan Email Baru ke Roster 1618 -->
                        <div class="py-3 border-b border-slate-100 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="font-bold text-slate-900 text-xs">Worker Baru 1618</div>
                                <span x-show="pending1618Workers.length > 0"
                                      class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold"
                                      x-text="pending1618Workers.length + ' belum terdaftar'"></span>
                                <span x-show="pending1618Workers.length === 0"
                                      class="text-[10px] text-emerald-600 font-semibold">Semua terdaftar</span>
                            </div>

                            <template x-if="pending1618Workers.length > 0">
                                <div class="p-2 rounded-xl bg-amber-50/70 border border-amber-200/70 text-[11px] text-amber-900 font-mono break-all max-h-20 overflow-y-auto"
                                     x-text="pending1618Workers.join(', ')"></div>
                            </template>

                            <button type="button"
                                    @click="addNewWorkersTo1618()"
                                    :disabled="adding1618Workers || pending1618Workers.length === 0"
                                    class="w-full flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl font-bold text-xs transition shadow-2xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                    :class="pending1618Workers.length > 0 ? 'bg-amber-500 hover:bg-amber-600 text-white' : 'bg-slate-100 text-slate-500'">
                                <svg x-show="adding1618Workers" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <span x-text="adding1618Workers ? 'Mendaftarkan ke 1618...' : (pending1618Workers.length > 0 ? '+ Add New Email (' + pending1618Workers.length + ')' : 'Add New Email ke 1618')"></span>
                            </button>
                        </div>

                        <!-- 2. Pengaturan Jadwal Auto-Sync (Khusus 1618) -->
                        <div class="flex items-center justify-between py-3 border-b border-slate-100">
                            <div>
                                <div class="font-bold text-slate-900 text-sm">Jadwal Auto-Sync</div>
                                <div class="text-[11px] text-slate-400">Jadwal otomatis khusus 1618 Robotics</div>
                            </div>
                            <!-- Switch -->
                            <button @click="toggleAutoSync()" class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none" :class="autoSync.enabled ? 'bg-[#00B090]' : 'bg-slate-200'">
                                <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-lg ring-0 transition duration-200 ease-in-out" :class="autoSync.enabled ? 'translate-x-5' : 'translate-x-0'"></span>
                            </button>
                        </div>

                        <!-- Interval Selection -->
                        <div class="py-3 border-b border-slate-100 space-y-2">
                            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Interval Waktu</div>
                            <div class="grid grid-cols-4 gap-1.5">
                                <button @click="changeAutoSyncInterval(5)" class="py-1.5 rounded-lg font-medium text-center border transition" :class="autoSync.intervalMinutes === 5 ? 'bg-emerald-50 border-[#00B090] text-[#009B7E] font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">5m</button>
                                <button @click="changeAutoSyncInterval(15)" class="py-1.5 rounded-lg font-medium text-center border transition" :class="autoSync.intervalMinutes === 15 ? 'bg-emerald-50 border-[#00B090] text-[#009B7E] font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">15m</button>
                                <button @click="changeAutoSyncInterval(30)" class="py-1.5 rounded-lg font-medium text-center border transition" :class="autoSync.intervalMinutes === 30 ? 'bg-emerald-50 border-[#00B090] text-[#009B7E] font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">30m</button>
                                <button @click="changeAutoSyncInterval(60)" class="py-1.5 rounded-lg font-medium text-center border transition" :class="autoSync.intervalMinutes === 60 ? 'bg-emerald-50 border-[#00B090] text-[#009B7E] font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">1 Jam</button>
                            </div>
                        </div>

                        <!-- Status & Next Run -->
                        <div class="py-2.5 text-[11px] space-y-1.5 text-slate-500 border-b border-slate-100">
                            <div class="flex justify-between">
                                <span>Status Jadwal:</span>
                                <span class="font-semibold" :class="autoSync.enabled ? 'text-emerald-600' : 'text-slate-400'" x-text="autoSync.enabled ? 'Aktif (' + autoSync.intervalMinutes + ' Menit Sekali)' : 'Non-aktif'"></span>
                            </div>
                            <div class="flex justify-between" x-show="autoSync.enabled && autoSync.nextRun">
                                <span>Sinkron Berikutnya:</span>
                                <span class="font-semibold text-slate-700" x-text="formatTimeOnly(autoSync.nextRun)"></span>
                            </div>
                            <div class="flex justify-between items-center pt-0.5">
                                <span>Terakhir Diperbarui:</span>
                                <span class="font-bold text-slate-800 font-mono text-[11px]" x-text="formattedLastUpdateFull"></span>
                            </div>
                        </div>

                        <!-- Button View Console Log -->
                        <button @click="showAutoSyncModal = false; openConsoleModal()" class="w-full mt-2 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-center transition flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span>Lihat Console Log Terminal</span>
                        </button>
                    </div>
                </div>

                <!-- 3. Terminal Log Button -->
                <button @click="openConsoleModal()" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition relative" title="Buka Log Terminal">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                </button>
                

            </div>

        </header>

        <!-- PAGE BODY CONTAINER -->
        <div class="w-full max-w-full px-3 sm:px-5 lg:px-7 py-5 space-y-6">

            <!-- BREADCRUMB & TOP ACTIONS ROW -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs text-slate-400 mb-1 font-medium">
                        <span>Studio</span>
                        <span>/</span>
                        <span class="text-slate-700 font-semibold">Rekaman Tugas</span>
                    </div>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Validasi Tugas & Rekaman</h1>
                </div>

                <!-- Action Controls: Avatars Stack, Tandai Akun Ini, Slip Gaji -->
                <div class="flex items-center gap-3 flex-wrap">
                    
                    <!-- Avatar Stack (+8 Members) -->
                    <div class="flex items-center -space-x-2 mr-2">
                        <template x-for="(w, idx) in quickWorkers.slice(0, 4)" :key="idx">
                            <div class="w-8 h-8 rounded-full border-2 border-white flex items-center justify-center text-[10px] font-bold text-white shadow-xs"
                                 :class="['bg-emerald-600', 'bg-teal-600', 'bg-indigo-600', 'bg-blue-600'][idx % 4]"
                                 :title="w.name"
                                 x-text="w.initials">
                            </div>
                        </template>
                        <div class="w-8 h-8 rounded-full border-2 border-white bg-slate-800 text-white flex items-center justify-center text-[10px] font-bold shadow-xs">
                            +5
                        </div>
                    </div>

                    <!-- Tandai Akun Ini -->
                    <button x-show="filters.email !== 'all'" 
                            @click="openQuickAssignAccountModal()"
                            class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 px-3.5 py-2 rounded-xl text-xs font-semibold transition shadow-2xs flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#00B090]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Tandai Semua di Akun Ini</span>
                    </button>

                    <!-- Kelola Akun Studio -->
                    <button @click="openAccountsModal()" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 px-3.5 py-2 rounded-xl text-xs font-semibold transition shadow-2xs flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#00B090]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        <span>Akun Studio (<span x-text="accountsList.length"></span>)</span>
                    </button>

                    <!-- Export Excel -->
                    <button @click="refreshStatsOnly()" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 px-3.5 py-2 rounded-xl text-xs font-semibold transition shadow-2xs flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        <span>Refresh Data</span>
                    </button>

                    <!-- Primary Action: + Slip Gaji -->
                    <a href="/create" class="bg-[#00B090] hover:bg-[#009B7E] text-white px-3 sm:px-4 py-2 rounded-xl text-xs md:text-sm font-semibold transition shadow-sm shadow-[#00B090]/25 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        <span class="hidden sm:inline">Buat Slip Gaji</span>
                        <span class="sm:hidden">+ Slip</span>
                    </a>

                </div>
            </div>

            <!-- STATISTIC SUMMARY CARDS (EXACT DRIBBLE / HUGO STYLE) -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                
                <!-- CARD 1: MULTI-METRIC (Total Estimasi Durasi Billable / Pending / Canceled) -->
                <div class="md:col-span-6 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-xs font-bold text-slate-500 mb-4">
                            <span>Total Estimasi Durasi Jam Kerja</span>
                            <div class="flex items-center gap-1 text-[11px] text-slate-400 font-normal">
                                <span x-text="formatWITA(new Date())"></span>
                            </div>
                        </div>

                        <!-- 3 Metric Columns -->
                        <div class="grid grid-cols-3 gap-4 py-1">
                            <!-- Approved / Billable -->
                            <div>
                                <div class="text-2xl font-black text-slate-900 tracking-tight" x-text="formatDuration(stats.billableMinutes)"></div>
                                <div class="flex items-center gap-1.5 text-xs text-emerald-600 font-semibold mt-1">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span>Approved</span>
                                </div>
                            </div>
                            <!-- Pending -->
                            <div>
                                <div class="text-2xl font-black text-slate-900 tracking-tight" x-text="formatDuration(stats.pendingMinutes)"></div>
                                <div class="flex items-center gap-1.5 text-xs text-amber-600 font-semibold mt-1">
                                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                    <span>Pending</span>
                                </div>
                            </div>
                            <!-- Canceled / Rejected -->
                            <div>
                                <div class="text-2xl font-black text-slate-900 tracking-tight" x-text="formatDuration(stats.rejectedMinutes)"></div>
                                <div class="flex items-center gap-1.5 text-xs text-rose-600 font-semibold mt-1">
                                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                    <span>Canceled</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                        <span>Akumulasi Total: <strong class="text-slate-700 font-bold" x-text="formatDuration(stats.totalMinutes)"></strong></span>
                        <span class="text-[11px] text-[#00B090] font-semibold">Verbos Realtime Data</span>
                    </div>
                </div>

                <!-- CARD 2: TOTAL REKAMAN (Big Counter + Growth Badge) -->
                <div class="md:col-span-3 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                        <span>Total Rekaman</span>
                        <span class="text-slate-300 font-bold">•••</span>
                    </div>

                    <div class="my-auto py-2 flex items-baseline justify-between">
                        <div class="text-4xl font-black text-slate-900 tracking-tight" x-text="stats.totalRecords"></div>
                        <div class="flex items-center gap-1 bg-[#EDFAF8] text-[#009B7E] text-xs font-bold px-2 py-1 rounded-lg border border-emerald-100">
                            <svg class="w-3.5 h-3.5 text-[#00B090]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"></path></svg>
                            <span>100% Verbos</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                        <span>Terbayar: <strong class="text-emerald-600" x-text="stats.paidCount + ' Slip'"></strong></span>
                        <span>Belum: <strong class="text-amber-600" x-text="stats.belumRekapCount"></strong></span>
                    </div>
                </div>

                <!-- CARD 3: TOTAL MEMBER / DITUGASKAN -->
                <div class="md:col-span-3 bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                        <span>Status Penugasan Tim</span>
                        <span class="text-slate-300 font-bold">•••</span>
                    </div>

                    <div class="my-auto py-2 flex items-center justify-between">
                        <div>
                            <div class="text-4xl font-black text-slate-900 tracking-tight" x-text="stats.assignedCount"></div>
                            <div class="text-xs text-slate-400 font-medium mt-0.5">rekaman ditugaskan</div>
                        </div>

                        <!-- Avatars Stack -->
                        <div class="flex items-center -space-x-2">
                            <template x-for="(w, idx) in quickWorkers.slice(0, 3)" :key="idx">
                                <div class="w-8 h-8 rounded-full border-2 border-white flex items-center justify-center text-[10px] font-bold text-white shadow-xs"
                                     :class="['bg-emerald-600', 'bg-indigo-600', 'bg-teal-600'][idx % 3]"
                                     :title="w.name"
                                     x-text="w.initials">
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                        <span>Belum Ditugaskan:</span>
                        <span class="text-rose-600 font-bold" x-text="stats.unassignedCount + ' rekaman'"></span>
                    </div>
                </div>

            </div>

            <!-- FILTER & SEARCH CONTROLS ROW -->
            <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/80 shadow-xs flex flex-col gap-2.5">
                
                <!-- Top Row: Search Box + View Toggle & Reset -->
                <div class="flex items-center justify-between gap-2 w-full">
                    <!-- Search Input -->
                    <div class="relative flex-1 min-w-0">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" 
                               x-model="filters.search" 
                               @keyup.enter="applyFilters(1)"
                               placeholder="Cari ID, task, pekerja..." 
                               class="w-full pl-9 pr-7 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-[#00B090] transition">
                        <button x-show="filters.search" @click="filters.search = ''; applyFilters(1)" class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-600">✕</button>
                    </div>

                    <!-- Right: View Toggle & Reset Controls -->
                    <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                        <!-- View Toggle: List / Grid -->
                        <div class="flex items-center bg-slate-100 rounded-xl p-0.5 border border-slate-200/60 shadow-2xs">
                            <button type="button"
                                    @click="viewMode = 'list'"
                                    :class="viewMode === 'list' ? 'bg-white text-slate-800 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-800 font-medium'"
                                    class="px-2.5 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" :class="viewMode === 'list' ? 'text-[#00B090]' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                                <span class="hidden sm:inline">List</span>
                            </button>
                            <button type="button"
                                    @click="viewMode = 'grid'"
                                    :class="viewMode === 'grid' ? 'bg-white text-slate-800 font-bold shadow-2xs' : 'text-slate-500 hover:text-slate-800 font-medium'"
                                    class="px-2.5 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" :class="viewMode === 'grid' ? 'text-[#00B090]' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                                <span class="hidden sm:inline">Grid</span>
                            </button>
                        </div>

                        <!-- Reset Filters -->
                        <button @click="resetFilters()" class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-xl transition cursor-pointer" title="Reset Semua Filter">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        </button>
                    </div>
                </div>

                <!-- Bottom Row: Responsive Filter Controls Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 w-full">

                    <!-- Atur Range Tanggal (Ala Tiket.com) -->
                    <div class="relative w-full min-w-0" @click.outside="datePickerOpen = false">
                        <button type="button" 
                                @click="toggleDatePicker()" 
                                title="Filter rentang tanggal"
                                class="w-full min-w-0 bg-slate-50 hover:bg-slate-100/80 border border-slate-200/90 text-slate-700 py-2 px-3 rounded-xl text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer shadow-2xs group"
                                :class="(filters.startDate || filters.endDate) ? 'border-[#00B090] text-[#009B7E] bg-emerald-50/50' : ''">
                            <svg class="w-4 h-4 shrink-0 transition" 
                                 :class="(filters.startDate || filters.endDate) ? 'text-[#00B090]' : 'text-slate-400 group-hover:text-slate-600'" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <span class="font-bold truncate flex-1 text-left" x-text="getDateRangeLabel()"></span>

                            <!-- Reset Button inside trigger -->
                            <template x-if="filters.startDate || filters.endDate">
                                <span @click.stop="clearDateFilter()" 
                                      class="ml-0.5 p-0.5 rounded-md hover:bg-emerald-100 text-slate-400 hover:text-emerald-700 transition" 
                                      title="Hapus filter tanggal">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </span>
                            </template>
                            <svg x-show="!filters.startDate && !filters.endDate" 
                                 class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" 
                                 :class="datePickerOpen ? 'rotate-180' : ''" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <!-- Floating Dual-Month Calendar Popover (Ala Tiket.com) -->
                        <div x-show="datePickerOpen" 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="tiket-datepicker-popover absolute top-full left-0 sm:left-auto sm:right-0 md:left-0 md:right-auto mt-2 z-50 bg-white border border-slate-200/90 rounded-3xl shadow-2xl p-5 select-none"
                             x-cloak>
                            
                            <!-- Header Modal: Judul & Tombol Tutup -->
                            <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-emerald-50 text-[#009B7E]">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    </span>
                                    <h3 class="text-sm font-extrabold text-slate-800 tracking-tight">Atur Rentang Tanggal</h3>
                                </div>
                                <button type="button" @click="datePickerOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition" title="Tutup">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </div>

                            <!-- Presets Quick Bar -->
                            <div class="flex items-center gap-1.5 flex-wrap pb-3 mb-4 border-b border-slate-100">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mr-1 whitespace-nowrap">Pilihan Cepat:</span>
                                <button type="button" @click="selectDatePreset('today')" class="px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap shrink-0 transition cursor-pointer" :class="filters.datePreset === 'today' ? 'bg-[#00B090] text-white shadow-2xs font-bold' : 'bg-slate-100 hover:bg-slate-200 text-slate-600'">Hari ini</button>
                                <button type="button" @click="selectDatePreset('yesterday')" class="px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap shrink-0 transition cursor-pointer" :class="filters.datePreset === 'yesterday' ? 'bg-[#00B090] text-white shadow-2xs font-bold' : 'bg-slate-100 hover:bg-slate-200 text-slate-600'">Kemarin</button>
                                <button type="button" @click="selectDatePreset('thisMonth')" class="px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap shrink-0 transition cursor-pointer" :class="filters.datePreset === 'thisMonth' ? 'bg-[#00B090] text-white shadow-2xs font-bold' : 'bg-slate-100 hover:bg-slate-200 text-slate-600'">Bulan Ini</button>
                                <button type="button" @click="selectDatePreset('period1')" class="px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap shrink-0 transition cursor-pointer" :class="filters.datePreset === 'period1' ? 'bg-[#00B090] text-white shadow-2xs font-bold' : 'bg-slate-100 hover:bg-slate-200 text-slate-600'">Periode 1 (1-15)</button>
                                <button type="button" @click="selectDatePreset('period2')" class="px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap shrink-0 transition cursor-pointer" :class="filters.datePreset === 'period2' ? 'bg-[#00B090] text-white shadow-2xs font-bold' : 'bg-slate-100 hover:bg-slate-200 text-slate-600'">Periode 2 (16-Akhir bulan)</button>
                                <button type="button" @click="clearDateFilter(); datePickerOpen = false" class="ml-auto px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap shrink-0 text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">Semua (Reset)</button>
                            </div>

                            <!-- Dual-Month Calendars Grid -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Month 1 (Current / Left) -->
                                <template x-if="datePickerMonth1">
                                    <div class="w-full max-w-[290px] mx-auto min-w-[270px]">
                                        <!-- Header Month 1 -->
                                        <div class="flex items-center justify-between mb-3 px-1">
                                            <button type="button" 
                                                    @click="datePickerPrevMonth()" 
                                                    class="p-1.5 rounded-xl hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition" 
                                                    title="Bulan Sebelumnya">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                                            </button>
                                            <h4 class="text-xs sm:text-sm font-bold text-slate-800" x-text="datePickerMonth1.title"></h4>
                                            <!-- On mobile, show next button here -->
                                            <button type="button" 
                                                    @click="datePickerNextMonth()" 
                                                    class="p-1.5 rounded-xl hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition md:hidden" 
                                                    title="Bulan Berikutnya">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                                            </button>
                                            <div class="hidden md:block w-7"></div>
                                        </div>

                                        <!-- Days of Week -->
                                        <div class="grid grid-cols-7 mb-1 text-center">
                                            <span class="text-[11px] font-bold text-rose-500">Min</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Sen</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Sel</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Rab</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Kam</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Jum</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Sab</span>
                                        </div>

                                        <!-- Calendar Days Grid -->
                                        <div class="grid grid-cols-7">
                                            <template x-for="item in datePickerMonth1.days" :key="'m1-' + item.dateStr">
                                                <div class="relative py-0.5 flex items-center justify-center"
                                                     @mouseenter="onDatePickerDateHover(item.dateStr)">
                                                    
                                                    <template x-if="isDatePickerInRange(item.dateStr)">
                                                        <div class="absolute inset-y-0.5 inset-x-0 bg-[#EDFAF8]"
                                                             :class="{
                                                                 'rounded-l-full': item.dayOfWeek === 0,
                                                                 'rounded-r-full': item.dayOfWeek === 6
                                                             }">
                                                        </div>
                                                    </template>

                                                    <template x-if="isDatePickerStart(item.dateStr) && !isDatePickerSingle(item.dateStr) && (datePickerSelectingStart ? (datePickerHoverDate && datePickerHoverDate !== datePickerSelectingStart) : (filters.endDate && filters.endDate !== filters.startDate))">
                                                        <div class="absolute inset-y-0.5 right-0 left-1/2 bg-[#EDFAF8]"
                                                             :class="{ 'rounded-r-full': item.dayOfWeek === 6 }">
                                                        </div>
                                                    </template>

                                                    <template x-if="isDatePickerEnd(item.dateStr) && !isDatePickerSingle(item.dateStr)">
                                                        <div class="absolute inset-y-0.5 left-0 right-1/2 bg-[#EDFAF8]"
                                                             :class="{ 'rounded-l-full': item.dayOfWeek === 0 }">
                                                        </div>
                                                    </template>

                                                    <button type="button"
                                                            @click="onDatePickerDateClick(item.dateStr)"
                                                            class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold relative z-10 transition-all select-none"
                                                            :class="{
                                                                'bg-[#00B090] text-white font-bold shadow-xs scale-105': isDatePickerStart(item.dateStr) || isDatePickerEnd(item.dateStr) || isDatePickerSingle(item.dateStr),
                                                                'text-[#007F67] font-bold': isDatePickerInRange(item.dateStr),
                                                                'border border-[#00B090] text-[#009B7E] font-bold': isDatePickerToday(item.dateStr) && !isDatePickerStart(item.dateStr) && !isDatePickerEnd(item.dateStr) && !isDatePickerInRange(item.dateStr),
                                                                'text-slate-700 hover:bg-slate-100': item.isCurrentMonth && !isDatePickerStart(item.dateStr) && !isDatePickerEnd(item.dateStr) && !isDatePickerInRange(item.dateStr),
                                                                'text-slate-300': !item.isCurrentMonth
                                                            }"
                                                            x-text="item.day">
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <!-- Month 2 (Next / Right, Desktop only) -->
                                <template x-if="datePickerMonth2">
                                    <div class="hidden md:block w-full max-w-[290px] mx-auto min-w-[270px]">
                                        <!-- Header Month 2 -->
                                        <div class="flex items-center justify-between mb-3 px-1">
                                            <div class="w-7"></div>
                                            <h4 class="text-sm font-bold text-slate-800" x-text="datePickerMonth2.title"></h4>
                                            <button type="button" 
                                                    @click="datePickerNextMonth()" 
                                                    class="p-1.5 rounded-xl hover:bg-slate-100 text-slate-500 hover:text-slate-800 transition" 
                                                    title="Bulan Berikutnya">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                                            </button>
                                        </div>

                                        <!-- Days of Week -->
                                        <div class="grid grid-cols-7 mb-1 text-center">
                                            <span class="text-[11px] font-bold text-rose-500">Min</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Sen</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Sel</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Rab</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Kam</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Jum</span>
                                            <span class="text-[11px] font-semibold text-slate-400">Sab</span>
                                        </div>

                                        <!-- Calendar Days Grid -->
                                        <div class="grid grid-cols-7">
                                            <template x-for="item in datePickerMonth2.days" :key="'m2-' + item.dateStr">
                                                <div class="relative py-0.5 flex items-center justify-center"
                                                     @mouseenter="onDatePickerDateHover(item.dateStr)">
                                                    
                                                    <template x-if="isDatePickerInRange(item.dateStr)">
                                                        <div class="absolute inset-y-0.5 inset-x-0 bg-[#EDFAF8]"
                                                             :class="{
                                                                 'rounded-l-full': item.dayOfWeek === 0,
                                                                 'rounded-r-full': item.dayOfWeek === 6
                                                             }">
                                                        </div>
                                                    </template>

                                                    <template x-if="isDatePickerStart(item.dateStr) && !isDatePickerSingle(item.dateStr) && (datePickerSelectingStart ? (datePickerHoverDate && datePickerHoverDate !== datePickerSelectingStart) : (filters.endDate && filters.endDate !== filters.startDate))">
                                                        <div class="absolute inset-y-0.5 right-0 left-1/2 bg-[#EDFAF8]"
                                                             :class="{ 'rounded-r-full': item.dayOfWeek === 6 }">
                                                        </div>
                                                    </template>

                                                    <template x-if="isDatePickerEnd(item.dateStr) && !isDatePickerSingle(item.dateStr)">
                                                        <div class="absolute inset-y-0.5 left-0 right-1/2 bg-[#EDFAF8]"
                                                             :class="{ 'rounded-l-full': item.dayOfWeek === 0 }">
                                                        </div>
                                                    </template>

                                                    <button type="button"
                                                            @click="onDatePickerDateClick(item.dateStr)"
                                                            class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold relative z-10 transition-all select-none"
                                                            :class="{
                                                                'bg-[#00B090] text-white font-bold shadow-xs scale-105': isDatePickerStart(item.dateStr) || isDatePickerEnd(item.dateStr) || isDatePickerSingle(item.dateStr),
                                                                'text-[#007F67] font-bold': isDatePickerInRange(item.dateStr),
                                                                'border border-[#00B090] text-[#009B7E] font-bold': isDatePickerToday(item.dateStr) && !isDatePickerStart(item.dateStr) && !isDatePickerEnd(item.dateStr) && !isDatePickerInRange(item.dateStr),
                                                                'text-slate-700 hover:bg-slate-100': item.isCurrentMonth && !isDatePickerStart(item.dateStr) && !isDatePickerEnd(item.dateStr) && !isDatePickerInRange(item.dateStr),
                                                                'text-slate-300': !item.isCurrentMonth
                                                            }"
                                                            x-text="item.day">
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Footer / Status Bar -->
                            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-3 flex-wrap">
                                <div class="text-xs">
                                    <template x-if="datePickerSelectingStart">
                                        <span class="inline-flex items-center gap-1.5 text-emerald-800 font-semibold bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                            <span class="w-2 h-2 rounded-full bg-[#00B090] animate-pulse"></span>
                                            <span>Pilih tanggal selesai, atau <strong>klik lagi tanggal yang sama untuk 1 hari</strong></span>
                                        </span>
                                    </template>
                                    <template x-if="!datePickerSelectingStart && (filters.startDate || filters.endDate)">
                                        <span class="inline-flex items-center gap-1.5 text-slate-700 font-medium">
                                            <span class="w-2 h-2 rounded-full bg-[#00B090]"></span>
                                            <span x-text="getDateRangeSummary()"></span>
                                        </span>
                                    </template>
                                    <template x-if="!datePickerSelectingStart && !filters.startDate && !filters.endDate">
                                        <span class="text-slate-400">Klik tanggal pertama untuk mulai memilih rentang.</span>
                                    </template>
                                </div>

                                <div class="flex items-center gap-2 ml-auto">
                                    <template x-if="filters.startDate || filters.endDate">
                                        <button type="button" 
                                                @click="clearDateFilter(); datePickerOpen = false" 
                                                class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 text-xs font-semibold transition">
                                            Reset
                                        </button>
                                    </template>
                                    <button type="button" 
                                            @click="datePickerOpen = false" 
                                            class="px-4 py-1.5 rounded-xl bg-[#00B090] hover:bg-[#009B7E] text-white text-xs font-bold transition shadow-2xs">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Pekerja (Custom Dropdown Dengan Pencarian) -->
                    <div class="relative w-full min-w-0" x-data="{ openWorkerDropdown: false, searchWorkerFilter: '' }">
                        <button type="button" 
                                @click="openWorkerDropdown = !openWorkerDropdown; if(openWorkerDropdown) $nextTick(() => $refs.workerSearchInput?.focus())"
                                title="Filter pekerja"
                                class="w-full min-w-0 bg-slate-50 hover:bg-slate-100/80 border border-slate-200/90 text-slate-700 py-2 px-3 rounded-xl text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer shadow-2xs group"
                                :class="filters.worker !== 'all' ? (filters.worker === 'unassigned' ? 'border-amber-300 text-amber-800 bg-amber-50/60' : 'border-[#00B090] text-[#009B7E] bg-emerald-50/50') : ''">
                            <svg class="w-4 h-4 shrink-0 transition" 
                                 :class="filters.worker !== 'all' ? (filters.worker === 'unassigned' ? 'text-amber-600' : 'text-[#00B090]') : 'text-slate-400 group-hover:text-slate-600'" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            <span class="truncate flex-1 text-left font-semibold" 
                                  :class="filters.worker !== 'all' ? 'font-bold' : ''"
                                  x-text="filters.worker === 'all' ? 'Semua Pekerja' : (filters.worker === 'unassigned' ? 'Belum Ditandai' : filters.worker)"></span>

                            <!-- Reset Button inside trigger -->
                            <template x-if="filters.worker !== 'all'">
                                <span @click.stop="filters.worker = 'all'; applyFilters(1)" 
                                      class="ml-0.5 p-0.5 rounded-md hover:bg-emerald-100 text-slate-400 hover:text-emerald-700 transition" 
                                      title="Reset filter pekerja">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </span>
                            </template>
                            <svg x-show="filters.worker === 'all'" 
                                 class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" 
                                 :class="openWorkerDropdown ? 'rotate-180' : ''" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <!-- Floating Dropdown Menu Pekerja -->
                        <div x-show="openWorkerDropdown" 
                             @click.outside="openWorkerDropdown = false; searchWorkerFilter = ''"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-64 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 p-2.5 text-xs text-slate-700"
                             x-cloak>
                            
                            <div class="flex items-center justify-between px-1 mb-2">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Filter Pekerja</span>
                                <span class="text-[10px] text-[#009B7E] bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded font-bold" x-text="contributors.length + ' orang'"></span>
                            </div>

                            <div class="relative mb-2">
                                <input type="text"
                                       x-ref="workerSearchInput"
                                       x-model="searchWorkerFilter"
                                       placeholder="Cari nama pekerja..."
                                       class="w-full bg-slate-50 border border-slate-200 text-slate-800 placeholder-slate-400 rounded-xl pl-8 pr-7 py-1.5 text-xs focus:ring-1 focus:ring-[#00B090] focus:border-[#00B090] outline-none transition">
                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                <button x-show="searchWorkerFilter" @click="searchWorkerFilter = ''" class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-600">✕</button>
                            </div>

                            <div class="max-h-60 overflow-y-auto space-y-0.5 custom-scrollbar pr-1">
                                <button type="button"
                                        @click="filters.worker = 'all'; applyFilters(1); openWorkerDropdown = false; searchWorkerFilter = ''"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition group"
                                        :class="filters.worker === 'all' ? 'bg-[#EDFAF8] text-[#009B7E] font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full" :class="filters.worker === 'all' ? 'bg-[#00B090]' : 'bg-slate-300'"></span>
                                        <span class="text-xs">Semua Pekerja</span>
                                    </div>
                                    <span x-show="filters.worker === 'all'" class="text-[#00B090] font-black">✓</span>
                                </button>

                                <button type="button"
                                        @click="filters.worker = 'unassigned'; applyFilters(1); openWorkerDropdown = false; searchWorkerFilter = ''"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition group"
                                        :class="filters.worker === 'unassigned' ? 'bg-amber-50 text-amber-800 font-bold' : 'hover:bg-amber-50/50 text-amber-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center font-bold text-[10px]">+</span>
                                        <span class="text-xs font-semibold">Belum Ditandai</span>
                                    </div>
                                    <span x-show="filters.worker === 'unassigned'" class="text-amber-700 font-black">✓</span>
                                </button>

                                <div class="my-1 border-t border-slate-100"></div>

                                <template x-for="c in contributors.filter(c => !searchWorkerFilter || (c.name || '').toLowerCase().includes(searchWorkerFilter.toLowerCase().trim()))" :key="c.contributor_id || c.name">
                                    <button type="button"
                                            @click="filters.worker = c.name; applyFilters(1); openWorkerDropdown = false; searchWorkerFilter = ''"
                                            class="w-full text-left flex items-center justify-between px-2.5 py-1.5 rounded-xl transition group"
                                            :class="filters.worker === c.name ? 'bg-[#EDFAF8] text-[#009B7E] font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="w-5 h-5 rounded-lg flex items-center justify-center text-[10px] font-bold shrink-0"
                                                  :class="getWorkerAvatarStyle(c.name)"
                                                  :style="getWorkerAvatarInlineStyle(c.name)"
                                                  x-text="getWorkerInitials(c.name)"></span>
                                            <span class="text-xs truncate font-medium" x-text="c.name"></span>
                                        </div>
                                        <span x-show="filters.worker === c.name" class="text-[#00B090] font-black shrink-0 ml-1">✓</span>
                                    </button>
                                </template>

                                <div x-show="contributors.filter(c => !searchWorkerFilter || (c.name || '').toLowerCase().includes(searchWorkerFilter.toLowerCase().trim())).length === 0" 
                                     class="text-center py-4 text-xs text-slate-400">
                                    Tidak ditemukan pekerja "<span x-text="searchWorkerFilter" class="text-slate-700 font-semibold"></span>"
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter List Tugas (Custom Dropdown Dengan Pencarian) -->
                    <div class="relative w-full min-w-0" x-data="{ openTaskDropdown: false, searchTaskFilter: '' }">
                        <button type="button" 
                                @click="openTaskDropdown = !openTaskDropdown; if(openTaskDropdown) $nextTick(() => $refs.taskSearchInput?.focus())"
                                title="Filter tugas"
                                class="w-full min-w-0 bg-slate-50 hover:bg-slate-100/80 border border-slate-200/90 text-slate-700 py-2 px-3 rounded-xl text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer shadow-2xs group"
                                :class="filters.task !== 'all' ? 'border-[#00B090] text-[#009B7E] bg-emerald-50/50' : ''">
                            <svg class="w-4 h-4 shrink-0 transition" 
                                 :class="filters.task !== 'all' ? 'text-[#00B090]' : 'text-slate-400 group-hover:text-slate-600'" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                            </svg>
                            <span class="truncate flex-1 text-left font-semibold" 
                                  :class="filters.task !== 'all' ? 'font-bold' : ''"
                                  x-text="filters.task === 'all' ? 'Semua Tugas' : filters.task" 
                                  :title="filters.task !== 'all' ? filters.task : 'Semua Tugas'"></span>

                            <!-- Reset Button inside trigger -->
                            <template x-if="filters.task !== 'all'">
                                <span @click.stop="filters.task = 'all'; applyFilters(1)" 
                                      class="ml-0.5 p-0.5 rounded-md hover:bg-emerald-100 text-slate-400 hover:text-emerald-700 transition" 
                                      title="Reset filter tugas">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </span>
                            </template>
                            <svg x-show="filters.task === 'all'" 
                                 class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" 
                                 :class="openTaskDropdown ? 'rotate-180' : ''" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <!-- Floating Dropdown Menu Tugas -->
                        <div x-show="openTaskDropdown" 
                             @click.outside="openTaskDropdown = false; searchTaskFilter = ''"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute left-0 mt-1.5 w-72 sm:w-80 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 p-2.5 text-xs text-slate-700"
                             x-cloak>
                            
                            <div class="flex items-center justify-between px-1 mb-2">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pilih List Tugas</span>
                                <span class="text-[10px] text-[#009B7E] bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded font-bold" x-text="(availableTasks || []).length + ' tugas'"></span>
                            </div>

                            <div class="relative mb-2">
                                <input type="text"
                                       x-ref="taskSearchInput"
                                       x-model="searchTaskFilter"
                                       placeholder="Cari nama tugas..."
                                       class="w-full bg-slate-50 border border-slate-200 text-slate-800 placeholder-slate-400 rounded-xl pl-8 pr-7 py-1.5 text-xs focus:ring-1 focus:ring-[#00B090] focus:border-[#00B090] outline-none transition">
                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                <button x-show="searchTaskFilter" @click="searchTaskFilter = ''" class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-600">✕</button>
                            </div>

                            <div class="max-h-60 overflow-y-auto space-y-0.5 custom-scrollbar pr-1">
                                <button type="button"
                                        @click="filters.task = 'all'; applyFilters(1); openTaskDropdown = false; searchTaskFilter = ''"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition group"
                                        :class="filters.task === 'all' ? 'bg-[#EDFAF8] text-[#009B7E] font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full" :class="filters.task === 'all' ? 'bg-[#00B090]' : 'bg-slate-300'"></span>
                                        <span class="text-xs">Semua Tugas (All)</span>
                                    </div>
                                    <span x-show="filters.task === 'all'" class="text-[#00B090] font-black">✓</span>
                                </button>

                                <div class="my-1 border-t border-slate-100"></div>

                                <template x-for="tName in filteredTasks(searchTaskFilter)" :key="tName">
                                    <button type="button"
                                            @click="filters.task = tName; applyFilters(1); openTaskDropdown = false; searchTaskFilter = ''"
                                            class="w-full text-left flex items-center justify-between px-2.5 py-1.5 rounded-xl transition group"
                                            :class="filters.task === tName ? 'bg-[#EDFAF8] text-[#009B7E] font-bold' : 'hover:bg-slate-50 text-slate-700'"
                                            :title="tName">
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="w-2 h-2 rounded-full shrink-0" :class="filters.task === tName ? 'bg-[#00B090]' : 'bg-slate-300'"></span>
                                            <span class="text-xs truncate font-medium" x-text="tName"></span>
                                        </div>
                                        <span x-show="filters.task === tName" class="text-[#00B090] font-black shrink-0 ml-1">✓</span>
                                    </button>
                                </template>

                                <div x-show="filteredTasks(searchTaskFilter).length === 0" 
                                     class="text-center py-4 text-xs text-slate-400">
                                    Tidak ditemukan tugas "<span x-text="searchTaskFilter" class="text-slate-700 font-semibold"></span>"
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dropdown Filter Akun Studio (Dengan Pencarian) -->
                    <div class="relative w-full min-w-0" x-data="{ openAccountDropdown: false, searchAccount: '' }">
                        <button type="button"
                                @click="openAccountDropdown = !openAccountDropdown; if(openAccountDropdown) $nextTick(() => $refs.accountSearchInput.focus())"
                                title="Filter akun studio"
                                class="w-full min-w-0 bg-slate-50 hover:bg-slate-100/80 border border-slate-200/90 text-slate-700 py-2 px-3 rounded-xl text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer shadow-2xs group"
                                :class="filters.email !== 'all' ? 'border-[#00B090] text-[#009B7E] bg-emerald-50/50' : ''">
                            <svg class="w-4 h-4 shrink-0 transition" 
                                 :class="filters.email !== 'all' ? 'text-[#00B090]' : 'text-slate-400 group-hover:text-slate-600'" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            <span class="truncate flex-1 text-left font-semibold" 
                                  :class="filters.email !== 'all' ? 'font-bold' : ''"
                                  x-text="filters.email === 'all' ? 'Semua Akun' : getAccountName(filters.email)"></span>

                            <!-- Reset Button inside trigger -->
                            <template x-if="filters.email !== 'all'">
                                <span @click.stop="filters.email = 'all'; applyFilters(1)" 
                                      class="ml-0.5 p-0.5 rounded-md hover:bg-emerald-100 text-slate-400 hover:text-emerald-700 transition" 
                                      title="Reset filter akun">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </span>
                            </template>
                            <svg x-show="filters.email === 'all'" 
                                 class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" 
                                 :class="openAccountDropdown ? 'rotate-180' : ''" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <!-- Floating Searchable Dropdown Menu -->
                        <div x-show="openAccountDropdown" 
                             @click.outside="openAccountDropdown = false; searchAccount = ''"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute left-0 mt-1.5 w-72 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 p-2.5 text-xs text-slate-700"
                             x-cloak>
                            
                            <!-- Header inside Dropdown -->
                            <div class="flex items-center justify-between px-1 mb-2">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pilih Akun Studio</span>
                                <span class="text-[10px] text-[#009B7E] bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded font-bold" x-text="studioEmails.length + ' akun'"></span>
                            </div>

                            <!-- Search Input inside Dropdown -->
                            <div class="relative mb-2">
                                <input type="text"
                                       x-ref="accountSearchInput"
                                       x-model="searchAccount"
                                       placeholder="Cari nama akun studio..."
                                       class="w-full bg-slate-50 border border-slate-200 text-slate-800 placeholder-slate-400 rounded-xl pl-8 pr-7 py-1.5 text-xs focus:ring-1 focus:ring-[#00B090] focus:border-[#00B090] outline-none transition">
                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                <button x-show="searchAccount" @click="searchAccount = ''" class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-600">✕</button>
                            </div>

                            <!-- Account List (Scrollable) -->
                            <div class="max-h-60 overflow-y-auto space-y-0.5 custom-scrollbar pr-1">
                                <!-- Option: Semua Akun -->
                                <button type="button"
                                        @click="filters.email = 'all'; applyFilters(1); openAccountDropdown = false; searchAccount = ''"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition group"
                                        :class="filters.email === 'all' ? 'bg-[#EDFAF8] text-[#009B7E] font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full" :class="filters.email === 'all' ? 'bg-[#00B090]' : 'bg-slate-300'"></span>
                                        <span class="text-xs">Semua Akun (All)</span>
                                    </div>
                                    <span x-show="filters.email === 'all'" class="text-[#00B090] font-black">✓</span>
                                </button>

                                <div class="my-1 border-t border-slate-100"></div>

                                <!-- Filtered Accounts Loop -->
                                <template x-for="email in filteredStudioEmails(searchAccount)" :key="email">
                                    <button type="button"
                                            @click="filters.email = email; applyFilters(1); openAccountDropdown = false; searchAccount = ''"
                                            class="w-full text-left flex items-center justify-between px-2.5 py-1.5 rounded-xl transition group"
                                            :class="filters.email === email ? 'bg-[#EDFAF8] text-[#009B7E] font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="w-2 h-2 rounded-full shrink-0" :class="filters.email === email ? 'bg-[#00B090]' : 'bg-slate-300'"></span>
                                            <div class="truncate">
                                                <div class="text-xs font-semibold leading-tight" x-text="getAccountName(email)"></div>
                                                <div class="text-[10px] text-slate-400 truncate leading-tight" x-text="email"></div>
                                            </div>
                                        </div>
                                        <span x-show="filters.email === email" class="text-[#00B090] font-black shrink-0 ml-1">✓</span>
                                    </button>
                                </template>

                                <!-- Empty State -->
                                <div x-show="filteredStudioEmails(searchAccount).length === 0" 
                                     class="text-center py-4 text-xs text-slate-400">
                                    Tidak ditemukan akun "<span x-text="searchAccount" class="text-slate-700 font-semibold"></span>"
                                </div>
                            </div>

                            <!-- Footer Button: Tambah / Kelola Akun -->
                            <div class="pt-2 border-t border-slate-100 mt-1">
                                <button type="button"
                                        @click="openAccountsModal(); openAccountDropdown = false" 
                                        class="w-full text-center py-2 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100/80 text-[#009B7E] font-bold text-xs transition flex items-center justify-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                                    <span>+ Tambah / Kelola Akun Studio</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Status QC (Custom Dropdown) -->
                    <div class="relative w-full min-w-0" x-data="{ openStatusDropdown: false }">
                        <button type="button" 
                                @click="openStatusDropdown = !openStatusDropdown"
                                title="Filter status QC"
                                class="w-full min-w-0 bg-slate-50 hover:bg-slate-100/80 border border-slate-200/90 text-slate-700 py-2 px-3 rounded-xl text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer shadow-2xs group"
                                :class="filters.status !== 'all' ? (filters.status === 'unassigned' ? 'border-amber-300 text-amber-800 bg-amber-50/60' : 'border-[#00B090] text-[#009B7E] bg-emerald-50/50') : ''">
                            <svg class="w-4 h-4 shrink-0 transition" 
                                 :class="{
                                     'text-slate-400 group-hover:text-slate-600': filters.status === 'all',
                                     'text-emerald-600': filters.status === 'approved',
                                     'text-rose-600': filters.status === 'rejected',
                                     'text-amber-600': filters.status === 'pending' || filters.status === 'unassigned',
                                     'text-purple-600': filters.status === 'qc_changed',
                                 }" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="truncate flex-1 text-left font-semibold" 
                                  :class="filters.status !== 'all' ? 'font-bold' : ''"
                                  x-text="getStatusLabel(filters.status)"></span>

                            <!-- Reset Button inside trigger -->
                            <template x-if="filters.status !== 'all'">
                                <span @click.stop="filters.status = 'all'; applyFilters(1)" 
                                      class="ml-0.5 p-0.5 rounded-md hover:bg-emerald-100 text-slate-400 hover:text-emerald-700 transition" 
                                      title="Reset filter status QC">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </span>
                            </template>
                            <svg x-show="filters.status === 'all'" 
                                 class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" 
                                 :class="openStatusDropdown ? 'rotate-180' : ''" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <!-- Floating Dropdown Menu Status QC -->
                        <div x-show="openStatusDropdown" 
                             @click.outside="openStatusDropdown = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-56 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 p-2 text-xs text-slate-700"
                             x-cloak>
                            
                            <div class="px-2 py-1 mb-1">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Status QC & Penugasan</span>
                            </div>

                            <div class="space-y-0.5">
                                <button type="button"
                                        @click="filters.status = 'all'; applyFilters(1); openStatusDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition"
                                        :class="filters.status === 'all' ? 'bg-[#EDFAF8] text-[#009B7E] font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full" :class="filters.status === 'all' ? 'bg-[#00B090]' : 'bg-slate-300'"></span>
                                        <span class="text-xs">Semua Status QC</span>
                                    </div>
                                    <span x-show="filters.status === 'all'" class="text-[#00B090] font-black">✓</span>
                                </button>

                                <button type="button"
                                        @click="filters.status = 'approved'; applyFilters(1); openStatusDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition"
                                        :class="filters.status === 'approved' ? 'bg-emerald-50 text-emerald-800 font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span class="text-xs">Approved (Billable)</span>
                                    </div>
                                    <span x-show="filters.status === 'approved'" class="text-emerald-700 font-black">✓</span>
                                </button>

                                <button type="button"
                                        @click="filters.status = 'rejected'; applyFilters(1); openStatusDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition"
                                        :class="filters.status === 'rejected' ? 'bg-rose-50 text-rose-800 font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                        <span class="text-xs">Rejected</span>
                                    </div>
                                    <span x-show="filters.status === 'rejected'" class="text-rose-700 font-black">✓</span>
                                </button>

                                <button type="button"
                                        @click="filters.status = 'pending'; applyFilters(1); openStatusDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition"
                                        :class="filters.status === 'pending' ? 'bg-amber-50 text-amber-800 font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                        <span class="text-xs">Pending</span>
                                    </div>
                                    <span x-show="filters.status === 'pending'" class="text-amber-700 font-black">✓</span>
                                </button>

                                <button type="button"
                                        @click="filters.status = 'qc_changed'; applyFilters(1); openStatusDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition"
                                        :class="filters.status === 'qc_changed' ? 'bg-purple-50 text-purple-800 font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs">✨</span>
                                        <span class="text-xs">Ada Perubahan QC</span>
                                    </div>
                                    <span x-show="filters.status === 'qc_changed'" class="text-purple-700 font-black">✓</span>
                                </button>

                                <div class="my-1 border-t border-slate-100"></div>

                                <button type="button"
                                        @click="filters.status = 'unassigned'; applyFilters(1); openStatusDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition group"
                                        :class="filters.status === 'unassigned' ? 'bg-amber-50 text-amber-800 font-bold' : 'hover:bg-amber-50/50 text-amber-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-4 h-4 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center font-bold text-[10px]">+</span>
                                        <span class="text-xs font-semibold">Belum Ditandai</span>
                                    </div>
                                    <span x-show="filters.status === 'unassigned'" class="text-amber-700 font-black">✓</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Sumber Data (Verbos / 1618 Custom Dropdown) -->
                    <div class="relative w-full min-w-0" x-data="{ openSourceDropdown: false }">
                        <button type="button" 
                                @click="openSourceDropdown = !openSourceDropdown"
                                title="Filter sumber data"
                                class="w-full min-w-0 bg-slate-50 hover:bg-slate-100/80 border border-slate-200/90 text-slate-700 py-2 px-3 rounded-xl text-xs font-semibold flex items-center justify-between gap-2 transition cursor-pointer shadow-2xs group"
                                :class="filters.source !== 'all' ? 'border-[#00B090] text-[#009B7E] bg-emerald-50/50' : ''">
                            <svg class="w-4 h-4 shrink-0 transition" 
                                 :class="{
                                     'text-slate-400 group-hover:text-slate-600': filters.source === 'all',
                                     'text-emerald-600': filters.source === 'atlas' || filters.source === 'verbos',
                                     'text-sky-600': filters.source === '1618',
                                 }" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"></path>
                            </svg>
                            <span class="truncate flex-1 text-left font-semibold" 
                                  :class="filters.source !== 'all' ? 'font-bold' : ''"
                                  x-text="filters.source === 'all' ? 'Semua Sumber' : (filters.source === '1618' ? '1618' : 'Verbos')"></span>

                            <!-- Reset Button inside trigger -->
                            <template x-if="filters.source !== 'all'">
                                <span @click.stop="filters.source = 'all'; applyFilters(1)" 
                                      class="ml-0.5 p-0.5 rounded-md hover:bg-emerald-100 text-slate-400 hover:text-emerald-700 transition" 
                                      title="Reset filter sumber">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </span>
                            </template>
                            <svg x-show="filters.source === 'all'" 
                                 class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" 
                                 :class="openSourceDropdown ? 'rotate-180' : ''" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <!-- Floating Dropdown Menu Sumber Data -->
                        <div x-show="openSourceDropdown" 
                             @click.outside="openSourceDropdown = false"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-44 bg-white rounded-2xl shadow-xl border border-slate-200/90 z-50 p-2 text-xs text-slate-700"
                             x-cloak>
                            
                            <div class="px-2 py-1 mb-1">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Sumber Data</span>
                            </div>

                            <div class="space-y-0.5">
                                <button type="button"
                                        @click="filters.source = 'all'; applyFilters(1); openSourceDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition"
                                        :class="filters.source === 'all' ? 'bg-[#EDFAF8] text-[#009B7E] font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full" :class="filters.source === 'all' ? 'bg-[#00B090]' : 'bg-slate-300'"></span>
                                        <span class="text-xs">Semua Sumber</span>
                                    </div>
                                    <span x-show="filters.source === 'all'" class="text-[#00B090] font-black">✓</span>
                                </button>

                                <button type="button"
                                        @click="filters.source = 'atlas'; applyFilters(1); openSourceDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition"
                                        :class="(filters.source === 'atlas' || filters.source === 'verbos') ? 'bg-emerald-50 text-emerald-800 font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span class="text-xs">Verbos</span>
                                    </div>
                                    <span x-show="filters.source === 'atlas' || filters.source === 'verbos'" class="text-emerald-700 font-black">✓</span>
                                </button>

                                <button type="button"
                                        @click="filters.source = '1618'; applyFilters(1); openSourceDropdown = false"
                                        class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl transition"
                                        :class="filters.source === '1618' ? 'bg-sky-50 text-sky-800 font-bold' : 'hover:bg-slate-50 text-slate-700'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                                        <span class="text-xs">1618</span>
                                    </div>
                                    <span x-show="filters.source === '1618'" class="text-sky-700 font-black">✓</span>
                                </button>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            <!-- TABLE CONTAINER (EXACT DRIBBLE STYLE) -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                
                <div x-show="viewMode === 'list'" class="overflow-x-auto custom-scrollbar w-full">
                    <table class="w-full min-w-[980px] text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/95 border-b border-slate-200/90 text-slate-500 font-bold uppercase tracking-wider text-[11px] sticky top-0 z-10 backdrop-blur-md whitespace-nowrap">
                                <th class="py-2.5 px-2 w-8 text-center">
                                    <input type="checkbox" @change="toggleSelectAll($event)" :checked="isAllSelected" class="rounded text-[#00B090] focus:ring-[#00B090] w-3.5 h-3.5 cursor-pointer">
                                </th>
                                <th class="py-2.5 px-2 min-w-[130px]">Pekerja (Ditandai)</th>
                                <th class="py-2.5 px-2.5 min-w-[140px]">Akun Studio</th>
                                <th class="py-2.5 px-2 min-w-[140px] max-w-[240px]">Nama Tugas (Task)</th>
                                <th class="py-2.5 px-1.5 min-w-[125px]">Waktu Rekam (WITA)</th>
                                <th class="py-2.5 px-1.5 w-18 text-right">Durasi Total</th>
                                <th class="py-2.5 px-1.5 w-16 text-center">Status QC</th>
                                <th class="py-2.5 px-1.5 w-22 text-right text-emerald-700">Billable (Appr)</th>
                                <th class="py-2.5 px-1.5 w-18 text-right text-rose-700">Reject</th>
                                <th class="py-2.5 px-1.5 w-18 text-right text-amber-700 pr-2">Pending</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <!-- Loading Skeleton -->
                            <tr x-show="isLoading" x-cloak>
                                <td colspan="10" class="p-16 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="animate-spin h-7 w-7 text-brand-600 mb-3" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                        <span class="text-sm font-semibold text-slate-600">Memuat data rekaman studio...</span>
                                    </div>
                                </td>
                            </tr>

                            <!-- Empty State -->
                            <tr x-show="!isLoading && recordings.length === 0" x-cloak>
                                <td colspan="10" class="p-16 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        </div>
                                        <span class="text-sm font-bold text-slate-700 mb-1">Tidak Ada Rekaman</span>
                                        <span class="text-xs text-slate-500">Coba ubah filter atau jalankan "Bot AIKu Studio" untuk menarik data baru.</span>
                                    </div>
                                </td>
                            </tr>

                        </tbody>
                        <template x-for="group in recordingGroups" :key="group.key">
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                <tr class="bg-slate-50 border-y border-slate-200" data-shift-divider>
                                    <th colspan="10" scope="colgroup" class="px-3 py-2 text-left font-semibold text-slate-600">
                                        <span x-text="group.label"></span>
                                        <span class="ml-3 font-normal text-slate-400" x-text="group.time"></span>
                                    </th>
                                </tr>
                                <template x-for="rec in group.records" :key="rec.record_id">
                                <tr :class="isRowSelected(rec.record_id) ? 'bg-[#EDFAF8] hover:bg-[#D5F4EF]/80 border-l-[3px] border-l-[#00B090]' : 'hover:bg-slate-50/80 bg-white border-l-[3px] border-l-transparent'"
                                    @click="toggleRowSelection(rec.record_id, recordings.findIndex(r => r.record_id === rec.record_id), $event)"
                                    class="transition-all duration-150 group cursor-pointer select-none border-b border-slate-100">
                                    
                                    <!-- Checkbox -->
                                    <td class="py-2.5 px-2 text-center" @click.stop>
                                        <input type="checkbox" 
                                               :value="String(rec.record_id)"
                                               :checked="isRowSelected(rec.record_id)"
                                               @change="toggleRowSelection(rec.record_id, recordings.findIndex(r => r.record_id === rec.record_id), $event)"
                                               class="rounded text-[#00B090] focus:ring-[#00B090] w-4 h-4 cursor-pointer accent-[#00B090]">
                                    </td>

                                    <!-- Pekerja (Ditandai Untuk) - Modern Pill with Popover -->
                                    <td class="py-2.5 px-2.5" @click.stop>
                                        <div class="relative inline-block text-left">
                                            <!-- Assigned Pill -->
                                            <template x-if="rec.assigned_worker_name">
                                                <button type="button"
                                                        @click="togglePopover(rec.record_id, $event)"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-xs font-semibold shadow-2xs hover:shadow-sm border transition max-w-[170px]"
                                                        :class="getWorkerStyle(rec.assigned_worker_name)"
                                                        :style="getWorkerInlineStyle(rec.assigned_worker_name)">
                                                    <span class="w-5 h-5 rounded-lg flex items-center justify-center text-[10px] font-black uppercase"
                                                          :class="getWorkerAvatarStyle(rec.assigned_worker_name)"
                                                          :style="getWorkerAvatarInlineStyle(rec.assigned_worker_name)"
                                                          x-text="getWorkerInitials(rec.assigned_worker_name)"></span>
                                                    <span class="truncate" x-text="getWorkerShortName(rec.assigned_worker_name)"></span>
                                                    <svg class="w-3 h-3 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                                </button>
                                            </template>

                                            <!-- Unassigned Action Pill -->
                                            <template x-if="!rec.assigned_worker_name">
                                                <button type="button"
                                                        @click="togglePopover(rec.record_id, $event)"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100/80 border border-dashed border-amber-300 transition cursor-pointer">
                                                    <span class="w-4 h-4 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center font-bold text-[10px]">+</span>
                                                    <span>Tandai Pekerja</span>
                                                </button>
                                            </template>

                                            @include('panel.partials.recording-worker-picker', ['pickerView' => 'list'])
                                        </div>
                                    </td>

                                    <!-- Akun Studio -->
                                    <td class="py-2.5 px-2.5">
                                        <div class="font-bold text-slate-900 leading-tight" x-text="getAccountName(rec.participant_email)"></div>
                                        <div class="text-[11px] text-slate-500 font-mono truncate max-w-[190px]" :title="rec.participant_email + ' (' + rec.record_id + ')'" x-text="rec.participant_email"></div>
                                        <div class="flex flex-wrap gap-1 mt-1" aria-label="Sumber rekaman">
                                            <template x-for="source in (rec.data_sources || [])" :key="source">
                                                <span class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-[10px] font-semibold"
                                                      :class="source === 'atlas' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200'"
                                                      x-text="source === 'atlas' ? 'Dashboard Verbos' : '1618 Robotics'"></span>
                                            </template>
                                            <span x-show="!(rec.data_sources || []).length" class="text-[10px] text-slate-400">Sumber belum diverifikasi</span>
                                        </div>
                                    </td>

                                    <!-- Nama Tugas -->
                                    <td class="py-2.5 px-2.5">
                                        <div class="font-semibold text-slate-800 line-clamp-1" :title="rec.task_title" x-text="rec.task_title"></div>
                                    </td>

                                    <!-- Waktu Rekam (WITA) -->
                                    <td class="py-2.5 px-2 whitespace-nowrap text-slate-600 font-mono text-[11px]" x-text="formatWita(rec.recorded_at, rec.recorded_utc)"></td>

                                    <!-- Durasi Total -->
                                    <td class="py-2.5 px-2 text-right whitespace-nowrap font-mono">
                                        <span class="font-bold text-slate-900" x-text="(rec.duration_min || 0).toFixed(2) + 'm'"></span>
                                        <div class="text-[10px] text-slate-400" x-text="(rec.duration_sec || 0).toFixed(0) + 's'"></div>
                                    </td>

                                    <!-- Status QC -->
                                    <td class="py-2.5 px-2 text-center whitespace-nowrap">
                                        <span :class="rec.processing_status === 'processed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'" class="px-2 py-0.5 rounded-lg text-[10px] font-bold border" x-text="rec.processing_status || '-'"></span>
                                    </td>

                                    <!-- Durasi Billable (Approved) -->
                                    <td class="py-2.5 px-2 text-right whitespace-nowrap font-mono">
                                        <div class="flex flex-col items-end gap-0.5">
                                            <span x-show="(rec.billable_min || 0) > 0" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 font-bold border border-emerald-200 text-xs">
                                                <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                <span x-text="(rec.billable_min || 0).toFixed(2) + 'm'"></span>
                                            </span>
                                            <span x-show="!(rec.billable_min > 0)" class="text-slate-300">-</span>

                                            <!-- Indikator Naik/Turun Billable -->
                                            <template x-if="rec.qc_delta && rec.qc_delta.billable_diff !== 0">
                                                <span class="inline-flex items-center gap-0.5 text-[11px] font-extrabold cursor-help leading-none mt-0.5"
                                                      :class="rec.qc_delta.billable_diff > 0 ? 'text-emerald-600' : 'text-amber-600'"
                                                      :title="'Review QC berubah ' + (rec.qc_delta.changed_at_formatted ? '(' + rec.qc_delta.changed_at_formatted + ')' : '') + ':\nSebelumnya: ' + rec.qc_delta.prev_billable.toFixed(2) + 'm ➔ Sekarang: ' + rec.qc_delta.current_billable.toFixed(2) + 'm'">
                                                    <span x-text="rec.qc_delta.billable_diff > 0 ? '▲ +' : '▼ '"></span>
                                                    <span x-text="Math.abs(rec.qc_delta.billable_diff).toFixed(2) + 'm'"></span>
                                                </span>
                                            </template>
                                        </div>
                                    </td>

                                    <!-- Durasi Reject -->
                                    <td class="py-2.5 px-2 text-right whitespace-nowrap font-mono">
                                        <div class="flex flex-col items-end gap-0.5">
                                            <span x-show="(rec.rejected_min || 0) > 0" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 font-bold border border-rose-200 text-xs">
                                                <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                <span x-text="(rec.rejected_min || 0).toFixed(2) + 'm'"></span>
                                            </span>
                                            <span x-show="!(rec.rejected_min > 0)" class="text-slate-300">-</span>

                                            <!-- Indikator Naik/Turun Reject -->
                                            <template x-if="rec.qc_delta && rec.qc_delta.rejected_diff !== 0">
                                                <span class="inline-flex items-center gap-0.5 text-[11px] font-extrabold cursor-help leading-none mt-0.5"
                                                      :class="rec.qc_delta.rejected_diff > 0 ? 'text-rose-600' : 'text-emerald-600'"
                                                      :title="'Review QC berubah ' + (rec.qc_delta.changed_at_formatted ? '(' + rec.qc_delta.changed_at_formatted + ')' : '') + ':\nSebelumnya: ' + rec.qc_delta.prev_rejected.toFixed(2) + 'm ➔ Sekarang: ' + rec.qc_delta.current_rejected.toFixed(2) + 'm'">
                                                    <span x-text="rec.qc_delta.rejected_diff > 0 ? '▲ +' : '▼ '"></span>
                                                    <span x-text="Math.abs(rec.qc_delta.rejected_diff).toFixed(2) + 'm'"></span>
                                                </span>
                                            </template>
                                        </div>
                                    </td>

                                    <!-- Durasi Pending -->
                                    <td class="py-2.5 px-2 text-right whitespace-nowrap font-mono">
                                        <span x-show="getPendingMin(rec) > 0" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 text-amber-700 font-bold border border-amber-200 text-xs">
                                            <svg class="w-3 h-3 text-amber-500 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                            <span x-text="getPendingMin(rec).toFixed(2) + 'm'"></span>
                                        </span>
                                        <span x-show="!(getPendingMin(rec) > 0)" class="text-slate-300">-</span>
                                    </td>
                                </tr>
                                </template>
                            </tbody>
                        </template>
                    </table>
                </div>

                <!-- GRID VIEW CONTAINER -->
                <div x-show="viewMode === 'grid'" x-cloak class="p-4 sm:p-5 bg-slate-50/40">
                    
                    <!-- Grid View Toolbar (Select All & Quick Count) -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3.5 mb-4 border-b border-slate-200/70">
                        <div class="flex items-center gap-3">
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none hover:text-slate-900 transition">
                                <input type="checkbox" 
                                       @change="toggleSelectAll($event)" 
                                       :checked="isAllSelected" 
                                       class="rounded text-[#00B090] focus:ring-[#00B090] w-4 h-4 cursor-pointer accent-[#00B090]">
                                <span>Pilih Semua di Halaman Ini</span>
                            </label>
                            <span x-show="selectedIds.length > 0" class="text-xs px-2.5 py-0.5 rounded-full bg-[#00B090]/15 text-[#008970] font-extrabold shadow-2xs">
                                <span x-text="selectedIds.length"></span> terpilih (<span x-text="selectedStats.totalHours + ' jam'"></span>)
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 font-medium">
                            Menampilkan <span class="font-bold text-slate-800" x-text="recordings.length"></span> kartu rekaman
                        </div>
                    </div>

                    <!-- Grid Skeleton Loader -->
                    <div x-show="isLoading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        <template x-for="i in 8" :key="i">
                            <div class="animate-pulse bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-3">
                                <div class="flex justify-between items-center">
                                    <div class="w-4 h-4 bg-slate-200 rounded"></div>
                                    <div class="flex gap-1.5">
                                        <div class="w-14 h-5 bg-slate-200 rounded-lg"></div>
                                        <div class="w-16 h-5 bg-slate-200 rounded-lg"></div>
                                    </div>
                                </div>
                                <div class="space-y-1.5 py-1">
                                    <div class="h-4 bg-slate-200 rounded w-3/4"></div>
                                    <div class="h-3 bg-slate-100 rounded w-1/2"></div>
                                </div>
                                <div class="h-2 bg-slate-100 rounded-full w-full"></div>
                                <div class="flex justify-between items-center pt-2 border-t border-slate-100">
                                    <div class="w-24 h-6 bg-slate-200 rounded-xl"></div>
                                    <div class="w-14 h-4 bg-slate-200 rounded"></div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Grid Empty State -->
                    <div x-show="!isLoading && recordings.length === 0" class="p-16 text-center text-slate-400">
                        <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            </div>
                            <span class="text-sm font-bold text-slate-700 mb-1">Tidak Ada Rekaman</span>
                            <span class="text-xs text-slate-500">Coba ubah filter atau jalankan "Bot AIKu Studio" untuk menarik data baru.</span>
                        </div>
                    </div>

                    <!-- Grid Cards Loop -->
                    <div x-show="!isLoading && recordings.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        <template x-for="(rec, index) in recordings" :key="rec.record_id">
                            <div @click="toggleRowSelection(rec.record_id, index, $event)"
                                 :class="isRowSelected(rec.record_id) 
                                    ? 'bg-[#EDFAF8] border-[#00B090] ring-2 ring-[#00B090]/30 shadow-md' 
                                    : 'bg-white border-slate-200/80 hover:border-slate-300 hover:shadow-md shadow-xs'"
                                 class="group relative rounded-2xl border p-4 transition-all duration-150 cursor-pointer flex flex-col justify-between select-none">
                                
                                <!-- Card Main Content -->
                                <div>
                                    <!-- Header: Checkbox, Record ID & Status Badges -->
                                    <div class="flex items-center justify-between gap-2 mb-2.5">
                                        <!-- Selection Checkbox & ID -->
                                        <div class="flex items-center gap-1.5" @click.stop>
                                            <input type="checkbox"
                                                   :value="String(rec.record_id)"
                                                   :checked="isRowSelected(rec.record_id)"
                                                   @change="toggleRowSelection(rec.record_id, index, $event)"
                                                   class="rounded text-[#00B090] focus:ring-[#00B090] w-4 h-4 cursor-pointer accent-[#00B090]">
                                            <span class="text-[10px] font-mono text-slate-400" x-text="'#' + rec.record_id"></span>
                                        </div>

                                        <!-- Badges: QC Status -->
                                        <div class="flex items-center gap-1" @click.stop>
                                            <!-- QC Status Badge -->
                                            <span :class="rec.processing_status === 'processed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'" 
                                                  class="px-2 py-0.5 rounded-lg text-[10px] font-bold border" 
                                                  x-text="rec.processing_status || '-'"></span>
                                        </div>
                                    </div>

                                    <!-- Task Title -->
                                    <div class="mb-3">
                                        <h4 class="font-bold text-slate-800 text-sm leading-snug line-clamp-2 group-hover:text-brand-900 transition-colors"
                                            :title="rec.task_title"
                                            x-text="rec.task_title || 'Tugas Tanpa Judul'"></h4>
                                    </div>

                                    <div class="flex flex-wrap gap-1 mt-1" aria-label="Sumber rekaman">
                                            <template x-for="source in (rec.data_sources || [])" :key="source">
                                                <span class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-[10px] font-semibold"
                                                      :class="source === 'atlas' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200'"
                                                      x-text="source === 'atlas' ? 'Dashboard Verbos' : '1618 Robotics'"></span>
                                            </template>
                                            <span x-show="!(rec.data_sources || []).length" class="text-[10px] text-slate-400">Sumber belum diverifikasi</span>
                                        </div>

                                    <!-- Account & Timestamp Box -->
                                    <div class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-100 mb-3 space-y-1.5">
                                        <!-- Studio Account -->
                                        <div class="flex items-center justify-between text-xs">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                                <span class="font-bold text-slate-800 truncate" x-text="getAccountName(rec.participant_email)"></span>
                                            </div>
                                            <span class="font-mono text-[10px] text-slate-400 shrink-0 truncate max-w-[120px]" :title="rec.participant_email" x-text="rec.participant_email"></span>
                                        </div>

                                        <!-- Timestamp WITA -->
                                        <div class="flex items-center gap-1.5 text-[11px] text-slate-500 font-mono">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span x-text="formatWita(rec.recorded_at, rec.recorded_utc)"></span>
                                        </div>
                                    </div>

                                    <!-- Duration & Quality Breakdown -->
                                    <div class="mb-4">
                                        <!-- Total Duration Header -->
                                        <div class="flex items-baseline justify-between mb-1.5">
                                            <span class="text-[11px] font-semibold text-slate-500">Durasi Pengerjaan:</span>
                                            <div class="text-right">
                                                <span class="text-sm font-extrabold font-mono text-slate-900" x-text="(rec.duration_min || 0).toFixed(2) + 'm'"></span>
                                                <span class="text-[10px] font-mono text-slate-400 ml-1" x-text="'(' + (rec.duration_sec || 0).toFixed(0) + 's)'"></span>
                                            </div>
                                        </div>

                                        <!-- Visual Quality Segmented Bar -->
                                        <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden flex mb-2 border border-slate-200/60">
                                            <!-- Approved Segment -->
                                            <div class="bg-emerald-500 h-full transition-all duration-300"
                                                 :style="'width: ' + (((rec.billable_min || 0) / Math.max(rec.duration_min || 0.01, 0.01)) * 100) + '%'"
                                                 :title="'Billable: ' + (rec.billable_min || 0).toFixed(2) + 'm'"></div>
                                            <!-- Rejected Segment -->
                                            <div class="bg-rose-500 h-full transition-all duration-300"
                                                 :style="'width: ' + (((rec.rejected_min || 0) / Math.max(rec.duration_min || 0.01, 0.01)) * 100) + '%'"
                                                 :title="'Reject: ' + (rec.rejected_min || 0).toFixed(2) + 'm'"></div>
                                            <!-- Pending Segment -->
                                            <div class="bg-amber-400 h-full transition-all duration-300"
                                                 :style="'width: ' + (((getPendingMin(rec) || 0) / Math.max(rec.duration_min || 0.01, 0.01)) * 100) + '%'"
                                                 :title="'Pending: ' + getPendingMin(rec).toFixed(2) + 'm'"></div>
                                        </div>

                                        <!-- Mini Metric Chips -->
                                        <div class="grid grid-cols-3 gap-1 text-[10px] font-mono text-center">
                                            <div class="bg-emerald-50 text-emerald-800 rounded-md py-0.5 px-1 border border-emerald-100 relative"
                                                 :title="(rec.qc_delta && rec.qc_delta.billable_diff !== 0) ? ('Review QC: ' + (rec.qc_delta.billable_diff > 0 ? '+' : '') + rec.qc_delta.billable_diff.toFixed(2) + 'm dari ' + rec.qc_delta.prev_billable.toFixed(2) + 'm ' + (rec.qc_delta.changed_at_formatted || '')) : 'Durasi Approved (Billable)'">
                                                <div class="flex items-center justify-center gap-0.5">
                                                    <span class="font-bold" x-text="(rec.billable_min || 0).toFixed(1) + 'm'"></span>
                                                    <template x-if="rec.qc_delta && rec.qc_delta.billable_diff !== 0">
                                                        <span class="text-[9px] font-black" :class="rec.qc_delta.billable_diff > 0 ? 'text-emerald-700' : 'text-amber-700'" x-text="rec.qc_delta.billable_diff > 0 ? '▲' : '▼'"></span>
                                                    </template>
                                                </div>
                                                <span class="text-[9px] block text-emerald-600 font-sans font-semibold">Appr</span>
                                            </div>
                                            <div class="bg-rose-50 text-rose-800 rounded-md py-0.5 px-1 border border-rose-100 relative"
                                                 :title="(rec.qc_delta && rec.qc_delta.rejected_diff !== 0) ? ('Review QC: ' + (rec.qc_delta.rejected_diff > 0 ? '+' : '') + rec.qc_delta.rejected_diff.toFixed(2) + 'm dari ' + rec.qc_delta.prev_rejected.toFixed(2) + 'm ' + (rec.qc_delta.changed_at_formatted || '')) : 'Durasi Reject'">
                                                <div class="flex items-center justify-center gap-0.5">
                                                    <span class="font-bold" x-text="(rec.rejected_min || 0).toFixed(1) + 'm'"></span>
                                                    <template x-if="rec.qc_delta && rec.qc_delta.rejected_diff !== 0">
                                                        <span class="text-[9px] font-black" :class="rec.qc_delta.rejected_diff > 0 ? 'text-rose-700' : 'text-emerald-700'" x-text="rec.qc_delta.rejected_diff > 0 ? '▲' : '▼'"></span>
                                                    </template>
                                                </div>
                                                <span class="text-[9px] block text-rose-600 font-sans font-semibold">Rej</span>
                                            </div>
                                            <div class="bg-amber-50 text-amber-800 rounded-md py-0.5 px-1 border border-amber-100" title="Durasi Pending">
                                                <span class="font-bold" x-text="(getPendingMin(rec) || 0).toFixed(1) + 'm'"></span>
                                                <span class="text-[9px] block text-amber-600 font-sans font-semibold">Pend</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Footer: Assigned Worker -->
                                <div class="pt-3 border-t border-slate-100 relative" @click.stop>
                                    <div>
                                        <!-- Assigned Pill -->
                                        <template x-if="rec.assigned_worker_name">
                                            <button type="button"
                                                    @click="togglePopover(rec.record_id, $event)"
                                                    class="w-full flex items-center justify-between gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-semibold shadow-2xs hover:shadow-sm border transition cursor-pointer"
                                                    :class="getWorkerStyle(rec.assigned_worker_name)"
                                                    :style="getWorkerInlineStyle(rec.assigned_worker_name)">
                                                <div class="flex items-center gap-1.5 truncate">
                                                    <span class="w-5 h-5 rounded-lg flex items-center justify-center text-[10px] font-black uppercase shrink-0"
                                                          :class="getWorkerAvatarStyle(rec.assigned_worker_name)"
                                                          :style="getWorkerAvatarInlineStyle(rec.assigned_worker_name)"
                                                          x-text="getWorkerInitials(rec.assigned_worker_name)"></span>
                                                    <span class="truncate" x-text="getWorkerShortName(rec.assigned_worker_name)"></span>
                                                </div>
                                                <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                            </button>
                                        </template>

                                        <!-- Unassigned Action Pill -->
                                        <template x-if="!rec.assigned_worker_name">
                                            <button type="button"
                                                    @click="togglePopover(rec.record_id, $event)"
                                                    class="w-full flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100/80 border border-dashed border-amber-300 transition cursor-pointer">
                                                <span class="w-4 h-4 rounded-full bg-amber-200 text-amber-800 flex items-center justify-center font-bold text-[10px]">+</span>
                                                <span>Tandai Pekerja</span>
                                            </button>
                                        </template>

                                            @include('panel.partials.recording-worker-picker', ['pickerView' => 'grid'])
                                    </div>
                                </div>

                            </div>
                        </template>
                    </div>

                </div>

                <!-- PAGINATION FOOTER -->
                <div class="py-4 px-6 border-t border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                    <div>
                        Menampilkan <strong class="text-slate-800 font-semibold" x-text="recordings.length ? ((pagination.page - 1) * pagination.limit + 1) : 0"></strong> 
                        s/d <strong class="text-slate-800 font-semibold" x-text="Math.min(pagination.page * pagination.limit, pagination.total)"></strong> 
                        dari <strong class="text-slate-800 font-semibold" x-text="pagination.total"></strong> total data rekaman
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Limit Selector -->
                        <select x-model="pagination.limit" @change="applyFilters(1)" class="bg-white border border-slate-200 py-1.5 px-2.5 rounded-xl text-xs font-medium text-slate-700 focus:outline-none">
                            <option value="25">25 baris</option>
                            <option value="50">50 baris</option>
                            <option value="100">100 baris</option>
                        </select>

                        <!-- Previous Button -->
                        <button @click="pagination.page > 1 && applyFilters(pagination.page - 1)" 
                                :disabled="pagination.page <= 1"
                                class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition shadow-2xs">
                            Sebelumnya
                        </button>

                        <span class="px-2 font-bold text-slate-800">
                            <span x-text="pagination.page"></span> / <span x-text="pagination.totalPages || 1"></span>
                        </span>

                        <!-- Next Button -->
                        <button @click="pagination.page < pagination.totalPages && applyFilters(pagination.page + 1)" 
                                :disabled="pagination.page >= pagination.totalPages"
                                class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition shadow-2xs">
                            Selanjutnya
                        </button>
                    </div>
                </div>

            </div>

        </div>

    </main>

    <style>
        .recording-action-position { position:fixed; inset:auto 8px 16px; z-index:40; display:flex; justify-content:center; pointer-events:none; }
        @media (min-width:640px) { .recording-action-position { left:16px; right:16px; bottom:24px; } }
        @media (min-width:768px) { .recording-action-position.sidebar-visible { left:240px; } }
        @media (min-width:1101px) { .recording-action-position.sidebar-visible { left:264px; } }
    </style>
    <!-- Keep the selection dock inside the available content area. -->
    <div class="recording-action-position" :class="{ 'sidebar-visible': sidebarOpen }">
    <!-- FLOATING ACTION DOCK (Modern Linear-Style Quick Assignment Bar) -->
    <div x-show="selectedIds.length > 0" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-6"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-6"
         class="pointer-events-auto w-fit max-w-full bg-slate-900/95 backdrop-blur-md text-white px-3 sm:px-4 py-2 sm:py-2.5 rounded-2xl shadow-2xl border border-slate-700 flex flex-wrap items-center justify-between sm:justify-start gap-2 sm:gap-3 z-40 text-xs"
         x-data="{ dropdownOpen: false, searchWorker: '' }"
         x-cloak>
        
        <!-- Selection Counter Badge -->
        <div class="flex items-center gap-2 border-r border-slate-700 pr-3 shrink-0">
            <span class="w-5 h-5 rounded-full bg-[#00B090] text-slate-900 font-extrabold flex items-center justify-center text-[11px]" x-text="selectedIds.length"></span>
            <span class="font-medium text-slate-300 whitespace-nowrap">item terpilih</span>
        </div>

        <!-- Live Selected Duration Metrics (Total, Approved, Rejected & Pending Hours) -->
        <div class="flex min-w-0 flex-wrap items-center gap-2 border-r border-slate-700 pr-3">
            <!-- Total Hours Badge -->
            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-sky-500/20 border border-sky-400/50 text-sky-200 font-mono shadow-xs" 
                 title="Total Seluruh Durasi yang Dipilih">
                <svg class="w-3.5 h-3.5 text-sky-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="text-[10px] text-sky-300 font-bold uppercase tracking-wider hidden sm:inline">Total:</span>
                <span class="font-black text-xs text-white" x-text="selectedStats.totalHours + ' jam'"></span>
                <span class="text-[10px] text-sky-300 font-normal" x-text="'(' + selectedStats.totalMin.toFixed(1) + 'm)'"></span>
            </div>

            <!-- Approved Hours Badge -->
            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 font-mono shadow-xs" 
                 title="Total Durasi Approved yang Dipilih">
                <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                <span class="text-[10px] text-emerald-400 font-semibold uppercase tracking-wider hidden sm:inline">Approved:</span>
                <span class="font-black text-xs text-white" x-text="selectedStats.approvedHours + ' jam'"></span>
                <span class="text-[10px] text-emerald-400 font-normal" x-text="'(' + selectedStats.approvedMin.toFixed(1) + 'm)'"></span>
            </div>

            <!-- Rejected Hours Badge -->
            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-300 font-mono shadow-xs" 
                 title="Total Durasi Rejected yang Dipilih">
                <svg class="w-3.5 h-3.5 text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                <span class="text-[10px] text-rose-400 font-semibold uppercase tracking-wider hidden sm:inline">Reject:</span>
                <span class="font-black text-xs text-white" x-text="selectedStats.rejectedHours + ' jam'"></span>
                <span class="text-[10px] text-rose-400 font-normal" x-text="'(' + selectedStats.rejectedMin.toFixed(1) + 'm)'"></span>
            </div>

            <!-- Pending Badge (Conditionally shown if > 0) -->
            <template x-if="selectedStats.pendingMin > 0">
                <div class="hidden md:flex items-center gap-1.5 px-2 py-1 rounded-xl bg-amber-500/15 border border-amber-500/40 text-amber-300 font-mono shadow-xs"
                     title="Total Durasi Pending yang Dipilih">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 shrink-0"></span>
                    <span class="text-[10px] text-amber-400 font-semibold uppercase tracking-wider">Pending:</span>
                    <span class="font-black text-xs text-white" x-text="selectedStats.pendingHours + ' jam'"></span>
                </div>
            </template>
        </div>

        <!-- Konfirmasi Pemilik: Searchable Dropdown Button -->
        <div class="relative">
            <button type="button" 
                    @click="dropdownOpen = !dropdownOpen; if(dropdownOpen) $nextTick(() => $refs.workerSearchInput?.focus())" 
                    class="min-h-11 shrink-0 rounded-xl bg-white hover:bg-slate-100 text-slate-900 px-3.5 py-2 font-bold text-xs sm:text-sm flex items-center gap-2 border border-slate-200 shadow-sm transition cursor-pointer"
                    title="Pilih atau cari pemilik untuk rekaman terpilih">
                <svg class="w-4 h-4 text-[#00B090] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                <span>Konfirmasi Pemilik</span>
                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="dropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>

            <!-- Floating Searchable Dropdown Menu (Opens Above the floating bar) -->
            <div x-show="dropdownOpen" 
                 @click.outside="dropdownOpen = false; searchWorker = ''"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                 class="absolute bottom-full mb-3 left-1/2 -translate-x-1/2 sm:left-0 sm:translate-x-0 w-72 sm:w-80 bg-slate-900 border border-slate-700 rounded-2xl shadow-2xl p-3 z-50 text-slate-200"
                 x-cloak>
                
                <!-- Search Header -->
                <div class="flex items-center justify-between px-1 mb-2">
                    <span class="text-[11px] font-bold text-slate-300 uppercase tracking-wider">Pilih Pemilik / Kontributor</span>
                    <span class="text-[10px] text-emerald-400 bg-emerald-950/80 border border-emerald-800/80 px-2 py-0.5 rounded font-bold" x-text="allAssignableWorkers.length + ' pekerja'"></span>
                </div>

                <!-- Search Input Field with clear icon -->
                <div class="relative mb-2">
                    <input type="text"
                           x-ref="workerSearchInput"
                           x-model="searchWorker"
                           placeholder="Ketik nama atau tim..."
                           class="w-full bg-slate-950 border border-slate-700 text-white placeholder-slate-500 rounded-xl pl-8 pr-7 py-2 text-xs focus:ring-1 focus:ring-[#00B090] focus:border-[#00B090] outline-none transition">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <button x-show="searchWorker" @click="searchWorker = ''" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-white">✕</button>
                </div>

                <!-- Contributor List -->
                <div class="max-h-60 overflow-y-auto space-y-1 custom-scroll pr-1">
                    <template x-for="c in filteredAssignableWorkers(searchWorker)" :key="c.name">
                        <button type="button"
                                @click="applyFastAssign(c.name); dropdownOpen = false; searchWorker = ''"
                                class="w-full text-left flex items-center justify-between px-2.5 py-2 rounded-xl hover:bg-slate-800 transition group border border-transparent hover:border-slate-700">
                            <div class="flex items-center gap-2.5 truncate">
                                <div class="w-7 h-7 rounded-full bg-slate-800 border border-slate-700 text-[#00B090] group-hover:bg-[#00B090] group-hover:text-white font-bold flex items-center justify-center text-[10px] shrink-0 transition"
                                     x-text="getWorkerInitials(c.name)"></div>
                                <div class="truncate">
                                    <div class="text-xs font-semibold text-slate-200 group-hover:text-white truncate" x-text="c.name"></div>
                                    <div class="text-[10px] text-slate-400 truncate" x-text="c.team || 'Kontributor Studio'"></div>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-slate-500 group-hover:text-[#00B090] shrink-0 ml-2">Pilih →</span>
                        </button>
                    </template>

                    <!-- Empty State if no match -->
                    <div x-show="filteredAssignableWorkers(searchWorker).length === 0" 
                         class="text-center py-5 text-xs text-slate-400">
                        Tidak ditemukan pekerja dengan nama "<span x-text="searchWorker" class="text-white"></span>"
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick 1-Click Worker Assignment Buttons (Top 4) -->
        <div class="hidden sm:flex items-center gap-1.5 overflow-x-auto max-w-[200px] sm:max-w-xs">
            <span class="text-[11px] text-slate-400 mr-0.5">Cepat:</span>
            <template x-for="w in quickWorkers.slice(0, 4)" :key="w.name">
                <button type="button"
                        @click="applyFastAssign(w.name)" 
                        class="bg-slate-800 hover:bg-[#00B090] hover:text-white px-2.5 py-1.5 rounded-xl font-semibold transition text-slate-200 shrink-0 border border-slate-700 text-xs"
                        x-text="w.short"
                        :title="'Tugaskan ke ' + w.name"></button>
            </template>
        </div>

        <!-- Quick Status Buttons -->
        <div class="flex items-center gap-1.5 border-l border-slate-700 pl-3">
            <button @click="applyFastStatus('Paid')" class="bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-xl font-bold transition shadow-xs">
                ✓ Lunas
            </button>
            <button @click="applyFastStatus('Belum Rekap')" class="bg-slate-800 hover:bg-slate-700 text-slate-300 px-2.5 py-1.5 rounded-xl font-semibold transition border border-slate-700">
                Belum
            </button>
        </div>

        <!-- Deselect / Clear -->
        <button @click="selectedIds = []" class="text-slate-400 hover:text-white p-1 ml-1 rounded-lg transition" title="Batal Pilih">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>

    </div>

    </div>

    <!-- MODAL: KELOLA AKUN STUDIO (DYNAMIC STUDIO ACCOUNTS MANAGER) -->
    <div x-show="showAccountsModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 z-50" x-cloak>
        <div @click.outside="showAccountsModal = false" class="bg-white rounded-3xl w-full max-w-2xl overflow-hidden shadow-2xl border border-slate-200 flex flex-col max-h-[90vh]">
            
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-[#00B090] flex items-center justify-center font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Kelola Akun AIKu Studio</h3>
                        <p class="text-xs text-slate-500">Daftar akun yang dipantau bot untuk scraping & sinkronisasi data dari Verbos.</p>
                    </div>
                </div>
                <button @click="showAccountsModal = false" class="text-slate-400 hover:text-slate-700 p-2 rounded-xl hover:bg-slate-100 transition">✕</button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto space-y-6 flex-1">
                
                <!-- Card Tambah Akun Baru -->
                <div class="bg-slate-50/80 rounded-2xl p-4 border border-slate-200/80 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#00B090]"></span>
                            Tambah Akun Studio Baru
                        </span>
                        <button @click="isBatchAccountMode = !isBatchAccountMode" class="text-[11px] font-semibold text-[#009B7E] hover:underline" x-text="isBatchAccountMode ? 'Mode Input Satuan' : '+ Input Banyak Sekaligus (Batch)'"></button>
                    </div>

                    <!-- Single Mode -->
                    <div x-show="!isBatchAccountMode" class="flex gap-2">
                        <input type="text" 
                               x-model="newAccountInput" 
                               @keyup.enter="addNewStudioAccount()"
                               placeholder="Contoh: hajinew@kamerakitaid.site atau ketik hajinew saja"
                               class="flex-1 px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#00B090] focus:ring-1 focus:ring-[#00B090]">
                        <button @click="addNewStudioAccount()" 
                                :disabled="!newAccountInput.trim()"
                                class="bg-[#00B090] hover:bg-[#009B7E] disabled:opacity-50 text-white px-4 py-2 rounded-xl text-xs font-bold transition shadow-xs shrink-0 flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                            <span>Tambah Akun</span>
                        </button>
                    </div>

                    <!-- Batch Mode -->
                    <div x-show="isBatchAccountMode" class="space-y-2" x-cloak>
                        <textarea x-model="batchAccountInput" 
                                  rows="3" 
                                  placeholder="Paste daftar email akun di sini (pisahkan baris baru atau koma). Domain @kamerakitaid.site otomatis ditambahkan jika tidak ditulis."
                                  class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#00B090] focus:ring-1 focus:ring-[#00B090]"></textarea>
                        <div class="flex justify-end gap-2">
                            <button @click="isBatchAccountMode = false" class="px-3 py-1.5 text-xs text-slate-500 hover:text-slate-700">Batal</button>
                            <button @click="addNewStudioAccount(true)" 
                                    :disabled="!batchAccountInput.trim()"
                                    class="bg-[#00B090] hover:bg-[#009B7E] disabled:opacity-50 text-white px-4 py-1.5 rounded-xl text-xs font-bold transition shadow-xs">
                                Tambahkan Semua Akun
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Daftar Akun Terdaftar -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Akun Terdaftar</h4>
                            <span class="text-[11px] font-bold text-[#009B7E] bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100" x-text="accountsList.length + ' Akun Total'"></span>
                        </div>

                        <!-- Search within accounts modal -->
                        <div class="relative w-48 sm:w-56">
                            <input type="text" 
                                   x-model="modalAccountSearch" 
                                   placeholder="Filter akun..." 
                                   class="w-full pl-7 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:bg-white focus:border-[#00B090]">
                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                    </div>

                    <!-- Accounts List Grid/Table -->
                    <div class="border border-slate-200/90 rounded-2xl overflow-hidden max-h-72 overflow-y-auto divide-y divide-slate-100">
                        <template x-for="acc in filteredModalAccounts" :key="acc.email">
                            <div class="px-4 py-2.5 flex items-center justify-between hover:bg-slate-50 transition">
                                <div class="flex items-center gap-3 truncate">
                                    <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 font-bold flex items-center justify-center text-xs shrink-0"
                                         x-text="acc.name.substring(0, 2).toUpperCase()"></div>
                                    <div class="truncate">
                                        <div class="text-xs font-bold text-slate-900 flex items-center gap-2">
                                            <span x-text="acc.name"></span>
                                            <span x-show="acc.active" class="w-2 h-2 rounded-full bg-[#00B090]" title="Aktif"></span>
                                            <span x-show="!acc.active" class="w-2 h-2 rounded-full bg-slate-300" title="Nonaktif"></span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 truncate" x-text="acc.email"></div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <!-- Toggle Active Button -->
                                    <button @click="toggleStudioAccount(acc.email)" 
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition border"
                                            :class="acc.active ? 'bg-emerald-50 text-[#009B7E] border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200'"
                                            x-text="acc.active ? 'Aktif' : 'Nonaktif'"
                                            :title="acc.active ? 'Klik untuk nonaktifkan sementara' : 'Klik untuk aktifkan'"></button>

                                    <!-- Delete Button -->
                                    <button @click="deleteStudioAccount(acc.email)" 
                                            class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                            title="Hapus akun dari daftar">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </div>
                        </template>

                        <div x-show="filteredModalAccounts.length === 0" class="p-8 text-center text-xs text-slate-400">
                            Tidak ditemukan akun dengan kata kunci tersebut.
                        </div>
                    </div>
                </div>

                <!-- Info Box Bot Integration -->
                <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-2xl p-3.5 flex items-start gap-3 text-xs text-emerald-900">
                    <svg class="w-5 h-5 text-[#00B090] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div class="leading-relaxed">
                        <strong>Bot Sinkronisasi Otomatis Terhubung:</strong> Semua akun di daftar ini, baik aktif maupun nonaktif, akan diperiksa oleh bot saat sinkronisasi dijalankan (baik via tombol Web Panel maupun file .bat). Anda tidak perlu merevisi script secara manual lagi!
                    </div>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Tersimpan di: <code class="font-mono text-slate-700 bg-white px-1.5 py-0.5 rounded border border-slate-200">database AIKu Studio</code></span>
                <button @click="showAccountsModal = false" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl transition">
                    Selesai
                </button>
            </div>

        </div>
    </div>

    <!-- REALTIME BOT PROGRESS & ROBOT ANIMATION MODAL -->
    <div x-show="showConsoleModal" class="fixed inset-0 bg-slate-900/70 backdrop-blur-md flex items-center justify-center p-3 sm:p-4 z-50" x-cloak>
        <div @click.outside="showConsoleModal = false" class="bg-slate-950 text-slate-200 rounded-3xl w-full max-w-3xl overflow-hidden shadow-2xl border border-slate-800 flex flex-col max-h-[92vh] transition-all">
            
            <!-- STAGE 1: LIVE BOT PROGRESS & ANIMATED WALKING ROBOT -->
            <div class="relative bg-gradient-to-b from-slate-900 via-slate-900 to-slate-950 p-5 sm:p-6 border-b border-slate-800 overflow-hidden">
                <!-- Cyber subtle grid background -->
                <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(#00B090 1.5px, transparent 1.5px); background-size: 18px 18px;"></div>

                <!-- Top Modal Bar -->
                <div class="relative flex items-center justify-between mb-3 z-10">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block"></span>
                        <span class="w-3 h-3 rounded-full bg-emerald-500 inline-block animate-ping"></span>
                        <span class="text-xs font-mono font-bold tracking-wider text-emerald-400 ml-1.5 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="isSyncing || botProgress.isRunning"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <span x-text="(isSyncing || botProgress.isRunning) ? 'Bot AIKu Studio Sedang Berjalan Realtime' : 'Status Bot AIKu Studio'"></span>
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-mono font-semibold px-2.5 py-0.5 rounded-full border transition"
                              :class="(isSyncing || botProgress.isRunning) ? 'border-emerald-500/40 bg-emerald-950/70 text-emerald-300 animate-pulse' : (botProgress.stage === 'error' ? 'border-rose-500/50 bg-rose-950/80 text-rose-300 font-bold' : 'border-slate-700 bg-slate-900 text-slate-400')"
                              x-text="(isSyncing || botProgress.isRunning) ? '● LIVE SCRAPING' : (botProgress.stage === 'error' ? '✖ GAGAL' : 'IDLE / SELESAI')"></span>
                        <button @click="showConsoleModal = false" class="text-slate-400 hover:text-white p-1 rounded-lg transition" title="Tutup / Berjalan di Latar Belakang">✕</button>
                    </div>
                </div>

                <!-- Center: BOT & REAL-TIME PROGRESS INFO -->
                <div class="relative flex flex-col sm:flex-row items-center justify-between gap-5 py-1 z-10">
                    
                    <!-- GIF loops natively and is mounted only while synchronization is running. -->
                    <div class="flex flex-col items-center justify-center shrink-0">
                        <div class="w-40 h-32 sm:w-48 sm:h-36 flex items-center justify-center" aria-hidden="true">
                            <template x-if="isSyncing || botProgress.isRunning">
                                <img src="/assets/object/Loading%20BOT.gif" width="479" height="359" alt=""
                                     class="w-full h-full object-contain">
                            </template>
                            <svg x-show="!isSyncing && !botProgress.isRunning" class="w-12 h-12 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="4" y="5" width="16" height="14" rx="4"/>
                                <path d="M12 2v3M8 11h1m6 0h1m-7 4h6" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="mt-1 text-[11px] font-mono text-emerald-400 font-semibold tracking-wide">Bot AIKu Studio</div>
                    </div>

                    <!-- Right: Progress Percentage, Shimmer Bar, Account & Pipeline -->
                    <div class="flex-1 w-full space-y-3">
                        
                        <!-- Percentage Readout & Total Records -->
                        <div class="flex items-end justify-between">
                            <div>
                                <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider flex items-center gap-2">
                                    <span>Progress Sinkronisasi</span>
                                    <span class="text-[10px] px-2 py-0.5 rounded font-mono font-bold" 
                                          :class="botProgress.stage === 'error' ? 'bg-rose-950/90 text-rose-300 border border-rose-500/50' : 'bg-slate-800 text-emerald-400'"
                                          x-text="botProgress.stage ? botProgress.stage.toUpperCase() : 'STANDBY'"></span>
                                </div>
                                <div class="text-3xl sm:text-4xl font-extrabold tracking-tight mt-0.5 flex items-baseline gap-2"
                                     :class="botProgress.stage === 'error' ? 'text-rose-400' : 'text-white'">
                                    <span x-text="(botProgress.percent || 0) + '%'"></span>
                                    <span class="text-xs font-medium text-slate-400" x-show="botProgress.totalAccounts" 
                                          x-text="'(' + (botProgress.currentIndex || 0) + ' dari ' + botProgress.totalAccounts + ' akun)'"></span>
                                </div>
                            </div>
                            
                            <div class="text-right">
                                <div class="text-xs text-slate-400">Data Ditemukan: <span class="font-bold text-emerald-400 font-mono" x-text="(botProgress.recordsCount || 0) + ' data'"></span></div>
                                <div class="text-[11px] text-slate-400 mt-1">Terakhir Update: <span class="text-slate-200 font-mono font-semibold" x-text="formattedLastUpdate"></span></div>
                            </div>
                        </div>

                        <!-- Modern Shimmer Progress Bar -->
                        <div class="relative w-full h-3.5 bg-slate-800/80 rounded-full p-0.5 overflow-hidden border border-slate-700/80 shadow-inner">
                            <div class="h-full rounded-full transition-all duration-500 relative"
                                 :class="botProgress.stage === 'error' ? 'bg-gradient-to-r from-rose-600 via-rose-500 to-red-500' : 'bg-gradient-to-r from-emerald-500 via-teal-400 to-cyan-400'"
                                 :style="'width: ' + Math.max(botProgress.percent || 0, 3) + '%'">
                                <div class="absolute inset-0 bg-white/20 progress-shimmer" x-show="isSyncing || botProgress.isRunning"></div>
                            </div>
                        </div>

                        <!-- Current Account & Live Status Box -->
                        <div class="rounded-xl p-3 flex items-start gap-3 border transition"
                             :class="botProgress.stage === 'error' ? 'bg-rose-950/20 border-rose-900/60' : 'bg-slate-950/80 border-slate-800'">
                            <div class="w-8 h-8 rounded-lg font-mono font-bold flex items-center justify-center text-xs shrink-0 mt-0.5 border"
                                 :class="botProgress.stage === 'error' ? 'bg-rose-950/90 border-rose-500/50 text-rose-400' : 'bg-emerald-950/80 border-emerald-500/30 text-emerald-400'">
                                <span x-text="botProgress.stage === 'error' ? '!' : (botProgress.currentIndex || '0')"></span>
                            </div>
                            <div class="flex-1 truncate">
                                <div class="flex items-center justify-between text-xs font-semibold">
                                    <span class="truncate font-mono" :class="botProgress.stage === 'error' ? 'text-rose-300' : 'text-white'" x-text="botProgress.stage === 'error' ? 'Terjadi Kesalahan' : (botProgress.currentAccount || 'Menyiapkan sinkronisasi...')"></span>
                                    <span class="text-[10px] text-slate-400 shrink-0 ml-2 font-mono" x-text="botProgress.updatedAt ? formatTimeOnly(botProgress.updatedAt) : ''"></span>
                                </div>
                                <div class="text-[11px] truncate mt-0.5 font-mono"
                                     :class="botProgress.stage === 'error' ? 'text-rose-400 font-semibold' : 'text-emerald-400/90'"
                                     x-text="botProgress.message || 'Bot siap dijalankan kapan saja.'"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" aria-live="polite">
                            <template x-for="key in ['atlas', 'robotics']" :key="key">
                                <div class="rounded-xl border border-slate-700 bg-slate-900 p-3 min-w-0">
                                    <div class="flex justify-between text-xs font-bold text-white">
                                        <span x-text="key === 'atlas' ? 'Verbos' : '1618 Robotics'"></span>
                                        <span x-text="(botProgress.sources?.[key]?.percent || 0) + '%'"></span>
                                    </div>
                                    <p class="text-xs mt-2 break-words" :class="botProgress.sources?.[key]?.stage === 'failed' ? 'text-rose-300' : 'text-slate-300'" x-text="botProgress.sources?.[key]?.message || 'Menunggu proses.'"></p>
                                </div>
                            </template>
                        </div>
                        <button x-show="!isSyncing && botProgress.stage === 'error'" @click="triggerSyncAtlas('1618')" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm">Jalankan Ulang Sinkronisasi</button>

                    </div>

                </div>
            </div>

            <!-- STAGE 2: LIVE TERMINAL CONSOLE LOG STREAM -->
            <div class="p-4 flex-1 overflow-y-auto font-mono text-xs text-emerald-400 bg-slate-950 whitespace-pre-wrap leading-relaxed select-text min-h-[160px] max-h-60"
                 x-ref="consoleLogBox">
                <template x-if="botProgress.recent_logs && botProgress.recent_logs.length">
                    <div>
                        <template x-for="(log, lIdx) in botProgress.recent_logs" :key="lIdx">
                            <div class="hover:bg-slate-900/50 px-1 rounded py-0.5" x-text="log"></div>
                        </template>
                    </div>
                </template>
                <template x-if="!botProgress.recent_logs || !botProgress.recent_logs.length">
                    <span x-text="consoleOutput || 'Belum ada rekaman log terminal. Klik tombol Bot AIKu Studio untuk menjalankan sinkronisasi.'"></span>
                </template>
            </div>

            <!-- Footer: Controls & Background minimize button -->
            <div class="px-5 py-3 bg-slate-900 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400 font-mono flex-wrap gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full" :class="(isSyncing || botProgress.isRunning) ? 'bg-emerald-400 animate-ping' : 'bg-slate-600'"></span>
                    <span x-text="(isSyncing || botProgress.isRunning) ? 'Sedang streaming...' : 'Bot idle'"></span>
                </div>
                
                <div class="flex items-center gap-3">
                    <button @click="copyConsoleLog()" class="hover:text-emerald-400 flex items-center gap-1 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        <span>Salin Log</span>
                    </button>
                    
                    <button @click="fetchAutoSyncStatus()" class="hover:text-emerald-400 flex items-center gap-1 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        <span>Segarkan</span>
                    </button>

                    <button @click="showConsoleModal = false" class="bg-slate-800 hover:bg-slate-700 text-white font-semibold px-3 py-1 rounded-xl transition">
                        Tutup ke Latar Belakang
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- APPLICATION JAVASCRIPT LOGIC -->

    <script>
        function modernRecordingsApp() {
            return {
                sidebarOpen: (window.innerWidth < 768 ? false : (localStorage.getItem('aiku_sidebar_open') !== null ? localStorage.getItem('aiku_sidebar_open') === 'true' : true)),
                viewMode: (localStorage.getItem('aiku_recordings_view_mode') || 'list'),
                studioEmails: [
                    "hajisukur@kamerakitaid.site", "hajiwhite@kamerakitaid.site", "hajiputih@kamerakitaid.site",
                    "hajiputih4@kamerakitaid.site", "hajiwati@kamerakitaid.site", "hajiblack@kamerakitaid.site",
                    "hajihirang@kamerakitaid.site", "hajihirang4@kamerakitaid.site", "hajiplus@kamerakitaid.site",
                    "hajjpinkst@kamerakitaid.site", "hajipinkst2@kamerakitaid.site", "hajipinkst4@kamerakitaid.site",
                    "hajigufron@kamerakitaid.site", "hajibiru@kamerakitaid.site", "hajiblue@kamerakitaid.site",
                    "hajibiru4@kamerakitaid.site", "hajimail@kamerakitaid.site", "hajipink@kamerakitaid.site",
                    "hajipink2@kamerakitaid.site", "hajipink4@kamerakitaid.site", "hajiipin@kamerakitaid.site",
                    "hajihijau@kamerakitaid.site", "hajigreen@kamerakitaid.site", "hajihijau4@kamerakitaid.site",
                    "hajinuga@kamerakitaid.site", "stmariam2001@kamerakitaid.site", "hajimariyam@kamerakitaid.site",
                    "hajinuga2@kamerakitaid.site", "hajizikri@kamerakitaid.site"
                ],
                quickWorkers: [
                    { name: 'Aufa Anugraha', short: 'Aufa', initials: 'AU' },
                    { name: 'Muhamad Zikri Fadhilah', short: 'Zikri', initials: 'ZK' },
                    { name: 'Ghina Mawaddah', short: 'Ghina', initials: 'GH' },
                    { name: 'Muhammad Rio Hadi', short: 'Rio', initials: 'RO' },
                    { name: 'Rahmatullah', short: 'Rahmat', initials: 'RH' },
                    { name: 'Muhammad Diyoga', short: 'Yoga', initials: 'YG' },
                    { name: 'Martina Martha Tilopha', short: 'Bu Tina', initials: 'BT' },
                    { name: 'Fahri', short: 'Fahri', initials: 'FH' },
                    { name: 'Aida Fitri', short: 'Aida', initials: 'AD' }
                ],
                contributors: [],
                availableTasks: [],
                recordings: [],
                selectedIds: [],
                lastSelectedIndex: null,
                activePopover: null,
                workerPickerStyle: {},
                isLoading: false,
                isSyncing: false,
                adding1618Workers: false,
                pending1618Workers: [],
                syncPollingTimer: null,
                lastSyncedAt: null,
                showAutoSyncModal: false,
                showConsoleModal: false,
                consoleOutput: '',
                botProgress: {
                    isRunning: false,
                    stage: 'idle',
                    currentAccount: '',
                    currentIndex: 0,
                    totalAccounts: 0,
                    sources: {},
                    percent: 0,
                    message: 'Bot siap dijalankan kapan saja.',
                    recordsCount: 0,
                    recent_logs: [],
                    updatedAt: null
                },
                accountsList: [],
                showAccountsModal: false,
                isBatchAccountMode: false,
                newAccountInput: '',
                batchAccountInput: '',
                modalAccountSearch: '',
                autoSync: {
                    enabled: false,
                    intervalMinutes: 15,
                    lastRun: null,
                    nextRun: null
                },
                filters: {
                    email: 'all',
                    worker: 'all',
                    task: 'all',
                    status: 'all',
                    source: 'all',
                    search: '',
                    datePreset: 'all',
                    startDate: '',
                    endDate: ''
                },
                datePickerOpen: false,
                datePickerViewDate: new Date(),
                datePickerSelectingStart: null,
                datePickerHoverDate: null,
                datePickerMonth1: null,
                datePickerMonth2: null,
                pagination: {
                    page: 1,
                    limit: 50,
                    total: 0,
                    totalPages: 1
                },
                stats: {
                    totalRecords: 0,
                    totalMinutes: 0,
                    billableMinutes: 0,
                    rejectedMinutes: 0,
                    pendingMinutes: 0,
                    assignedCount: 0,
                    unassignedCount: 0,
                    paidCount: 0,
                    belumCount: 0,
                    belumRekapCount: 0
                },

                get recordingGroups() {
                    const groups = [];
                    for (const rec of this.recordings) {
                        const meta = rec.shift_group || { key: 'unknown', label: 'Tanggal belum tersedia', time: '' };
                        if (!groups.length || groups[groups.length - 1].key !== meta.key) groups.push({ ...meta, records: [] });
                        groups[groups.length - 1].records.push(rec);
                    }
                    return groups;
                },

                get isAllSelected() {
                    return this.recordings.length > 0 && this.recordings.every(r => this.isRowSelected(r.record_id));
                },

                get selectedStats() {
                    const ids = this.selectedIds || [];
                    if (!ids.length) {
                        return {
                            count: 0,
                            approvedMin: 0,
                            approvedHours: '0.00',
                            rejectedMin: 0,
                            rejectedHours: '0.00',
                            pendingMin: 0,
                            pendingHours: '0.00',
                            totalMin: 0,
                            totalHours: '0.00'
                        };
                    }

                    const idSet = new Set(ids.map(String));
                    let appr = 0;
                    let rej = 0;
                    let pend = 0;
                    let total = 0;

                    (this.recordings || []).forEach(r => {
                        if (idSet.has(String(r.record_id))) {
                            const b = parseFloat(r.billable_min) || 0;
                            const rj = parseFloat(r.rejected_min) || 0;
                            const p = parseFloat(this.getPendingMin(r)) || 0;
                            const t = parseFloat(r.duration_min) || (b + rj + p);

                            appr += b;
                            rej += rj;
                            pend += p;
                            total += t;
                        }
                    });

                    return {
                        count: ids.length,
                        approvedMin: appr,
                        approvedHours: (appr / 60).toFixed(2),
                        rejectedMin: rej,
                        rejectedHours: (rej / 60).toFixed(2),
                        pendingMin: pend,
                        pendingHours: (pend / 60).toFixed(2),
                        totalMin: total,
                        totalHours: (total / 60).toFixed(2)
                    };
                },

                get formattedLastUpdate() {
                    if (!this.lastSyncedAt) return 'Belum Sinkron';
                    try {
                        const d = new Date(this.lastSyncedAt);
                        if (isNaN(d.getTime())) return '-';

                        const timeStr = new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Makassar',
                            hour: '2-digit',
                            minute: '2-digit',
                            hour12: false
                        }).format(d);

                        const dateStr = new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Makassar',
                            day: 'numeric',
                            month: 'short'
                        }).format(d);

                        const nowWita = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Makassar', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
                        const dWita = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Makassar', year: 'numeric', month: '2-digit', day: '2-digit' }).format(d);

                        if (nowWita === dWita) {
                            return `Hari Ini, ${timeStr} WITA`;
                        } else {
                            return `${dateStr}, ${timeStr} WITA`;
                        }
                    } catch (e) {
                        return '-';
                    }
                },

                get formattedLastUpdateFull() {
                    if (!this.lastSyncedAt) return 'Belum ada riwayat sinkronisasi';
                    try {
                        const d = new Date(this.lastSyncedAt);
                        if (isNaN(d.getTime())) return '-';
                        return new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Makassar',
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                            hour12: false
                        }).format(d) + ' WITA';
                    } catch (e) {
                        return '-';
                    }
                },

                isRowSelected(recordId) {
                    const target = String(recordId);
                    return this.selectedIds.some(id => String(id) === target);
                },

                copyConsoleLog() {
                    let text = '';
                    if (this.botProgress.recent_logs && this.botProgress.recent_logs.length) {
                        text = this.botProgress.recent_logs.join('\n');
                    } else {
                        text = this.consoleOutput || '';
                    }
                    if (navigator.clipboard && text) {
                        navigator.clipboard.writeText(text);
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Tersalin!',
                                text: 'Log terminal bot berhasil disalin ke clipboard.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    }
                },

                async syncRequest(url, options = {}) {
                    const res = await fetch(url, { ...options, headers: { Accept: 'application/json', ...(options.headers || {}) } });
                    let data;
                    try { data = await res.json(); } catch (_) { throw new Error('Respons server tidak valid (HTTP ' + res.status + '). Muat ulang halaman.'); }
                    if (!res.ok) throw new Error(data.error || data.message || 'Permintaan gagal (HTTP ' + res.status + ').');
                    return data;
                },

                async fetchAutoSyncStatus() {
                    try {
                        const res = await fetch('/api/studio-recordings/sync-status');
                        if (res.ok) {
                            const data = await res.json();
                            const wasRunning = this.isSyncing;
                            this.isSyncing = Boolean(data.isRunning);
                            if (data.lastSyncedAt) this.lastSyncedAt = data.lastSyncedAt;
                            if (data.autoSync) this.autoSync = data.autoSync;
                            if (Array.isArray(data.pending1618Workers)) this.pending1618Workers = data.pending1618Workers;
                            if (data.progress) {
                                this.botProgress = { ...this.botProgress, ...data.progress };
                                if (data.progress.recent_logs && data.progress.recent_logs.length) {
                                    this.consoleOutput = data.progress.recent_logs.join('\n');
                                }
                            }
                            if (data.liveOutput) {
                                this.consoleOutput = data.liveOutput;
                            } else if (data.lastResult && data.lastResult.output && !this.consoleOutput) {
                                this.consoleOutput = data.lastResult.output;
                            }

                            // If bot is active (via .bat or schedule), automatically start smooth polling!
                            if (!wasRunning && data.isRunning) {
                                this.startLiveSyncPolling();
                            }
                        }
                    } catch (e) {
                        console.error('Error fetching sync status:', e);
                    }
                },

                startLiveSyncPolling() {
                    if (this.syncPollingTimer) clearInterval(this.syncPollingTimer);
                    this.syncPollingTimer = setInterval(async () => {
                        try {
                            const data = await this.syncRequest('/api/studio-recordings/sync-status');
                            if (data.autoSync) this.autoSync = data.autoSync;
                            if (Array.isArray(data.pending1618Workers)) this.pending1618Workers = data.pending1618Workers;
                            this.isSyncing = Boolean(data.isRunning);
                            if (data.lastSyncedAt) this.lastSyncedAt = data.lastSyncedAt;
                            if (data.progress) {
                                this.botProgress = { ...this.botProgress, ...data.progress };
                                if (data.progress.recent_logs && data.progress.recent_logs.length) {
                                    this.consoleOutput = data.progress.recent_logs.join('\n');
                                }
                            }
                            if (data.liveOutput) {
                                this.consoleOutput = data.liveOutput;
                            }

                            this.$nextTick(() => {
                                const box = this.$refs.consoleLogBox;
                                if (box) box.scrollTop = box.scrollHeight;
                            });

                            if (!data.isRunning) {
                                clearInterval(this.syncPollingTimer);
                                this.syncPollingTimer = null;
                                this.applyFilters(this.pagination.page);

                                const isError = (data.progress && data.progress.stage === 'error') || 
                                                (data.lastResult && data.lastResult.exitCode !== 0 && data.lastResult.exitCode !== null);

                                if (isError) {
                                    const errMsg = data.progress?.message || data.lastResult?.error || 'Sinkronisasi bot terhenti atau mengalami kegagalan.';
                                    if (typeof Swal !== 'undefined') {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Sinkronisasi Gagal!',
                                            text: errMsg,
                                            confirmButtonColor: '#ef4444'
                                        });
                                    }
                                } else {
                                    if (typeof Swal !== 'undefined') {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Sinkronisasi Selesai!',
                                            text: data.progress?.message || 'Kedua sumber selesai diproses.',
                                            timer: 2500,
                                            showConfirmButton: false
                                        });
                                    }
                                }
                            }
                        } catch (e) {
                            this.botProgress.message = 'Gagal membaca progres: ' + e.message + ' Pemeriksaan akan dicoba kembali.';
                        }
                    }, 2000);
                },

                async toggleAutoSync() {
                    try {
                        const data = await this.syncRequest('/api/studio-recordings/auto-sync-toggle', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ enabled: !this.autoSync.enabled, intervalMinutes: this.autoSync.intervalMinutes })
                        });
                        if (data.autoSync) {
                            this.autoSync = data.autoSync;
                            Swal.fire({
                                icon: this.autoSync.enabled ? 'success' : 'info',
                                title: this.autoSync.enabled ? 'Auto-Sync Diaktifkan' : 'Auto-Sync Dinonaktifkan',
                                text: this.autoSync.enabled ? `Verbos dan 1618 disinkronkan setiap ${this.autoSync.intervalMinutes} menit.` : 'Jadwal otomatis Verbos dan 1618 dinonaktifkan.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }
                    } catch (e) {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: e.message });
                    }
                },

                async changeAutoSyncInterval(mins) {
                    try {
                        const data = await this.syncRequest('/api/studio-recordings/auto-sync-toggle', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ enabled: true, intervalMinutes: mins })
                        });
                        if (data.autoSync) {
                            this.autoSync = data.autoSync;
                        }
                    } catch (e) {
                        Swal.fire({ icon: 'error', title: 'Jadwal Gagal Disimpan', text: e.message });
                    }
                },

                async openConsoleModal() {
                    await this.fetchAutoSyncStatus();
                    this.showConsoleModal = true;
                },

                formatTimeOnly(dtStr) {
                    if (!dtStr) return '-';
                    try {
                        const d = new Date(dtStr);
                        return new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Makassar',
                            hour: '2-digit',
                            minute: '2-digit',
                            hour12: false
                        }).format(d) + ' WITA';
                    } catch (e) {
                        return '-';
                    }
                },

                async initApp() {
                    this.updateDatePickerMonths();
                    // Watch sidebarOpen in recordingsApp
                    this.$watch('sidebarOpen', val => { if (window.innerWidth >= 768) { try { localStorage.setItem('aiku_sidebar_open', String(val)); } catch(e) {} } });
                    this.$watch('viewMode', val => { try { localStorage.setItem('aiku_recordings_view_mode', String(val)); } catch(e) {} });
                    await this.fetchContributors();
                    this.fetchStudioAccounts();
                    this.fetchAvailableTasks();
                    await this.fetchRecordings(1);
                    await this.fetchAutoSyncStatus();
                    setInterval(() => {
                        this.fetchAutoSyncStatus();
                    }, 10000);
                },

                async fetchContributors() {
                    try {
                        const res = await fetch('/api/contributors');
                        if (res.ok) {
                            const data = await res.json();
                            const rawList = Array.isArray(data) ? data : (data.contributors || []);
                            this.contributors = rawList.map(c => ({
                                ...c,
                                id: c.id || c.contributor_id,
                                contributor_id: c.contributor_id || c.id,
                                name: c.name || c.nama || '',
                                nama: c.nama || c.name || ''
                            }));
                        }
                    } catch (e) {
                        console.error('Error fetching contributors:', e);
                    }
                },

                get allAssignableWorkers() {
                    const list = [];
                    const seen = new Set();
                    
                    if (this.contributors && this.contributors.length > 0) {
                        this.contributors.forEach(c => {
                            const name = (c.nama || c.name || '').trim();
                            if (name && !seen.has(name.toLowerCase())) {
                                seen.add(name.toLowerCase());
                                list.push({
                                    name: name,
                                    team: c.hp || (c.shift ? `Shift ${c.shift}` : 'Kontributor Studio')
                                });
                            }
                        });
                    }
                    
                    if (this.quickWorkers && this.quickWorkers.length > 0) {
                        this.quickWorkers.forEach(w => {
                            const name = (w.name || '').trim();
                            if (name && !seen.has(name.toLowerCase())) {
                                seen.add(name.toLowerCase());
                                list.push({
                                    name: name,
                                    team: 'Kontributor Studio'
                                });
                            }
                        });
                    }
                    
                    return list.sort((a, b) => a.name.localeCompare(b.name));
                },

                filteredAssignableWorkers(query) {
                    const list = this.allAssignableWorkers;
                    if (!query || !query.trim()) return list;
                    const q = query.trim().toLowerCase();
                    return list.filter(w => 
                        (w.name && w.name.toLowerCase().includes(q)) || 
                        (w.team && w.team.toLowerCase().includes(q))
                    );
                },

                getAccountName(email) {
                    if (!email) return '-';
                    const cleanEmail = String(email).trim().toLowerCase();
                    const found = (this.accountsList || []).find(a => a.email && a.email.toLowerCase() === cleanEmail);
                    if (found) {
                        // Prioritaskan Catatan Akun dari halaman HP & Akun Studio
                        if (found.account_name && String(found.account_name).trim() !== '') {
                            return String(found.account_name).trim();
                        }
                        if (found.name && !/^\d+$/.test(String(found.name).trim())) {
                            return String(found.name).trim();
                        }
                        if (found.phone_label) {
                            return 'HP ' + found.phone_label;
                        }
                    }
                    const prefix = cleanEmail.split('@')[0];
                    const match = prefix.match(/aiku([a-z]+)(\d*)/i);
                    if (match) {
                        const phone = match[1].charAt(0).toUpperCase() + match[1].slice(1);
                        return 'HP ' + phone + (match[2] ? ' ' + match[2] : '');
                    }
                    if (/^\d+$/.test(prefix)) {
                        return 'Akun #' + prefix;
                    }
                    return prefix;
                },

                getStatusLabel(status) {
                    switch (status) {
                        case 'approved': return 'Approved (Billable)';
                        case 'rejected': return 'Rejected';
                        case 'pending': return 'Pending';
                        case 'qc_changed': return '✨ Ada Perubahan QC';
                        case 'unassigned': return 'Belum Ditandai';
                        default: return 'Semua Status QC';
                    }
                },

                async fetchStudioAccounts() {
                    try {
                        const res = await fetch('/api/studio-accounts');
                        if (res.ok) {
                            const data = await res.json();
                            this.accountsList = data.accounts || [];
                            const activeEmails = this.accountsList.filter(a => a.active).map(a => a.email);
                            if (activeEmails.length > 0) {
                                this.studioEmails = activeEmails;
                            }
                        }
                    } catch (e) {
                        console.error('Error fetching studio accounts:', e);
                    }
                },

                openAccountsModal() {
                    this.showAccountsModal = true;
                    this.newAccountInput = '';
                    this.batchAccountInput = '';
                    this.modalAccountSearch = '';
                    this.fetchStudioAccounts();
                },

                get filteredModalAccounts() {
                    if (!this.modalAccountSearch || !this.modalAccountSearch.trim()) {
                        return this.accountsList;
                    }
                    const q = this.modalAccountSearch.trim().toLowerCase();
                    return this.accountsList.filter(a => 
                        a.email.toLowerCase().includes(q) || 
                        a.name.toLowerCase().includes(q)
                    );
                },

                async addNewStudioAccount(isBatch = false) {
                    let payload = {};
                    if (isBatch) {
                        if (!this.batchAccountInput.trim()) return;
                        payload = { raw_text: this.batchAccountInput.trim() };
                    } else {
                        if (!this.newAccountInput.trim()) return;
                        payload = { email: this.newAccountInput.trim() };
                    }

                    try {
                        const res = await fetch('/api/studio-accounts', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                        const data = await res.json();
                        if (data.success) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil Disimpan',
                                    text: data.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            }
                            this.newAccountInput = '';
                            this.batchAccountInput = '';
                            this.isBatchAccountMode = false;
                            await this.fetchStudioAccounts();
                        } else {
                            alert('Gagal menambah akun: ' + (data.error || 'Terjadi kesalahan'));
                        }
                    } catch (e) {
                        console.error('Error saving account:', e);
                        alert('Gagal menghubungi server');
                    }
                },

                async deleteStudioAccount(email) {
                    const accName = email.split('@')[0];
                    if (typeof Swal !== 'undefined') {
                        const confirm = await Swal.fire({
                            title: 'Hapus Akun Studio?',
                            text: `Apakah Anda yakin ingin menghapus akun "${accName}" (${email}) dari daftar pantauan bot?`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#ef4444',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Ya, Hapus!',
                            cancelButtonText: 'Batal'
                        });
                        if (!confirm.isConfirmed) return;
                    }

                    try {
                        const res = await fetch(`/api/studio-accounts/${encodeURIComponent(email)}`, {
                            method: 'DELETE'
                        });
                        const data = await res.json();
                        if (data.success) {
                            if (this.filters.email === email) {
                                this.filters.email = 'all';
                                this.applyFilters(1);
                            }
                            await this.fetchStudioAccounts();
                        } else {
                            alert('Gagal menghapus akun: ' + (data.error || 'Terjadi kesalahan'));
                        }
                    } catch (e) {
                        console.error('Error deleting account:', e);
                    }
                },

                async toggleStudioAccount(email) {
                    try {
                        const res = await fetch(`/api/studio-accounts/${encodeURIComponent(email)}/toggle`, {
                            method: 'PUT'
                        });
                        const data = await res.json();
                        if (data.success) {
                            await this.fetchStudioAccounts();
                        }
                    } catch (e) {
                        console.error('Error toggling account:', e);
                    }
                },

                filteredStudioEmails(query) {
                    if (!query || !query.trim()) return this.studioEmails;
                    const q = query.trim().toLowerCase();
                    return this.studioEmails.filter(email => {
                        const name = this.getAccountName(email).toLowerCase();
                        return email.toLowerCase().includes(q) || name.includes(q);
                    });
                },

                async fetchAvailableTasks() {
                    try {
                        const res = await fetch('/api/studio-recordings/tasks');
                        if (res.ok) {
                            const data = await res.json();
                            const list = Array.isArray(data) ? data : (data.tasks || []);
                            const set = new Set(this.availableTasks || []);
                            list.forEach(t => t && set.add(t));
                            this.availableTasks = Array.from(set).sort();
                        }
                    } catch (e) {
                        console.error('Error fetching tasks:', e);
                    }
                },

                filteredTasks(query) {
                    if (!query || !query.trim()) return this.availableTasks || [];
                    const q = query.trim().toLowerCase();
                    return (this.availableTasks || []).filter(task => (task || '').toLowerCase().includes(q));
                },

                async fetchRecordings(page = 1) {
                    this.isLoading = true;
                    this.pagination.page = page;
                    try {
                        const params = new URLSearchParams({
                            page: this.pagination.page,
                            limit: this.pagination.limit,
                            email: this.filters.email,
                            worker: this.filters.worker,
                            status: this.filters.status,
                            search: this.filters.search
                        });
                        if (this.filters.task && this.filters.task !== 'all') params.append('task', this.filters.task);
                        if (this.filters.source && this.filters.source !== 'all') params.append('source', this.filters.source);
                        if (this.filters.startDate) params.append('startDate', this.filters.startDate);
                        if (this.filters.endDate) params.append('endDate', this.filters.endDate);

                        const res = await fetch(`/api/studio-recordings?${params.toString()}`);
                        if (res.ok) {
                            const data = await res.json();
                            this.recordings = data.recordings || [];
                            this.pagination.total = data.total || 0;
                            this.pagination.totalPages = data.totalPages || 1;
                            if (data.lastSyncedAt) {
                                this.lastSyncedAt = data.lastSyncedAt;
                            }
                            if (data.stats) {
                                this.stats = { ...this.stats, ...data.stats };
                            }
                            (data.recordings || []).forEach(r => {
                                if (r.task_title && !this.availableTasks.includes(r.task_title)) {
                                    this.availableTasks.push(r.task_title);
                                    this.availableTasks.sort();
                                }
                            });
                        }
                    } catch (e) {
                        console.error('Error fetching recordings:', e);
                    } finally {
                        this.isLoading = false;
                    }
                },

                applyFilters(page = 1) {
                    this.selectedIds = [];
                    this.fetchRecordings(page);
                },

                resetFilters() {
                    this.filters = {
                        email: 'all',
                        worker: 'all',
                        task: 'all',
                        status: 'all',
                        source: 'all',
                        search: '',
                        datePreset: 'all',
                        startDate: '',
                        endDate: ''
                    };
                    this.applyFilters(1);
                },

                toggleDatePicker() {
                    this.datePickerOpen = !this.datePickerOpen;
                    if (this.datePickerOpen) {
                        this.datePickerSelectingStart = null;
                        this.datePickerHoverDate = null;
                        if (this.filters.startDate) {
                            const parts = this.filters.startDate.split('-');
                            if (parts.length === 3) {
                                this.datePickerViewDate = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, 1);
                            }
                        } else {
                            this.datePickerViewDate = new Date();
                        }
                        this.updateDatePickerMonths();
                    }
                },

                datePickerPrevMonth() {
                    this.datePickerViewDate = new Date(this.datePickerViewDate.getFullYear(), this.datePickerViewDate.getMonth() - 1, 1);
                    this.updateDatePickerMonths();
                },

                datePickerNextMonth() {
                    this.datePickerViewDate = new Date(this.datePickerViewDate.getFullYear(), this.datePickerViewDate.getMonth() + 1, 1);
                    this.updateDatePickerMonths();
                },

                updateDatePickerMonths() {
                    this.datePickerMonth1 = this.buildMonthDays(this.datePickerViewDate, 0);
                    this.datePickerMonth2 = this.buildMonthDays(this.datePickerViewDate, 1);
                },

                buildMonthDays(baseDate, offsetMonth) {
                    const d = new Date(baseDate.getFullYear(), baseDate.getMonth() + offsetMonth, 1);
                    const year = d.getFullYear();
                    const month = d.getMonth();
                    const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

                    const firstDayIndex = d.getDay(); // 0 = Minggu
                    const totalDays = new Date(year, month + 1, 0).getDate();

                    const days = [];
                    // Hari dari bulan sebelumnya untuk padding grid
                    const prevMonthDays = new Date(year, month, 0).getDate();
                    for (let i = firstDayIndex - 1; i >= 0; i--) {
                        const prevM = month === 0 ? 11 : month - 1;
                        const prevY = month === 0 ? year - 1 : year;
                        const dayNum = prevMonthDays - i;
                        days.push({
                            day: dayNum,
                            dateStr: `${prevY}-${String(prevM + 1).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`,
                            isCurrentMonth: false,
                            dayOfWeek: (firstDayIndex - 1 - i + 7) % 7
                        });
                    }

                    // Hari bulan ini
                    for (let i = 1; i <= totalDays; i++) {
                        const dayOfWeek = (firstDayIndex + i - 1) % 7;
                        days.push({
                            day: i,
                            dateStr: `${year}-${String(month + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`,
                            isCurrentMonth: true,
                            dayOfWeek: dayOfWeek
                        });
                    }

                    // Hari bulan berikutnya untuk mengisi sisa grid (kelipatan 7)
                    const remaining = (7 - (days.length % 7)) % 7;
                    for (let i = 1; i <= remaining; i++) {
                        const nextM = month === 11 ? 0 : month + 1;
                        const nextY = month === 11 ? year + 1 : year;
                        days.push({
                            day: i,
                            dateStr: `${nextY}-${String(nextM + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`,
                            isCurrentMonth: false,
                            dayOfWeek: (days.length) % 7
                        });
                    }

                    return {
                        year,
                        month,
                        title: `${monthNames[month]} ${year}`,
                        days
                    };
                },

                onDatePickerDateClick(dateStr) {
                    if (!this.datePickerSelectingStart) {
                        // Klik pertama: pilih tanggal mulai
                        this.datePickerSelectingStart = dateStr;
                        this.datePickerHoverDate = dateStr;
                    } else {
                        // Klik kedua:
                        if (dateStr === this.datePickerSelectingStart) {
                            // Klik 2x pada tanggal yang SAMA -> Filter 1 Hari Saja!
                            this.filters.startDate = dateStr;
                            this.filters.endDate = dateStr;
                        } else if (dateStr < this.datePickerSelectingStart) {
                            this.filters.startDate = dateStr;
                            this.filters.endDate = this.datePickerSelectingStart;
                        } else {
                            this.filters.startDate = this.datePickerSelectingStart;
                            this.filters.endDate = dateStr;
                        }
                        this.filters.datePreset = 'custom';
                        this.datePickerSelectingStart = null;
                        this.datePickerHoverDate = null;
                        this.datePickerOpen = false;
                        this.applyFilters(1);
                    }
                },

                onDatePickerDateHover(dateStr) {
                    if (this.datePickerSelectingStart) {
                        this.datePickerHoverDate = dateStr;
                    }
                },

                isDatePickerStart(dateStr) {
                    if (this.datePickerSelectingStart) {
                        if (this.datePickerHoverDate && this.datePickerHoverDate < this.datePickerSelectingStart) {
                            return dateStr === this.datePickerHoverDate;
                        }
                        return dateStr === this.datePickerSelectingStart;
                    }
                    return Boolean(this.filters.startDate && dateStr === this.filters.startDate);
                },

                isDatePickerEnd(dateStr) {
                    if (this.datePickerSelectingStart) {
                        if (!this.datePickerHoverDate || this.datePickerHoverDate === this.datePickerSelectingStart) {
                            return false;
                        }
                        if (this.datePickerHoverDate < this.datePickerSelectingStart) {
                            return dateStr === this.datePickerSelectingStart;
                        }
                        return dateStr === this.datePickerHoverDate;
                    }
                    return Boolean(this.filters.endDate && dateStr === this.filters.endDate && this.filters.endDate !== this.filters.startDate);
                },

                isDatePickerInRange(dateStr) {
                    let start = this.datePickerSelectingStart || this.filters.startDate;
                    let end = this.datePickerSelectingStart ? this.datePickerHoverDate : this.filters.endDate;
                    if (!start || !end) return false;
                    if (start > end) {
                        const tmp = start;
                        start = end;
                        end = tmp;
                    }
                    return dateStr > start && dateStr < end;
                },

                isDatePickerSingle(dateStr) {
                    if (this.datePickerSelectingStart) {
                        return false;
                    }
                    return Boolean(this.filters.startDate && this.filters.startDate === this.filters.endDate && dateStr === this.filters.startDate);
                },

                isDatePickerToday(dateStr) {
                    const now = new Date();
                    const ymd = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
                    return dateStr === ymd;
                },

                getDateRangeLabel() {
                    if (!this.filters.startDate && !this.filters.endDate) {
                        return 'Rentang Tanggal';
                    }
                    const formatIndo = (ymd) => {
                        if (!ymd) return '';
                        const parts = ymd.split('-');
                        if (parts.length !== 3) return ymd;
                        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                        return `${parseInt(parts[2], 10)} ${months[parseInt(parts[1], 10) - 1]} ${parts[0]}`;
                    };

                    if (this.filters.startDate && this.filters.startDate === this.filters.endDate) {
                        return `${formatIndo(this.filters.startDate)} (1 Hari)`;
                    }
                    if (this.filters.startDate && this.filters.endDate) {
                        return `${formatIndo(this.filters.startDate)} – ${formatIndo(this.filters.endDate)}`;
                    }
                    if (this.filters.startDate) {
                        return `Mulai ${formatIndo(this.filters.startDate)}`;
                    }
                    return 'Rentang Tanggal';
                },

                getDateRangeSummary() {
                    if (!this.filters.startDate && !this.filters.endDate) return 'Belum ada filter tanggal';
                    const formatIndo = (ymd) => {
                        if (!ymd) return '';
                        const parts = ymd.split('-');
                        if (parts.length !== 3) return ymd;
                        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                        return `${parseInt(parts[2], 10)} ${months[parseInt(parts[1], 10) - 1]} ${parts[0]}`;
                    };

                    if (this.filters.startDate === this.filters.endDate) {
                        return `Terpilih: ${formatIndo(this.filters.startDate)} (1 Hari)`;
                    }
                    const d1 = new Date(this.filters.startDate);
                    const d2 = new Date(this.filters.endDate);
                    const diffDays = Math.round(Math.abs((d2 - d1) / (1000 * 60 * 60 * 24))) + 1;
                    return `Terpilih: ${formatIndo(this.filters.startDate)} s/d ${formatIndo(this.filters.endDate)} (${diffDays} Hari)`;
                },

                clearDateFilter() {
                    this.filters.startDate = '';
                    this.filters.endDate = '';
                    this.filters.datePreset = 'all';
                    this.datePickerSelectingStart = null;
                    this.datePickerHoverDate = null;
                    this.applyFilters(1);
                },

                selectDatePreset(preset) {
                    this.filters.datePreset = preset;
                    this.applyDatePreset();
                    this.datePickerSelectingStart = null;
                    this.datePickerHoverDate = null;
                    this.datePickerOpen = false;
                },

                applyDatePreset() {
                    const now = new Date();
                    const witaString = new Intl.DateTimeFormat('en-CA', {
                        timeZone: 'Asia/Makassar',
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit'
                    }).format(now);

                    const toYMD = (d) => {
                        const year = d.getFullYear();
                        const month = String(d.getMonth() + 1).padStart(2, '0');
                        const day = String(d.getDate()).padStart(2, '0');
                        return `${year}-${month}-${day}`;
                    };

                    const [yNum, mNum, dNum] = witaString.split('-').map(Number);
                    const today = new Date(yNum, mNum - 1, dNum);

                    if (this.filters.datePreset === 'all') {
                        this.filters.startDate = '';
                        this.filters.endDate = '';
                    } else if (this.filters.datePreset === 'today') {
                        this.filters.startDate = toYMD(today);
                        this.filters.endDate = toYMD(today);
                    } else if (this.filters.datePreset === 'yesterday') {
                        const y = new Date(today);
                        y.setDate(y.getDate() - 1);
                        this.filters.startDate = toYMD(y);
                        this.filters.endDate = toYMD(y);
                    } else if (this.filters.datePreset === 'thisMonth') {
                        const firstDay = new Date(yNum, mNum - 1, 1);
                        const lastDay = new Date(yNum, mNum, 0);
                        this.filters.startDate = toYMD(firstDay);
                        this.filters.endDate = toYMD(lastDay);
                    } else if (this.filters.datePreset === 'period1') {
                        const firstDay = new Date(yNum, mNum - 1, 1);
                        const midDay = new Date(yNum, mNum - 1, 15);
                        this.filters.startDate = toYMD(firstDay);
                        this.filters.endDate = toYMD(midDay);
                    } else if (this.filters.datePreset === 'period2') {
                        const startDay = new Date(yNum, mNum - 1, 16);
                        const lastDay = new Date(yNum, mNum, 0);
                        this.filters.startDate = toYMD(startDay);
                        this.filters.endDate = toYMD(lastDay);
                    } else if (this.filters.datePreset === 'custom') {
                        return;
                    }
                    this.applyFilters(1);
                },

                toggleSelectAll() {
                    if (this.isAllSelected) {
                        const pageIds = new Set(this.recordings.map(r => String(r.record_id)));
                        this.selectedIds = this.selectedIds.filter(id => !pageIds.has(String(id)));
                    } else {
                        const set = new Set([...this.selectedIds.map(String), ...this.recordings.map(r => String(r.record_id))]);
                        this.selectedIds = Array.from(set);
                    }
                },

                toggleRowSelection(recordId, index, event) {
                    const target = String(recordId);
                    if (event && event.shiftKey && this.lastSelectedIndex !== null) {
                        const start = Math.min(this.lastSelectedIndex, index);
                        const end = Math.max(this.lastSelectedIndex, index);
                        const rangeIds = this.recordings.slice(start, end + 1).map(r => String(r.record_id));
                        const set = new Set([...this.selectedIds.map(String), ...rangeIds]);
                        this.selectedIds = Array.from(set);
                    } else {
                        if (this.isRowSelected(recordId)) {
                            this.selectedIds = this.selectedIds.map(String).filter(id => id !== target);
                        } else {
                            this.selectedIds = [...this.selectedIds.map(String), target];
                        }
                        this.lastSelectedIndex = index;
                    }
                },

                handleRowClick(event, recordId, index) {
                    this.toggleRowSelection(recordId, index, event);
                },

                async applyFastAssign(workerName) {
                    if (!this.selectedIds.length) return;
                    try {
                        const contributor = this.contributors.find(c => (c.name || c.nama || "").toLowerCase() === workerName.toLowerCase());
                        const res = await fetch('/api/studio-recordings/batch-assign', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                record_ids: this.selectedIds,
                                worker_name: workerName,
                                contributor_id: contributor ? contributor.contributor_id : null
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.recordings.forEach(r => {
                                if (this.selectedIds.includes(r.record_id)) {
                                    r.assigned_worker_name = workerName;
                                    r.assigned_contributor_id = contributor ? contributor.contributor_id : null;
                                }
                            });
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: `${this.selectedIds.length} rekaman ditugaskan ke ${workerName}`,
                                timer: 2000,
                                showConfirmButton: false
                            });
                            this.selectedIds = [];
                            this.refreshStatsOnly();
                        }
                    } catch (err) {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
                    }
                },

                async applyFastStatus(status) {
                    if (!this.selectedIds.length) return;
                    try {
                        const res = await fetch('/api/studio-recordings/batch-assign', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                record_ids: this.selectedIds,
                                payment_status: status
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.recordings.forEach(r => {
                                if (this.selectedIds.includes(r.record_id)) {
                                    r.manual_payment_status = status;
                                }
                            });
                            Swal.fire({
                                icon: 'success',
                                title: 'Status Diperbarui',
                                text: `${this.selectedIds.length} rekaman diubah statusnya menjadi ${status}`,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            this.selectedIds = [];
                            this.refreshStatsOnly();
                        }
                    } catch (err) {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
                    }
                },

                async assignWorker(recordId, workerName) {
                    try {
                        const contributor = workerName ? this.contributors.find(c => c.name.toLowerCase() === workerName.toLowerCase()) : null;
                        const res = await fetch('/api/studio-recordings/batch-assign', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                record_ids: [recordId],
                                worker_name: workerName || '',
                                contributor_id: contributor ? contributor.contributor_id : null
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            const rec = this.recordings.find(r => r.record_id === recordId);
                            if (rec) {
                                rec.assigned_worker_name = workerName;
                                rec.assigned_contributor_id = contributor ? contributor.contributor_id : null;
                            }
                            this.refreshStatsOnly();
                        }
                    } catch (err) {
                        console.error('Error assigning worker:', err);
                    }
                },

                async cyclePaymentStatus(recordId, currentStatus) {
                    let nextStatus = 'Paid';
                    if (currentStatus === 'Paid') nextStatus = 'Belum Rekap';
                    else if (currentStatus === 'Belum Rekap') nextStatus = 'Paid';
                    else nextStatus = 'Paid';

                    try {
                        const res = await fetch('/api/studio-recordings/batch-assign', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                record_ids: [recordId],
                                payment_status: nextStatus
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            const rec = this.recordings.find(r => r.record_id === recordId);
                            if (rec) {
                                rec.manual_payment_status = nextStatus;
                            }
                            this.refreshStatsOnly();
                        }
                    } catch (err) {
                        console.error('Error cycling payment status:', err);
                    }
                },

                async openQuickAssignAccountModal() {
                    const accName = this.getAccountName(this.filters.email);
                    const { value: workerName } = await Swal.fire({
                        title: `Tandai Akun ${accName}`,
                        text: `Pilih kontributor untuk SEMUA rekaman kosong di akun ${this.filters.email}:`,
                        input: 'select',
                        inputOptions: this.contributors.reduce((acc, c) => {
                            acc[c.name] = c.name;
                            return acc;
                        }, {}),
                        inputPlaceholder: '-- Pilih Pekerja --',
                        showCancelButton: true,
                        confirmButtonText: 'Terapkan ke Akun Ini',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#00B090'
                    });

                    if (workerName) {
                        this.executeQuickAssignAccount(workerName);
                    }
                },

                async executeQuickAssignAccount(workerName) {
                    try {
                        Swal.fire({
                            title: 'Menerapkan...',
                            text: 'Menandai seluruh rekaman akun ini...',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });

                        const contributor = this.contributors.find(c => (c.name || c.nama || "").toLowerCase() === workerName.toLowerCase());
                        const res = await fetch(`/api/studio-recordings?email=${encodeURIComponent(this.filters.email)}&worker=unassigned&limit=1000`);
                        const data = await res.json();
                        const unassignedIds = (data.recordings || []).map(r => r.record_id);

                        if (!unassignedIds.length) {
                            Swal.fire({ icon: 'info', title: 'Selesai', text: 'Tidak ada rekaman kosong di akun ini.' });
                            return;
                        }

                        const updateRes = await fetch('/api/studio-recordings/batch-assign', {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                record_ids: unassignedIds,
                                worker_name: workerName,
                                contributor_id: contributor ? contributor.contributor_id : null
                            })
                        });
                        const updateData = await updateRes.json();

                        if (updateData.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: `${updateData.updated} rekaman berhasil ditugaskan ke ${workerName}.`
                            });
                            this.applyFilters(1);
                        }
                    } catch (e) {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: e.message });
                    }
                },

                async refreshStatsOnly() {
                    try {
                        const params = new URLSearchParams({ email: this.filters.email, limit: 1 });
                        const res = await fetch(`/api/studio-recordings?${params.toString()}`);
                        if (res.ok) {
                            const data = await res.json();
                            if (data.stats) this.stats = { ...this.stats, ...data.stats };
                        }
                    } catch (e) {}
                },

                async addNewWorkersTo1618() {
                    if (this.adding1618Workers || !this.pending1618Workers.length) return;
                    this.adding1618Workers = true;
                    try {
                        const data = await this.syncRequest('/api/studio-recordings/1618-add-workers', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({})
                        });
                        if (Array.isArray(data.pending1618Workers)) {
                            this.pending1618Workers = data.pending1618Workers;
                        }
                        this.showAutoSyncModal = false;
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Worker Ditambahkan ke 1618',
                                text: data.message || 'Email baru berhasil didaftarkan ke 1618 Robotics.',
                                timer: 3000,
                                showConfirmButton: false
                            });
                        }
                    } catch (err) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'error', title: 'Gagal Add Worker 1618', text: err.message });
                        } else {
                            alert(err.message);
                        }
                    } finally {
                        this.adding1618Workers = false;
                    }
                },

                async triggerSyncAtlas(source = '1618') {
                    this.isSyncing = true;
                    const label = source === '1618' ? '1618 Robotics' : (source === 'verbos' || source === 'atlas' ? 'Dashboard Verbos' : 'Verbos & 1618');
                    this.botProgress = {
                        isRunning: true,
                        stage: 'starting',
                        sources: {},
                        currentAccount: 'Memulai proses...',
                        currentIndex: 0,
                        totalAccounts: this.studioEmails.length,
                        percent: 2,
                        message: 'Memulai bot sinkronisasi ' + label + '...',
                        recordsCount: 0,
                        recent_logs: ['[00:00:00] Memulai bot sinkronisasi ' + label + '...']
                    };
                    // Open the progress modal immediately.
                    this.showConsoleModal = true;

                    try {
                        await this.syncRequest('/api/studio-recordings/sync-now', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ source: source })
                        });
                        this.startLiveSyncPolling();
                    } catch (err) {
                        this.isSyncing = false;
                        this.botProgress.isRunning = false;
                        this.botProgress.stage = 'error';
                        this.botProgress.message = err.message;
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'error', title: 'Gagal Menjalankan Bot', text: err.message });
                        }
                    }
                },

                
                getQCStatus(r) {
                    if (!r) return 'pending';
                    const b = parseFloat(r.billable_min) || 0;
                    const rej = parseFloat(r.rejected_min) || 0;
                    if (b > 0) return 'approved';
                    if (rej > 0) return 'rejected';
                    return 'pending';
                },

                getQCLabel(r) {
                    const st = this.getQCStatus(r);
                    if (st === 'approved') return 'Accepted';
                    if (st === 'rejected') return 'Canceled';
                    return 'Pending';
                },

                formatProfileDate(dtStr) {
                    if (!dtStr) return '-';
                    try {
                        const d = new Date(dtStr);
                        const now = new Date();
                        
                        const timeStr = new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Makassar',
                            hour: '2-digit',
                            minute: '2-digit',
                            hour12: false
                        }).format(d);

                        const dateWita = new Intl.DateTimeFormat('en-CA', {
                            timeZone: 'Asia/Makassar',
                            year: 'numeric', month: '2-digit', day: '2-digit'
                        }).format(d);

                        const todayWita = new Intl.DateTimeFormat('en-CA', {
                            timeZone: 'Asia/Makassar',
                            year: 'numeric', month: '2-digit', day: '2-digit'
                        }).format(now);

                        const yDate = new Date(now);
                        yDate.setDate(yDate.getDate() - 1);
                        const yesterdayWita = new Intl.DateTimeFormat('en-CA', {
                            timeZone: 'Asia/Makassar',
                            year: 'numeric', month: '2-digit', day: '2-digit'
                        }).format(yDate);

                        if (dateWita === todayWita) {
                            return 'Today at ' + timeStr + ' WITA';
                        } else if (dateWita === yesterdayWita) {
                            return 'Yesterday at ' + timeStr + ' WITA';
                        } else {
                            const dateStr = new Intl.DateTimeFormat('id-ID', {
                                timeZone: 'Asia/Makassar',
                                day: 'numeric', month: 'short'
                            }).format(d);
                            return dateStr + ' at ' + timeStr + ' WITA';
                        }
                    } catch (e) {
                        return dtStr;
                    }
                },

                
                togglePopover(id, event) {
                    if (this.activePopover === id) { this.activePopover = null; return; }
                    const anchor = event.currentTarget.getBoundingClientRect();
                    const width = Math.min(620, window.innerWidth - 24);
                    const height = Math.min(540, window.innerHeight - 24);
                    const left = Math.max(12, Math.min(anchor.left, window.innerWidth - width - 12));
                    let top = anchor.bottom + 8;
                    const below = window.innerHeight - anchor.bottom - 20;
                    const above = anchor.top - 20;
                    if (below < height && above > below) top = Math.max(12, anchor.top - Math.min(height, above) - 8);
                    this.workerPickerStyle = { left: left + 'px', top: top + 'px', width: width + 'px', maxHeight: Math.min(height, window.innerHeight - top - 12) + 'px' };
                    this.activePopover = id;
                },

                getPendingMin(rec) {
                    if (!rec) return 0;
                    if (rec.pending_min && rec.pending_min > 0) return rec.pending_min;
                    if (rec.processing_status === 'processing') return rec.duration_min || 0;
                    if ((!rec.billable_min || rec.billable_min === 0) && (!rec.rejected_min || rec.rejected_min === 0) && (rec.duration_min || 0) > 0) {
                        return rec.duration_min || 0;
                    }
                    return 0;
                },

                formatWita(recorded_at, recorded_utc) {
                    let d = null;
                    if (recorded_at) {
                        let s = String(recorded_at).trim();
                        if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(\.\d+)?$/.test(s)) {
                            s = s.replace(' ', 'T') + 'Z';
                        }
                        const parsed = new Date(s);
                        if (!isNaN(parsed.getTime())) {
                            d = parsed;
                        }
                    }
                    if ((!d || isNaN(d.getTime())) && recorded_utc) {
                        let s = String(recorded_utc).trim();
                        if (s.endsWith(' WITA')) {
                            s = s.replace(/ WITA$/, ' +0800');
                        } else if (s.endsWith(' UTC')) {
                            s = s.replace(/ UTC$/, ' +0000');
                        }
                        const parsed = new Date(s);
                        if (!isNaN(parsed.getTime())) {
                            d = parsed;
                        }
                    }
                    if (!d || isNaN(d.getTime())) {
                        return recorded_utc || recorded_at || '-';
                    }
                    try {
                        const fmt = new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Makassar',
                            day: 'numeric',
                            month: 'short',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit',
                            hour12: false
                        }).format(d);
                        return fmt.replace('.', ':') + ' WITA';
                    } catch (e) {
                        return recorded_utc || recorded_at || '-';
                    }
                },

                getWorkerShortName(name) {
                    if (!name) return 'Belum Ditandai';
                    const parts = name.split(' ');
                    if (parts[0].toLowerCase() === 'martina') return 'Bu Tina';
                    if (parts[0].toLowerCase() === 'muhamad' && parts[1]) return parts[1];
                    if (parts[0].toLowerCase() === 'muhammad' && parts[1]) return parts[1];
                    return parts[0];
                },

                getWorkerInitials(name) {
                    if (!name) return '?';
                    const parts = name.split(' ');
                    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
                    return name.substring(0, 2).toUpperCase();
                },

                workerColorClasses: {
                    violet: { pill: 'bg-violet-50 text-violet-700 border-violet-200', avatar: 'bg-violet-200 text-violet-800' },
                    blue: { pill: 'bg-blue-50 text-blue-700 border-blue-200', avatar: 'bg-blue-200 text-blue-800' },
                    sky: { pill: 'bg-sky-50 text-sky-700 border-sky-200', avatar: 'bg-sky-200 text-sky-800' },
                    cyan: { pill: 'bg-cyan-50 text-cyan-700 border-cyan-200', avatar: 'bg-cyan-200 text-cyan-800' },
                    teal: { pill: 'bg-teal-50 text-teal-700 border-teal-200', avatar: 'bg-teal-200 text-teal-800' },
                    emerald: { pill: 'bg-emerald-50 text-emerald-700 border-emerald-200', avatar: 'bg-emerald-200 text-emerald-800' },
                    lime: { pill: 'bg-lime-50 text-lime-700 border-lime-200', avatar: 'bg-lime-200 text-lime-800' },
                    amber: { pill: 'bg-amber-50 text-amber-700 border-amber-200', avatar: 'bg-amber-200 text-amber-800' },
                    orange: { pill: 'bg-orange-50 text-orange-700 border-orange-200', avatar: 'bg-orange-200 text-orange-800' },
                    rose: { pill: 'bg-rose-50 text-rose-700 border-rose-200', avatar: 'bg-rose-200 text-rose-800' },
                    pink: { pill: 'bg-pink-50 text-pink-700 border-pink-200', avatar: 'bg-pink-200 text-pink-800' },
                    fuchsia: { pill: 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200', avatar: 'bg-fuchsia-200 text-fuchsia-800' },
                    purple: { pill: 'bg-purple-50 text-purple-700 border-purple-200', avatar: 'bg-purple-200 text-purple-800' },
                    indigo: { pill: 'bg-indigo-50 text-indigo-700 border-indigo-200', avatar: 'bg-indigo-200 text-indigo-800' },
                    slate: { pill: 'bg-slate-100 text-slate-700 border-slate-200', avatar: 'bg-slate-200 text-slate-700' },
                },

                resolveWorkerColorKey(name) {
                    const n = (name || '').trim().toLowerCase();
                    if (!n) return 'slate';

                    if (Array.isArray(this.contributors) && this.contributors.length) {
                        const matched = this.contributors.find(c => {
                            const full = (c.nama || c.name || '').trim().toLowerCase();
                            return full === n || (full && n.length >= 3 && full.includes(n));
                        });
                        if (matched && matched.badge_color) {
                            if (this.workerColorClasses[matched.badge_color]) {
                                return matched.badge_color;
                            }
                            if (/^#[0-9a-f]{6}$/i.test(matched.badge_color)) {
                                return matched.badge_color;
                            }
                        }
                    }

                    if (n.includes('aufa')) return 'violet';
                    if (n.includes('zikri')) return 'blue';
                    if (n.includes('ghina')) return 'rose';
                    if (n.includes('rio')) return 'cyan';
                    if (n.includes('rahmat')) return 'emerald';
                    if (n.includes('yoga') || n.includes('diyoga')) return 'amber';
                    if (n.includes('tina') || n.includes('tilopha')) return 'purple';
                    if (n.includes('fahri')) return 'indigo';
                    if (n.includes('aida')) return 'pink';
                    if (n.includes('maryam') || n.includes('mariyam')) return 'teal';
                    return 'slate';
                },

                getWorkerStyle(name) {
                    const key = this.resolveWorkerColorKey(name);
                    if (key.startsWith('#')) return '';
                    return (this.workerColorClasses[key] || this.workerColorClasses.slate).pill;
                },

                getWorkerAvatarStyle(name) {
                    const key = this.resolveWorkerColorKey(name);
                    if (key.startsWith('#')) return '';
                    return (this.workerColorClasses[key] || this.workerColorClasses.slate).avatar;
                },

                getWorkerInlineStyle(name) {
                    const key = this.resolveWorkerColorKey(name);
                    if (!key.startsWith('#')) return '';
                    const clean = key.slice(1);
                    const r = parseInt(clean.substring(0, 2), 16);
                    const g = parseInt(clean.substring(2, 4), 16);
                    const b = parseInt(clean.substring(4, 6), 16);
                    const dr = Math.max(0, Math.round(r * 0.62));
                    const dg = Math.max(0, Math.round(g * 0.62));
                    const db = Math.max(0, Math.round(b * 0.62));
                    return `background-color: rgba(${r}, ${g}, ${b}, 0.14); color: rgb(${dr}, ${dg}, ${db}); border-color: rgba(${r}, ${g}, ${b}, 0.42);`;
                },

                getWorkerAvatarInlineStyle(name) {
                    const key = this.resolveWorkerColorKey(name);
                    if (!key.startsWith('#')) return '';
                    const clean = key.slice(1);
                    const r = parseInt(clean.substring(0, 2), 16);
                    const g = parseInt(clean.substring(2, 4), 16);
                    const b = parseInt(clean.substring(4, 6), 16);
                    const dr = Math.max(0, Math.round(r * 0.62));
                    const dg = Math.max(0, Math.round(g * 0.62));
                    const db = Math.max(0, Math.round(b * 0.62));
                    return `background-color: rgba(${r}, ${g}, ${b}, 0.25); color: rgb(${dr}, ${dg}, ${db});`;
                },

                formatWITA(dateStr) {
                    if (!dateStr) return '-';
                    try {
                        const d = new Date(dateStr);
                        return new Intl.DateTimeFormat('id-ID', {
                            timeZone: 'Asia/Makassar',
                            day: 'numeric',
                            month: 'short',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit',
                            hour12: false
                        }).format(d) + ' WITA';
                    } catch (e) {
                        return dateStr;
                    }
                },

                formatDuration(minutes) {
                    if (!minutes || isNaN(minutes)) return '0m';
                    const num = parseFloat(minutes);
                    const hours = Math.floor(num / 60);
                    const mins = Math.round(num % 60);
                    if (hours > 0) {
                        return `${hours}h ${mins}m`;
                    }
                    return `${mins}m`;
                }

            }
        }
    </script>
</body>
</html>
