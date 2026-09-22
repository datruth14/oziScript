<?php

/**
 * Ozi Script Device Bridge
 *
 * A single, unified device API available to every OziScript screen regardless
 * of where the app is running:
 *
 *   Platform        | Detection                | Capabilities
 *   ----------------|--------------------------|----------------------------
 *   Web / PWA       | browser                  | clipboard, battery, network,
 *                 |                          | vibrate, share, notifications
 *   Capacitor       | window.Capacitor         | native device APIs via plugins
 *   Electron        | process.versions.electron| local file storage
 *   Ozi Native      | window.OziNative         | full native bridge (Android)
 *
 * PHP usage in head:   <?php DeviceBridge(); ?>
 * PHP usage in body:   <?php DeviceBridgeScript(); ?>
 *
 * JS usage (any screen component):
 *   OziDevice.getInfo().then(console.log);
 *   OziDevice.vibrate(200);
 *   OziDevice.store.set('token','abc').then(() => OziDevice.store.get('token'));
 */

/**
 * Head bootstrap: exposes the app config to JavaScript.
 */
function DeviceBridge(): void
{
    $public = [
        'name'        => ozi_app_config('name'),
        'short_name'  => ozi_app_config('short_name'),
        'version'     => ozi_app_config('version'),
        'package_id'  => ozi_app_config('package_id'),
        'features'    => ozi_app_config('features'),
    ];
    $json = json_encode($public, JSON_UNESCAPED_SLASHES);
    echo '<script>window.__OZI_CONFIG__ = ' . $json . ';</script>' . PHP_EOL;
}

/**
 * Body runtime: defines the OziDevice global and wires platform adapters.
 */
