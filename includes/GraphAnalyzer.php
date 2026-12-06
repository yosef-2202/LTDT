<?php
/**
 * PHÂN TÍCH ĐỒ THỊ, BFS, BELLMAN-FORD & GIỚI HẠN SỐ CHẶNG K
 * File: includes/GraphAnalyzer.php
 *
 * Thuật toán cài đặt:
 *  1. analyzeProperties()  — Tính |V|, |E|, mật độ D, bậc vào/ra, đỉnh cô lập, Hub lớn nhất
 *  2. isReachableBFS()     — Kiểm tra tính liên thông từ s -> t bằng BFS
 *  3. runBFS()             — Tìm đường đi ít chặng nhất (số cung nhỏ nhất) kèm từng bước
 *  4. runBellmanFord()     — Tìm đường ngắn nhất hỗ trợ trọng số âm & phát hiện chu trình âm
 *  5. findPathMaxStops()   — Biến thể Bellman-Ford giới hạn tối đa K chặng bay
 */
class GraphAnalyzer {
    private array $vertices = [];
    private array $edges = [];
    private array $adjList = [];

    public function __construct(array $verticesRows, array $edgesRows) {
        foreach ($verticesRows as $v) {
            if ((int)($v['is_active'] ?? 1) === 1) {
                $code = strtoupper(trim($v['code']));
                $this->vertices[] = $code;
                $this->adjList[$code] = [];
            }
        }

        foreach ($edgesRows as $e) {
            if ((int)($e['is_active'] ?? 1) !== 1) {
                continue;
            }
            $u = strtoupper(trim($e['source']));
            $v = strtoupper(trim($e['target']));
            if (isset($this->adjList[$u]) && isset($this->adjList[$v])) {
                $this->edges[] = $e;
                $this->adjList[$u][] = $e;
            }
        }
    }

    /** Phân tích các đặc trưng cơ bản của đồ thị có hướng G = (V, E) */
    public function analyzeProperties(): array {
        $vCount      = count($this->vertices);
        $eCount      = count($this->edges);
        $degrees     = [];
        $hasNegative = false;

        foreach ($this->vertices as $v) {
            $degrees[$v] = ['in' => 0, 'out' => 0, 'total' => 0];
        }

        foreach ($this->edges as $e) {
            $u = strtoupper(trim($e['source']));
            $v = strtoupper(trim($e['target']));
            if (isset($degrees[$u]) && isset($degrees[$v])) {
                $degrees[$u]['out']++;
                $degrees[$u]['total']++;
                $degrees[$v]['in']++;
                $degrees[$v]['total']++;
            }
            if ((float)$e['weight'] < 0 || (float)$e['duration'] < 0) {
                $hasNegative = true;
            }
        }

        $isolated   = [];
        $biggestHub = null;
        $maxDeg     = -1;

        foreach ($degrees as $code => $deg) {
            if ($deg['total'] === 0) {
                $isolated[] = $code;
            }
            if ($deg['total'] > $maxDeg && $deg['total'] > 0) {
                $maxDeg = $deg['total'];
                $biggestHub = $code . " (deg=" . $deg['total'] . ")";
            }
        }

        // Công thức mật độ đồ thị có hướng: D = |E| / (|V| * (|V| - 1))
        $density = ($vCount > 1) ? round($eCount / ($vCount * ($vCount - 1)), 4) : 0;

        return [
            'vertex_count'        => $vCount,
            'edge_count'          => $eCount,
            'density'             => $density,
            'has_negative_weight' => $hasNegative,
            'isolated_vertices'   => $isolated,
            'biggest_hub'         => $biggestHub,
            'degrees'             => $degrees
        ];
    }

