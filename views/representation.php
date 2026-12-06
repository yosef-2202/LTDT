<!-- =========================================================================
     TRANG 4: BIỂU DIỄN ĐỒ THỊ (MA TRẬN TRỌNG SỐ, DANH SÁCH KỀ, PHÂN TÍCH BẬC)
     File: views/representation.php
     ========================================================================= -->
<div x-show="activeView === 'representation'" x-cloak class="space-y-4 fade-in">

    <!-- THANH CHUYỂN TAB CON -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex p-1 rounded-xl bg-pink-100/70 text-xs font-semibold">
            <button @click="repTab = 'matrix'"
                    :class="repTab === 'matrix' ? 'bg-white text-pink-800 shadow-xs' : 'text-pink-700/80 hover:text-pink-900'"
                    class="px-3.5 py-1.5 rounded-lg transition">Ma trận trọng số A[u][v]</button>
            <button @click="repTab = 'adj'"
                    :class="repTab === 'adj' ? 'bg-white text-pink-800 shadow-xs' : 'text-pink-700/80 hover:text-pink-900'"
                    class="px-3.5 py-1.5 rounded-lg transition">Danh sách kề Adj[u]</button>
            <button @click="repTab = 'degrees'"
                    :class="repTab === 'degrees' ? 'bg-white text-pink-800 shadow-xs' : 'text-pink-700/80 hover:text-pink-900'"
                    class="px-3.5 py-1.5 rounded-lg transition">Bậc đỉnh & Đặc trưng</button>
        </div>

        <div x-show="repTab === 'matrix'" class="flex items-center gap-2 text-xs">
            <span class="text-pink-700 font-medium">Hiển thị theo:</span>
            <select x-model="matrixCriteria" class="border border-pink-200 rounded-xl px-3 py-1.5 bg-white font-semibold text-pink-900">
                <option value="weight">Giá vé ($)</option>
                <option value="duration">Thời gian bay (h)</option>
            </select>
        </div>
    </div>

    <!-- TAB 1: MA TRẬN TRỌNG SỐ -->
    <div x-show="repTab === 'matrix'" class="app-card p-5 space-y-3">
        <div>
            <h3 class="font-bold text-sm text-pink-950">Ma trận Trọng số A[u][v] (Weight Matrix)</h3>
            <p class="text-xs text-slate-500">Đường chéo chính = 0; không có đường bay trực tiếp = ∞. Các ô tô hồng đậm nằm trên lộ trình tối ưu vừa chạy.</p>
        </div>
        <div class="overflow-x-auto border border-pink-100 rounded-xl">
            <table class="text-[11px] font-mono border-collapse w-full">
                <thead>
                    <tr class="bg-pink-50 text-pink-900">
                        <th class="border border-pink-100 px-2.5 py-2">u \ v</th>
                        <template x-for="c in matrixCodes" :key="'mh' + c">
                            <th class="border border-pink-100 px-2.5 py-2" x-text="c"></th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="u in matrixCodes" :key="'mr' + u">
                        <tr>
                            <th class="border border-pink-100 bg-pink-50 px-2.5 py-1.5 text-pink-900" x-text="u"></th>
                            <template x-for="v in matrixCodes" :key="u + '_' + v">
                                <td class="border border-pink-100 px-2 py-1.5 text-center"
                                    :class="matrixCellClass(u, v)"
                                    x-text="matrixCell(u, v)"></td>
                            </template>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: DANH SÁCH KỀ Adj[u] -->
    <div x-show="repTab === 'adj'" class="app-card p-5 space-y-3">
        <div>
            <h3 class="font-bold text-sm text-pink-950">Danh sách Kề Adj[u] (Adjacency List)</h3>
            <p class="text-xs text-slate-500">Cấu trúc dữ liệu dùng trực tiếp trong <code>DijkstraCore.php</code> & <code>GraphAnalyzer.php</code> để duyệt các cung đi ra từ mỗi đỉnh u.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <template x-for="v in activeVertices" :key="'adj_' + v.code">
                <div class="border border-pink-100 rounded-xl p-3 bg-pink-50/35 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md bg-[#500724] text-white font-mono font-bold text-xs" x-text="v.code"></span>
                            <span class="text-xs font-semibold text-pink-950" x-text="v.city"></span>
                        </div>
                        <span class="text-[11px] font-mono text-pink-500" x-text="`deg⁺ = ${(adjList[v.code] || []).length}`"></span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(e, idx) in (adjList[v.code] || [])" :key="idx">
                            <span class="px-2 py-0.5 rounded-lg bg-white border border-pink-200/80 font-mono text-[11px] text-slate-700">
                                → <b class="text-pink-700" x-text="e.to"></b>
                                <span class="text-slate-400" x-text="`($${e.price}, ${e.duration}h)`"></span>
                            </span>
                        </template>
                        <span x-show="!(adjList[v.code] || []).length" class="text-xs font-mono text-rose-500">∅ (Đỉnh cô lập — không có cung đi ra)</span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- TAB 3: PHÂN TÍCH BẬC & TÍNH CHẤT ĐỒ THỊ -->
    <div x-show="repTab === 'degrees'" class="space-y-4">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="app-card p-3.5">
                <div class="text-[11px] text-pink-500">Số đỉnh |V|</div>
                <div class="text-xl font-black font-mono text-pink-950 mt-1" x-text="analysis.vertex_count ?? 0"></div>
            </div>
            <div class="app-card p-3.5">
                <div class="text-[11px] text-pink-500">Số cung |E|</div>
                <div class="text-xl font-black font-mono text-pink-950 mt-1" x-text="analysis.edge_count ?? 0"></div>
            </div>
            <div class="app-card p-3.5">
                <div class="text-[11px] text-pink-500">Mật độ D</div>
                <div class="text-xl font-black font-mono text-pink-600 mt-1" x-text="analysis.density ?? 0"></div>
            </div>
            <div class="app-card p-3.5">
                <div class="text-[11px] text-pink-500">Trọng số âm</div>
                <div class="text-lg font-extrabold mt-1" :class="analysis.has_negative_weight ? 'text-rose-600' : 'text-emerald-600'"
                     x-text="analysis.has_negative_weight ? 'Có' : 'Không'"></div>
            </div>
            <div class="app-card p-3.5">
                <div class="text-[11px] text-pink-500">Đỉnh cô lập</div>
                <div class="text-sm font-bold font-mono text-pink-950 mt-1.5"
                     x-text="(analysis.isolated_vertices || []).length ? analysis.isolated_vertices.join(', ') : 'Không'"></div>
            </div>
            <div class="app-card p-3.5">
                <div class="text-[11px] text-pink-500">Hub lớn nhất</div>
                <div class="text-sm font-bold font-mono text-fuchsia-700 mt-1.5 truncate" x-text="analysis.biggest_hub || '—'"></div>
            </div>
        </div>

        <div class="app-card p-5">
            <h3 class="font-bold text-sm text-pink-950 mb-3">Bảng Bậc vào deg⁻(v), Bậc ra deg⁺(v) & Tổng bậc deg(v)</h3>
            <div class="border border-pink-100 rounded-xl overflow-hidden">
                <table class="w-full text-xs font-mono">
                    <thead class="bg-pink-50 text-pink-900 border-b border-pink-100">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Đỉnh v</th>
                            <th class="px-4 py-2.5 text-center">Bậc vào deg⁻(v)</th>
                            <th class="px-4 py-2.5 text-center">Bậc ra deg⁺(v)</th>
                            <th class="px-4 py-2.5 text-center">Tổng bậc deg(v)</th>
                            <th class="px-4 py-2.5 text-left">Độ kết nối</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-pink-50">
                        <template x-for="(d, code) in (analysis.degrees || {})" :key="code">
                            <tr class="hover:bg-pink-50/40">
                                <td class="px-4 py-2 font-bold text-pink-950" x-text="`${code} (${cityOf(code)})`"></td>
                                <td class="px-4 py-2 text-center" x-text="d.in"></td>
                                <td class="px-4 py-2 text-center" x-text="d.out"></td>
                                <td class="px-4 py-2 text-center font-bold text-pink-600" x-text="d.total"></td>
                                <td class="px-4 py-2 w-48">
                                    <div class="w-full h-2 rounded-full bg-pink-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-gradient-to-r from-pink-500 to-rose-400" :style="`width: ${Math.min(100, d.total * 8)}%`"></div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
