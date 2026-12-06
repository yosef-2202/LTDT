<?php
/**
 * BIỂU DIỄN ĐỒ THỊ & THUẬT TOÁN DIJKSTRA LÕI
 * File: includes/DijkstraCore.php
 *
 * Cấu trúc dữ liệu đồ thị G = (V, E, w):
 *  - $vertices : Mảng tên các đỉnh ['SGN', 'HAN', ...]
 *  - $adjList  : Danh sách kề Adj[u] = danh sách các cung đi ra từ đỉnh u
 *  - $edges    : Danh sách toàn bộ cung có hướng (u -> v)
 *
 * Thuật toán cài đặt:
 *  1. runDijkstra($start, $target)           — Tìm đường đi ngắn nhất chuẩn (w >= 0)
 *  2. runDijkstraWithStopover($s, $via, $t)  — Đường đi ngắn nhất bắt buộc qua đỉnh $via
 */
class DijkstraCore {
    private array $vertices = [];
    private array $adjList = [];
    private array $edges = [];
    private string $criteria; // 'weight' (Giá vé $) hoặc 'duration' (Giờ bay h)

    public function __construct(array $verticesRows, array $edgesRows, string $criteria = 'weight') {
        $this->criteria = ($criteria === 'duration') ? 'duration' : 'weight';

        // 1. Khởi tạo Tập đỉnh V
        foreach ($verticesRows as $v) {
            if ((int)($v['is_active'] ?? 1) === 1) {
                $code = strtoupper(trim($v['code']));
                $this->vertices[] = $code;
                $this->adjList[$code] = [];
            }
        }

        // 2. Nạp Tập cung E và xây dựng Danh sách kề Adj[u]
        foreach ($edgesRows as $e) {
            if ((int)($e['is_active'] ?? 1) !== 1) {
                continue;
            }
            $u = strtoupper(trim($e['source']));
            $v = strtoupper(trim($e['target']));
            if (!isset($this->adjList[$u]) || !isset($this->adjList[$v])) {
                continue;
            }

            $w = ($this->criteria === 'duration') ? (float)$e['duration'] : (float)$e['weight'];

            $edgeData = [
                'id'        => (int)($e['id'] ?? 0),
                'flight_no' => $e['flight_no'] ?? ('FL-' . ($e['id'] ?? '000')),
                'from'      => $u,
                'to'        => $v,
                'weight'    => $w,
                'price'     => (float)$e['weight'],
                'duration'  => (int)$e['duration'],
                'airline'   => $e['airline'] ?? 'Unknown'
            ];

            $this->adjList[$u][] = $edgeData;
            $this->edges[] = $edgeData;
        }
    }

    /**
     * Xây dựng Ma trận trọng số A[u][v]:
     *  - A[u][u] = 0
     *  - Không có đường bay thẳng = '∞'
     *  - Nếu có nhiều chuyến bay cùng chặng (u -> v), lấy trọng số nhỏ nhất
     */
    public function getWeightMatrix(): array {
        $matrix = [];
        foreach ($this->vertices as $u) {
            $matrix[$u] = [];
            foreach ($this->vertices as $v) {
                $matrix[$u][$v] = ($u === $v) ? 0 : '∞';
            }
        }

        foreach ($this->edges as $e) {
            $u = $e['from'];
            $v = $e['to'];
            if ($matrix[$u][$v] === '∞' || $e['weight'] < $matrix[$u][$v]) {
                $matrix[$u][$v] = $e['weight'];
            }
        }
        return $matrix;
    }

    public function getAdjacencyList(): array {
        return $this->adjList;
    }

    public function getEdgeList(): array {
        return $this->edges;
    }

