/**
 * Forex CRM Lead Tracker (M1.1 stub).
 *
 * Minimal client-side library that:
 *   - reads UTM params from the current URL
 *   - persists attribution in a first-party cookie for 90 days
 *   - exposes `init(brandSlug, opts)`, `pageview()`, `capture(payload)`
 *
 * This is a baseline. Full analytics (page views, events, A/B) lands in M6/M13.
 */

const COOKIE_NAME = 'fxcrm_attribution';
const COOKIE_DAYS = 90;

const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];

function readCookie(name) {
    const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]+)'));
    return match ? decodeURIComponent(match[1]) : null;
}

function writeCookie(name, value, days) {
    const expires = new Date(Date.now() + days * 86400_000).toUTCString();
    document.cookie = `${name}=${encodeURIComponent(value)}; expires=${expires}; path=/; SameSite=Lax`;
}

function readAttributionFromUrl() {
    const params = new URLSearchParams(window.location.search);
    const attr = {};
    UTM_KEYS.forEach((k) => {
        const v = params.get(k);
        if (v) attr[k] = v;
    });
    attr.referrer = document.referrer || null;
    attr.landing_page = window.location.href;
    return attr;
}

function getOrInitAttribution() {
    const fromUrl = readAttributionFromUrl();
    if (Object.keys(fromUrl).some((k) => UTM_KEYS.includes(k))) {
        const cookieId = readCookie(COOKIE_NAME)?.split('::')[1] || crypto.randomUUID();
        const value = JSON.stringify(fromUrl) + '::' + cookieId;
        writeCookie(COOKIE_NAME, value, COOKIE_DAYS);
        return { ...fromUrl, cookie_id: cookieId };
    }
    const existing = readCookie(COOKIE_NAME);
    if (existing) {
        const [json, cookieId] = existing.split('::');
        try {
            return { ...JSON.parse(json), cookie_id: cookieId };
        } catch {
            return { cookie_id: cookieId };
        }
    }
    const cookieId = crypto.randomUUID();
    writeCookie(COOKIE_NAME, '{}::' + cookieId, COOKIE_DAYS);
    return { cookie_id: cookieId, landing_page: window.location.href, referrer: document.referrer || null };
}

let state = {
    brandSlug: null,
    apiBase: null,
    botDetection: true,
    mouseSeen: false,
    keySeen: false,
};

function bindBotHeuristics() {
    document.addEventListener('mousemove', () => (state.mouseSeen = true), { once: true, passive: true });
    document.addEventListener('keydown', () => (state.keySeen = true), { once: true, passive: true });
}

export function init(brandSlug, opts = {}) {
    if (!brandSlug) throw new Error('forex-crm-tracker.init requires brandSlug');
    state.brandSlug = brandSlug;
    state.apiBase = opts.apiBase ?? `${window.location.origin}/api/portal/v1/${brandSlug}`;
    state.botDetection = opts.botDetection ?? true;
    bindBotHeuristics();
}

export function pageview() {
    if (typeof console !== 'undefined' && typeof console.debug === 'function') {
        console.debug('[fxcrm-tracker] pageview', window.location.href);
    }
}

export async function capture(payload = {}) {
    if (!state.brandSlug) throw new Error('forex-crm-tracker not initialised — call init(brandSlug) first.');
    if (state.botDetection && !state.mouseSeen && !state.keySeen) {
        return { skipped: true, reason: 'bot-heuristics' };
    }
    const attribution = getOrInitAttribution();
    const body = { ...attribution, ...payload };

    const response = await fetch(`${state.apiBase}/leads/capture`, {
        method: 'POST',
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Brand': state.brandSlug,
        },
        body: JSON.stringify(body),
    });
    return response.json();
}

if (typeof window !== 'undefined') {
    window.fxcrmTracker = { init, pageview, capture };
}
