// Só a invalidação é compartilhada entre abas; nenhum conteúdo ou dado de acesso.
export const CONTENT_CHANGED = 'sao-pedro-content-changed';
export function notifyContentChanged() {
  window.dispatchEvent(new Event(CONTENT_CHANGED));
  try { localStorage.setItem(CONTENT_CHANGED, `${Date.now()}-${Math.random()}`); } catch {}
}

export function subscribeToContentChanges(refresh, {window: win = window, document: doc = document, interval = 15000, poll = refresh} = {}) {
  const visible = () => { if (doc.visibilityState === 'visible') refresh(); };
  const storage = event => { if (event.key === CONTENT_CHANGED) visible(); };
  win.addEventListener(CONTENT_CHANGED, visible);
  win.addEventListener('storage', storage);
  win.addEventListener('focus', visible);
  win.addEventListener('pageshow', visible);
  doc.addEventListener('visibilitychange', visible);
  const timer = interval ? win.setInterval(() => { if(doc.visibilityState === 'visible') poll(); }, interval) : null;
  return () => {
    win.removeEventListener(CONTENT_CHANGED, visible);
    win.removeEventListener('storage', storage);
    win.removeEventListener('focus', visible);
    win.removeEventListener('pageshow', visible);
    doc.removeEventListener('visibilitychange', visible);
    if (timer !== null) win.clearInterval(timer);
  };
}
