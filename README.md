# CarbonCopy

Send files and whole folders straight between two computers. If the other side has an older version, only the differences travel. Free, no account, no ads, no tracking.

**Use it: [getcarboncopy.com](https://getcarboncopy.com)**

> **What is here:** the open core, as it was on December 23, 2026. The website runs a newer version with extra features that are not published, and its page is minified. The privacy section below describes the design; to check the exact code you run, host this copy yourself.

## What it does

- **Live:** share a code and send in either direction, with chat. Finds what changed by itself, survives dropped connections, and checks every byte.
- **Locker:** leave something for a person who is offline. It is encrypted before it leaves your computer and erased after pickup or 48 hours.
- **Packets:** make one file you can email or carry on a USB stick, with an optional password. Works with no internet.

## How it stays private

- Live traffic goes over WebRTC. The code has 4 characters that name a room and 8 that are never sent anywhere. Both sides use the secret half to sign their connection details, so the website that introduces them cannot put itself in the middle.
- Saved connections use a new 256-bit key made by both browsers and kept only in them.
- Locker contents and password packets use AES-256-GCM with a key from PBKDF2 (600,000 rounds).
- The page loads nothing from other sites and its Content Security Policy blocks it from trying.

This has been tested hard by its makers but **has not had an outside security audit**. If you know this field, please look. Report anything serious under *Security > Report a vulnerability* so it can be fixed before it is public.

One honest limit: like any web app, you are trusting the page the server gives you. For the most sensitive things, run your own copy.

## Run your own

1. Put the contents of `site/` in the public folder of any PHP 8 host with HTTPS. That is enough for Live and packets.
2. Optional, for networks that block direct connections: make a Cloudflare Realtime TURN key, fill in `relay-key.example.php`, and save it as `carboncopy-relay-key.php` one level **above** the public folder.
3. Optional, for the locker: in `locker/`, change the addresses in `HOSTS`, make an R2 bucket named `carboncopy-locker`, run `npx wrangler deploy`, and replace the locker address in `site/index.html` (it appears twice).

`relay.php` carries traffic through your own web server when all else fails. It is off unless you create an empty file named `carboncopy-web-relay-on` above the public folder. Many hosts do not allow this, so check first.

## Inside

- `site/index.html` is the whole open core: page, interface and engine in one file, with no build step.
- `engine/` is the C code behind the WebAssembly core: Zstandard plus a rolling-hash matcher for finding what changed.
- `tests/` drives real browsers through transfers, dropped connections, bad networks and attacks. They are working scripts, not a polished suite.

## Licence

GNU AGPL v3. You can use, change and share it, and changed versions must stay open too. Zstandard is by Meta Platforms, Inc. and used under the BSD licence, included in `engine/ZSTD-LICENSE`.

Provided as is, with no warranty. Keep your original until the other side has checked its copy.
