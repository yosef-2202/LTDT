/**
 * TRỰC QUAN HÓA BẢN ĐỒ LEAFLET & ANIMATION MÁY BAY
 * - Tốc độ máy bay ĐỀU: dùng cumulative haversine distance → progress theo km thực tế
 * - Loop vô hạn: bay → hold → fade → reset → bay lại
 * - Theme hồng (pink-600 là path & plane)
 */
window.GraphMapVisualizer = {
    map: null,
    baseLayerGroup: null,
    stepLayerGroup: null,
    verticesMap: {},
    planeMarker: null,
    planeTrail: null,
    planeTrailGlow: null,
    planeAnimFrame: null,
    resizeObserver: null,

    initMap(containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;

        if (this.map) {
            this.map.invalidateSize();
            return;
        }

        this.map = L.map(containerId, {
            center: [22.0, 65.0],
            zoom: 2,
            minZoom: 2,
            worldCopyJump: true
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(this.map);

        this.baseLayerGroup = L.layerGroup().addTo(this.map);
        this.stepLayerGroup = L.layerGroup().addTo(this.map);
        this.addLegend();

        if (typeof ResizeObserver !== 'undefined') {
            this.resizeObserver = new ResizeObserver(() => {
                if (this.map) this.map.invalidateSize();
            });
            this.resizeObserver.observe(container);
        }
        setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 250);
    },

    addLegend() {
        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = () => {
            const div = L.DomUtil.create('div', 'map-legend');
            div.innerHTML = `
                <div class="font-bold text-pink-900 mb-1">Chú thích Đồ thị</div>
                <div class="lg-row"><span class="lg-dot" style="background:#ffffff"></span> Đỉnh chưa xét</div>
                <div class="lg-row"><span class="lg-dot" style="background:#fde047"></span> Hàng đợi ưu tiên Q</div>
                <div class="lg-row"><span class="lg-dot" style="background:#f97316"></span> Đỉnh đang xét u</div>
                <div class="lg-row"><span class="lg-dot" style="background:#a855f7"></span> Tập đã cố định S</div>
                <div class="lg-row"><span class="lg-line" style="background:#f59e0b"></span> Cạnh đang cập nhật</div>
                <div class="lg-row"><span class="lg-line" style="background:#ef4444"></span> Cạnh bị bỏ qua</div>
                <div class="lg-row"><span class="lg-line" style="background:#db2777; height:4px;"></span> Đường đi tối ưu</div>
                <div class="lg-row"><span class="lg-line" style="background:#f9a8d4; height:4px; box-shadow:0 0 6px #ec4899;"></span> Vệt sáng bay theo</div>
                <div class="lg-row"><span style="display:inline-block;width:12px;text-align:center;color:#db2777;font-weight:900;font-size:13px">✈</span> Máy bay</div>
            `;
            return div;
        };
        legend.addTo(this.map);
    },

    /** Khoảng cách Haversine (km) giữa 2 tọa độ */
    haversine([lat1, lng1], [lat2, lng2]) {
        const R = 6371;
        const toRad = d => d * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 +
                  Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(a));
    },

    getCurvedLatLngs(lat1, lng1, lat2, lng2, numPoints = 40) {
        const dLat = lat2 - lat1;
        const dLng = lng2 - lng1;
        const dist = Math.hypot(dLat, dLng);
        if (dist < 0.001) return [[lat1, lng1], [lat2, lng2]];

        const midLat = (lat1 + lat2) / 2;
        const midLng = (lng1 + lng2) / 2;
        const offset = Math.min(12, dist * 0.14);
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

    /**
     * ⚠️ CHỈ vẽ các đỉnh — KHÔNG vẽ cung xám ở trạng thái nền.
     */
    renderBaseGraph(vertices, edges, criteria = 'weight') {
        if (!this.map) return;
        this.map.invalidateSize();
        this.stopPlaneAnimation();
        this.baseLayerGroup.clearLayers();
        this.stepLayerGroup.clearLayers();
        this.verticesMap = {};

        vertices.forEach(v => {
            if (Number(v.is_active ?? 1) === 1) {
                this.verticesMap[v.code] = {
                    ...v,
                    lat: Number(v.lat),
                    lng: Number(v.lng)
                };
            }
        });

        Object.values(this.verticesMap).forEach(v => {
            this.drawVertexMarker(this.baseLayerGroup, v, '#ffffff', '#831843', 7);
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
            offset: [0, -6],
            className: 'iata-label'
        });

        marker.bindPopup(`
            <div class="text-xs">
                <div class="font-bold text-pink-700 text-sm">${v.code} - ${v.name}</div>
                <div class="text-slate-600">${v.city}, ${v.country}</div>
                <div class="font-mono text-[11px] text-slate-400 mt-1">Tọa độ: (${v.lat}, ${v.lng})</div>
                ${extraInfo ? `<div class="mt-1.5 pt-1.5 border-t font-mono text-slate-800">${extraInfo}</div>` : ''}
            </div>
        `);
        return marker;
    },

    renderStep(stepData, finalPath = [], isFinalStep = false) {
        if (!this.map || !stepData) return;
        this.map.invalidateSize();
        this.stopPlaneAnimation();
        this.stepLayerGroup.clearLayers();

        /* ── Cạnh đang thư giãn ─────────────────────────────────── */
        (stepData.relaxed_edges || []).forEach(r => {
            const u = this.verticesMap[r.from];
            const v = this.verticesMap[r.to];
            if (!u || !v) return;

            const isUpdated = r.status === 'updated';
            const coords = this.getCurvedLatLngs(u.lat, u.lng, v.lat, v.lng);

            L.polyline(coords, {
                color: isUpdated ? '#f59e0b' : '#ef4444',
                weight: isUpdated ? 4 : 2.5,
                opacity: 0.95,
                dashArray: isUpdated ? null : '6, 6'
            }).addTo(this.stepLayerGroup).bindTooltip(
                `<b>Relaxation ${r.from} ➔ ${r.to}</b><br>` +
                `d[${r.to}]: ${r.old_dist} → <b>${r.new_dist}</b> (${isUpdated ? 'Cập nhật' : 'Bỏ qua'})`,
                { sticky: true, className: 'graph-tooltip' }
            );
        });

        /* ── Đường đi tối ưu cố định (bước cuối) ────────────────── */
        const fullRouteCoords = [];
        if (isFinalStep && finalPath.length > 1) {
            for (let i = 0; i < finalPath.length - 1; i++) {
                const u = this.verticesMap[finalPath[i]];
                const v = this.verticesMap[finalPath[i + 1]];
                if (!u || !v) continue;

                const segCoords = this.getCurvedLatLngs(u.lat, u.lng, v.lat, v.lng, 50);
                if (i === 0) fullRouteCoords.push(...segCoords);
                else fullRouteCoords.push(...segCoords.slice(1));

                L.polyline(segCoords, {
                    color: '#db2777',
                    weight: 5,
                    opacity: 1
                }).addTo(this.stepLayerGroup);
            }
        }

        /* ── Đỉnh với màu theo nhãn ─────────────────────────────── */
        const labels = stepData.labels || {};
        Object.values(this.verticesMap).forEach(v => {
            const lb = labels[v.code];
            let fill = '#ffffff', stroke = '#831843', rad = 7;

            if (lb) {
                if (lb.is_u)              { fill = '#f97316'; stroke = '#7c2d12'; rad = 10; }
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

        /* ── MÁY BAY ──────────────────────────────────────────────── */
        if (isFinalStep && fullRouteCoords.length > 1) {
            this.startPlaneAnimation(fullRouteCoords, { loop: true });
        } else if (stepData.current_u && this.verticesMap[stepData.current_u]) {
            this.placeStationaryPlane(stepData.current_u);
        }
    },

    renderDirectPath(pathCodes = []) {
        if (!this.map) return;
        this.map.invalidateSize();
        this.stopPlaneAnimation();
        this.stepLayerGroup.clearLayers();
        if (pathCodes.length < 2) return;

        const fullRouteCoords = [];
        for (let i = 0; i < pathCodes.length - 1; i++) {
            const u = this.verticesMap[pathCodes[i]];
            const v = this.verticesMap[pathCodes[i + 1]];
            if (!u || !v) continue;

            const segCoords = this.getCurvedLatLngs(u.lat, u.lng, v.lat, v.lng, 50);
            if (i === 0) fullRouteCoords.push(...segCoords);
            else fullRouteCoords.push(...segCoords.slice(1));

            L.polyline(segCoords, { color: '#db2777', weight: 5, opacity: 1 })
                .addTo(this.stepLayerGroup);
        }

        pathCodes.forEach((code, idx) => {
            const v = this.verticesMap[code];
            if (!v) return;
            const fill = (idx === 0 || idx === pathCodes.length - 1) ? '#f97316' : '#a855f7';
            this.drawVertexMarker(this.stepLayerGroup, v, fill, '#581c87', 9.5);
        });

        if (fullRouteCoords.length > 1) {
            this.startPlaneAnimation(fullRouteCoords, { loop: true });
        }
    },

    /* ─── MÁY BAY ĐỨNG YÊN TẠI u (bước trung gian) ──────────────── */
    placeStationaryPlane(code) {
        const v = this.verticesMap[code];
        if (!v) return;

        const icon = L.divIcon({
            className: 'plane-icon',
            iconSize: [48, 48],
            iconAnchor: [24, 24],
            html: `<div class="plane-svg-wrap plane-stationary" style="position:relative;">
                <svg viewBox="0 0 24 24" fill="#db2777" stroke="#ffffff" stroke-width="1.2">
                    <path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                </svg>
            </div>`
        });

        this.planeMarker = L.marker([v.lat, v.lng], {
            icon,
            zIndexOffset: 2000,
            interactive: false
        }).addTo(this.map);
    },

    /* ─── MÁY BAY BAY LOOP, TỐC ĐỘ ĐỀU THEO KM THỰC TẾ ─────────── */
    startPlaneAnimation(routeCoords, options = {}) {
        const {
            loop = true,
            holdAtEnd = 1200,
            fadeOutMs = 400,
            flightMs = 4000    // ⏱️ Tổng thời gian bay, dùng chung cho mọi cung → vận tốc đều
        } = options;

        if (!this.map || routeCoords.length < 2) return;
        this.stopPlaneAnimation();

        /* 1. Tính cumulative distance (km) dọc route */
        const cumDist = [0];
        for (let i = 1; i < routeCoords.length; i++) {
            cumDist.push(cumDist[i - 1] + this.haversine(routeCoords[i - 1], routeCoords[i]));
        }
        const totalDist = cumDist[cumDist.length - 1];

        /* 2. Tạo marker + trail */
        const icon = L.divIcon({
            className: 'plane-icon',
            iconSize: [48, 48],
            iconAnchor: [24, 24],
            html: `<div class="plane-svg-wrap" id="active-plane-svg">
                <svg viewBox="0 0 24 24" fill="#db2777" stroke="#ffffff" stroke-width="1.2">
                    <path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                </svg>
            </div>`
        });

        this.planeMarker = L.marker(routeCoords[0], {
            icon, zIndexOffset: 2000, interactive: false
        }).addTo(this.map);

        this.planeTrail = L.polyline([routeCoords[0]], {
            color: '#f9a8d4', weight: 5, opacity: 1,
            lineCap: 'round', lineJoin: 'round'
        }).addTo(this.map);

        this.planeTrailGlow = L.polyline([routeCoords[0]], {
            color: '#ec4899', weight: 14, opacity: 0.3,
            lineCap: 'round', lineJoin: 'round'
        }).addTo(this.map);

        let phase = 'flying';
        let phaseStart = performance.now();
        let flightStart = performance.now();

        const setPoseAtDistance = (targetDist) => {
            // Tìm segment [i0, i1] chứa targetDist
            let i0 = 0;
            while (i0 < cumDist.length - 2 && cumDist[i0 + 1] < targetDist) i0++;
            const i1 = i0 + 1;
            const segLen = cumDist[i1] - cumDist[i0];
            const frac = segLen > 0 ? (targetDist - cumDist[i0]) / segLen : 0;

            const lat = routeCoords[i0][0] + (routeCoords[i1][0] - routeCoords[i0][0]) * frac;
            const lng = routeCoords[i0][1] + (routeCoords[i1][1] - routeCoords[i0][1]) * frac;

            this.planeMarker.setLatLng([lat, lng]);

            const angle = this.calculateBearing(
                routeCoords[i0][0], routeCoords[i0][1],
                routeCoords[i1][0], routeCoords[i1][1]
            );
            const el = document.getElementById('active-plane-svg');
            if (el) el.style.transform = `rotate(${angle}deg)`;

            // Trail mọc dần
            const trail = routeCoords.slice(0, i0 + 1);
            if (i0 < routeCoords.length - 1) trail.push([lat, lng]);
            this.planeTrail.setLatLngs(trail);
            this.planeTrailGlow.setLatLngs(trail);
        };

        const animate = (now) => {
            if (!this.planeMarker) return;

            if (phase === 'flying') {
                const elapsed = now - flightStart;
                const progress = Math.min(1, elapsed / flightMs);
                const targetDist = progress * totalDist;

                setPoseAtDistance(targetDist);

                if (progress >= 1) {
                    if (loop) {
                        phase = 'holding';
                        phaseStart = now;
                    } else {
                        this.planeAnimFrame = null;
                        return;
                    }
                }
            } else if (phase === 'holding') {
                if (now - phaseStart > holdAtEnd) {
                    phase = 'fading';
                    phaseStart = now;
                }
            } else if (phase === 'fading') {
                const p = Math.min(1, (now - phaseStart) / fadeOutMs);
                this.planeTrail.setStyle({ opacity: 1 - p });
                this.planeTrailGlow.setStyle({ opacity: 0.3 * (1 - p) });

                if (p >= 1) {
                    // Reset
                    flightStart = now;
                    this.planeMarker.setLatLng(routeCoords[0]);
                    this.planeTrail.setLatLngs([routeCoords[0]]);
                    this.planeTrailGlow.setLatLngs([routeCoords[0]]);
                    this.planeTrail.setStyle({ opacity: 1 });
                    this.planeTrailGlow.setStyle({ opacity: 0.3 });
                    const el = document.getElementById('active-plane-svg');
                    if (el) el.style.transform = 'rotate(0deg)';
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
    }
};