/**
 * BỘ ĐIỀU KHIỂN GIAO DIỆN FRONTEND — SKYGRAPH LAB (Alpine.js)
 * File: assets/app.js
 *
 * Cấu trúc rõ ràng thành 7 nhóm:
 *  1. Hằng số cấu hình (API, Mã giả động, Sân bay mẫu, Kịch bản Demo)
 *  2. Trạng thái ứng dụng (State)
 *  3. Các thuộc tính tính toán (Computed Getters)
 *  4. Điều hướng & Khởi tạo dữ liệu
 *  5. Chạy & Phát lại thuật toán từng bước (Playback)
 *  6. Quản lý Sân bay (Đỉnh V) & Đường bay (Cung E)
 *  7. Đặt vé & Hàm định dạng hiển thị
 */

// =============================================================================
// 1. HẰNG SỐ CẤU HÌNH
// =============================================================================
const API = {
    init:         'api.php?action=init_data',
    run:          'api.php?action=run_algorithm',
    addVertex:    'api.php?action=add_vertex',
    deleteVertex: 'api.php?action=delete_vertex',
    addEdge:      'api.php?action=add_edge',
    deleteEdge:   'api.php?action=delete_edge',
    book:         'api.php?action=book_ticket',
    resetDb:      'api.php?action=reset_db'
};

const VIEW_META = {
    simulator:      { title: 'Mô phỏng Thuật toán Tìm đường', subtitle: 'Quan sát từng bước hoạt động của Dijkstra, Bellman-Ford và BFS trên đồ thị G = (V, E, w)' },
    airports:       { title: 'Quản lý Sân bay (Tập đỉnh V)', subtitle: 'Thêm sân bay mới bằng tọa độ hoặc chấm trực tiếp trên bản đồ' },
    flights:        { title: 'Quản lý Đường bay (Tập cung E)', subtitle: 'Thêm cung có hướng 1 chiều / 2 chiều và hỗ trợ trọng số âm test Bellman-Ford' },
    representation: { title: 'Biểu diễn Đồ thị G = (V, E, w)', subtitle: 'Ma trận trọng số A[u][v], Danh sách kề Adj[u] và phân tích bậc đỉnh' },
    theory:         { title: 'Cơ sở Lý thuyết LTDT & Mã nguồn', subtitle: 'Tóm tắt thuật toán, độ phức tạp và cấu trúc tệp phục vụ bảo vệ đồ án' },
    bookings:       { title: 'Lịch sử Vé đã Xuất', subtitle: 'Ứng dụng thực tế lưu hành trình tìm được vào SQLite' }
};

const SEAT_CLASSES = [
    { value: 'Economy',  label: 'Phổ thông',  mult: 1 },
    { value: 'Business', label: 'Thương gia', mult: 2.5 },
    { value: 'First',    label: 'Hạng nhất',  mult: 4 }
];

// Danh sách sân bay mẫu điền nhanh 1-click khi thuyết trình
const PRESET_AIRPORTS = [
    { code: 'DAD', name: 'Đà Nẵng Intl',     city: 'Đà Nẵng',     country: 'Vietnam',  lat: 16.0439,  lng: 108.1990 },
    { code: 'PQC', name: 'Phú Quốc Intl',    city: 'Phú Quốc',    country: 'Vietnam',  lat: 10.1698,  lng: 103.9931 },
    { code: 'HKG', name: 'Chek Lap Kok',     city: 'Hong Kong',   country: 'China',    lat: 22.3080,  lng: 113.9185 },
    { code: 'DOH', name: 'Hamad Intl',       city: 'Doha',        country: 'Qatar',    lat: 25.2731,  lng: 51.6081  },
    { code: 'FRA', name: 'Frankfurt Intl',   city: 'Frankfurt',   country: 'Germany',  lat: 50.0379,  lng: 8.5622   },
    { code: 'LAX', name: 'Los Angeles Intl', city: 'Los Angeles', country: 'USA',      lat: 33.9416,  lng: -118.4085 }
];

// Kịch bản demo nhanh giúp minh họa rõ các tình huống LTDT
const DEMO_SCENARIOS = [
    { label: 'SGN → JFK (Dijkstra)',    source: 'SGN', target: 'JFK', criteria: 'weight',   mode: 'dijkstra' },
    { label: 'SGN → REY (Đỉnh cô lập)', source: 'SGN', target: 'REY', criteria: 'weight',   mode: 'dijkstra' },
    { label: 'SGN → JFK (BFS ít chặng)',source: 'SGN', target: 'JFK', criteria: 'weight',   mode: 'bfs' },
    { label: 'SGN → JFK (Qua NRT)',     source: 'SGN', target: 'JFK', criteria: 'weight',   mode: 'stopover', via: 'NRT' }
];

