<!-- =========================================================================
     TRANG 2: THÊM & QUẢN LÝ SÂN BAY (TẬP ĐỈNH V)
     File: views/airports.php
     ========================================================================= -->
<div x-show="activeView === 'airports'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-5 fade-in">

    <!-- CỘT TRÁI (5 CỘT): FORM THÊM SÂN BAY MỚI + CHỌN TỌA ĐỘ TRÊN BẢN ĐỒ -->
    <div class="lg:col-span-5 app-card p-5 space-y-4">
        <div>
            <h2 class="font-bold text-base text-pink-950">Thêm Sân bay Mới (Đỉnh v ∈ V)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Chọn nhanh sân bay mẫu bên dưới hoặc click trực tiếp lên bản đồ để lấy tọa độ.</p>
        </div>

        <!-- Gợi ý sân bay mẫu (1-click điền sẵn) -->
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-pink-400 mb-1.5">Điền nhanh sân bay mẫu</div>
            <div class="flex flex-wrap gap-1.5">
                <template x-for="p in PRESET_AIRPORTS" :key="p.code">
                    <button type="button" @click="fillAirportPreset(p)"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium border border-pink-200/80 bg-pink-50/50 hover:bg-pink-100 hover:text-pink-800 transition">
                        <span class="font-mono font-bold text-pink-700" x-text="p.code"></span>
                        <span class="text-slate-600" x-text="' · ' + p.city"></span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Các ô nhập liệu -->
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Mã IATA (3 chữ) *</label>
                <input type="text" maxlength="3" x-model.trim="vertexForm.code" placeholder="DAD"
                       class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm font-mono font-bold uppercase bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Tên sân bay *</label>
                <input type="text" x-model.trim="vertexForm.name" placeholder="Đà Nẵng Intl"
                       class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Thành phố *</label>
                <input type="text" x-model.trim="vertexForm.city" placeholder="Đà Nẵng"
                       class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Quốc gia *</label>
                <input type="text" x-model.trim="vertexForm.country" placeholder="Vietnam"
                       class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Vĩ độ (Lat) *</label>
                <input type="number" step="any" x-model.number="vertexForm.lat" @change="syncPickerFromInput()" placeholder="16.0439"
                       class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm font-mono bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-pink-900 mb-1">Kinh độ (Lng) *</label>
                <input type="number" step="any" x-model.number="vertexForm.lng" @change="syncPickerFromInput()" placeholder="108.1990"
                       class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm font-mono bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
            </div>
        </div>

        <!-- Bản đồ nhỏ chọn tọa độ bằng cú click -->
        <div>
            <div class="flex items-center justify-between text-[11px] mb-1">
                <span class="font-semibold text-pink-900">Chấm vị trí trên bản đồ</span>
                <span class="font-mono text-pink-500" x-text="(vertexForm.lat !== null && vertexForm.lng !== null) ? `${vertexForm.lat}, ${vertexForm.lng}` : 'Click vào bản đồ'"></span>
            </div>
            <div class="w-full h-[196px] rounded-xl border border-pink-200 overflow-hidden bg-pink-50/40">
                <div id="picker-map-container" class="w-full h-full"></div>
            </div>
        </div>

        <!-- Tùy chọn nối nhanh đường bay 2 chiều -->
        <div class="rounded-xl bg-pink-50/60 border border-pink-100 p-3 space-y-2.5">
            <label class="flex items-center gap-2 text-xs font-semibold text-pink-900 cursor-pointer">
                <input type="checkbox" x-model="vertexForm.auto_connect" class="rounded border-pink-300 text-pink-600 focus:ring-pink-400">
                <span>Tạo ngay đường bay kết nối 2 chiều (bỏ tick để tạo đỉnh cô lập)</span>
            </label>
            <div x-show="vertexForm.auto_connect" x-cloak class="grid grid-cols-3 gap-2 pt-1">
                <div>
                    <label class="block text-[10px] font-bold text-pink-700 mb-0.5">Nối tới đỉnh</label>
                    <select x-model="vertexForm.connect_to" class="w-full border border-pink-200 rounded-lg px-2 py-1.5 text-xs font-mono bg-white">
                        <template x-for="v in activeVertices" :key="'conn' + v.code">
                            <option :value="v.code" x-text="v.code"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-pink-700 mb-0.5">Giá vé ($)</label>
                    <input type="number" x-model.number="vertexForm.connect_price" class="w-full border border-pink-200 rounded-lg px-2 py-1.5 text-xs font-mono bg-white">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-pink-700 mb-0.5">Giờ bay (h)</label>
                    <input type="number" min="1" x-model.number="vertexForm.connect_duration" class="w-full border border-pink-200 rounded-lg px-2 py-1.5 text-xs font-mono bg-white">
                </div>
            </div>
        </div>

        <button @click="saveVertex()"
                class="w-full bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold py-2.5 rounded-xl text-sm shadow-sm shadow-pink-500/25 transition">
            + Thêm Sân bay vào Tập đỉnh V
        </button>
    </div>

    <!-- CỘT PHẢI (7 CỘT): DANH SÁCH CÁC SÂN BAY HIỆN CÓ -->
    <div class="lg:col-span-7 app-card p-5 flex flex-col">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="font-bold text-base text-pink-950">Danh sách Sân bay (Tập đỉnh V)</h2>
                <p class="text-xs text-slate-500">Tổng số: <b class="font-mono text-pink-700" x-text="activeVertices.length"></b> đỉnh trong đồ thị.</p>
            </div>
            <input type="text" x-model.trim="airportSearch" placeholder="Tìm mã IATA, thành phố..."
                   class="border border-pink-200 rounded-xl px-3 py-1.5 text-xs w-56 bg-pink-50/30 focus:bg-white focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
        </div>

        <div class="overflow-x-auto border border-pink-100 rounded-xl flex-1">
            <table class="w-full text-xs">
                <thead class="bg-pink-50/80 text-pink-900 border-b border-pink-100">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Mã IATA</th>
                        <th class="px-3 py-2.5 text-left">Sân bay & Địa điểm</th>
                        <th class="px-3 py-2.5 text-left">Tọa độ (Lat, Lng)</th>
                        <th class="px-3 py-2.5 text-center">Bậc (vào / ra)</th>
                        <th class="px-3 py-2.5 text-center">Trạng thái</th>
                        <th class="px-3 py-2.5 text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pink-50">
                    <template x-for="v in filteredAirports" :key="v.code">
                        <tr class="hover:bg-pink-50/40 transition">
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded-md bg-[#500724] text-white font-mono font-bold text-[11px]" x-text="v.code"></span>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-pink-950" x-text="v.name"></div>
                                <div class="text-[11px] text-slate-500" x-text="`${v.city}, ${v.country}`"></div>
                            </td>
                            <td class="px-3 py-2.5 font-mono text-[11px] text-slate-500" x-text="`${Number(v.lat).toFixed(2)}, ${Number(v.lng).toFixed(2)}`"></td>
                            <td class="px-3 py-2.5 text-center font-mono">
                                <span class="text-pink-900 font-semibold" x-text="`${degreeOf(v.code).in} / ${degreeOf(v.code).out}`"></span>
                            </td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                <span x-show="degreeOf(v.code).total === 0"
                                      class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">Cô lập</span>
                                <span x-show="degreeOf(v.code).total > 0"
                                      class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">Kết nối</span>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <button @click="deleteVertex(v)"
                                        class="text-rose-600 hover:bg-rose-50 px-2 py-1 rounded-lg font-semibold transition">
                                    Xóa
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