    /**
     * THUẬT TOÁN DIJKSTRA TÌM ĐƯỜNG ĐI NGẮN NHẤT TỪ $start ĐẾN $target
     * Độ phức tạp: O(|V|² + |E|) — ghi lại đầy đủ trạng thái từng bước (steps)
     */
    public function runDijkstra(string $start, string $target): array {
        $startTime = microtime(true);
        $start  = strtoupper(trim($start));
        $target = strtoupper(trim($target));
        $unit   = ($this->criteria === 'duration') ? 'h' : '$';

        if (!isset($this->adjList[$start]) || !isset($this->adjList[$target])) {
            throw new Exception("Sân bay đi ($start) hoặc đích ($target) không tồn tại trong đồ thị.");
        }

        // Điều kiện áp dụng Dijkstra: mọi trọng số phải không âm w(u, v) >= 0
        foreach ($this->edges as $e) {
            if ($e['weight'] < 0) {
                throw new Exception("Dijkstra không áp dụng cho cung trọng số âm ({$e['from']} -> {$e['to']} = {$e['weight']}).");
            }
        }

        // =====================================================================
        // BƯỚC 1: KHỞI TẠO NHÃN (INITIALIZATION)
        // =====================================================================
        $dist     = []; // d[v]: khoảng cách ngắn nhất tạm thời từ $start tới v
        $prev     = []; // prev[v]: đỉnh đi liền trước v trên đường đi tối ưu
        $prevEdge = []; // chuyến bay cụ thể dẫn tới v
        $visited  = []; // Tập S: đánh dấu các đỉnh đã cố định nhãn

        foreach ($this->vertices as $v) {
            $dist[$v]     = INF;
            $prev[$v]     = null;
            $prevEdge[$v] = null;
            $visited[$v]  = false;
        }
        $dist[$start] = 0;

        $steps = [];
        $stepIndex = 0;
        $steps[] = $this->createStepSnapshot(
            $stepIndex, null, [], $dist, $prev, $visited,
            "Bước 0 (Khởi tạo): Đặt d[$start] = 0, các đỉnh khác = ∞. Tập đỉnh cố định S = ∅."
        );

        // =====================================================================
        // BƯỚC 2: VÒNG LẶP THAM LAM (EXTRACT-MIN & EDGE RELAXATION)
        // =====================================================================
        $totalVertices = count($this->vertices);

        for ($i = 0; $i < $totalVertices; $i++) {
            // 2.1. Chọn đỉnh u chưa thuộc S có d[u] nhỏ nhất
            $u = null;
            $minDist = INF;
            foreach ($this->vertices as $v) {
                if (!$visited[$v] && $dist[$v] < $minDist) {
                    $minDist = $dist[$v];
                    $u = $v;
                }
            }

            // Không còn đỉnh nào tới được -> kết thúc sớm
            if ($u === null || $minDist === INF) {
                break;
            }

            // 2.2. Cố định đỉnh u (đưa u vào tập S)
            $visited[$u] = true;
            $stepIndex++;

            // Nếu đã chạm đỉnh đích -> dừng sớm (Early Exit)
            if ($u === $target) {
                $steps[] = $this->createStepSnapshot(
                    $stepIndex, $u, [], $dist, $prev, $visited,
                    "Bước $stepIndex: Cố định đỉnh đích u = $u với d[$u] = {$dist[$u]}{$unit}. Đạt kết quả tối ưu, dừng thuật toán!"
                );
                break;
            }

            // 2.3. Thư giãn các cung kề (u -> v) với v chưa thuộc S
            $relaxedEdges = [];
            $updatedNotes = [];

            foreach ($this->adjList[$u] as $edge) {
                $v = $edge['to'];
                $w = $edge['weight'];
                if ($visited[$v]) {
                    continue;
                }

                $oldDist = $dist[$v];
                $newDist = $dist[$u] + $w;

                if ($newDist < $oldDist) {
                    $dist[$v]     = $newDist;
                    $prev[$v]     = $u;
                    $prevEdge[$v] = $edge;

                    $relaxedEdges[] = [
                        'from'     => $u,
                        'to'       => $v,
                        'weight'   => $w,
                        'old_dist' => ($oldDist === INF) ? '∞' : $oldDist,
                        'new_dist' => $newDist,
                        'status'   => 'updated'
                    ];
                    $oldLabel = ($oldDist === INF) ? '∞' : $oldDist . $unit;
                    $updatedNotes[] = "$v ($oldLabel → {$newDist}{$unit})";
                } else {
                    $relaxedEdges[] = [
                        'from'     => $u,
                        'to'       => $v,
                        'weight'   => $w,
                        'old_dist' => ($oldDist === INF) ? '∞' : $oldDist,
                        'new_dist' => $newDist,
                        'status'   => 'ignored'
                    ];
                }
            }

            $explain = "Bước $stepIndex: Cố định u = $u (d[$u] = {$dist[$u]}{$unit}). ";
            $explain .= !empty($updatedNotes)
                ? "Thư giãn cập nhật: " . implode(', ', $updatedNotes) . "."
                : "Không có đỉnh kề nào được cải thiện khoảng cách.";

            $steps[] = $this->createStepSnapshot(
                $stepIndex, $u, $relaxedEdges, $dist, $prev, $visited, $explain
            );
        }

        // =====================================================================
        // BƯỚC 3: TRUY VẾT NGƯỢC TỪ $target VỀ $start (BACKTRACKING)
        // =====================================================================
        $found     = ($dist[$target] !== INF);
        $path      = [];
        $pathEdges = [];

        if ($found) {
            $curr = $target;
            while ($curr !== null) {
                $path[] = $curr;
                if ($prevEdge[$curr] !== null) {
                    $pathEdges[] = $prevEdge[$curr];
                }
                $curr = $prev[$curr];
            }
            $path      = array_reverse($path);
            $pathEdges = array_reverse($pathEdges);
        }

        return [
            'mode'          => 'dijkstra',
            'algorithm'     => 'Dijkstra',
            'found'         => $found,
            'start'         => $start,
            'target'        => $target,
            'criteria'      => $this->criteria,
            'total_cost'    => $found ? $dist[$target] : null,
            'path'          => $path,
            'path_edges'    => $pathEdges,
            'steps'         => $steps,
            'vertices_list' => $this->vertices,
            'exec_time_ms'  => round((microtime(true) - $startTime) * 1000, 3)
        ];
    }

