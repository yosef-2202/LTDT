<?php
/**
 * SKYGRAPH LAB — TRỰC QUAN HÓA LÝ THUYẾT ĐỒ THỊ & THUẬT TOÁN TÌM ĐƯỜNG
 * File: index.php
 *
 * Kiến trúc gọn gàng, chia nhỏ từng màn hình vào thư mục views/:
 *  - views/simulator.php       : Mô phỏng từng bước (Bản đồ + Trace + Mã giả)
 *  - views/airports.php        : Thêm & quản lý Sân bay (Tập đỉnh V)
 *  - views/flights.php         : Thêm & quản lý Đường bay (Tập cung E)
 *  - views/representation.php  : Ma trận trọng số, Danh sách kề & Bậc đỉnh
 *  - views/theory.php          : Cơ sở Lý thuyết LTDT & Bản đồ mã nguồn
 *  - views/bookings.php        : Danh sách vé & Modal xuất vé
 */
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkyGraph Lab — Trực Quan Hóa Lý Thuyết Đồ Thị</title>

    <!-- Fonts hiện đại: Plus Jakarta Sans (UI) & JetBrains Mono (Số liệu / Mã giả) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Thư viện CDN nhẹ, không cần build tool -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- CSS riêng của ứng dụng -->
    <link rel="stylesheet" href="assets/style.css" />
    <link rel="stylesheet" href="assets/map-visualizer.css" />