function DeviceBridgeScript(): void
{
    echo <<<'JS'
<script>
(function () {
    'use strict';

    var C = window.__OZI_CONFIG__ || {};
    var FEATURES = C.features || {};
    var has = function (k) { return FEATURES[k] !== false; };

    var hasCapacitor = !!(window.Capacitor && window.Capacitor.Plugins);
    var hasElectron  = !!(window.process && window.process.versions && window.process.versions.electron);
    var hasNative    = !!(window.OziNative);
    var isStandalone = !!(window.navigator.standalone) || (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches);

    var platform =
        hasNative ? 'native' :
        hasCapacitor ? 'capacitor' :
        hasElectron ? 'electron' :
        (isStandalone ? 'pwa' : 'web');

    function capPlugin(name) {
        return hasCapacitor && window.Capacitor.Plugins[name] ? window.Capacitor.Plugins[name] : null;
    }

    function PromiseResolve(value) { return new Promise(function (resolve) { resolve(value); }); }
    function PromiseReject(err)    { return new Promise(function (resolve, reject) { reject(err); }); }

    var store = {
        get: function (key) {
            return new Promise(function (resolve) {
                try {
                    if (hasNative && window.OziNative.getItem) { return resolve(window.OziNative.getItem(key) || null); }
                    var prefs = capPlugin('Preferences');
                    if (prefs) { return prefs.get({ key: key }).then(function (r) { resolve(r && r.value ? r.value : null); }).catch(function () { resolve(null); }); }
                    resolve(window.localStorage.getItem(key));
                } catch (e) { resolve(null); }
            });
        },
        set: function (key, value) {
            return new Promise(function (resolve) {
                try {
                    if (hasNative && window.OziNative.setItem) { window.OziNative.setItem(key, String(value)); return resolve(true); }
                    var prefs = capPlugin('Preferences');
                    if (prefs) { return prefs.set({ key: key, value: String(value) }).then(function () { resolve(true); }).catch(function () { resolve(false); }); }
                    window.localStorage.setItem(key, String(value));
                    resolve(true);
                } catch (e) { resolve(false); }
            });
        },
        remove: function (key) {
            return new Promise(function (resolve) {
                try {
                    if (hasNative && window.OziNative.removeItem) { window.OziNative.removeItem(key); return resolve(true); }
                    var prefs = capPlugin('Preferences');
                    if (prefs) { return prefs.remove({ key: key }).then(function () { resolve(true); }).catch(function () { resolve(false); }); }
                    window.localStorage.removeItem(key);
                    resolve(true);
                } catch (e) { resolve(false); }
            });
        }
    };

    var clipboard = {
        write: function (text) {
            return new Promise(function (resolve) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    return navigator.clipboard.writeText(text).then(function () { resolve(true); }).catch(function () { resolve(false); });
                }
                try {
                    var t = document.createElement('textarea');
                    t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
                    document.body.appendChild(t); t.select();
                    document.execCommand('copy');
                    document.body.removeChild(t);
                    resolve(true);
                } catch (e) { resolve(false); }
            });
        },
        read: function () {
            return new Promise(function (resolve) {
                if (navigator.clipboard && navigator.clipboard.readText) {
                    return navigator.clipboard.readText().then(function (v) { resolve(v); }).catch(function () { resolve(null); });
                }
                resolve(null);
            });
        }
    };

    var bridge = {
        config: C,
        getPlatform: function () { return platform; },
        isNative: function () { return platform === 'native' || platform === 'capacitor'; },
        isOnline: function () {
            if (hasNative && window.OziNative.isOnline) { return window.OziNative.isOnline() === 'true'; }
            return !!window.navigator.onLine;
        },
        onNetworkChange: function (callback) {
            window.addEventListener('online', function () { callback(true); });
            window.addEventListener('offline', function () { callback(false); });
        },
        getInfo: function () {
            return PromiseResolve({
                platform: platform,
                name: C.name || 'oziScript App',
                short_name: C.short_name || C.name || 'oziApp',
                version: C.version || '',
                package_id: C.package_id || '',
                language: window.navigator.language || '',
                online: bridge.isOnline(),
                screen: { width: window.innerWidth, height: window.innerHeight, dpr: window.devicePixelRatio || 1 },
                user_agent: window.navigator.userAgent || ''
            });
        },
        getBattery: function () {
            if (!has('battery')) { return PromiseResolve(null); }
            if (hasNative && window.OziNative.getBattery) {
                try { return PromiseResolve(JSON.parse(window.OziNative.getBattery())); } catch (e) { return PromiseResolve(null); }
            }
            if (hasCapacitor) {
                var bat = capPlugin('Device');
                if (bat) { return bat.getBatteryInfo().then(function (r) { return { level: r.batteryLevel, charging: r.isCharging }; }).catch(function () { return null; }); }
            }
            if (navigator.getBattery) {
                return navigator.getBattery().then(function (b) {
                    return { level: Math.round(b.level * 100), charging: b.charging };
                }).catch(function () { return null; });
            }
            return PromiseResolve(null);
        },
        deviceInfo: function () {
            return bridge.getInfo();
        },

        vibrate: function (durationMs) {
            if (!has('vibrate')) { return false; }
            if (hasNative && window.OziNative.vibrate) { return window.OziNative.vibrate(Number(durationMs) || 100); }
            if (hasCapacitor) {
                var h = capPlugin('Haptics');
                if (h) { h.vibrate({ duration: Number(durationMs) || 100 }); return true; }
            }
            if (navigator.vibrate) { return navigator.vibrate(Number(durationMs) || 100); }
            return false;
        },
        toast: function (message) {
            if (!has('toast')) { return false; }
            if (hasNative && window.OziNative.toast) { return window.OziNative.toast(String(message)); }
            if (hasCapacitor) {
                var toast = capPlugin('Toast');
                if (toast) { toast.show({ text: String(message) }); return true; }
            }
            return false;
        },
        clipboard: clipboard,
        share: function (payload) {
            if (!has('share')) { return PromiseResolve(false); }
            var data = payload || {};
            if (hasNative && window.OziNative.share) {
                try {
                    window.OziNative.share(JSON.stringify({ title: data.title || '', text: data.text || '', url: data.url || '' }));
                    return PromiseResolve(true);
                } catch (e) { return PromiseResolve(false); }
            }
            if (hasCapacitor) {
                var share = capPlugin('Share');
                if (share) { return share.share({ title: data.title, text: data.text, url: data.url }).then(function () { return true; }).catch(function () { return false; }); }
            }
            if (navigator.share) {
                return navigator.share({ title: data.title, text: data.text, url: data.url }).then(function () { return true; }).catch(function () { return false; });
            }
            return PromiseResolve(false);
        },
        notify: function (title, options) {
            if (!has('notifications')) { return PromiseReject(new Error('Notifications disabled')); }
            if (!('Notification' in window)) { return PromiseReject(new Error('Notifications unsupported')); }
            return Notification.requestPermission().then(function (perm) {
                if (perm !== 'granted') { return false; }
                new Notification(title || '', options || {});
                return true;
            });
        },
        openExternal: function (url) {
            if (!has('external')) { return false; }
            if (hasNative && window.OziNative.openExternal) { return window.OziNative.openExternal(url); }
            window.open(url, '_blank', 'noopener');
            return true;
        },
        back: function () {
            if (hasNative && window.OziNative.back) { window.OziNative.back(); return true; }
            if (hasCapacitor && window.Capacitor) {
                try { window.Capacitor.Plugins.App ? window.Capacitor.Plugins.App.minimizeApp() : history.back(); return true; } catch (e) {}
                return true;
            }
            if (window.history.length > 1) { window.history.back(); }
            return true;
        },
        store: store,
        onReady: function (callback) {
            if (document.readyState !== 'loading') { callback(bridge); }
            else { document.addEventListener('DOMContentLoaded', function () { callback(bridge); }); }
        }
    };

    window.OziDevice = bridge;
    window.dispatchEvent(new CustomEvent('ozi:device-ready', { detail: bridge }));

    if (hasElectron && window.require && typeof window.require === 'function') {
        try {
            var ipc = window.require('electron');
            if (ipc && ipc.ipcRenderer) {
                bridge.store.get = function (key) {
                    return new Promise(function (resolve) { ipc.ipcRenderer.invoke('store:get', key).then(resolve).catch(function () { resolve(null); }); });
                };
                bridge.store.set = function (key, value) {
                    return new Promise(function (resolve) { ipc.ipcRenderer.invoke('store:set', key, String(value)).then(function () { resolve(true); }).catch(function () { resolve(false); }); });
                };
                bridge.store.remove = function (key) {
                    return new Promise(function (resolve) { ipc.ipcRenderer.invoke('store:remove', key).then(function () { resolve(true); }).catch(function () { resolve(false); }); });
                };
            }
        } catch (e) { /* noop */ }
    }
})();
</script>
JS;
}