    /**
     * MỞ RỘNG: Đường đi ngắn nhất bắt buộc quá cảnh qua đỉnh trung gian $via
     * Nguyên lý: Chạy Dijkstra 2 chặng (s -> via) và (via -> t) rồi nối kết quả.
     */
    public function runDijkstraWithStopover(string $start, string $via, string $target): array {
        $leg1 = $this->runDijkstra($start, $via);
        $leg2 = $this->runDijkstra($via, $target);

        // Ghép toàn bộ bước mô phỏng của cả 2 chặng để dễ quan sát từng bước
        $mergedSteps = [];
        $stepNo = 0;

        foreach ($leg1['steps'] as $st) {
            $st['step'] = $stepNo++;
            $st['explanation'] = "[Chặng 1: $start → $via] " . $st['explanation'];
            $mergedSteps[] = $st;
        }
        if ($leg1['found']) {
            foreach ($leg2['steps'] as $st) {
                $st['step'] = $stepNo++;
                $st['explanation'] = "[Chặng 2: $via → $target] " . $st['explanation'];
                $mergedSteps[] = $st;
            }
        }

        if (!$leg1['found'] || !$leg2['found']) {
            return [
                'mode'          => 'stopover',
                'algorithm'     => "Dijkstra Quá cảnh ($via)",
                'found'         => false,
                'start'         => $start,
                'via'           => $via,
                'target'        => $target,
                'criteria'      => $this->criteria,
                'total_cost'    => null,
                'path'          => [],
                'path_edges'    => [],
                'steps'         => $mergedSteps,
                'vertices_list' => $this->vertices,
                'exec_time_ms'  => round($leg1['exec_time_ms'] + $leg2['exec_time_ms'], 3),
                'message'       => "Không tìm thấy đường đi hợp lệ đi qua sân bay quá cảnh $via."
            ];
        }

        // Bỏ đỉnh $via bị lặp khi nối chặng 1 và chặng 2
        $combinedPath  = array_merge($leg1['path'], array_slice($leg2['path'], 1));
        $combinedEdges = array_merge($leg1['path_edges'], $leg2['path_edges']);

        return [
            'mode'          => 'stopover',
            'algorithm'     => "Dijkstra Quá cảnh ($via)",
            'found'         => true,
            'start'         => $start,
            'via'           => $via,
            'target'        => $target,
            'criteria'      => $this->criteria,
            'total_cost'    => $leg1['total_cost'] + $leg2['total_cost'],
            'path'          => $combinedPath,
            'path_edges'    => $combinedEdges,
            'steps'         => $mergedSteps,
            'vertices_list' => $this->vertices,
            'leg1'          => $leg1,
            'leg2'          => $leg2,
            'exec_time_ms'  => round($leg1['exec_time_ms'] + $leg2['exec_time_ms'], 3)
        ];
    }

    /** Đóng gói trạng thái nhãn tại mỗi bước để hiển thị trên Bản đồ & Bảng Trace */
    private function createStepSnapshot(
        int $stepIndex,
        ?string $currentU,
        array $relaxedEdges,
        array $dist,
        array $prev,
        array $visited,
        string $explanation
    ): array {
        $labels        = [];
        $priorityQueue = [];
        $visitedSet    = [];

        foreach ($this->vertices as $v) {
            $isInf = ($dist[$v] === INF);
            $labels[$v] = [
                'dist'   => $isInf ? '∞' : $dist[$v],
                'prev'   => $prev[$v] ?? '-',
                'closed' => $visited[$v],
                'is_u'   => ($v === $currentU)
            ];

            if ($visited[$v]) {
                $visitedSet[] = $v;
            } elseif (!$isInf) {
                $priorityQueue[] = ['vertex' => $v, 'dist' => $dist[$v]];
            }
        }

        // Sắp xếp hàng đợi Q theo thứ tự khoảng cách tăng dần
        usort($priorityQueue, fn($a, $b) => $a['dist'] <=> $b['dist']);

        return [
            'step'           => $stepIndex,
            'current_u'      => $currentU,
            'relaxed_edges'  => $relaxedEdges,
            'labels'         => $labels,
            'priority_queue' => $priorityQueue,
            'visited_set'    => $visitedSet,
            'explanation'    => $explanation
        ];
    }
}
