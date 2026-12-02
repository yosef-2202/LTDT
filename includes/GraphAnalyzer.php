<?php
/**
 * PHÂN TÍCH ĐỒ THỊ, BFS LIÊN THÔNG, BELLMAN-FORD & QUY HOẠCH ĐỘNG SỐ CHẶNG
 */
class GraphAnalyzer {
    private array $vertices;
    private array $edges;
    private array $adjList = [];

    public function __construct(array $verticesRows, array $edgesRows) {
        $this->vertices = array_values(array_column(
            array_filter($verticesRows, fn($v) => (int)($v['is_active'] ?? 1) === 1),
            'code'
        ));
        $this->edges = array_values(array_filter($edgesRows, fn($e) => (int)($e['is_active'] ?? 1) === 1));

        foreach ($this->vertices as $v) {
            $this->adjList[$v] = [];
        }
        foreach ($this->edges as $e) {
            $u = strtoupper(trim($e['source']));
            $v = strtoupper(trim($e['target']));
            if (isset($this->adjList[$u]) && isset($this->adjList[$v])) {
                $this->adjList[$u][] = $e;
            }
        }
    }

    public function analyzeProperties(): array {
        $vCount = count($this->vertices);
        $eCount = count($this->edges);
        $degrees = [];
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

        $isolated = [];
        $biggestHub = null;
        $maxDeg = -1;

        foreach ($degrees as $code => $deg) {
            if ($deg['total'] === 0) {
                $isolated[] = $code;
            }
            if ($deg['total'] > $maxDeg && $deg['total'] > 0) {
                $maxDeg = $deg['total'];
                $biggestHub = $code . " (deg=" . $deg['total'] . ")";
            }
        }

        // Mật độ đồ thị có hướng: D = |E| / (|V| * (|V| - 1))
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

    /**
     * Kiểm tra tính liên thông từ $start tới $target bằng BFS
     */
    public function isReachableBFS(string $start, string $target): array {
        $start = strtoupper(trim($start));
        $target = strtoupper(trim($target));
        if (!isset($this->adjList[$start]) || !isset($this->adjList[$target])) {
            return ['reachable' => false, 'bfs_order' => [], 'hop_distance' => null];
        }

        $visited = [$start => true];
        $distHops = [$start => 0];
        $queue = [$start];
        $order = [];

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
                    $visited[$v] = true;
                    $distHops[$v] = $distHops[$u] + 1;
                    $queue[] = $v;
                }
            }
        }

        return [
            'reachable'    => false,
            'bfs_order'    => $order,
            'hop_distance' => null
        ];
    }

    /**
     * Thuật toán Bellman-Ford: Hỗ trợ trọng số âm và phát hiện chu trình âm
     */
    public function runBellmanFord(string $start, string $target, string $criteria = 'weight'): array {
        $startTime = microtime(true);
        $start = strtoupper(trim($start));
        $target = strtoupper(trim($target));

        $dist = [];
        $prev = [];
        $prevEdge = [];
        foreach ($this->vertices as $v) {
            $dist[$v] = INF;
            $prev[$v] = null;
            $prevEdge[$v] = null;
        }
        $dist[$start] = 0;
        $V = count($this->vertices);

        // Lặp |V| - 1 lần thư giãn toàn bộ tập cạnh E
        for ($i = 1; $i <= $V - 1; $i++) {
            $updated = false;
            foreach ($this->edges as $e) {
                $u = strtoupper(trim($e['source']));
                $v = strtoupper(trim($e['target']));
                $w = ($criteria === 'duration') ? (float)$e['duration'] : (float)$e['weight'];

                if ($dist[$u] !== INF && $dist[$u] + $w < $dist[$v]) {
                    $dist[$v] = $dist[$u] + $w;
                    $prev[$v] = $u;
                    $prevEdge[$v] = [
                        'id'        => (int)($e['id'] ?? 0),
                        'flight_no' => $e['flight_no'] ?? 'FL',
                        'from'      => $u,
                        'to'        => $v,
                        'weight'    => $w,
                        'price'     => (float)$e['weight'],
                        'duration'  => (int)$e['duration'],
                        'airline'   => $e['airline'] ?? 'Airline'
                    ];
                    $updated = true;
                }
            }
            if (!$updated) break;
        }

        // Vòng lặp thứ |V| kiểm tra chu trình âm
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
        $path = [];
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
            $path = array_reverse($path);
            $pathEdges = array_reverse($pathEdges);
        }

        return [
            'algorithm'      => 'Bellman-Ford',
            'found'          => $found,
            'negative_cycle' => $negativeCycle,
            'start'          => $start,
            'target'         => $target,
            'criteria'       => $criteria,
            'total_cost'     => $found ? $dist[$target] : null,
            'path'           => $path,
            'path_edges'     => $pathEdges,
            'exec_time_ms'   => round((microtime(true) - $startTime) * 1000, 3)
        ];
    }

    /**
     * Tìm đường đi chi phí thấp nhất với tối đa K chặng bay (Max K Edges - biến thể Bellman-Ford)
     */
    public function findPathMaxStops(string $start, string $target, int $maxFlights, string $criteria = 'weight'): array {
        $startTime = microtime(true);
        $start = strtoupper(trim($start));
        $target = strtoupper(trim($target));
        $maxFlights = max(1, min(10, $maxFlights));

        $dist = [];
        $prev = [];
        $prevEdge = [];
        foreach ($this->vertices as $v) {
            $dist[$v] = INF;
            $prev[$v] = null;
            $prevEdge[$v] = null;
        }
        $dist[$start] = 0;

        for ($k = 1; $k <= $maxFlights; $k++) {
            $nextDist = $dist;
            $nextPrev = $prev;
            $nextPrevEdge = $prevEdge;

            foreach ($this->edges as $e) {
                $u = strtoupper(trim($e['source']));
                $v = strtoupper(trim($e['target']));
                $w = ($criteria === 'duration') ? (float)$e['duration'] : (float)$e['weight'];

                if ($dist[$u] !== INF && $dist[$u] + $w < $nextDist[$v]) {
                    $nextDist[$v] = $dist[$u] + $w;
                    $nextPrev[$v] = $u;
                    $nextPrevEdge[$v] = [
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
            }
            $dist = $nextDist;
            $prev = $nextPrev;
            $prevEdge = $nextPrevEdge;
        }

        $found = ($dist[$target] !== INF);
        $path = [];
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
            $path = array_reverse($path);
            $pathEdges = array_reverse($pathEdges);
        }

        return [
            'algorithm'    => "Bellman-Ford Giới hạn $maxFlights chặng",
            'found'        => $found,
            'start'        => $start,
            'target'       => $target,
            'max_flights'  => $maxFlights,
            'criteria'     => $criteria,
            'total_cost'   => $found ? $dist[$target] : null,
            'path'         => $path,
            'path_edges'   => $pathEdges,
            'exec_time_ms' => round((microtime(true) - $startTime) * 1000, 3)
        ];
    }
}