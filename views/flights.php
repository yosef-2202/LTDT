<!-- =========================================================================
     TRANG 3: QUẢN LÝ ĐƯỜNG BAY (TẬP CUNG E)
     File: views/flights.php
     ========================================================================= -->
<div x-show="activeView === 'flights'" x-cloak class="space-y-4 fade-in">

    <!-- FORM THÊM CHUYẾN BAY MỚI (CUNG CÓ HƯỚNG u -> v) -->
    <section class="app-card p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-base text-pink-950">Thêm Đường bay Mới (Cung u → v ∈ E)</h2>
                <p class="text-xs text-slate-500">Mẹo LTDT: Bạn có thể nhập <b>giá vé âm</b> (ví dụ: -50) để kiểm thử thuật toán <b>Bellman-Ford</b>.</p>
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-pink-900 bg-pink-50 border border-pink-200 px-3 py-1.5 rounded-xl cursor-pointer">
                <input type="checkbox" x-model="flightForm.bidirectional" class="rounded border-pink-300 text-pink-600 focus:ring-pink-400">
                <span>Tạo luôn chiều về (v → u)</span>
            </label>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-7 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Số hiệu *</label>
                <input type="text" x-model.trim="flightForm.flight_no" placeholder="VN-320"
                       class="w-full h-9 border border-pink-200 rounded-xl px-3 text-xs font-mono uppercase bg-pink-50/30 focus:bg-white outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Đỉnh đi u</label>
                <select x-model="flightForm.source" class="w-full h-9 border border-pink-200 rounded-xl px-2.5 text-xs font-mono font-bold bg-pink-50/30 focus:bg-white outline-none">
                    <template x-for="v in activeVertices" :key="'fs' + v.code">
                        <option :value="v.code" x-text="`${v.code} (${v.city})`"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Đỉnh đến v</label>
                <select x-model="flightForm.target" class="w-full h-9 border border-pink-200 rounded-xl px-2.5 text-xs font-mono font-bold bg-pink-50/30 focus:bg-white outline-none">
                    <template x-for="v in activeVertices" :key="'ft' + v.code">
                        <option :value="v.code" x-text="`${v.code} (${v.city})`"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Giá vé ($)</label>
                <input type="number" step="1" x-model.number="flightForm.weight"
                       class="w-full h-9 border border-pink-200 rounded-xl px-3 text-xs font-mono bg-pink-50/30 focus:bg-white outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Giờ bay (h)</label>
                <input type="number" min="1" step="1" x-model.number="flightForm.duration"
                       class="w-full h-9 border border-pink-200 rounded-xl px-3 text-xs font-mono bg-pink-50/30 focus:bg-white outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Hãng bay *</label>
                <input type="text" x-model.trim="flightForm.airline" placeholder="Vietnam Airlines"
                       class="w-full h-9 border border-pink-200 rounded-xl px-3 text-xs bg-pink-50/30 focus:bg-white outline-none">
            </div>
            <button @click="saveFlight()"
                    class="col-span-2 md:col-span-1 h-9 bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold px-3 rounded-xl text-xs shadow-sm transition">
                + Thêm cung
            </button>
        </div>
    </section>

    <!-- DANH SÁCH TOÀN BỘ TẬP CUNG E -->
    <section class="app-card p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="font-bold text-base text-pink-950">Danh sách Đường bay (Tập cung E)</h2>
                <p class="text-xs text-slate-500">Tổng số: <b class="font-mono text-pink-700" x-text="edges.length"></b> cung có hướng.</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" x-model.trim="edgeSearch" placeholder="Lọc theo mã SGN, JFK, hãng..."
                       class="border border-pink-200 rounded-xl px-3 py-1.5 text-xs w-56 bg-pink-50/30 focus:bg-white outline-none">
                <button @click="resetDatabase()"
                        class="px-3 py-1.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold transition">
                    Khôi phục mặc định
                </button>
            </div>
        </div>

        <div class="border border-pink-100 rounded-xl overflow-x-auto max-h-[460px] overflow-y-auto custom-scroll">
            <table class="w-full text-xs">
                <thead class="bg-pink-50/90 text-pink-900 border-b border-pink-100 sticky top-0">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Số hiệu</th>
                        <th class="px-3 py-2.5 text-left">Cung có hướng (u → v)</th>
                        <th class="px-3 py-2.5 text-left">Hãng hàng không</th>
                        <th class="px-3 py-2.5 text-right">Trọng số giá ($)</th>
                        <th class="px-3 py-2.5 text-right">Thời gian (h)</th>
                        <th class="px-3 py-2.5 text-center">Xóa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50">
                    <template x-for="e in filteredEdges" :key="e.id">
                        <tr class="hover:bg-pink-50/40 transition" :class="Number(e.weight) < 0 ? 'bg-rose-50/60' : ''">
                            <td class="px-3 py-2 font-mono text-slate-600" x-text="e.flight_no"></td>
                            <td class="px-3 py-2 font-mono font-bold text-pink-950">
                                <span x-text="e.source"></span>
                                <span class="text-pink-400 mx-1">→</span>
                                <span x-text="e.target"></span>
                            </td>
                            <td class="px-3 py-2 text-slate-700" x-text="e.airline"></td>
                            <td class="px-3 py-2 text-right font-mono font-bold"
                                :class="Number(e.weight) < 0 ? 'text-rose-600' : 'text-pink-900'"
                                x-text="fmtMoney(e.weight)"></td>
                            <td class="px-3 py-2 text-right font-mono text-slate-600" x-text="fmtHours(e.duration)"></td>
                            <td class="px-3 py-2 text-center">
                                <button @click="deleteFlight(e)" class="text-rose-600 hover:bg-rose-50 px-2 py-1 rounded-lg font-semibold">Xóa</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>
</div>
