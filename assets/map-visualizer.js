/**
 * TRỰC QUAN HÓA BẢN ĐỒ LEAFLET & ANIMATION MÁY BAY
 */
window.GraphMapVisualizer = {
    map: null,
    baseLayerGroup: null,
    stepLayerGroup: null,
    verticesMap: {},
    planeMarker: null,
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

        // Tự động cập nhật kích thước bản đồ khi khung chứa thay đổi (fix lỗi map trắng/ẩn trên mobile & desktop)
        if (typeof ResizeObserver !== 'undefined') {
            this.resizeObserver = new ResizeObserver(() => {
                if (this.map) this.map.invalidateSize();
            });
            this.resizeObserver.observe(container);
        }
        setTimeout(() => {
            if (this.map) this.map.invalidateSize();
        }, 250);
    },

    addLegend() {
        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = () => {
            const div = L.DomUtil.create('div', 'map-legend');
            div.innerHTML = `
                <div class="font-bold text-slate-700 mb-1">Chú thích Đồ thị</div>
                <div class="lg-row"><span class="lg-dot" style="background:#ffffff"></span> Đỉnh chưa xét</div>
                <div class="lg-row"><span class="lg-dot" style="background:#fde047"></span> Hàng đợi ưu tiên Q</div>
                <div class="lg-row"><span class="lg-dot" style="background:#f97316"></span> Đỉnh đang xét u</div>
                <div class="lg-row"><span class="lg-dot" style="background:#10b981"></span> Tập đã cố định S</div>
                <div class="lg-row"><span class="lg-line" style="background:#f59e0b"></span> Cạnh đang cập nhật</div>
                <div class="lg-row"><span class="lg-line" style="background:#ef4444"></span> Cạnh bị bỏ qua</div>
                <div class="lg-row"><span class="lg-line" style="background:#0d9488; height:4px;"></span> Đường đi tối ưu</div>
            `;
            return div;
        };
        legend.addTo(this.map);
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
            const lat = inv * inv * lat1 + 2 * inv * t * ctrlLat + t * t * lat2;
            const lng = inv * inv * lng1 + 2 * inv * t * ctrlLng + t * t * lng2;
            pts.push([lat, lng]);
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

        edges.forEach(e => {
            if (Number(e.is_active ?? 1) !== 1) return;
            const u = this.verticesMap[e.source];
            const v = this.verticesMap[e.target];
            if (!u || !v) return;

            const coords = this.getCurvedLatLngs(u.lat, u.lng, v.lat, v.lng);
            const poly = L.polyline(coords, {
                color: '#64748b',
                weight: 2,
                opacity: 0.6
            }).addTo(this.baseLayerGroup);

            const wText = criteria === 'duration' ? `${e.duration}h` : `$${e.weight}`;
            poly.bindTooltip(
                `<b>${e.source} ➔ ${e.target}</b> (${e.flight_no || 'FL'})<br>` +
                `Hãng: ${e.airline}<br>Giá: <b>$${e.weight}</b> • Thời gian: <b>${e.duration}h</b><br>` +
                `Trọng số w(u,v): <b>${wText}</b>`,
                { sticky: true, className: 'graph-tooltip' }
            );
        });

        Object.values(this.verticesMap).forEach(v => {
            this.drawVertexMarker(this.baseLayerGroup, v, '#ffffff', '#0f172a', 7);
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
                <div class="font-bold text-teal-700 text-sm">${v.code} - ${v.name}</div>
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
                    color: '#0d9488',
                    weight: 5,
                    opacity: 1
                }).addTo(this.stepLayerGroup);
            }
        }

        const labels = stepData.labels || {};
        Object.values(this.verticesMap).forEach(v => {
            const lb = labels[v.code];
            let fill = '#ffffff';
            let stroke = '#1e293b';
            let rad = 7;

            if (lb) {
                if (lb.is_u) {
                    fill = '#f97316';
                    stroke = '#7c2d12';
                    rad = 10;
                } else if (lb.closed) {
                    fill = '#10b981';
                    stroke = '#064e3b';
                    rad = 8.5;
                } else if (lb.dist !== '∞') {
                    fill = '#fde047';
                    stroke = '#854d0e';
                    rad = 8.5;
                }
            }

            if (isFinalStep && finalPath.includes(v.code)) {
                stroke = '#0f766e';
                rad = 9.5;
            }

            const info = lb ? `d[${v.code}] = <b>${lb.dist}</b> | prev = <b>${lb.prev}</b>` : '';
            this.drawVertexMarker(this.stepLayerGroup, v, fill, stroke, rad, info);
        });

        if (fullRouteCoords.length > 1) {
            this.startPlaneAnimation(fullRouteCoords);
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

            L.polyline(segCoords, {
                color: '#0d9488',
                weight: 5,
                opacity: 1
            }).addTo(this.stepLayerGroup);
        }

        pathCodes.forEach((code, idx) => {
            const v = this.verticesMap[code];
            if (!v) return;
            const fill = (idx === 0 || idx === pathCodes.length - 1) ? '#f97316' : '#10b981';
            this.drawVertexMarker(this.stepLayerGroup, v, fill, '#064e3b', 9.5);
        });

        if (fullRouteCoords.length > 1) {
            this.startPlaneAnimation(fullRouteCoords);
        }
    },

    startPlaneAnimation(routeCoords) {
        if (!this.map || routeCoords.length < 2) return;

        const planeIcon = L.divIcon({
            className: 'plane-icon',
            iconSize: [34, 34],
            iconAnchor: [17, 17],
            html: `<div class="plane-svg-wrap" id="active-plane-svg">
                <svg viewBox="0 0 24 24" fill="#0f766e" stroke="#ffffff" stroke-width="1.4">
                    <path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                </svg>
            </div>`
        });

        this.planeMarker = L.marker(routeCoords[0], { icon: planeIcon, zIndexOffset: 1000 }).addTo(this.map);

        let idx = 0;
        const speed = 0.35;
        const animate = () => {
            if (!this.planeMarker) return;
            idx += speed;
            if (idx >= routeCoords.length - 1) idx = 0;

            const i0 = Math.floor(idx);
            const i1 = Math.min(i0 + 1, routeCoords.length - 1);
            const frac = idx - i0;

            const lat = routeCoords[i0][0] + (routeCoords[i1][0] - routeCoords[i0][0]) * frac;
            const lng = routeCoords[i0][1] + (routeCoords[i1][1] - routeCoords[i0][1]) * frac;
            this.planeMarker.setLatLng([lat, lng]);

            const angle = this.calculateBearing(routeCoords[i0][0], routeCoords[i0][1], routeCoords[i1][0], routeCoords[i1][1]);
            const el = document.getElementById('active-plane-svg');
            if (el) el.style.transform = `rotate(${angle}deg)`;

            this.planeAnimFrame = requestAnimationFrame(animate);
        };
        this.planeAnimFrame = requestAnimationFrame(animate);
    },

    stopPlaneAnimation() {
        if (this.planeAnimFrame) cancelAnimationFrame(this.planeAnimFrame);
        if (this.planeMarker && this.map) this.map.removeLayer(this.planeMarker);
        this.planeAnimFrame = null;
        this.planeMarker = null;
    }
};