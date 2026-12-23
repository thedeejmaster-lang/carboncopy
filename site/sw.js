// Keeps a copy of the page so packets work with no internet. Always prefers the newest version when online.
const C='carboncopy-1',F=['./','privacy.html','manifest.webmanifest','icon-192.png','icon-512.png'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(C).then(c=>c.addAll(F.map(f=>new Request(f,{cache:'reload'})))).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==C).map(x=>caches.delete(x)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{const u=new URL(e.request.url);if(e.request.method!=='GET'||u.origin!==location.origin||u.pathname.endsWith('.php'))return;const key=e.request.mode==='navigate'&&!u.pathname.endsWith('privacy.html')?'./':e.request;
 e.respondWith(fetch(e.request).then(r=>{if(r.ok&&r.type==='basic'&&(key==='./'||F.some(f=>u.pathname.endsWith('/'+f)))){const c=r.clone();e.waitUntil(caches.open(C).then(x=>x.put(key,c)))}return r}).catch(()=>caches.match(key).then(r=>r||Response.error())))});
