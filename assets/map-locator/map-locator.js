/* Map Locator: Google Maps or OpenStreetMap (Leaflet), with automatic fallback.
 * Also: marker clustering, a "Near me" button and directions links. */
(function ($) {
    'use strict';

    var PIN_SVG = '<svg viewBox="0 0 24 34" aria-hidden="true" focusable="false">' +
        '<path d="M12 0C5.4 0 0 5.3 0 11.9 0 20.9 12 34 12 34s12-13.1 12-22.1C24 5.3 18.6 0 12 0z"/>' +
        '<circle cx="12" cy="12" r="4.6" fill="#fff"/></svg>';

    var NEAR_SVG = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">' +
        '<path fill="currentColor" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3c-.46-4.17-3.77-7.48-7.94-7.94V1h-2v2.06C6.83 3.52 3.52 6.83 3.06 11H1v2h2.06c.46 4.17 3.77 7.48 7.94 7.94V23h2v-2.06c4.17-.46 7.48-3.77 7.94-7.94H23v-2h-2.06zM12 19c-3.87 0-7-3.13-7-7s3.13-7 7-7 7 3.13 7 7-3.13 7-7 7z"/></svg>';

    var GOOGLE_STYLES = {
        silver: [
            { elementType: 'geometry', stylers: [{ color: '#f5f5f5' }] },
            { elementType: 'labels.icon', stylers: [{ visibility: 'off' }] },
            { elementType: 'labels.text.fill', stylers: [{ color: '#616161' }] },
            { elementType: 'labels.text.stroke', stylers: [{ color: '#f5f5f5' }] },
            { featureType: 'poi', elementType: 'geometry', stylers: [{ color: '#eeeeee' }] },
            { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#ffffff' }] },
            { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#c9c9c9' }] }
        ],
        dark: [
            { elementType: 'geometry', stylers: [{ color: '#212121' }] },
            { elementType: 'labels.icon', stylers: [{ visibility: 'off' }] },
            { elementType: 'labels.text.fill', stylers: [{ color: '#757575' }] },
            { elementType: 'labels.text.stroke', stylers: [{ color: '#212121' }] },
            { featureType: 'poi', elementType: 'geometry', stylers: [{ color: '#181818' }] },
            { featureType: 'road', elementType: 'geometry.fill', stylers: [{ color: '#2c2c2c' }] },
            { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#000000' }] }
        ]
    };

    var GOOGLE_TIMEOUT = 12000; // ms to wait for Google before giving up

    function wait(ms) {
        return new Promise(function (resolve) { window.setTimeout(resolve, ms); });
    }

    /* ---- distance helpers ---- */
    function haversineKm(a, b) {
        var rad = Math.PI / 180;
        var dLat = (b.lat - a.lat) * rad;
        var dLng = (b.lng - a.lng) * rad;
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 6371 * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
    }

    function formatDistance(km, cfg) {
        var miles = cfg.unit === 'mi';
        var v = miles ? km * 0.621371 : km;
        var unit = cfg.unitLabel || (miles ? 'mi' : 'km');
        if (v < 1 && !miles) return (Math.round(km * 100) * 10) + ' m';
        if (v < 10) return (Math.round(v * 10) / 10) + ' ' + unit;
        return Math.round(v) + ' ' + unit;
    }

    function awayLabel(km, cfg) {
        return (cfg.awayText || '%s away').replace('%s', formatDistance(km, cfg));
    }

    /* ---- directions link: Google Maps, Waze, Apple Maps or OpenStreetMap ---- */
    function directionsUrl(loc, cfg) {
        var enc = encodeURIComponent;
        var dest = loc.lat + ',' + loc.lng;
        var from = cfg.origin ? cfg.origin.lat + ',' + cfg.origin.lng : '';
        var mode = cfg.directionsMode || 'driving';

        if (cfg.directionsApp === 'waze') {
            return 'https://waze.com/ul?ll=' + enc(dest) + '&navigate=yes';
        }
        if (cfg.directionsApp === 'apple') {
            var flag = mode === 'walking' ? 'w' : (mode === 'transit' ? 'r' : 'd');
            return 'https://maps.apple.com/?daddr=' + enc(dest) + (from ? '&saddr=' + enc(from) : '') + '&dirflg=' + flag;
        }
        if (cfg.directionsApp === 'osm') {
            var engine = mode === 'walking' ? 'fossgis_osrm_foot' : (mode === 'bicycling' ? 'fossgis_osrm_bike' : 'fossgis_osrm_car');
            return 'https://www.openstreetmap.org/directions?engine=' + engine + '&route=' + enc(from + ';' + dest);
        }
        return 'https://www.google.com/maps/dir/?api=1&destination=' + enc(dest) +
            (from ? '&origin=' + enc(from) : '') + '&travelmode=' + enc(mode);
    }

    function parseJson(text, fallback) {
        try {
            var value = JSON.parse(text);
            return value === null || value === undefined ? fallback : value;
        } catch (e) {
            return fallback;
        }
    }

    /* ===============================================================
     * Loaders (each library loads once per page, shared by all widgets)
     * ============================================================= */
    var googlePromise = null;
    var authFailed = false;

    function ensureAuthHook() {
        if (window.__imagintMapsAuthHooked) return;
        window.__imagintMapsAuthHooked = true;
        var previous = window.gm_authFailure;
        window.gm_authFailure = function () {
            authFailed = true;
            document.dispatchEvent(new CustomEvent('imagint-maps-auth-failure'));
            if (typeof previous === 'function') previous();
        };
    }

    function googleReady() {
        return !!(window.google && google.maps && google.maps.Map && google.maps.OverlayView);
    }

    function loadGoogle(key, lang) {
        if (googleReady()) return Promise.resolve();
        if (googlePromise) return googlePromise;

        ensureAuthHook();

        googlePromise = new Promise(function (resolve, reject) {
            window.__imagintMapsReady = function () {
                // With the async loader the classes are added by importLibrary()
                if (google.maps.importLibrary) {
                    Promise.all([google.maps.importLibrary('maps'), google.maps.importLibrary('geocoding')])
                        .then(function () { resolve(); })
                        .catch(function () { resolve(); });
                } else {
                    resolve();
                }
            };

            var src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) +
                '&callback=__imagintMapsReady&loading=async&v=weekly';
            if (lang) src += '&language=' + encodeURIComponent(String(lang).split('_')[0]);

            var s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.defer = true;
            s.onerror = function () {
                googlePromise = null;
                reject(new Error('Google Maps failed to load'));
            };
            document.head.appendChild(s);
        });

        // Never wait forever: a blocked or hanging request counts as a failure
        return Promise.race([
            googlePromise,
            wait(GOOGLE_TIMEOUT).then(function () {
                if (!googleReady()) throw new Error('Google Maps timed out');
            })
        ]);
    }

    var leafletPromise = null;

    function leafletReady() {
        return !!(window.L && L.map && L.tileLayer && L.divIcon);
    }

    function loadLeaflet(cfg) {
        if (leafletReady()) return Promise.resolve();
        if (leafletPromise) return leafletPromise;

        leafletPromise = new Promise(function (resolve, reject) {
            if (cfg.leafletCss && !document.querySelector('link[data-ml-leaflet]')) {
                var link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = cfg.leafletCss;
                link.setAttribute('data-ml-leaflet', '1');
                document.head.appendChild(link);
            }
            var s = document.createElement('script');
            s.src = cfg.leafletJs;
            s.async = true;
            s.onload = function () { resolve(); };
            s.onerror = function () {
                leafletPromise = null;
                reject(new Error('Leaflet failed to load'));
            };
            document.head.appendChild(s);
        });

        return leafletPromise;
    }

    /* ===============================================================
     * Geocoding (address -> lat/lng), with a browser cache
     * ============================================================= */
    var GEO_KEY = 'imagint_ml_geo_v2';

    function readCache() {
        try {
            return JSON.parse(window.localStorage.getItem(GEO_KEY) || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    function writeCache(cache) {
        try {
            window.localStorage.setItem(GEO_KEY, JSON.stringify(cache));
        } catch (e) { /* storage full or blocked: fine */ }
    }

    var googleGeocoder = null;

    function googleGeocode(address, attempt) {
        attempt = attempt || 0;
        return new Promise(function (resolve) {
            if (!google.maps.Geocoder) {
                resolve(null);
                return;
            }
            googleGeocoder = googleGeocoder || new google.maps.Geocoder();
            googleGeocoder.geocode({ address: address }, function (results, status) {
                if (status === 'OK' && results && results[0]) {
                    var loc = results[0].geometry.location;
                    resolve({ lat: loc.lat(), lng: loc.lng() });
                } else if (status === 'OVER_QUERY_LIMIT' && attempt < 2) {
                    wait(1100 * (attempt + 1)).then(function () {
                        googleGeocode(address, attempt + 1).then(resolve);
                    });
                } else {
                    resolve(null);
                }
            });
        });
    }

    // Nominatim (OpenStreetMap) allows about one request per second, so lookups run one by one.
    var nominatimQueue = Promise.resolve();

    function addressCandidates(address) {
        var lines = address.split(/\r?\n/).map(function (l) { return l.trim(); }).filter(Boolean);
        var list = [lines.join(', ')];
        if (lines.length > 2) list.push(lines.slice(-2).join(', '));
        if (lines.length > 1) list.push(lines[lines.length - 1]);
        return list.filter(function (v, i, a) { return v && a.indexOf(v) === i; });
    }

    function nominatimOnce(query, lang) {
        var url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' + encodeURIComponent(query);
        if (lang) url += '&accept-language=' + encodeURIComponent(String(lang).split('_')[0]);
        return window.fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : []; })
            .then(function (rows) {
                if (rows && rows[0] && rows[0].lat && rows[0].lon) {
                    return { lat: parseFloat(rows[0].lat), lng: parseFloat(rows[0].lon) };
                }
                return null;
            })
            .catch(function () { return null; });
    }

    function nominatimGeocode(address, lang) {
        var job = nominatimQueue.then(function () {
            var candidates = addressCandidates(address);
            var chain = Promise.resolve(null);
            candidates.forEach(function (query) {
                chain = chain.then(function (found) {
                    if (found) return found;
                    return nominatimOnce(query, lang).then(function (res) {
                        return wait(1100).then(function () { return res; });
                    });
                });
            });
            return chain;
        });
        nominatimQueue = job.catch(function () { return null; });
        return job;
    }

    /* ===============================================================
     * DOM helpers (all text goes through textContent, never innerHTML)
     * ============================================================= */
    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    function isSafeUrl(url) {
        return /^(https?:)?\/\//i.test(url) || /^\//.test(url);
    }

    function buildPopup(loc, cfg, onClose) {
        var popup = el('div', 'ml-popup');
        popup.setAttribute('role', 'dialog');
        popup.setAttribute('aria-label', loc.name);

        var close = el('button', 'ml-popup-close', '\u00d7');
        close.type = 'button';
        close.setAttribute('aria-label', cfg.closeText || 'Close');
        close.addEventListener('click', function (e) {
            e.stopPropagation();
            onClose();
        });
        popup.appendChild(close);

        if (cfg.popupPhoto !== false && loc.popupPhoto !== false && loc.image && isSafeUrl(loc.image)) {
            // The image sits in a box that controls the aspect ratio, so the
            // theme's own image CSS cannot stretch it.
            var photoBox = el('div', 'ml-popup-photo');
            var img = el('img');
            img.src = loc.image;
            img.alt = '';
            img.decoding = 'async';
            photoBox.appendChild(img);
            popup.appendChild(photoBox);
        }

        var body = el('div', 'ml-popup-body');
        body.appendChild(el('h4', 'ml-popup-title', loc.name));

        if (loc.address) {
            var addr = el('p', 'ml-popup-addr');
            loc.address.split(/\r?\n/).forEach(function (line, i) {
                if (i) addr.appendChild(document.createElement('br'));
                addr.appendChild(document.createTextNode(line));
            });
            body.appendChild(addr);
        }

        // "2.3 km away" - filled in (or emptied) when the visitor uses the Near me button
        var distLine = el('p', 'ml-popup-dist');
        if (typeof loc.dist === 'number') {
            distLine.textContent = awayLabel(loc.dist, cfg);
        } else {
            distLine.hidden = true;
        }
        body.appendChild(distLine);

        if (loc.phone || loc.hours) {
            var meta = el('p', 'ml-popup-meta');
            if (loc.phone) {
                var tel = el('a', '', loc.phone);
                tel.href = 'tel:' + loc.phone.replace(/[^\d+]/g, '');
                meta.appendChild(tel);
            }
            if (loc.phone && loc.hours) meta.appendChild(document.createElement('br'));
            if (loc.hours) meta.appendChild(document.createTextNode(loc.hours));
            body.appendChild(meta);
        }

        var actions = el('div', 'ml-popup-actions');

        if (loc.btnText && loc.btnUrl && isSafeUrl(loc.btnUrl)) {
            var extra = el('a', 'ml-popup-btn', loc.btnText);
            extra.href = loc.btnUrl;
            if (loc.btnNew) {
                extra.target = '_blank';
                extra.rel = 'noopener noreferrer';
            }
            actions.appendChild(extra);
        }

        // Directions open in the chosen app (works for visitors even when the map itself is OpenStreetMap).
        // After "Near me" the route starts from the visitor's position.
        if (cfg.directions && loc.lat !== null && loc.lng !== null) {
            var dir = el('a', 'ml-popup-btn ml-popup-dir', cfg.directionsText || 'Get Directions');
            dir.dataset.locId = String(loc.id);
            dir.href = directionsUrl(loc, cfg);
            dir.target = '_blank';
            dir.rel = 'noopener noreferrer';
            actions.appendChild(dir);
        }

        if (actions.childNodes.length) body.appendChild(actions);

        popup.appendChild(body);
        return popup;
    }

    function buildClusterElement(count, cfg, onClick) {
        var wrap = el('div', 'ml-cluster-wrap');
        var btn = el('button', 'ml-cluster');
        btn.type = 'button';
        btn.setAttribute('aria-label', (cfg.clusterLabel || '%d locations, click to zoom in').replace('%d', String(count)));
        btn.appendChild(el('span', 'ml-cluster-count', String(count)));
        // Bigger groups get a slightly bigger circle
        var size = Math.min(58, Math.round(34 + Math.log(count) / Math.LN10 * 14));
        wrap.style.setProperty('--ml-cl-size', size + 'px');
        wrap.appendChild(btn);
        wrap.addEventListener('click', function (e) {
            e.stopPropagation();
            onClick();
        });
        return wrap;
    }

    function buildUserElement(cfg) {
        var wrap = el('div', 'ml-user-wrap');
        wrap.setAttribute('role', 'img');
        wrap.setAttribute('aria-label', cfg.youText || 'You are here');
        wrap.title = cfg.youText || 'You are here';
        wrap.appendChild(el('span', 'ml-user-dot'));
        return wrap;
    }

    function buildMarkerElement(loc, cfg, adapter, onToggle, onClose) {
        var wrap = el('div', 'ml-marker');

        var pin = el('button', 'ml-pin');
        pin.type = 'button';
        pin.setAttribute('aria-label', loc.name);

        var pinImage = loc.pin || cfg.pinImage;
        if (pinImage && isSafeUrl(pinImage)) {
            var img = el('img');
            img.src = pinImage;
            img.alt = '';
            pin.appendChild(img);
        } else {
            pin.innerHTML = PIN_SVG; // constant string, no user data
        }
        wrap.appendChild(pin);

        wrap.appendChild(el('span', 'ml-marker-label', loc.name));

        var popup = buildPopup(loc, cfg, onClose);
        wrap.appendChild(popup);
        adapter.protect(popup);

        wrap.addEventListener('click', function (e) {
            if (popup.contains(e.target)) return;
            e.stopPropagation();
            onToggle();
        });

        return { el: wrap, popup: popup };
    }

    /* ===============================================================
     * Adapters: the only code that knows about Google or Leaflet.
     * Every position is a plain { lat, lng } object.
     * ============================================================= */
    var GoogleMarkerClass = null;

    function getGoogleMarkerClass() {
        if (GoogleMarkerClass) return GoogleMarkerClass;

        function MLMarker(position, node) {
            google.maps.OverlayView.call(this);
            this.position = position;
            this.node = node;
        }
        MLMarker.prototype = Object.create(google.maps.OverlayView.prototype);
        MLMarker.prototype.constructor = MLMarker;

        MLMarker.prototype.onAdd = function () {
            this.getPanes().overlayMouseTarget.appendChild(this.node);
        };

        MLMarker.prototype.draw = function () {
            var projection = this.getProjection();
            if (!projection) return;
            var point = projection.fromLatLngToDivPixel(this.position);
            if (!point) return;
            this.node.style.left = Math.round(point.x) + 'px';
            this.node.style.top = Math.round(point.y) + 'px';
        };

        MLMarker.prototype.onRemove = function () {
            if (this.node.parentNode) this.node.parentNode.removeChild(this.node);
        };

        GoogleMarkerClass = MLMarker;
        return GoogleMarkerClass;
    }

    function googleAdapter(canvas, cfg, startCenter) {
        var Marker = getGoogleMarkerClass();

        var options = {
            center: startCenter,
            zoom: cfg.zoom || 12,
            mapTypeId: cfg.mapType || 'roadmap',
            gestureHandling: cfg.gesture === 'greedy' ? 'greedy' : 'cooperative',
            zoomControl: !!cfg.showZoom,
            fullscreenControl: !!cfg.showFull,
            mapTypeControl: !!cfg.showMapType,
            streetViewControl: !!cfg.showStreet,
            clickableIcons: false
        };

        var styles = null;
        if (cfg.mapStyle === 'custom') {
            var custom = parseJson(cfg.customStyle, null);
            styles = Array.isArray(custom) ? custom : null;
        } else {
            styles = GOOGLE_STYLES[cfg.mapStyle] || null;
        }
        if (styles) options.styles = styles;

        var map = new google.maps.Map(canvas, options);

        return {
            name: 'google',

            geocode: function (address) {
                return googleGeocode(address);
            },

            protect: function (node) {
                if (google.maps.OverlayView.preventMapHitsAndGesturesFrom) {
                    google.maps.OverlayView.preventMapHitsAndGesturesFrom(node);
                }
            },

            addMarker: function (pos, node) {
                var latLng = new google.maps.LatLng(pos.lat, pos.lng);
                var overlay = new Marker(latLng, node);
                overlay.setMap(map);
                return {
                    tip: function () {
                        var projection = overlay.getProjection();
                        if (!projection) return null;
                        var p = projection.fromLatLngToContainerPixel(latLng);
                        return p ? { x: p.x, y: p.y } : null;
                    },
                    raise: function () { /* the CSS z-index of .ml-active handles it */ },
                    remove: function () { overlay.setMap(null); }
                };
            },

            fit: function (positions) {
                var bounds = new google.maps.LatLngBounds();
                positions.forEach(function (p) { bounds.extend(p); });
                map.fitBounds(bounds, 56);
                google.maps.event.addListenerOnce(map, 'idle', function () {
                    if (map.getZoom() > 17) map.setZoom(17);
                });
            },

            setView: function (pos, zoom) {
                map.setCenter(pos);
                map.setZoom(zoom);
            },

            getZoom: function () { return map.getZoom(); },
            setZoom: function (z) { map.setZoom(z); },
            panBy: function (dx, dy) { map.panBy(dx, dy); },
            // World pixel position at the current zoom (used for clustering); null until Google is ready
            project: function (pos) {
                var projection = map.getProjection();
                var zoom = map.getZoom();
                if (!projection || typeof zoom !== 'number') return null;
                var pt = projection.fromLatLngToPoint(new google.maps.LatLng(pos.lat, pos.lng));
                if (!pt) return null;
                var scale = Math.pow(2, zoom);
                return { x: pt.x * scale, y: pt.y * scale };
            },
            onView: function (cb) { map.addListener('idle', cb); },
            size: function () {
                var r = canvas.getBoundingClientRect();
                return { width: r.width, height: r.height };
            },
            onClick: function (cb) { map.addListener('click', cb); },
            onceIdle: function (cb) { google.maps.event.addListenerOnce(map, 'idle', cb); },

            destroy: function () {
                if (window.google && google.maps && google.maps.event) {
                    google.maps.event.clearInstanceListeners(map);
                }
                canvas.innerHTML = '';
            }
        };
    }

    function leafletAdapter(canvas, cfg, startCenter) {
        var greedy = cfg.gesture === 'greedy';

        canvas.classList.remove('ml-osm-silver', 'ml-osm-dark');
        if (cfg.mapStyle === 'silver') canvas.classList.add('ml-osm-silver');
        if (cfg.mapStyle === 'dark') canvas.classList.add('ml-osm-dark');

        var map = L.map(canvas, {
            zoomControl: !!cfg.showZoom,
            scrollWheelZoom: greedy,
            // A one finger drag should scroll the page on phones unless the visitor opted for a greedy map
            dragging: greedy || !L.Browser.mobile,
            tap: false,
            keyboard: true,
            zoomSnap: 1
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
        }).addTo(map);

        map.setView([startCenter.lat, startCenter.lng], cfg.zoom || 12);

        // Ctrl / Cmd + wheel zooms when the plain wheel is left to the page
        var onWheel = null;
        if (!greedy) {
            var lastWheel = 0;
            onWheel = function (e) {
                if (!(e.ctrlKey || e.metaKey)) return;
                e.preventDefault();
                var now = Date.now();
                if (now - lastWheel < 180) return;
                lastWheel = now;
                map.setZoom(map.getZoom() + (e.deltaY < 0 ? 1 : -1));
            };
            canvas.addEventListener('wheel', onWheel, { passive: false });
        }

        // The container can be 0px high while Elementor lays the page out; keep Leaflet in sync
        var observer = null;
        if (window.ResizeObserver) {
            observer = new ResizeObserver(function () { map.invalidateSize(); });
            observer.observe(canvas);
        }
        window.setTimeout(function () { map.invalidateSize(); }, 200);

        return {
            name: 'osm',

            geocode: function (address) {
                return nominatimGeocode(address, cfg.lang);
            },

            protect: function (node) {
                L.DomEvent.disableClickPropagation(node);
                L.DomEvent.disableScrollPropagation(node);
            },

            addMarker: function (pos, node) {
                var icon = L.divIcon({
                    className: 'ml-leaflet-icon',
                    html: node,
                    iconSize: [0, 0],
                    iconAnchor: [0, 0]
                });
                var marker = L.marker([pos.lat, pos.lng], { icon: icon, keyboard: false }).addTo(map);
                return {
                    tip: function () {
                        var p = map.latLngToContainerPoint([pos.lat, pos.lng]);
                        return { x: p.x, y: p.y };
                    },
                    raise: function (on) { marker.setZIndexOffset(on ? 1000 : 0); },
                    remove: function () { marker.remove(); }
                };
            },

            fit: function (positions) {
                var points = positions.map(function (p) { return [p.lat, p.lng]; });
                map.fitBounds(L.latLngBounds(points), { padding: [56, 56], maxZoom: 17 });
            },

            setView: function (pos, zoom) {
                map.setView([pos.lat, pos.lng], zoom);
            },

            getZoom: function () { return map.getZoom(); },
            setZoom: function (z) { map.setZoom(z); },
            panBy: function (dx, dy) { map.panBy([dx, dy]); },
            project: function (pos) {
                var pt = map.project([pos.lat, pos.lng], map.getZoom());
                return { x: pt.x, y: pt.y };
            },
            onView: function (cb) { map.on('zoomend moveend', cb); },
            size: function () {
                var s = map.getSize();
                return { width: s.x, height: s.y };
            },
            onClick: function (cb) { map.on('click', cb); },
            onceIdle: function (cb) {
                var done = false;
                function run() {
                    if (done) return;
                    done = true;
                    cb();
                }
                map.once('moveend', run);
                window.setTimeout(run, 700); // moveend does not fire when nothing moved
            },

            destroy: function () {
                if (observer) observer.disconnect();
                if (onWheel) canvas.removeEventListener('wheel', onWheel);
                map.remove();
                canvas.classList.remove('ml-osm-silver', 'ml-osm-dark');
            }
        };
    }

    /* ===============================================================
     * Widget
     * ============================================================= */
    function initMapLocator(wrap) {
        if (!wrap || wrap.dataset.mlReady === 'true') return;
        wrap.dataset.mlReady = 'true';

        var cfg = parseJson(wrap.dataset.config, {});
        var locations = parseJson(wrap.dataset.locations, []);
        var canvas = wrap.querySelector('.ml-map-canvas');
        var msg = wrap.querySelector('.ml-map-msg');
        var panel = wrap.querySelector('.ml-panel');
        var itemButtons = Array.prototype.slice.call(wrap.querySelectorAll('.ml-item'));

        var adapter = null;
        var provider = null;
        var runId = 0;        // bumps on every (re)start so old async work can stop itself
        var markers = {};     // id -> { handle, el, popup, position }
        var activeId = null;
        var visible = {};     // id -> bool (search + chip filter)
        var mapBox = wrap.querySelector('.ml-map');
        var toggleBtn = wrap.querySelector('.ml-toggle');
        var isOverlay = cfg.layout === 'overlay' && !!toggleBtn && !!panel;
        var filterQuery = '';
        var filterCat = '';   // '' = all categories
        var clusterHandles = [];  // overlay handles of the cluster circles on the map
        var clusterSig = '';      // which pins are grouped right now (avoids needless rebuilds)
        var tearing = false;
        var userPos = null;       // set while "Near me" is on
        var userHandle = null;
        var pendingLocate = false;
        var nearBusy = false;
        var nearBtn = null;
        var nearLabel = null;
        var nearNote = null;
        var noteTimer = null;

        locations.forEach(function (l) { visible[l.id] = true; });

        /* ----- overlay layout: the list opens over the map from a hamburger button ----- */
        function panelIsOpen() {
            return wrap.classList.contains('ml-panel-open');
        }

        function setPanelOpen(on) {
            if (!isOverlay) return;
            wrap.classList.toggle('ml-panel-open', on);
            toggleBtn.setAttribute('aria-expanded', on ? 'true' : 'false');
            toggleBtn.setAttribute('aria-label', (on ? cfg.hideListText : cfg.showListText) || '');
        }

        if (isOverlay) {
            toggleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                setPanelOpen(!panelIsOpen());
            });
        }

        function onMapClick() {
            closeActive();
            if (isOverlay) setPanelOpen(false);
        }

        /* ----- bottom sheet (phones): the tooltip docks to the bottom of the map ----- */
        var sheet = null;
        var sheetMode = false;
        var sheetQuery = null;

        function sheetBreakpoint() {
            try {
                var bp = window.elementorFrontend.config.responsive.activeBreakpoints.mobile.value;
                if (bp) return parseInt(bp, 10);
            } catch (e) { /* use the default */ }
            return 767;
        }

        if (cfg.sheet && mapBox) {
            sheet = el('div', 'ml-sheet');
            sheet.setAttribute('aria-live', 'polite');
            mapBox.appendChild(sheet);

            // Swipe down on the sheet to close it
            var touchY = null;
            sheet.addEventListener('touchstart', function (e) {
                touchY = e.touches.length === 1 ? e.touches[0].clientY : null;
            }, { passive: true });
            sheet.addEventListener('touchend', function (e) {
                if (touchY === null) return;
                var dy = e.changedTouches[0].clientY - touchY;
                touchY = null;
                var pop = sheet.querySelector('.ml-popup');
                if (dy > 60 && (!pop || pop.scrollTop <= 0)) closeActive();
            }, { passive: true });

            sheetQuery = window.matchMedia('(max-width: ' + sheetBreakpoint() + 'px)');
            sheetMode = sheetQuery.matches;
            wrap.classList.toggle('ml-sheet-mode', sheetMode);

            var onSheetChange = function () {
                sheetMode = sheetQuery.matches;
                wrap.classList.toggle('ml-sheet-mode', sheetMode);
                if (activeId !== null) {
                    var again = activeId;
                    closeActive();
                    open(again, true);
                }
            };
            if (sheetQuery.addEventListener) {
                sheetQuery.addEventListener('change', onSheetChange);
            } else if (sheetQuery.addListener) {
                sheetQuery.addListener(onSheetChange);
            }
        }

        function showSheet(id) {
            var loc = locations.filter(function (l) { return l.id === id; })[0];
            if (!sheet || !loc) return;
            sheet.innerHTML = '';
            var grip = el('span', 'ml-sheet-grip');
            grip.setAttribute('aria-hidden', 'true');
            sheet.appendChild(grip);
            sheet.appendChild(buildPopup(loc, cfg, closeActive));
            sheet.scrollTop = 0;
            sheet.classList.add('ml-sheet-open');
        }

        function hideSheet() {
            if (!sheet) return;
            sheet.classList.remove('ml-sheet-open');
        }

        /* ----- the list sits above / below the map on small screens ----- */
        function scrollMapIntoView() {
            if (!mapBox) return;
            var stacked = false;
            try { stacked = window.getComputedStyle(wrap).flexDirection.indexOf('column') === 0; } catch (e) { /* ignore */ }
            if (!stacked) return;

            var r = mapBox.getBoundingClientRect();
            var vh = window.innerHeight || document.documentElement.clientHeight;
            if (r.top >= 0 && r.bottom <= vh) return; // already fully visible

            var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            mapBox.scrollIntoView({
                behavior: reduce ? 'auto' : 'smooth',
                block: r.height < vh * 0.9 ? 'center' : 'start'
            });
        }

        function showMessage(text) {
            if (pendingLocate) {
                pendingLocate = false;
                setBusy(false);
            }
            if (!msg) return;
            msg.textContent = text;
            msg.hidden = false;
        }

        function hideMessage() {
            if (msg) msg.hidden = true;
        }

        /* ----- selecting a location ----- */
        function setActiveButton(id) {
            itemButtons.forEach(function (b) {
                var on = id !== null && String(b.dataset.id) === String(id);
                b.classList.toggle('ml-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        }

        function scrollItemIntoView(id) {
            if (!panel) return;
            var btn = itemButtons.filter(function (b) { return String(b.dataset.id) === String(id); })[0];
            if (!btn) return;
            var top = btn.getBoundingClientRect().top - panel.getBoundingClientRect().top + panel.scrollTop;
            var bottom = top + btn.offsetHeight;
            var tools = panel.querySelector('.ml-tools');
            var barH = tools && window.getComputedStyle(tools).position === 'sticky' ? tools.offsetHeight : 0;
            if (top < panel.scrollTop + barH + 8) {
                panel.scrollTo({ top: Math.max(0, top - barH - 12), behavior: 'smooth' });
            } else if (bottom > panel.scrollTop + panel.clientHeight - 8) {
                panel.scrollTo({ top: bottom - panel.clientHeight + 24, behavior: 'smooth' });
            }
        }

        function closeActive(skipRefresh) {
            if (activeId !== null && markers[activeId]) {
                markers[activeId].el.classList.remove('ml-active');
                markers[activeId].handle.raise(false);
            }
            activeId = null;
            hideSheet();
            setActiveButton(null);
            // The pin that was open may belong to a group again
            if (skipRefresh !== true) refreshClusters(false);
        }

        function bringIntoView(entry) {
            if (!adapter) return;
            var tip = entry.handle.tip();
            if (!tip) return;
            var size = adapter.size();

            var pinHeight = entry.el.offsetHeight || 36;
            var targetY;
            var targetX = size.width / 2;

            if (sheetMode && sheet) {
                // Keep the pin in the part of the map the sheet does not cover
                var free = Math.max(80, size.height - sheet.offsetHeight);
                targetY = Math.max(pinHeight + 12, free / 2 + pinHeight / 2);
            } else {
                var popupHeight = entry.popup.offsetHeight || 220;
                targetY = Math.min(size.height - 24, popupHeight + pinHeight + 28);
            }

            var dx = tip.x - targetX;
            var dy = tip.y - targetY;
            if (Math.abs(dx) > 1 || Math.abs(dy) > 1) {
                adapter.panBy(dx, dy);
            }
        }

        function open(id, fromList) {
            var entry = markers[id];
            if (!entry || !adapter) return;

            closeActive(true);
            activeId = id;
            entry.el.classList.add('ml-active');
            entry.el.classList.remove('ml-clustered'); // an open pin is never hidden inside a group
            entry.handle.raise(true);
            setActiveButton(id);
            refreshClusters(false);

            if (sheetMode) showSheet(id);

            if (fromList) {
                scrollMapIntoView();
            } else {
                scrollItemIntoView(id);
            }

            if (cfg.focusZoom > 0 && adapter.getZoom() < cfg.focusZoom) {
                adapter.setZoom(cfg.focusZoom);
            }

            window.requestAnimationFrame(function () {
                bringIntoView(entry);
            });
        }

        function toggle(id, fromList) {
            if (activeId !== null && String(activeId) === String(id)) {
                closeActive();
            } else {
                open(id, fromList);
            }
        }

        itemButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = parseInt(btn.dataset.id, 10);
                if (!markers[id]) return; // pin not on the map (yet, or not found)
                toggle(id, true);
                if (isOverlay && cfg.closeAfterSelect) setPanelOpen(false);
            });
        });

        /* ----- view ----- */
        function visiblePositions() {
            var list = [];
            Object.keys(markers).forEach(function (key) {
                if (visible[key]) list.push(markers[key].position);
            });
            return list;
        }

        function fitToVisible() {
            if (!adapter) return;
            var list = visiblePositions();
            if (!list.length) return;
            if (list.length === 1) {
                adapter.setView(list[0], cfg.zoom || 14);
            } else {
                adapter.fit(list);
            }
        }

        /* ----- search, category chips and highlighting ----- */
        var searchInput = wrap.querySelector('.ml-search-input');
        var emptyNote = wrap.querySelector('.ml-empty');
        var chips = Array.prototype.slice.call(wrap.querySelectorAll('.ml-chip'));
        var markTargets = Array.prototype.slice.call(
            wrap.querySelectorAll('.ml-item-name, .ml-item-addr, .ml-item-phone, .ml-cat-title')
        );

        function escapeRegExp(text) {
            return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function clearMarks() {
            Array.prototype.forEach.call(wrap.querySelectorAll('mark.ml-mark'), function (mark) {
                var parent = mark.parentNode;
                if (!parent) return;
                parent.replaceChild(document.createTextNode(mark.textContent), mark);
                parent.normalize();
            });
        }

        // Wraps every match in a text node with <mark>; only text nodes are touched, never HTML
        function markIn(root, regex) {
            var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
            var nodes = [];
            while (walker.nextNode()) nodes.push(walker.currentNode);

            nodes.forEach(function (node) {
                if (node.parentNode && node.parentNode.classList && node.parentNode.classList.contains('ml-item-dist')) return;
                var text = node.nodeValue;
                regex.lastIndex = 0;
                if (!regex.test(text)) return;
                regex.lastIndex = 0;

                var frag = document.createDocumentFragment();
                var last = 0;
                var m;
                while ((m = regex.exec(text)) !== null) {
                    if (m[0] === '') { regex.lastIndex++; continue; }
                    if (m.index > last) frag.appendChild(document.createTextNode(text.slice(last, m.index)));
                    frag.appendChild(el('mark', 'ml-mark', m[0]));
                    last = m.index + m[0].length;
                }
                if (last < text.length) frag.appendChild(document.createTextNode(text.slice(last)));
                node.parentNode.replaceChild(frag, node);
            });
        }

        function applyHighlight(q) {
            clearMarks();
            if (!q || cfg.highlight === false) return;
            var regex = new RegExp(escapeRegExp(q), 'gi');
            markTargets.forEach(function (target) {
                var li = target.closest('li');
                var cat = target.closest('.ml-cat');
                if ((li && li.hidden) || (cat && cat.hidden)) return;
                markIn(target, regex);
            });
        }

        function applyFilters() {
            var q = filterQuery;
            var any = false;

            itemButtons.forEach(function (btn) {
                var inCat = filterCat === '' || String(btn.dataset.cat) === filterCat;
                var inText = !q || (btn.dataset.search || '').indexOf(q) !== -1;
                var match = inCat && inText;
                var li = btn.closest('li');
                if (li) li.hidden = !match;
                var id = parseInt(btn.dataset.id, 10);
                visible[id] = match;
                if (markers[id]) markers[id].el.classList.toggle('ml-hidden', !match);
                if (match) any = true;
            });

            Array.prototype.forEach.call(wrap.querySelectorAll('.ml-cat'), function (cat) {
                cat.hidden = !cat.querySelector('li:not([hidden])');
            });

            if (emptyNote) emptyNote.hidden = any;

            applyHighlight(q);

            if (activeId !== null && !visible[activeId]) closeActive(true);
            fitToVisible();
            refreshClusters(false);
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                filterQuery = searchInput.value.trim().toLowerCase();
                applyFilters();
            });
        }

        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                filterCat = chip.dataset.cat || '';
                chips.forEach(function (c) {
                    var on = (c.dataset.cat || '') === filterCat;
                    c.classList.toggle('ml-chip-active', on);
                    c.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                if (panel) panel.scrollTop = 0;
                applyFilters();
            });
        });

        /* ----- marker clustering -----
         * Grid based: pins whose screen positions fall in the same cell are grouped. Works the same
         * for Google and OpenStreetMap because it only needs adapter.project(). */
        function clearClusterHandles() {
            clusterHandles.forEach(function (h) {
                try { h.remove(); } catch (e) { /* already gone */ }
            });
            clusterHandles = [];
            clusterSig = '';
        }

        function clearClusters() {
            clearClusterHandles();
            Object.keys(markers).forEach(function (key) {
                markers[key].el.classList.remove('ml-clustered');
            });
        }

        function zoomToCluster(ids) {
            if (!adapter) return;
            closeActive(true);
            var positions = ids.map(function (id) { return markers[id].position; });
            var before = adapter.getZoom();
            adapter.fit(positions);
            // Pins on (almost) the same spot do not zoom in far enough by themselves
            adapter.onceIdle(function () {
                if (adapter && adapter.getZoom() <= before) {
                    adapter.setZoom(Math.min(before + 2, 19));
                }
            });
        }

        function refreshClusters(force) {
            if (!adapter || tearing || !cfg.cluster) return;

            var zoom = adapter.getZoom();
            var stopAt = Math.min(cfg.clusterMaxZoom || 16, 19);
            if (typeof zoom !== 'number' || zoom >= stopAt) {
                if (clusterSig !== '') clearClusters();
                return;
            }

            var cell = cfg.clusterRadius || 60;
            var min = Math.max(2, cfg.clusterMin || 2);
            var cells = {};
            var notReady = false;

            Object.keys(markers).forEach(function (key) {
                var id = parseInt(key, 10);
                if (!visible[id] || id === activeId) return;
                var pt = adapter.project(markers[id].position);
                if (!pt) { notReady = true; return; }
                var cellKey = Math.floor(pt.x / cell) + ':' + Math.floor(pt.y / cell);
                (cells[cellKey] = cells[cellKey] || []).push(id);
            });
            if (notReady) return; // Google has no projection yet; its idle event calls this again

            var groups = [];
            Object.keys(cells).forEach(function (cellKey) {
                if (cells[cellKey].length >= min) groups.push(cells[cellKey]);
            });

            var sig = groups.map(function (g) {
                return g.slice().sort(function (a, b) { return a - b; }).join(',');
            }).sort().join('|');
            if (!force && sig === clusterSig) return;

            clearClusters();
            clusterSig = sig;

            groups.forEach(function (ids) {
                var lat = 0;
                var lng = 0;
                ids.forEach(function (id) {
                    lat += markers[id].position.lat;
                    lng += markers[id].position.lng;
                    markers[id].el.classList.add('ml-clustered');
                });
                var node = buildClusterElement(ids.length, cfg, function () { zoomToCluster(ids); });
                clusterHandles.push(adapter.addMarker({ lat: lat / ids.length, lng: lng / ids.length }, node));
            });
        }

        /* ----- "Near me" -----
         * Shows the visitor on the map, adds a distance to every place, sorts the list nearest first
         * and zooms to the closest few. The location is only read in the browser; nothing is sent anywhere. */
        function locById(id) {
            for (var i = 0; i < locations.length; i++) {
                if (locations[i].id === id) return locations[i];
            }
            return null;
        }

        function hideNote() {
            window.clearTimeout(noteTimer);
            if (nearNote) nearNote.hidden = true;
        }

        function showNote(text, link, ttl) {
            if (!nearNote) return;
            window.clearTimeout(noteTimer);
            nearNote.textContent = '';
            nearNote.appendChild(el('span', 'ml-near-note-text', text));
            if (link) nearNote.appendChild(link);
            var x = el('button', 'ml-near-note-x', '\u00d7');
            x.type = 'button';
            x.setAttribute('aria-label', cfg.closeText || 'Close');
            x.addEventListener('click', hideNote);
            nearNote.appendChild(x);
            nearNote.hidden = false;
            if (ttl) noteTimer = window.setTimeout(hideNote, ttl);
        }

        function setNearUi(on) {
            if (!nearBtn) return;
            nearBtn.classList.toggle('ml-near-on', !!on);
            nearBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
            nearLabel.textContent = (on ? cfg.nearMeClearText : cfg.nearMeText) || '';
        }

        function setBusy(on) {
            nearBusy = !!on;
            if (!nearBtn) return;
            nearBtn.classList.toggle('ml-near-busy', nearBusy);
            nearBtn.setAttribute('aria-busy', nearBusy ? 'true' : 'false');
            if (nearBusy) {
                nearLabel.textContent = cfg.nearMeBusyText || '';
            } else {
                setNearUi(!!userPos);
            }
        }

        function placeUser() {
            if (!adapter || !userPos) return;
            if (userHandle) {
                try { userHandle.remove(); } catch (e) { /* already gone */ }
            }
            userHandle = adapter.addMarker({ lat: userPos.lat, lng: userPos.lng }, buildUserElement(cfg));
        }

        function updateDistances() {
            itemButtons.forEach(function (btn) {
                var id = parseInt(btn.dataset.id, 10);
                var loc = locById(id);
                var hasDist = !!loc && typeof loc.dist === 'number';

                var name = btn.querySelector('.ml-item-name');
                if (name) {
                    var old = name.querySelector('.ml-item-dist');
                    if (old) name.removeChild(old);
                    if (hasDist) name.appendChild(el('span', 'ml-item-dist', formatDistance(loc.dist, cfg)));
                }

                var entry = markers[id];
                var line = entry ? entry.popup.querySelector('.ml-popup-dist') : null;
                if (line) {
                    line.textContent = hasDist ? awayLabel(loc.dist, cfg) : '';
                    line.hidden = !hasDist;
                }
            });
        }

        function updateDirectionLinks() {
            Array.prototype.forEach.call(wrap.querySelectorAll('a.ml-popup-dir'), function (a) {
                var loc = locById(parseInt(a.dataset.locId, 10));
                if (loc) a.href = directionsUrl(loc, cfg);
            });
        }

        function recomputeDistances() {
            if (!userPos) return;
            locations.forEach(function (loc) {
                if (markers[loc.id]) loc.dist = haversineKm(userPos, markers[loc.id].position);
            });
            updateDistances();
            updateDirectionLinks();
        }

        // Nearest first inside every category; passing false puts the list back in its original order
        function sortLists(byDistance) {
            Array.prototype.forEach.call(wrap.querySelectorAll('ul.ml-items'), function (ul) {
                var rows = Array.prototype.slice.call(ul.children);
                rows.forEach(function (li, i) {
                    if (li.dataset.mlOrder === undefined) li.dataset.mlOrder = String(i);
                });
                var distOf = function (li) {
                    var btn = li.querySelector('.ml-item');
                    var loc = btn ? locById(parseInt(btn.dataset.id, 10)) : null;
                    return loc && typeof loc.dist === 'number' ? loc.dist : Infinity;
                };
                rows.sort(function (a, b) {
                    if (byDistance) {
                        var da = distOf(a);
                        var db = distOf(b);
                        if (da !== db) return da - db;
                    }
                    return parseInt(a.dataset.mlOrder, 10) - parseInt(b.dataset.mlOrder, 10);
                });
                rows.forEach(function (li) { ul.appendChild(li); });
            });
            if (panel) panel.scrollTop = 0;
        }

        function applyUser(pos) {
            userPos = { lat: pos.lat, lng: pos.lng };
            cfg.origin = { lat: pos.lat, lng: pos.lng };
            placeUser();
            recomputeDistances();
            if (cfg.nearSort) sortLists(true);
            setNearUi(true);

            var ranked = locations.filter(function (l) {
                return markers[l.id] && visible[l.id] && typeof l.dist === 'number';
            }).sort(function (a, b) { return a.dist - b.dist; });

            if (!ranked.length) {
                adapter.setView(userPos, Math.max(cfg.zoom || 12, 13));
                showNote(cfg.msgNoneNear, null, 8000);
                return;
            }

            closeActive();

            var points = [userPos];
            ranked.slice(0, cfg.nearCount || 3).forEach(function (l) { points.push(markers[l.id].position); });
            adapter.fit(points);

            var first = ranked[0];
            var link = null;
            if (cfg.directions) {
                link = el('a', 'ml-near-note-link', cfg.directionsText || 'Get Directions');
                link.href = directionsUrl(first, cfg);
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
            }
            showNote(
                (cfg.nearestText || 'Nearest: %s').replace('%s', first.name + ' (' + formatDistance(first.dist, cfg) + ')'),
                link,
                0
            );

            if (cfg.nearOpen) {
                // Google fires no idle event when the view did not change, so a timer is the safety net
                var opened = false;
                var openNearest = function () {
                    if (opened) return;
                    opened = true;
                    if (userPos && wrap.isConnected) open(first.id, false);
                };
                adapter.onceIdle(openNearest);
                window.setTimeout(openNearest, 1000);
            }
        }

        function clearNear() {
            userPos = null;
            cfg.origin = null;
            if (userHandle) {
                try { userHandle.remove(); } catch (e) { /* already gone */ }
                userHandle = null;
            }
            locations.forEach(function (loc) { delete loc.dist; });
            updateDistances();
            updateDirectionLinks();
            sortLists(false);
            setNearUi(false);
            hideNote();
        }

        function locate() {
            if (!navigator.geolocation) {
                showNote(cfg.msgGeoNone, null, 8000);
                return;
            }
            if (window.isSecureContext === false) {
                showNote(cfg.msgGeoInsecure, null, 9000);
                return;
            }
            if (!adapter || !Object.keys(markers).length) {
                // The map is still loading (lazy start): go on as soon as the pins are placed
                pendingLocate = true;
                setBusy(true);
                return;
            }

            setBusy(true);
            navigator.geolocation.getCurrentPosition(function (position) {
                setBusy(false);
                if (!wrap.isConnected || !adapter) return;
                applyUser({ lat: position.coords.latitude, lng: position.coords.longitude });
            }, function (err) {
                setBusy(false);
                showNote(err && err.code === 1 ? cfg.msgGeoDenied : cfg.msgGeoFailed, null, 9000);
            }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
        }

        if (cfg.nearMe && mapBox) {
            nearBtn = el('button', 'ml-near');
            nearBtn.type = 'button';
            nearBtn.setAttribute('aria-pressed', 'false');
            nearBtn.insertAdjacentHTML('afterbegin', NEAR_SVG); // constant string, no user data
            nearLabel = el('span', 'ml-near-label', cfg.nearMeText || '');
            nearBtn.appendChild(nearLabel);
            nearBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (nearBusy) return;
                if (userPos) {
                    clearNear();
                } else {
                    locate();
                }
            });
            mapBox.appendChild(nearBtn);

            nearNote = el('div', 'ml-near-note');
            nearNote.setAttribute('role', 'status');
            nearNote.hidden = true;
            mapBox.appendChild(nearNote);
        }

        /* ----- building a map with one provider ----- */
        function teardown() {
            tearing = true;
            closeActive(true);
            clearClusterHandles();
            if (userHandle) {
                try { userHandle.remove(); } catch (e) { /* already gone */ }
                userHandle = null;
            }
            Object.keys(markers).forEach(function (key) {
                try { markers[key].handle.remove(); } catch (e) { /* already gone */ }
            });
            markers = {};
            if (adapter) {
                try { adapter.destroy(); } catch (e) { /* ignore */ }
            }
            adapter = null;
            wrap.classList.remove('ml-ready');
            canvas.innerHTML = '';
            canvas.removeAttribute('style'); // Google leaves inline styles on its container
            tearing = false;
        }

        function startCenter() {
            return cfg.center && cfg.center.length === 2 ?
                { lat: cfg.center[0], lng: cfg.center[1] } : { lat: 3.139, lng: 101.6869 };
        }

        function placeMarkers(myRun) {
            locations.forEach(function (loc) {
                if (loc.lat === null || loc.lng === null) return;

                var position = { lat: loc.lat, lng: loc.lng };
                var built = buildMarkerElement(
                    loc,
                    cfg,
                    adapter,
                    function () { toggle(loc.id, false); },
                    closeActive
                );

                var handle = adapter.addMarker(position, built.el);
                markers[loc.id] = { handle: handle, el: built.el, popup: built.popup, position: position };
                if (!visible[loc.id]) built.el.classList.add('ml-hidden');
            });

            if (myRun !== runId) return;
            wrap.classList.add('ml-ready');

            if (!Object.keys(markers).length) {
                showMessage(cfg.msgNoPins);
                return;
            }

            if (cfg.fitMode === 'center' && cfg.center && cfg.center.length === 2) {
                adapter.setView(startCenter(), cfg.zoom || 12);
            } else {
                fitToVisible();
            }

            refreshClusters(true);

            // Near me stays on if the map was rebuilt with another provider
            if (userPos) {
                placeUser();
                recomputeDistances();
            }

            if (pendingLocate) {
                pendingLocate = false;
                locate();
            }

            if (cfg.autoOpen) {
                var first = locations.filter(function (l) { return markers[l.id]; })[0];
                if (first) {
                    adapter.onceIdle(function () {
                        if (myRun === runId) open(first.id, false);
                    });
                }
            }
        }

        function resolvePositions(myRun) {
            var cache = readCache();
            var pending = [];

            locations.forEach(function (loc) {
                if (loc.lat !== null && loc.lng !== null) return;
                if (!loc.address) return;
                var hit = cache[provider + '|' + loc.address];
                if (hit && typeof hit.lat === 'number' && typeof hit.lng === 'number') {
                    loc.lat = hit.lat;
                    loc.lng = hit.lng;
                } else {
                    pending.push(loc);
                }
            });

            var lookups = pending.map(function (loc) {
                return adapter.geocode(loc.address).then(function (result) {
                    if (result) {
                        loc.lat = result.lat;
                        loc.lng = result.lng;
                        cache[provider + '|' + loc.address] = result;
                    }
                });
            });

            return Promise.all(lookups).then(function () {
                if (pending.length) writeCache(cache);
                return myRun === runId;
            });
        }

        function populate(myRun) {
            return resolvePositions(myRun).then(function (stillCurrent) {
                if (!stillCurrent || !wrap.isConnected) return;
                placeMarkers(myRun);
            });
        }

        function startOsm() {
            var myRun = ++runId;
            teardown();
            hideMessage();
            provider = 'osm';

            return loadLeaflet(cfg).then(function () {
                if (myRun !== runId || !wrap.isConnected) return;
                adapter = leafletAdapter(canvas, cfg, startCenter());
                adapter.onClick(onMapClick);
                adapter.onView(function () { refreshClusters(false); });
                return populate(myRun);
            }).catch(function () {
                if (myRun === runId) showMessage(cfg.msgOsm || cfg.msgAuth);
            });
        }

        // Google could not be used. Switch to OpenStreetMap when allowed, otherwise explain why.
        function googleFailed(myRun) {
            if (myRun !== undefined && myRun !== runId) return;
            if (cfg.osmFallback) {
                startOsm();
            } else {
                teardown();
                showMessage(cfg.msgAuth);
            }
        }

        function startGoogle() {
            var myRun = ++runId;
            teardown();
            hideMessage();
            provider = 'google';

            if (!cfg.apiKey) {
                if (cfg.osmFallback) {
                    startOsm();
                } else {
                    showMessage(cfg.msgNoKey);
                }
                return Promise.resolve();
            }

            if (authFailed) {
                googleFailed(myRun);
                return Promise.resolve();
            }

            return loadGoogle(cfg.apiKey, cfg.lang).then(function () {
                if (myRun !== runId || !wrap.isConnected) return;
                if (authFailed) {
                    googleFailed(myRun);
                    return;
                }
                adapter = googleAdapter(canvas, cfg, startCenter());
                adapter.onClick(onMapClick);
                adapter.onView(function () { refreshClusters(false); });
                return populate(myRun);
            }).catch(function () {
                googleFailed(myRun);
            });
        }

        // Google reports a bad key / billing / referrer problem after the map was already created
        document.addEventListener('imagint-maps-auth-failure', function onFail() {
            if (!wrap.isConnected) {
                document.removeEventListener('imagint-maps-auth-failure', onFail);
                return;
            }
            if (provider === 'google') googleFailed(runId);
        });

        // Escape closes the tooltip. The widget is re-created on every edit in Elementor,
        // so the document listener removes itself once this widget is gone.
        document.addEventListener('keydown', function onKey(e) {
            if (!wrap.isConnected) {
                document.removeEventListener('keydown', onKey);
                return;
            }
            if (e.key !== 'Escape') return;
            if (activeId !== null) {
                closeActive();
            } else if (isOverlay && panelIsOpen()) {
                setPanelOpen(false);
            }
        });

        function start() {
            if (cfg.provider === 'osm') {
                startOsm();
            } else {
                startGoogle();
            }
        }

        // Lazy start: the Google / Leaflet script and the map itself are only loaded once the
        // widget is near the screen (or the visitor touches it). A map far down the page, or
        // in a closed tab / accordion, costs nothing until it is needed.
        if (!cfg.lazy || !('IntersectionObserver' in window)) {
            start();
            return;
        }

        var started = false;
        var observer = null;

        function startOnce() {
            if (started) return;
            started = true;
            if (observer) observer.disconnect();
            ['pointerdown', 'focusin', 'keydown'].forEach(function (name) {
                wrap.removeEventListener(name, startOnce, true);
            });
            if (wrap.isConnected) start();
        }

        observer = new IntersectionObserver(function (entries) {
            for (var i = 0; i < entries.length; i++) {
                if (entries[i].isIntersecting) {
                    startOnce();
                    return;
                }
            }
        }, { rootMargin: '300px 0px' });
        observer.observe(wrap);

        // Keyboard or touch use before it scrolled into view (e.g. jumping straight to the list).
        ['pointerdown', 'focusin', 'keydown'].forEach(function (name) {
            wrap.addEventListener(name, startOnce, true);
        });
    }

    function boot() {
        elementorFrontend.hooks.addAction('frontend/element_ready/imagint_map_locator.default', function ($scope) {
            initMapLocator($scope[0].querySelector('.ml-wrap'));
        });
    }

    if (window.elementorFrontend && elementorFrontend.hooks) {
        boot();
    } else {
        $(window).on('elementor/frontend/init', boot);
    }
})(jQuery);
