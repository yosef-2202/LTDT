<?php
/**
 * API ĐIỀU PHỐI BACKEND - SKYGRAPH TRAVEL
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/DijkstraCore.php';
require_once __DIR__ . '/includes/GraphAnalyzer.php';

try {
    $db = new Database();
    $action = $_GET['action'] ?? 'init_data';
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    switch ($action) {
        case 'init_data':
            $vertices = $db->getAllVertices();
            $edges = $db->getAllEdges();
            $core = new DijkstraCore($vertices, $edges);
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

        case 'run_dijkstra':
            $start = strtoupper(trim($input['source'] ?? 'SGN'));
            $target = strtoupper(trim($input['target'] ?? 'JFK'));
            $criteria = ($input['criteria'] ?? 'weight') === 'duration' ? 'duration' : 'weight';
            $mode = $input['mode'] ?? 'dijkstra'; // 'dijkstra' | 'bellman_ford' | 'stopover' | 'max_stops'

            $vertices = $db->getAllVertices();
            $edges = $db->getAllEdges();
            $analyzer = new GraphAnalyzer($vertices, $edges);
            $props = $analyzer->analyzeProperties();
            $bfsCheck = $analyzer->isReachableBFS($start, $target);

            // Chế độ Bellman-Ford hoặc tự động chuyển sang Bellman-Ford nếu có trọng số âm
            if ($mode === 'bellman_ford' || $props['has_negative_weight']) {
                $bf = $analyzer->runBellmanFord($start, $target, $criteria);
                if ($bf['negative_cycle']) {
                    throw new Exception('Đồ thị tồn tại chu trình âm! Không tồn tại đường đi ngắn nhất hữu hạn.');
                }
                $bf['bfs_check'] = $bfsCheck;
                $bf['steps'] = [];
                $bf['auto_fallback'] = ($mode !== 'bellman_ford' && $props['has_negative_weight']);
                echo json_encode(['status' => 'success', 'data' => $bf]);
                break;
            }

            // Chế độ quá cảnh bắt buộc qua đỉnh trung gian (Stopover)
            if ($mode === 'stopover') {
                $via = strtoupper(trim($input['via'] ?? ''));
                if (!$via || $via === $start || $via === $target) {
                    throw new Exception('Vui lòng chọn sân bay quá cảnh hợp lệ khác điểm đi và điểm đến.');
                }
                $core = new DijkstraCore($vertices, $edges, $criteria);
                $res = $core->runDijkstraWithStopover($start, $via, $target);
                $res['bfs_check'] = $bfsCheck;
                $res['steps'] = $res['leg1']['steps'] ?? [];
                $res['algorithm'] = "Dijkstra Quá cảnh ($via)";
                echo json_encode(['status' => 'success', 'data' => $res]);
                break;
            }

            // Chế độ giới hạn tối đa K chặng bay
            if ($mode === 'max_stops') {
                $maxFlights = (int)($input['max_flights'] ?? 2);
                $res = $analyzer->findPathMaxStops($start, $target, $maxFlights, $criteria);
                $res['bfs_check'] = $bfsCheck;
                $res['steps'] = [];
                echo json_encode(['status' => 'success', 'data' => $res]);
                break;
            }

            // Mặc định: Thuật toán Dijkstra chuẩn kèm Step-by-Step
            $core = new DijkstraCore($vertices, $edges, $criteria);
            $result = $core->runDijkstra($start, $target);
            $result['algorithm'] = 'Dijkstra';
            $result['bfs_check'] = $bfsCheck;

            echo json_encode(['status' => 'success', 'data' => $result]);
            break;

        case 'add_vertex':
            $code = strtoupper(trim($input['code'] ?? ''));
            $name = trim($input['name'] ?? '');
            $city = trim($input['city'] ?? '');
            $country = trim($input['country'] ?? '');
            $lat = (float)($input['lat'] ?? 0);
            $lng = (float)($input['lng'] ?? 0);

            if (!preg_match('/^[A-Z]{3}$/', $code)) {
                throw new Exception('Mã sân bay (IATA) phải gồm đúng 3 chữ cái in hoa.');
            }
            if (!$name || !$city || !$country) {
                throw new Exception('Vui lòng điền đầy đủ tên sân bay, thành phố và quốc gia.');
            }
            $db->addVertex($code, $name, $city, $country, $lat, $lng);
            echo json_encode(['status' => 'success', 'message' => "Đã thêm sân bay $code"]);
            break;

        case 'add_edge':
            $flightNo = strtoupper(trim($input['flight_no'] ?? ''));
            $source = strtoupper(trim($input['source'] ?? ''));
            $target = strtoupper(trim($input['target'] ?? ''));
            $weight = (float)($input['weight'] ?? 0);
            $duration = (int)($input['duration'] ?? 0);
            $airline = trim($input['airline'] ?? '');

            if (!$flightNo || !$airline || !$source || !$target || $source === $target) {
                throw new Exception('Thông tin chuyến bay hoặc cặp đỉnh u -> v không hợp lệ.');
            }
            if ($weight == 0 || $duration <= 0) {
                throw new Exception('Giá vé khác 0 và thời gian bay phải > 0.');
            }
            $db->addEdge($flightNo, $source, $target, $weight, $duration, $airline);
            echo json_encode(['status' => 'success', 'message' => "Đã thêm chuyến bay $flightNo ($source -> $target)"]);
            break;

        case 'delete_edge':
            $id = (int)($input['id'] ?? 0);
            if ($id <= 0) throw new Exception('ID chuyến bay không hợp lệ.');
            $db->deleteEdge($id);
            echo json_encode(['status' => 'success', 'message' => 'Đã xóa chuyến bay']);
            break;

        case 'book_ticket':
            if (empty($input['passenger_name']) || empty($input['passenger_email']) || empty($input['route_path'])) {
                throw new Exception('Thiếu thông tin hành khách hoặc lộ trình.');
            }
            $pnr = $db->createBooking($input);
            echo json_encode(['status' => 'success', 'pnr_code' => $pnr, 'message' => 'Đặt vé thành công']);
            break;

        case 'reset_db':
            $db->seedDefaultGraph();
            echo json_encode(['status' => 'success', 'message' => 'Đã khôi phục dữ liệu mặc định']);
            break;

        default:
            throw new Exception('Action không hợp lệ.');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}