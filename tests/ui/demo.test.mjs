import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const root = new URL('../../', import.meta.url);
const read = path => readFileSync(new URL(path, root), 'utf8');
const view = name => read('resources/views/' + name + '.blade.php');

// Load the real Alpine handlers, replacing Blade values with dummy inputs.
// These checks exercise client logic without claiming to render Laravel.
function component(name, marker, globals = {}) {
    const expr = [...view(name).matchAll(/x-data="([^"]*)"/g)]
        .map(m => m[1]).find(s => s.includes(marker));
    assert.ok(expr, 'Missing component ' + marker);
    const source = expr
        .replace(/@js\(.*\)(?=,\s*\n)/g, s => s.includes('array_') ? '[]' : "''")
        .replace(/{{ route\('[^']+'\) }}/g, '/')
        .replace(/{{ \$remaining }}/g, '5')
        .replace(/{{.*?}}/g, '0');
    return runInNewContext('(' + source + ')', {
        URLSearchParams, AbortController, clearTimeout, setTimeout, ...globals
    }, { timeout: 1000 });
}

function feed() {
    const pending = [], urls = [];
    const state = component('home', 'fetchFeed', {
        fetch: (url, options) => new Promise(resolve => pending.push({ resolve, options })),
        window: { history: { pushState: (a, b, url) => urls.push(url) } }
    });
    state.$refs = { feedContainer: { innerHTML: 'initial' } };
    return { state, pending, urls };
}

const reply = text => ({ok: true, text: async () => text});

test('a delayed first response cannot replace a newer tab', async () => {
    const {state, pending, urls} = feed();
    state.activeTab = 'terpopuler';
    const a = state.fetchFeed();
    state.activeTab = 'belum-dibaca';
    const b = state.fetchFeed();
    assert.ok(pending[0].options.signal.aborted);
    pending[1].resolve(reply('unread'));
    await b;
    pending[0].resolve(reply('popular'));
    await a;
    assert.equal(state.$refs.feedContainer.innerHTML, 'unread');
    assert.equal(urls.at(-1), '/?tab=belum-dibaca');
    assert.equal(state.loading, false);
});

test('a stale response body cannot clear the new loading indicator', async () => {
    const {state, pending} = feed();
    let finish;
    const a = state.fetchFeed();
    pending[0].resolve({ok: true, text: () => new Promise(r => { finish = r; })});
    await new Promise(setImmediate);
    const b = state.fetchFeed();
    finish('stale');
    await a;
    assert.ok(state.loading);
    assert.equal(state.$refs.feedContainer.innerHTML, 'initial');
    pending[1].resolve(reply('new'));
    await b;
    assert.equal(state.$refs.feedContainer.innerHTML, 'new');
});

test('HTTP error hides obsolete posts; retry does not push a history entry', async () => {
    const {state, pending, urls} = feed();
    const a = state.fetchFeed();
    pending[0].resolve({ok:false, status:500});
    await a;
    assert.ok(state.feedError);
    assert.match(view('home'), /x-show="!feedError && !loading"/);
    const b = state.fetchFeed(false);
    pending[1].resolve(reply('success'));
    await b;
    assert.equal(state.feedError, false);
    assert.equal(urls.length, 1);
});

function selectFiles(count, slots, name = 'lampiran.pdf', size = 500) {
    const state = component('posts/create', 'handleFiles');
    const target = {value:'selected', files: Array.from({length:count}, () => ({name, size}))};
    state.$refs = {upload: target};
    state.slots = slots;
    state.handleFiles({target});
    return {state, target};
}

test('too many attachments clear the real input and show an error', () => {
    for (const [count, slots] of [[6,5],[2,1],[1,0]]) {
        const {state,target} = selectFiles(count,slots);
        assert.equal(target.value, '');
        assert.equal(state.files.length, 0);
        assert.ok(state.fileError);
    }
});

test('allowed selection is previewed completely and can be cleared', () => {
    for (const n of [1,5]) {
        const {state, target} = selectFiles(n,n);
        assert.equal(state.files.length, n);
        assert.equal(state.fileError, '');
        state.clearFiles();
        assert.equal(target.value, '');
        assert.equal(state.files.length, 0);
    }
});

test('PDF and image size limits include the boundary', () => {
    for (const [name, limit] of [['a.PDF',5],['a.jpg',2],['a.webp',2],['a.PNG',2]]) {
        const bytes = limit * 1024 * 1024;
        assert.equal(selectFiles(1,5,name,bytes).state.files.length, 1);
        assert.equal(selectFiles(1,5,name,bytes+1).target.value, '');
    }
    assert.equal(selectFiles(1,5,'notes.txt').target.value, '');
    assert.equal(selectFiles(1,5,'a.png',0).target.value, '');
});

test('mobile navigation ends at the same breakpoint as header search', () => {
    const layout = view('layouts/app');
    const assets = new URL('public/build/assets/', root);
    const css = readdirSync(assets).filter(n => n.endsWith('.css'))
        .map(n => readFileSync(new URL(n, assets), 'utf8')).join('');
    assert.match(layout, /class="hidden md:flex [^"]*relative"/);
    assert.match(layout, /@media \(width >= 48rem\) \{ \.campus-nav \{ display: none;/);
    assert.match(layout, /id="mobile-search"/);
    assert.match(css, /@media\s*\(width\s*>=\s*48rem\)/);
    assert.ok(css.includes(String.raw`.md\:flex{display:flex}`));
});

test('clearing the search prevents a pending autocomplete response from reopening it', async () => {
    let reply;
    const box = {};
    const state = component('layouts/app','fetchSuggest', {
        document: {activeElement:box}, fetch: () => new Promise(r => { reply = r; })
    });
    state.$refs = {searchBox:box};
    state.q = 'demo';
    const started = state.fetchSuggest();
    state.q = '';
    state.resetResults();
    reply({ok:true, json:async () => ({items:[{id:1}]})});
    await started;
    assert.equal(state.items.length, 0);
    assert.equal(state.open, false);
    assert.equal(state.loading, false);
});

test('changing email presets discards previous secret and focuses the password field', () => {
    const state = component('auth/login','activePreset');
    let focused = false;
    state.$nextTick = fn => fn();
    state.$refs = {secret:{focus: () => { focused = true; }}};
    state.password = 'x';
    state.showPassword = true;
    state.fill('mhs','example@example.test');
    assert.equal(state.email,'example@example.test');
    assert.equal(state.password,'');
    assert.equal(state.showPassword,false);
    assert.ok(focused);
    assert.match(view('auth/login'), /id="password" type="password"/);
});