    /** Kiểm tra tính liên thông từ $start tới $target bằng duyệt theo chiều rộng (BFS) */
    public function isReachableBFS(string $start, string $target): array {
        $start  = strtoupper(trim($start));
        $target = strtoupper(trim($target));
        if (!isset($this->adjList[$start]) || !isset($this->adjList[$target])) {
            return ['reachable' => false, 'bfs_order' => [], 'hop_distance' => null];
        }

        $visited  = [$start => true];
        $distHops = [$start => 0];
        $queue    = [$start];
        $order    = [];

        while (!empty($queue)) {
            $u = array_shift($queue);
            $order[] = $u;
            if ($u === $target) {
                return [
                    'reachable'    => true,
                    'bfs_order'    => $order,
                    'hop_distance' => $distHops[$target]
                ];
            }
            foreach ($this->adjList[$u] as $e) {
                $v = strtoupper(trim($e['target']));
                if (!isset($visited[$v])) {
                    $visited[$v]  = true;
                    $distHops[$v] = $distHops[$u] + 1;
                    $queue[]      = $v;
                }
            }
        }

        return ['reachable' => false, 'bfs_order' => $order, 'hop_distance' => null];
    }

    /**
     * THUẬT TOÁN BFS — TÌM ĐƯỜNG ĐI ÍT CHẶNG NHẤT (SỐ CUNG NHỎ NHẤT)
     * Độ phức tạp: O(|V| + |E|), sử dụng Hàng đợi FIFO Queue
     */
    public function runBFS(string $start, string $target): array {
        $startTime = microtime(true);
        $start  = strtoupper(trim($start));
        $target = strtoupper(trim($target));

        if (!isset($this->adjList[$start]) || !isset($this->adjList[$target])) {
            throw new Exception("Sân bay đi ($start) hoặc đích ($target) không tồn tại.");
        }

        // Bước 1: Khởi tạo mảng số chặng (hops) và hàng đợi FIFO
        $dist     = [];
        $prev     = [];
        $prevEdge = [];
        $visited  = []; // Đánh dấu đỉnh đã lấy ra duyệt xong

        foreach ($this->vertices as $v) {
            $dist[$v]     = INF;
            $prev[$v]     = null;
            $prevEdge[$v] = null;
            $visited[$v]  = false;
        }

        $dist[$start] = 0;
        $queue = [$start];
        $steps = [];
        $stepIndex = 0;

        $steps[] = $this->createStepSnapshot(
            $stepIndex, null, [], $dist, $prev, $visited, $queue,
            "Bước 0 (Khởi tạo BFS): Đưa $start vào hàng đợi FIFO Q với số chặng d[$start] = 0."
        );

        // Bước 2: Lặp lấy đỉnh ở đầu hàng đợi Q và mở rộng các đỉnh kề chưa thăm
        while (!empty($queue)) {
            $u = array_shift($queue);
            $visited[$u] = true;
            $stepIndex++;

            if ($u === $target) {
                $steps[] = $this->createStepSnapshot(
                    $stepIndex, $u, [], $dist, $prev, $visited, $queue,
                    "Bước $stepIndex: Lấy đỉnh đích $u ra khỏi hàng đợi Q. Tìm được đường ít chặng nhất ({$dist[$u]} chặng)!"
                );
                break;
            }

            $relaxedEdges = [];
            $discovered   = [];

            foreach ($this->adjList[$u] as $e) {
                $v = strtoupper(trim($e['target']));
                if ($dist[$v] === INF) {
                    $dist[$v]     = $dist[$u] + 1;
                    $prev[$v]     = $u;
                    $prevEdge[$v] = $this->formatEdge($e, 'weight');
                    $queue[]      = $v;

                    $relaxedEdges[] = [
                        'from'     => $u,
                        'to'       => $v,
                        'weight'   => 1,
                        'old_dist' => '∞',
                        'new_dist' => $dist[$v],
                        'status'   => 'updated'
                    ];
                    $discovered[] = "$v ({$dist[$v]} chặng)";
                } else {
                    $relaxedEdges[] = [
                        'from'     => $u,
                        'to'       => $v,
                        'weight'   => 1,
                        'old_dist' => $dist[$v],
                        'new_dist' => $dist[$u] + 1,
                        'status'   => 'ignored'
                    ];
                }
            }

            $explain = "Bước $stepIndex: Duyệt đỉnh u = $u (cách $start {$dist[$u]} chặng). ";
            $explain .= !empty($discovered)
                ? "Thêm vào hàng đợi Q: " . implode(', ', $discovered) . "."
                : "Không có đỉnh mới nào kề với $u.";

            $steps[] = $this->createStepSnapshot(
                $stepIndex, $u, $relaxedEdges, $dist, $prev, $visited, $queue, $explain
            );
        }

        // Bước 3: Truy vết đường đi ít chặng nhất
        $found = ($dist[$target] !== INF);
        [$path, $pathEdges] = $found ? $this->reconstructPath($target, $prev, $prevEdge) : [[], []];

        return [
            'mode'          => 'bfs',
            'algorithm'     => 'BFS (Ít chặng nhất)',
            'found'         => $found,
            'start'         => $start,
            'target'        => $target,
            'criteria'      => 'hops',
            'total_cost'    => $found ? $dist[$target] : null,
            'path'          => $path,
            'path_edges'    => $pathEdges,
            'steps'         => $steps,
            'vertices_list' => $this->vertices,
            'exec_time_ms'  => round((microtime(true) - $startTime) * 1000, 3)
        ];
    }

