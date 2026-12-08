// Regression tests for the real picker handlers, using a small isolated DOM fixture.
import assert from 'node:assert/strict';
import { initSitePickers } from '../../resources/js/portal/selectors.js';
let assertions = 0;
const expect = (actual, expected) => { assert.deepEqual(actual, expected); assertions++; };
class Element {
    constructor() { this.dataset = {}; this.attributes = {}; this.children = []; this.events = {}; this.value = ''; this.hidden = false; this.classList = { toggle() {} }; }
    setAttribute(key,value) { this.attributes[key] = value; }
    getAttribute(key) { return this.attributes[key] ?? null; }
    removeAttribute(key) { delete this.attributes[key]; }
    replaceChildren(...children) { this.children = children; }
    append(...children) { this.children.push(...children); }
    addEventListener(name,handler) { (this.events[name] ??= []).push(handler); }
    fire(name,extra = {}) { const event = { target:this, preventDefault() { this.prevented=true; }, ...extra }; for(const fn of this.events[name] ?? []) fn(event); return event; }
    focus() { document.activeElement=this; this.fire('focus'); }
    contains(element) { return element === this || this.children.some(child => child.contains(element)); }
    scrollIntoView() { this.scrolled=true; }
}
globalThis.document = new Element();
document.createElement = () => new Element();
function fixture(readonly=false) {
    const picker = new Element(), native = new Element(), input = new Element(), results = new Element(), chips = new Element(), hidden = new Element(), status = new Element(), fallback = new Element(), enhanced = new Element();
    picker.dataset.readonly=String(readonly);
    picker.dataset.selected='["2","1","2"]';
    native.options=Array.from({length:20},(_,i)=>({value:String(i+1),label:`Проєкт ${i+1}`,dataset:{search:`https://site-${i+1}.example.test`},selected:i<2}));
    native.selectedOptions=native.options.filter(option=>option.selected);
    results.id='fixture-results';
    const map={'[data-site-picker-native]':native,'[data-site-picker-search]':input,'[data-site-picker-results]':results,'[data-site-picker-selected]':chips,'[data-site-picker-hidden]':hidden,'[data-site-picker-status]':status,'[data-site-picker-fallback]':fallback,'[data-site-picker-enhanced]':enhanced};
    picker.children=Object.values(map);picker.querySelector=selector=>map[selector];
    const root={querySelectorAll:()=>[picker]};
    initSitePickers(root);initSitePickers(root);
    return {picker,native,input,results,chips,hidden,status,fallback,enhanced};
}
const f=fixture();
const ids=()=>f.hidden.children.map(field=>field.value);
expect(ids(),['2','1']); // Primary association order, deduplication, no alphabetic reorder.
expect(f.hidden.children.every(field=>field.name==='site_ids[]'),true);
expect([f.native.disabled,f.fallback.hidden,f.enhanced.hidden],[true,true,false]);
expect(f.input.events.keydown.length,1);
f.input.focus();
expect(f.results.children.length,18);
for(let i=0;i<10;i++) f.input.fire('keydown',{key:'ArrowDown'});
expect(f.input.getAttribute('aria-activedescendant'),'fixture-results-9');
expect(f.results.children[9].scrolled,true);
expect(f.input.fire('keydown',{key:'Enter'}).prevented,true);
expect(ids(),['2','1','12']); // Enter uses the highlighted result beyond the old eight-item limit.
expect([f.results.hidden,f.input.getAttribute('aria-expanded')],[true,'false']);
f.input.value='Проєкт 20';f.input.fire('input');
const choice=f.results.children[0];choice.fire('click');choice.fire('click');
expect(ids(),['2','1','12','20']);
f.chips.children[0].fire('click');expect(ids(),['1','12','20']);
f.input.focus();f.input.fire('keydown',{key:'ArrowUp'});
expect(f.input.getAttribute('aria-activedescendant'),'fixture-results-16');
f.input.fire('keydown',{key:'Escape'});
expect([f.results.hidden,f.input.getAttribute('aria-activedescendant')],[true,null]);
f.input.value='no-such-site';f.input.fire('input');
expect(f.results.children.length,0);
expect(f.input.fire('keydown',{key:'Enter'}).prevented,true);
f.input.value='Проєкт';f.input.fire('input');f.input.fire('keydown',{key:'ArrowDown',isComposing:true});
expect(f.input.getAttribute('aria-activedescendant'),null);
const r=fixture(true);r.input.focus();r.input.fire('keydown',{key:'Enter'});r.chips.children[0].fire('click');
expect(r.hidden.children.map(field=>field.value),['2','1']);
expect(r.chips.children.every(button=>button.disabled),true);
console.log(`PASS: ${assertions} assertions (highlighted Enter, >8 results, click/touch handler, duplicates, order, remove, Escape, empty results, readonly, idempotency)`);
