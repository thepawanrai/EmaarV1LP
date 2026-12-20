/**
 * Emaar Elara - Attribution, GA4 & Google Ads Tracking (Zero PII)
 * Captures UTM parameters & GCLID across session without overwriting existing attribution.
 * Fires primary conversion events strictly after verified server-side submission.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'emaar_elara_attribution';
    var LANDING_KEY = 'emaar_elara_landing_url';
    var TRACKED_PARAMS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'];

    function readUrlAttribution() {
        var params = new URLSearchParams(window.location.search);
        var incoming = {};
        var hasNew = false;

        TRACKED_PARAMS.forEach(function (key) {
            var val = params.get(key);
            if (val && val.trim() !== '') {
                incoming[key] = val.trim();
                hasNew = true;
            }
        });

        var existing = {};
        try {
            var raw = sessionStorage.getItem(STORAGE_KEY);
            existing = raw ? JSON.parse(raw) : {};
        } catch (e) {
            existing = {};
        }

        if (hasNew) {
            var merged = Object.assign({}, existing, incoming);
            try {
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify(merged));
            } catch (e) {
                // Ignore storage restrictions
            }
            return merged;
        }

        return existing;
    }

    function getLandingUrl() {
        try {
            var saved = sessionStorage.getItem(LANDING_KEY);
            if (saved) {
                return saved;
            }
            var current = window.location.href;
            sessionStorage.setItem(LANDING_KEY, current);
            return current;
        } catch (e) {
            return window.location.href;
        }
    }

    function populateFormFields(form) {
        var attribution = readUrlAttribution();
        TRACKED_PARAMS.forEach(function (key) {
            var input = form.querySelector('input[name="' + key + '"]');
            if (input && attribution[key]) {
                input.value = attribution[key];
            }
        });

        var pageUrlInput = form.querySelector('input[name="page_url"]');
        if (pageUrlInput) {
            pageUrlInput.value = getLandingUrl();
        }
    }

    function pushTrackingEvent(eventName, payload) {
        var safePayload = Object.assign({ event: eventName }, payload || {});
        if (Array.isArray(window.dataLayer)) {
            window.dataLayer.push(safePayload);
        }

        if (typeof window.gtag === 'function') {
            var gtagParams = Object.assign({}, payload || {});
            window.gtag('event', eventName, gtagParams);
        }
    }

    function trackConversion(eventName, payload) {
        pushTrackingEvent(eventName, payload);

        var cfg = window.EMAAR_ELARA_TRACKING || {};
        if (cfg.ads_configured && cfg.ads_send_to && typeof window.gtag === 'function') {
            window.gtag('event', 'conversion', {
                send_to: cfg.ads_send_to,
                transaction_id: (payload && payload.lead_id) ? payload.lead_id : ''
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        getLandingUrl();
        document.querySelectorAll('.js-enquiry-form').forEach(populateFormFields);

        document.querySelectorAll('.js-track-call').forEach(function (el) {
            el.addEventListener('click', function () {
                pushTrackingEvent('phone_call_click', { channel: 'telephone' });
            });
        });

        document.querySelectorAll('.js-track-whatsapp').forEach(function (el) {
            el.addEventListener('click', function () {
                pushTrackingEvent('whatsapp_click', { channel: 'whatsapp' });
            });
        });
    });

    window.EmaarElaraTracking = {
        populateFormFields: populateFormFields,
        trackEvent: pushTrackingEvent,
        trackConversion: trackConversion
    };
})();