</head>
<body class="min-h-screen flex text-slate-800" x-data="skyGraphApp()" x-init="initApp()">

    <!-- ═══════════════════════════════════════════════════════════════
         SIDEBAR ĐIỀU HƯỚNG BÊN TRÁI (DESKTOP)
         ═══════════════════════════════════════════════════════════════ -->
    <aside x-show="isSidebarOpen" x-transition.opacity.duration.200ms
           class="hidden lg:flex flex-col w-64 bg-white/95 border-r border-pink-100 h-screen sticky top-0 shrink-0 z-[1000] shadow-xs">

        <!-- Logo dự án -->
        <div class="px-5 h-16 border-b border-pink-100/80 flex items-center gap-3 bg-gradient-to-r from-pink-50/50 to-white">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-pink-500 to-rose-500 text-white flex items-center justify-center shadow-sm shadow-pink-500/30 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <circle cx="5" cy="18" r="2.5"/><circle cx="19" cy="6" r="2.5"/><circle cx="19" cy="18" r="2.5"/>
                    <path stroke-linecap="round" d="M7.2 16.6 16.8 7.4M7.5 18h9M19 8.5v7"/>
                </svg>
            </div>
            <div class="min-w-0">
                <div class="font-extrabold text-pink-950 text-sm tracking-tight leading-tight">SkyGraph Lab</div>
                <div class="text-[11px] text-pink-500 font-mono">Đồ án LTDT • G=(V,E,w)</div>
            </div>
        </div>

        <!-- Menu điều hướng -->
        <div class="flex-1 overflow-y-auto custom-scroll p-3.5 space-y-5">
            <!-- Nhóm 1: Thuật toán -->
            <div>
                <div class="text-[10px] font-bold text-pink-400 uppercase tracking-wider px-3 mb-1.5">Thuật toán LTDT</div>
                <nav class="space-y-1">
                    <button @click="switchView('simulator')"
                            :class="activeView === 'simulator' ? 'bg-pink-50 text-pink-700 font-semibold border-pink-200' : 'text-slate-600 hover:bg-pink-50/50 hover:text-pink-700 border-transparent'"
                            class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] border transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                        <span>Mô phỏng Tìm đường</span>
                    </button>

                    <button @click="switchView('representation')"
                            :class="activeView === 'representation' ? 'bg-pink-50 text-pink-700 font-semibold border-pink-200' : 'text-slate-600 hover:bg-pink-50/50 hover:text-pink-700 border-transparent'"
                            class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] border transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                        <span>Biểu diễn Đồ thị</span>
                    </button>

                    <button @click="switchView('theory')"
                            :class="activeView === 'theory' ? 'bg-pink-50 text-pink-700 font-semibold border-pink-200' : 'text-slate-600 hover:bg-pink-50/50 hover:text-pink-700 border-transparent'"
                            class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-[13px] border transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                        <span>Lý thuyết & Mã nguồn</span>
                    </button>
                </nav>
            </div>

            <!-- Nhóm 2: Quản lý dữ liệu Đồ thị -->
            <div>
                <div class="text-[10px] font-bold text-pink-400 uppercase tracking-wider px-3 mb-1.5">Dữ liệu Đồ thị</div>
                <nav class="space-y-1">
                    <button @click="switchView('airports')"
                            :class="activeView === 'airports' ? 'bg-pink-50 text-pink-700 font-semibold border-pink-200' : 'text-slate-600 hover:bg-pink-50/50 hover:text-pink-700 border-transparent'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] border transition">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Thêm Sân bay (V)</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-pink-100/80 text-pink-700" x-text="activeVertices.length"></span>
                    </button>

                    <button @click="switchView('flights')"
                            :class="activeView === 'flights' ? 'bg-pink-50 text-pink-700 font-semibold border-pink-200' : 'text-slate-600 hover:bg-pink-50/50 hover:text-pink-700 border-transparent'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] border transition">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                            <span>Đường bay (E)</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-pink-100/80 text-pink-700" x-text="edges.length"></span>
                    </button>

                    <button @click="switchView('bookings')"
                            :class="activeView === 'bookings' ? 'bg-pink-50 text-pink-700 font-semibold border-pink-200' : 'text-slate-600 hover:bg-pink-50/50 hover:text-pink-700 border-transparent'"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[13px] border transition">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                            </svg>
                            <span>Vé đã xuất</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-pink-100/80 text-pink-700" x-text="bookings.length"></span>
                    </button>
                </nav>
            </div>
        </div>

        <!-- Tóm tắt Đồ thị ở chân Sidebar -->
        <div class="p-3.5 border-t border-pink-100 bg-pink-50/40 space-y-2.5">
            <div class="grid grid-cols-3 gap-1.5 text-center font-mono">
                <div class="bg-white border border-pink-100 rounded-lg py-1.5">
                    <div class="text-[10px] text-pink-400">|V|</div>
                    <div class="text-xs font-bold text-pink-950" x-text="analysis.vertex_count ?? 0"></div>
                </div>
                <div class="bg-white border border-pink-100 rounded-lg py-1.5">
                    <div class="text-[10px] text-pink-400">|E|</div>
                    <div class="text-xs font-bold text-pink-950" x-text="analysis.edge_count ?? 0"></div>
                </div>
                <div class="bg-white border border-pink-100 rounded-lg py-1.5">
                    <div class="text-[10px] text-pink-400">D</div>
                    <div class="text-xs font-bold text-pink-600" x-text="analysis.density ?? 0"></div>
                </div>
            </div>
            <button @click="resetDatabase()"
                    class="w-full py-1.5 px-2.5 rounded-lg text-[11px] font-semibold text-pink-700 hover:text-rose-700 hover:bg-pink-100/70 border border-pink-200/80 transition">
                Khôi phục đồ thị mặc định
            </button>
        </div>
    </aside>

    <!-- ═══════════════════════════════════════════════════════════════
         KHUNG NỘI DUNG CHÍNH BÊN PHẢI
         ═══════════════════════════════════════════════════════════════ -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen pb-20 lg:pb-6">

        <!-- TOP HEADER — tông hồng pastel hiện đại -->
        <header class="bg-gradient-to-r from-rose-400 via-pink-400 to-rose-400 text-white border-b border-pink-300 sticky top-0 z-[900] shadow-xs">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="isSidebarOpen = !isSidebarOpen" title="Thu gọn / Mở Sidebar"
                            class="hidden lg:flex p-2 rounded-lg text-white/90 hover:text-white hover:bg-white/20 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <!-- Logo thu gọn trên Mobile -->
                    <div class="lg:hidden w-8 h-8 rounded-lg bg-white/25 text-white flex items-center justify-center font-black text-sm shrink-0">
                        G
                    </div>

                    <div class="min-w-0">
                        <h1 class="font-bold text-white text-sm sm:text-base truncate" x-text="currentViewMeta.title"></h1>
                        <p class="text-[11px] text-pink-50/95 hidden sm:block truncate" x-text="currentViewMeta.subtitle"></p>
                    </div>
                </div>

                <!-- Các nút thao tác nhanh bên phải Header -->
                <div class="flex items-center gap-2">
                    <span x-show="analysis.has_negative_weight" x-cloak
                          class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-950/35 text-white border border-white/25 text-[11px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-300"></span>
                        Có cung trọng số âm
                    </span>

                    <button @click="switchView('airports')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs"
                            :class="activeView === 'airports' ? 'bg-rose-950 text-white' : 'bg-white text-pink-600 hover:bg-pink-50'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Thêm Sân bay</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- NỘI DUNG TỪNG TRANG CON (INCLUDE TỪ THƯ MỤC views/) -->
        <main class="max-w-[1440px] w-full mx-auto px-4 sm:px-6 pt-5 flex-1">
            <?php require __DIR__ . '/views/simulator.php'; ?>
            <?php require __DIR__ . '/views/airports.php'; ?>
            <?php require __DIR__ . '/views/flights.php'; ?>
            <?php require __DIR__ . '/views/representation.php'; ?>
            <?php require __DIR__ . '/views/theory.php'; ?>
            <?php require __DIR__ . '/views/bookings.php'; ?>
        </main>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════
         THANH ĐIỀU HƯỚNG DƯỚI CÙNG CHO MOBILE
         ═══════════════════════════════════════════════════════════════ -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-[950] bg-white border-t border-pink-100 grid grid-cols-5 text-[10px] font-semibold">
        <button @click="switchView('simulator')" :class="activeView === 'simulator' ? 'text-pink-600 bg-pink-50' : 'text-slate-500'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>Mô phỏng</span>
        </button>
        <button @click="switchView('airports')" :class="activeView === 'airports' ? 'text-pink-600 bg-pink-50' : 'text-slate-500'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>Sân bay</span>
        </button>
        <button @click="switchView('flights')" :class="activeView === 'flights' ? 'text-pink-600 bg-pink-50' : 'text-slate-500'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>Đường bay</span>
        </button>
        <button @click="switchView('representation')" :class="activeView === 'representation' ? 'text-pink-600 bg-pink-50' : 'text-slate-500'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>Ma trận</span>
        </button>
        <button @click="switchView('theory')" :class="activeView === 'theory' ? 'text-pink-600 bg-pink-50' : 'text-slate-500'" class="py-2.5 flex flex-col items-center gap-0.5">
            <span>Lý thuyết</span>
        </button>
    </nav>

    <!-- Scripts tách riêng cho dễ đọc và dễ giải thích -->
    <script src="assets/map-visualizer.js"></script>
    <script src="assets/app.js"></script>
</body>
</html>
