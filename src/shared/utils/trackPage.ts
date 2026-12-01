import { pageViewUrl } from './url';

const visitorKey = 'rats-visitor';
let lastPath = '';

function visitorId(): string {
  const existing = localStorage.getItem(visitorKey);
  if (existing) {
    return existing;
  }

  const id = crypto.randomUUID();
  localStorage.setItem(visitorKey, id);
  return id;
}

function send(path: string) {
  const referrer = document.referrer.startsWith('http') && !document.referrer.startsWith(window.location.origin)
    ? document.referrer
    : null;

  fetch(pageViewUrl, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      path,
      visitor: visitorId(),
      referrer,
    }),
    keepalive: true,
  }).catch(() => undefined);
}

export function trackPage(path: string) {
  if (path === lastPath || !path.startsWith('/') || path.startsWith('/admin') || path.includes('?')) {
    return;
  }

  lastPath = path;
  send(path);
}

export function trackEvent(path: string) {
  if (!path.startsWith('/event/') || path.includes('?')) {
    return;
  }

  send(path);
}
