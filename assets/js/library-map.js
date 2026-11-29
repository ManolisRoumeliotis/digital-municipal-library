/**
 * Αρχικοποίηση διαδραστικού χάρτη της Δημοτικής Βιβλιοθήκης.
 * Το σημείο στην Αθήνα είναι ενδεικτικό και όχι πραγματική διεύθυνση.
 */
(() => {
    'use strict';
    const container = document.getElementById('library-map');
    const status = document.getElementById('map-status');
    if (!container || !status) return;

    if (!window.L) {
        status.textContent = 'Ο χάρτης δεν είναι διαθέσιμος. Ελέγξτε τη σύνδεσή σας ή χρησιμοποιήστε τον παρακάτω σύνδεσμο.';
        return;
    }

    const position = [37.9755, 23.7348];
    try {
        container.hidden = false;
        const map = L.map(container, {
            zoomControl: false,
            scrollWheelZoom: false
        }).setView(position, 15);

        L.control.zoom({
            zoomInTitle: 'Μεγέθυνση',
            zoomOutTitle: 'Σμίκρυνση'
        }).addTo(map);
        map.attributionControl.setPrefix('<a href="https://leafletjs.com/">Leaflet</a>');

        const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        });
        let tileFailed = false;
        tiles.on('loading', () => { tileFailed = false; });
        tiles.on('tileerror', () => {
            tileFailed = true;
            status.textContent = 'Ορισμένα τμήματα του χάρτη δεν φορτώθηκαν. Ελέγξτε τη σύνδεσή σας.';
        });
        tiles.on('load', () => {
            if (!tileFailed) status.textContent = '';
        });
        tiles.addTo(map);

        L.marker(position, {
            title: 'Δημοτική Βιβλιοθήκη – ενδεικτική θέση',
            alt: 'Ενδεικτική θέση της Δημοτικής Βιβλιοθήκης',
            keyboard: true
        }).addTo(map).bindPopup('<strong>Δημοτική Βιβλιοθήκη</strong><br>Αθήνα, Ελλάδα<br>Ενδεικτική θέση για το εκπαιδευτικό πρωτότυπο.');
        map.invalidateSize();
    } catch (error) {
        container.hidden = true;
        status.textContent = 'Δεν ήταν δυνατή η εμφάνιση του χάρτη. Χρησιμοποιήστε τον παρακάτω σύνδεσμο.';
        console.error('Αποτυχία αρχικοποίησης χάρτη:', error);
    }
})();
