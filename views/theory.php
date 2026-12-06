<!-- =========================================================================
     TRANG 5: CƠ SỞ LÝ THUYẾT ĐỒ THỊ & BẢN ĐỒ MÃ NGUỒN (PHỤC VỤ BẢO VỆ ĐỒ ÁN)
     File: views/theory.php
     ========================================================================= -->
<div x-show="activeView === 'theory'" x-cloak class="space-y-4 fade-in">

    <!-- 1. MÔ HÌNH HÓA BÀI TOÁN -->
    <section class="app-card p-5 space-y-3">
        <h2 class="font-bold text-base text-pink-950">1. Mô hình hóa Mạng Đường Bay thành Đồ thị G = (V, E, w)</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs leading-relaxed">
            <div class="p-4 rounded-xl bg-pink-50/50 border border-pink-100">
                <div class="font-bold text-pink-700 font-mono mb-1">Tập Đỉnh V (Vertices)</div>
                <p class="text-slate-600">Mỗi sân bay quốc tế là một đỉnh định danh bằng mã IATA 3 ký tự (SGN, HAN, JFK...), kèm tọa độ địa lý (lat, lng) để vẽ trên bản đồ.</p>
            </div>
            <div class="p-4 rounded-xl bg-pink-50/50 border border-pink-100">
                <div class="font-bold text-fuchsia-700 font-mono mb-1">Tập Cung E (Directed Edges)</div>
                <p class="text-slate-600">Mỗi chuyến bay thẳng một chiều từ u tới v là một cung có hướng (u, v). Bay khứ hồi gồm 2 cung ngược chiều (u → v) và (v → u).</p>
            </div>
            <div class="p-4 rounded-xl bg-pink-50/50 border border-pink-100">
                <div class="font-bold text-rose-700 font-mono mb-1">Hàm Trọng số w(u, v)</div>
                <p class="text-slate-600">Gán giá trị chi phí vé ($) hoặc thời gian bay (giờ). Công thức thư giãn cạnh cốt lõi: <code>d[u] + w(u, v) &lt; d[v]</code>.</p>
            </div>
        </div>
    </section>

    <!-- 2. BẢNG SO SÁNH CÁC THUẬT TOÁN ĐÃ CÀI ĐẶT -->
    <section class="app-card p-5 space-y-3">
        <h2 class="font-bold text-base text-pink-950">2. So sánh các Thuật toán Tìm đường trong Đồ án</h2>
        <div class="overflow-x-auto border border-pink-100 rounded-xl">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="bg-pink-50 text-pink-900 border-b border-pink-100">
                    <tr>
                        <th class="p-3">Thuật toán</th>
                        <th class="p-3">Chiến lược</th>
                        <th class="p-3">Độ phức tạp</th>
                        <th class="p-3">Trọng số âm</th>
                        <th class="p-3">Bài toán giải quyết</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50">
                    <tr>
                        <td class="p-3 font-bold text-pink-700">Dijkstra</td>
                        <td class="p-3">Tham lam (Greedy)</td>
                        <td class="p-3 font-mono">O(|V|² + |E|)</td>
                        <td class="p-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold">Không</span></td>
                        <td class="p-3 text-slate-600">Tìm đường đi ngắn nhất theo giá vé hoặc giờ bay khi mọi trọng số ≥ 0.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-fuchsia-700">Bellman-Ford</td>
                        <td class="p-3">Quy hoạch động</td>
                        <td class="p-3 font-mono">O(|V| · |E|)</td>
                        <td class="p-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Có</span></td>
                        <td class="p-3 text-slate-600">Hỗ trợ cung âm (khuyến mãi hoàn tiền) và phát hiện chu trình âm ở vòng lặp thứ |V|.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-purple-700">BFS (Chiều rộng)</td>
                        <td class="p-3">Hàng đợi FIFO</td>
                        <td class="p-3 font-mono">O(|V| + |E|)</td>
                        <td class="p-3 whitespace-nowrap"><span class="inline-block whitespace-nowrap px-2 py-0.5 rounded bg-pink-50 text-pink-700 font-semibold">Không trọng số</span></td>
                        <td class="p-3 text-slate-600">Kiểm tra tính liên thông (phát hiện đỉnh cô lập REY) và tìm hành trình ít chặng nhất.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-amber-700">Quá cảnh qua v'</td>
                        <td class="p-3">Chia để trị 2 chặng</td>
                        <td class="p-3 font-mono">2 × O(|V|² + |E|)</td>
                        <td class="p-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold">Không</span></td>
                        <td class="p-3 text-slate-600">Chạy Dijkstra 2 lần: d(s → v') + d(v' → t) rồi nối chuỗi đỉnh.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-emerald-700">Giới hạn ≤ K chặng</td>
                        <td class="p-3">Biến thể Bellman-Ford</td>
                        <td class="p-3 font-mono">O(K · |E|)</td>
                        <td class="p-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Có</span></td>
                        <td class="p-3 text-slate-600">Tìm lộ trình tối ưu sử dụng không quá K chuyến bay (sao chép mảng d sau mỗi vòng k).</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- 3. CẤU TRÚC MÃ NGUỒN ĐƠN GIẢN ĐỂ DỄ GIẢI THÍCH KHI BẢO VỆ -->
    <section class="app-card p-5 space-y-3">
        <h2 class="font-bold text-base text-pink-950">3. Sơ đồ Tổ chức Mã nguồn (Dễ tra cứu khi thuyết trình)</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 rounded-xl border border-pink-100 bg-pink-50/40">
                <div class="font-mono font-bold text-pink-900">includes/DijkstraCore.php</div>
                <p class="text-slate-600 mt-1">Chứa biểu diễn <b>Danh sách kề</b>, <b>Ma trận trọng số</b>, thuật toán <b>Dijkstra chuẩn</b> (3 bước: Khởi tạo → Vòng lặp Extract-Min & Thư giãn → Truy vết) và <b>Quá cảnh v'</b>.</p>
            </div>
            <div class="p-3.5 rounded-xl border border-pink-100 bg-pink-50/40">
                <div class="font-mono font-bold text-pink-900">includes/GraphAnalyzer.php</div>
                <p class="text-slate-600 mt-1">Chứa phân tích bậc đỉnh & mật độ D, kiểm tra liên thông & tìm ít chặng bằng <b>BFS</b>, thuật toán <b>Bellman-Ford</b> và <b>Giới hạn K chặng</b> kèm ghi bước.</p>
            </div>
            <div class="p-3.5 rounded-xl border border-pink-100 bg-pink-50/40">
                <div class="font-mono font-bold text-pink-900">includes/Database.php & api.php</div>
                <p class="text-slate-600 mt-1">Lưu đồ thị vào SQLite (bảng <code>vertices</code>, <code>edges</code>, <code>bookings</code>) và cung cấp các API JSON cho giao diện.</p>
            </div>
            <div class="p-3.5 rounded-xl border border-pink-100 bg-pink-50/40">
                <div class="font-mono font-bold text-pink-900">assets/app.js & assets/map-visualizer.js</div>
                <p class="text-slate-600 mt-1"><code>app.js</code> quản lý trạng thái, gọi API và điều khiển phát từng bước; <code>map-visualizer.js</code> vẽ đồ thị, cung cong Bezier và máy bay lên Leaflet.</p>
            </div>
        </div>
    </section>
</div>
