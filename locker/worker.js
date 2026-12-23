// CarbonCopy locker: a Cloudflare Worker with one R2 bucket bound as BUCKET.
// It holds encrypted blocks for up to two days. It never sees the key, file names or contents.
const TOTAL = 9e9, ITEM = 8.6e9, KEEP = 48 * 3600e3, BLOCK = 8.6e6, PER_PERSON = 3;
const HOSTS = ['https://getcarboncopy.com', 'https://www.getcarboncopy.com'];
const hex = b => [...new Uint8Array(b)].map(x => x.toString(16).padStart(2, '0')).join('');
const sha = async t => hex(await crypto.subtle.digest('SHA-256', new TextEncoder().encode(t)));
const puts = new Map(), metas = new Map(); // small per-instance cache so each block does not re-read its item
async function all(env, prefix, include) { const out = []; let cursor; do { const r = await env.BUCKET.list({ prefix, cursor, include }); out.push(...r.objects); cursor = r.truncated ? r.cursor : null; } while (cursor); return out; }
async function wipe(env, id) { metas.delete(id); const keys = (await all(env, 'b/' + id + '/')).map(o => o.key); for (let i = 0; i < keys.length; i += 900) await env.BUCKET.delete(keys.slice(i, i + 900)); await env.BUCKET.delete('m/' + id); }
async function sweep(env) { const list = await all(env, 'm/', ['customMetadata']), now = Date.now(), left = []; for (const o of list) if (+o.customMetadata.exp < now) await wipe(env, o.key.slice(2)); else left.push(o); return left; }
async function item(env, id, fresh) { let m = metas.get(id); if (!m || fresh) { const o = await env.BUCKET.head('m/' + id); if (!o || +o.customMetadata.exp < Date.now()) { metas.delete(id); return null; } m = o.customMetadata; if (metas.size > 500) metas.clear(); metas.set(id, m); } return +m.exp < Date.now() ? null : m; }
export default {
  async scheduled(e, env) {
    const live = new Set((await sweep(env)).map(o => o.key.slice(2))); // then any blocks whose item is gone
    const r = await env.BUCKET.list({ prefix: 'b/', delimiter: '/' }); for (const p of r.delimitedPrefixes) { const id = p.split('/')[1]; if (!live.has(id) && !(await env.BUCKET.head('m/' + id))) await wipe(env, id); }
  },
  async fetch(q, env) {
    const o = q.headers.get('origin') || '', ok = HOSTS.includes(o) || (env.TEST && o.startsWith('http://127.0.0.1'));
    const H = { 'access-control-allow-origin': ok ? o : HOSTS[0], 'access-control-allow-methods': 'GET,PUT,POST,DELETE', 'access-control-allow-headers': 'content-type,x-key', 'access-control-max-age': '86400', 'cache-control': 'no-store', 'x-content-type-options': 'nosniff', vary: 'origin' };
    const say = (s, j) => new Response(j === undefined ? null : JSON.stringify(j), { status: s, headers: { ...H, 'content-type': 'application/json' } });
    if (q.method === 'OPTIONS') return say(204);
    if (!ok) return say(403, { error: 'origin' });
    const p = new URL(q.url).pathname.match(/^\/i\/([A-Z2-9]{8})(?:\/(\d{1,6}|done))?$/); if (!p) return say(404, { error: 'path' });
    const [, id, n] = p, key = q.headers.get('x-key') || ''; if (!/^[0-9a-f]{64}$/.test(key)) return say(403, { error: 'key' });
    if (q.method === 'POST' && !n) { // rent a spot
      let b; try { b = await q.json(); } catch (e) { return say(400, { error: 'body' }); }
      if (!Number.isSafeInteger(b.blocks) || b.blocks < 1 || !Number.isSafeInteger(b.size) || b.size < 0 || !/^[0-9a-f]{64}$/.test(b.get || '')) return say(400, { error: 'body' });
      const hold = b.blocks * BLOCK; // the most this many blocks could ever take, whatever the sender claims
      if (hold > ITEM) return say(413, { error: 'big' });
      const who = await sha('cc|' + (q.headers.get('cf-connecting-ip') || '')), list = await sweep(env);
      if (list.some(x => x.key === 'm/' + id)) return say(409, { error: 'taken' });
      if (list.filter(x => x.customMetadata.who === who).length >= PER_PERSON) return say(429, { error: 'many' });
      if (list.reduce((s, x) => s + +x.customMetadata.hold, 0) + hold > TOTAL) return say(507, { error: 'full' });
      await env.BUCKET.put('m/' + id, '', { customMetadata: { exp: String(Date.now() + KEEP), blocks: String(b.blocks), hold: String(Math.round(hold)), up: await sha(key), get: b.get, who, done: '' } });
      return say(200, { exp: Date.now() + KEEP });
    }
    const m = await item(env, id, !n || n === 'done'); if (!m) return say(404, { error: 'gone' });
    const h = await sha(key), up = h === m.up, get = h === m.get; if (!up && !get) return say(403, { error: 'key' });
    if (q.method === 'DELETE' && !n) { await wipe(env, id); return say(200, {}); }
    if (q.method === 'GET' && !n) return say(200, { exp: +m.exp, blocks: +m.blocks, done: !!m.done });
    if (q.method === 'POST' && n === 'done' && up) { await env.BUCKET.put('m/' + id, '', { customMetadata: { ...m, done: '1' } }); metas.delete(id); return say(200, {}); }
    if (+n >= +m.blocks || n === 'done') return say(400, { error: 'number' });
    if (q.method === 'PUT' && up) {
      if (m.done) return say(409, { error: 'done' });
      const c = (puts.get(id) || 0) + 1; if (puts.size > 2000) puts.clear(); puts.set(id, c); if (c > 3 * m.blocks + 50) return say(429, { error: 'slow down' });
      const len = +(q.headers.get('content-length') || 0); if (!len || len > BLOCK) return say(413, { error: 'block' });
      await env.BUCKET.put('b/' + id + '/' + n, q.body); return say(200, {});
    }
    if (q.method === 'GET') { const b = await env.BUCKET.get('b/' + id + '/' + n); return b ? new Response(b.body, { headers: { ...H, 'content-type': 'application/octet-stream', 'content-length': String(b.size) } }) : say(425, { error: 'not yet' }); }
    return say(405, { error: 'method' });
  }
};