    /**
     * THUẬT TOÁN BELLMAN-FORD — HỖ TRỢ TRỌNG SỐ ÂM & PHÁT HIỆN CHU TRÌNH ÂM
     * Độ phức tạp: O(|V| * |E|), ghi lại từng vòng lặp k = 1 .. |V| - 1
     */
    public function runBellmanFord(string $start, string $target, string $criteria = 'weight'): array {
        $startTime = microtime(true);
        $start  = strtoupper(trim($start));
        $target = strtoupper(trim($target));
        $unit   = ($criteria === 'duration') ? 'h' : '$';

        $dist     = [];
        $prev     = [];
        $prevEdge = [];
        $visited  = [];
        foreach ($this->vertices as $v) {
            $dist[$v]     = INF;
            $prev[$v]     = null;
            $prevEdge[$v] = null;
            $visited[$v]  = false;
        }
        $dist[$start] = 0;

        $V     = count($this->vertices);
        $steps = [];
        $steps[] = $this->createStepSnapshot(
            0, $start, [], $dist, $prev, $visited, null,
            "Bước 0 (Khởi tạo Bellman-Ford): d[$start] = 0, các đỉnh khác = ∞. Chuẩn bị lặp tối đa |V| - 1 = " . ($V - 1) . " vòng thư giãn toàn bộ tập cung E."
        );

        // Lặp |V| - 1 vòng thư giãn tất cả các cung (u, v) ∈ E
        for ($round = 1; $round <= $V - 1; $round++) {
            $updated      = false;
            $relaxedEdges = [];
            $notes        = [];
            $lastUpdatedV = null;

            foreach ($this->edges as $e) {
                $u = strtoupper(trim($e['source']));
                $v = strtoupper(trim($e['target']));
                $w = ($criteria === 'duration') ? (float)$e['duration'] : (float)$e['weight'];

                if ($dist[$u] !== INF && $dist[$u] + $w < $dist[$v]) {
                    $oldDist      = $dist[$v];
                    $newDist      = $dist[$u] + $w;
                    $dist[$v]     = $newDist;
                    $prev[$v]     = $u;
                    $prevEdge[$v] = $this->formatEdge($e, $criteria);
                    $updated      = true;
                    $lastUpdatedV = $v;

                    $relaxedEdges[] = [
                        'from'     => $u,
                        'to'       => $v,
                        'weight'   => $w,
                        'old_dist' => ($oldDist === INF) ? '∞' : $oldDist,
                        'new_dist' => $newDist,
                        'status'   => 'updated'
                    ];
                    $oldLabel = ($oldDist === INF) ? '∞' : $oldDist . $unit;
                    $notes[]  = "$v ($oldLabel → {$newDist}{$unit})";
                }
            }

            if (!$updated) {
                // Đánh dấu tất cả đỉnh tới được là đã hội tụ
                foreach ($this->vertices as $v) {
                    if ($dist[$v] !== INF) {
                        $visited[$v] = true;
                    }
                }
                $steps[] = $this->createStepSnapshot(
                    $round, $target, [], $dist, $prev, $visited, null,
                    "Vòng lặp $round: Không còn cung nào được cải thiện → Nhãn đã hội tụ, dừng sớm!"
                );
                break;
            }

            $steps[] = $this->createStepSnapshot(
                $round, $lastUpdatedV, $relaxedEdges, $dist, $prev, $visited, null,
                "Vòng lặp $round: Thư giãn toàn bộ tập E, cập nhật " . count($notes) . " nhãn: " . implode(', ', array_slice($notes, 0, 5)) . (count($notes) > 5 ? '...' : '.')
            );
        }

        // Vòng lặp thứ |V|: Kiểm tra chu trình âm
        $negativeCycle = false;
        foreach ($this->edges as $e) {
            $u = strtoupper(trim($e['source']));
            $v = strtoupper(trim($e['target']));
            $w = ($criteria === 'duration') ? (float)$e['duration'] : (float)$e['weight'];
            if ($dist[$u] !== INF && $dist[$u] + $w < $dist[$v]) {
                $negativeCycle = true;
                break;
            }
        }

        $found = (!$negativeCycle && $dist[$target] !== INF);
        [$path, $pathEdges] = $found ? $this->reconstructPath($target, $prev, $prevEdge) : [[], []];

        return [
            'mode'           => 'bellman_ford',
            'algorithm'      => 'Bellman-Ford',
            'found'          => $found,
            'negative_cycle' => $negativeCycle,
            'start'          => $start,
            'target'         => $target,
            'criteria'       => $criteria,
            'total_cost'     => $found ? $dist[$target] : null,
            'path'           => $path,
            'path_edges'     => $pathEdges,
            'steps'          => $steps,
            'vertices_list'  => $this->vertices,
            'exec_time_ms'   => round((microtime(true) - $startTime) * 1000, 3)
        ];
    }

