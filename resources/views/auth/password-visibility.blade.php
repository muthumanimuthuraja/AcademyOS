<style>
.password-toggle{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;margin:8px 0 0;padding:7px 12px;border:1px solid #a9b3c7;border-radius:999px;background:transparent;color:inherit;font:inherit;font-size:.88rem;font-weight:700;cursor:pointer;box-shadow:none}
.password-toggle:hover{border-color:#6654d0;background:#6654d012}
.password-toggle:focus-visible{outline:3px solid #8a7df0;outline-offset:2px}
.password-toggle svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.password-toggle[hidden]{display:none}
</style>
<button class="password-toggle" type="button" data-password-visibility="{{ $field ?? 'password' }}" hidden aria-label="Show password" aria-pressed="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
    <span>Show password</span>
</button>
<script>
{
    const button = document.currentScript.previousElementSibling;
    const input = document.getElementById(button.dataset.passwordVisibility);
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.querySelector('span').textContent = show ? 'Hide password' : 'Show password';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.setAttribute('aria-pressed', String(show));
    });
}
</script>
<style>/* tap-login-blink-v58 */
html{background:#0b142b}html.sc-light{background:#f8fafc}html.sc-no-blink *,html.sc-no-blink *::before,html.sc-no-blink *::after{transition:none!important;animation-duration:0.01ms!important}
a,button,[role=tab],summary,label,input,select,textarea{touch-action:manipulation;-webkit-tap-highlight-color:transparent}
html.sc-light input,html.sc-light textarea,html.sc-light select{background:#ffffff!important;color:#0f172a!important}
html.sc-dark input,html.sc-dark textarea,html.sc-dark select{background:#0b142b!important;color:#ffffff!important}
html.sc-dark body{background-color:#0b142b}html.sc-light body{background-color:#f8fafc}
</style>
<script>/* tap-login-blink-v58-js */(function(){var PAINT=['rgb(15, 23, 42)','rgb(51, 65, 85)','rgb(255, 255, 255)','rgb(226, 232, 240)','rgb(30, 58, 138)','rgb(224, 242, 254)','rgb(22, 35, 63)','rgb(239, 246, 255)','rgba(30, 48, 87, 0.9)'];
function clearPaints(){document.querySelectorAll('body *').forEach(function(el){if(!el.style)return;['color','background-color','background-image','border-color'].forEach(function(p){var v=el.style.getPropertyValue(p);if(v&&(PAINT.indexOf(v.trim())>=0||v.trim()==='none'&&p==='background-image'))el.style.removeProperty(p);});var b=el.style.getPropertyValue('background');if(b&&PAINT.indexOf(b.trim())>=0)el.style.removeProperty('background');});}
function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundColor||'')+' '+(cs.backgroundImage||'');var ms=s.match(/rgba?\([^)]+\)/g);if(!ms)return null;for(var i=0;i<ms.length;i++){var m=ms[i].match(/[0-9.]+/g);if(!m||m.length<3)continue;if(m.length>3&&parseFloat(m[3])<0.2)continue;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}return null;}
function bgLum(el){var n=el;while(n&&n!==document.documentElement){var L=lum(n);if(L!==null)return L;n=n.parentElement;}return document.documentElement.classList.contains('sc-light')?1:0;}
function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main div,main article,main section,main details,main li').forEach(function(el){var r=el.getBoundingClientRect();if(r.width<90||r.height<42)return;var cls=(el.className||'').toString().toLowerCase();if(/heat|bar|chart|tablist|progress|fill|track|circle|ring/.test(cls))return;if(el.querySelector('svg,canvas,table'))return;var L=lum(el);if(L===null)return;if(light&&L<0.4){el.style.setProperty('background','#ffffff','important');el.style.setProperty('background-image','none','important');}if(!light&&L>0.82){el.style.setProperty('background','#16233f','important');el.style.setProperty('background-image','none','important');}});
document.querySelectorAll('a,button,[role=tab],summary,label,h1,h2,h3,h4,p,span,li,td,th').forEach(function(el){if(el.children.length>3&&!/^(A|BUTTON)$/.test(el.tagName))return;var L=bgLum(el);var m=(getComputedStyle(el).color||'').match(/[0-9.]+/g);if(!m)return;var cl=(0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;if(Math.abs(cl-L)<0.45)el.style.setProperty('color',L<0.55?'#ffffff':'#0f172a','important');});
var c=light?'#0f172a':'#ffffff',mut=light?'#334155':'#cbd5e1';document.querySelectorAll('main h1').forEach(function(el){el.style.setProperty('color',c,'important');var p=el.nextElementSibling;if(p)p.style.setProperty('color',mut,'important');});
document.querySelectorAll('body *').forEach(function(el){var r=el.getBoundingClientRect();if(r.top>=-5&&r.top<80&&r.height>0&&r.height<80&&el.children.length<=2&&(el.textContent||'').trim())el.style.setProperty('color',light?'#0f172a':'#e2e8f0','important');});}
function apply(light){clearPaints();document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);if(document.body){document.body.classList.toggle('sc-light',light);document.body.classList.toggle('sc-dark',!light);}document.documentElement.style.background=light?'#f8fafc':'#0b142b';document.documentElement.style.colorScheme=light?'light':'dark';try{localStorage.setItem('sc-theme',light?'light':'dark');}catch(e){}document.querySelectorAll('button,a').forEach(function(b){var t=(b.textContent||'').trim();if(/^(Light mode|Dark mode)$/.test(t))b.textContent=light?'Dark mode':'Light mode';});paint();}
document.addEventListener('click',function(e){var b=e.target.closest?e.target.closest('button,a'):null;if(!b)return;var t=(b.textContent||'').trim();var label=(b.getAttribute('aria-label')||'');if(/^(Light mode|Dark mode)$/.test(t)||/light and dark|theme/i.test(label)){e.preventDefault();e.stopImmediatePropagation();apply(!document.documentElement.classList.contains('sc-light'));}},true);
function init(){var saved=null;try{saved=localStorage.getItem('sc-theme');}catch(e){}apply(saved==='light');requestAnimationFrame(function(){requestAnimationFrame(function(){document.documentElement.classList.remove('sc-no-blink');});});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
var drag=null,suppress=false;
document.addEventListener('pointerdown',function(e){if(e.pointerType!=='mouse')return;if(e.target.closest&&e.target.closest('a,button,input,select,textarea,label,summary,[role=tab]'))return;drag={y:e.clientY,t:performance.now(),v:0,moved:0};},true);
document.addEventListener('pointermove',function(e){if(!drag||e.pointerType!=='mouse')return;var dy=drag.y-e.clientY;if(Math.abs(dy)>2){drag.moved+=Math.abs(dy);window.scrollBy(0,dy);var now=performance.now();if(now>drag.t)drag.v=dy/(now-drag.t);drag.y=e.clientY;drag.t=now;}},true);
document.addEventListener('pointerup',function(e){if(!drag||e.pointerType!=='mouse')return;var v=drag.v*16;if(drag.moved>12)suppress=true;drag=null;if(Math.abs(v)<4)return;function step(){v*=0.94;if(Math.abs(v)<0.5)return;window.scrollBy(0,v);requestAnimationFrame(step);}requestAnimationFrame(step);},true);
document.addEventListener('click',function(e){if(suppress){suppress=false;e.preventDefault();e.stopImmediatePropagation();}},true);})();</script>
