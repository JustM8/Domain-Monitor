import assert from 'node:assert/strict';
import { initSupportPreviews } from '../../resources/js/portal/support-previews.js';
let assertions=0;
const expect=(actual,expected)=>{assert.deepEqual(actual,expected);assertions++;};
const pending=new Map();let timer=0;
globalThis.setTimeout=fn=>{pending.set(++timer,fn);return timer;};
globalThis.clearTimeout=id=>pending.delete(id);
const flush=()=>{const callbacks=[...pending.values()];pending.clear();callbacks.forEach(fn=>fn());};
class Element {
    constructor(){this.dataset={};this.attrs={};this.events={};this.children=[];this.open=false;}
    addEventListener(name,fn){(this.events[name]??=[]).push(fn);}
    fire(name,extra={}){const event={target:this,preventDefault(){this.prevented=true;},...extra};(this.events[name]??[]).forEach(fn=>fn(event));return event;}
    setAttribute(name,value){this.attrs[name]=value;}
    getAttribute(name){return this.attrs[name]??null;}
    removeAttribute(name){delete this.attrs[name];}
    contains(element){return element===this||this.children.some(child=>child.contains(element));}
    focus(){document.activeElement=this;}
}
globalThis.document=new Element();document.body=new Element();
globalThis.window=new Element();
const nodes=new Map();document.getElementById=id=>nodes.get(id);
const instances=[];
class FakePopover {
    constructor(trigger,config){this.trigger=trigger;this.config=config;instances.push(this);}
    show(){
        const popup=new Element(),header=new Element(),body=new Element();
        popup.id=`popup-${instances.indexOf(this)}`;popup.children=[header,body];
        popup.querySelector=selector=>selector==='.popover-header'?header:body;
        this.popup=popup;nodes.set(popup.id,popup);this.trigger.setAttribute('aria-describedby',popup.id);
        this.trigger.fire('inserted.bs.popover');
    }
    hide(){if(this.popup)nodes.delete(this.popup.id);this.trigger.removeAttribute('aria-describedby');}
}
const make=text=>{
    const details=new Element(),trigger=new Element(),table=new Element();
    trigger.setAttribute('aria-label','First message');
    details.children=[trigger];details.querySelector=selector=>selector==='[data-support-preview-trigger]'?trigger:{textContent:text};
    details.closest=()=>table;
    return {details,trigger,table};
};
const a=make('Full text\n\n<b>literal markup</b>'),b=make('Comment'),empty=make(' ');
const root={querySelectorAll:()=>[a.details,b.details,empty.details]};
initSupportPreviews(root,FakePopover);initSupportPreviews(root,FakePopover);
expect(instances.length,2);expect(a.trigger.events.click.length,1);
expect(instances[0].config.html,false);
expect(instances[0].config.content,'Full text\n\n<b>literal markup</b>');
expect(instances[0].config.container,document.body);
expect(instances[0].config.popperConfig({modifiers:[]}).strategy,'fixed');
a.trigger.fire('pointerenter',{pointerType:'touch'});expect(nodes.size,0);
a.trigger.fire('pointerenter',{pointerType:'mouse'});expect(a.trigger.getAttribute('aria-expanded'),'true');
const popup=instances[0].popup;
expect(popup.getAttribute('aria-labelledby'),`${popup.id}-title`);
a.trigger.fire('pointerleave');popup.fire('pointerenter');flush();expect(nodes.size,1);
popup.fire('pointerleave');flush();expect(nodes.size,0);
expect(a.trigger.fire('click',{detail:0}).prevented,true);
expect(document.activeElement,instances[0].popup.querySelector('.popover-body'));
a.trigger.fire('pointerleave');flush();expect(nodes.size,1); // Pinned keyboard preview remains readable.
document.fire('keydown',{key:'Escape'});expect(nodes.size,0);expect(document.activeElement,a.trigger);
a.trigger.fire('click',{detail:1});
document.fire('pointerdown',{target:instances[0].popup.querySelector('.popover-body')});expect(nodes.size,1);
document.fire('pointerdown',{target:new Element()});expect(nodes.size,0);
a.trigger.fire('click',{detail:1});b.trigger.fire('pointerenter',{pointerType:'mouse'});
expect(nodes.size,1);expect(a.trigger.getAttribute('aria-expanded'),'false');
b.table.fire('scroll');expect(nodes.size,0);
b.trigger.fire('click',{detail:1});window.fire('resize');expect(nodes.size,0);
expect(a.details.open,false);
console.log(`PASS: ${assertions} assertions (full escaped-text contract, hover bridge, click/keyboard pin, Escape/focus, outside close, single preview, scroll/resize, touch guard, idempotency)`);
