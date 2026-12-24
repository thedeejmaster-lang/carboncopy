// Keeps a copy of the page so packets work with no internet. Always prefers the newest version when online.
const C='carboncopy-1',F=['./','privacy.html','manifest.webmanifest','icon-192.png','icon-512.png'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(C).then(c=>c.addAll(F.map(f=>new Request(f,{cache:'reload'})))).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==C).map(x=>caches.delete(x)))).then(()=>self.clients.claim())));
self.addEventListener('message',e=>{if(e.data&&e.data.peekhi&&e.ports[0])e.ports[0].postMessage(1)});
// Playing a file that is still on the other computer. The player asks for a stretch of it, this asks the open page, and the page asks the other side.
// Nothing here touches the internet or gets stored, and only sound and video are ever handed back.
const ask=(c,m)=>new Promise((ok,no)=>{const h=new MessageChannel(),t=setTimeout(()=>no(Error('slow')),35000);h.port1.onmessage=e=>{clearTimeout(t);e.data&&!e.data.no?ok(e.data):no(Error('no'))};c.postMessage(m,[h.port2])});
async function peek(e,tok){const c=await self.clients.get(e.clientId);if(!c||!['video','audio'].includes(e.request.destination)||!/^[0-9a-f]{32}$/.test(tok))return new Response('',{status:404});
 try{const {z,ty}=await ask(c,{peek:tok});if(!/^(video|audio)\/[\w.+-]+$/.test(ty))throw 0;const m=/^bytes=(\d+)-(\d*)$/.exec(e.request.headers.get('range')||'bytes=0-'),a=m?+m[1]:0;if(a>=z)return new Response('',{status:416,headers:{'Content-Range':'bytes */'+z}});const b=Math.min(z-1,m&&m[2]?+m[2]:z-1,a+(16<<20)-1);let o=a;
  const body=new ReadableStream({async pull(k){try{const r=await ask(c,{peek:tok,o,l:b+1-o}),u=new Uint8Array(r.u);if(!u.length)throw 0;o+=u.length;k.enqueue(u);if(o>b)k.close()}catch(x){k.error(x)}}},{highWaterMark:0});
  return new Response(body,{status:206,headers:{'Content-Type':ty,'Content-Length':String(b-a+1),'Content-Range':`bytes ${a}-${b}/${z}`,'Accept-Ranges':'bytes','Cache-Control':'no-store','X-Content-Type-Options':'nosniff','Content-Security-Policy':"default-src 'none'; sandbox"}})}catch(x){return new Response('',{status:404})}}
self.addEventListener('fetch',e=>{const u=new URL(e.request.url);if(e.request.method!=='GET'||u.origin!==location.origin||u.pathname.endsWith('.php'))return;const pk=u.pathname.indexOf('/cc-peek/');if(pk>=0){e.respondWith(peek(e,u.pathname.slice(pk+9)));return}const key=e.request.mode==='navigate'&&!u.pathname.endsWith('privacy.html')?'./':e.request;
 e.respondWith(fetch(e.request).then(r=>{if(r.ok&&r.type==='basic'&&(key==='./'||F.some(f=>u.pathname.endsWith('/'+f)))){const c=r.clone();e.waitUntil(caches.open(C).then(x=>x.put(key,c)))}return r}).catch(()=>caches.match(key).then(r=>r||Response.error())))});
