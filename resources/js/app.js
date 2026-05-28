import * as Sentry from '@sentry/browser';

if (import.meta.env.VITE_SENTRY_DSN) {
    Sentry.init({
        dsn: import.meta.env.VITE_SENTRY_DSN,
        environment: import.meta.env.VITE_APP_ENV ?? 'local',
        tracesSampleRate: parseFloat(import.meta.env.VITE_SENTRY_TRACES_SAMPLE_RATE ?? '0.1'),
        beforeSend(event) {
            if (event.request?.cookies) {
                delete event.request.cookies;
            }
            if (event.request?.headers) {
                delete event.request.headers.cookie;
                delete event.request.headers.authorization;
            }
            return event;
        },
    });
}