// Mã giả đồng bộ theo từng thuật toán đang chọn
const PSEUDOCODES = {
    dijkstra: {
        title: 'Dijkstra (Tham lam, w ≥ 0)',
        complexity: 'O(|V|² + |E|)',
        lines: [
            '1. ∀v ∈ V: d[v] ← ∞, prev[v] ← null; d[s] ← 0; S ← ∅',
            '2. While V \\ S ≠ ∅:',
            '3.   u ← argmin_{v ∉ S} d[v]   // Chọn đỉnh nhãn nhỏ nhất',
            '4.   S ← S ∪ {u}               // Cố định nhãn đỉnh u',
            '5.   For each (u, v) ∈ Adj[u] with v ∉ S:',
            '6.     If d[u] + w(u, v) < d[v]: d[v] ← d[u] + w; prev[v] ← u'
        ]
    },
    bellman_ford: {
        title: 'Bellman-Ford (Hỗ trợ cung âm)',
        complexity: 'O(|V| · |E|)',
        lines: [
            '1. ∀v ∈ V: d[v] ← ∞, prev[v] ← null; d[s] ← 0',
            '2. For k ← 1 to |V| - 1:        // Lặp |V|-1 vòng',
            '3.   For each edge (u, v) ∈ E:',
            '4.     If d[u] + w(u, v) < d[v]: d[v] ← d[u] + w; prev[v] ← u',
            '5.   If không có nhãn nào đổi → Break (dừng sớm)',
            '6. Kiểm tra vòng |V|: nếu còn cải thiện → Có CHU TRÌNH ÂM!'
        ]
    },
    bfs: {
        title: 'BFS — Tìm đường ít chặng nhất',
        complexity: 'O(|V| + |E|)',
        lines: [
            '1. ∀v ∈ V: d[v] ← ∞; d[s] ← 0; Q ← [s] (Hàng đợi FIFO)',
            '2. While Q ≠ ∅:',
            '3.   u ← Dequeue(Q); S ← S ∪ {u}',
            '4.   If u == t → Dừng (đã đạt số chặng nhỏ nhất)',
            '5.   For each (u, v) ∈ Adj[u]:',
            '6.     If d[v] == ∞: d[v] ← d[u] + 1; prev[v] ← u; Enqueue(Q, v)'
        ]
    },
    stopover: {
        title: "Dijkstra Quá cảnh bắt buộc qua đỉnh v'",
        complexity: '2 × O(|V|² + |E|)',
        lines: [
            "1. Chặng 1: P₁ ← Dijkstra(s → v')",
            "2. Chặng 2: P₂ ← Dijkstra(v' → t)",
            '3. Nếu P₁ hoặc P₂ không tồn tại → Vô nghiệm',
            "4. Ghép lộ trình: P* ← P₁ ∪ (P₂ \\ {v'})",
            "5. Tổng chi phí: Cost(P*) ← d(s, v') + d(v', t)"
        ]
    },
    max_stops: {
        title: 'Bellman-Ford Giới hạn tối đa K chặng',
        complexity: 'O(K · |E|)',
        lines: [
            '1. ∀v ∈ V: d[v] ← ∞; d[s] ← 0',
            '2. For k ← 1 to K:              // Mỗi vòng đi thêm đúng 1 cung',
            '3.   nextDist ← Copy(d)         // Giữ nguyên trạng thái vòng k-1',
            '4.   For each edge (u, v) ∈ E:',
            '5.     If d[u] + w(u, v) < nextDist[v]: nextDist[v] ← d[u] + w',
            '6.   d ← nextDist'
        ]
    }
};

