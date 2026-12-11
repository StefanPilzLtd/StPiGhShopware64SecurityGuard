'use strict';
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');
const { chromium } = require(process.env.SW64_PLAYWRIGHT_MODULE || 'playwright');
const guard = fs.readFileSync(path.join(__dirname, '../src/Resources/public/admin-bridge-guard.js'), 'utf8');
const listen = server => new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
(async () => {
    let browser;
    const child = http.createServer((request, response) => {
        response.setHeader('Content-Type', 'text/html');
        response.end(`<html><head></head><body><script>
            window.resultPromise = new Promise(resolve => {
                window.addEventListener('message', event => { const data = JSON.parse(event.data); if(data._response) resolve(data); });
                parent.postMessage(JSON.stringify({_type:'repositorySearch',_callbackId:'fixture-callback',_data:{entityName:'product'}}),'*');
            });
        </script></body></html>`);
    });
    const parent = http.createServer((request, response) => {
        response.setHeader('Content-Type', 'text/html');
        if (request.url === '/csp') {
            response.setHeader('Content-Security-Policy', "default-src 'none'; script-src 'sha256-" + crypto.createHash('sha256').update(guard).digest('base64') + "'");
            response.end('<html><head><script>' + guard + '</script></head><body>CSP fixture</body></html>');
            return;
        }
        response.end(`<html><head>${request.url === '/unguarded' ? '' : '<script>' + guard + '</script>'}</head><body>
            <script>
                window.adminContext = {languageId:'fixture-language', authToken:{access:'fixture-access-secret',refresh:'fixture-refresh-secret'}};
                window.addEventListener('message', event => {
                    const data = JSON.parse(event.data);
                    if (data._type === 'repositorySearch') {
                        // Exact public SDK 2.x EntityCollection envelope and __context__ field layout.
                        event.source.postMessage(JSON.stringify({_type:data._type,_callbackId:data._callbackId,_response:{__type__:'__EntityCollection__',__context__:window.adminContext,__entities__:[{name:'Normal product'}]}}), event.origin);
                    }
                });
            </script>
            <iframe src="http://127.0.0.1:${child.address().port}/"></iframe>
        </body></html>`);
    });
    try {
        await listen(child);
        await listen(parent);
        const options = {headless:true};
        if (process.env.SW64_CHROMIUM_PATH) options.executablePath = process.env.SW64_CHROMIUM_PATH;
        browser = await chromium.launch(options);
        const page = await browser.newPage();
        const origin = 'http://127.0.0.1:' + parent.address().port;
        for (const guarded of [false, true]) {
            await page.goto(origin + (guarded ? '/' : '/unguarded'));
            const frame = page.frames().find(frame => frame.url().startsWith('http://127.0.0.1:' + child.address().port));
            const received = await frame.evaluate(() => window.resultPromise);
            assert.equal(JSON.stringify(received).includes('fixture-access-secret'), !guarded);
            assert.equal(JSON.stringify(received).includes('fixture-refresh-secret'), !guarded);
            assert.equal(received._response.__entities__[0].name, 'Normal product');
            assert.equal(await page.evaluate(() => window.adminContext.authToken.access), 'fixture-access-secret');
        }
        await page.goto(origin + '/csp');
        assert.equal(await page.evaluate(() => window.__sw64BridgeGuard), '0.2.0');
        console.log('Chromium: unguarded leak reproduced; guarded cross-origin SDK-shaped message has no login tokens; ordinary product and live login context preserved; exact CSP hash executes.');
    } finally {
        if (browser) await browser.close();
        await Promise.all([new Promise(resolve => parent.close(resolve)), new Promise(resolve => child.close(resolve))]);
    }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
