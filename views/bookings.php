<!-- =========================================================================
     TRANG 6: DANH SÁCH VÉ ĐÃ XUẤT & MODAL XÁC NHẬN ĐẶT VÉ
     File: views/bookings.php
     ========================================================================= -->
<div x-show="activeView === 'bookings'" x-cloak class="app-card p-5 space-y-4 fade-in">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-bold text-base text-pink-950">Lịch sử Xuất vé Hành trình</h2>
            <p class="text-xs text-slate-500">Minh họa ứng dụng thực tế sau khi thuật toán tìm được lộ trình tối ưu.</p>
        </div>
        <span class="px-3 py-1 rounded-full bg-pink-100 text-pink-700 font-mono text-xs font-bold" x-text="`${bookings.length} vé`"></span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3" x-show="bookings.length > 0">
        <template x-for="b in bookings" :key="b.id">
            <div class="border border-pink-100 rounded-xl p-4 hover:border-pink-300 hover:bg-pink-50/40 transition flex items-center justify-between gap-4">
                <div class="min-w-0 space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-black text-sm text-pink-600" x-text="b.pnr_code"></span>
                        <span class="px-2 py-0.5 rounded-md bg-pink-50 border border-pink-100 text-[10px] font-semibold text-pink-700" x-text="b.seat_class"></span>
                    </div>
                    <div class="font-semibold text-xs text-pink-950" x-text="`${b.passenger_name} • ${b.passengers_count} hành khách`"></div>
                    <div class="font-mono text-xs text-pink-700 truncate" x-text="b.route_path"></div>
                    <div class="text-[11px] text-slate-400" x-text="`${b.passenger_email} • ${b.booked_at}`"></div>
                </div>
                <div class="text-right font-mono shrink-0">
                    <div class="font-extrabold text-sm text-pink-700" x-text="fmtMoney(b.total_price)"></div>
                    <div class="text-xs text-slate-500" x-text="fmtHours(b.total_duration)"></div>
                </div>
            </div>
        </template>
    </div>

    <div x-show="bookings.length === 0" class="text-center text-pink-400 text-sm py-10 border border-dashed border-pink-200 rounded-xl">
        Chưa có vé nào được xuất. Hãy chạy mô phỏng tìm đường và bấm "Xuất vé thử nghiệm".
    </div>
</div>

<!-- MODAL XÁC NHẬN XUẤT VÉ -->
<div x-show="activeModal === 'checkout'" x-cloak
     class="fixed inset-0 z-[2000] bg-pink-950/45 backdrop-blur-xs flex items-center justify-center p-4"
     @keydown.escape.window="activeModal = null">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden border border-pink-100" @click.outside="activeModal = null">
        <div class="px-5 py-3.5 bg-gradient-to-r from-rose-400 to-pink-500 text-white flex items-center justify-between">
            <h3 class="font-bold text-sm">Xác nhận Xuất vé Hành trình</h3>
            <button @click="activeModal = null" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
        </div>
        <div class="p-5 space-y-3 text-sm">
            <div class="bg-pink-50 border border-pink-100 rounded-xl p-3 text-xs">
                <div class="font-mono font-bold text-pink-900" x-text="pathCodes.join(' → ')"></div>
                <div class="mt-1 text-pink-600" x-text="`${legs.length} chặng • ${fmtHours(totals.duration)}`"></div>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1 text-pink-900">Họ và tên hành khách *</label>
                <input type="text" x-model.trim="checkout.name" placeholder="NGUYEN VAN A"
                       class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1 text-pink-900">Email nhận vé *</label>
                <input type="email" x-model.trim="checkout.email" placeholder="sinhvien@example.com"
                       class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-pink-400/30 focus:border-pink-400 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold mb-1 text-pink-900">Hạng ghế</label>
                    <select x-model="checkout.seat_class" class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm bg-white">
                        <template x-for="s in SEAT_CLASSES" :key="s.value">
                            <option :value="s.value" x-text="`${s.label} (x${s.mult})`"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1 text-pink-900">Số khách</label>
                    <input type="number" min="1" max="9" x-model.number="checkout.passengers_count"
                           class="w-full border border-pink-200 rounded-xl px-3 py-2 text-sm font-mono">
                </div>
            </div>
            <div class="flex justify-between items-center border-t border-pink-100 pt-3">
                <span class="text-xs text-slate-500">Tổng thanh toán</span>
                <span class="text-xl font-black text-pink-600 font-mono" x-text="fmtMoney(bookingTotal)"></span>
            </div>
            <div class="flex gap-2 pt-1">
                <button @click="activeModal = null" class="flex-1 border border-pink-200 text-pink-700 rounded-xl py-2 font-semibold hover:bg-pink-50">Hủy</button>
                <button @click="confirmBooking()" :disabled="isBooking"
                        class="flex-1 bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 disabled:opacity-60 text-white font-bold rounded-xl py-2"
                        x-text="isBooking ? 'Đang xử lý...' : 'Xác nhận xuất vé'"></button>
            </div>
        </div>
    </div>
</div>
