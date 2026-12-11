'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../src/Resources/public/admin-bridge-guard.js'), 'utf8');
const realm = vm.createContext({});
vm.runInContext('window = globalThis;', realm);
vm.runInContext(source, realm);
vm.runInContext(source, realm); // Repeated bootstrap must be an idempotent no-op.
const checks = [
    `const loginContext = {languageId: 'fixture-language', authToken: {access: 'fixture-access-secret', refresh: 'fixture-refresh-secret'}};
     const collection = {_type: 'repositorySearch', _callbackId: 'fixture-id', _response: {__type__: '__EntityCollection__', __context__: loginContext, __entities__: [{id: 'fixture-product', name: 'Ordinary product'}]}};
     const received = JSON.parse(JSON.stringify(collection));
     if (received._response.__context__.authToken !== undefined || received._response.__entities__[0].name !== 'Ordinary product') throw new Error('SDK collection changed or token exposed');
     if (loginContext.authToken.access !== 'fixture-access-secret') throw new Error('Live login context mutated');`,
    `const ordinary = JSON.stringify({authToken: {access: 'fixture-access-secret'}, action: 'regular-admin-api'});
     if (!ordinary.includes('fixture-access-secret')) throw new Error('Non-SDK API request changed');`,
    `const aliases = {_type: 'repositoryGet', _callbackId: 'fixture-id', _response: {nested: [{access_token: 'fixture-secret', refreshToken: 'fixture-secret', Authorization: 'Bearer fixture-secret', languageId: 'fixture-language'}]}};
     const cleaned = JSON.stringify(aliases);
     if (cleaned.includes('fixture-secret') || !cleaned.includes('fixture-language')) throw new Error('Nested credential exposed');`,
    `const sdk = {_type: 'repositoryGet', _callbackId: 'fixture-id', _response: {authToken: {access: 'fixture-secret'}, name: 'Product'}};
     let visits = 0;
     const text = JSON.stringify(sdk, function (key, value) { if (key === 'name') { visits++; return 'Renamed'; } return value; });
     if (visits !== 1 || text.includes('fixture-secret') || !text.includes('Renamed')) throw new Error('Replacer not preserved');`,
    `if (window.__sw64BridgeGuard !== '0.2.0') throw new Error('Guard marker missing');`,
];
for (const check of checks) vm.runInContext(check, realm);
assert.equal(vm.runInContext('Object.getOwnPropertyDescriptor(JSON, "stringify").writable', realm), false);
console.log('Admin SDK bridge: ' + checks.length + ' checks passed; ordinary API JSON and live login context preserved.');
