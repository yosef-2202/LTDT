/**
 * TRỰC QUAN HÓA ĐỒ THỊ TRÊN BẢN ĐỒ LEAFLET & ANIMATION MÁY BAY
 * File: assets/map-visualizer.js
 *
 * Chức năng chính:
 *  1. Bản đồ chính (initMap): hiển thị Tập đỉnh V, Tập cung E (bật/tắt), từng bước thuật toán
 *  2. Animation máy bay: bay theo cung cong Bezier với vận tốc đều theo khoảng cách Haversine (km)
 *  3. Bản đồ chọn tọa độ (initPickerMap): click lên bản đồ để lấy (Lat, Lng) khi thêm sân bay mới
 */
window.GraphMapVisualizer = {
    // ── Bản đồ chính ───────────────────────────────────────────────
    map: null,
    baseEdgeLayerGroup: null,
    baseNodeLayerGroup: null,
    stepLayerGroup: null,
    verticesMap: {},
    currentEdges: [],
    currentCriteria: 'weight',
    showBaseEdges: false,

    // ── Animation máy bay ──────────────────────────────────────────
    planeMarker: null,
    planeTrail: null,
    planeTrailGlow: null,
    planeAnimFrame: null,
    resizeObserver: null,

    // ── Bản đồ chọn tọa độ thêm sân bay ────────────────────────────
    pickerMap: null,
    pickerMarker: null,

    // Tile OpenStreetMap miễn phí, không cần API key (đã tinh chỉnh màu dịu bằng CSS)
    TILE_URL: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    TILE_ATTR: '&copy; OpenStreetMap contributors',
    hasFittedBounds: false,

    // =========================================================================
    // 1. KHỞI TẠO BẢN ĐỒ CHÍNH
    // =========================================================================
    initMap(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;

        if (this.map) {
            this.map.invalidateSize();
            return;
        }

        this.map = L.map(containerId, {
            center: [22.0, 42.0],
            zoom: 2,
            minZoom: 1,
            worldCopyJump: true
        });

        L.tileLayer(this.TILE_URL, { maxZoom: 18, attribution: this.TILE_ATTR }).addTo(this.map);

        this.baseEdgeLayerGroup = L.layerGroup().addTo(this.map);
        this.baseNodeLayerGroup = L.layerGroup().addTo(this.map);
        this.stepLayerGroup     = L.layerGroup().addTo(this.map);

        if (typeof ResizeObserver !== 'undefined') {
            this.resizeObserver = new ResizeObserver(() => {
                if (this.map) this.map.invalidateSize();
            });
            this.resizeObserver.observe(container);
        }
        setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 200);
    },

    // =========================================================================
    // 2. HÀM TOÁN HỌC HỖ TRỢ (HAVERSINE, ĐƯỜNG CONG BEZIER, GÓC BAY)
    // =========================================================================
    haversine([lat1, lng1], [lat2, lng2]) {
        const R = 6371;
        const toRad = d => d * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 +
                  Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(a));
    },

    /** Tạo đường cong Bezier giữa 2 sân bay (u->v và v->u uốn về 2 phía đối xứng) */
    getCurvedLatLngs(lat1, lng1, lat2, lng2, numPoints = 36) {
        const dLat = lat2 - lat1;
        const dLng = lng2 - lng1;
        const dist = Math.hypot(dLat, dLng);
        if (dist < 0.001) return [[lat1, lng1], [lat2, lng2]];

        const midLat = (lat1 + lat2) / 2;
        const midLng = (lng1 + lng2) / 2;
        const offset = Math.min(11, dist * 0.13);
        const ctrlLat = midLat + (-dLng / dist) * offset;
        const ctrlLng = midLng + (dLat / dist) * offset;

        const pts = [];
        for (let i = 0; i <= numPoints; i++) {
            const t = i / numPoints;
            const inv = 1 - t;
            pts.push([
                inv * inv * lat1 + 2 * inv * t * ctrlLat + t * t * lat2,
                inv * inv * lng1 + 2 * inv * t * ctrlLng + t * t * lng2
            ]);
        }
        return pts;
    },

    calculateBearing(lat1, lng1, lat2, lng2) {
        const toRad = d => d * Math.PI / 180;
        const toDeg = r => r * 180 / Math.PI;
        const dLng = toRad(lng2 - lng1);
        const y = Math.sin(dLng) * Math.cos(toRad(lat2));
        const x = Math.cos(toRad(lat1)) * Math.sin(toRad(lat2)) -
                  Math.sin(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.cos(dLng);
        return (toDeg(Math.atan2(y, x)) + 360) % 360;
    },

    // =========================================================================
    // 3. VẼ ĐỒ THỊ NỀN (TẬP ĐỈNH V & TẬP CUNG E)
    // =========================================================================
    setShowBaseEdges(visible) {
        this.showBaseEdges = !!visible;
        this.redrawBaseEdges();
    },

    renderBaseGraph(vertices, edges, criteria = 'weight') {
        if (!this.map) return;
        this.map.invalidateSize();
        this.stopPlaneAnimation();
        this.baseEdgeLayerGroup.clearLayers();
        this.baseNodeLayerGroup.clearLayers();
        this.stepLayerGroup.clearLayers();

        this.verticesMap = {};
        this.currentEdges = edges || [];
        this.currentCriteria = criteria;

        (vertices || []).forEach(v => {
            if (Number(v.is_active ?? 1) === 1) {
                this.verticesMap[v.code] = { ...v, lat: Number(v.lat), lng: Number(v.lng) };
            }
        });

        this.redrawBaseEdges();

        const allNodes = Object.values(this.verticesMap);
        allNodes.forEach(v => {
            this.drawVertexMarker(this.baseNodeLayerGroup, v, '#ffffff', '#831843', 7);
        });

        // Căn khung bản đồ lần đầu để hiển thị trọn vẹn toàn bộ các sân bay
        if (!this.hasFittedBounds && allNodes.length > 1) {
            const bounds = L.latLngBounds(allNodes.map(v => [v.lat, v.lng]));
            this.map.fitBounds(bounds, { padding: [32, 32], maxZoom: 3 });
            this.hasFittedBounds = true;
        }
    },

    redrawBaseEdges() {
        if (!this.baseEdgeLayerGroup) return;
        this.baseEdgeLayerGroup.clearLayers();
        if (!this.showBaseEdges) return;

        this.currentEdges.forEach(e => {
            if (Number(e.is_active ?? 1) !== 1) return;
            const u = this.verticesMap[e.source];
            const v = this.verticesMap[e.target];
            if (!u || !v) return;

            const isNeg = Number(e.weight) < 0;
            const coords = this.getCurvedLatLngs(u.lat, u.lng, v.lat, v.lng, 22);
            L.polyline(coords, {
                color: isNeg ? '#e11d48' : '#db2777',
                weight: isNeg ? 2 : 1.3,
                opacity: isNeg ? 0.7 : 0.26,
                dashArray: isNeg ? '4, 4' : null
            }).addTo(this.baseEdgeLayerGroup).bindTooltip(
                `<b>${e.flight_no}</b> (${e.source} → ${e.target})<br>` +
                `${e.airline} • Giá: <b>$${e.weight}</b> • Bay: <b>${e.duration}h</b>`,
                { sticky: true, className: 'graph-tooltip' }
            );
        });
    },

    drawVertexMarker(layerGroup, v, fillColor, strokeColor, radius = 8, extraInfo = '') {
        const marker = L.circleMarker([v.lat, v.lng], {
            radius,
            fillColor,
            color: strokeColor,
            weight: 2.5,
            fillOpacity: 1
        }).addTo(layerGroup);

        marker.bindTooltip(`<b>${v.code}</b>`, {
            permanent: true,
            direction: 'top',
            offset: [0, -7],
            className: 'iata-label'
        });

        marker.bindPopup(`
            <div style="font-size:12px; min-width:170px;">
                <div style="font-weight:700; color:#0f172a; font-size:13px;">${v.code} — ${v.name}</div>
                <div style="color:#64748b; margin-top:2px;">${v.city}, ${v.country}</div>
                <div style="font-family:monospace; font-size:11px; color:#94a3b8; margin-top:4px;">(${v.lat.toFixed(4)}, ${v.lng.toFixed(4)})</div>
                ${extraInfo ? `<div style="margin-top:6px; padding-top:6px; border-top:1px solid #e2e8f0; font-family:monospace; color:#1e293b;">${extraInfo}</div>` : ''}
            </div>
        `);
        return marker;
    },

    // =========================================================================
    // 4. VẼ TRẠNG THÁI TỪNG BƯỚC THUẬT TOÁN (STEP-BY-STEP)
    // =========================================================================
    renderStep(stepData, finalPath = [], isFinalStep = false) {
        if (!this.map || !stepData) return;
        this.map.invalidateSize();
        this.stopPlaneAnimation();
        this.baseNodeLayerGroup.clearLayers(); // Tránh trùng lặp nhãn IATA với lớp bước
        this.stepLayerGroup.clearLayers();

        // 4.1. Vẽ các cung đang được thư giãn (Relaxation)
        (stepData.relaxed_edges || []).forEach(r => {
            const u = this.verticesMap[r.from];
            const v = this.verticesMap[r.to];
            if (!u || !v) return;

            const isUpdated = r.status === 'updated';
            const coords = this.getCurvedLatLngs(u.lat, u.lng, v.lat, v.lng);

            L.polyline(coords, {
                color: isUpdated ? '#f59e0b' : '#f43f5e',
                weight: isUpdated ? 3.8 : 2.2,
                opacity: 0.95,
                dashArray: isUpdated ? null : '6, 6'
            }).addTo(this.stepLayerGroup).bindTooltip(
                `<b>Thư giãn ${r.from} → ${r.to}</b><br>` +
                `d[${r.to}]: ${r.old_dist} → <b>${r.new_dist}</b> (${isUpdated ? 'Cập nhật nhãn' : 'Giữ nguyên'})`,
                { sticky: true, className: 'graph-tooltip' }
            );
        });

        // 4.2. Ở bước cuối, tô đậm đường đi tối ưu tìm được
        const fullRouteCoords = [];
        if (isFinalStep && finalPath.length > 1) {
            for (let i = 0; i < finalPath.length - 1; i++) {
                const u = this.verticesMap[finalPath[i]];
                const v = this.verticesMap[finalPath[i + 1]];
                if (!u || !v) continue;

                const segCoords = this.getCurvedLatLngs(u.lat, u.lng, v.lat, v.lng, 48);
                if (i === 0) fullRouteCoords.push(...segCoords);
                else fullRouteCoords.push(...segCoords.slice(1));

                // Viền sáng ngoài + nét chính hồng đậm
                L.polyline(segCoords, { color: '#f9a8d4', weight: 9, opacity: 0.5 }).addTo(this.stepLayerGroup);
                L.polyline(segCoords, { color: '#db2777', weight: 4.5, opacity: 1 }).addTo(this.stepLayerGroup);
            }
        }

        // 4.3. Vẽ lại màu sắc từng đỉnh theo trạng thái nhãn
        const labels = stepData.labels || {};
        Object.values(this.verticesMap).forEach(v => {
            const lb = labels[v.code];
            let fill = '#ffffff', stroke = '#831843', rad = 7;

            if (lb) {
                if (lb.is_u)              { fill = '#f97316'; stroke = '#9a3412'; rad = 10; }
                else if (lb.closed)       { fill = '#a855f7'; stroke = '#581c87'; rad = 8.5; }
                else if (lb.dist !== '∞') { fill = '#fde047'; stroke = '#854d0e'; rad = 8.5; }
            }
            if (isFinalStep && finalPath.includes(v.code)) {
                stroke = '#831843';
                rad = 9.5;
            }

            const info = lb ? `d[${v.code}] = <b>${lb.dist}</b> | prev = <b>${lb.prev}</b>` : '';
            this.drawVertexMarker(this.stepLayerGroup, v, fill, stroke, rad, info);
        });

        // 4.4. Máy bay đứng tại đỉnh u (đang duyệt) hoặc bay lặp theo lộ trình tối ưu (bước cuối)
        if (isFinalStep && fullRouteCoords.length > 1) {
            this.startPlaneAnimation(fullRouteCoords);
        } else if (stepData.current_u && this.verticesMap[stepData.current_u]) {
            this.placeStationaryPlane(stepData.current_u);
        }
    },

    renderDirectPath(pathCodes = []) {
        if (!this.map) return;
        this.map.invalidateSize();
        this.stopPlaneAnimation();
        this.baseNodeLayerGroup.clearLayers();
        this.stepLayerGroup.clearLayers();
        if (pathCodes.length < 2) return;

        const fullRouteCoords = [];
        for (let i = 0; i < pathCodes.length - 1; i++) {
            const u = this.verticesMap[pathCodes[i]];
            const v = this.verticesMap[pathCodes[i + 1]];
            if (!u || !v) continue;

            const segCoords = this.getCurvedLatLngs(u.lat, u.lng, v.lat, v.lng, 48);
            if (i === 0) fullRouteCoords.push(...segCoords);
            else fullRouteCoords.push(...segCoords.slice(1));

            L.polyline(segCoords, { color: '#f9a8d4', weight: 9, opacity: 0.5 }).addTo(this.stepLayerGroup);
            L.polyline(segCoords, { color: '#db2777', weight: 4.5, opacity: 1 }).addTo(this.stepLayerGroup);
        }

        Object.values(this.verticesMap).forEach(v => {
            const idx = pathCodes.indexOf(v.code);
            if (idx === -1) {
                this.drawVertexMarker(this.stepLayerGroup, v, '#ffffff', '#831843', 7);
            } else {
                const fill = (idx === 0 || idx === pathCodes.length - 1) ? '#f97316' : '#a855f7';
                this.drawVertexMarker(this.stepLayerGroup, v, fill, '#581c87', 9.5);
            }
        });

        if (fullRouteCoords.length > 1) {
            this.startPlaneAnimation(fullRouteCoords);
        }
    },

    // =========================================================================
    // 5. ANIMATION MÁY BAY (TỐC ĐỘ ĐỀU THEO KM THỰC TẾ)
    // =========================================================================
    placeStationaryPlane(code) {
        const v = this.verticesMap[code];
        if (!v) return;

        const icon = L.divIcon({
            className: 'plane-icon',
            iconSize: [44, 44],
            iconAnchor: [22, 22],
            html: `<div class="plane-svg-wrap plane-stationary" style="position:relative;">
                <svg viewBox="0 0 24 24" fill="#db2777" stroke="#ffffff" stroke-width="1.2">
                    <path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                </svg>
            </div>`
        });

        this.planeMarker = L.marker([v.lat, v.lng], {
            icon, zIndexOffset: 2000, interactive: false
        }).addTo(this.map);
    },

    startPlaneAnimation(routeCoords, options = {}) {
        const { loop = true, holdAtEnd = 1100, fadeOutMs = 400, flightMs = 4200 } = options;
        if (!this.map || routeCoords.length < 2) return;
        this.stopPlaneAnimation();

        // Tính quãng đường tích lũy (km) để vận tốc máy bay đồng đều trên mọi chặng
        const cumDist = [0];
        for (let i = 1; i < routeCoords.length; i++) {
            cumDist.push(cumDist[i - 1] + this.haversine(routeCoords[i - 1], routeCoords[i]));
        }
        const totalDist = cumDist[cumDist.length - 1];

        const icon = L.divIcon({
            className: 'plane-icon',
            iconSize: [44, 44],
            iconAnchor: [22, 22],
            html: `<div class="plane-svg-wrap" id="active-plane-svg">
                <svg viewBox="0 0 24 24" fill="#db2777" stroke="#ffffff" stroke-width="1.2">
                    <path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                </svg>
            </div>`
        });

        this.planeMarker = L.marker(routeCoords[0], { icon, zIndexOffset: 2000, interactive: false }).addTo(this.map);
        this.planeTrail = L.polyline([routeCoords[0]], { color: '#f9a8d4', weight: 4.5, opacity: 1, lineCap: 'round' }).addTo(this.map);
        this.planeTrailGlow = L.polyline([routeCoords[0]], { color: '#ec4899', weight: 12, opacity: 0.3, lineCap: 'round' }).addTo(this.map);

        let phase = 'flying';
        let phaseStart = performance.now();
        let flightStart = performance.now();

        const setPoseAtDistance = (targetDist) => {
            let i0 = 0;
            while (i0 < cumDist.length - 2 && cumDist[i0 + 1] < targetDist) i0++;
            const i1 = i0 + 1;
            const segLen = cumDist[i1] - cumDist[i0];
            const frac = segLen > 0 ? (targetDist - cumDist[i0]) / segLen : 0;

            const lat = routeCoords[i0][0] + (routeCoords[i1][0] - routeCoords[i0][0]) * frac;
            const lng = routeCoords[i0][1] + (routeCoords[i1][1] - routeCoords[i0][1]) * frac;
            this.planeMarker.setLatLng([lat, lng]);

            const angle = this.calculateBearing(routeCoords[i0][0], routeCoords[i0][1], routeCoords[i1][0], routeCoords[i1][1]);
            const el = document.getElementById('active-plane-svg');
            if (el) el.style.transform = `rotate(${angle}deg)`;

            const trail = routeCoords.slice(0, i0 + 1);
            if (i0 < routeCoords.length - 1) trail.push([lat, lng]);
            this.planeTrail.setLatLngs(trail);
            this.planeTrailGlow.setLatLngs(trail);
        };

        const animate = (now) => {
            if (!this.planeMarker) return;

            if (phase === 'flying') {
                const progress = Math.min(1, (now - flightStart) / flightMs);
                setPoseAtDistance(progress * totalDist);
                if (progress >= 1) {
                    if (loop) { phase = 'holding'; phaseStart = now; }
                    else { this.planeAnimFrame = null; return; }
                }
            } else if (phase === 'holding') {
                if (now - phaseStart > holdAtEnd) { phase = 'fading'; phaseStart = now; }
            } else if (phase === 'fading') {
                const p = Math.min(1, (now - phaseStart) / fadeOutMs);
                this.planeTrail.setStyle({ opacity: 1 - p });
                this.planeTrailGlow.setStyle({ opacity: 0.28 * (1 - p) });
                if (p >= 1) {
                    flightStart = now;
                    this.planeMarker.setLatLng(routeCoords[0]);
                    this.planeTrail.setLatLngs([routeCoords[0]]);
                    this.planeTrailGlow.setLatLngs([routeCoords[0]]);
                    this.planeTrail.setStyle({ opacity: 1 });
                    this.planeTrailGlow.setStyle({ opacity: 0.28 });
                    phase = 'flying';
                }
            }
            this.planeAnimFrame = requestAnimationFrame(animate);
        };

        this.planeAnimFrame = requestAnimationFrame(animate);
    },

    stopPlaneAnimation() {
        if (this.planeAnimFrame) cancelAnimationFrame(this.planeAnimFrame);
        if (this.planeMarker && this.map) this.map.removeLayer(this.planeMarker);
        if (this.planeTrail && this.map) this.map.removeLayer(this.planeTrail);
        if (this.planeTrailGlow && this.map) this.map.removeLayer(this.planeTrailGlow);
        this.planeAnimFrame = null;
        this.planeMarker = null;
        this.planeTrail = null;
        this.planeTrailGlow = null;
    },

    // =========================================================================
    // 6. BẢN ĐỒ NHỎ CHỌN TỌA ĐỘ KHI THÊM SÂN BAY MỚI
    // =========================================================================
    initPickerMap(containerId, onPick) {
        const container = document.getElementById(containerId);
        if (!container) return;

        if (this.pickerMap) {
            setTimeout(() => this.pickerMap.invalidateSize(), 100);
            return;
        }

        this.pickerMap = L.map(containerId, {
            center: [16.0, 106.0],
            zoom: 3,
            minZoom: 2
        });

        L.tileLayer(this.TILE_URL, { maxZoom: 18, attribution: this.TILE_ATTR }).addTo(this.pickerMap);

        this.pickerMap.on('click', (ev) => {
            const lat = Number(ev.latlng.lat.toFixed(4));
            const lng = Number(ev.latlng.lng.toFixed(4));
            this.setPickerMarker(lat, lng, false);
            if (typeof onPick === 'function') onPick(lat, lng);
        });

        if (typeof ResizeObserver !== 'undefined') {
            const obs = new ResizeObserver(() => {
                if (this.pickerMap) this.pickerMap.invalidateSize();
            });
            obs.observe(container);
        }
        setTimeout(() => { if (this.pickerMap) this.pickerMap.invalidateSize(); }, 180);
    },

    setPickerMarker(lat, lng, panTo = true) {
        if (!this.pickerMap || isNaN(lat) || isNaN(lng)) return;
        if (this.pickerMarker) {
            this.pickerMarker.setLatLng([lat, lng]);
        } else {
            this.pickerMarker = L.circleMarker([lat, lng], {
                radius: 8, fillColor: '#db2777', color: '#ffffff', weight: 3, fillOpacity: 1
            }).addTo(this.pickerMap);
        }
        if (panTo) {
            this.pickerMap.setView([lat, lng], Math.max(this.pickerMap.getZoom(), 4), { animate: true });
        }
    }
};
