<?php
/**
 * QUẢN LÝ CƠ SỞ DỮ LIỆU SQLITE — SKYGRAPH LAB
 * File: includes/Database.php
 *
 * Nhiệm vụ:
 *  - Lưu trữ Tập đỉnh V (bảng vertices: các sân bay)
 *  - Lưu trữ Tập cung E (bảng edges: các chuyến bay có hướng u -> v)
 *  - Lưu trữ Lịch sử đặt vé (bảng bookings)
 *  - Khởi tạo dữ liệu đồ thị mẫu (12 sân bay, 56 cung 2 chiều, REY cô lập)
 */
class Database {
    private PDO $pdo;

    /** Phiên bản dữ liệu mẫu — tăng lên khi muốn cập nhật seed mặc định */
    private const DATA_VERSION = 3;

    public function __construct() {
        $dbPath = __DIR__ . '/flights.sqlite';
        $isNew = !file_exists($dbPath);

        $this->pdo = new PDO('sqlite:' . $dbPath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->initTables();
        $this->migrateSchema();

        // Nạp dữ liệu mẫu nếu CSDL mới tạo hoặc chưa có đỉnh nào
        if ($isNew || $this->getVertexCount() === 0 || $this->isDataOutdated()) {
            $this->seedDefaultGraph();
        }
    }

    /** Tạo các bảng CSDL nếu chưa tồn tại */
    private function initTables(): void {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS vertices (
                code TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                city TEXT NOT NULL,
                country TEXT NOT NULL,
                lat REAL NOT NULL,
                lng REAL NOT NULL,
                is_active INTEGER DEFAULT 1
            );

            CREATE TABLE IF NOT EXISTS edges (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                flight_no TEXT NOT NULL DEFAULT 'SG-101',
                source TEXT NOT NULL,
                target TEXT NOT NULL,
                weight REAL NOT NULL,
                duration INTEGER NOT NULL,
                airline TEXT NOT NULL,
                is_active INTEGER DEFAULT 1,
                FOREIGN KEY (source) REFERENCES vertices(code),
                FOREIGN KEY (target) REFERENCES vertices(code)
            );

            CREATE TABLE IF NOT EXISTS bookings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                pnr_code TEXT NOT NULL,
                passenger_name TEXT NOT NULL,
                passenger_email TEXT NOT NULL,
                seat_class TEXT NOT NULL,
                passengers_count INTEGER NOT NULL DEFAULT 1,
                source TEXT NOT NULL,
                target TEXT NOT NULL,
                route_path TEXT NOT NULL,
                total_price REAL NOT NULL,
                total_duration INTEGER NOT NULL,
                booked_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS meta (
                key TEXT PRIMARY KEY,
                value TEXT
            );
        ");
    }

    /** Bổ sung cột flight_no nếu đang mở file sqlite phiên bản cũ */
    private function migrateSchema(): void {
        $cols = $this->pdo->query("PRAGMA table_info(edges)")->fetchAll();
        $hasFlightNo = false;
        foreach ($cols as $col) {
            if ($col['name'] === 'flight_no') {
                $hasFlightNo = true;
                break;
            }
        }
        if (!$hasFlightNo) {
            $this->pdo->exec("ALTER TABLE edges ADD COLUMN flight_no TEXT NOT NULL DEFAULT 'SG-101'");
            $this->pdo->exec("UPDATE edges SET flight_no = 'SG-' || (100 + id)");
        }
    }

    private function getVertexCount(): int {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM vertices")->fetchColumn();
    }

    /** Kiểm tra xem CSDL cũ có bị thiếu cung chiều về hay không */
    private function isDataOutdated(): bool {
        try {
            $stmt = $this->pdo->prepare("SELECT value FROM meta WHERE key = 'data_version'");
            $stmt->execute();
            $ver = $stmt->fetchColumn();
            if ($ver !== false && (int)$ver >= 2) {
                return false;
            }
        } catch (Exception $e) {
            // Bỏ qua và kiểm tra theo số cung
        }

        $edgeCount = (int)$this->pdo->query("SELECT COUNT(*) FROM edges")->fetchColumn();
        if ($edgeCount < 50) {
            return true;
        }

        $hasFromJfk = (int)$this->pdo->query("SELECT COUNT(*) FROM edges WHERE source = 'JFK'")->fetchColumn();
        $hasToSgn   = (int)$this->pdo->query("SELECT COUNT(*) FROM edges WHERE target = 'SGN'")->fetchColumn();

        return ($hasFromJfk === 0 || $hasToSgn === 0);
    }

    /**
     * Khôi phục đồ thị mặc định:
     * - 12 đỉnh sân bay (11 sân bay kết nối + REY cô lập để minh họa BFS không liên thông)
     * - 56 cung có hướng (28 cặp đường bay khứ hồi)
     */
    public function seedDefaultGraph(): void {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec("DELETE FROM edges; DELETE FROM vertices;");

            $vertices = [
                ['SGN', 'Tân Sơn Nhất',      'TP. Hồ Chí Minh', 'Vietnam',     10.8188,  106.6519, 1],
                ['HAN', 'Nội Bài',            'Hà Nội',          'Vietnam',     21.2212,  105.8072, 1],
                ['BKK', 'Suvarnabhumi',       'Bangkok',         'Thailand',    13.6900,  100.7501, 1],
                ['SIN', 'Changi',             'Singapore',       'Singapore',    1.3644,  103.9915, 1],
                ['NRT', 'Narita',             'Tokyo',           'Japan',       35.7720,  140.3929, 1],
                ['ICN', 'Incheon',            'Seoul',           'South Korea', 37.4602,  126.4407, 1],
                ['DXB', 'Dubai Intl',         'Dubai',           'UAE',         25.2532,   55.3657, 1],
                ['CDG', 'Charles de Gaulle',  'Paris',           'France',      49.0097,    2.5479, 1],
                ['LHR', 'Heathrow',           'London',          'UK',          51.4700,   -0.4543, 1],
                ['JFK', 'John F. Kennedy',    'New York',        'USA',         40.6413,  -73.7781, 1],
                ['SYD', 'Kingsford Smith',    'Sydney',          'Australia',  -33.9399,  151.1753, 1],
                ['REY', 'Keflavik (Cô lập)',  'Reykjavik',       'Iceland',     63.9850,  -22.6056, 1],
            ];
            $stmtV = $this->pdo->prepare("INSERT INTO vertices VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($vertices as $v) {
                $stmtV->execute($v);
            }

            $edges = [
                // SGN ⇄ HAN, BKK, SIN, ICN, NRT
                ['VN-210', 'SGN', 'HAN',  85,  2, 'Vietnam Airlines'],
                ['VN-211', 'HAN', 'SGN',  85,  2, 'Vietnam Airlines'],
                ['TG-551', 'SGN', 'BKK',  95,  2, 'Thai Airways'],
                ['TG-550', 'BKK', 'SGN', 100,  2, 'Thai Airways'],
                ['SQ-177', 'SGN', 'SIN', 110,  2, 'Singapore Airlines'],
                ['SQ-178', 'SIN', 'SGN', 115,  2, 'Singapore Airlines'],
                ['KE-684', 'SGN', 'ICN', 320,  5, 'Korean Air'],
                ['KE-685', 'ICN', 'SGN', 330,  5, 'Korean Air'],
                ['JL-070', 'SGN', 'NRT', 340,  6, 'Japan Airlines'],
                ['JL-071', 'NRT', 'SGN', 350,  6, 'Japan Airlines'],

                // HAN ⇄ BKK, ICN, NRT, CDG
                ['VN-611', 'HAN', 'BKK',  90,  2, 'Vietnam Airlines'],
                ['VN-610', 'BKK', 'HAN',  95,  2, 'Vietnam Airlines'],
                ['OZ-734', 'HAN', 'ICN', 290,  4, 'Asiana Airlines'],
                ['OZ-735', 'ICN', 'HAN', 300,  4, 'Asiana Airlines'],
                ['NH-898', 'HAN', 'NRT', 310,  5, 'ANA'],
                ['NH-899', 'NRT', 'HAN', 320,  5, 'ANA'],
                ['AF-253', 'HAN', 'CDG', 720, 12, 'Air France'],
                ['AF-252', 'CDG', 'HAN', 730, 12, 'Air France'],

                // BKK ⇄ DXB, ICN, LHR
                ['EK-385', 'BKK', 'DXB', 420,  6, 'Emirates'],
                ['EK-384', 'DXB', 'BKK', 430,  6, 'Emirates'],
                ['KE-652', 'BKK', 'ICN', 280,  5, 'Korean Air'],
                ['KE-653', 'ICN', 'BKK', 290,  5, 'Korean Air'],
                ['BA-010', 'BKK', 'LHR', 680, 12, 'British Airways'],
                ['BA-011', 'LHR', 'BKK', 690, 12, 'British Airways'],

                // SIN ⇄ SYD, DXB, NRT, LHR
                ['QF-002', 'SIN', 'SYD', 380,  8, 'Qantas'],
                ['QF-003', 'SYD', 'SIN', 390,  8, 'Qantas'],
                ['EK-355', 'SIN', 'DXB', 450,  7, 'Emirates'],
                ['EK-354', 'DXB', 'SIN', 460,  7, 'Emirates'],
                ['SQ-638', 'SIN', 'NRT', 410,  7, 'Singapore Airlines'],
                ['SQ-639', 'NRT', 'SIN', 420,  7, 'Singapore Airlines'],
                ['SQ-322', 'SIN', 'LHR', 760, 14, 'Singapore Airlines'],
                ['SQ-323', 'LHR', 'SIN', 770, 14, 'Singapore Airlines'],

                // ICN ⇄ NRT, JFK, CDG
                ['KE-703', 'ICN', 'NRT', 140,  2, 'Korean Air'],
                ['KE-702', 'NRT', 'ICN', 145,  2, 'Korean Air'],
                ['KE-081', 'ICN', 'JFK', 820, 14, 'Korean Air'],
                ['KE-080', 'JFK', 'ICN', 830, 14, 'Korean Air'],
                ['AF-267', 'ICN', 'CDG', 710, 12, 'Air France'],
                ['AF-266', 'CDG', 'ICN', 720, 12, 'Air France'],

                // NRT ⇄ JFK, SYD
                ['NH-110', 'NRT', 'JFK', 850, 13, 'ANA'],
                ['NH-111', 'JFK', 'NRT', 860, 13, 'ANA'],
                ['JL-771', 'NRT', 'SYD', 490, 10, 'Japan Airlines'],
                ['JL-772', 'SYD', 'NRT', 500, 10, 'Japan Airlines'],

                // DXB ⇄ CDG, LHR, JFK
                ['EK-073', 'DXB', 'CDG', 480,  7, 'Emirates'],
                ['EK-074', 'CDG', 'DXB', 490,  7, 'Emirates'],
                ['EK-001', 'DXB', 'LHR', 510,  7, 'Emirates'],
                ['EK-002', 'LHR', 'DXB', 520,  7, 'Emirates'],
                ['EK-201', 'DXB', 'JFK', 780, 14, 'Emirates'],
                ['EK-202', 'JFK', 'DXB', 790, 14, 'Emirates'],

                // CDG ⇄ LHR, JFK | LHR ⇄ JFK | SYD ⇄ JFK
                ['AF-1680', 'CDG', 'LHR',  95,  1, 'Air France'],
                ['BA-304',  'LHR', 'CDG', 100,  1, 'British Airways'],
                ['DL-263',  'CDG', 'JFK', 540,  8, 'Delta'],
                ['DL-264',  'JFK', 'CDG', 550,  8, 'Delta'],
                ['BA-117',  'LHR', 'JFK', 520,  8, 'British Airways'],
                ['BA-118',  'JFK', 'LHR', 530,  8, 'British Airways'],
                ['QF-011',  'SYD', 'JFK', 950, 20, 'Qantas'],
                ['QF-012',  'JFK', 'SYD', 960, 20, 'Qantas'],
            ];
            $stmtE = $this->pdo->prepare("
                INSERT INTO edges (flight_no, source, target, weight, duration, airline)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            foreach ($edges as $e) {
                $stmtE->execute($e);
            }

            $this->pdo->prepare("INSERT OR REPLACE INTO meta (key, value) VALUES ('data_version', ?)")
                      ->execute([(string)self::DATA_VERSION]);

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // THAO TÁC TRÊN TẬP ĐỈNH V (SÂN BAY)
    // =========================================================================

    public function getAllVertices(): array {
        return $this->pdo->query("SELECT * FROM vertices ORDER BY code ASC")->fetchAll();
    }

    public function vertexExists(string $code): bool {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM vertices WHERE code = ?");
        $stmt->execute([strtoupper(trim($code))]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function addVertex(string $code, string $name, string $city, string $country, float $lat, float $lng): bool {
        $stmt = $this->pdo->prepare("
            INSERT INTO vertices (code, name, city, country, lat, lng, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        return $stmt->execute([
            strtoupper(trim($code)),
            trim($name),
            trim($city),
            trim($country),
            $lat,
            $lng
        ]);
    }

    /** Xóa một đỉnh sân bay cùng toàn bộ các cung liên thuộc với đỉnh đó */
    public function deleteVertex(string $code): bool {
        $code = strtoupper(trim($code));
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare("DELETE FROM edges WHERE source = ? OR target = ?")->execute([$code, $code]);
            $this->pdo->prepare("DELETE FROM vertices WHERE code = ?")->execute([$code]);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // THAO TÁC TRÊN TẬP CUNG E (CHUYẾN BAY)
    // =========================================================================

    public function getAllEdges(): array {
        return $this->pdo->query("SELECT * FROM edges ORDER BY id DESC")->fetchAll();
    }

    public function addEdge(string $flightNo, string $source, string $target, float $weight, int $duration, string $airline): bool {
        $stmt = $this->pdo->prepare("
            INSERT INTO edges (flight_no, source, target, weight, duration, airline, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        return $stmt->execute([
            strtoupper(trim($flightNo)),
            strtoupper(trim($source)),
            strtoupper(trim($target)),
            $weight,
            $duration,
            trim($airline)
        ]);
    }

    public function deleteEdge(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM edges WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // =========================================================================
    // QUẢN LÝ ĐẶT VÉ (ỨNG DỤNG THỰC TẾ)
    // =========================================================================

    public function createBooking(array $data): string {
        $pnr = 'SG' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $stmt = $this->pdo->prepare("
            INSERT INTO bookings (
                pnr_code, passenger_name, passenger_email, seat_class,
                passengers_count, source, target, route_path,
                total_price, total_duration, booked_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $pnr,
            trim($data['passenger_name']),
            trim($data['passenger_email']),
            $data['seat_class'] ?? 'Economy',
            (int)($data['passengers_count'] ?? 1),
            strtoupper(trim($data['source'])),
            strtoupper(trim($data['target'])),
            trim($data['route_path']),
            (float)$data['total_price'],
            (int)$data['total_duration'],
            date('Y-m-d H:i:s')
        ]);
        return $pnr;
    }

    public function getAllBookings(): array {
        return $this->pdo->query("SELECT * FROM bookings ORDER BY id DESC")->fetchAll();
    }
}
