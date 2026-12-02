<?php
/**
 * SKYGRAPH LAB • TRỰC QUAN HÓA LÝ THUYẾT ĐỒ THỊ & THUẬT TOÁN TÌM ĐƯỜNG NGẮN NHẤT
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
        .custom-scroll::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        .custom-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .trace-sticky thead th { position: sticky; top: 0; z-index: 10; }
        .trace-sticky th:first-child, .trace-sticky td:first-child { position: sticky; left: 0; z-index: 5; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col pb-16 lg:pb-0" x-data="skyTravelApp()" x-init="initApp()">

    <!-- 1. TOP BAR GỌN GÀNG, CHUYÊN NGHIỆP -->
    <header class="bg-slate-900 text-white border-b border-slate-800 sticky top-0 z-[1000] shadow-md">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-teal-400 to-emerald-600 text-slate-950 flex items-center justify-center font-black text-lg shadow shrink-0">
                    G
                </div>
                <div class="truncate">
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-sm sm:text-base tracking-tight text-white">SKYGRAPH LAB</span>
                        <span class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-mono font-bold rounded-full bg-teal-500/20 text-teal-300 border border-teal-500/30">
                            G = (V, E, w)
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 truncate hidden md:block">
                        Mô hình hóa mạng đường bay • Thuật toán Dijkstra, Bellman-Ford & Phân tích Đồ thị
                    </p>
                </div>
            </div>

            <!-- Quick Stats Badge trên Header -->
            <div class="hidden xl:flex items-center gap-2 text-xs font-mono bg-slate-800/80 px-3 py-1.5 rounded-lg border border-slate-700">
                <span class="text-slate-400">|V| =</span><b class="text-teal-400" x-text="analysis.vertex_count ?? 0"></b>
                <span class="text-slate-600">|</span>
                <span class="text-slate-400">|E| =</span><b class="text-amber-400" x-text="analysis.edge_count ?? 0"></b>
                <span class="text-slate-600">|</span>
                <span class="text-slate-400">D =</span><b class="text-sky-400" x-text="analysis.density ?? 0"></b>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-1.5 sm:gap-2 text-xs font-semibold shrink-0">
                <button @click="activeModal = 'theory'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-teal-300 border border-slate-700 transition flex items-center gap-1.5">
                    <span>📘</span><span class="hidden sm:inline">Lý thuyết</span>
                </button>
                <button @click="activeModal = 'matrix'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition flex items-center gap-1.5">
                    <span>🔢</span><span class="hidden sm:inline">Ma trận A[u][v]</span>
                </button>
                <button @click="activeModal = 'flight_manager'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition flex items-center gap-1.5">
                    <span>⚙️</span><span class="hidden sm:inline">Sửa Đồ thị</span>
                </button>
                <button @click="activeModal = 'bookings_list'"
                        class="px-2.5 sm:px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-500 text-white transition flex items-center gap-1">
                    <span>🎫</span><span x-text="bookings.length"></span>
                </button>
            </div>
        </div>
    </header>

    <!-- 2. THANH THIẾT LẬP BÀI TOÁN (CONTROL BAR) -->
    <section class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 pt-4">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-3.5 sm:p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <!-- Đỉnh nguồn s -->
                <div class="lg:col-span-3">
                    <label class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        <span>Đỉnh xuất phát (s)</span>
                        <span class="font-mono text-teal-600" x-text="form.source"></span>
                    </label>
                    <select x-model="form.source" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                        <template x-for="v in activeVertices" :key="v.code">
                            <option :value="v.code" x-text="`${v.code} — ${v.city} (${v.country})`"></option>
                        </template>
                    </select>
                </div>

                <!-- Đỉnh đích t -->
                <div class="lg:col-span-3">
                    <label class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        <span>Đỉnh đích (t)</span>
                        <span class="font-mono text-rose-600" x-text="form.target"></span>
                    </label>
                    <select x-model="form.target" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                        <template x-for="v in activeVertices" :key="v.code">
                            <option :value="v.code" x-text="`${v.code} — ${v.city} (${v.country})`"></option>
                        </template>
                    </select>
                </div>

                <!-- Hàm trọng số w(u,v) -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        Trọng số w(u, v)
                    </label>
                    <select x-model="form.criteria" @change="onCriteriaChange()" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-teal-500 outline-none">
                        <option value="weight">Chi phí vé ($)</option>
                        <option value="duration">Thời gian bay (h)</option>
                    </select>
                </div>

                <!-- Thuật toán -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                        Thuật toán giải
                    </label>
                    <select x-model="form.mode" @change="resetSimulation()" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-teal-500 outline-none">
                        <option value="dijkstra">Dijkstra (Step-by-Step)</option>
                        <option value="bellman_ford">Bellman-Ford</option>
                        <option value="stopover">Qua đỉnh trung gian v'</option>
                        <option value="max_stops">Giới hạn ≤ K cung</option>
                    </select>
                </div>

                <!-- Nút Run -->
                <div class="lg:col-span-2">
                    <button @click="runSimulation()" :disabled="isSearching"
                            class="w-full bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 disabled:opacity-60 text-white font-bold py-2.5 px-4 rounded-xl text-sm shadow-sm transition flex items-center justify-center gap-2">
                        <span x-show="!isSearching">▶ CHẠY MÔ PHỎNG</span>
                        <span x-show="isSearching" x-cloak>Đang tính toán...</span>
                    </button>
                </div>
            </div>

            <!-- Tùy chọn mở rộng cho bài toán quá cảnh / giới hạn số chặng -->
            <div x-show="form.mode === 'stopover' || form.mode === 'max_stops'" x-cloak
                 class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-4 text-xs bg-amber-50/80 px-3 py-2 rounded-xl border border-amber-200/70">
                <template x-if="form.mode === 'stopover'">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-amber-900">Ràng buộc quá cảnh bắt buộc qua đỉnh v':</span>
                        <select x-model="form.via" class="border border-amber-300 rounded-lg px-2.5 py-1 bg-white font-semibold">
                            <template x-for="v in activeVertices" :key="'via' + v.code">
                                <option :value="v.code" x-text="`${v.code} (${v.city})`"></option>
                            </template>
                        </select>
                        <span class="text-amber-700 font-mono text-[11px]">P*(s → t) = P*(s → v') ∪ P*(v' → t)</span>
                    </div>
                </template>
                <template x-if="form.mode === 'max_stops'">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-amber-900">Số cung tối đa K:</span>
                        <input type="number" min="1" max="8" x-model.number="form.max_flights" class="w-16 border border-amber-300 rounded-lg px-2 py-1 bg-white font-mono font-bold text-center">
                        <span class="text-amber-700 text-[11px]">(Quy hoạch động Bellman-Ford giới hạn K bước lặp)</span>
                    </div>
                </template>
            </div>
        </div>
    </section>

    <!-- 3. WORKSPACE CHÍNH: BẢN ĐỒ (TRÁI) & BẢNG PHÂN TÍCH THUẬT TOÁN (PHẢI) -->
    <main class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 py-4 grid grid-cols-1 lg:grid-cols-12 gap-5 flex-1">

        <!-- CỘT TRÁI (7 CỘT): BẢN ĐỒ TRỰC QUAN + STEP PLAYER -->
        <div class="lg:col-span-7 flex flex-col gap-4" :class="mobileTab !== 'map' ? 'hidden lg:flex' : 'flex'">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden flex flex-col">
                <!-- Thanh điều khiển Step Player & Chỉnh tốc độ thời gian -->
                <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-teal-500 animate-pulse"></span>
                        <span class="font-bold text-xs text-slate-700">Bản đồ Không gian Đồ thị</span>
                    </div>

                    <!-- Controls khi có steps -->
                    <div class="flex flex-wrap items-center gap-1.5 text-xs" x-show="steps.length > 0" x-cloak>
                        <!-- Bộ chọn tốc độ chạy -->
                        <div class="flex items-center bg-white border border-slate-300 rounded-lg px-2 py-1 shadow-2xs" title="Chỉnh khoảng thời gian mỗi bước">
                            <span class="text-[11px] text-slate-500 mr-1">⏱ Tốc độ:</span>
                            <select x-model.number="playDelay" @change="changePlaySpeed()"
                                    class="text-[11px] font-mono font-bold text-teal-700 bg-transparent focus:outline-none cursor-pointer">
                                <option :value="1500">0.5x (1.5s)</option>
                                <option :value="800">1.0x (0.8s)</option>
                                <option :value="400">2.0x (0.4s)</option>
                                <option :value="150">4.0x (0.15s)</option>
                            </select>
                        </div>

                        <div class="flex items-center bg-white border border-slate-300 rounded-lg overflow-hidden shadow-2xs">
                            <button @click="goToStep(0)" class="px-2 py-1 hover:bg-slate-100 border-r" title="Về bước 0">⏮</button>
                            <button @click="prevStep()" class="px-2 py-1 hover:bg-slate-100 border-r" title="Lùi 1 bước">◀</button>
                            <button @click="toggleAutoPlay()"
                                    class="px-3 py-1 font-bold transition"
                                    :class="isPlaying ? 'bg-rose-600 text-white' : 'bg-teal-600 text-white hover:bg-teal-700'"
                                    x-text="isPlaying ? '⏸ Dừng' : '▶ Chạy'"></button>
                            <button @click="nextStep()" class="px-2 py-1 hover:bg-slate-100 border-l" title="Tiến 1 bước">▶</button>
                            <button @click="goToStep(steps.length - 1)" class="px-2 py-1 hover:bg-slate-100 border-l" title="Đến bước cuối">⏭</button>
                        </div>

                        <span class="px-2 py-1 rounded-lg bg-slate-800 text-white font-mono text-[11px] font-bold"
                              x-text="`Bước ${currentStepIndex}/${steps.length - 1}`"></span>
                    </div>
                </div>

                <!-- Khung chứa Bản đồ Leaflet (Ép chiều cao rõ ràng để không bao giờ bị ẩn) -->
                <div class="relative w-full h-[380px] sm:h-[460px] bg-slate-200">
                    <div id="map-container" class="w-full h-full"></div>
                </div>

                <!-- Dòng giải thích toán học của bước hiện tại -->
                <div class="px-4 py-3 bg-slate-900 text-teal-300 text-xs font-mono border-t border-slate-800 leading-relaxed"
                     x-show="currentStep" x-cloak>
                    <span class="text-slate-400 select-none">&gt; </span>
                    <span x-text="currentStep?.explanation"></span>
                </div>
            </div>

            <!-- Trạng thái Tập S, Hàng đợi Q & Relaxation ở bước hiện tại -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4" x-show="currentStep" x-cloak>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="space-y-3">
                        <div>
                            <div class="font-bold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Hàng đợi ưu tiên Q (V \ S):</span>
                                <span class="text-[10px] font-mono text-slate-400">Extract-Min(Q)</span>
                            </div>
                            <div class="flex flex-wrap gap-1.5 min-h-[26px] p-2 rounded-xl bg-slate-50 border border-slate-200/70">
                                <template x-for="q in (currentStep?.priority_queue || [])" :key="q.vertex">
                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 border border-amber-300 text-amber-900 font-mono font-semibold"
                                          x-text="`${q.vertex}:${fmtNum(q.dist)}`"></span>
                                </template>
                                <span x-show="!(currentStep?.priority_queue || []).length" class="text-slate-400 font-mono">Q = ∅</span>
                            </div>
                        </div>

                        <div>
                            <div class="font-bold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Tập đỉnh đã cố định S:</span>
                                <span class="text-[10px] font-mono text-slate-400">Closed Set</span>
                            </div>
                            <div class="flex flex-wrap gap-1.5 min-h-[26px] p-2 rounded-xl bg-slate-50 border border-slate-200/70">
                                <template x-for="c in (currentStep?.visited_set || [])" :key="c">
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-100 border border-emerald-300 text-emerald-800 font-mono font-bold" x-text="c"></span>
                                </template>
                                <span x-show="!(currentStep?.visited_set || []).length" class="text-slate-400 font-mono">S = ∅</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Thư giãn cung kề (Relaxation):</span>
                            <span class="text-[10px] font-mono text-slate-400">d[u] + w(u,v) &lt; d[v]</span>
                        </div>
                        <div class="space-y-1.5 max-h-[124px] overflow-y-auto custom-scroll p-2 rounded-xl bg-slate-50 border border-slate-200/70">
                            <template x-for="(r, i) in (currentStep?.relaxed_edges || [])" :key="i">
                                <div class="flex items-center justify-between rounded-lg px-2.5 py-1 font-mono text-[11px]"
                                     :class="r.status === 'updated' ? 'bg-amber-100/80 text-amber-950 border border-amber-300' : 'bg-rose-50 text-rose-700 border border-rose-200'">
                                    <span class="font-bold" x-text="`${r.from} ➔ ${r.to}`"></span>
                                    <span x-text="`${fmtNum(r.old_dist)} → ${fmtNum(r.new_dist)}`"></span>
                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-bold uppercase"
                                          :class="r.status === 'updated' ? 'bg-amber-500 text-white' : 'bg-rose-200 text-rose-800'"
                                          x-text="r.status === 'updated' ? 'Cập nhật' : 'Bỏ qua'"></span>
                                </div>
                            </template>
                            <div x-show="!(currentStep?.relaxed_edges || []).length" class="text-slate-400 italic py-2 text-center">
                                Không có cung nào được xét ở bước này.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CỘT PHẢI (5 CỘT): HỆ THỐNG TAB THUẬT TOÁN, KẾT QUẢ & CẤU TRÚC ĐỒ THỊ -->
        <div class="lg:col-span-5 flex flex-col gap-4"
             :class="mobileTab === 'map' ? 'hidden lg:flex' : 'flex'">

            <!-- Thanh chuyển Tab nội bộ của Cột Phải (trên Desktop) -->
            <div class="hidden lg:grid grid-cols-3 bg-white p-1 rounded-xl shadow-sm border border-slate-200/80 text-xs font-bold">
                <button @click="rightTab = 'trace'"
                        :class="rightTab === 'trace' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                        class="py-2 rounded-lg transition">
                    📊 Trace & Mã giả
                </button>
                <button @click="rightTab = 'result'"
                        :class="rightTab === 'result' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                        class="py-2 rounded-lg transition">
                    🛤️ Lộ trình Tối ưu
                </button>
                <button @click="rightTab = 'graph_info'"
                        :class="rightTab === 'graph_info' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'"
                        class="py-2 rounded-lg transition">
                    🕸️ Danh sách kề
                </button>
            </div>

            <!-- TAB 1: BẢNG TRACE TABLE & MÃ GIẢ -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 space-y-4"
                 x-show="(isDesktop && rightTab === 'trace') || (!isDesktop && mobileTab === 'trace')">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="font-bold text-sm text-slate-800">Bảng vết nhãn (d[v], prev[v])</h3>
                        <span class="text-[11px] font-mono text-slate-400">Click dòng để nhảy bước</span>
                    </div>

                    <template x-if="steps.length === 0">
                        <div class="text-xs text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded-xl p-5 text-center">
                            Nhấn <b>CHẠY MÔ PHỎNG</b> ở chế độ Dijkstra để sinh bảng vết từng bước lặp.
                        </div>
                    </template>

                    <div x-show="steps.length > 0" x-cloak class="max-h-[310px] overflow-auto custom-scroll border border-slate-200 rounded-xl trace-sticky">
                        <table class="w-full text-[11px] font-mono border-collapse">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700">
                                    <th class="px-2.5 py-2 text-left border-b bg-slate-100">Bước</th>
                                    <th class="px-2 py-2 text-left border-b">u</th>
                                    <template x-for="c in traceCodes" :key="'h' + c">
                                        <th class="px-2 py-2 text-center border-b" x-text="c"></th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(st, idx) in steps" :key="idx">
                                    <tr @click="goToStep(idx); if(!isDesktop) mobileTab = 'map'"
                                        class="cursor-pointer border-b border-slate-100 hover:bg-teal-50/70 transition"
                                        :class="idx === currentStepIndex ? 'bg-teal-100/90 font-bold' : ''">
                                        <td class="px-2.5 py-1.5 bg-inherit" x-text="'#' + idx"></td>
                                        <td class="px-2 py-1.5 text-teal-700 font-bold" x-text="st.current_u || '–'"></td>
                                        <template x-for="c in traceCodes" :key="idx + c">
                                            <td class="px-2 py-1.5 text-center whitespace-nowrap"
                                                :class="cellClass(st, c)"
                                                x-text="cellText(st, c)"></td>
                                        </template>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Mã giả đồng bộ -->
                <div class="border-t border-slate-100 pt-3">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-xs text-slate-700">Mã giả Thuật toán Dijkstra</span>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-100 text-slate-600">O(|V|² + |E|)</span>
                    </div>
                    <pre class="text-[11px] font-mono bg-slate-900 text-slate-300 p-3 rounded-xl overflow-x-auto leading-relaxed"><code><span :class="currentStepIndex === 0 && steps.length ? 'bg-teal-600/50 text-white px-1 rounded' : ''">1. ∀v ∈ V: d[v] ← ∞, prev[v] ← null; d[s] ← 0; S ← ∅</span>
<span :class="currentStepIndex > 0 ? 'text-teal-300' : ''">2. While V \ S ≠ ∅:</span>
<span :class="currentStepIndex > 0 ? 'bg-amber-500/30 text-amber-200 px-1 rounded' : ''">3.   u ← argmin_{v ∉ S} d[v]   // Chọn đỉnh nhãn nhỏ nhất</span>
<span :class="currentStepIndex > 0 ? 'bg-emerald-600/30 text-emerald-200 px-1 rounded' : ''">4.   S ← S ∪ {u}               // Cố định đỉnh u</span>
5.   For each (u, v) ∈ Adj[u] with v ∉ S:
<span :class="(currentStep?.relaxed_edges || []).length ? 'bg-sky-600/40 text-sky-200 px-1 rounded' : ''">6.     If d[u] + w(u,v) &lt; d[v]: d[v] ← d[u] + w(u,v); prev[v] ← u</span></code></pre>
                </div>
            </div>

            <!-- TAB 2: KẾT QUẢ LỘ TRÌNH TỐI ƯU & ĐẶT VÉ -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4"
                 x-show="(isDesktop && rightTab === 'result') || (!isDesktop && mobileTab === 'result')">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-sm text-slate-800">Kết quả Đường đi Ngắn nhất P*</h3>
                    <span x-show="simResult" class="text-[11px] font-mono font-bold px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200"
                          x-text="simResult?.algorithm || 'Dijkstra'"></span>
                </div>

                <template x-if="!simResult">
                    <div class="text-xs text-slate-500 bg-slate-50 border border-dashed border-slate-300 rounded-xl p-6 text-center">
                        Chưa có dữ liệu chạy. Hãy chọn cặp đỉnh <b>(s, t)</b> và bấm <b>CHẠY MÔ PHỎNG</b>.
                    </div>
                </template>

                <template x-if="simResult && !hasPath">
                    <div class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl p-4 space-y-2">
                        <div class="font-bold text-sm">Không tồn tại đường đi có hướng từ <span x-text="simResult.start"></span> đến <span x-text="simResult.target"></span>!</div>
                        <p class="text-rose-600">
                            Kiểm tra bằng BFS: Đỉnh <b x-text="simResult.target"></b> không thuộc tập đỉnh đạt được từ <b x-text="simResult.start"></b> (đồ thị không liên thông mạnh hoặc đỉnh cô lập).
                        </p>
                    </div>
                </template>

                <template x-if="simResult && hasPath">
                    <div class="space-y-3">
                        <!-- Header kết quả -->
                        <div class="rounded-xl bg-gradient-to-r from-slate-900 to-teal-900 text-white p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-2xl font-black font-mono" x-text="pathCodes[0]"></div>
                                    <div class="text-[11px] text-slate-300" x-text="cityOf(pathCodes[0])"></div>
                                </div>
                                <div class="flex-1 px-4 text-center">
                                    <div class="text-xs font-mono text-teal-300" x-text="`${legs.length} cung (chặng)`"></div>
                                    <div class="border-t border-dashed border-teal-500/50 my-1.5"></div>
                                    <div class="text-[11px] text-slate-300" x-text="`CPU: ${simResult.exec_time_ms} ms`"></div>
                                </div>
                                <div class="text-right">
                                    <div class="text-2xl font-black font-mono" x-text="pathCodes[pathCodes.length - 1]"></div>
                                    <div class="text-[11px] text-slate-300" x-text="cityOf(pathCodes[pathCodes.length - 1])"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Chuỗi đỉnh -->
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                            <div class="text-[10px] font-bold uppercase text-slate-400 mb-1.5">Chuỗi đỉnh tối ưu P*</div>
                            <div class="flex flex-wrap items-center gap-1.5 font-mono text-xs font-bold">
                                <template x-for="(c, i) in pathCodes" :key="c + i">
                                    <span class="flex items-center gap-1.5">
                                        <span class="px-2.5 py-1 rounded-lg bg-teal-600 text-white shadow-2xs" x-text="c"></span>
                                        <span x-show="i < pathCodes.length - 1" class="text-slate-400">➔</span>
                                    </span>
                                </template>
                            </div>
                        </div>

                        <!-- Chi tiết từng cung -->
                        <div class="space-y-2 max-h-48 overflow-y-auto custom-scroll">
                            <template x-for="(leg, i) in legs" :key="i">
                                <div class="flex items-center justify-between text-xs border border-slate-200 rounded-xl p-2.5 hover:bg-slate-50">
                                    <div>
                                        <div class="font-bold font-mono text-slate-800" x-text="`Cung ${i + 1}: ${leg.from} ➔ ${leg.to}`"></div>
                                        <div class="text-[11px] text-slate-500" x-text="`${leg.flight_no} • ${leg.airline}`"></div>
                                    </div>
                                    <div class="text-right font-mono">
                                        <div class="text-emerald-700 font-bold" x-text="fmtMoney(leg.price)"></div>
                                        <div class="text-slate-500" x-text="fmtHours(leg.duration)"></div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Tổng trọng số -->
                        <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-1 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-600">Tổng trọng số chi phí:</span>
                                <span class="font-mono font-bold text-emerald-800" x-text="fmtMoney(totals.price)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-600">Tổng trọng số thời gian:</span>
                                <span class="font-mono font-bold text-slate-800" x-text="fmtHours(totals.duration)"></span>
                            </div>
                        </div>

                        <button @click="openCheckout()"
                                class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-2.5 rounded-xl text-sm shadow-sm transition">
                            🎫 Xuất vé cho lộ trình này
                        </button>
                    </div>
                </template>
            </div>

            <!-- TAB 3: DANH SÁCH KỀ (ADJACENCY LIST) -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4"
                 x-show="isDesktop && rightTab === 'graph_info'" x-cloak>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="font-bold text-sm text-slate-800">Biểu diễn Danh sách kề Adj[u]</h3>
                    <span class="text-[11px] font-mono text-slate-400">Không gian O(|V| + |E|)</span>
                </div>
                <div class="space-y-2 max-h-[460px] overflow-y-auto custom-scroll pr-1 text-xs font-mono">
                    <template x-for="v in activeVertices" :key="'adj' + v.code">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                            <div class="font-bold text-teal-700 mb-1" x-text="`Adj[${v.code}] (${v.city}):`"></div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="e in edges.filter(x => x.source === v.code)" :key="e.id">
                                    <span class="px-2 py-0.5 rounded bg-white border border-slate-300 text-[11px]"
                                          x-text="`➔ ${e.target} ($${e.weight} | ${e.duration}h)`"></span>
                                </template>
                                <span x-show="edges.filter(x => x.source === v.code).length === 0" class="text-slate-400 italic">∅ (Đỉnh treo / Cô lập)</span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </main>

    <!-- 4. BOTTOM NAVIGATION BAR CHO MOBILE / TABLET -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-[1000] bg-white border-t border-slate-200 shadow-lg grid grid-cols-3 text-[11px] font-bold">
        <button @click="mobileTab = 'map'"
                :class="mobileTab === 'map' ? 'text-teal-600 bg-teal-50/60 border-t-2 border-teal-600' : 'text-slate-500'"
                class="py-2.5 flex flex-col items-center gap-0.5">
            <span>🗺️</span>
            <span>Bản đồ & Step</span>
        </button>
        <button @click="mobileTab = 'trace'"
                :class="mobileTab === 'trace' ? 'text-teal-600 bg-teal-50/60 border-t-2 border-teal-600' : 'text-slate-500'"
                class="py-2.5 flex flex-col items-center gap-0.5">
            <span>📊</span>
            <span>Bảng Trace</span>
        </button>
        <button @click="mobileTab = 'result'"
                :class="mobileTab === 'result' ? 'text-teal-600 bg-teal-50/60 border-t-2 border-teal-600' : 'text-slate-500'"
                class="py-2.5 flex flex-col items-center gap-0.5">
            <span>🛤️</span>
            <span>Kết quả P*</span>
        </button>
    </nav>

    <!-- ================= CÁC MODAL CHỨC NĂNG ================= -->
    <!-- Modal Lý thuyết Đồ thị -->
    <div x-show="activeModal === 'theory'" x-cloak class="fixed inset-0 z-[2000] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[88vh] flex flex-col overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm sm:text-base">📘 Cơ sở Lý thuyết Đồ thị & Phân tích Thuật toán</h3>
                <button @click="activeModal = null" class="text-slate-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-5 overflow-y-auto custom-scroll space-y-4 text-xs sm:text-sm leading-relaxed">
                <div class="bg-slate-50 border rounded-xl p-4 space-y-2">
                    <h4 class="font-bold text-slate-900">1. Mô hình hóa bài toán</h4>
                    <p>Mạng đường bay được mô hình hóa thành <b>Đồ thị có hướng có trọng số</b> <code class="bg-slate-200 px-1.5 py-0.5 rounded">G = (V, E, w)</code>:</p>
                    <ul class="list-disc pl-5 space-y-1 text-slate-700">
                        <li><b>Tập đỉnh V:</b> Các sân bay quốc tế (mã IATA 3 ký tự).</li>
                        <li><b>Tập cung E:</b> Mỗi chuyến bay thẳng một chiều từ u đến v là một cung có hướng (u, v).</li>
                        <li><b>Trọng số w(u, v):</b> Chi phí vé ($) hoặc thời gian bay (giờ).</li>
                    </ul>
                </div>
                <div class="bg-slate-50 border rounded-xl p-4 space-y-2">
                    <h4 class="font-bold text-slate-900">2. Thuật toán áp dụng</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs border-collapse bg-white rounded-lg overflow-hidden">
                            <thead>
                                <tr class="bg-slate-200/70 text-left">
                                    <th class="border p-2.5">Thuật toán</th>
                                    <th class="border p-2.5">Độ phức tạp</th>
                                    <th class="border p-2.5">Điều kiện & Ứng dụng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="border p-2.5 font-bold text-teal-700">Dijkstra</td>
                                    <td class="border p-2.5 font-mono">O(|V|² + |E|)</td>
                                    <td class="border p-2.5">Áp dụng khi w(u, v) ≥ 0. Dùng chiến lược tham lam cố định dần nhãn nhỏ nhất.</td>
                                </tr>
                                <tr>
                                    <td class="border p-2.5 font-bold text-amber-700">Bellman-Ford</td>
                                    <td class="border p-2.5 font-mono">O(|V| · |E|)</td>
                                    <td class="border p-2.5">Hỗ trợ cung trọng số âm và phát hiện chu trình âm sau |V| - 1 vòng lặp.</td>
                                </tr>
                                <tr>
                                    <td class="border p-2.5 font-bold text-indigo-700">BFS</td>
                                    <td class="border p-2.5 font-mono">O(|V| + |E|)</td>
                                    <td class="border p-2.5">Kiểm tra tính liên thông đạt được từ s đến t và số chặng ít nhất.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ma trận trọng số & Bậc đỉnh -->
    <div x-show="activeModal === 'matrix'" x-cloak class="fixed inset-0 z-[2000] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl max-h-[88vh] flex flex-col overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm sm:text-base">🔢 Ma trận Trọng số A[u][v] & Phân tích Bậc</h3>
                <div class="flex items-center gap-3">
                    <select x-model="matrixCriteria" class="bg-slate-800 text-white border border-slate-600 rounded-lg px-2 py-1 text-xs">
                        <option value="weight">Giá ($)</option>
                        <option value="duration">Giờ bay (h)</option>
                    </select>
                    <button @click="activeModal = null" class="text-slate-400 hover:text-white text-2xl leading-none">&times;</button>
                </div>
            </div>
            <div class="p-4 sm:p-5 overflow-auto custom-scroll space-y-5">
                <div class="overflow-x-auto border rounded-xl">
                    <table class="text-[11px] font-mono border-collapse w-full">
                        <thead>
                            <tr>
                                <th class="border bg-slate-100 px-2 py-1.5">u \ v</th>
                                <template x-for="c in matrixCodes" :key="'mh' + c">
                                    <th class="border bg-slate-100 px-2 py-1.5" x-text="c"></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="u in matrixCodes" :key="'mr' + u">
                                <tr>
                                    <th class="border bg-slate-100 px-2 py-1.5" x-text="u"></th>
                                    <template x-for="v in matrixCodes" :key="u + v">
                                        <td class="border px-2 py-1.5 text-center" :class="matrixCellClass(u, v)" x-text="matrixCell(u, v)"></td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <template x-if="analysis && analysis.vertex_count !== undefined">
                    <div>
                        <h4 class="font-bold text-xs uppercase text-slate-500 mb-2">Đặc trưng Đồ thị & Bậc của từng đỉnh</h4>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-2.5 text-xs mb-3">
                            <div class="bg-slate-50 border rounded-xl p-2.5">Số đỉnh |V|: <b x-text="analysis.vertex_count"></b></div>
                            <div class="bg-slate-50 border rounded-xl p-2.5">Số cung |E|: <b x-text="analysis.edge_count"></b></div>
                            <div class="bg-slate-50 border rounded-xl p-2.5">Mật độ D: <b x-text="analysis.density"></b></div>
                            <div class="bg-slate-50 border rounded-xl p-2.5">Cung âm: <b :class="analysis.has_negative_weight ? 'text-rose-600' : 'text-emerald-700'" x-text="analysis.has_negative_weight ? 'Có' : 'Không'"></b></div>
                            <div class="bg-slate-50 border rounded-xl p-2.5">Đỉnh cô lập: <b x-text="(analysis.isolated_vertices || []).length ? analysis.isolated_vertices.join(', ') : 'Không'"></b></div>
                            <div class="bg-slate-50 border rounded-xl p-2.5">Hub lớn nhất: <b x-text="analysis.biggest_hub || '–'"></b></div>
                        </div>

                        <div class="border rounded-xl overflow-hidden" x-show="analysis.degrees">
                            <table class="w-full text-[11px] font-mono">
                                <thead class="bg-slate-100 text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Đỉnh v</th>
                                        <th class="px-3 py-2">Bậc vào deg⁻(v)</th>
                                        <th class="px-3 py-2">Bậc ra deg⁺(v)</th>
                                        <th class="px-3 py-2">Tổng bậc deg(v)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(d, code) in (analysis.degrees || {})" :key="code">
                                        <tr class="border-t text-center hover:bg-slate-50">
                                            <td class="px-3 py-1.5 text-left font-bold" x-text="code"></td>
                                            <td x-text="d.in"></td>
                                            <td x-text="d.out"></td>
                                            <td class="font-bold text-teal-700" x-text="d.total"></td>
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

    <!-- Modal Quản lý Đồ thị (Thêm/Xóa Đỉnh & Cung) -->
    <div x-show="activeModal === 'flight_manager'" x-cloak class="fixed inset-0 z-[2000] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[88vh] flex flex-col overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm sm:text-base">⚙️ Quản lý Tập Đỉnh V & Tập Cung E</h3>
                <button @click="activeModal = null" class="text-slate-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-4 sm:p-5 overflow-y-auto custom-scroll space-y-4">
                <div>
                    <div class="text-xs font-bold text-slate-600 mb-1.5">Thêm cung có hướng (u ➔ v)</div>
                    <div class="grid grid-cols-2 md:grid-cols-7 gap-2 items-end bg-slate-50 border rounded-xl p-3">
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Số hiệu</label>
                            <input type="text" x-model.trim="flightForm.flight_no" class="w-full border rounded-lg p-1.5 text-xs uppercase" placeholder="VN-210">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Đỉnh u</label>
                            <select x-model="flightForm.source" class="w-full border rounded-lg p-1.5 text-xs">
                                <template x-for="v in activeVertices" :key="'fs' + v.code">
                                    <option :value="v.code" x-text="v.code"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Đỉnh v</label>
                            <select x-model="flightForm.target" class="w-full border rounded-lg p-1.5 text-xs">
                                <template x-for="v in activeVertices" :key="'ft' + v.code">
                                    <option :value="v.code" x-text="v.code"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Giá ($)</label>
                            <input type="number" step="1" x-model.number="flightForm.weight" class="w-full border rounded-lg p-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Giờ (h)</label>
                            <input type="number" min="1" step="1" x-model.number="flightForm.duration" class="w-full border rounded-lg p-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Hãng</label>
                            <input type="text" x-model.trim="flightForm.airline" class="w-full border rounded-lg p-1.5 text-xs" placeholder="Vietnam Airlines">
                        </div>
                        <button @click="saveFlight()" class="col-span-2 md:col-span-1 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold py-2 rounded-lg">
                            + Thêm Cung
                        </button>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-bold text-slate-600 mb-1.5">Thêm đỉnh mới vào tập V</div>
                    <div class="grid grid-cols-2 md:grid-cols-7 gap-2 items-end bg-slate-50 border rounded-xl p-3">
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Mã IATA</label>
                            <input type="text" maxlength="3" x-model.trim="vertexForm.code" class="w-full border rounded-lg p-1.5 text-xs uppercase" placeholder="DAD">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Tên sân bay</label>
                            <input type="text" x-model.trim="vertexForm.name" class="w-full border rounded-lg p-1.5 text-xs" placeholder="Đà Nẵng">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Thành phố</label>
                            <input type="text" x-model.trim="vertexForm.city" class="w-full border rounded-lg p-1.5 text-xs" placeholder="Đà Nẵng">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Quốc gia</label>
                            <input type="text" x-model.trim="vertexForm.country" class="w-full border rounded-lg p-1.5 text-xs" placeholder="Vietnam">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Lat</label>
                            <input type="number" step="any" x-model.number="vertexForm.lat" class="w-full border rounded-lg p-1.5 text-xs" placeholder="16.0439">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold mb-1">Lng</label>
                            <input type="number" step="any" x-model.number="vertexForm.lng" class="w-full border rounded-lg p-1.5 text-xs" placeholder="108.199">
                        </div>
                        <button @click="saveVertex()" class="col-span-2 md:col-span-1 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold py-2 rounded-lg">
                            + Thêm Đỉnh
                        </button>
                    </div>
                </div>

                <div class="border rounded-xl overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100 text-slate-600">
                            <tr>
                                <th class="px-3 py-2 text-left">Số hiệu</th>
                                <th class="px-3 py-2 text-left">Cung (u ➔ v)</th>
                                <th class="px-3 py-2 text-left">Hãng</th>
                                <th class="px-3 py-2 text-right">Giá ($)</th>
                                <th class="px-3 py-2 text-right">Giờ bay</th>
                                <th class="px-3 py-2 text-center">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="e in edges" :key="e.id">
                                <tr class="border-t hover:bg-slate-50">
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

    <!-- Modal Checkout -->
    <div x-show="activeModal === 'checkout'" x-cloak class="fixed inset-0 z-[2000] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm">🎫 Xác nhận Xuất vé Hành trình</h3>
                <button @click="activeModal = null" class="text-slate-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-sm">
                <div class="bg-teal-50 border border-teal-200 rounded-xl p-3 text-xs">
                    <div class="font-mono font-bold text-teal-800" x-text="pathCodes.join(' ➔ ')"></div>
                    <div class="mt-1 text-slate-600" x-text="`${legs.length} chặng • ${fmtHours(totals.duration)}`"></div>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Họ và tên hành khách *</label>
                    <input type="text" x-model.trim="checkout.name" class="w-full border rounded-xl p-2 text-sm" placeholder="BUI VAN THIEN">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Email *</label>
                    <input type="email" x-model.trim="checkout.email" class="w-full border rounded-xl p-2 text-sm" placeholder="email@example.com">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Hạng ghế</label>
                        <select x-model="checkout.seat_class" class="w-full border rounded-xl p-2 text-sm">
                            <template x-for="s in SEAT_CLASSES" :key="s.value">
                                <option :value="s.value" x-text="`${s.label} (x${s.mult})`"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Số hành khách</label>
                        <input type="number" min="1" max="9" x-model.number="checkout.passengers_count" class="w-full border rounded-xl p-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-between items-center border-t pt-3">
                    <span class="text-xs text-slate-500">Tổng thanh toán</span>
                    <span class="text-xl font-black text-emerald-700 font-mono" x-text="fmtMoney(bookingTotal)"></span>
                </div>
                <div class="flex gap-2 pt-1">
                    <button @click="activeModal = null" class="flex-1 border rounded-xl py-2 font-semibold">Hủy</button>
                    <button @click="confirmBooking()" :disabled="isBooking"
                            class="flex-1 bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-white font-bold rounded-xl py-2"
                            x-text="isBooking ? 'Đang xử lý...' : 'Xuất vé ngay'"></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Vé đã đặt -->
    <div x-show="activeModal === 'bookings_list'" x-cloak class="fixed inset-0 z-[2000] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" @keydown.escape.window="activeModal = null">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[88vh] flex flex-col overflow-hidden" @click.outside="activeModal = null">
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
                <h3 class="font-bold text-sm">Danh sách Vé đã Xuất</h3>
                <button @click="activeModal = null" class="text-slate-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-5 overflow-y-auto custom-scroll space-y-3">
                <template x-for="b in bookings" :key="b.id">
                    <div class="border rounded-xl p-3 text-xs flex items-center justify-between gap-3 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-black text-sm text-teal-700" x-text="b.pnr_code"></span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-semibold" x-text="b.seat_class"></span>
                            </div>
                            <div class="font-semibold mt-0.5" x-text="`${b.passenger_name} • ${b.passengers_count} khách`"></div>
                            <div class="font-mono text-slate-600 truncate" x-text="b.route_path"></div>
                            <div class="text-slate-400" x-text="`${b.passenger_email} • ${b.booked_at}`"></div>
                        </div>
                        <div class="text-right font-mono shrink-0">
                            <div class="font-bold text-emerald-700" x-text="fmtMoney(b.total_price)"></div>
                            <div class="text-slate-500" x-text="fmtHours(b.total_duration)"></div>
                        </div>
                    </div>
                </template>
                <div x-show="bookings.length === 0" class="text-center text-slate-400 text-sm py-8">Chưa có vé nào được đặt.</div>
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
                            this.rightTab = 'trace';
                        } else if (this.hasPath) {
                            GraphMapVisualizer.renderDirectPath(this.simResult.path);
                            this.rightTab = 'result';
                            if (!this.isDesktop) this.mobileTab = 'result';
                        } else {
                            GraphMapVisualizer.renderBaseGraph(this.vertices, this.edges, this.form.criteria);
                            this.rightTab = 'result';
                            if (!this.isDesktop) this.mobileTab = 'result';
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
                    if (isFinal && this.hasPath && this.isDesktop) {
                        this.rightTab = 'result';
                    }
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
                    if (l.closed) return 'bg-emerald-50 text-emerald-700 font-semibold';
                    if (this.isInf(l.dist)) return 'text-slate-300';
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
                    if (u === v) return 'bg-slate-100 text-slate-400';
                    const p = this.pathCodes;
                    for (let i = 0; i < p.length - 1; i++) {
                        if (p[i] === u && p[i + 1] === v) return 'bg-teal-200 text-teal-900 font-bold';
                    }
                    return this.isInf(this.matrixValue(u, v)) ? 'text-slate-300' : '';
                }
            };
        }
    </script>
</body>
</html>