    /**
     * BIẾN THỂ BELLMAN-FORD — GIỚI HẠN TỐI ĐA K CHẶNG BAY (QUY HOẠCH ĐỘNG)
     * Công thức: d^(k)[v] = min(d^(k-1)[v], min_{(u,v) ∈ E} (d^(k-1)[u] + w(u,v)))
     */
    public function findPathMaxStops(string $start, string $target, int $maxFlights, string $criteria = 'weight'): array {
        $startTime  = microtime(true);
        $start      = strtoupper(trim($start));
        $target     = strtoupper(trim($target));
        $maxFlights = max(1, min(10, $maxFlights));
        $unit       = ($criteria === 'duration') ? 'h' : '$';

        $dist     = [];
        $prev     = [];
        $prevEdge = [];
        $visited  = [];
        foreach ($this->vertices as $v) {
            $dist[$v]     = INF;
            $prev[$v]     = null;
            $prevEdge[$v] = null;
            $visited[$v]  = false;
        }
        $dist[$start] = 0;

        $steps = [];
        $steps[] = $this->createStepSnapshot(
            0, $start, [], $dist, $prev, $visited, null,
            "Bước 0 (k = 0 chặng): Khởi tạo d^(0)[$start] = 0. Giới hạn tối đa K = $maxFlights chặng bay."
        );

        for ($k = 1; $k <= $maxFlights; $k++) {
            // Sao chép trạng thái vòng trước để đảm bảo mỗi vòng chỉ đi thêm đúng 1 cung
            $nextDist     = $dist;
            $nextPrev     = $prev;
            $nextPrevEdge = $prevEdge;
            $relaxedEdges = [];
            $notes        = [];

            foreach ($this->edges as $e) {
                $u = strtoupper(trim($e['source']));
                $v = strtoupper(trim($e['target']));
                $w = ($criteria === 'duration') ? (float)$e['duration'] : (float)$e['weight'];

                if ($dist[$u] !== INF && $dist[$u] + $w < $nextDist[$v]) {
                    $oldDist          = $nextDist[$v];
                    $nextDist[$v]     = $dist[$u] + $w;
                    $nextPrev[$v]     = $u;
                    $nextPrevEdge[$v] = $this->formatEdge($e, $criteria);

                    $relaxedEdges[] = [
                        'from'     => $u,
                        'to'       => $v,
                        'weight'   => $w,
                        'old_dist' => ($oldDist === INF) ? '∞' : $oldDist,
                        'new_dist' => $nextDist[$v],
                        'status'   => 'updated'
                    ];
                    $oldLabel = ($oldDist === INF) ? '∞' : $oldDist . $unit;
                    $notes[]  = "$v ($oldLabel → {$nextDist[$v]}{$unit})";
                }
            }

            $dist     = $nextDist;
            $prev     = $nextPrev;
            $prevEdge = $nextPrevEdge;

            if ($k === $maxFlights) {
                foreach ($this->vertices as $v) {
                    if ($dist[$v] !== INF) {
                        $visited[$v] = true;
                    }
                }
            }

            $explain = "Chặng k = $k/$maxFlights: ";
            $explain .= !empty($notes)
                ? "Tìm thấy đường đi tốt hơn trong ≤ $k chặng tới: " . implode(', ', array_slice($notes, 0, 5)) . (count($notes) > 5 ? '...' : '.')
                : "Không có đỉnh nào cải thiện thêm ở chặng thứ $k.";

            $steps[] = $this->createStepSnapshot(
                $k, ($k === $maxFlights ? $target : null), $relaxedEdges, $dist, $prev, $visited, null, $explain
            );
        }

        $found = ($dist[$target] !== INF);
        [$path, $pathEdges] = $found ? $this->reconstructPath($target, $prev, $prevEdge) : [[], []];

        return [
            'mode'          => 'max_stops',
            'algorithm'     => "Giới hạn ≤ $maxFlights chặng",
            'found'         => $found,
            'start'         => $start,
            'target'        => $target,
            'max_flights'   => $maxFlights,
            'criteria'      => $criteria,
            'total_cost'    => $found ? $dist[$target] : null,
            'path'          => $path,
            'path_edges'    => $pathEdges,
            'steps'         => $steps,
            'vertices_list' => $this->vertices,
            'exec_time_ms'  => round((microtime(true) - $startTime) * 1000, 3)
        ];
    }

