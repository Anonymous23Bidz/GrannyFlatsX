import { loadGoogleMapsPlaces } from '../utils/google-maps-places.js';

if (!window.propertyCheckFormScriptLoaded) {
    window.propertyCheckFormScriptLoaded = true;

    const $ = (id) => document.getElementById(id);
    const showErr = (id, msg) => {
        const el = $(id);
        if (!el) return;
        if (msg) el.textContent = msg;
        el.classList.add('show');
    };
    const hideErr = (id) => $(id)?.classList.remove('show');
    const setEnabled = (btn, on) => {
        btn.disabled = !on;
        btn.style.opacity = on ? '1' : '0.4';
    };
    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    const OWNER_POINTS = { 'I own it': 30, 'Buying it': 20, 'Family owns it': 20, 'I rent': 0 };
    const TIMING_POINTS = { 'ASAP': 60, '1-3 months': 45, '3-6 months': 25, 'Researching': 0 };
    const SETBACKS = { front: 0, side: 0.9, rear: 3 };

    const FORCE_NSW_FAIL = false;

    const SKELETON_VALUE_IDS = ['res-zoning', 'res-lotsize', 'res-min-lotsize', 'res-bushfire'];

    const NSW_TIMEOUT_MS = 12000;
    const NSW_ELEVATION_TIMEOUT_MS = 7000;
    const NSW_RETRIES = 1;
    const TOTAL_NSW_LAYERS = 6;
    const SUBMIT_WAIT_MS = 5000;
    const SUBMIT_TIMEOUT_MS = 30000;
    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    const FRONTAGE_SHARED_TOL_M = 0.6;
    const BATTLEAXE_MAX_FRONTAGE_M = 6;
    const BATTLEAXE_MIN_STRIP_M = 6;
    const BODY_SQUARE_M = 12;
    const FLAT_FALL_M = 0.3;
    const FRONTAGE_COLOR = '#0a5cff';

    const nswCache = new Map();

    async function fetchJson(url, options, timeoutMs) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeoutMs);

        try {
            const response = await fetch(url, { ...options, signal: controller.signal });
            let json;
            try {
                json = await response.json();
            } catch (parseError) {
                const err = new Error('The property-data service returned an invalid response.');
                err.status = response.status;
                throw err;
            }
            return { response, json };
        } catch (error) {
            if (error.name === 'AbortError') throw new Error('The property-data request timed out.');
            throw error;
        } finally {
            clearTimeout(timer);
        }
    }

    function makeLocalProjection(points) {
        const lat0 = points.reduce((s, p) => s + p.lat, 0) / points.length;
        const lng0 = points.reduce((s, p) => s + p.lng, 0) / points.length;
        const kx = 111320 * Math.cos(lat0 * Math.PI / 180);
        const ky = 111132;
        return {
            toXY: (p) => ({ x: (p.lng - lng0) * kx, y: (p.lat - lat0) * ky }),
            toLL: (p) => ({ lat: lat0 + p.y / ky, lng: lng0 + p.x / kx })
        };
    }

    function signedArea(poly) {
        let a = 0;
        for (let i = 0; i < poly.length; i++) {
            const p = poly[i], q = poly[(i + 1) % poly.length];
            a += p.x * q.y - q.x * p.y;
        }
        return a / 2;
    }

    function clipToInsideOfEdge(poly, a, b, d) {
        const ex = b.x - a.x, ey = b.y - a.y, len = Math.hypot(ex, ey);
        const dist = (p) => (ex * (p.y - a.y) - ey * (p.x - a.x)) / len - d;
        const out = [];
        for (let i = 0; i < poly.length; i++) {
            const p = poly[i], q = poly[(i + 1) % poly.length];
            const dp = dist(p), dq = dist(q);
            if (dp >= 0) out.push(p);
            if ((dp >= 0) !== (dq >= 0)) {
                const t = dp / (dp - dq);
                out.push({ x: p.x + (q.x - p.x) * t, y: p.y + (q.y - p.y) * t });
            }
        }
        return out;
    }

    function findFrontEdge(poly, addrXY) {
        const edges = poly.map((p, i) => {
            const q = poly[(i + 1) % poly.length];
            return { i, len: Math.hypot(q.x - p.x, q.y - p.y), mid: { x: (p.x + q.x) / 2, y: (p.y + q.y) / 2 } };
        }).filter((e) => e.len > 4);

        if (!edges.length) return 0;

        const candidates = edges.sort((a, b) => a.len - b.len).slice(0, 2);
        const distToAddr = (e) => Math.hypot(e.mid.x - addrXY.x, e.mid.y - addrXY.y);
        return candidates.sort((a, b) => distToAddr(a) - distToAddr(b))[0].i;
    }

    function buildSetbackPolygon(poly, frontIdx) {
        const n = poly.length;
        const f1 = poly[frontIdx], f2 = poly[(frontIdx + 1) % n];
        const fl = Math.hypot(f2.x - f1.x, f2.y - f1.y);
        const frontOut = { x: (f2.y - f1.y) / fl, y: -(f2.x - f1.x) / fl };

        let result = poly.slice();
        for (let i = 0; i < n; i++) {
            const a = poly[i], b = poly[(i + 1) % n];
            const el = Math.hypot(b.x - a.x, b.y - a.y);
            if (!el) continue;

            const out = { x: (b.y - a.y) / el, y: -(b.x - a.x) / el };
            const dot = out.x * frontOut.x + out.y * frontOut.y;

            const d = i === frontIdx ? SETBACKS.front
                : dot < -0.7 ? SETBACKS.rear
                    : dot > 0.7 ? SETBACKS.front
                        : SETBACKS.side;

            if (d > 0) result = clipToInsideOfEdge(result, a, b, d);
            if (result.length < 3) return null;
        }
        return result;
    }

    function prepareLotPoly(paths) {
        const ring = paths[0].slice();
        const first = ring[0], last = ring[ring.length - 1];
        if (ring.length > 3 && first.lat === last.lat && first.lng === last.lng) ring.pop();
        if (ring.length < 3) return null;

        const proj = makeLocalProjection(ring);
        const poly = ring.map(proj.toXY);
        if (signedArea(poly) < 0) poly.reverse();
        return { proj, poly };
    }

    function getSetbackPath(paths, addr, frontIdx) {
        const lot = prepareLotPoly(paths);
        if (!lot) return null;
        const { proj, poly } = lot;

        const idx = Number.isInteger(frontIdx) ? frontIdx : findFrontEdge(poly, proj.toXY(addr));
        const inner = buildSetbackPolygon(poly, idx);
        if (!inner) return null;

        const path = inner.map(proj.toLL);
        path.push(path[0]);
        return path;
    }

    function pickExtremes(points) {
        if (points.length < 2) return null;

        const highest = points.reduce((a, b) => (a.elevation > b.elevation ? a : b));
        const lowest = points.reduce((a, b) => (a.elevation < b.elevation ? a : b));
        const fall = highest.elevation - lowest.elevation;

        return fall < 0.1 ? null : { highest, lowest, fall };
    }

    function getElevationPoints(elevationData) {
        const features = elevationData?.features || [];

        return features.map((feature) => {
            const attributes = feature.attributes || {};
            const geometry = feature.geometry || {};
            const key = Object.keys(attributes).find((k) => /^(elevation|elev|spotheight|spot_height|height|rl|ahd)$/i.test(k));
            const elevation = key ? Number(attributes[key]) : Number(geometry.z);
            const lng = Number(geometry.x);
            const lat = Number(geometry.y);

            return [elevation, lng, lat].every(Number.isFinite) ? { elevation, lat, lng } : null;
        }).filter(Boolean);
    }

    function getLotSlope(elevationData) {
        const points = getElevationPoints(elevationData);

        if (!points.length) {
            console.warn('No elevation features returned by NSW API.');
            return null;
        }

        return pickExtremes(points);
    }

    function getLotSlopeFromGoogle(paths) {
        return new Promise((resolve) => {
            if (!window.google?.maps?.ElevationService) return resolve(null);

            const ring = paths[0].slice(0, -1);
            if (ring.length < 3) return resolve(null);

            const step = Math.max(1, Math.ceil(ring.length / 20));
            const samples = ring.filter((_, i) => i % step === 0);
            samples.push(ring.reduce(
                (acc, p) => ({ lat: acc.lat + p.lat / ring.length, lng: acc.lng + p.lng / ring.length }),
                { lat: 0, lng: 0 }
            ));

            const guard = setTimeout(() => {
                console.warn('Google elevation timed out.');
                resolve(null);
            }, 6000);

            try {
                new google.maps.ElevationService().getElevationForLocations({ locations: samples }, (results, status) => {
                    clearTimeout(guard);

                    if (status !== 'OK' || !results || results.length < 2) {
                        console.warn('Google elevation failed:', status);
                        return resolve(null);
                    }

                    resolve(pickExtremes(results.map((r) => ({
                        elevation: r.elevation,
                        lat: r.location.lat(),
                        lng: r.location.lng()
                    }))));
                });
            } catch (error) {
                clearTimeout(guard);
                console.warn('Google elevation threw:', error);
                resolve(null);
            }
        });
    }

    function insetSlopeLine(highest, lowest, paddingMeters) {
        const spherical = google.maps.geometry.spherical;
        const from = new google.maps.LatLng(highest.lat, highest.lng);
        const to = new google.maps.LatLng(lowest.lat, lowest.lng);
        const heading = spherical.computeHeading(from, to);
        const padding = Math.min(paddingMeters, spherical.computeDistanceBetween(from, to) * 0.2);

        return [
            spherical.computeOffset(from, padding, heading).toJSON(),
            spherical.computeOffset(to, padding, heading + 180).toJSON()
        ];
    }

    function pointInPoly(pt, poly) {
        let inside = false;
        for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
            const a = poly[i], b = poly[j];
            if ((a.y > pt.y) !== (b.y > pt.y) && pt.x < ((b.x - a.x) * (pt.y - a.y)) / (b.y - a.y) + a.x) inside = !inside;
        }
        return inside;
    }

    function distPointSeg(p, a, b) {
        const dx = b.x - a.x, dy = b.y - a.y, l2 = dx * dx + dy * dy;
        const t = l2 ? Math.max(0, Math.min(1, ((p.x - a.x) * dx + (p.y - a.y) * dy) / l2)) : 0;
        return Math.hypot(p.x - (a.x + t * dx), p.y - (a.y + t * dy));
    }

    const angleDiff = (a, b) => {
        let d = a - b;
        while (d > Math.PI) d -= 2 * Math.PI;
        while (d < -Math.PI) d += 2 * Math.PI;
        return Math.abs(d);
    };

    function bboxPolygon(rings, buffer) {
        const pts = rings.flat();
        const lngs = pts.map((p) => p[0]), lats = pts.map((p) => p[1]);
        const x0 = Math.min(...lngs) - buffer, x1 = Math.max(...lngs) + buffer;
        const y0 = Math.min(...lats) - buffer, y1 = Math.max(...lats) + buffer;
        return { rings: [[[x0, y0], [x1, y0], [x1, y1], [x0, y1], [x0, y0]]], spatialReference: { wkid: 7844 } };
    }

    function lotAreaM2(rings) {
        const proj = makeLocalProjection(rings[0].map((p) => ({ lng: p[0], lat: p[1] })));
        const total = rings.reduce((sum, ring) =>
            sum + signedArea(ring.map((p) => proj.toXY({ lng: p[0], lat: p[1] }))), 0);
        return Math.abs(total);
    }

    function interiorPoint(poly) {
        const a = signedArea(poly);
        if (!a) return poly[0];

        let cx = 0, cy = 0;
        for (let i = 0; i < poly.length; i++) {
            const p = poly[i], q = poly[(i + 1) % poly.length];
            const f = p.x * q.y - q.x * p.y;
            cx += (p.x + q.x) * f;
            cy += (p.y + q.y) * f;
        }
        const c = { x: cx / (6 * a), y: cy / (6 * a) };
        if (pointInPoly(c, poly)) return c;

        const xs = [];
        poly.forEach((p, i) => {
            const q = poly[(i + 1) % poly.length];
            if ((p.y > c.y) !== (q.y > c.y)) xs.push(p.x + ((c.y - p.y) * (q.x - p.x)) / (q.y - p.y));
        });
        xs.sort((m, n) => m - n);

        let best = null;
        for (let k = 0; k + 1 < xs.length; k += 2) {
            if (!best || xs[k + 1] - xs[k] > best.w) best = { w: xs[k + 1] - xs[k], x: (xs[k] + xs[k + 1]) / 2 };
        }
        return best ? { x: best.x, y: c.y } : poly[0];
    }

    function analyseBoundary(poly, neighbourRings, addrXY) {
        const segs = [];
        neighbourRings.forEach((r) => r.forEach((p, i) => segs.push([p, r[(i + 1) % r.length]])));
        if (!segs.length) return null;   // can't tell without neighbours

        const edges = poly.map((p, i) => {
            const q = poly[(i + 1) % poly.length];
            const len = Math.hypot(q.x - p.x, q.y - p.y);
            let shared = 1;

            if (len > 0.01) {
                const steps = Math.max(3, Math.ceil(len));
                let hit = 0;
                for (let s = 0; s <= steps; s++) {
                    const t = s / steps;
                    const pt = { x: p.x + (q.x - p.x) * t, y: p.y + (q.y - p.y) * t };
                    if (segs.some(([a, b]) => distPointSeg(pt, a, b) <= FRONTAGE_SHARED_TOL_M)) hit++;
                }
                shared = hit / (steps + 1);
            }

            return { i, p, q, len, bearing: Math.atan2(q.y - p.y, q.x - p.x), road: len > 0.01 && shared < 0.25 };
        });

        const start = edges.findIndex((e) => !e.road);
        if (start < 0 || !edges.some((e) => e.road)) return null;

        const ordered = edges.slice(start + 1).concat(edges.slice(0, start + 1));
        const sides = [];
        let cur = null, prev = null;

        ordered.forEach((e) => {
            if (!e.road) { cur = null; prev = null; return; }
            const turn = prev ? angleDiff(e.bearing, prev.bearing) : 0;

            if (cur && turn < (40 * Math.PI) / 180) {
                cur.edges.push(e);
                cur.length += e.len;
                prev = e;
            } else if (cur && e.len < 5) {
                // short splayed corner: skip
            } else {
                cur = { edges: [e], length: e.len };
                sides.push(cur);
                prev = e;
            }
        });

        const long = sides.filter((s) => s.length >= 5);
        const use = long.length ? long : sides;
        if (!use.length) return null;

        use.forEach((s) => { s.main = s.edges.reduce((a, b) => (b.len > a.len ? b : a)); });

        const distToAddr = (s) => Math.hypot(
            (s.main.p.x + s.main.q.x) / 2 - addrXY.x,
            (s.main.p.y + s.main.q.y) / 2 - addrXY.y
        );
        const primary = use.slice().sort((a, b) => distToAddr(a) - distToAddr(b))[0];

        return { sides: use, primary, frontIdx: primary.main.i };
    }

    function chordWidth(poly, o, d) {
        const ts = [];
        for (let i = 0; i < poly.length; i++) {
            const a = poly[i], b = poly[(i + 1) % poly.length];
            const ex = b.x - a.x, ey = b.y - a.y;
            const den = d.x * ey - d.y * ex;
            if (Math.abs(den) < 1e-9) continue;

            const t = ((a.x - o.x) * ey - (a.y - o.y) * ex) / den;
            const w = ((a.x - o.x) * d.y - (a.y - o.y) * d.x) / den;
            if (w >= 0 && w < 1) ts.push(t);
        }
        ts.sort((m, n) => m - n);

        for (let k = 0; k + 1 < ts.length; k += 2) {
            if (ts[k] <= 0 && ts[k + 1] >= 0) return ts[k + 1] - ts[k];
        }
        return 0;
    }

    function analyseStrip(poly, edge) {
        const len = Math.hypot(edge.q.x - edge.p.x, edge.q.y - edge.p.y);
        const u = { x: (edge.q.x - edge.p.x) / len, y: (edge.q.y - edge.p.y) / len };
        const v = { x: -u.y, y: u.x };   // inward, because the polygon is counter-clockwise
        const mid = { x: (edge.p.x + edge.q.x) / 2, y: (edge.p.y + edge.q.y) / 2 };
        const at = (d) => ({ x: mid.x + v.x * d, y: mid.y + v.y * d });

        const w0 = chordWidth(poly, at(0.5), u);
        if (w0 <= 0) return { u, v, mid, frontWidth: 0, minWidth: 0, widened: false, length: 0 };

        const limit = Math.max(w0 * 1.6, w0 + 2);
        let minW = w0, widened = false, length = 0;

        for (let d = 0.5; d <= 80; d += 0.5) {
            const w = chordWidth(poly, at(d), u);
            if (w <= 0) break;
            if (w > limit) { widened = true; length = d; break; }
            minW = Math.min(minW, w);
        }

        return { u, v, mid, frontWidth: w0, minWidth: minW, widened, length };
    }

    function fitsSquare(poly, size) {
        const c = poly.reduce((s, p) => ({ x: s.x + p.x / poly.length, y: s.y + p.y / poly.length }), { x: 0, y: 0 });
        const eps = 0.01;

        for (let deg = 0; deg < 90; deg += 5) {
            const r = (deg * Math.PI) / 180, cos = Math.cos(r), sin = Math.sin(r);
            const rp = poly.map((p) => ({
                x: (p.x - c.x) * cos + (p.y - c.y) * sin,
                y: -(p.x - c.x) * sin + (p.y - c.y) * cos
            }));
            const xs = rp.map((p) => p.x), ys = rp.map((p) => p.y);

            for (let x = Math.min(...xs); x <= Math.max(...xs) - size + 1e-6; x += 0.5) {
                for (let y = Math.min(...ys); y <= Math.max(...ys) - size + 1e-6; y += 0.5) {
                    const x0 = x + eps, x1 = x + size - eps, y0 = y + eps, y1 = y + size - eps;
                    const xm = (x0 + x1) / 2, ym = (y0 + y1) / 2;
                    const pts = [[x0, y0], [x1, y0], [x1, y1], [x0, y1], [xm, y0], [x1, ym], [xm, y1], [x0, ym], [xm, ym]];

                    if (!pts.every(([px, py]) => pointInPoly({ x: px, y: py }, rp))) continue;
                    if (rp.some((p) => p.x > x0 && p.x < x1 && p.y > y0 && p.y < y1)) continue;
                    return true;
                }
            }
        }
        return false;
    }

    function gridInside(poly, maxPts) {
        const xs = poly.map((p) => p.x), ys = poly.map((p) => p.y);
        const step = Math.max(2, Math.sqrt(Math.abs(signedArea(poly)) / maxPts));
        const pts = [];

        for (let x = Math.min(...xs) + step / 2; x < Math.max(...xs); x += step) {
            for (let y = Math.min(...ys) + step / 2; y < Math.max(...ys); y += step) {
                if (pointInPoly({ x, y }, poly)) pts.push({ x, y });
            }
        }
        return pts;
    }

    function googleElevations(latLngs) {
        return new Promise((resolve) => {
            if (!window.google?.maps?.ElevationService || !latLngs.length) return resolve(null);

            const guard = setTimeout(() => resolve(null), 6000);
            try {
                new google.maps.ElevationService().getElevationForLocations({ locations: latLngs }, (res, status) => {
                    clearTimeout(guard);
                    resolve(status === 'OK' && res && res.length === latLngs.length ? res.map((r) => r.elevation) : null);
                });
            } catch (error) {
                clearTimeout(guard);
                resolve(null);
            }
        });
    }

    function fallMetrics(samples, poly, rearPoly, mid, u, v) {
        const pts = samples.map((p) => ({
            ...p,
            s: (p.x - mid.x) * u.x + (p.y - mid.y) * u.y,
            t: (p.x - mid.x) * v.x + (p.y - mid.y) * v.y
        }));
        const lotS = poly.map((p) => (p.x - mid.x) * u.x + (p.y - mid.y) * u.y);
        const lotT = poly.map((p) => (p.x - mid.x) * v.x + (p.y - mid.y) * v.y);
        const width = Math.max(...lotS) - Math.min(...lotS);
        const depth = Math.max(...lotT);

        const rear = pts.filter((p) => pointInPoly(p, rearPoly));
        const fallRear = rear.length >= 2
            ? Math.max(...rear.map((p) => p.z)) - Math.min(...rear.map((p) => p.z))
            : null;

        if (pts.length < 4) return { fallRear, direction: '' };

        const n = pts.length;
        const ms = pts.reduce((s, p) => s + p.s, 0) / n;
        const mt = pts.reduce((s, p) => s + p.t, 0) / n;
        const mz = pts.reduce((s, p) => s + p.z, 0) / n;

        let sss = 0, stt = 0, sst = 0, ssz = 0, stz = 0;
        pts.forEach((p) => {
            const ds = p.s - ms, dt = p.t - mt, dz = p.z - mz;
            sss += ds * ds; stt += dt * dt; sst += ds * dt; ssz += ds * dz; stz += dt * dz;
        });

        const det = sss * stt - sst * sst;
        if (Math.abs(det) < 1e-6) return { fallRear, direction: '' };

        const a = (ssz * stt - stz * sst) / det;
        const b = (stz * sss - ssz * sst) / det;
        const alongDepth = Math.abs(b) * depth;
        const alongWidth = Math.abs(a) * width;

        let direction;
        if (Math.max(alongDepth, alongWidth) < FLAT_FALL_M) direction = 'Flat';
        else if (alongDepth >= alongWidth) direction = b > 0 ? 'To street' : 'To rear';
        else direction = 'To side';

        return { fallRear, direction };
    }


    const ZONE_GROUPS = [
        { group: 'CDC zones', result: 'Can go to the CDC checks', reason: 'ZONE_CDC', zones: ['R1', 'R2', 'R3', 'R4'] },
        { group: 'DA zones', result: 'DA PATHWAY', reason: 'ZONE_DA', zones: ['R5', 'RU1', 'RU2', 'RU4', 'RU5', 'C4'] },
        {
            group: 'Not suitable', result: 'NOT SUITABLE', reason: 'ZONE_PROHIBITED',
            zones: ['C1', 'C2', 'C3', 'E2', 'E3', 'E4', 'E5', 'IN1', 'IN2', 'IN3', 'RE1', 'RE2',
                'SP1', 'SP2', 'SP3', 'SP4', 'SP5', 'W1', 'W2', 'W3', 'W4']
        }
    ];

    function getZoneResult(code) {
        const zone = String(code || '').trim().toUpperCase();
        if (!zone) return { zone: '', group: 'Not covered', result: 'SITE VISIT NEEDED', reason: 'MISSING_zone' };

        const hit = ZONE_GROUPS.find((g) => g.zones.includes(zone));
        return hit
            ? { zone, group: hit.group, result: hit.result, reason: hit.reason }
            : { zone, group: 'Not covered', result: 'SITE VISIT NEEDED', reason: 'ZONE_NOT_COVERED' };
    }

    const CUSTOMER_WORDING = {
        'CDC PATHWAY': 'Good news. Your property may suit a fast-track approval.',
        'CDC WITH CHECKS': 'Your property may suit a fast-track approval. We will confirm one or more items at your free site visit.',
        'DA PATHWAY': 'Your property may suit a granny flat through a council application.',
        'SITE VISIT NEEDED': 'Some information about your property was not available online, so we could not complete the check. A member of our sales team will contact you about your site and arrange a free visit.',
        'NOT SUITABLE': 'A standard granny flat may not suit this property. Call us to talk through other options.'
    };

    const PRIORITY_BY_RESULT = { 'DA PATHWAY': 'P3', 'SITE VISIT NEEDED': 'P4', 'NOT SUITABLE': 'X' };


    function runDecision(i) {
        const reasons = [];
        const add = (step, result, code) => reasons.push({ step, result, code });
        const num = (v) => (v === null || v === undefined || v === '' || !Number.isFinite(Number(v)) ? null : Number(v));

        const lotSize = num(i.lotSize) === null ? null : Math.round(num(i.lotSize));
        const frontage = num(i.frontage) === null ? null : Math.round(num(i.frontage) * 10) / 10;
        const laneway = num(i.lanewayWidth) === null ? null : Math.round(num(i.lanewayWidth) * 10) / 10;
        const fall = num(i.fall) === null ? null : Math.round(num(i.fall) * 100) / 100;

        const zone = String(i.zone || '').trim().toUpperCase();
        const zoneInfo = getZoneResult(zone);
        const lotType = i.lotType || '';

        if (!i.hasBoundary) add(1, 'SITE VISIT NEEDED', 'MISSING_lot_boundary');
        if (lotSize === null) add(1, 'SITE VISIT NEEDED', 'MISSING_lot_size');
        if (!zone) add(1, 'SITE VISIT NEEDED', 'MISSING_zone');

        if (zoneInfo.group === 'Not suitable') add(2, 'NOT SUITABLE', 'ZONE_PROHIBITED');
        if (i.titleType === 'Strata' || i.titleType === 'Community') add(3, 'NOT SUITABLE', 'TITLE_STRATA');
        if (lotSize !== null && lotSize < 300) add(4, 'NOT SUITABLE', 'LOT_UNDER_300');
        if (zone && zoneInfo.group === 'Not covered') add(5, 'SITE VISIT NEEDED', 'ZONE_NOT_COVERED');

        if (zoneInfo.group === 'DA zones') add(6, 'DA PATHWAY', 'ZONE_DA');
        if (lotSize !== null && lotSize < 450) add(7, 'DA PATHWAY', 'LOT_UNDER_450');
        if (lotType !== 'Battle-axe' && frontage !== null && frontage < 12) add(8, 'DA PATHWAY', 'FRONTAGE_UNDER_12');
        if (lotType === 'Battle-axe' && (i.battleaxeBodyOk === 'No' || (laneway !== null && laneway < 3))) add(9, 'DA PATHWAY', 'BATTLEAXE_FAIL');
        if (i.heritage === 'Item' || i.heritage === 'Conservation area') add(10, 'DA PATHWAY', 'HERITAGE');
        if (i.environmental === 'Flagged') add(11, 'DA PATHWAY', 'ENV_SENSITIVE');

        // 12 to 14. CDC with checks
        if (i.flood === 'Flagged') add(12, 'CDC WITH CHECKS', 'FLOOD_CHECK');
        if (i.bushfire === 'Flagged') add(13, 'CDC WITH CHECKS', 'BAL_CERT_NEEDED');
        if (i.acidSulfate === 'Flagged') add(14, 'CDC WITH CHECKS', 'ASS_CHECK');

        if (!reasons.length) add(15, 'CDC PATHWAY', 'CDC_OK');

        const result = reasons[0].result;

        const flags = [];
        const notes = [];
        if (result !== 'NOT SUITABLE') {
            if (fall !== null && fall > 1.0) {
                flags.push('SLOPE');
                notes.push('The rear yard falls ' + fall.toFixed(1) + ' m. This may need extra footings.');
            }
            if (['To rear', 'To side', 'Flat'].includes(i.fallDirection)) {
                flags.push('DRAINAGE_RISK');
                notes.push('The land ' + (i.fallDirection === 'Flat' ? 'is flat' : 'falls ' + i.fallDirection.toLowerCase())
                    + ', so drainage work (an easement, pump or absorption trench) may be needed.');
            }
            if (i.bushfire === 'Flagged') {
                flags.push('BUSHFIRE_BUILD');
                notes.push('The property is in a bushfire prone area, so bushfire (BAL) construction costs may apply.');
            }
        }

        const priority = result === 'CDC PATHWAY' ? (flags.length ? 'P2' : 'P1')
            : result === 'CDC WITH CHECKS' ? 'P2'
                : PRIORITY_BY_RESULT[result];

        // Confirm list: anything the tool could not work out
        const unknown = (v) => !v || v === 'Unknown';
        const confirm = [];
        if (!i.titleType) confirm.push('Title type');
        if (!lotType) confirm.push('Lot type (treated as Standard)');
        if (frontage === null) confirm.push('Frontage');
        if (lotType === 'Battle-axe') {
            if (!i.battleaxeBodyOk) confirm.push('Battle-axe body size (12 m x 12 m)');
            if (laneway === null) confirm.push('Laneway width');
        }
        if (fall === null) confirm.push('Fall in the rear build area');
        if (!i.fallDirection) confirm.push('Fall direction');
        if (unknown(i.bushfire)) confirm.push('Bushfire overlay');
        if (unknown(i.flood)) confirm.push('Flood overlay');
        if (unknown(i.heritage)) confirm.push('Heritage overlay');
        if (unknown(i.acidSulfate)) confirm.push('Acid sulfate soils overlay');
        if (unknown(i.environmental)) confirm.push('Environmental overlay');
        confirm.push('Access width', 'Existing secondary dwelling', 'Drainage easement');
        if (i.bushfire === 'Flagged') confirm.push('BAL rating (needs a BAL certificate)');

        return {
            result,
            customerText: CUSTOMER_WORDING[result],
            reasons: reasons.map((r) => r.code),
            firstReason: reasons[0].code,
            flags,
            notes,
            priority,
            confirm,
            used: { lotSize, frontage, laneway, fall }
        };
    }

    function heritageType(epi, state) {
        if (!epi && !state) return 'Unknown';

        const classes = (epi?.features || []).map((f) => String(f.attributes?.LAY_CLASS || '').toLowerCase());
        console.log('EPI heritage LAY_CLASS values:', classes);   // check these against the real values

        if (state?.features?.length) return 'Item';
        if (classes.some((c) => c.includes('conservation'))) return 'Conservation area';
        if (epi?.features?.length) return 'Item';
        return 'Not flagged';
    }

    async function analyseSite({ lotAttrs, lotFeatures, lotGeometry, lotXY, neighbourData, elevationPromise, address }) {
        const out = { frontIdx: null, frontagePath: null, debug: {} };

        // Title type from the plan label (SP = strata)
        const plans = lotFeatures.map((f) => String(f.attributes?.planlabel || '').toUpperCase());
        out.planLabel = plans[0] || '';
        out.lotId = lotAttrs.lotidstring || '';
        out.titleType = plans.some((p) => /^SP/.test(p)) ? 'Strata'
            : plans.some((p) => /^(CP|PCP|NP)/.test(p)) ? 'Community'
                : plans[0] ? 'Torrens' : '';

        let surveyed = Number(lotAttrs.planlotarea);
        if (String(lotAttrs.planlotareaunits || '').toLowerCase().startsWith('ha')) surveyed *= 10000;
        const computed = lotAreaM2(lotGeometry.rings);
        out.areaM2 = surveyed > 0 ? surveyed : computed;
        out.areaSource = surveyed > 0 ? 'plan' : 'computed';
        out.decisionAreaM2 = out.areaM2;

        if (!lotXY) return out;
        const { proj, poly } = lotXY;

        try {
            const neighbourRings = (neighbourData?.features || [])
                .filter((f) => f.attributes?.cadid !== lotAttrs.cadid && f.geometry?.rings)
                .flatMap((f) => f.geometry.rings.map((r) => r.map((p) => proj.toXY({ lng: p[0], lat: p[1] }))));

            out.debug.neighbourRings = neighbourRings.length;
            const boundary = analyseBoundary(poly, neighbourRings, proj.toXY(address));
            if (!boundary) {
                out.debug.note = 'No road-facing edges found (neighbours missing, or the road is itself a lot). Frontage goes on the confirm list.';
                return out;
            }

            const { primary, sides, frontIdx } = boundary;
            out.frontIdx = frontIdx;
            out.frontage = primary.length;
            out.frontagePath = [primary.edges[0].p, ...primary.edges.map((e) => e.q)].map(proj.toLL);

            out.debug.sideCount = sides.length;
            out.debug.sideLengthsM = sides.map((x) => Number(x.length.toFixed(1)));
            const strip = analyseStrip(poly, primary.main);
            out.debug.strip = {
                frontWidthM: Number((strip.frontWidth || 0).toFixed(1)),
                minWidthM: Number((strip.minWidth || 0).toFixed(1)),
                widenedAfterM: strip.widened ? strip.length : null
            };
            const isBattleAxe = sides.length === 1
                && strip.frontWidth > 0
                && strip.frontWidth <= BATTLEAXE_MAX_FRONTAGE_M
                && strip.widened
                && strip.length >= BATTLEAXE_MIN_STRIP_M;

            out.lotType = sides.length >= 2 ? 'Corner' : isBattleAxe ? 'Battle-axe' : 'Standard';

            if (isBattleAxe) {
                out.lanewayWidth = strip.minWidth;
                const cut = { x: strip.mid.x + strip.v.x * strip.length, y: strip.mid.y + strip.v.y * strip.length };
                const body = clipToInsideOfEdge(poly, cut, { x: cut.x + strip.u.x, y: cut.y + strip.u.y }, 0);
                out.battleaxeBodyOk = body.length >= 3 && fitsSquare(body, BODY_SQUARE_M) ? 'Yes' : 'No';
                if (body.length >= 3) out.decisionAreaM2 = Math.abs(signedArea(body));   // lot size without the laneway
            }

            const setback = buildSetbackPolygon(poly, frontIdx) || poly;
            const depth = Math.max(...poly.map((p) =>
                (p.x - strip.mid.x) * strip.v.x + (p.y - strip.mid.y) * strip.v.y));
            const cutA = { x: strip.mid.x + strip.v.x * depth / 2, y: strip.mid.y + strip.v.y * depth / 2 };
            const rearPoly = clipToInsideOfEdge(setback, cutA, { x: cutA.x + strip.u.x, y: cutA.y + strip.u.y }, 0);

            const street = { x: strip.mid.x + strip.v.x * 0.5, y: strip.mid.y + strip.v.y * 0.5 };
            const xy = gridInside(poly, 80).concat([street]);

            let samples = null;
            const z = await googleElevations(xy.map(proj.toLL));

            if (z) {
                out.debug.elevationSource = 'Google';
                samples = xy.map((p, i) => ({ x: p.x, y: p.y, z: z[i] }));
            } else {
                out.debug.elevationSource = 'NSW spot heights (Google unavailable)';
                const nsw = getElevationPoints(await elevationPromise);
                samples = nsw
                    .map((h) => ({ ...proj.toXY(h), z: h.elevation }))
                    .filter((p) => pointInPoly(p, poly));
            }

            out.debug.sampleCount = samples ? samples.length : 0;
            if (samples && samples.length >= 4) {
                const m = fallMetrics(samples, poly, rearPoly, strip.mid, strip.u, strip.v);
                out.fallRear = m.fallRear;
                out.fallDirection = m.direction;
            }
        } catch (error) {
            console.warn('Site analysis failed:', error);
        }

        return out;
    }

    /* ----- Form -----*/

    function initPropertyCheckForm() {
        const form = $('property-check-form');
        if (!form || form.dataset.initialized === 'true') return;
        form.dataset.initialized = 'true';

        let owner = '', timing = '';
        let propertyLat = null, propertyLng = null;
        let selectedGooglePlace = null;

        let runSeq = 0;
        let currentRun = null;

        const submissionId = (window.crypto && typeof window.crypto.randomUUID === 'function')
            ? window.crypto.randomUUID()
            : 'sub-' + Date.now() + '-' + Math.random().toString(36).slice(2);

        const suburbInput = $('suburbInput');
        const goButton = $('go1');
        const runButton = $('run');
        const sendButton = $('send');
        const nameInput = $('nm');
        const phoneInput = $('ph');
        const emailInput = $('em');
        const fileInput = $('property-file');
        const retryRow = $('retryRow');

        function ensureHidden(id) {
            let field = $(id);
            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.id = id;
                field.name = id.replace(/-/g, '_');
                form.appendChild(field);
            }
            return field;
        }

        function setResultsVisible(on) {
            const block = $('res-block');
            if (!block) return;

            block.classList.remove('is-visible');
            block.style.display = on ? '' : 'none';

            if (on) {
                void block.offsetWidth;
                block.classList.add('is-visible');
            }
        }

        function setMapLoading(on) {
            const mapElement = $('property-lot-map');
            if (!mapElement) return;
            mapElement.classList.toggle('is-skeleton', on);
            if (on) mapElement.innerHTML = '';
        }

        function setResultNote(result) {
            const el = $('res-note');
            if (!el) return;

            let text = window.propertyCheckResultTexts?.[result] || 'Checking your property result…';

            text = text.replace('as explained below', 'as explained in your report');

            el.textContent = text;
        }

        function revealResultNote() {
            const note = $('gfx-note');
            if (!note) return;

            note.style.display = 'block';
            note.classList.remove('is-ready');

            void note.offsetWidth;

            note.classList.add('is-ready');
        }

        function setResultsLoading(on) {
            const block = $('res-block');
            if (!block) return;

            block.style.display = '';
            block.classList.add('is-visible');
            block.setAttribute('aria-busy', on ? 'true' : 'false');

            SKELETON_VALUE_IDS.forEach((id) => {
                const el = $(id);
                if (!el) return;

                el.classList.toggle('is-skeleton', on);

                if (on) el.textContent = '\u00A0';
            });

            const preview = $('property-lot-preview');
            if (preview) preview.hidden = !on;

            const note = $('gfx-note');

            if (note) {
                note.classList.remove('is-ready');
                note.style.display = on ? 'none' : '';
            }

            if (on) {
                setResultNote('');
            }

            setMapLoading(on);
        }

        function setSending(on, originalText) {
            if (!sendButton) return;

            sendButton.classList.toggle('is-sending', on);

            if (!on) {
                sendButton.textContent = originalText;
                return;
            }

            sendButton.disabled = true;
            sendButton.setAttribute('aria-label', 'Sending report');
            sendButton.textContent = '';

            const label = document.createElement('span');
            label.setAttribute('aria-hidden', 'true');
            label.textContent = 'Sending report';
            sendButton.appendChild(label);

            [0, 1, 2].forEach((i) => {
                const dot = document.createElement('span');
                dot.className = 'gfx-send-dot';
                dot.setAttribute('aria-hidden', 'true');
                dot.textContent = '.';
                dot.style.animationDelay = (i * 0.2) + 's';
                sendButton.appendChild(dot);
            });
        }

        function showStep(n) {
            for (let i = 0; i < 5; i++) $('s' + i)?.classList.toggle('active', i === n);
            document.querySelectorAll('.gfx-label').forEach((el, i) => el.classList.toggle('on', i <= Math.min(n, 3)));
            document.querySelectorAll('.gfx-bar').forEach((el, i) => el.classList.toggle('on', i < n));
        }

        function buildChips(id, options, onPick) {
            const box = $(id);
            if (!box) return;

            box.innerHTML = '';

            options.forEach((value) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'gfx-chip';
                button.textContent = value;
                button.setAttribute('aria-pressed', 'false');

                button.addEventListener('click', () => {
                    box.querySelectorAll('.gfx-chip').forEach((chip) => chip.setAttribute('aria-pressed', 'false'));
                    button.setAttribute('aria-pressed', 'true');
                    onPick(value);
                    hideErr('e1');
                });

                box.appendChild(button);
            });
        }

        const updateRunButton = () => runButton && setEnabled(runButton, owner && timing);
        const updateGoButton = () => goButton && suburbInput && setEnabled(goButton, suburbInput.value.trim());

        function updateSendButton() {
            if (!sendButton || !nameInput || !phoneInput || !emailInput) return;

            if (form.dataset.submitting === 'true') {
                sendButton.disabled = true;
                return;
            }

            setEnabled(sendButton, nameInput.value.trim() && phoneInput.value.trim() && emailInput.value.trim());
        }

        function calculatePriority() {
            let score = (OWNER_POINTS[owner] || 0) + (TIMING_POINTS[timing] || 0);
            if (fileInput && fileInput.files.length > 0) score += 10;

            const priority = score >= 75 ? 'Very High' : score >= 50 ? 'High' : 'Medium';

            if ($('property-priority')) $('property-priority').value = priority;
            if ($('property-priority-score')) $('property-priority-score').value = score;

            return { priority, score };
        }

        function cancelRun() {
            runSeq++;
            if (currentRun) currentRun.settled = true;
        }

        buildChips('own', Object.keys(OWNER_POINTS), (value) => { owner = value; updateRunButton(); calculatePriority(); });
        buildChips('tim', Object.keys(TIMING_POINTS), (value) => { timing = value; updateRunButton(); calculatePriority(); });

        fileInput?.addEventListener('change', calculatePriority);

        calculatePriority();
        updateRunButton();
        updateGoButton();
        updateSendButton();

        suburbInput?.addEventListener('input', () => {
            selectedGooglePlace = null;
            propertyLat = null;
            propertyLng = null;
            hideErr('e0');
            updateGoButton();
        });

        function initGoogleAutocomplete() {
            if (!suburbInput || suburbInput.dataset.autocompleteInitialized === 'true') return;
            if (typeof google === 'undefined' || !google.maps || !google.maps.places) return;

            suburbInput.dataset.autocompleteInitialized = 'true';

            const autocomplete = new google.maps.places.Autocomplete(suburbInput, {
                bounds: { north: -33.40, south: -34.20, east: 151.60, west: 150.50 },
                componentRestrictions: { country: 'au' },
                strictBounds: false,
                fields: ['formatted_address', 'geometry', 'address_components', 'place_id', 'types']
            });

            autocomplete.addListener('place_changed', () => {
                const place = autocomplete.getPlace();
                const isAustralia = (place.address_components || []).some(
                    (c) => c.types.includes('country') && c.short_name === 'AU'
                );

                if (!place.geometry || !place.geometry.location || !isAustralia) {
                    selectedGooglePlace = null;
                    propertyLat = null;
                    propertyLng = null;
                    showErr('e0', 'Please select a valid Australian address from the suggestions.');
                    return;
                }

                selectedGooglePlace = place;
                propertyLat = place.geometry.location.lat();
                propertyLng = place.geometry.location.lng();

                if (place.formatted_address) suburbInput.value = place.formatted_address;
                updateGoButton();
                hideErr('e0');
            });
        }

        if (suburbInput) {
            initGoogleAutocomplete();
            suburbInput.addEventListener('focus', () => {
                loadGoogleMapsPlaces().then(initGoogleAutocomplete).catch(console.error);
            }, { once: true });
        }

        goButton?.addEventListener('click', () => {
            hideErr('e0');

            if (!suburbInput || !suburbInput.value.trim()) {
                showErr('e0', 'Please enter a property address.');
                return;
            }

            if (!selectedGooglePlace || !Number.isFinite(propertyLat) || !Number.isFinite(propertyLng)) {
                showErr('e0', 'Please select your property from the address suggestions.');
                return;
            }

            goButton.textContent = 'Continue';
            showStep(1);
            updateGoButton();
        });

        $('back0')?.addEventListener('click', () => { cancelRun(); showStep(0); });
        $('back2')?.addEventListener('click', () => { cancelRun(); showStep(1); });
        $('backToStart')?.addEventListener('click', () => { cancelRun(); showStep(0); });

        retryRow?.addEventListener('click', (event) => {
            if (event.target.closest('button')) handlePropertyCheck();
        });

        runButton?.addEventListener('click', () => {
            if (!owner || !timing) {
                showErr('e1');
                return;
            }

            showStep(2);
            handlePropertyCheck();
        });

        function handlePropertyCheck() {
            const run = { id: ++runSeq, settled: false, done: null };
            currentRun = run;

            run.done = runPropertyCheck(run)
                .catch((error) => console.error('Unexpected property check error:', error))
                .finally(() => { run.settled = true; });

            return run.done;
        }

        async function runPropertyCheck(run) {
            const isStale = () => run.id !== runSeq;

            const address = suburbInput ? suburbInput.value.trim() : '';
            const output = $('suburbOutput');
            const status = $('propertyCheckStatus');

            let hasShownResults = false;

            const lotSlope = $('property-lot-slope');
            if (lotSlope) {
                lotSlope.hidden = true;
                lotSlope.textContent = '';
            }

            ['property-lot-image', 'property-lot-geometry', 'property-lot-slope-data', 'property-lot-setback-path',
                'property-lot-frontage-path', 'title-type', 'plan-label', 'lot-type', 'frontage-m', 'battleaxe-body-ok',
                'laneway-width', 'fall-meters', 'fall-direction', 'heritage-type', 'acid-sulfate', 'acid-sulfate-class',
                'environmental', 'environmental-detail', 'zone-result', 'zone-group', 'zone-reason', 'lot-size-m2', 'decision-result', 'decision-reasons',
                'decision-flags', 'decision-priority']
                .forEach((id) => { ensureHidden(id).value = ''; });

            ['property-address', 'zoning-code', 'zoning-name', 'min-lot-size', 'property-lga',
                'property-latitude', 'property-longitude', 'property-bushfire', 'property-flood',
                'property-state-heritage', 'property-epi-heritage']
                .forEach((id) => { if ($(id)) $(id).value = ''; });

            setResultsLoading(true);
            setResultNote('');
            ensureHidden('property-data-status').value = '';

            function showResults() {
                if (isStale() || hasShownResults) return;
                hasShownResults = true;
                showStep(3);
            }

            if (retryRow) retryRow.style.display = 'none';

            if (output) {
                output.textContent = '';
                output.classList.remove('show');
            }
            if (status) status.innerHTML = '';

            async function query(resource, layer, geometry, geometryType, inSR, opts = {}) {
                if (FORCE_NSW_FAIL) throw new Error('Simulated NSW failure');

                const ajaxUrl = window.propertyCheckAjaxUrl;
                if (!ajaxUrl) throw new Error('Unable to connect to the property-data service.');

                const timeout = opts.timeout ?? NSW_TIMEOUT_MS;
                const retries = opts.retries ?? NSW_RETRIES;
                const cacheKey = [resource, layer, geometryType, inSR, geometry].join('|');

                if (nswCache.has(cacheKey)) return nswCache.get(cacheKey);

                const request = (async () => {
                    let lastError;

                    for (let attempt = 0; attempt <= retries; attempt++) {
                        try {
                            const { response, json } = await fetchJson(ajaxUrl, {
                                method: 'POST',
                                credentials: 'same-origin',
                                body: new URLSearchParams({
                                    action: 'property_check_spatial_data',
                                    property_check_nonce: form.querySelector('[name="property_check_nonce"]')?.value || '',
                                    resource,
                                    layer: String(layer),
                                    geometry,
                                    geometry_type: geometryType,
                                    in_sr: String(inSR)
                                })
                            }, timeout);

                            if (!response.ok || !json || !json.success) {
                                const err = new Error('We’re having trouble retrieving property data at the moment. Please refresh the page and try again later.');
                                err.retryable = ![400, 401, 403, 404].includes(response.status);
                                throw err;
                            }

                            const data = json.data;

                            if (!data || typeof data !== 'object') throw new Error('The property-data service returned an empty response.');
                            if (data.error) throw new Error('NSW service error: ' + (data.error.message || 'unknown'));

                            return data;
                        } catch (error) {
                            lastError = error;
                            if (error.retryable === false || attempt === retries) break;
                            await sleep(300 * (attempt + 1));
                        }
                    }

                    console.error(`❌ NSW API request failed [${resource} / layer ${layer}]:`, lastError?.message);
                    throw lastError;
                })();

                nswCache.set(cacheKey, request);
                request.catch(() => nswCache.delete(cacheKey));

                return request;
            }

            const queryPoint = (resource, layer) =>
                query(resource, layer, propertyLng + ',' + propertyLat, 'esriGeometryPoint', '4326');
            const queryPolygon = (resource, layer, geometry, opts) =>
                query(resource, layer, JSON.stringify(geometry), 'esriGeometryPolygon', '7844', opts);

            function addStep(id, label) {
                const el = document.createElement('div');
                el.id = id;
                el.className = 'check-step';
                el.innerHTML = '<div class="check-step-content"><span></span></div><div class="check-step-status"><span class="check-loader"></span></div>';
                el.querySelector('.check-step-content span').textContent = label;
                if (status) status.appendChild(el);
                return el;
            }

            function completeStep(el, label) {
                el.querySelector('.check-step-content span').textContent = label;
                el.querySelector('.check-step-status').innerHTML = '<svg class="check-success" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" aria-hidden="true"><path d="M438.6 105.4C451.1 117.9 451.1 138.1 438.6 150.6L182.6 406.6C170.1 419.1 149.9 419.1 137.4 406.6L9.372 278.6C-3.124 266.1-3.124 245.9 9.372 233.4C21.87 220.9 42.13 220.9 54.63 233.4L159.1 338.7L393.4 105.4C405.9 92.88 426.1 92.88 438.6 105.4z"/></svg>';
            }

            function failStep(el, label) {
                el.querySelector('.check-step-content span').textContent = label;
                el.querySelector('.check-step-status').innerHTML = '<span class="check-error" aria-hidden="true">!</span>';
            }

            // Ticks each row as soon as its own data arrives.
            const track = (promise, el, label) => promise.then((data) => {
                if (!isStale()) (data ? completeStep : failStep)(el, data ? label : label + ' unavailable');
                return data;
            });

            const parcelStep = addStep('step-parcel', 'Finding property boundary');
            const zoningStep = addStep('step-zoning', 'Zoning');
            const lotSizeStep = addStep('step-lot-size', 'Lot size');
            const bushfireStep = addStep('step-bushfire', 'Bushfire hazard');
            const heritageStep = addStep('step-heritage', 'Heritage');

            // Fixed 3 seconds on the loading screen, then move on.
            // Data keeps loading on the next step (skeletons + step 4 animation).
            const advanceTimer = sleep(3000).then(showResults);

            try {
                if (!Number.isFinite(propertyLat) || !Number.isFinite(propertyLng)) {
                    throw new Error('Property location could not be verified. Please select an address suggestion.');
                }

                loadGoogleMapsPlaces().catch(() => { });

                const failedLayers = [];
                const settle = (name, promise) => promise.catch((error) => {
                    failedLayers.push(name);
                    console.warn(`NSW layer "${name}" unavailable:`, error?.message);
                    return null;
                });

                const zoningPromise = track(settle('zoning', queryPoint('planning', 19)), zoningStep, 'Zoning');
                const lotSizePromise = track(settle('lot size', queryPoint('planning', 22)), lotSizeStep, 'Lot size');
                const epiHeritagePromise = settle('epi heritage', queryPoint('planning', 16));
                const stateHeritagePromise = settle('state heritage', queryPoint('planning', 221));

                track(
                    Promise.all([epiHeritagePromise, stateHeritagePromise]).then(([a, b]) => (a && b ? true : null)),
                    heritageStep,
                    'Heritage'
                );

                const lotData = await queryPoint('parcel', 8);
                if (isStale()) return;

                if (lotData.error) throw new Error('Lot API: ' + lotData.error.message);
                if (!lotData.features?.length) throw new Error('NSW property lot could not be found.');

                const lotGeometry = lotData.features[0].geometry;
                if (!lotGeometry) throw new Error('NSW property lot geometry could not be found.');

                completeStep(parcelStep, 'Property boundary found');

                const bushfirePromise = track(settle('bushfire', queryPolygon('hazard', 229, lotGeometry)), bushfireStep, 'Bushfire hazard');
                const floodPromise = settle('flood', queryPolygon('hazard', 230, lotGeometry));

                const newFailed = [];
                const settleNew = (name, promise) => promise.catch((error) => {
                    newFailed.push(name);
                    console.warn(`NEW layer "${name}" unavailable:`, error?.message);
                    return null;
                });
                const assPromise = settleNew('acid sulfate', queryPolygon('protection', 234, lotGeometry));

                const envPromises = [243, 244, 245].map((layer) =>
                    settleNew('environmental ' + layer, queryPolygon('protection', layer, lotGeometry)));

                const neighboursPromise = settleNew('neighbouring lots',
                    queryPolygon('parcel', 8, bboxPolygon(lotGeometry.rings, 0.00005)));

                const elevationPromise = (async () => {
                    try {
                        const coords = lotGeometry.rings.flat();
                        const lngs = coords.map((p) => p[0]);
                        const lats = coords.map((p) => p[1]);
                        const buffer = 0.0005;

                        const minLng = Math.min(...lngs) - buffer;
                        const maxLng = Math.max(...lngs) + buffer;
                        const minLat = Math.min(...lats) - buffer;
                        const maxLat = Math.max(...lats) + buffer;

                        return await queryPolygon('elevation', 0, {
                            rings: [[[minLng, minLat], [maxLng, minLat], [maxLng, maxLat], [minLng, maxLat], [minLng, minLat]]],
                            spatialReference: { wkid: 7844 }
                        }, { timeout: NSW_ELEVATION_TIMEOUT_MS, retries: 0 });
                    } catch (elevationError) {
                        console.warn('NSW elevation data is unavailable:', elevationError);
                        return null;
                    }
                })();

                const [zoningData, lotSizeData, epiHeritageData, stateHeritageData] = await Promise.all([
                    zoningPromise, lotSizePromise, epiHeritagePromise, stateHeritagePromise
                ]);
                if (isStale()) return;

                const [bushfireData, floodData] = await Promise.all([bushfirePromise, floodPromise]);
                if (isStale()) return;

                if (failedLayers.length >= TOTAL_NSW_LAYERS) {
                    throw new Error('All NSW data layers failed to load.');
                }

                const zoning = zoningData?.features?.[0]?.attributes || {};
                const lotSize = lotSizeData?.features?.[0]?.attributes || {};
                const minimumLotValue = lotSize.LOT_SIZE ?? lotSize.lot_size ?? null;
                const minimumLotUnit = lotSize.UNIT ?? lotSize.unit ?? 'm²';
                const minLotText = minimumLotValue != null ? minimumLotValue + ' ' + minimumLotUnit : '';

                const flag = (data, yes, no) => (!data ? 'Unknown' : data.features?.length ? yes : no);

                const bushfire = flag(bushfireData, 'Flagged', 'Not Flagged');
                const flood = flag(floodData, 'Flagged', 'Not Flagged');
                const zoningCode = zoning.LABEL?.trim() || '';
                const lga = zoning.LGA_NAME || lotSize.LGA_NAME || '';

                const displayFields = {
                    'res-zoning': zoningCode || 'N/A',
                    'res-lotsize': minLotText || 'N/A',
                    'res-min-lotsize': minLotText || 'N/A',
                    'res-bushfire': bushfire
                };

                Object.keys(displayFields).forEach((id) => {
                    const el = $(id);
                    if (el) el.textContent = displayFields[id];
                });

                SKELETON_VALUE_IDS.forEach((id) => $(id)?.classList.remove('is-skeleton'));
                $('res-block')?.setAttribute('aria-busy', 'false');

                const fields = {
                    'property-address': address,
                    'zoning-code': zoningCode,
                    'zoning-name': zoning.LAY_CLASS || '',
                    'min-lot-size': minLotText,
                    'property-lga': lga,
                    'property-latitude': propertyLat,
                    'property-longitude': propertyLng,
                    'property-bushfire': bushfire,
                    'property-flood': flood,
                    'property-state-heritage': flag(stateHeritageData, 'Yes', 'No'),
                    'property-epi-heritage': flag(epiHeritageData, 'Yes', 'No')
                };

                Object.keys(fields).forEach((id) => {
                    const el = $(id);
                    if (el) el.value = fields[id];
                });

                ensureHidden('property-data-status').value = failedLayers.length ? 'partial' : '';
                if (failedLayers.length) console.warn('Partial NSW data. Missing layers:', failedLayers);

                try {
                    const zoneResult = getZoneResult(zoningCode);

                    ensureHidden('zone-result').value = zoneResult.result;
                    ensureHidden('zone-group').value = zoneResult.group;
                    ensureHidden('zone-reason').value = zoneResult.reason;

                } catch (zoneError) {
                    console.warn('Zone result could not be calculated:', zoneError);
                }

                let site = null;
                try {
                    const lotAttrs = lotData.features[0].attributes || {};
                    const sitePaths = lotGeometry.rings.map((ring) => ring.map((p) => ({ lat: p[1], lng: p[0] })));
                    const lotXY = prepareLotPoly(sitePaths);

                    const [assData, neighbourData, ...envData] = await Promise.all([assPromise, neighboursPromise, ...envPromises]);
                    if (isStale()) return;

                    await loadGoogleMapsPlaces().catch(() => { });
                    site = await analyseSite({
                        lotAttrs,
                        lotFeatures: lotData.features,
                        lotGeometry,
                        lotXY,
                        neighbourData,
                        elevationPromise,
                        address: { lat: propertyLat, lng: propertyLng }
                    });
                    if (isStale()) return;

                    const assClasses = (assData?.features || []).map((f) => String(f.attributes?.LAY_CLASS || '')).filter(Boolean);
                    const acidSulfate = !assData ? 'Unknown'
                        : assClasses.some((c) => /^class\s*[1-4]/i.test(c)) ? 'Flagged' : 'Not Flagged';

                    const envNames = ['Terrestrial biodiversity', 'Wetlands', 'Environmentally sensitive land'];
                    const envHits = envData.map((d, i) => (d?.features?.length ? envNames[i] : null)).filter(Boolean);
                    const environmental = envData.every((d) => !d) ? 'Unknown' : envHits.length ? 'Flagged' : 'Not Flagged';

                    const heritage = heritageType(epiHeritageData, stateHeritageData);

                    const extra = {
                        'title-type': site.titleType,
                        'plan-label': site.planLabel,
                        'lot-type': site.lotType,
                        'frontage-m': site.frontage != null ? site.frontage.toFixed(1) : '',
                        'battleaxe-body-ok': site.battleaxeBodyOk,
                        'laneway-width': site.lanewayWidth != null ? site.lanewayWidth.toFixed(1) : '',
                        'fall-meters': site.fallRear != null ? site.fallRear.toFixed(2) : '',
                        'fall-direction': site.fallDirection,
                        'heritage-type': heritage,
                        'acid-sulfate': acidSulfate,
                        'acid-sulfate-class': assClasses.join(', '),
                        'environmental': environmental,
                        'environmental-detail': envHits.join(', '),
                        'property-lot-frontage-path': site.frontagePath ? JSON.stringify(site.frontagePath) : ''
                    };
                    Object.keys(extra).forEach((id) => { ensureHidden(id).value = extra[id] ?? ''; });

                    const decision = runDecision({
                        hasBoundary: !!lotGeometry,
                        zone: zoningCode,
                        titleType: site.titleType,
                        lotSize: site.decisionAreaM2,
                        lotType: site.lotType,
                        frontage: site.frontage,
                        battleaxeBodyOk: site.battleaxeBodyOk,
                        lanewayWidth: site.lanewayWidth,
                        heritage,
                        environmental,
                        flood,
                        bushfire,
                        acidSulfate,
                        fall: site.fallRear,
                        fallDirection: site.fallDirection
                    });

                    ensureHidden('lot-size-m2').value = decision.used.lotSize ?? '';
                    ensureHidden('decision-result').value = decision.result;
                    ensureHidden('decision-reasons').value = decision.reasons.join(', ');
                    ensureHidden('decision-flags').value = decision.flags.join(', ');
                    ensureHidden('decision-priority').value = decision.priority;
                    ensureHidden('zone-result').value = decision.result;
                    setResultNote(decision.result);

                    if (newFailed.length) console.warn('New layers that failed:', newFailed);
                } catch (newDataError) {
                    console.warn('New site data could not be calculated:', newDataError);
                    setResultNote('SITE VISIT NEEDED');
                }

                // Make sure the 3-second loading screen has finished, so the map
                // is drawn in a visible container.
                await advanceTimer;
                if (isStale()) return;
                showResults();

                try {
                    await displayLotSnapshot(lotGeometry, elevationPromise, isStale, site);
                } catch (snapshotError) {
                    console.error('Aerial snapshot generation failed:', snapshotError);
                    setMapLoading(false);

                    const preview = $('property-lot-preview');
                    if (preview) preview.hidden = true;
                }

                if (isStale()) return;

                // The note appears last, once everything is loaded and the map is drawn.
                revealResultNote();
            } catch (error) {
                if (isStale()) return;

                console.error('Property check failed:', error);
                console.error('❌ NSW Portal API request failed:', error.message);
                console.warn('➡️ Fallback active: visitor can still submit without NSW data.');

                ensureHidden('property-address').value = address;
                ['property-lot-geometry', 'property-lot-image', 'property-lot-slope-data', 'property-lot-setback-path',
                    'property-lot-frontage-path']
                    .forEach((id) => { ensureHidden(id).value = ''; });

                if ($('property-lot-preview')) $('property-lot-preview').hidden = true;

                setMapLoading(false);
                SKELETON_VALUE_IDS.forEach((id) => $(id)?.classList.remove('is-skeleton'));
                setResultsVisible(false);
                ensureHidden('property-data-status').value = 'unavailable';
                showResults();
            }
        }

        async function displayLotSnapshot(geometry, elevationPromise, isStale = () => false, site = null) {
            const preview = $('property-lot-preview');
            const mapElement = $('property-lot-map');

            ensureHidden('property-lot-geometry').value = JSON.stringify(geometry);
            ensureHidden('property-lot-image').value = '';

            if (!mapElement || !preview || !geometry?.rings?.length) {
                throw new Error('Property parcel boundary is unavailable.');
            }

            const paths = geometry.rings.map((ring) => ring.map((point) => ({ lat: point[1], lng: point[0] })));

            preview.hidden = false;
            setMapLoading(true);

            let setbackPath = null;
            try {
                setbackPath = getSetbackPath(paths, { lat: propertyLat, lng: propertyLng });
            } catch (setbackError) {
                console.warn('Setback line could not be calculated:', setbackError);
            }
            ensureHidden('property-lot-setback-path').value = setbackPath ? JSON.stringify(setbackPath) : '';

            return loadGoogleMapsPlaces().then(async () => {
                if (!window.google?.maps?.Map) throw new Error('Google Maps could not be loaded.');

                const elevationData = await elevationPromise;
                if (isStale()) return;

                const slope = getLotSlope(elevationData) || await getLotSlopeFromGoogle(paths);
                if (isStale()) return;

                ensureHidden('property-lot-slope-data').value = slope
                    ? JSON.stringify({ highest: slope.highest, lowest: slope.lowest, fall: slope.fall })
                    : '';

                const slopeText = $('property-lot-slope');
                if (slopeText) {
                    slopeText.hidden = !slope;
                    slopeText.textContent = slope
                        ? 'Indicative fall: ' + slope.fall.toFixed(2) + ' m from highest to lowest point.'
                        : '';
                }

                window.requestAnimationFrame(() => {
                    if (isStale()) return;

                    try {
                        setMapLoading(false);

                        const map = new google.maps.Map(mapElement, {
                            center: { lat: propertyLat, lng: propertyLng },
                            zoom: 19,
                            mapTypeId: 'satellite',
                            disableDefaultUI: true,
                            gestureHandling: 'none',
                            clickableIcons: false,
                            styles: [{ featureType: 'poi', elementType: 'all', stylers: [{ visibility: 'off' }] }]
                        });

                        new google.maps.Polygon({
                            paths,
                            strokeColor: '#fff',
                            strokeOpacity: 1,
                            strokeWeight: 2,
                            fillColor: '#fff',
                            fillOpacity: 0.25,
                            map
                        });

                        if (setbackPath) {
                            new google.maps.Polyline({
                                path: setbackPath,
                                strokeOpacity: 0,
                                icons: [{
                                    icon: {
                                        path: 'M 0,-1 0,1',
                                        strokeColor: '#29a3ff',
                                        strokeOpacity: 1,
                                        strokeWeight: 2,
                                        scale: 2
                                    },
                                    offset: '0',
                                    repeat: '10px'
                                }],
                                map
                            });
                        }

                        if (!slope) return;

                        new google.maps.Polyline({
                            path: insetSlopeLine(slope.highest, slope.lowest, 5),
                            strokeColor: '#43d729',
                            strokeOpacity: 1,
                            strokeWeight: 3,
                            icons: [{
                                icon: {
                                    path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW,
                                    scale: 3,
                                    strokeColor: '#43d729',
                                    fillColor: '#43d729',
                                    fillOpacity: 1
                                },
                                offset: '100%'
                            }],
                            map
                        });

                        const ring = paths[0];
                        const cLat = ring.reduce((s, p) => s + p.lat, 0) / ring.length;
                        const cLng = ring.reduce((s, p) => s + p.lng, 0) / ring.length;
                        const LABEL_DISTANCE = 4;

                        [
                            { point: slope.highest, label: 'High ' + slope.highest.elevation.toFixed(2) + ' m' },
                            { point: slope.lowest, label: 'Low ' + slope.lowest.elevation.toFixed(2) + ' m' }
                        ].forEach((marker) => {
                            const dx = (marker.point.lng - cLng) * Math.cos(cLat * Math.PI / 180);
                            const dy = marker.point.lat - cLat;
                            const len = Math.hypot(dx, dy) || 1;

                            new google.maps.Marker({
                                position: marker.point,
                                label: {
                                    text: marker.label,
                                    color: '#243357',
                                    fontWeight: '600',
                                    fontSize: '10px',
                                    fontFamily: 'DM Sans, sans-serif',
                                    className: 'lot-slope-label'
                                },
                                icon: {
                                    path: google.maps.SymbolPath.CIRCLE,
                                    scale: 5,
                                    fillColor: '#D4A338',
                                    fillOpacity: 1,
                                    strokeColor: '#FFFFFF',
                                    strokeWeight: 2,
                                    labelOrigin: new google.maps.Point((dx / len) * LABEL_DISTANCE, -(dy / len) * LABEL_DISTANCE)
                                },
                                map
                            });
                        });
                    } catch (drawError) {
                        console.error('Could not draw the property map:', drawError);
                        setMapLoading(false);
                        mapElement.innerHTML = '<p class="property-lot-map-error">Aerial preview is temporarily unavailable.</p>';
                    }
                });
            }).catch((error) => {
                setMapLoading(false);
                mapElement.innerHTML = '<p class="property-lot-map-error">Aerial preview is temporarily unavailable.</p>';
                console.error('Could not load the property aerial preview:', error);
            });
        }

        [nameInput, phoneInput, emailInput].forEach((input) => input?.addEventListener('input', updateSendButton));

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            if (form.dataset.submitting === 'true') return;

            const name = nameInput?.value.trim() || '';
            const phone = phoneInput?.value.trim() || '';
            const email = emailInput?.value.trim() || '';

            if (!name || !phone || !email) {
                showErr('e3', 'Please fill in your name, phone and email.');
                return;
            }

            if (!EMAIL_RE.test(email)) {
                showErr('e3', 'Please enter a valid email address.');
                return;
            }

            const ajaxUrl = window.propertyCheckAjaxUrl;

            if (!ajaxUrl) {
                showErr('e3', 'Unable to connect to the server. Please try again.');
                console.error('window.propertyCheckAjaxUrl is missing.');
                return;
            }

            form.dataset.submitting = 'true';
            hideErr('e3');

            const originalText = sendButton ? sendButton.textContent.trim() : 'Send report';
            setSending(true);

            try {
                if (currentRun && !currentRun.settled) {
                    await Promise.race([currentRun.done, sleep(SUBMIT_WAIT_MS)]);
                }
                const lookupPending = !!(currentRun && !currentRun.settled);

                const { priority, score } = calculatePriority();
                const formData = new FormData(form);
                formData.set('action', 'property_check_send');

                Object.entries({
                    property_address: suburbInput?.value.trim() || '',
                    priority,
                    priority_score: score,
                    name, phone, email, owner, timing,
                    submission_id: submissionId
                }).forEach(([key, value]) => formData.set(key, value));

                if (lookupPending) formData.set('property_data_status', 'pending');

                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), SUBMIT_TIMEOUT_MS);
                let response, responseText;

                try {
                    response = await fetch(ajaxUrl, { method: 'POST', body: formData, credentials: 'same-origin', signal: controller.signal });
                    responseText = await response.text();
                } catch (networkError) {
                    throw new Error(networkError.name === 'AbortError'
                        ? 'The request timed out. Please check your connection and try again.'
                        : 'Network error. Please check your connection and try again.');
                } finally {
                    clearTimeout(timer);
                }

                let result;

                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('Invalid AJAX response:', responseText);
                    throw new Error('The server returned an invalid response.');
                }

                if (!response.ok || !result.success) {
                    throw new Error(
                        result?.data?.message ||
                        (typeof result?.data === 'string' ? result.data : '') ||
                        'Could not send the report. Please try again.'
                    );
                }

                if (window.location.pathname.replace(/\/+$/, '').endsWith('/thank-you-page-form')) {
                    form.dataset.submitting = 'false';
                    setSending(false, originalText);
                    updateSendButton();
                    return;
                }

                const thankYouUrl = new URL('thank-you-page-form/', window.location.href);
                thankYouUrl.search = window.location.search;
                window.location.href = thankYouUrl.href;
            } catch (error) {
                console.error('Property Check submission failed:', error);

                const statusTitle = $('request-status-title');
                const statusSubtitle = $('request-status-subtitle');
                if (statusTitle) statusTitle.innerHTML = 'Request <em>Failed</em>';
                if (statusSubtitle) statusSubtitle.textContent = error.message;

                showErr('e3', error.message || 'Unable to send the report. Please try again.');

                form.dataset.submitting = 'false';
                setSending(false, originalText);
                updateSendButton();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPropertyCheckForm, { once: true });
    } else {
        initPropertyCheckForm();
    }
}

document.addEventListener('change', function (e) {
    if (e.target.matches('.gfx-field input[type="file"]')) {
        e.target.classList.toggle('has-file', e.target.files.length > 0);
    }
});