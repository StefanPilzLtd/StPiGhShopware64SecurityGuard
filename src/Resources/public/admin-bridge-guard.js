/* MIT. Protect the Shopware 6.4 ExtensionAPI JSON boundary before SDK initialization. */
(function () {
    'use strict';
    if (window.__sw64BridgeGuard === '0.2.0') return;
    var original = JSON.stringify;
    var own = Object.prototype.hasOwnProperty;
    var sensitive = /^(?:authToken|accessToken|refreshToken|authorization)$/i;
    function guarded(value, replacer, space) {
        if (!value || typeof value !== 'object' || typeof value._type !== 'string'
            || !own.call(value, '_callbackId')) {
            return original.call(JSON, value, replacer, space);
        }
        // Apply the original serializer/replacer exactly once; never mutate the live login context.
        var serialized = original.call(JSON, value, replacer, space);
        var safe = JSON.parse(serialized);
        return original.call(JSON, safe, function (key, entry) {
            return sensitive.test(key.replace(/[_-]/g, '')) ? undefined : entry;
        }, space);
    }
    Object.defineProperty(JSON, 'stringify', { value: guarded, writable: false, configurable: false });
    Object.defineProperty(window, '__sw64BridgeGuard', { value: '0.2.0', writable: false, configurable: false });
}());
