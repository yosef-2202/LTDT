<?php
/**
 * QUẢN LÝ CSDL SQLITE (ĐỈNH, CUNG, ĐẶT VÉ)
 */
class Database {
    private PDO $pdo;

    public function __construct() {
        $dbPath = __DIR__ . '/flights.sqlite';
        $isNew = !file_exists($dbPath);

        $this->pdo = new PDO('sqlite:' . $dbPath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->initTables();
        $this->migrateSchema();

        if ($isNew || $this->getVertexCount() === 0) {
            $this->seedDefaultGraph();
        }
    }

    private function getVertexCount(): int {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM vertices")->fetchColumn();
    }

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
        ");
    }

    /**
     * Đảm bảo tương thích với file flights.sqlite cũ chưa có cột flight_no
     */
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

    public function seedDefaultGraph(): void {
        $this->pdo->exec("DELETE FROM edges; DELETE FROM vertices;");

        $vertices = [
            ['SGN', 'Tân Sơn Nhất', 'TP. Hồ Chí Minh', 'Vietnam', 10.8188, 106.6519, 1],
            ['HAN', 'Nội Bài', 'Hà Nội', 'Vietnam', 21.2212, 105.8072, 1],
            ['BKK', 'Suvarnabhumi', 'Bangkok', 'Thailand', 13.6900, 100.7501, 1],
            ['SIN', 'Changi', 'Singapore', 'Singapore', 1.3644, 103.9915, 1],
            ['NRT', 'Narita', 'Tokyo', 'Japan', 35.7720, 140.3929, 1],
            ['ICN', 'Incheon', 'Seoul', 'South Korea', 37.4602, 126.4407, 1],
            ['DXB', 'Dubai Intl', 'Dubai', 'UAE', 25.2532, 55.3657, 1],
            ['CDG', 'Charles de Gaulle', 'Paris', 'France', 49.0097, 2.5479, 1],
            ['LHR', 'Heathrow', 'London', 'UK', 51.4700, -0.4543, 1],
            ['JFK', 'John F. Kennedy', 'New York', 'USA', 40.6413, -73.7781, 1],
            ['SYD', 'Kingsford Smith', 'Sydney', 'Australia', -33.9399, 151.1753, 1],
            ['REY', 'Keflavik (Cô lập)', 'Reykjavik', 'Iceland', 63.9850, -22.6056, 1]
        ];
        $stmtV = $this->pdo->prepare("INSERT INTO vertices VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($vertices as $v) {
            $stmtV->execute($v);
        }

        $edges = [
            ['VN-210', 'SGN', 'HAN', 85, 2, 'Vietnam Airlines'],
            ['VJ-120', 'HAN', 'SGN', 80, 2, 'Vietjet Air'],
            ['TG-551', 'SGN', 'BKK', 95, 2, 'Thai Airways'],
            ['TG-550', 'BKK', 'SGN', 100, 2, 'Thai Airways'],
            ['SQ-177', 'SGN', 'SIN', 110, 2, 'Singapore Airlines'],
            ['SQ-178', 'SIN', 'SGN', 115, 2, 'Singapore Airlines'],
            ['KE-684', 'SGN', 'ICN', 320, 5, 'Korean Air'],
            ['JL-070', 'SGN', 'NRT', 340, 6, 'Japan Airlines'],
            ['VN-611', 'HAN', 'BKK', 90, 2, 'Vietnam Airlines'],
            ['OZ-734', 'HAN', 'ICN', 290, 4, 'Asiana Airlines'],
            ['NH-898', 'HAN', 'NRT', 310, 5, 'ANA'],
            ['AF-253', 'HAN', 'CDG', 720, 12, 'Air France'],
            ['EK-385', 'BKK', 'DXB', 420, 6, 'Emirates'],
            ['KE-652', 'BKK', 'ICN', 280, 5, 'Korean Air'],
            ['BA-010', 'BKK', 'LHR', 680, 12, 'British Airways'],
            ['QF-002', 'SIN', 'SYD', 380, 8, 'Qantas'],
            ['EK-355', 'SIN', 'DXB', 450, 7, 'Emirates'],
            ['SQ-638', 'SIN', 'NRT', 410, 7, 'Singapore Airlines'],
            ['SQ-322', 'SIN', 'LHR', 760, 14, 'Singapore Airlines'],
            ['KE-703', 'ICN', 'NRT', 140, 2, 'Korean Air'],
            ['KE-081', 'ICN', 'JFK', 820, 14, 'Korean Air'],
            ['AF-267', 'ICN', 'CDG', 710, 12, 'Air France'],
            ['NH-110', 'NRT', 'JFK', 850, 13, 'ANA'],
            ['JL-771', 'NRT', 'SYD', 490, 10, 'Japan Airlines'],
            ['EK-073', 'DXB', 'CDG', 480, 7, 'Emirates'],
            ['EK-001', 'DXB', 'LHR', 510, 7, 'Emirates'],
            ['EK-201', 'DXB', 'JFK', 780, 14, 'Emirates'],
            ['AF-1680', 'CDG', 'LHR', 95, 1, 'Air France'],
            ['BA-303', 'LHR', 'CDG', 100, 1, 'British Airways'],
            ['DL-263', 'CDG', 'JFK', 540, 8, 'Delta'],
            ['BA-117', 'LHR', 'JFK', 520, 8, 'British Airways'],
            ['QF-011', 'SYD', 'JFK', 950, 20, 'Qantas']
        ];
        $stmtE = $this->pdo->prepare("INSERT INTO edges (flight_no, source, target, weight, duration, airline) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($edges as $e) {
            $stmtE->execute($e);
        }
    }

    public function getAllVertices(): array {
        return $this->pdo->query("SELECT * FROM vertices ORDER BY code ASC")->fetchAll();
    }

    public function getAllEdges(): array {
        return $this->pdo->query("SELECT * FROM edges ORDER BY id DESC")->fetchAll();
    }

    public function addVertex(string $code, string $name, string $city, string $country, float $lat, float $lng): bool {
        $stmt = $this->pdo->prepare("
            INSERT OR REPLACE INTO vertices (code, name, city, country, lat, lng, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        return $stmt->execute([strtoupper(trim($code)), trim($name), trim($city), trim($country), $lat, $lng]);
    }

    public function addEdge(string $flightNo, string $source, string $target, float $weight, int $duration, string $airline): bool {
        $stmt = $this->pdo->prepare("
            INSERT INTO edges (flight_no, source, target, weight, duration, airline, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        return $stmt->execute([strtoupper(trim($flightNo)), strtoupper(trim($source)), strtoupper(trim($target)), $weight, $duration, trim($airline)]);
    }

    public function deleteEdge(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM edges WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function createBooking(array $data): string {
        $pnr = 'SG' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $stmt = $this->pdo->prepare("
            INSERT INTO bookings (pnr_code, passenger_name, passenger_email, seat_class, passengers_count, source, target, route_path, total_price, total_duration, booked_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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