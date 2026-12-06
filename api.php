<?php
/**
 * API ĐIỀU PHỐI BACKEND — SKYGRAPH LAB
 * File: api.php
 *
 * Tiếp nhận yêu cầu JSON từ Frontend (assets/app.js) và gọi các lớp xử lý:
 *  - init_data      : Trả về Tập đỉnh V, Tập cung E, Ma trận, Danh sách kề, Phân tích bậc
 *  - run_algorithm  : Chạy Dijkstra / Bellman-Ford / BFS / Quá cảnh v' / Giới hạn K chặng
 *  - add_vertex     : Thêm sân bay mới (kèm tùy chọn tạo đường bay kết nối 2 chiều)
 *  - delete_vertex  : Xóa sân bay và các đường bay liên thuộc
 *  - add_edge       : Thêm chuyến bay (hỗ trợ tạo 2 chiều và giá âm test Bellman-Ford)
 *  - delete_edge    : Xóa chuyến bay theo ID
 *  - book_ticket    : Đặt vé lưu vào SQLite
 *  - reset_db       : Khôi phục đồ thị mặc định (12 sân bay, 56 cung)
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/DijkstraCore.php';
require_once __DIR__ . '/includes/GraphAnalyzer.php';

try {
    $db     = new Database();
    $action = $_GET['action'] ?? 'init_data';
    $input  = json_decode(file_get_contents('php://input'), true) ?? [];

    switch ($action) {
        // ---------------------------------------------------------------------
        // 1. TẢI DỮ LIỆU ĐỒ THỊ BAN ĐẦU
        // ---------------------------------------------------------------------
        case 'init_data':
            $vertices = $db->getAllVertices();
            $edges    = $db->getAllEdges();
            $core     = new DijkstraCore($vertices, $edges, 'weight');
            $analyzer = new GraphAnalyzer($vertices, $edges);

            echo json_encode([
                'status'        => 'success',
                'vertices'      => $vertices,
                'edges'         => $edges,
                'bookings'      => $db->getAllBookings(),
                'weight_matrix' => $core->getWeightMatrix(),
                'adj_list'      => $core->getAdjacencyList(),
                'analysis'      => $analyzer->analyzeProperties()
            ]);
            break;

        // ---------------------------------------------------------------------
        // 2. CHẠY THUẬT TOÁN TÌM ĐƯỜNG (giữ alias run_dijkstra để tương thích)
        // ---------------------------------------------------------------------
        case 'run_algorithm':
        case 'run_dijkstra':
            $start    = strtoupper(trim($input['source'] ?? 'SGN'));
            $target   = strtoupper(trim($input['target'] ?? 'JFK'));
            $criteria = ($input['criteria'] ?? 'weight') === 'duration' ? 'duration' : 'weight';
            $mode     = $input['mode'] ?? 'dijkstra';

            if ($start === $target) {
                throw new Exception('Đỉnh xuất phát (s) và đỉnh đích (t) phải khác nhau.');
            }

            $vertices = $db->getAllVertices();
            $edges    = $db->getAllEdges();
            $analyzer = new GraphAnalyzer($vertices, $edges);
            $props    = $analyzer->analyzeProperties();
            $bfsCheck = $analyzer->isReachableBFS($start, $target);

            // Chế độ BFS: tìm lộ trình ít chặng nhất (không phụ thuộc trọng số)
            if ($mode === 'bfs') {
                $res = $analyzer->runBFS($start, $target);
                $res['bfs_check'] = $bfsCheck;
                echo json_encode(['status' => 'success', 'data' => $res]);
                break;
            }

            // Chế độ Bellman-Ford hoặc tự động chuyển sang Bellman-Ford nếu đồ thị có cung âm
            if ($mode === 'bellman_ford' || ($mode === 'dijkstra' && $props['has_negative_weight'])) {
                $bf = $analyzer->runBellmanFord($start, $target, $criteria);
                if ($bf['negative_cycle']) {
                    throw new Exception('Phát hiện CHU TRÌNH ÂM trong đồ thị! Không tồn tại đường đi ngắn nhất hữu hạn.');
                }
                $bf['bfs_check']     = $bfsCheck;
                $bf['auto_fallback'] = ($mode !== 'bellman_ford' && $props['has_negative_weight']);
                echo json_encode(['status' => 'success', 'data' => $bf]);
                break;
            }

            // Chế độ quá cảnh bắt buộc qua sân bay trung gian v'
            if ($mode === 'stopover') {
                $via = strtoupper(trim($input['via'] ?? ''));
                if (!$via || $via === $start || $via === $target) {
                    throw new Exception('Vui lòng chọn sân bay quá cảnh v\' khác điểm đi và điểm đến.');
                }
                $core = new DijkstraCore($vertices, $edges, $criteria);
                $res  = $core->runDijkstraWithStopover($start, $via, $target);
                $res['bfs_check'] = $bfsCheck;
                echo json_encode(['status' => 'success', 'data' => $res]);
                break;
            }

            // Chế độ giới hạn tối đa K chặng bay
            if ($mode === 'max_stops') {
                $maxFlights = (int)($input['max_flights'] ?? 2);
                $res = $analyzer->findPathMaxStops($start, $target, $maxFlights, $criteria);
                $res['bfs_check'] = $bfsCheck;
                echo json_encode(['status' => 'success', 'data' => $res]);
                break;
            }

            // Mặc định: Thuật toán Dijkstra chuẩn
            $core   = new DijkstraCore($vertices, $edges, $criteria);
            $result = $core->runDijkstra($start, $target);
            $result['bfs_check'] = $bfsCheck;
            echo json_encode(['status' => 'success', 'data' => $result]);
            break;

        // ---------------------------------------------------------------------
        // 3. QUẢN LÝ SÂN BAY (TẬP ĐỈNH V)
        // ---------------------------------------------------------------------
        case 'add_vertex':
            $code    = strtoupper(trim($input['code'] ?? ''));
            $name    = trim($input['name'] ?? '');
            $city    = trim($input['city'] ?? '');
            $country = trim($input['country'] ?? '');
            $lat     = isset($input['lat']) ? (float)$input['lat'] : null;
            $lng     = isset($input['lng']) ? (float)$input['lng'] : null;

            if (!preg_match('/^[A-Z]{3}$/', $code)) {
                throw new Exception('Mã sân bay (IATA) phải gồm đúng 3 chữ cái in hoa (ví dụ: DAD, LAX).');
            }
            if (!$name || !$city || !$country) {
                throw new Exception('Vui lòng điền đầy đủ tên sân bay, thành phố và quốc gia.');
            }
            if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                throw new Exception('Tọa độ không hợp lệ (Vĩ độ -90..90, Kinh độ -180..180).');
            }
            if ($db->vertexExists($code)) {
                throw new Exception("Sân bay mã $code đã tồn tại trong đồ thị.");
            }

            $db->addVertex($code, $name, $city, $country, $lat, $lng);

            // Tùy chọn: nối nhanh đường bay 2 chiều tới 1 sân bay có sẵn
            $connectTo = strtoupper(trim($input['connect_to'] ?? ''));
            $extraMsg  = '';
            if ($connectTo && $connectTo !== $code && $db->vertexExists($connectTo)) {
                $price    = (float)($input['connect_price'] ?? 120);
                $duration = max(1, (int)($input['connect_duration'] ?? 2));
                $airline  = trim($input['connect_airline'] ?? 'SkyGraph Air') ?: 'SkyGraph Air';
                if ($price != 0) {
                    $db->addEdge("SG-$code", $code, $connectTo, $price, $duration, $airline);
                    $db->addEdge("SG-$connectTo", $connectTo, $code, $price, $duration, $airline);
                    $extraMsg = " và đã nối đường bay 2 chiều với $connectTo";
                }
            }

            echo json_encode([
                'status'  => 'success',
                'message' => "Đã thêm sân bay $code ($city)$extraMsg."
            ]);
            break;

        case 'delete_vertex':
            $code = strtoupper(trim($input['code'] ?? ''));
            if (!preg_match('/^[A-Z]{3}$/', $code)) {
                throw new Exception('Mã sân bay không hợp lệ.');
            }
            if (!$db->vertexExists($code)) {
                throw new Exception("Không tìm thấy sân bay $code.");
            }
            $db->deleteVertex($code);
            echo json_encode(['status' => 'success', 'message' => "Đã xóa sân bay $code và các đường bay liên quan."]);
            break;

        // ---------------------------------------------------------------------
        // 4. QUẢN LÝ ĐƯỜNG BAY (TẬP CUNG E)
        // ---------------------------------------------------------------------
        case 'add_edge':
            $flightNo      = strtoupper(trim($input['flight_no'] ?? ''));
            $source        = strtoupper(trim($input['source'] ?? ''));
            $target        = strtoupper(trim($input['target'] ?? ''));
            $weight        = (float)($input['weight'] ?? 0);
            $duration      = (int)($input['duration'] ?? 0);
            $airline       = trim($input['airline'] ?? '');
            $bidirectional = !empty($input['bidirectional']);

            if (!$flightNo || !$airline || !$source || !$target || $source === $target) {
                throw new Exception('Thông tin chuyến bay hoặc cặp đỉnh u → v không hợp lệ.');
            }
            if ($weight == 0 || $duration <= 0) {
                throw new Exception('Giá vé phải khác 0 và thời gian bay phải > 0.');
            }

            $db->addEdge($flightNo, $source, $target, $weight, $duration, $airline);
            if ($bidirectional) {
                $db->addEdge($flightNo . 'R', $target, $source, $weight, $duration, $airline);
            }

            $msg = $bidirectional
                ? "Đã thêm đường bay 2 chiều $source ⇄ $target"
                : "Đã thêm cung có hướng $flightNo ($source → $target)";
            echo json_encode(['status' => 'success', 'message' => $msg]);
            break;

        case 'delete_edge':
            $id = (int)($input['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('ID chuyến bay không hợp lệ.');
            }
            $db->deleteEdge($id);
            echo json_encode(['status' => 'success', 'message' => 'Đã xóa chuyến bay khỏi tập cung E.']);
            break;

        // ---------------------------------------------------------------------
        // 5. ĐẶT VÉ & KHÔI PHỤC DỮ LIỆU
        // ---------------------------------------------------------------------
        case 'book_ticket':
            if (empty($input['passenger_name']) || empty($input['passenger_email']) || empty($input['route_path'])) {
                throw new Exception('Thiếu thông tin hành khách hoặc lộ trình bay.');
            }
            $pnr = $db->createBooking($input);
            echo json_encode(['status' => 'success', 'pnr_code' => $pnr, 'message' => 'Đặt vé thành công!']);
            break;

        case 'reset_db':
            $db->seedDefaultGraph();
            echo json_encode(['status' => 'success', 'message' => 'Đã khôi phục đồ thị mặc định (12 sân bay, 56 cung).']);
            break;

        default:
            throw new Exception('Action API không hợp lệ.');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
