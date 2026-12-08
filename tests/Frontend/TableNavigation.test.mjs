// Isolated handler tests; no browser, database, network or external dependencies.
import assert from 'node:assert/strict';
import { initTables } from '../../resources/js/portal/tables.js';
let assertions = 0;
const expect = (actual, expected) => { assert.deepEqual(actual, expected); assertions++; };
class Element {
    constructor() { this.dataset = {}; this.events = {}; this.attributes = {}; this.hidden = false; }
    setAttribute(name, value) { this.attributes[name] = value; }
    getAttribute(name) { return this.attributes[name] ?? null; }
    addEventListener(name, handler) { (this.events[name] ??= []).push(handler); }
    fire(name, extra = {}) { const event = { target: this, preventDefault() { this.prevented = true; }, ...extra }; for (const handler of this.events[name] ?? []) handler(event); return event; }
}
const region = new Element(), table = new Element(), component = new Element();
const controls = new Element(), left = new Element(), right = new Element(), progress = new Element(), hint = new Element(), message = new Element();
const queue = []; let reduced = false; let rtl = false; const observers = [];
const flush = () => { while (queue.length) queue.shift()(); };
globalThis.requestAnimationFrame = callback => { queue.push(callback); return queue.length; };
globalThis.ResizeObserver = class { constructor(callback) { this.callback = callback; observers.push(this); } observe() {} };
globalThis.MutationObserver = class { observe() {} };
globalThis.window = { ResizeObserver: globalThis.ResizeObserver, matchMedia: () => ({ matches: reduced }) };
globalThis.document = { activeElement: null, fonts: { ready: Promise.resolve() } };
globalThis.getComputedStyle = () => ({ direction: rtl ? 'rtl' : 'ltr' });
const selectors = new Map([['[data-ui-table-region]',region],['[data-ui-table-controls]',controls],['[data-ui-table-left]',left],['[data-ui-table-right]',right],['[data-ui-table-progress]',progress],['[data-ui-table-hint]',hint],['[data-ui-table-message]',message]]);
component.querySelector = selector => selectors.get(selector);
region.querySelector = () => table;
controls.contains = element => [left,right].includes(element);
region.clientWidth = 300; region.scrollWidth = 1200; region.scrollLeft = 0;
region.scrollTo = options => { region.lastMove = options; region.scrollLeft = options.left; region.fire('scroll'); };
const root = { querySelectorAll: () => [component] };
initTables(root); initTables(root); flush();
expect(right.events.click.length,1);
expect([left.disabled,right.disabled,controls.hidden],[true,false,false]);
right.fire('click'); flush();
expect(region.lastMove,{left:240,behavior:'smooth'});
expect([left.disabled,right.disabled],[false,false]);
region.fire('keydown',{key:'End'}); flush();
expect(region.scrollLeft,900);
expect([left.disabled,right.disabled],[false,true]);
region.fire('keydown',{key:'Home',target:{tagName:'INPUT'}}); flush();
expect(region.scrollLeft,900);
region.fire('keydown',{key:'Home',ctrlKey:true}); flush();
expect(region.scrollLeft,900);
document.activeElement = right; observers[0].callback(); flush();
expect([right.disabled,right.getAttribute('aria-disabled')],[false,'true']);
const lastMove = region.lastMove; right.fire('click'); flush(); expect(region.lastMove,lastMove);
document.activeElement = null;
reduced = true; region.fire('keydown',{key:'Home'}); flush();
expect(region.lastMove,{left:0,behavior:'auto'});
region.scrollWidth = 300; document.activeElement = left; observers[0].callback(); flush();
expect([left.disabled,right.disabled,controls.hidden],[false,true,false]);
expect(left.getAttribute('aria-disabled'),'true');
document.activeElement = null; controls.fire('focusout'); flush();
expect(controls.hidden,true);
region.scrollWidth = 1200; rtl = true; region.scrollLeft = 0; observers[0].callback(); flush();
expect([left.disabled,right.disabled],[false,true]);
left.fire('click'); flush();
expect(region.lastMove,{left:-240,behavior:'auto'});
console.log(`PASS: ${assertions} assertions (idempotency, edges, keyboard guard, reduced motion, resize/focus retention, RTL offsets)`);