// =============================================================================
// 2. HÀM KHỞI TẠO ỨNG DỤNG ALPINE.JS
// =============================================================================
function skyGraphApp() {
    return {
        // Hằng số đưa vào template HTML
        SEAT_CLASSES,
        PRESET_AIRPORTS,
        DEMO_SCENARIOS,

        // Điều hướng giao diện
        activeView: 'simulator',
        repTab: 'matrix',
        activeModal: null,
        isSidebarOpen: true,
        showBaseEdges: false,

        // Dữ liệu đồ thị lấy từ SQLite thông qua api.php
        vertices: [],
        edges: [],
        bookings: [],
        weightMatrix: {},
        adjList: {},
        analysis: {},

        // Tham số form mô phỏng thuật toán
        form: {
            source: 'SGN',
            target: 'JFK',
            criteria: 'weight',
            mode: 'dijkstra',
            via: 'NRT',
            max_flights: 2
        },

        // Trạng thái chạy & phát từng bước
        simResult: null,
        steps: [],
        currentStepIndex: 0,
        isPlaying: false,
        playTimer: null,
        playDelay: 800,
        isSearching: false,
        isBooking: false,

        // Bộ lọc tìm kiếm & Form CRUD
        airportSearch: '',
        edgeSearch: '',
        matrixCriteria: 'weight',
        checkout: { name: '', email: '', seat_class: 'Economy', passengers_count: 1 },
        flightForm: { flight_no: '', source: 'SGN', target: 'HAN', weight: 120, duration: 2, airline: '', bidirectional: true },
        vertexForm: {
            code: '', name: '', city: '', country: '',
            lat: null, lng: null,
            auto_connect: true, connect_to: 'SGN', connect_price: 120, connect_duration: 2, connect_airline: 'Vietnam Airlines'
        },

        // =====================================================================
        // 3. COMPUTED GETTERS (TỰ ĐỘNG CẬP NHẬT THEO TRẠNG THÁI)
        // =====================================================================
        get currentViewMeta() {
            return VIEW_META[this.activeView] || VIEW_META.simulator;
        },
        get activeVertices() {
            return this.vertices.filter(v => Number(v.is_active ?? 1) === 1);
        },
        get filteredAirports() {
            const q = this.airportSearch.toLowerCase();
            if (!q) return this.activeVertices;
            return this.activeVertices.filter(v =>
                `${v.code} ${v.name} ${v.city} ${v.country}`.toLowerCase().includes(q)
            );
        },
        get filteredEdges() {
            const q = this.edgeSearch.toLowerCase();
            if (!q) return this.edges;
            return this.edges.filter(e =>
                `${e.flight_no} ${e.source} ${e.target} ${e.airline}`.toLowerCase().includes(q)
            );
        },
        get currentStep() {
            return this.steps[this.currentStepIndex] || null;
        },
        get traceCodes() {
            return (this.simResult && this.simResult.vertices_list) || this.activeVertices.map(v => v.code);
        },
        get matrixCodes() {
            const keys = Object.keys(this.weightMatrix || {});
            return keys.length ? keys : this.activeVertices.map(v => v.code);
        },
        get hasPath() {
            return !!(this.simResult && this.simResult.found && (this.simResult.path || []).length > 0);
        },
        get pathCodes() {
            return this.hasPath ? this.simResult.path : [];
        },
        get legs() {
            if (!this.hasPath) return [];
            return (this.simResult.path_edges || []).map(e => ({
                from: e.from,
                to: e.to,
                flight_no: e.flight_no,
                airline: e.airline,
                price: Number(e.price) || 0,
                duration: Number(e.duration) || 0
            }));
        },
        get totals() {
            return {
                price: this.legs.reduce((sum, l) => sum + l.price, 0),
                duration: this.legs.reduce((sum, l) => sum + l.duration, 0)
            };
        },
        get seatMult() {
            const found = SEAT_CLASSES.find(x => x.value === this.checkout.seat_class);
            return found ? found.mult : 1;
        },
        get bookingTotal() {
            const pax = Math.max(1, Math.min(9, Number(this.checkout.passengers_count) || 1));
            return Math.round(this.totals.price * this.seatMult * pax * 100) / 100;
        },
        get activePseudocode() {
            const key = this.simResult?.mode || this.form.mode || 'dijkstra';
            return PSEUDOCODES[key] || PSEUDOCODES.dijkstra;
        },
        get statsData() {
            const s = this.simResult;
            const totalRelaxed = this.steps.reduce((acc, st) => acc + (st.relaxed_edges?.length || 0), 0);
            const totalUpdated = this.steps.reduce((acc, st) => acc + (st.relaxed_edges?.filter(r => r.status === 'updated').length || 0), 0);
            return {
                status: s ? (this.hasPath ? 'Tìm thấy' : 'Vô nghiệm') : 'Chờ chạy',
                steps: this.steps.length,
                visited: this.steps.length > 0 ? (this.steps[this.steps.length - 1].visited_set || []).length : 0,
                totalRelaxed,
                totalUpdated,
                totalIgnored: totalRelaxed - totalUpdated,
                execTime: s?.exec_time_ms ?? null,
                biggestHub: this.analysis.biggest_hub || '—'
            };
        },

        // =====================================================================
        // 4. KHỞI TẠO & ĐIỀU HƯỚNG CÁC TRANG
        // =====================================================================
        async initApp() {
            window.addEventListener('resize', () => {
                if (GraphMapVisualizer.map) GraphMapVisualizer.map.invalidateSize();
                if (GraphMapVisualizer.pickerMap) GraphMapVisualizer.pickerMap.invalidateSize();
            });

            this.$watch('isSidebarOpen', () => {
                setTimeout(() => {
                    if (GraphMapVisualizer.map) GraphMapVisualizer.map.invalidateSize();
                    if (GraphMapVisualizer.pickerMap) GraphMapVisualizer.pickerMap.invalidateSize();
                }, 260);
            });

            this.$nextTick(() => {
                GraphMapVisualizer.initMap('map-container');
            });
            await this.loadGraphData();
        },

        switchView(view) {
            if (this.activeView === 'simulator' && view !== 'simulator') {
                this.stopAutoPlay();
            }
            this.activeView = view;

            this.$nextTick(() => {
                if (view === 'simulator' && GraphMapVisualizer.map) {
                    setTimeout(() => GraphMapVisualizer.map.invalidateSize(), 100);
                }
                if (view === 'airports') {
                    setTimeout(() => {
                        GraphMapVisualizer.initPickerMap('picker-map-container', (lat, lng) => {
                            this.vertexForm.lat = lat;
                            this.vertexForm.lng = lng;
                        });
                    }, 120);
                }
            });
        },

        async loadGraphData() {
            try {
                const res = await fetch(API.init);
                const data = await res.json();
                if (data.status !== 'success') throw new Error(data.message || 'Lỗi tải dữ liệu');

                this.vertices     = data.vertices || [];
                this.edges        = data.edges || [];
                this.bookings     = data.bookings || [];
                this.weightMatrix = data.weight_matrix || {};
                this.adjList      = data.adj_list || {};
                this.analysis     = data.analysis || {};

                GraphMapVisualizer.setShowBaseEdges(this.showBaseEdges);
                GraphMapVisualizer.renderBaseGraph(this.vertices, this.edges, this.form.criteria);
                this.syncSelects();
            } catch (err) {
                Swal.fire('Lỗi tải dữ liệu', err.message, 'error');
            }
        },

        syncSelects() {
            const codes = this.activeVertices.map(v => v.code);
            if (!codes.length) return;
            if (!codes.includes(this.form.source))       this.form.source = codes[0];
            if (!codes.includes(this.form.target))       this.form.target = codes[1] || codes[0];
            if (!codes.includes(this.form.via))          this.form.via = codes[2] || codes[0];
            if (!codes.includes(this.flightForm.source)) this.flightForm.source = codes[0];
            if (!codes.includes(this.flightForm.target)) this.flightForm.target = codes[1] || codes[0];
            if (!codes.includes(this.vertexForm.connect_to)) this.vertexForm.connect_to = codes[0];
        },

        // =====================================================================
        // 5. CHẠY THUẬT TOÁN & ĐIỀU KHIỂN PHÁT TỪNG BƯỚC
        // =====================================================================
        swapEndpoints() {
            const tmp = this.form.source;
            this.form.source = this.form.target;
            this.form.target = tmp;
            this.resetSimulation();
        },

        toggleBaseEdges() {
            GraphMapVisualizer.setShowBaseEdges(this.showBaseEdges);
        },

        applyDemoScenario(sc) {
            this.form.source   = sc.source;
            this.form.target   = sc.target;
            this.form.criteria = sc.criteria;
            this.form.mode     = sc.mode;
            if (sc.via) this.form.via = sc.via;
            this.runSimulation();
        },

        resetSimulation() {
            this.stopAutoPlay();
            this.simResult = null;
            this.steps = [];
            this.currentStepIndex = 0;
            GraphMapVisualizer.renderBaseGraph(this.vertices, this.edges, this.form.criteria);
        },

        async runSimulation() {
            this.stopAutoPlay();
            if (this.form.source === this.form.target) {
                return Swal.fire('Lưu ý', 'Đỉnh xuất phát (s) và đỉnh đích (t) phải khác nhau.', 'warning');
            }

            this.isSearching = true;
            try {
                const res = await fetch(API.run, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(this.form)
                });
                const json = await res.json();
                if (json.status === 'error') {
                    return Swal.fire('Không thể thực thi', json.message, 'error');
                }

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
                Swal.fire('Lỗi kết nối', err.message, 'error');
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

        /** Làm nổi bật dòng mã giả tương ứng với bước mô phỏng hiện tại */
        isPseudoLineActive(lineIdx) {
            if (!this.steps.length) return false;
            if (this.currentStepIndex === 0) return lineIdx === 0;
            const hasRelaxed = (this.currentStep?.relaxed_edges || []).length > 0;
            const isLast = this.currentStepIndex === this.steps.length - 1;
            const mode = this.simResult?.mode || this.form.mode;

            if (mode === 'bellman_ford') {
                return isLast ? (lineIdx === 4 || lineIdx === 5) : (lineIdx === 2 || lineIdx === 3);
            }
            if (mode === 'max_stops') {
                return hasRelaxed ? (lineIdx === 3 || lineIdx === 4) : (lineIdx === 1 || lineIdx === 5);
            }
            if (mode === 'stopover') {
                const exp = this.currentStep?.explanation || '';
                if (exp.includes('Chặng 1')) return lineIdx === 0;
                if (exp.includes('Chặng 2')) return isLast ? (lineIdx === 3 || lineIdx === 4) : lineIdx === 1;
                return false;
            }
            // Dijkstra & BFS
            return hasRelaxed ? (lineIdx === 4 || lineIdx === 5) : (lineIdx === 2 || lineIdx === 3);
        },

        // =====================================================================
        // 6. QUẢN LÝ SÂN BAY (ĐỈNH V) & ĐƯỜNG BAY (CUNG E)
        // =====================================================================
        fillAirportPreset(p) {
            this.vertexForm.code    = p.code;
            this.vertexForm.name    = p.name;
            this.vertexForm.city    = p.city;
            this.vertexForm.country = p.country;
            this.vertexForm.lat     = p.lat;
            this.vertexForm.lng     = p.lng;
            GraphMapVisualizer.setPickerMarker(p.lat, p.lng, true);
        },

        syncPickerFromInput() {
            const lat = Number(this.vertexForm.lat);
            const lng = Number(this.vertexForm.lng);
            if (!isNaN(lat) && !isNaN(lng)) {
                GraphMapVisualizer.setPickerMarker(lat, lng, true);
            }
        },

        degreeOf(code) {
            return (this.analysis.degrees && this.analysis.degrees[code]) || { in: 0, out: 0, total: 0 };
        },

        async saveVertex() {
            const v = this.vertexForm;
            const code = (v.code || '').toUpperCase();
            if (!/^[A-Z]{3}$/.test(code) || !v.name || !v.city || !v.country || v.lat === null || v.lng === null || isNaN(v.lat) || isNaN(v.lng)) {
                return Swal.fire('Thiếu thông tin', 'Vui lòng nhập mã IATA 3 chữ cái, tên, thành phố, quốc gia và tọa độ (Lat, Lng).', 'warning');
            }

            const payload = {
                code,
                name: v.name,
                city: v.city,
                country: v.country,
                lat: Number(v.lat),
                lng: Number(v.lng)
            };
            if (v.auto_connect && v.connect_to) {
                payload.connect_to       = v.connect_to;
                payload.connect_price    = Number(v.connect_price) || 120;
                payload.connect_duration = Math.max(1, Number(v.connect_duration) || 2);
                payload.connect_airline  = v.connect_airline || 'SkyGraph Air';
            }

            const ok = await this.postAndReload(API.addVertex, payload, `Đã thêm sân bay ${code} vào Tập đỉnh V.`);
            if (ok) {
                this.vertexForm.code = '';
                this.vertexForm.name = '';
                this.vertexForm.city = '';
                this.vertexForm.country = '';
                this.vertexForm.lat = null;
                this.vertexForm.lng = null;
            }
        },

        async deleteVertex(v) {
            const res = await Swal.fire({
                title: `Xóa sân bay ${v.code}?`,
                text: `Sẽ xóa đỉnh ${v.code} (${v.city}) và toàn bộ đường bay liên kết với sân bay này.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Xóa sân bay',
                cancelButtonText: 'Hủy'
            });
            if (!res.isConfirmed) return;
            await this.postAndReload(API.deleteVertex, { code: v.code }, `Đã xóa sân bay ${v.code}.`);
        },

        async saveFlight() {
            const f = this.flightForm;
            if (!f.flight_no || !f.airline || !f.source || !f.target || f.source === f.target) {
                return Swal.fire('Thiếu thông tin', 'Vui lòng nhập số hiệu, hãng bay và chọn 2 sân bay khác nhau.', 'warning');
            }
            if (!f.weight || !(f.duration > 0)) {
                return Swal.fire('Giá trị không hợp lệ', 'Giá vé phải khác 0 và thời gian bay phải > 0.', 'warning');
            }
            const ok = await this.postAndReload(API.addEdge, {
                flight_no: f.flight_no.toUpperCase(),
                source: f.source,
                target: f.target,
                weight: Number(f.weight),
                duration: Math.round(Number(f.duration)),
                airline: f.airline,
                bidirectional: !!f.bidirectional
            }, 'Đã thêm đường bay mới vào Tập cung E.');

            if (ok) {
                this.flightForm.flight_no = '';
                this.flightForm.airline = '';
            }
        },

        async deleteFlight(e) {
            const res = await Swal.fire({
                title: 'Xóa đường bay này?',
                text: `${e.flight_no}: ${e.source} → ${e.target} ($${e.weight})`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Xóa',
                cancelButtonText: 'Hủy'
            });
            if (!res.isConfirmed) return;
            await this.postAndReload(API.deleteEdge, { id: Number(e.id) }, 'Đã xóa đường bay.');
        },

        async resetDatabase() {
            const res = await Swal.fire({
                title: 'Khôi phục đồ thị mặc định?',
                text: 'Đưa dữ liệu về 12 sân bay (gồm REY cô lập) và 56 cung 2 chiều ban đầu.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Khôi phục',
                cancelButtonText: 'Hủy'
            });
            if (!res.isConfirmed) return;
            await this.postAndReload(API.resetDb, {}, 'Đã khôi phục đồ thị mặc định.');
        },

        async postAndReload(url, payload, fallbackMsg) {
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const json = await res.json();
                if (json.status === 'error') {
                    Swal.fire('Lỗi', json.message, 'error');
                    return false;
                }
                this.resetSimulation();
                await this.loadGraphData();
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: json.message || fallbackMsg,
                    showConfirmButton: false,
                    timer: 2600,
                    timerProgressBar: true
                });
                return true;
            } catch (err) {
                Swal.fire('Lỗi', err.message, 'error');
                return false;
            }
        },

        // =====================================================================
        // 7. ĐẶT VÉ & CÁC HÀM ĐỊNH DẠNG HIỂN THỊ
        // =====================================================================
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
                        route_path: this.pathCodes.join(' → '),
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
                    title: 'Xuất vé thành công!',
                    html: `Mã đặt chỗ PNR: <b style="font-family:monospace;font-size:1.25rem;color:#db2777">${json.pnr_code}</b>`
                });
            } catch (err) {
                Swal.fire('Lỗi', err.message, 'error');
            } finally {
                this.isBooking = false;
            }
        },

        // Các hàm định dạng gọn nhẹ cho Trace Table và Ma trận trọng số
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

        cellText(st, code) {
            const l = st.labels && st.labels[code];
            if (!l) return '';
            if (this.isInf(l.dist)) return '∞';
            const p = (l.prev === '-' || !l.prev) ? '–' : l.prev;
            return `${this.fmtNum(l.dist)}/${p}`;
        },
        cellClass(st, code) {
            const l = st.labels && st.labels[code];
            if (!l) return '';
            if (l.is_u) return 'bg-amber-100 text-amber-900 font-bold';
            if (l.closed) return 'bg-purple-50 text-purple-800 font-semibold';
            if (this.isInf(l.dist)) return 'text-pink-200';
            return 'text-slate-700';
        },

        matrixValue(u, v) {
            if (u === v) return 0;
            if (this.matrixCriteria === 'weight') {
                return this.weightMatrix[u] ? this.weightMatrix[u][v] : '∞';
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
            if (u === v) return 'bg-pink-50/70 text-pink-300';
            const p = this.pathCodes;
            for (let i = 0; i < p.length - 1; i++) {
                if (p[i] === u && p[i + 1] === v) return 'bg-pink-200/80 text-pink-950 font-bold';
            }
            const val = this.matrixValue(u, v);
            if (!this.isInf(val) && Number(val) < 0) return 'bg-rose-100 text-rose-700 font-bold';
            return this.isInf(val) ? 'text-pink-200' : 'text-slate-700';
        }
    };
}
