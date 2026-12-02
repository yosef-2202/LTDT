<?php
/**
 * SKYGRAPH LAB • TRỰC QUAN HÓA LÝ THUYẾT ĐỒ THỊ & THUẬT TOÁN TÌM ĐƯỜNG NGẮN NHẤT
 * Theme: Pink • Map-left Layout
 */
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>SKYGRAPH LAB • Lý Thuyết Đồ Thị & Thuật Toán Tìm Đường</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/map-visualizer.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .custom-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scroll::-webkit-scrollbar-track { background: #fce7f3; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #f9a8d4; border-radius: 9999px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #f472b6; }
        
        /* Fix Sticky Table */
        .trace-sticky thead th { position: sticky; top: 0; z-index: 20; background-color: #fce7f3; }
        .trace-sticky th:first-child, .trace-sticky td:first-child { 
            position: sticky; 
            left: 0; 
            z-index: 10; 
            background-color: #ffffff; 
            border-right: 1px solid #fbcfe8;
        }
        .trace-sticky thead th:first-child { background-color: #fce7f3; }
        .trace-sticky tr.bg-pink-100 td:first-child { background-color: #fce7f3; }
        .trace-sticky tr:hover td:first-child { background-color: #fdf2f8; }
    </style>
</head>
<body class="bg-gradient-to-br from-pink-50 via-rose-50 to-pink-50 min-h-screen flex" x-data="skyTravelApp()" x-init="initApp()">

    <!-- ═══════ SIDEBAR (LEFT) ═══════ -->
    <aside x-show="isSidebarOpen" x-transition.opacity.duration.300ms class="hidden lg:flex flex-col w-64 bg-white border-r border-pink-200/80 h-screen sticky top-0 shrink-0 shadow-sm z-[1000]">
        <div class="p-5 border-b border-pink-100 flex items-center gap-3 bg-gradient-to-r from-pink-50/50 to-white">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-pink-400 to-rose-500 text-white flex items-center justify-center font-black text-lg shadow-md shadow-pink-500/30 shrink-0">
                G
            </div>
            <div class="min-w-0">
                <div class="font-bold text-pink-950 text-sm truncate">Quản trị viên</div>
                <div class="text-[11px] text-pink-500 font-mono">System Admin</div>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto custom-scroll p-4 space-y-6">
            <div>
                <div class="text-[10px] font-bold text-pink-400 uppercase tracking-wider mb-2 px-2">Chức năng chính</div>
                <nav class="space-y-1">
                    <button @click="mobileTab = 'map'; if(!isDesktop) window.scrollTo(0,0)" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition bg-pink-50 text-pink-600 border border-pink-100">
                        <span class="text-lg">🗺️</span> Bản đồ
                    </button>
                    <button @click="activeModal = 'matrix'" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-pink-50 hover:text-pink-600 transition border border-transparent">
                        <span class="text-lg">🔢</span> Ma trận trọng số
                    </button>
                    <button @click="activeModal = 'flight_manager'" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-pink-50 hover:text-pink-600 transition border border-transparent">
                        <span class="text-lg">⚙️</span> Quản lý Đồ thị
                    </button>
                    <button @click="activeModal = 'bookings_list'" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-pink-50 hover:text-pink-600 transition border border-transparent">
                        <div class="flex items-center gap-3">
                            <span class="text-lg">🎫</span> Danh sách Vé
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-pink-100 text-pink-600 text-[10px] font-bold" x-text="bookings.length"></span>
                    </button>
                </nav>
            </div>

            <div>
                <div class="text-[10px] font-bold text-pink-400 uppercase tracking-wider mb-2 px-2">Hệ thống & Trợ giúp</div>
                <nav class="space-y-1">
                    <button @click="activeModal = 'theory'" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-pink-50 hover:text-pink-600 transition border border-transparent">
                        <span class="text-lg">📘</span> Lý thuyết Đồ thị
                    </button>
                    <button @click="resetSimulation()" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-pink-50 hover:text-pink-600 transition border border-transparent">
                        <span class="text-lg">🔄</span> Làm mới mô phỏng
                    </button>
                </nav>
            </div>
        </div>

        <div class="p-4 border-t border-pink-100 bg-pink-50/30 text-[10px] text-center text-pink-400 font-mono">
            SKYGRAPH LAB © 2024
        </div>
    </aside>

    <!-- ═══════ MAIN WRAPPER (RIGHT) ═══════ -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen pb-20 lg:pb-0">
        
        <!-- HEADER -->
        <header class="bg-gradient-to-r from-pink-950 via-rose-950 to-pink-950 text-white border-b border-pink-800/60 sticky top-0 z-[900] shadow-lg">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
                
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="isSidebarOpen = !isSidebarOpen" class="hidden lg:flex p-1.5 rounded-lg bg-pink-900/50 hover:bg-pink-800 text-pink-200 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    </button>

                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-pink-400 to-rose-500 text-white flex items-center justify-center font-black text-lg shadow-lg shadow-pink-500/40 shrink-0 lg:hidden">
                        G
                    </div>
                    
                    <div class="hidden lg:flex items-center gap-2">
                        <span class="font-extrabold text-sm tracking-tight text-white">SKYGRAPH LAB</span>
                        <span class="px-2 py-0.5 text-[10px] font-mono font-bold rounded-full bg-pink-500/20 text-pink-200 border border-pink-400/30">
                            G = (V, E, w)
                        </span>
                    </div>
                </div>

                <div class="hidden xl:flex items-center gap-2 text-xs font-mono bg-pink-900/50 px-3 py-1.5 rounded-lg border border-pink-800/70">
                    <span class="text-pink-400">|V| =</span><b class="text-pink-200" x-text="analysis.vertex_count ?? 0"></b>
                    <span class="text-pink-700">|</span>
                    <span class="text-pink-400">|E| =</span><b class="text-fuchsia-300" x-text="analysis.edge_count ?? 0"></b>
                    <span class="text-pink-700">|</span>
                    <span class="text-pink-400">D =</span><b class="text-rose-300" x-text="analysis.density ?? 0"></b>
                </div>
            </div>
        </header>

        <!-- CONTROL BAR — nền hồng pastel -->
        <section class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 pt-4">
            <div class="bg-pink-50/60 rounded-2xl shadow-sm border border-pink-200/50 p-3.5 sm:p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                    <div class="lg:col-span-3">
                        <label class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-pink-600 mb-1">
                            <span>Đỉnh xuất phát (s)</span>
                            <span class="font-mono text-pink-700" x-text="form.source"></span>
                        </label>
                        <select x-model="form.source" class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm font-medium bg-white/70 focus:bg-white focus:ring-2 focus:ring-pink-400 focus:border-pink-400 outline-none">
                            <template x-for="v in activeVertices" :key="v.code">
                                <option :value="v.code" x-text="`${v.code} — ${v.city} (${v.country})`"></option>
                            </template>
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-pink-600 mb-1">
                            <span>Đỉnh đích (t)</span>
                            <span class="font-mono text-rose-700" x-text="form.target"></span>
                        </label>
                        <select x-model="form.target" class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm font-medium bg-white/70 focus:bg-white focus:ring-2 focus:ring-pink-400 focus:border-pink-400 outline-none">
                            <template x-for="v in activeVertices" :key="v.code">
                                <option :value="v.code" x-text="`${v.code} — ${v.city} (${v.country})`"></option>
                            </template>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-pink-600 mb-1">
                            Trọng số w(u, v)
                        </label>
                        <select x-model="form.criteria" @change="onCriteriaChange()" class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm font-medium bg-white/70 focus:bg-white focus:ring-2 focus:ring-pink-400 outline-none">
                            <option value="weight">Chi phí vé ($)</option>
                            <option value="duration">Thời gian bay (h)</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-pink-600 mb-1">
                            Thuật toán giải
                        </label>
                        <select x-model="form.mode" @change="resetSimulation()" class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm font-medium bg-white/70 focus:bg-white focus:ring-2 focus:ring-pink-400 outline-none">
                            <option value="dijkstra">Dijkstra (Step)</option>
                            <option value="bellman_ford">Bellman-Ford</option>
                            <option value="stopover">Qua đỉnh v'</option>
                            <option value="max_stops">Giới hạn ≤ K</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <button @click="runSimulation()" :disabled="isSearching"
                                class="w-full bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 disabled:opacity-60 text-white font-bold py-2.5 px-4 rounded-xl text-sm shadow-md shadow-pink-500/30 transition flex items-center justify-center gap-2">
                            <span x-show="!isSearching">▶ CHẠY</span>
                            <span x-show="isSearching" x-cloak>...</span>
                        </button>
                    </div>
                </div>

                <div x-show="form.mode === 'stopover' || form.mode === 'max_stops'" x-cloak
                     class="mt-3 pt-3 border-t border-pink-100 flex flex-wrap items-center gap-4 text-xs bg-white/50 px-3 py-2 rounded-xl border border-pink-200/50">
                    <template x-if="form.mode === 'stopover'">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-pink-900">Quá cảnh qua v':</span>
                            <select x-model="form.via" class="border border-pink-300 rounded-lg px-2.5 py-1 bg-white font-semibold">
                                <template x-for="v in activeVertices" :key="'via' + v.code">
                                    <option :value="v.code" x-text="`${v.code} (${v.city})`"></option>
                                </template>
                            </select>
                        </div>
                    </template>
                    <template x-if="form.mode === 'max_stops'">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-pink-900">Số cung K:</span>
                            <input type="number" min="1" max="8" x-model.number="form.max_flights" class="w-16 border border-pink-300 rounded-lg px-2 py-1 bg-white font-mono font-bold text-center">
                        </div>
                    </template>
                </div>
            </div>
        </section>

        <!-- MAIN WORKSPACE -->
        <main class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 py-4 flex-1">
            <!-- Grid Layout: 8 Cột Trái | 4 Cột Phải -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                
                <!-- ══════════ HÀNG 1: MAP & RESULT ══════════ -->
                
                <!-- CỘT TRÁI: MAP -->
                <div class="lg:col-span-8 flex flex-col gap-4" :class="mobileTab !== 'map' ? 'hidden lg:flex' : 'flex'">
                    <!-- MAP HERO -->
                    <div class="bg-white rounded-2xl shadow-md shadow-pink-200/40 border border-pink-200/70 overflow-hidden flex flex-col">
                        <div class="px-3.5 py-2.5 bg-gradient-to-r from-pink-50 to-rose-50 border-b border-pink-200 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-pink-500 animate-pulse"></span>
                                <span class="font-bold text-xs text-pink-900">Bản đồ</span>
                                <span class="hidden sm:inline-block text-[10px] font-mono px-2 py-0.5 rounded bg-pink-100 text-pink-700 border border-pink-200">✈ Bay đều</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 text-xs" x-show="steps.length > 0" x-cloak>
                                <div class="flex items-center bg-white border border-pink-300 rounded-lg px-2 py-1 shadow-2xs">
                                    <span class="text-[11px] text-pink-500 mr-1">⏱</span>
                                    <select x-model.number="playDelay" @change="changePlaySpeed()" class="text-[11px] font-mono font-bold text-pink-700 bg-transparent focus:outline-none cursor-pointer">
                                        <option :value="1500">0.5x</option>
                                        <option :value="800">1.0x</option>
                                        <option :value="400">2.0x</option>
                                        <option :value="150">4.0x</option>
                                    </select>
                                </div>

                                <div class="flex items-center bg-white border border-pink-300 rounded-lg overflow-hidden shadow-2xs">
                                    <button @click="goToStep(0)" class="px-2 py-1 hover:bg-pink-50 border-r border-pink-200">⏮</button>
                                    <button @click="prevStep()" class="px-2 py-1 hover:bg-pink-50 border-r border-pink-200">◀</button>
                                    <button @click="toggleAutoPlay()" class="px-3 py-1 font-bold transition" :class="isPlaying ? 'bg-rose-600 text-white' : 'bg-pink-600 text-white hover:bg-pink-700'" x-text="isPlaying ? '⏸' : '▶'"></button>
                                    <button @click="nextStep()" class="px-2 py-1 hover:bg-pink-50 border-l border-pink-200">▶</button>
                                    <button @click="goToStep(steps.length - 1)" class="px-2 py-1 hover:bg-pink-50 border-l border-pink-200">⏭</button>
                                </div>
                                <span class="px-2 py-1 rounded-lg bg-pink-700 text-white font-mono text-[11px] font-bold" x-text="`Bước ${currentStepIndex}/${steps.length - 1}`"></span>
                            </div>
                        </div>

                        <div class="relative w-full h-[420px] sm:h-[520px] bg-pink-100/40">
                            <div id="map-container" class="w-full h-full"></div>
                            <div class="absolute top-3 left-3 z-[400] flex flex-col gap-2 pointer-events-none">
                                <div class="map-overlay-badge">
                                    <span class="dot" x-show="isSearching || steps.length > 0"></span>
                                    <span class="text-pink-300/80">Thuật toán:</span>
                                    <span class="text-pink-200" x-text="simResult?.algorithm || (isSearching ? 'Đang chạy…' : 'Chưa chạy')"></span>
                                </div>
                                <div class="map-overlay-badge">
                                    <span class="text-pink-300/80">w(u,v) =</span>
                                    <span class="text-fuchsia-200" x-text="form.criteria === 'weight' ? 'Giá ($)' : 'Thời gian (h)'"></span>
                                </div>
                                <div class="map-overlay-badge" x-show="steps.length > 0" x-cloak>
                                    <span class="text-pink-300/80">Bước</span>
                                    <span class="text-pink-200" x-text="`${currentStepIndex}/${steps.length - 1}`"></span>
                                    <span class="text-pink-400" x-text="currentStep?.current_u ? `· u = ${currentStep.current_u}` : ''"></span>
                                </div>
                            </div>
                        </div>

                        <div class="px-4 py-3 bg-pink-950 text-pink-200 text-xs font-mono border-t border-pink-800 leading-relaxed" x-show="currentStep" x-cloak>
                            <span class="text-pink-500 select-none">&gt; </span>
                            <span x-text="currentStep?.explanation"></span>
                        </div>
                    </div>
                </div>

                <!-- CỘT PHẢI: LỘ TRÌNH TỐI ƯU + 3 BOX LIVE STEP DATA -->
                <div class="lg:col-span-4 flex flex-col gap-4" :class="mobileTab !== 'result' ? 'hidden lg:flex' : 'flex'">
                    <div class="bg-white rounded-2xl shadow-sm border border-pink-200/70 p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-bold text-sm text-pink-900">🛤️ Lộ trình Tối ưu</h3>
                            <span x-show="simResult" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-pink-100 text-pink-700 border border-pink-300" x-text="simResult?.algorithm || 'Dijkstra'"></span>
                        </div>

                        <template x-if="!simResult">
                            <div class="text-xs text-pink-500 bg-pink-50/60 border border-dashed border-pink-300 rounded-xl p-5 text-center">
                                Chưa có dữ liệu. Bấm <b>CHẠY</b>.
                            </div>
                        </template>

                        <template x-if="simResult && !hasPath">
                            <div class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl p-4 space-y-2">
                                <div class="font-bold text-sm">Không tồn tại đường đi từ <span x-text="simResult.start"></span> đến <span x-text="simResult.target"></span>!</div>
                                <p class="text-rose-600">Kiểm tra BFS: đỉnh đích không thuộc tập đạt được.</p>
                            </div>
                        </template>

                        <template x-if="simResult && hasPath">
                            <div class="space-y-3">
                                <div class="rounded-xl bg-gradient-to-r from-pink-950 to-rose-900 text-white p-3 shadow-inner">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <div class="text-xl font-black font-mono" x-text="pathCodes[0]"></div>
                                            <div class="text-[10px] text-pink-300" x-text="cityOf(pathCodes[0])"></div>
                                        </div>
                                        <div class="flex-1 px-3 text-center">
                                            <div class="text-[11px] font-mono text-pink-300" x-text="`${legs.length} chặng`"></div>
                                            <div class="border-t border-dashed border-pink-500/50 my-1"></div>
                                            <div class="text-[10px] text-pink-400" x-text="`${simResult.exec_time_ms} ms`"></div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-xl font-black font-mono" x-text="pathCodes[pathCodes.length - 1]"></div>
                                            <div class="text-[10px] text-pink-300" x-text="cityOf(pathCodes[pathCodes.length - 1])"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-2.5 rounded-lg bg-pink-50 border border-pink-200">
                                    <div class="text-[10px] font-bold uppercase text-pink-500 mb-1">Chuỗi đỉnh</div>
                                    <div class="flex flex-wrap items-center gap-1 font-mono text-[11px] font-bold">
                                        <template x-for="(c, i) in pathCodes" :key="c + i">
                                            <span class="flex items-center gap-1">
                                                <span class="px-2 py-0.5 rounded bg-pink-600 text-white shadow-sm" x-text="c"></span>
                                                <span x-show="i < pathCodes.length - 1" class="text-pink-400">➔</span>
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                <div class="space-y-1.5 max-h-[190px] overflow-y-auto custom-scroll pr-1">
                                    <template x-for="(leg, i) in legs" :key="i">
                                        <div class="flex items-center justify-between text-[11px] border border-pink-200 rounded-lg p-2 hover:bg-pink-50/60 transition">
                                            <div>
                                                <div class="font-bold font-mono text-pink-900" x-text="`${i + 1}. ${leg.from} ➔ ${leg.to}`"></div>
                                                <div class="text-[10px] text-pink-500" x-text="`${leg.flight_no} • ${leg.airline}`"></div>
                                            </div>
                                            <div class="text-right font-mono">
                                                <div class="text-pink-700 font-bold" x-text="fmtMoney(leg.price)"></div>
                                                <div class="text-pink-500 text-[10px]" x-text="fmtHours(leg.duration)"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="p-3 rounded-xl bg-gradient-to-r from-pink-100 to-rose-100 border border-pink-300 space-y-1.5 text-[11px] shadow-sm">
                                    <div class="flex justify-between items-center">
                                        <span class="text-pink-700 font-semibold">Tổng chi phí:</span>
                                        <span class="font-mono font-bold text-pink-900 text-sm" x-text="fmtMoney(totals.price)"></span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-pink-700 font-semibold">Tổng giờ bay:</span>
                                        <span class="font-mono font-bold text-pink-900 text-sm" x-text="fmtHours(totals.duration)"></span>
                                    </div>
                                </div>

                                <button @click="openCheckout()" class="w-full bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 text-white font-bold py-2.5 rounded-xl text-sm shadow-md shadow-pink-500/30 transition">
                                    🎫 Xuất vé hành trình này
                                </button>
                            </div>
                        </template>
                    </div>

                    <!-- LIVE STEP DATA (3 cards) — chuyển sang cột phải, nền nhạt -->
                    <div class="grid grid-cols-1 gap-3" x-show="currentStep" x-cloak>

                        <!-- Hàng đợi Q -->
                        <div class="bg-pink-50/50 rounded-xl border border-pink-100 p-3 shadow-sm flex flex-col">
                            <div class="font-bold text-xs text-pink-700 mb-1.5 flex items-center justify-between">
                                <span>🎯 Hàng đợi Q</span>
                                <span class="text-[10px] font-mono text-pink-300">Extract-Min</span>
                            </div>
                            <div class="flex-1 flex flex-wrap gap-1.5 content-start min-h-[26px]">
                                <template x-for="q in (currentStep?.priority_queue || [])" :key="q.vertex">
                                    <span class="px-2 py-0.5 rounded-md bg-yellow-50 border border-yellow-200 text-yellow-800 font-mono text-[11px] font-semibold h-fit" x-text="`${q.vertex}:${fmtNum(q.dist)}`"></span>
                                </template>
                                <span x-show="!(currentStep?.priority_queue || []).length" class="text-pink-200 font-mono text-xs my-auto">Q = ∅</span>
                            </div>
                        </div>

                        <!-- Tập đã cố định S -->
                        <div class="bg-pink-50/50 rounded-xl border border-pink-100 p-3 shadow-sm flex flex-col">
                            <div class="font-bold text-xs text-pink-700 mb-1.5 flex items-center justify-between">
                                <span>✅ Tập đã cố định S</span>
                                <span class="text-[10px] font-mono text-pink-300">Closed Set</span>
                            </div>
                            <div class="flex-1 flex flex-wrap gap-1.5 content-start min-h-[26px]">
                                <template x-for="c in (currentStep?.visited_set || [])" :key="c">
                                    <span class="px-2 py-0.5 rounded-md bg-purple-50 border border-purple-200 text-purple-700 font-mono text-[11px] font-bold h-fit" x-text="c"></span>
                                </template>
                                <span x-show="!(currentStep?.visited_set || []).length" class="text-pink-200 font-mono text-xs my-auto">S = ∅</span>
                            </div>
                        </div>

                        <!-- Relaxation -->
                        <div class="bg-pink-50/50 rounded-xl border border-pink-100 p-3 shadow-sm flex flex-col">
                            <div class="font-bold text-xs text-pink-700 mb-1.5 flex items-center justify-between">
                                <span>🔀 Relaxation</span>
                                <span class="text-[10px] font-mono text-pink-300">d[u]+w &lt; d[v]</span>
                            </div>
                            <div class="flex-1 space-y-1 max-h-[110px] overflow-y-auto custom-scroll">
                                <template x-for="(r, i) in (currentStep?.relaxed_edges || [])" :key="i">
                                    <div class="flex items-center justify-between rounded px-2 py-0.5 font-mono text-[10px]" :class="r.status === 'updated' ? 'bg-amber-50/70 text-amber-800 border border-amber-100' : 'bg-rose-50/70 text-rose-600 border border-rose-100'">
                                        <span class="font-bold" x-text="`${r.from}➔${r.to}`"></span>
                                        <span x-text="`${fmtNum(r.old_dist)}→${fmtNum(r.new_dist)}`"></span>
                                    </div>
                                </template>
                                <div x-show="!(currentStep?.relaxed_edges || []).length" class="text-pink-300 italic text-center text-[11px] py-1">Không có cung nào được xét.</div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- ══════════ HÀNG 2: TRACE & STATS ══════════ -->

                <!-- CỘT TRÁI: BẢNG KẾT QUẢ (TRACE) -->
                <div class="lg:col-span-8 flex flex-col gap-4" :class="mobileTab !== 'trace' ? 'hidden lg:flex' : 'flex'">
                    <div class="bg-white rounded-2xl shadow-sm border border-pink-200/70 p-4 space-y-4 flex flex-col flex-1">
                        <div class="flex-1">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="font-bold text-sm text-pink-900">📊 Bảng Kết Quả (Trace)</h3>
                                <div class="flex items-center gap-1.5" x-show="steps.length > 0" x-cloak>
                                    <span class="text-[10px] font-mono text-pink-400 mr-1 hidden sm:inline">Click dòng → nhảy</span>
                                    <div class="flex items-center bg-white border border-pink-300 rounded-lg overflow-hidden shadow-sm">
                                        <button @click="prevStep()" class="px-2 py-1 hover:bg-pink-50 text-pink-700">◀</button>
                                        <button @click="toggleAutoPlay()" class="px-3 py-1 font-bold transition border-l border-r border-pink-200" :class="isPlaying ? 'bg-rose-100 text-rose-700' : 'bg-pink-100 text-pink-700 hover:bg-pink-200'" x-text="isPlaying ? '⏸' : '▶'"></button>
                                        <button @click="nextStep()" class="px-2 py-1 hover:bg-pink-50 text-pink-700">▶</button>
                                    </div>
                                </div>
                            </div>

                            <template x-if="steps.length === 0">
                                <div class="text-xs text-pink-500 bg-pink-50/60 border border-dashed border-pink-300 rounded-xl p-5 text-center">
                                    Nhấn <b>CHẠY MÔ PHỎNG</b> để sinh bảng kết quả.
                                </div>
                            </template>

                            <div x-show="steps.length > 0" x-cloak class="max-h-[340px] overflow-auto custom-scroll border border-pink-200 rounded-xl trace-sticky">
                                <table class="w-full text-[11px] font-mono border-collapse">
                                    <thead>
                                        <tr class="bg-pink-100 text-pink-900">
                                            <th class="px-2.5 py-2 text-left border-b border-pink-200">Bước</th>
                                            <th class="px-2 py-2 text-left border-b border-pink-200">u</th>
                                            <template x-for="c in traceCodes" :key="'h' + c">
                                                <th class="px-2 py-2 text-center border-b border-pink-200" x-text="c"></th>
                                            </template>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(st, idx) in steps" :key="idx">
                                            <tr @click="goToStep(idx)" class="cursor-pointer border-b border-pink-100 hover:bg-pink-50 transition" :class="idx === currentStepIndex ? 'bg-pink-100 font-bold' : ''">
                                                <td class="px-2.5 py-1.5" x-text="'#' + idx"></td>
                                                <td class="px-2 py-1.5 text-pink-700 font-bold" x-text="st.current_u || '–'"></td>
                                                <template x-for="c in traceCodes" :key="idx + c">
                                                    <td class="px-2 py-1.5 text-center whitespace-nowrap" :class="cellClass(st, c)" x-text="cellText(st, c)"></td>
                                                </template>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="border-t border-pink-100 pt-3 mt-auto">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="font-bold text-xs text-pink-900">Mã giả Dijkstra</span>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-pink-100 text-pink-700">O(|V|² + |E|)</span>
                            </div>
                            <pre class="text-[11px] font-mono bg-pink-950 text-pink-200 p-3 rounded-xl overflow-x-auto leading-relaxed"><code><span :class="currentStepIndex === 0 && steps.length ? 'bg-pink-600/70 text-white px-1 rounded' : ''">1. ∀v ∈ V: d[v] ← ∞, prev[v] ← null; d[s] ← 0; S ← ∅</span>
<span :class="currentStepIndex > 0 ? 'text-pink-300' : ''">2. While V \ S ≠ ∅:</span>
<span :class="currentStepIndex > 0 ? 'bg-amber-500/30 text-amber-200 px-1 rounded' : ''">3.   u ← argmin_{v ∉ S} d[v]</span>
<span :class="currentStepIndex > 0 ? 'bg-purple-500/40 text-purple-200 px-1 rounded' : ''">4.   S ← S ∪ {u}</span>
5.   For each (u, v) ∈ Adj[u] with v ∉ S:
<span :class="(currentStep?.relaxed_edges || []).length ? 'bg-pink-600/50 text-pink-200 px-1 rounded' : ''">6.     If d[u] + w(u,v) &lt; d[v]: d[v] ← d[u] + w; prev[v] ← u</span></code></pre>
                        </div>
                    </div>
                </div>

                <!-- CỘT PHẢI: BẢNG THỐNG KÊ (STATS) -->
                <div class="lg:col-span-4 flex flex-col gap-4" :class="mobileTab !== 'stats' ? 'hidden lg:flex' : 'flex'">
                    <div class="bg-white rounded-2xl shadow-sm border border-pink-200/70 p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-bold text-sm text-pink-900">📈 Bảng thống kê</h3>
                            <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-pink-100 text-pink-600">live</span>
                        </div>

                        <div class="mb-3 p-2.5 rounded-lg bg-gradient-to-r from-pink-500 to-rose-500 text-white text-xs shadow-sm">
                            <div class="flex items-center justify-between">
                                <span class="font-bold" x-text="statsData.algorithm"></span>
                                <span class="px-2 py-0.5 rounded bg-white/25 text-[10px] font-bold" x-text="statsData.status"></span>
                            </div>
                            <div class="mt-1 font-mono text-[11px] opacity-90">
                                <span x-text="statsData.start"></span> ➔ <span x-text="statsData.target"></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="text-[10px] font-bold uppercase text-pink-600 mb-1.5 flex items-center gap-1">
                                <span>⚡</span> Hiệu năng
                            </div>
                            <div class="space-y-1 text-[11px] font-mono">
                                <div class="flex justify-between">
                                    <span class="text-pink-500">Số bước lặp</span>
                                    <span class="font-bold text-pink-800" x-text="statsData.steps"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-pink-500">Đỉnh đã cố định</span>
                                    <span class="font-bold text-pink-800" x-text="statsData.visited"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-pink-500">Cạnh đã xét</span>
                                    <span class="font-bold text-pink-800" x-text="statsData.totalRelaxed"></span>
                                </div>
                                <div class="flex justify-between pl-3">
                                    <span class="text-emerald-600">↳ Cập nhật</span>
                                    <span class="text-emerald-700" x-text="statsData.totalUpdated"></span>
                                </div>
                                <div class="flex justify-between pl-3">
                                    <span class="text-rose-500">↳ Bỏ qua</span>
                                    <span class="text-rose-600" x-text="statsData.totalIgnored"></span>
                                </div>
                                <div class="flex justify-between pt-1 border-t border-pink-100 mt-1">
                                    <span class="text-pink-500">Thời gian CPU</span>
                                    <span class="font-bold text-fuchsia-700" x-text="statsData.execTime !== null ? statsData.execTime + ' ms' : '—'"></span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3 pt-2.5 border-t border-pink-100">
                            <div class="text-[10px] font-bold uppercase text-pink-600 mb-1.5 flex items-center gap-1">
                                <span>🛤️</span> Lộ trình
                            </div>
                            <div class="space-y-1 text-[11px] font-mono">
                                <div class="flex justify-between">
                                    <span class="text-pink-500">Tổng chi phí</span>
                                    <span class="font-bold text-pink-800" x-text="fmtMoney(statsData.totalPrice)"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-pink-500">Tổng giờ bay</span>
                                    <span class="font-bold text-pink-800" x-text="fmtHours(statsData.totalDuration)"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-pink-500">Số chặng</span>
                                    <span class="font-bold text-pink-800" x-text="statsData.pathLen"></span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2.5 border-t border-pink-100">
                            <div class="text-[10px] font-bold uppercase text-pink-600 mb-1.5 flex items-center gap-1">
                                <span>🕸️</span> Đồ thị
                            </div>
                            <div class="space-y-1 text-[11px] font-mono">
                                <div class="flex justify-between">
                                    <span class="text-pink-500">|V| · |E|</span>
                                    <span class="font-bold text-pink-800" x-text="`${statsData.vertexCount} · ${statsData.edgeCount}`"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-pink-500">Mật độ D</span>
                                    <span class="font-bold text-pink-800" x-text="statsData.density"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-pink-500">Hub lớn nhất</span>
                                    <span class="text-[10px] text-pink-700 text-right truncate max-w-[80px]" x-text="statsData.biggestHub"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- ═══════ BOTTOM NAV MOBILE ═══════ -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-[900] bg-white border-t border-pink-200 shadow-lg grid grid-cols-4 text-[10px] font-bold">
        <button @click="mobileTab = 'map'" :class="mobileTab === 'map' ? 'text-pink-600 bg-pink-50 border-t-2 border-pink-600' : 'text-pink-400'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>🗺️</span><span>Bản đồ</span>
        </button>
        <button @click="mobileTab = 'trace'" :class="mobileTab === 'trace' ? 'text-pink-600 bg-pink-50 border-t-2 border-pink-600' : 'text-pink-400'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>📊</span><span>Kết quả</span>
        </button>
        <button @click="mobileTab = 'result'" :class="mobileTab === 'result' ? 'text-pink-600 bg-pink-50 border-t-2 border-pink-600' : 'text-pink-400'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>🛤️</span><span>Lộ trình</span>
        </button>
        <button @click="mobileTab = 'stats'" :class="mobileTab === 'stats' ? 'text-pink-600 bg-pink-50 border-t-2 border-pink-600' : 'text-pink-400'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>📈</span><span>Thống kê</span>
        </button>
    </nav>

    <!-- ═══════ MODALS ═══════ -->
    <!-- Lý thuyết -->
    <div x-show="activeModal === 'theory'" x-cloak class="fixed inset-0 z-[2000] bg-pink-950/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[88vh] flex flex-col overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-pink-950 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm sm:text-base">📘 Cơ sở Lý thuyết Đồ thị & Phân tích Thuật toán</h3>
                <button @click="activeModal = null" class="text-pink-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-5 overflow-y-auto custom-scroll space-y-4 text-xs sm:text-sm leading-relaxed">
                <div class="bg-pink-50 border border-pink-200 rounded-xl p-4 space-y-2">
                    <h4 class="font-bold text-pink-900">1. Mô hình hóa bài toán</h4>
                    <p>Mạng đường bay được mô hình hóa thành <b>Đồ thị có hướng có trọng số</b> <code class="bg-pink-200 px-1.5 py-0.5 rounded">G = (V, E, w)</code>:</p>
                    <ul class="list-disc pl-5 space-y-1 text-pink-800">
                        <li><b>Tập đỉnh V:</b> Các sân bay quốc tế (mã IATA 3 ký tự).</li>
                        <li><b>Tập cung E:</b> Mỗi chuyến bay thẳng một chiều từ u đến v là một cung có hướng (u, v).</li>
                        <li><b>Trọng số w(u, v):</b> Chi phí vé ($) hoặc thời gian bay (giờ).</li>
                    </ul>
                </div>
                <div class="bg-pink-50 border border-pink-200 rounded-xl p-4 space-y-2">
                    <h4 class="font-bold text-pink-900">2. Thuật toán áp dụng</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs border-collapse bg-white rounded-lg overflow-hidden">
                            <thead>
                                <tr class="bg-pink-200/70 text-left">
                                    <th class="border border-pink-200 p-2.5">Thuật toán</th>
                                    <th class="border border-pink-200 p-2.5">Độ phức tạp</th>
                                    <th class="border border-pink-200 p-2.5">Điều kiện & Ứng dụng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="border border-pink-200 p-2.5 font-bold text-pink-700">Dijkstra</td>
                                    <td class="border border-pink-200 p-2.5 font-mono">O(|V|² + |E|)</td>
                                    <td class="border border-pink-200 p-2.5">Áp dụng khi w(u, v) ≥ 0. Chiến lược tham lam cố định dần nhãn nhỏ nhất.</td>
                                </tr>
                                <tr>
                                    <td class="border border-pink-200 p-2.5 font-bold text-fuchsia-700">Bellman-Ford</td>
                                    <td class="border border-pink-200 p-2.5 font-mono">O(|V| · |E|)</td>
                                    <td class="border border-pink-200 p-2.5">Hỗ trợ cung trọng số âm và phát hiện chu trình âm.</td>
                                </tr>
                                <tr>
                                    <td class="border border-pink-200 p-2.5 font-bold text-purple-700">BFS</td>
                                    <td class="border border-pink-200 p-2.5 font-mono">O(|V| + |E|)</td>
                                    <td class="border border-pink-200 p-2.5">Kiểm tra tính liên thông và số chặng ít nhất.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ma trận -->
    <div x-show="activeModal === 'matrix'" x-cloak class="fixed inset-0 z-[2000] bg-pink-950/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl max-h-[88vh] flex flex-col overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-pink-950 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm sm:text-base">🔢 Ma trận Trọng số A[u][v] & Phân tích Bậc</h3>
                <div class="flex items-center gap-3">
                    <select x-model="matrixCriteria" class="bg-pink-900 text-white border border-pink-700 rounded-lg px-2 py-1 text-xs">
                        <option value="weight">Giá ($)</option>
                        <option value="duration">Giờ bay (h)</option>
                    </select>
                    <button @click="activeModal = null" class="text-pink-400 hover:text-white text-2xl leading-none">&times;</button>
                </div>
            </div>
            <div class="p-4 sm:p-5 overflow-auto custom-scroll space-y-5">
                <div class="overflow-x-auto border border-pink-200 rounded-xl">
                    <table class="text-[11px] font-mono border-collapse w-full">
                        <thead>
                            <tr>
                                <th class="border border-pink-200 bg-pink-100 px-2 py-1.5 text-pink-900">u \ v</th>
                                <template x-for="c in matrixCodes" :key="'mh' + c">
                                    <th class="border border-pink-200 bg-pink-100 px-2 py-1.5 text-pink-900" x-text="c"></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="u in matrixCodes" :key="'mr' + u">
                                <tr>
                                    <th class="border border-pink-200 bg-pink-100 px-2 py-1.5 text-pink-900" x-text="u"></th>
                                    <template x-for="v in matrixCodes" :key="u + v">
                                        <td class="border border-pink-200 px-2 py-1.5 text-center" :class="matrixCellClass(u, v)" x-text="matrixCell(u, v)"></td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <template x-if="analysis && analysis.vertex_count !== undefined">
                    <div>
                        <h4 class="font-bold text-xs uppercase text-pink-600 mb-2">Đặc trưng Đồ thị & Bậc của từng đỉnh</h4>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-2.5 text-xs mb-3">
                            <div class="bg-pink-50 border border-pink-200 rounded-xl p-2.5">Số đỉnh |V|: <b x-text="analysis.vertex_count"></b></div>
                            <div class="bg-pink-50 border border-pink-200 rounded-xl p-2.5">Số cung |E|: <b x-text="analysis.edge_count"></b></div>
                            <div class="bg-pink-50 border border-pink-200 rounded-xl p-2.5">Mật độ D: <b x-text="analysis.density"></b></div>
                            <div class="bg-pink-50 border border-pink-200 rounded-xl p-2.5">Cung âm: <b :class="analysis.has_negative_weight ? 'text-rose-600' : 'text-emerald-700'" x-text="analysis.has_negative_weight ? 'Có' : 'Không'"></b></div>
                            <div class="bg-pink-50 border border-pink-200 rounded-xl p-2.5">Đỉnh cô lập: <b x-text="(analysis.isolated_vertices || []).length ? analysis.isolated_vertices.join(', ') : 'Không'"></b></div>
                            <div class="bg-pink-50 border border-pink-200 rounded-xl p-2.5">Hub lớn nhất: <b x-text="analysis.biggest_hub || '–'"></b></div>
                        </div>

                        <div class="border border-pink-200 rounded-xl overflow-hidden" x-show="analysis.degrees">
                            <table class="w-full text-[11px] font-mono">
                                <thead class="bg-pink-100 text-pink-700">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Đỉnh v</th>
                                        <th class="px-3 py-2">deg⁻(v)</th>
                                        <th class="px-3 py-2">deg⁺(v)</th>
                                        <th class="px-3 py-2">deg(v)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(d, code) in (analysis.degrees || {})" :key="code">
                                        <tr class="border-t border-pink-100 text-center hover:bg-pink-50">
                                            <td class="px-3 py-1.5 text-left font-bold text-pink-800" x-text="code"></td>
                                            <td x-text="d.in"></td>
                                            <td x-text="d.out"></td>
                                            <td class="font-bold text-pink-700" x-text="d.total"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Quản lý Đồ thị -->
    <div x-show="activeModal === 'flight_manager'" x-cloak class="fixed inset-0 z-[2000] bg-pink-950/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[88vh] flex flex-col overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-pink-950 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm sm:text-base">⚙️ Quản lý Tập Đỉnh V & Tập Cung E</h3>
                <button @click="activeModal = null" class="text-pink-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-4 sm:p-5 overflow-y-auto custom-scroll space-y-4">
                <div>
                    <div class="text-xs font-bold text-pink-700 mb-1.5">Thêm cung có hướng (u ➔ v)</div>
                    <div class="grid grid-cols-2 md:grid-cols-7 gap-2 items-end bg-pink-50 border border-pink-200 rounded-xl p-3">
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Số hiệu</label>
                            <input type="text" x-model.trim="flightForm.flight_no" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs uppercase" placeholder="VN-210">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Đỉnh u</label>
                            <select x-model="flightForm.source" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs">
                                <template x-for="v in activeVertices" :key="'fs' + v.code">
                                    <option :value="v.code" x-text="v.code"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Đỉnh v</label>
                            <select x-model="flightForm.target" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs">
                                <template x-for="v in activeVertices" :key="'ft' + v.code">
                                    <option :value="v.code" x-text="v.code"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Giá ($)</label>
                            <input type="number" step="1" x-model.number="flightForm.weight" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Giờ</label>
                            <input type="number" min="1" step="1" x-model.number="flightForm.duration" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Hãng</label>
                            <input type="text" x-model.trim="flightForm.airline" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs" placeholder="Vietnam Airlines">
                        </div>
                        <button @click="saveFlight()" class="col-span-2 md:col-span-1 bg-pink-600 hover:bg-pink-700 text-white text-xs font-bold py-2 rounded-lg">+ Thêm</button>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold text-pink-700 mb-1.5">Thêm đỉnh mới</div>
                    <div class="grid grid-cols-2 md:grid-cols-7 gap-2 items-end bg-pink-50 border border-pink-200 rounded-xl p-3">
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Mã IATA</label>
                            <input type="text" maxlength="3" x-model.trim="vertexForm.code" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs uppercase" placeholder="DAD">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Tên</label>
                            <input type="text" x-model.trim="vertexForm.name" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs" placeholder="Đà Nẵng">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">TP</label>
                            <input type="text" x-model.trim="vertexForm.city" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs" placeholder="Đà Nẵng">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Quốc gia</label>
                            <input type="text" x-model.trim="vertexForm.country" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs" placeholder="Vietnam">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Lat</label>
                            <input type="number" step="any" x-model.number="vertexForm.lat" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs" placeholder="16.0439">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1 text-pink-800">Lng</label>
                            <input type="number" step="any" x-model.number="vertexForm.lng" class="w-full border border-pink-200 rounded-lg p-1.5 text-xs" placeholder="108.199">
                        </div>
                        <button @click="saveVertex()" class="col-span-2 md:col-span-1 bg-pink-600 hover:bg-pink-700 text-white text-xs font-bold py-2 rounded-lg">+ Thêm</button>
                    </div>
                </div>

                <div class="border border-pink-200 rounded-xl overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-pink-100 text-pink-700">
                            <tr>
                                <th class="px-3 py-2 text-left">Số hiệu</th>
                                <th class="px-3 py-2 text-left">Cung</th>
                                <th class="px-3 py-2 text-left">Hãng</th>
                                <th class="px-3 py-2 text-right">Giá</th>
                                <th class="px-3 py-2 text-right">Giờ</th>
                                <th class="px-3 py-2 text-center">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="e in edges" :key="e.id">
                                <tr class="border-t border-pink-100 hover:bg-pink-50">
                                    <td class="px-3 py-2 font-mono" x-text="e.flight_no"></td>
                                    <td class="px-3 py-2 font-mono font-bold" x-text="`${e.source} ➔ ${e.target}`"></td>
                                    <td class="px-3 py-2" x-text="e.airline"></td>
                                    <td class="px-3 py-2 text-right font-mono" x-text="fmtMoney(e.weight)"></td>
                                    <td class="px-3 py-2 text-right font-mono" x-text="fmtHours(e.duration)"></td>
                                    <td class="px-3 py-2 text-center">
                                        <button @click="deleteFlight(e)" class="text-rose-600 hover:underline font-semibold">Xóa</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="text-right">
                    <button @click="resetDatabase()" class="text-xs text-rose-600 hover:underline font-semibold">
                        Khôi phục đồ thị mặc định (12 đỉnh, 32 cung)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Checkout -->
    <div x-show="activeModal === 'checkout'" x-cloak class="fixed inset-0 z-[2000] bg-pink-950/60 backdrop-blur-xs flex items-center justify-center p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-pink-950 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm">🎫 Xác nhận Xuất vé</h3>
                <button @click="activeModal = null" class="text-pink-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-sm">
                <div class="bg-pink-50 border border-pink-200 rounded-xl p-3 text-xs">
                    <div class="font-mono font-bold text-pink-800" x-text="pathCodes.join(' ➔ ')"></div>
                    <div class="mt-1 text-pink-600" x-text="`${legs.length} chặng • ${fmtHours(totals.duration)}`"></div>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1 text-pink-800">Họ và tên *</label>
                    <input type="text" x-model.trim="checkout.name" class="w-full border border-pink-200 rounded-xl p-2 text-sm focus:ring-2 focus:ring-pink-400 outline-none" placeholder="BUI VAN THIEN">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1 text-pink-800">Email *</label>
                    <input type="email" x-model.trim="checkout.email" class="w-full border border-pink-200 rounded-xl p-2 text-sm focus:ring-2 focus:ring-pink-400 outline-none" placeholder="email@example.com">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1 text-pink-800">Hạng ghế</label>
                        <select x-model="checkout.seat_class" class="w-full border border-pink-200 rounded-xl p-2 text-sm">
                            <template x-for="s in SEAT_CLASSES" :key="s.value">
                                <option :value="s.value" x-text="`${s.label} (x${s.mult})`"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1 text-pink-800">Số khách</label>
                        <input type="number" min="1" max="9" x-model.number="checkout.passengers_count" class="w-full border border-pink-200 rounded-xl p-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-between items-center border-t border-pink-100 pt-3">
                    <span class="text-xs text-pink-500">Tổng thanh toán</span>
                    <span class="text-xl font-black text-pink-700 font-mono" x-text="fmtMoney(bookingTotal)"></span>
                </div>
                <div class="flex gap-2 pt-1">
                    <button @click="activeModal = null" class="flex-1 border border-pink-200 text-pink-700 rounded-xl py-2 font-semibold hover:bg-pink-50">Hủy</button>
                    <button @click="confirmBooking()" :disabled="isBooking" class="flex-1 bg-pink-600 hover:bg-pink-700 disabled:opacity-60 text-white font-bold rounded-xl py-2 shadow-md shadow-pink-500/30" x-text="isBooking ? 'Đang xử lý...' : 'Xuất vé ngay'"></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Danh sách Vé -->
    <div x-show="activeModal === 'bookings_list'" x-cloak class="fixed inset-0 z-[2000] bg-pink-950/60 backdrop-blur-xs flex items-center justify-center p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[88vh] flex flex-col overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-pink-950 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm">Danh sách Vé đã Xuất</h3>
                <button @click="activeModal = null" class="text-pink-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-5 overflow-y-auto custom-scroll space-y-3">
                <template x-for="b in bookings" :key="b.id">
                    <div class="border border-pink-200 rounded-xl p-3 text-xs flex items-center justify-between gap-3 hover:bg-pink-50/60">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-black text-sm text-pink-700" x-text="b.pnr_code"></span>
                                <span class="px-2 py-0.5 rounded bg-pink-100 text-[10px] font-semibold text-pink-700" x-text="b.seat_class"></span>
                            </div>
                            <div class="font-semibold mt-0.5 text-pink-900" x-text="`${b.passenger_name} • ${b.passengers_count} khách`"></div>
                            <div class="font-mono text-pink-600 truncate" x-text="b.route_path"></div>
                            <div class="text-pink-400" x-text="`${b.passenger_email} • ${b.booked_at}`"></div>
                        </div>
                        <div class="text-right font-mono shrink-0">
                            <div class="font-bold text-pink-700" x-text="fmtMoney(b.total_price)"></div>
                            <div class="text-pink-500" x-text="fmtHours(b.total_duration)"></div>
                        </div>
                    </div>
                </template>
                <div x-show="bookings.length === 0" class="text-center text-pink-400 text-sm py-8">Chưa có vé nào được đặt.</div>
            </div>
        </div>
    </div>

    <script src="assets/map-visualizer.js"></script>
    <script>
        const API = {
            init: 'api.php?action=init_data',
            dijkstra: 'api.php?action=run_dijkstra',
            book: 'api.php?action=book_ticket',
            addEdge: 'api.php?action=add_edge',
            deleteEdge: 'api.php?action=delete_edge',
            addVertex: 'api.php?action=add_vertex',
            resetDb: 'api.php?action=reset_db'
        };

        const SEAT_CLASSES = [
            { value: 'Economy',  label: 'Phổ thông',  mult: 1 },
            { value: 'Business', label: 'Thương gia', mult: 2.5 },
            { value: 'First',    label: 'Hạng nhất',  mult: 4 }
        ];

        function skyTravelApp() {
            return {
                vertices: [], edges: [], bookings: [], weightMatrix: {}, analysis: {},
                form: { source: 'SGN', target: 'JFK', criteria: 'weight', mode: 'dijkstra', via: 'NRT', max_flights: 2 },
                simResult: null, steps: [], currentStepIndex: 0,
                isPlaying: false, playTimer: null, playDelay: 800,
                activeModal: null,
                mobileTab: 'map',
                rightTab: 'trace',
                isDesktop: window.innerWidth >= 1024,
                isSidebarOpen: true,

                SEAT_CLASSES,
                isSearching: false,
                isBooking: false,
                checkout: { name: '', email: '', seat_class: 'Economy', passengers_count: 1 },
                flightForm: { flight_no: '', source: '', target: '', weight: 100, duration: 2, airline: '' },
                vertexForm: { code: '', name: '', city: '', country: '', lat: null, lng: null },
                matrixCriteria: 'weight',

                get currentStep() { return this.steps[this.currentStepIndex] || null; },
                get activeVertices() { return this.vertices.filter(v => Number(v.is_active ?? 1) === 1); },
                get traceCodes() {
                    return (this.simResult && this.simResult.vertices_list) || this.activeVertices.map(v => v.code);
                },
                get matrixCodes() {
                    const keys = Object.keys(this.weightMatrix || {});
                    return keys.length ? keys : this.activeVertices.map(v => v.code);
                },
                get hasPath() { return !!(this.simResult && this.simResult.found && (this.simResult.path || []).length > 0); },
                get pathCodes() { return this.hasPath ? this.simResult.path : []; },
                get legs() {
                    if (!this.hasPath) return [];
                    return (this.simResult.path_edges || []).map(e => ({
                        from: e.from, to: e.to,
                        flight_no: e.flight_no, airline: e.airline,
                        price: Number(e.price) || 0,
                        duration: Number(e.duration) || 0
                    }));
                },
                get totals() {
                    return {
                        price: this.legs.reduce((s, l) => s + l.price, 0),
                        duration: this.legs.reduce((s, l) => s + l.duration, 0)
                    };
                },
                get seatMult() {
                    const s = SEAT_CLASSES.find(x => x.value === this.checkout.seat_class);
                    return s ? s.mult : 1;
                },
                get bookingTotal() {
                    const pax = Math.max(1, Math.min(9, Number(this.checkout.passengers_count) || 1));
                    return Math.round(this.totals.price * this.seatMult * pax * 100) / 100;
                },

                get statsData() {
                    const s = this.simResult;
                    const p = this.pathCodes;
                    const e = this.legs;
                    const isPath = this.hasPath;
                    
                    const totalRelaxed = this.steps.reduce((acc, st) => acc + (st.relaxed_edges?.length || 0), 0);
                    const totalUpdated = this.steps.reduce((acc, st) => acc + (st.relaxed_edges?.filter(r => r.status === 'updated').length || 0), 0);
                    const totalIgnored = totalRelaxed - totalUpdated;
                    
                    return {
                        algorithm: s?.algorithm || 'Chưa chạy',
                        status: s ? (isPath ? 'Thành công' : 'Thất bại') : 'Chờ',
                        start: s?.start || this.form.source,
                        target: s?.target || this.form.target,
                        steps: this.steps.length,
                        visited: this.steps.length > 0 ? (this.steps[this.steps.length-1].visited_set || []).length : 0,
                        totalRelaxed,
                        totalUpdated,
                        totalIgnored,
                        execTime: s?.exec_time_ms ?? null,
                        totalPrice: isPath ? this.totals.price : 0,
                        totalDuration: isPath ? this.totals.duration : 0,
                        pathLen: p.length > 0 ? p.length - 1 : 0,
                        vertexCount: this.analysis.vertex_count ?? 0,
                        edgeCount: this.analysis.edge_count ?? 0,
                        density: this.analysis.density ?? 0,
                        biggestHub: this.analysis.biggest_hub || '–',
                        isolated: (this.analysis.isolated_vertices || []).length ? this.analysis.isolated_vertices.join(', ') : 'Không'
                    };
                },

                async initApp() {
                    window.addEventListener('resize', () => {
                        this.isDesktop = window.innerWidth >= 1024;
                        if (GraphMapVisualizer.map) GraphMapVisualizer.map.invalidateSize();
                    });

                    this.$watch('mobileTab', (val) => {
                        if (val === 'map' && GraphMapVisualizer.map) {
                            setTimeout(() => GraphMapVisualizer.map.invalidateSize(), 100);
                        }
                    });

                    this.$watch('isSidebarOpen', () => {
                        setTimeout(() => { if (GraphMapVisualizer.map) GraphMapVisualizer.map.invalidateSize(); }, 350);
                    });

                    this.$nextTick(() => {
                        GraphMapVisualizer.initMap('map-container');
                    });
                    await this.loadGraphData();
                },

                async loadGraphData() {
                    try {
                        const res = await fetch(API.init);
                        const data = await res.json();
                        if (data.status !== 'success') throw new Error(data.message || 'Lỗi tải dữ liệu');

                        this.vertices = data.vertices;
                        this.edges = data.edges;
                        this.bookings = data.bookings || [];
                        this.weightMatrix = data.weight_matrix || {};
                        this.analysis = data.analysis || {};
                        GraphMapVisualizer.renderBaseGraph(this.vertices, this.edges, this.form.criteria);
                        this.syncSelects();
                    } catch (err) {
                        Swal.fire('Lỗi', 'Không tải được dữ liệu đồ thị: ' + err.message, 'error');
                    }
                },

                syncSelects() {
                    const codes = this.activeVertices.map(v => v.code);
                    if (!codes.length) return;
                    if (!codes.includes(this.form.source)) this.form.source = codes[0];
                    if (!codes.includes(this.form.target)) this.form.target = codes[1] || codes[0];
                    if (!codes.includes(this.form.via)) this.form.via = codes[2] || codes[0];
                    if (!codes.includes(this.flightForm.source)) this.flightForm.source = codes[0];
                    if (!codes.includes(this.flightForm.target)) this.flightForm.target = codes[1] || codes[0];
                },

                resetSimulation() {
                    this.stopAutoPlay();
                    this.simResult = null;
                    this.steps = [];
                    this.currentStepIndex = 0;
                    GraphMapVisualizer.renderBaseGraph(this.vertices, this.edges, this.form.criteria);
                },

                onCriteriaChange() {
                    this.resetSimulation();
                },

                async runSimulation() {
                    this.stopAutoPlay();
                    if (this.form.source === this.form.target) {
                        return Swal.fire('Cảnh báo', 'Đỉnh xuất phát và đỉnh đích phải khác nhau.', 'warning');
                    }
                    this.isSearching = true;
                    try {
                        const res = await fetch(API.dijkstra, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(this.form)
                        });
                        const json = await res.json();
                        if (json.status === 'error') return Swal.fire('Cảnh báo', json.message, 'error');

                        this.simResult = json.data;
                        this.steps = json.data.steps || [];

                        if (this.steps.length > 0) {
                            this.goToStep(0);
                        } else if (this.hasPath) {
                            GraphMapVisualizer.renderDirectPath(this.simResult.path);
                        } else {
                            GraphMapVisualizer.renderBaseGraph(this.vertices, this.edges, this.form.criteria);
                        }
                    } catch (err) {
                        Swal.fire('Lỗi', 'Không chạy được thuật toán: ' + err.message, 'error');
                    } finally {
                        this.isSearching = false;
                    }
                },

                goToStep(idx) {
                    if (idx < 0 || idx >= this.steps.length) return;
                    this.currentStepIndex = idx;
                    const isFinal = idx === this.steps.length - 1;
                    GraphMapVisualizer.renderStep(this.steps[idx], this.simResult?.path || [], isFinal);
                },
                nextStep() { this.goToStep(this.currentStepIndex + 1); },
                prevStep() { this.goToStep(this.currentStepIndex - 1); },

                toggleAutoPlay() {
                    if (this.isPlaying) return this.stopAutoPlay();
                    if (this.steps.length === 0) return;
                    if (this.currentStepIndex >= this.steps.length - 1) this.goToStep(0);
                    this.isPlaying = true;
                    this.playTimer = setInterval(() => {
                        if (this.currentStepIndex >= this.steps.length - 1) {
                            this.stopAutoPlay();
                            return;
                        }
                        this.nextStep();
                    }, this.playDelay);
                },
                changePlaySpeed() {
                    if (this.isPlaying) {
                        this.stopAutoPlay();
                        this.toggleAutoPlay();
                    }
                },
                stopAutoPlay() {
                    if (this.playTimer) clearInterval(this.playTimer);
                    this.playTimer = null;
                    this.isPlaying = false;
                },

                cityOf(code) {
                    const v = this.vertices.find(x => x.code === code);
                    return v ? v.city : '';
                },
                isInf(x) { return x === null || x === undefined || x === '∞' || x === Infinity; },
                fmtNum(x) {
                    if (this.isInf(x)) return '∞';
                    const n = Number(x);
                    if (isNaN(n)) return String(x);
                    return Number.isInteger(n) ? String(n) : String(Math.round(n * 100) / 100);
                },
                fmtMoney(n) {
                    if (n === null || n === undefined || isNaN(Number(n))) return '–';
                    return '$' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 });
                },
                fmtHours(n) {
                    if (n === null || n === undefined || isNaN(Number(n))) return '–';
                    return Number(n) + 'h';
                },

                label(st, code) { return (st.labels && st.labels[code]) || null; },
                cellText(st, code) {
                    const l = this.label(st, code);
                    if (!l) return '';
                    if (this.isInf(l.dist)) return '∞';
                    const p = (l.prev === '-' || !l.prev) ? '–' : l.prev;
                    return `${this.fmtNum(l.dist)}/${p}`;
                },
                cellClass(st, code) {
                    const l = this.label(st, code);
                    if (!l) return '';
                    if (l.is_u) return 'bg-amber-200 text-amber-950 font-bold';
                    if (l.closed) return 'bg-purple-50 text-purple-700 font-semibold';
                    if (this.isInf(l.dist)) return 'text-pink-300';
                    return '';
                },

                openCheckout() {
                    if (!this.hasPath) return;
                    this.stopAutoPlay();
                    this.activeModal = 'checkout';
                },
                async confirmBooking() {
                    const c = this.checkout;
                    if (!c.name) return Swal.fire('Thiếu thông tin', 'Vui lòng nhập họ tên hành khách.', 'warning');
                    if (!/^\S+@\S+\.\S+$/.test(c.email)) return Swal.fire('Thiếu thông tin', 'Email không hợp lệ.', 'warning');
                    const pax = Number(c.passengers_count);
                    if (!Number.isInteger(pax) || pax < 1 || pax > 9) {
                        return Swal.fire('Thiếu thông tin', 'Số hành khách phải từ 1 đến 9.', 'warning');
                    }

                    this.isBooking = true;
                    try {
                        const res = await fetch(API.book, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                passenger_name: c.name,
                                passenger_email: c.email,
                                seat_class: c.seat_class,
                                passengers_count: pax,
                                source: this.simResult.start,
                                target: this.simResult.target,
                                route_path: this.pathCodes.join(' ➔ '),
                                total_price: this.bookingTotal,
                                total_duration: this.totals.duration
                            })
                        });
                        const json = await res.json();
                        if (json.status === 'error') return Swal.fire('Lỗi', json.message, 'error');

                        this.activeModal = null;
                        this.checkout = { name: '', email: '', seat_class: 'Economy', passengers_count: 1 };
                        await this.loadGraphData();
                        Swal.fire({
                            icon: 'success',
                            title: 'Đặt vé thành công!',
                            html: `Mã PNR: <b style="font-family:monospace;font-size:1.25rem">${json.pnr_code}</b>`
                        });
                    } catch (err) {
                        Swal.fire('Lỗi', err.message, 'error');
                    } finally {
                        this.isBooking = false;
                    }
                },

                async saveFlight() {
                    const f = this.flightForm;
                    if (!f.flight_no || !f.airline || !f.source || !f.target || f.source === f.target) {
                        return Swal.fire('Cảnh báo', 'Vui lòng nhập đầy đủ thông tin chuyến bay hợp lệ.', 'warning');
                    }
                    if (!f.weight || !(f.duration > 0)) {
                        return Swal.fire('Cảnh báo', 'Giá vé khác 0 và giờ bay > 0.', 'warning');
                    }
                    await this.postAndReload(API.addEdge, {
                        flight_no: f.flight_no.toUpperCase(),
                        source: f.source, target: f.target,
                        weight: Number(f.weight),
                        duration: Math.round(Number(f.duration)),
                        airline: f.airline
                    }, 'Đã thêm cung mới vào đồ thị.');
                },
                async deleteFlight(e) {
                    const ok = await Swal.fire({
                        title: 'Xóa cung này?',
                        text: `${e.flight_no}: ${e.source} ➔ ${e.target}`,
                        icon: 'question', showCancelButton: true,
                        confirmButtonText: 'Xóa', cancelButtonText: 'Hủy'
                    });
                    if (!ok.isConfirmed) return;
                    await this.postAndReload(API.deleteEdge, { id: Number(e.id) }, 'Đã xóa cung.');
                },
                async saveVertex() {
                    const v = this.vertexForm;
                    const code = (v.code || '').toUpperCase();
                    if (!/^[A-Z]{3}$/.test(code) || !v.name || !v.city || !v.country || isNaN(v.lat) || isNaN(v.lng)) {
                        return Swal.fire('Cảnh báo', 'Vui lòng nhập đúng mã 3 chữ cái, tên và tọa độ (lat, lng).', 'warning');
                    }
                    const ok = await this.postAndReload(API.addVertex, { ...v, code }, 'Đã thêm đỉnh mới.');
                    if (ok) this.vertexForm = { code: '', name: '', city: '', country: '', lat: null, lng: null };
                },
                async resetDatabase() {
                    const ok = await Swal.fire({
                        title: 'Khôi phục đồ thị mặc định?',
                        icon: 'warning', showCancelButton: true,
                        confirmButtonText: 'Khôi phục', cancelButtonText: 'Hủy'
                    });
                    if (!ok.isConfirmed) return;
                    await this.postAndReload(API.resetDb, {}, 'Đã khôi phục dữ liệu mặc định.');
                },
                async postAndReload(url, payload, okMsg) {
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                        const json = await res.json();
                        if (json.status === 'error') { Swal.fire('Lỗi', json.message, 'error'); return false; }
                        this.resetSimulation();
                        await this.loadGraphData();
                        Swal.fire({ icon: 'success', title: okMsg, timer: 1200, showConfirmButton: false });
                        return true;
                    } catch (err) {
                        Swal.fire('Lỗi', err.message, 'error');
                        return false;
                    }
                },

                matrixValue(u, v) {
                    if (u === v) return 0;
                    if (this.matrixCriteria === 'weight') {
                        const row = this.weightMatrix[u];
                        return row ? row[v] : '∞';
                    }
                    let best = null;
                    for (const e of this.edges) {
                        if (Number(e.is_active ?? 1) !== 1) continue;
                        if (e.source === u && e.target === v) {
                            const d = Number(e.duration);
                            if (best === null || d < best) best = d;
                        }
                    }
                    return best === null ? '∞' : best;
                },
                matrixCell(u, v) { return this.fmtNum(this.matrixValue(u, v)); },
                matrixCellClass(u, v) {
                    if (u === v) return 'bg-pink-50 text-pink-300';
                    const p = this.pathCodes;
                    for (let i = 0; i < p.length - 1; i++) {
                        if (p[i] === u && p[i + 1] === v) return 'bg-pink-200 text-pink-900 font-bold';
                    }
                    return this.isInf(this.matrixValue(u, v)) ? 'text-pink-300' : '';
                }
            };
        }
    </script>
</body>
</html>