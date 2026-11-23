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

    function getSetbackPath(paths, addr) {
        const ring = paths[0].slice();
        const first = ring[0], last = ring[ring.length - 1];
        if (ring.length > 3 && first.lat === last.lat && first.lng === last.lng) ring.pop();
        if (ring.length < 3) return null;

        const proj = makeLocalProjection(ring);
        const poly = ring.map(proj.toXY);
        if (signedArea(poly) < 0) poly.reverse();

        const inner = buildSetbackPolygon(poly, findFrontEdge(poly, proj.toXY(addr)));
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

    function getLotSlope(elevationData) {
        const features = elevationData?.features || [];

        if (!features.length) {
            console.warn('No elevation features returned by NSW API.');
            return null;
        }

        const heights = features.map((feature) => {
            const attributes = feature.attributes || {};
            const geometry = feature.geometry || {};
            const key = Object.keys(attributes).find((k) => /^(elevation|elev|spotheight|spot_height|height|rl|ahd)$/i.test(k));
            const elevation = key ? Number(attributes[key]) : Number(geometry.z);
            const lng = Number(geometry.x);
            const lat = Number(geometry.y);

            return [elevation, lng, lat].every(Number.isFinite) ? { elevation, lat, lng } : null;
        }).filter(Boolean);

        return pickExtremes(heights);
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

            ['property-lot-image', 'property-lot-geometry', 'property-lot-slope-data', 'property-lot-setback-path']
                .forEach((id) => { ensureHidden(id).value = ''; });

            ['property-address', 'zoning-code', 'zoning-name', 'min-lot-size', 'property-lga', 'property-latitude',
                'property-longitude', 'property-bushfire', 'property-flood', 'property-state-heritage', 'property-epi-heritage']
                .forEach((id) => { if ($(id)) $(id).value = ''; });

            setResultsLoading(true);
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

            showResults();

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

            const parcelStep = addStep('step-parcel', 'Finding property boundary');
            const zoningStep = addStep('step-zoning', 'Zoning');
            const lotSizeStep = addStep('step-lot-size', 'Lot size');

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

                const zoningPromise = settle('zoning', queryPoint('planning', 19));
                const lotSizePromise = settle('lot size', queryPoint('planning', 22));
                const epiHeritagePromise = settle('epi heritage', queryPoint('planning', 16));
                const stateHeritagePromise = settle('state heritage', queryPoint('planning', 221));

                const lotData = await queryPoint('parcel', 8);
                if (isStale()) return;

                if (lotData.error) throw new Error('Lot API: ' + lotData.error.message);
                if (!lotData.features?.length) throw new Error('NSW property lot could not be found.');

                const lotGeometry = lotData.features[0].geometry;
                if (!lotGeometry) throw new Error('NSW property lot geometry could not be found.');

                completeStep(parcelStep, 'Property boundary found');

                const bushfirePromise = settle('bushfire', queryPolygon('hazard', 229, lotGeometry));
                const floodPromise = settle('flood', queryPolygon('hazard', 230, lotGeometry));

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

                completeStep(zoningStep, zoningData ? 'Zoning' : 'Zoning unavailable');
                completeStep(lotSizeStep, lotSizeData ? 'Lot size' : 'Lot size unavailable');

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
                    await displayLotSnapshot(lotGeometry, elevationPromise, isStale);
                } catch (snapshotError) {
                    console.error('Aerial snapshot generation failed:', snapshotError);
                    setMapLoading(false);
                    const preview = $('property-lot-preview');
                    if (preview) preview.hidden = true;
                }
            } catch (error) {
                if (isStale()) return;

                console.error('Property check failed:', error);
                console.error('❌ NSW Portal API request failed:', error.message);
                console.warn('➡️ Fallback active: visitor can still submit without NSW data.');

                ensureHidden('property-address').value = address;
                ['property-lot-geometry', 'property-lot-image', 'property-lot-slope-data', 'property-lot-setback-path']
                    .forEach((id) => { ensureHidden(id).value = ''; });

                if ($('property-lot-preview')) $('property-lot-preview').hidden = true;

                setMapLoading(false);
                SKELETON_VALUE_IDS.forEach((id) => $(id)?.classList.remove('is-skeleton'));
                setResultsVisible(false);
                ensureHidden('property-data-status').value = 'unavailable';
                showResults();
            }
        }

        async function displayLotSnapshot(geometry, elevationPromise, isStale = () => false) {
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