    // =========================================================================
    // HÀM HỖ TRỢ DÙNG CHUNG (TRUY VẾT & ĐÓNG GÓI SNAPSHOT)
    // =========================================================================

    private function formatEdge(array $e, string $criteria): array {
        $u = strtoupper(trim($e['source']));
        $v = strtoupper(trim($e['target']));
        $w = ($criteria === 'duration') ? (float)$e['duration'] : (float)$e['weight'];

        return [
            'id'        => (int)($e['id'] ?? 0),
            'flight_no' => $e['flight_no'] ?? 'FL',
            'from'      => $u,
            'to'        => $v,
            'weight'    => $w,
            'price'     => (float)$e['weight'],
            'duration'  => (int)$e['duration'],
            'airline'   => $e['airline'] ?? 'Airline'
        ];
    }

    private function reconstructPath(string $target, array $prev, array $prevEdge): array {
        $path      = [];
        $pathEdges = [];
        $curr      = $target;
        $guard     = count($this->vertices) + 2; // Chống vòng lặp vô hạn phòng ngừa

        while ($curr !== null && $guard-- > 0) {
            $path[] = $curr;
            if ($prevEdge[$curr] !== null) {
                $pathEdges[] = $prevEdge[$curr];
            }
            $curr = $prev[$curr];
        }

        return [array_reverse($path), array_reverse($pathEdges)];
    }

    private function createStepSnapshot(
        int $stepIndex,
        ?string $currentU,
        array $relaxedEdges,
        array $dist,
        array $prev,
        array $visited,
        ?array $explicitQueue,
        string $explanation
    ): array {
        $labels     = [];
        $queueOut   = [];
        $visitedSet = [];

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
            } elseif ($explicitQueue === null && !$isInf) {
                $queueOut[] = ['vertex' => $v, 'dist' => $dist[$v]];
            }
        }

        if ($explicitQueue !== null) {
            foreach ($explicitQueue as $v) {
                $queueOut[] = ['vertex' => $v, 'dist' => $dist[$v] === INF ? '∞' : $dist[$v]];
            }
        } else {
            usort($queueOut, fn($a, $b) => $a['dist'] <=> $b['dist']);
        }

        return [
            'step'           => $stepIndex,
            'current_u'      => $currentU,
            'relaxed_edges'  => $relaxedEdges,
            'labels'         => $labels,
            'priority_queue' => $queueOut,
            'visited_set'    => $visitedSet,
            'explanation'    => $explanation
        ];
    }
}
