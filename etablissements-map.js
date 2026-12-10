/**
 * Views/assets/js/etablissements-map.js — Module 3 : cartes (Leaflet + OpenStreetMap)
 *  - #map-public   : carte publique des établissements vérifiés (+ bouton « Près de moi »)
 *  - #map-picker   : choix de la position dans le formulaire (clic sur la carte)
 *  - .js-map-single: un seul établissement (détail FO / BO)
 *  - #map-admin    : carte du backoffice (couleur selon le statut)
 * Les textes sont insérés avec textContent : aucune injection HTML possible.
 */
(function () {
    'use strict';

    if (typeof L === 'undefined') { return; }

    var TUNISIA_CENTER = [33.9, 9.6];
    var TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    var ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

    // Centres approximatifs des 24 gouvernorats (pour recentrer la carte quand on choisit la ville).
    var VILLES = {
        'Ariana': [36.8625, 10.1956], 'Béja': [36.7256, 9.1817], 'Ben Arous': [36.7531, 10.2189],
        'Bizerte': [37.2744, 9.8739], 'Gabès': [33.8815, 10.0982], 'Gafsa': [34.425, 8.7842],
        'Jendouba': [36.5011, 8.7802], 'Kairouan': [35.6781, 10.0963], 'Kasserine': [35.1676, 8.8365],
        'Kébili': [33.7044, 8.969], 'Kef': [36.1826, 8.7148], 'Mahdia': [35.5047, 11.0622],
        'Manouba': [36.8101, 10.0863], 'Médenine': [33.3549, 10.5055], 'Monastir': [35.7643, 10.8113],
        'Nabeul': [36.4561, 10.7376], 'Sfax': [34.7406, 10.7603], 'Sidi Bouzid': [35.0382, 9.4849],
        'Siliana': [36.0849, 9.3708], 'Sousse': [35.8256, 10.6369], 'Tataouine': [32.9297, 10.4518],
        'Tozeur': [33.9197, 8.1335], 'Tunis': [36.8065, 10.1815], 'Zaghouan': [36.4029, 10.1429]
    };

    var STATUT_COLORS = { en_attente: '#ffc107', verifie: '#198754', suspendu: '#dc3545' };

    function baseMap(element, center, zoom) {
        var map = L.map(element, { minZoom: 5 }).setView(center || TUNISIA_CENTER, zoom || 6);
        L.tileLayer(TILES, { maxZoom: 18, attribution: ATTRIBUTION }).addTo(map);
        return map;
    }

    function readPoints(element) {
        try {
            var list = JSON.parse(element.getAttribute('data-points') || '[]');
            return Array.isArray(list) ? list : [];
        } catch (e) {
            return [];
        }
    }

    function text(tag, content, className) {
        var node = document.createElement(tag);
        node.textContent = content;
        if (className) { node.className = className; }
        return node;
    }

    function directionsLink(lat, lng) {
        var link = text('a', 'Itinéraire');
        link.href = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(lat + ',' + lng);
        link.target = '_blank';
        link.rel = 'noopener';
        return link;
    }

    function publicPopup(p) {
        var box = document.createElement('div');
        box.appendChild(text('strong', p.nom));
        box.appendChild(document.createElement('br'));
        box.appendChild(text('span', p.type + ' — ' + p.adresse + ', ' + p.ville));
        box.appendChild(document.createElement('br'));
        box.appendChild(directionsLink(p.lat, p.lng));
        return box;
    }

    function haversine(lat1, lng1, lat2, lng2) {
        var R = 6371;
        var rad = function (d) { return d * Math.PI / 180; };
        var dLat = rad(lat2 - lat1), dLng = rad(lng2 - lng1);
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * R * Math.asin(Math.sqrt(a));
    }

    // ---------- Carte publique ----------
    function initPublic(element) {
        var points = readPoints(element);
        var map = baseMap(element);
        var markers = {};
        var bounds = [];

        points.forEach(function (p) {
            var marker = L.marker([p.lat, p.lng]).addTo(map).bindPopup(publicPopup(p));
            markers[p.id] = marker;
            bounds.push([p.lat, p.lng]);
        });
        if (bounds.length === 1) { map.setView(bounds[0], 14); }
        else if (bounds.length > 1) { map.fitBounds(bounds, { padding: [30, 30] }); }

        // « Voir sur la carte »
        document.querySelectorAll('[data-focus]').forEach(function (button) {
            button.addEventListener('click', function () {
                var marker = markers[button.getAttribute('data-focus')];
                if (!marker) { return; }
                element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                map.setView(marker.getLatLng(), 15);
                marker.openPopup();
            });
        });

        // « Près de moi » : calcule la distance (formule de Haversine) et trie les cartes.
        var near = document.getElementById('btn-near');
        var status = document.getElementById('near-status');
        var userMarker = null;
        if (near) {
            near.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    status.textContent = "La géolocalisation n'est pas disponible sur ce navigateur.";
                    return;
                }
                status.textContent = 'Recherche de votre position...';
                navigator.geolocation.getCurrentPosition(function (pos) {
                    var lat = pos.coords.latitude, lng = pos.coords.longitude;
                    var distances = {};
                    points.forEach(function (p) { distances[p.id] = haversine(lat, lng, p.lat, p.lng); });

                    var list = document.getElementById('etab-list');
                    if (list) {
                        var cards = Array.prototype.slice.call(list.children);
                        cards.forEach(function (card) {
                            var d = distances[card.getAttribute('data-id')];
                            var badge = card.querySelector('.js-distance');
                            if (badge && d !== undefined) { badge.textContent = '≈ ' + d.toFixed(1) + ' km'; }
                        });
                        cards.sort(function (a, b) {
                            var da = distances[a.getAttribute('data-id')], db = distances[b.getAttribute('data-id')];
                            return (da === undefined ? 1e9 : da) - (db === undefined ? 1e9 : db);
                        }).forEach(function (card) { list.appendChild(card); });
                    }

                    if (userMarker) { map.removeLayer(userMarker); }
                    userMarker = L.circleMarker([lat, lng], { radius: 9, color: '#0d6efd', fillColor: '#0d6efd', fillOpacity: 0.8 })
                        .addTo(map).bindPopup(text('span', 'Vous êtes ici'));

                    var nearest = null;
                    points.forEach(function (p) { if (nearest === null || distances[p.id] < distances[nearest.id]) { nearest = p; } });
                    if (nearest) {
                        map.fitBounds([[lat, lng], [nearest.lat, nearest.lng]], { padding: [40, 40] });
                        markers[nearest.id].openPopup();
                        status.textContent = 'Le plus proche : ' + nearest.nom + ' (≈ ' + distances[nearest.id].toFixed(1) + ' km).';
                    } else {
                        map.setView([lat, lng], 12);
                        status.textContent = 'Aucun établissement géolocalisé.';
                    }
                }, function () {
                    status.textContent = "Impossible d'obtenir votre position (autorisation refusée ?).";
                }, { enableHighAccuracy: true, timeout: 10000 });
            });
        }
    }

    // ---------- Choix de la position (formulaire) ----------
    function initPicker(element) {
        var form = element.closest('form');
        var latInput = form.elements.latitude;
        var lngInput = form.elements.longitude;
        var label = document.getElementById('picker-label');
        var hasValue = latInput.value !== '' && lngInput.value !== '' && !isNaN(parseFloat(latInput.value)) && !isNaN(parseFloat(lngInput.value));
        var start = hasValue ? [parseFloat(latInput.value), parseFloat(lngInput.value)] : null;
        var map = baseMap(element, start, start ? 15 : 6);
        var marker = null;

        function setPoint(lat, lng) {
            latInput.value = lat.toFixed(6);
            lngInput.value = lng.toFixed(6);
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function () {
                    var p = marker.getLatLng();
                    setPoint(p.lat, p.lng);
                });
            }
            if (label) { label.textContent = 'Position choisie : ' + lat.toFixed(5) + ', ' + lng.toFixed(5); }
        }

        if (start) { setPoint(start[0], start[1]); }
        map.on('click', function (event) { setPoint(event.latlng.lat, event.latlng.lng); });

        // Recentre la carte sur la ville choisie (tant qu'aucun repère n'est posé).
        var ville = form.elements.ville;
        if (ville) {
            ville.addEventListener('change', function () {
                if (!marker && VILLES[ville.value]) { map.setView(VILLES[ville.value], 12); }
            });
        }

        var mine = document.getElementById('btn-my-position');
        if (mine) {
            mine.addEventListener('click', function () {
                if (!navigator.geolocation) { return; }
                navigator.geolocation.getCurrentPosition(function (pos) {
                    setPoint(pos.coords.latitude, pos.coords.longitude);
                    map.setView([pos.coords.latitude, pos.coords.longitude], 16);
                }, function () {
                    if (label) { label.textContent = "Impossible d'obtenir votre position."; }
                });
            });
        }
    }

    // ---------- Un seul établissement ----------
    function initSingle(element) {
        var lat = parseFloat(element.getAttribute('data-lat'));
        var lng = parseFloat(element.getAttribute('data-lng'));
        if (isNaN(lat) || isNaN(lng)) { return; }
        var map = baseMap(element, [lat, lng], 15);
        L.marker([lat, lng]).addTo(map).bindPopup(text('strong', element.getAttribute('data-name') || ''));
    }

    // ---------- Carte du backoffice ----------
    function initAdmin(element) {
        var points = readPoints(element);
        var map = baseMap(element);
        var bounds = [];

        points.forEach(function (p) {
            var color = STATUT_COLORS[p.statut] || '#6c757d';
            var marker = L.circleMarker([p.lat, p.lng], { radius: 10, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 0.95 }).addTo(map);

            var box = document.createElement('div');
            box.appendChild(text('strong', p.nom));
            box.appendChild(document.createElement('br'));
            box.appendChild(text('span', p.ville + ' — ' + p.statutLabel));
            box.appendChild(document.createElement('br'));
            var link = text('a', 'Voir le détail');
            link.href = 'index.php?page=etablissements&do=show&id=' + encodeURIComponent(p.id);
            box.appendChild(link);
            marker.bindPopup(box);
            bounds.push([p.lat, p.lng]);
        });
        if (bounds.length === 1) { map.setView(bounds[0], 13); }
        else if (bounds.length > 1) { map.fitBounds(bounds, { padding: [30, 30] }); }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var pub = document.getElementById('map-public');
        if (pub) { initPublic(pub); }
        var picker = document.getElementById('map-picker');
        if (picker) { initPicker(picker); }
        var admin = document.getElementById('map-admin');
        if (admin) { initAdmin(admin); }
        document.querySelectorAll('.js-map-single').forEach(initSingle);
    });
})();
