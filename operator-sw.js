// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Service worker of the door app: the application shell stays available without a network.
 * Data requests (the service-nologin.php external functions) are never cached: the app keeps its own offline list.
 *
 * @package    local_evenements
 * @copyright  2026 Didier AKPA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
var CACHE = 'evt-operator-v5';
var SHELL = ['operator.php', 'pwa/operator.js', 'pwa/operator.css', 'pwa/jsqr.min.js', 'pwa/icon-192.png', 'pwa/apple-touch-icon.png'];

self.addEventListener('install', function(event) {
    event.waitUntil(caches.open(CACHE).then(function(cache) {
        return cache.addAll(SHELL.map(function(u) { return new Request(u, {cache: 'reload'}); }));
    }).then(function() { return self.skipWaiting(); }));
});

self.addEventListener('activate', function(event) {
    event.waitUntil(caches.keys().then(function(keys) {
        return Promise.all(keys.filter(function(k) { return k !== CACHE; }).map(function(k) { return caches.delete(k); }));
    }).then(function() { return self.clients.claim(); }));
});

self.addEventListener('fetch', function(event) {
    var req = event.request;
    var url = new URL(req.url);
    if (req.method !== 'GET' || url.pathname.indexOf('service-nologin.php') !== -1) { return; }
    var inShell = url.pathname.indexOf('/pwa/') !== -1 || url.pathname.slice(-12) === 'operator.php';
    if (!inShell) { return; }
    // Network first, cache as fallback: the app updates itself when the network is there.
    event.respondWith(fetch(req).then(function(res) {
        var copy = res.clone();
        caches.open(CACHE).then(function(cache) { cache.put(url.pathname.slice(-12) === 'operator.php' ? 'operator.php' : req, copy); });
        return res;
    }).catch(function() {
        return caches.match(url.pathname.slice(-12) === 'operator.php' ? 'operator.php' : req, {ignoreSearch: true});
    }));
});
