<!-- =========================================================================
     TRANG 1: MÔ PHỎNG THUẬT TOÁN TÌM ĐƯỜNG TRỰC QUAN
     File: views/simulator.php
     ========================================================================= -->
<div x-show="activeView === 'simulator'" class="space-y-4 fade-in">

    <!-- THANH ĐIỀU KHIỂN THAM SỐ THUẬT TOÁN -->
    <section class="app-card p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">

            <!-- Đỉnh xuất phát s + nút đảo chiều -->
            <div class="lg:col-span-3">
                <label class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-pink-600 mb-1.5">
                    <span>Đỉnh xuất phát (s)</span>
                    <span class="font-mono text-pink-700" x-text="form.source"></span>
                </label>
                <div class="flex items-center gap-1.5">
                    <select x-model="form.source" @change="resetSimulation()"
                            class="w-full min-w-0 h-10 truncate border border-pink-200 rounded-xl px-2.5 text-xs sm:text-sm font-medium bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none transition">
                        <template x-for="v in activeVertices" :key="'src' + v.code">
                            <option :value="v.code" x-text="`${v.code} — ${v.city}`"></option>
                        </template>
                    </select>
                    <button @click="swapEndpoints()" title="Đổi chiều s ⇄ t"
                            class="h-10 w-10 flex items-center justify-center rounded-xl border border-pink-200 bg-white hover:bg-pink-50 text-pink-600 shrink-0 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Đỉnh đích t -->
            <div class="lg:col-span-3">
                <label class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-pink-600 mb-1.5">
                    <span>Đỉnh đích (t)</span>
                    <span class="font-mono text-rose-600" x-text="form.target"></span>
                </label>
                <select x-model="form.target" @change="resetSimulation()"
                        class="w-full h-10 truncate border border-pink-200 rounded-xl px-2.5 text-xs sm:text-sm font-medium bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none transition">
                    <template x-for="v in activeVertices" :key="'dst' + v.code">
                        <option :value="v.code" x-text="`${v.code} — ${v.city}`"></option>
                    </template>
                </select>
            </div>

            <!-- Trọng số w(u, v) -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-pink-600 mb-1.5">
                    Trọng số w(u, v)
                </label>
                <select x-model="form.criteria" @change="resetSimulation()" :disabled="form.mode === 'bfs'"
                        class="w-full h-10 border border-pink-200 rounded-xl px-2.5 text-xs sm:text-sm font-medium bg-pink-50/30 disabled:opacity-50 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none transition">
                    <option value="weight">Chi phí ($)</option>
                    <option value="duration">Thời gian (h)</option>
                </select>
            </div>

            <!-- Chọn Thuật toán -->
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-pink-600 mb-1.5">
                    Thuật toán LTDT
                </label>
                <select x-model="form.mode" @change="resetSimulation()"
                        class="w-full h-10 border border-pink-200 rounded-xl px-2.5 text-xs sm:text-sm font-semibold text-pink-950 bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none transition">
                    <option value="dijkstra">Dijkstra</option>
                    <option value="bellman_ford">Bellman-Ford</option>
                    <option value="bfs">BFS (Ít chặng)</option>
                    <option value="stopover">Quá cảnh v'</option>
                    <option value="max_stops">Tối đa K chặng</option>
                </select>
            </div>

            <!-- Nút Chạy -->
            <div class="lg:col-span-2">
                <button @click="runSimulation()" :disabled="isSearching"
                        class="w-full h-10 bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 disabled:opacity-60 text-white font-bold px-3 rounded-xl text-xs sm:text-sm shadow-sm shadow-pink-500/25 transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <svg x-show="!isSearching" class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M6.3 2.841A1.5 1.5 0 004 4.11V15.89a1.5 1.5 0 002.3 1.269l9.344-5.89a1.5 1.5 0 000-2.538L6.3 2.84z"/>
                    </svg>
                    <span x-text="isSearching ? 'Đang chạy...' : 'Chạy mô phỏng'"></span>
                </button>
            </div>
        </div>

        <!-- Tham số phụ (Quá cảnh / Giới hạn K) & Kịch bản Demo nhanh -->
        <div class="mt-3 pt-3 border-t border-pink-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <template x-if="form.mode === 'stopover'">
                    <div class="flex items-center gap-2 bg-pink-50 border border-pink-200 px-3 py-1.5 rounded-lg">
                        <span class="font-bold text-pink-900">Bắt buộc quá cảnh v':</span>
                        <select x-model="form.via" class="border border-pink-200 rounded-md px-2 py-0.5 bg-white font-mono font-semibold text-pink-950">
                            <template x-for="v in activeVertices" :key="'via' + v.code">
                                <option :value="v.code" x-text="`${v.code} (${v.city})`"></option>
                            </template>
                        </select>
                    </div>
                </template>
                <template x-if="form.mode === 'max_stops'">
                    <div class="flex items-center gap-2 bg-fuchsia-50 border border-fuchsia-200 px-3 py-1.5 rounded-lg">
                        <span class="font-bold text-fuchsia-900">Số chặng tối đa K:</span>
                        <input type="number" min="1" max="8" x-model.number="form.max_flights"
                               class="w-16 border border-fuchsia-200 rounded-md px-2 py-0.5 bg-white font-mono font-bold text-center">
                    </div>
                </template>
                <span x-show="form.mode === 'bfs'" class="text-xs text-pink-800 bg-pink-50 border border-pink-200 px-2.5 py-1 rounded-lg">
                    BFS xem mỗi chuyến bay có trọng số = 1 để tìm lộ trình ít chặng nhất.
                </span>
            </div>

            <!-- Kịch bản Demo nhanh phục vụ thuyết trình -->
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                <span class="text-pink-400 font-semibold mr-1">Demo nhanh:</span>
                <template x-for="sc in DEMO_SCENARIOS" :key="sc.label">
                    <button @click="applyDemoScenario(sc)"
                            class="px-2.5 py-1 rounded-lg bg-pink-50/70 hover:bg-pink-100 hover:text-pink-800 text-pink-700 font-medium border border-pink-200/70 transition"
                            x-text="sc.label"></button>
                </template>
            </div>
        </div>
    </section>

    <!-- CẢNH BÁO TỰ ĐỘNG CHUYỂN BELLMAN-FORD KHI CÓ CUNG ÂM -->
    <div x-show="simResult && simResult.auto_fallback" x-cloak
         class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-xs text-amber-900 flex items-start gap-2.5">
        <span class="font-bold bg-amber-200 text-amber-900 px-2 py-0.5 rounded font-mono shrink-0">AUTO FALLBACK</span>
        <span>
            Đồ thị hiện có <b>cung trọng số âm</b> nên thuật toán Dijkstra không còn đảm bảo tính đúng đắn.
            Hệ thống đã tự động chuyển sang chạy <b>Bellman-Ford</b> để tìm đường đi ngắn nhất an toàn.
        </span>
    </div>

    <!-- KHÔNG GIAN LÀM VIỆC 2 CỘT: 8 CỘT TRÁI (BẢN ĐỒ + TRACE) | 4 CỘT PHẢI (KẾT QUẢ + BƯỚC) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        <!-- ══════════ CỘT TRÁI (8 CỘT) ══════════ -->
        <div class="lg:col-span-8 space-y-4">

            <!-- CARD BẢN ĐỒ TƯƠNG TÁC -->
            <div class="app-card overflow-hidden">
                <!-- Thanh công cụ trên Bản đồ -->
                <div class="px-4 py-2.5 bg-gradient-to-r from-pink-50/80 to-rose-50/70 border-b border-pink-100 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-pink-500"></span>
                            <span class="font-bold text-xs text-pink-950">Bản đồ Đồ thị G = (V, E)</span>
                        </div>
                        <label class="inline-flex items-center gap-1.5 text-[11px] font-medium text-pink-700 cursor-pointer select-none">
                            <input type="checkbox" x-model="showBaseEdges" @change="toggleBaseEdges()"
                                   class="rounded border-pink-300 text-pink-600 focus:ring-pink-400">
                            <span>Hiện toàn bộ cung E</span>
                        </label>
                    </div>

                    <!-- Bộ điều khiển từng bước (Playback) -->
                    <div class="flex flex-wrap items-center gap-1.5 text-xs" x-show="steps.length > 0" x-cloak>
                        <select x-model.number="playDelay" @change="changePlaySpeed()" title="Tốc độ mô phỏng"
                                class="border border-pink-200 bg-white rounded-lg px-2 py-1 text-[11px] font-mono font-bold text-pink-700 outline-none">
                            <option :value="1400">0.5x</option>
                            <option :value="800">1.0x</option>
                            <option :value="400">2.0x</option>
                            <option :value="180">4.0x</option>
                        </select>

                        <div class="flex items-center bg-white border border-pink-200 rounded-lg overflow-hidden">
                            <button @click="goToStep(0)" title="Bước đầu" class="px-2 py-1 hover:bg-pink-50 text-pink-700 border-r border-pink-100">⏮</button>
                            <button @click="prevStep()" title="Bước trước" class="px-2 py-1 hover:bg-pink-50 text-pink-700 border-r border-pink-100">◀</button>
                            <button @click="toggleAutoPlay()" title="Tự chạy / Tạm dừng"
                                    class="px-3 py-1 font-bold text-white transition"
                                    :class="isPlaying ? 'bg-rose-600 hover:bg-rose-700' : 'bg-pink-500 hover:bg-pink-600'"
                                    x-text="isPlaying ? 'Tạm dừng' : 'Tự chạy'"></button>
                            <button @click="nextStep()" title="Bước kế" class="px-2 py-1 hover:bg-pink-50 text-pink-700 border-l border-pink-100">▶</button>
                            <button @click="goToStep(steps.length - 1)" title="Bước cuối" class="px-2 py-1 hover:bg-pink-50 text-pink-700 border-l border-pink-100">⏭</button>
                        </div>

                        <span class="px-2.5 py-1 rounded-lg bg-[#500724] text-pink-50 font-mono text-[11px] font-bold"
                              x-text="`Bước ${currentStepIndex}/${steps.length - 1}`"></span>
                    </div>
                </div>

                <!-- Khung Bản đồ Leaflet -->
                <div class="relative w-full h-[420px] sm:h-[470px]">
                    <div id="map-container" class="w-full h-full"></div>
                </div>

                <!-- Thanh Chú thích màu sắc Đồ thị gọn gàng (đồng bộ bảng màu gốc) -->
                <div class="px-4 py-2 bg-pink-50/50 border-t border-pink-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-700">
                    <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1">
                        <span class="inline-flex items-center gap-1.5"><span class="lg-dot" style="background:#ffffff; border-color:#831843"></span> Chưa thăm</span>
                        <span class="inline-flex items-center gap-1.5"><span class="lg-dot" style="background:#fde047; border-color:#854d0e"></span> Hàng đợi Q</span>
                        <span class="inline-flex items-center gap-1.5"><span class="lg-dot" style="background:#f97316; border-color:#9a3412"></span> Đang xét u</span>
                        <span class="inline-flex items-center gap-1.5"><span class="lg-dot" style="background:#a855f7; border-color:#581c87"></span> Cố định S</span>
                        <span class="inline-flex items-center gap-1.5"><span class="lg-line" style="background:#f59e0b"></span> Cập nhật</span>
                        <span class="inline-flex items-center gap-1.5"><span class="lg-line" style="background:#ef4444"></span> Bỏ qua</span>
                        <span class="inline-flex items-center gap-1.5"><span class="lg-line" style="background:#db2777; height:3.5px;"></span> Đường tối ưu</span>
                    </div>
                    <div class="font-mono text-[10.5px] font-semibold text-pink-700" x-show="simResult" x-cloak
                         x-text="`${simResult?.algorithm} · ${form.mode === 'bfs' ? 'Số chặng' : (form.criteria === 'weight' ? 'Giá ($)' : 'Giờ (h)')}`"></div>
                </div>

                <!-- Thanh giải thích chi tiết từng bước -->
                <div class="px-4 py-3 bg-[#4a0d2a] text-pink-50 text-xs font-mono border-t border-pink-900 leading-relaxed flex items-start gap-2"
                     x-show="currentStep" x-cloak>
                    <span class="text-pink-300 font-bold select-none shrink-0">&gt;</span>
                    <span x-text="currentStep?.explanation"></span>
                </div>
            </div>

            <!-- CARD BẢNG TRACE TỪNG BƯỚC & MÃ GIẢ ĐỒNG BỘ -->
            <div class="app-card p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-bold text-sm text-pink-950">Bảng Truy Vết Nhãn (Trace Table)</h3>
                        <p class="text-[11px] text-slate-500">Mỗi ô biểu diễn <code>d[v] / prev[v]</code>. Nhấp vào một dòng để xem trạng thái bản đồ tại bước đó.</p>
                    </div>
                    <div class="flex items-center gap-1.5" x-show="steps.length > 0" x-cloak>
                        <button @click="prevStep()" class="px-2.5 py-1 rounded-lg border border-pink-200 hover:bg-pink-50 text-xs font-semibold text-pink-700">◀ Lùi</button>
                        <button @click="nextStep()" class="px-2.5 py-1 rounded-lg border border-pink-200 hover:bg-pink-50 text-xs font-semibold text-pink-700">Tiến ▶</button>
                    </div>
                </div>

                <template x-if="steps.length === 0">
                    <div class="text-xs text-pink-500 bg-pink-50/50 border border-dashed border-pink-200 rounded-xl p-6 text-center">
                        Chọn điểm đi, điểm đến và nhấn <b>Chạy mô phỏng</b> để sinh bảng truy vết từng bước.
                    </div>
                </template>

                <div x-show="steps.length > 0" x-cloak class="max-h-[300px] overflow-auto custom-scroll border border-pink-100 rounded-xl trace-sticky">
                    <table class="w-full text-[11px] font-mono border-collapse">
                        <thead>
                            <tr class="text-pink-800">
                                <th class="px-2.5 py-2 text-left border-b border-pink-100">Bước</th>
                                <th class="px-2 py-2 text-left border-b border-pink-100">u</th>
                                <template x-for="c in traceCodes" :key="'th' + c">
                                    <th class="px-2 py-2 text-center border-b border-pink-100" x-text="c"></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(st, idx) in steps" :key="idx">
                                <tr @click="goToStep(idx)"
                                    class="cursor-pointer border-b border-pink-50 hover:bg-pink-50/50 transition"
                                    :class="idx === currentStepIndex ? 'trace-active bg-pink-50/90 font-bold' : ''">
                                    <td class="px-2.5 py-1.5 text-pink-800" x-text="'#' + idx"></td>
                                    <td class="px-2 py-1.5 text-pink-600 font-bold" x-text="st.current_u || '–'"></td>
                                    <template x-for="c in traceCodes" :key="idx + '_' + c">
                                        <td class="px-2 py-1.5 text-center whitespace-nowrap" :class="cellClass(st, c)" x-text="cellText(st, c)"></td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- MÃ GIẢ ĐỘNG ĐỒNG BỘ THEO THUẬT TOÁN ĐANG CHỌN -->
                <div class="pt-3 border-t border-pink-100">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-xs text-pink-950" x-text="'Mã giả: ' + activePseudocode.title"></span>
                        <span class="text-[11px] font-mono font-semibold px-2 py-0.5 rounded-md bg-pink-50 text-pink-700 border border-pink-200"
                              x-text="activePseudocode.complexity"></span>
                    </div>
                    <div class="bg-[#4a0d2a] text-pink-100 p-3.5 rounded-xl font-mono text-[11.5px] leading-relaxed overflow-x-auto space-y-0.5">
                        <template x-for="(line, i) in activePseudocode.lines" :key="i">
                            <div class="px-2 py-0.5 rounded transition"
                                 :class="isPseudoLineActive(i) ? 'bg-pink-500/35 text-white border-l-2 border-pink-300' : 'text-pink-100/80'"
                                 x-text="line"></div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══════════ CỘT PHẢI (4 CỘT) ══════════ -->
        <div class="lg:col-span-4 space-y-4">

            <!-- CARD KẾT QUẢ LỘ TRÌNH TỐI ƯU -->
            <div class="app-card p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-sm text-pink-950">Kết quả Lộ trình</h3>
                    <span x-show="simResult" x-cloak
                          class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-pink-50 text-pink-700 border border-pink-200"
                          x-text="simResult?.algorithm"></span>
                </div>

                <!-- Kiểm tra tính liên thông bằng BFS -->
                <template x-if="simResult && simResult.bfs_check">
                    <div class="rounded-xl px-3 py-2 text-[11px] border flex items-center justify-between gap-2"
                         :class="simResult.bfs_check.reachable ? 'bg-emerald-50/80 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-700'">
                        <span class="font-semibold"
                              x-text="simResult.bfs_check.reachable ? 'BFS: Đồ thị liên thông (s → t)' : 'BFS: Không liên thông (s ↛ t)'"></span>
                        <span class="font-mono font-bold"
                              x-text="simResult.bfs_check.reachable ? `Min ${simResult.bfs_check.hop_distance} chặng` : 'Cô lập'"></span>
                    </div>
                </template>

                <template x-if="!simResult">
                    <div class="text-xs text-pink-400 bg-pink-50/40 border border-dashed border-pink-200 rounded-xl p-6 text-center">
                        Chưa có kết quả. Bấm <b>Chạy mô phỏng</b> để bắt đầu.
                    </div>
                </template>

                <template x-if="simResult && !hasPath">
                    <div class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-xl p-4 space-y-1.5">
                        <div class="font-bold text-sm">Không tìm thấy đường đi!</div>
                        <p class="text-rose-600" x-text="simResult.message || `Không có lộ trình hợp lệ từ ${simResult.start} đến ${simResult.target} theo ràng buộc hiện tại.`"></p>
                    </div>
                </template>

                <template x-if="simResult && hasPath">
                    <div class="space-y-3">
                        <!-- Banner lộ trình -->
                        <div class="rounded-xl bg-gradient-to-br from-rose-500 via-pink-500 to-rose-500 text-white p-3.5 shadow-sm">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-xl font-black font-mono tracking-tight" x-text="pathCodes[0]"></div>
                                    <div class="text-[11px] text-pink-100" x-text="cityOf(pathCodes[0])"></div>
                                </div>
                                <div class="flex-1 px-3 text-center">
                                    <div class="text-[11px] font-mono text-white font-semibold" x-text="`${legs.length} chặng bay`"></div>
                                    <div class="border-t border-dashed border-white/40 my-1.5"></div>
                                    <div class="text-[10px] font-mono text-pink-100" x-text="`${simResult.exec_time_ms} ms`"></div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xl font-black font-mono tracking-tight" x-text="pathCodes[pathCodes.length - 1]"></div>
                                    <div class="text-[11px] text-pink-100" x-text="cityOf(pathCodes[pathCodes.length - 1])"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Chuỗi đỉnh đường đi -->
                        <div class="p-2.5 rounded-xl bg-pink-50/60 border border-pink-100">
                            <div class="text-[10px] font-bold uppercase text-pink-500 mb-1.5">Chuỗi đỉnh tối ưu P*</div>
                            <div class="flex flex-wrap items-center gap-1 font-mono text-[11px] font-bold">
                                <template x-for="(c, i) in pathCodes" :key="c + i">
                                    <span class="flex items-center gap-1">
                                        <span class="px-2 py-0.5 rounded-md bg-pink-600 text-white" x-text="c"></span>
                                        <span x-show="i < pathCodes.length - 1" class="text-pink-400">→</span>
                                    </span>
                                </template>
                            </div>
                        </div>

                        <!-- Chi tiết từng chặng cung -->
                        <div class="space-y-1.5 max-h-[190px] overflow-y-auto custom-scroll pr-1">
                            <template x-for="(leg, i) in legs" :key="i">
                                <div class="flex items-center justify-between text-[11.5px] border border-pink-100 rounded-xl p-2.5 hover:bg-pink-50/50 transition">
                                    <div>
                                        <div class="font-bold font-mono text-pink-950" x-text="`${i + 1}. ${leg.from} → ${leg.to}`"></div>
                                        <div class="text-[10.5px] text-slate-500" x-text="`${leg.flight_no} • ${leg.airline}`"></div>
                                    </div>
                                    <div class="text-right font-mono">
                                        <div class="text-pink-600 font-bold" x-text="fmtMoney(leg.price)"></div>
                                        <div class="text-slate-400 text-[10.5px]" x-text="fmtHours(leg.duration)"></div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Tổng hợp chi phí & thời gian -->
                        <div class="grid grid-cols-2 gap-2">
                            <div class="p-2.5 rounded-xl bg-pink-50 border border-pink-200/70">
                                <div class="text-[10px] font-semibold text-pink-600 uppercase">Tổng chi phí</div>
                                <div class="font-mono font-extrabold text-pink-900 text-base" x-text="fmtMoney(totals.price)"></div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-rose-50/60 border border-rose-200/60">
                                <div class="text-[10px] font-semibold text-rose-600 uppercase">Tổng giờ bay</div>
                                <div class="font-mono font-extrabold text-pink-950 text-base" x-text="fmtHours(totals.duration)"></div>
                            </div>
                        </div>

                        <button @click="openCheckout()"
                                class="w-full py-2 rounded-xl border border-pink-200 hover:border-pink-400 hover:bg-pink-50 text-pink-700 font-semibold text-xs transition">
                            Xuất vé thử nghiệm cho lộ trình này
                        </button>
                    </div>
                </template>
            </div>

            <!-- CẤU TRÚC DỮ LIỆU TRỰC TIẾP TẠI BƯỚC HIỆN TẠI (Q, S, RELAXATION) -->
            <div class="app-card p-4 space-y-3" x-show="currentStep" x-cloak>
                <h3 class="font-bold text-sm text-pink-950">Trạng thái Cấu trúc Dữ liệu</h3>

                <!-- Hàng đợi Q -->
                <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/80">
                    <div class="flex items-center justify-between text-[11px] font-bold text-amber-900 mb-1.5">
                        <span>Hàng đợi Q</span>
                        <span class="font-mono text-[10px] text-amber-700" x-text="form.mode === 'bfs' ? 'FIFO Queue' : 'Priority Queue'"></span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="q in (currentStep?.priority_queue || [])" :key="q.vertex">
                            <span class="px-2 py-0.5 rounded-md bg-white border border-amber-300 text-amber-900 font-mono text-[11px] font-semibold"
                                  x-text="`${q.vertex}:${fmtNum(q.dist)}`"></span>
                        </template>
                        <span x-show="!(currentStep?.priority_queue || []).length" class="text-amber-700/60 font-mono text-xs">Q = ∅</span>
                    </div>
                </div>

                <!-- Tập đã cố định S -->
                <div class="p-3 rounded-xl bg-purple-50/70 border border-purple-200/80">
                    <div class="flex items-center justify-between text-[11px] font-bold text-purple-900 mb-1.5">
                        <span>Tập đã cố định S</span>
                        <span class="font-mono text-[10px] text-purple-600">Visited / Closed</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="c in (currentStep?.visited_set || [])" :key="c">
                            <span class="px-2 py-0.5 rounded-md bg-white border border-purple-300 text-purple-800 font-mono text-[11px] font-bold" x-text="c"></span>
                        </template>
                        <span x-show="!(currentStep?.visited_set || []).length" class="text-purple-600/60 font-mono text-xs">S = ∅</span>
                    </div>
                </div>

                <!-- Thư giãn cạnh Relaxation -->
                <div class="p-3 rounded-xl bg-pink-50/50 border border-pink-100">
                    <div class="flex items-center justify-between text-[11px] font-bold text-pink-900 mb-1.5">
                        <span>Thư giãn cung (Relaxation)</span>
                        <span class="font-mono text-[10px] text-pink-400">d[u]+w &lt; d[v]</span>
                    </div>
                    <div class="space-y-1 max-h-[130px] overflow-y-auto custom-scroll">
                        <template x-for="(r, i) in (currentStep?.relaxed_edges || [])" :key="i">
                            <div class="flex items-center justify-between rounded-lg px-2 py-1 font-mono text-[10.5px] border"
                                 :class="r.status === 'updated' ? 'bg-amber-50 text-amber-900 border-amber-200' : 'bg-white text-rose-500 border-rose-100'">
                                <span class="font-bold" x-text="`${r.from} → ${r.to}`"></span>
                                <span x-text="`${fmtNum(r.old_dist)} → ${fmtNum(r.new_dist)}`"></span>
                            </div>
                        </template>
                        <div x-show="!(currentStep?.relaxed_edges || []).length" class="text-pink-400 italic text-center text-[11px] py-1">
                            Không có cung nào thư giãn ở bước này.
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARD THỐNG KÊ HIỆU NĂNG -->
            <div class="app-card p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-sm text-pink-950">Thống kê Thực thi</h3>
                    <span class="text-[10px] font-mono font-semibold px-2 py-0.5 rounded bg-pink-50 text-pink-700 border border-pink-100" x-text="statsData.status"></span>
                </div>
                <div class="space-y-1.5 text-xs font-mono">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Số bước mô phỏng</span>
                        <span class="font-bold text-pink-950" x-text="statsData.steps"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Đỉnh đã thăm |S|</span>
                        <span class="font-bold text-pink-950" x-text="statsData.visited"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Lần xét cung</span>
                        <span class="font-bold text-pink-950" x-text="statsData.totalRelaxed"></span>
                    </div>
                    <div class="flex justify-between pl-3 text-[11px]">
                        <span class="text-emerald-600">↳ Cập nhật nhãn</span>
                        <span class="font-bold text-emerald-700" x-text="statsData.totalUpdated"></span>
                    </div>
                    <div class="flex justify-between pl-3 text-[11px]">
                        <span class="text-rose-500">↳ Bỏ qua</span>
                        <span class="font-bold text-rose-600" x-text="statsData.totalIgnored"></span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-pink-100">
                        <span class="text-slate-500">Thời gian PHP CPU</span>
                        <span class="font-bold text-pink-600" x-text="statsData.execTime !== null ? statsData.execTime + ' ms' : '—'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Hub lớn nhất</span>
                        <span class="font-bold text-pink-900" x-text="statsData.biggestHub"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
