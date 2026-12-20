const me=""+new URL("../assets/zia-BSodCoAP.webp",import.meta.url).href,P="zippio_zia_visitor_id",te="zippio_zia_visitor_token";function ie(e){return e instanceof DOMException}const W={launcher:"Chat with Zia",aiLabel:"Zia · AI",composerPlaceholder:"Type your message…",attachScreenshot:"Attach screenshot",screenshotAttached:"Screenshot attached",screenshotInvalid:"Use a JPEG, PNG, or WebP image up to 5 MB.",send:"Send",install:"Install",support:"Support",licenseRequired:"",sending:"Sending…",errorGeneric:"Something went wrong. Try again.",needHelp:"Need help?",registerInterest:"Register interest",waitlistPermission:"Yes, let me know when it launches",waitlistName:"Your name",waitlistBusiness:"Business name",waitlistEmail:"Email",waitlistPhone:"Phone",waitlistWebsite:"Website",waitlistSubmit:"Send my details",waitlistCancel:"Cancel",websiteQuoteYes:"Yes, quote my website",quoteCurrentWebsite:"Current website address",quoteSubmit:"Request quote",quoteCancel:"Cancel"};function be(){try{const e=window.localStorage.getItem(P);if(e&&e.length>0)return e;const t=crypto.randomUUID();return window.localStorage.setItem(P,t),t}catch(e){return e instanceof DOMException,crypto.randomUUID()}}async function ze(e){const t=be();let i="";try{i=window.localStorage.getItem(te)??""}catch(c){if(!ie(c))throw c}const s=new URL(`${e.replace(/\/$/,"")}/website-config`);s.searchParams.set("visitor_id",t),i!==""&&s.searchParams.set("visitor_token",i);const a=await fetch(s.toString(),{method:"GET",headers:{Accept:"application/json"}});if(!a.ok)throw new Error(W.errorGeneric);const p=await a.json(),u=typeof p.visitor_id=="string"&&p.visitor_id!==""?p.visitor_id:t,r=typeof p.visitor_token=="string"?p.visitor_token:"";try{window.localStorage.setItem(P,u),r!==""&&window.localStorage.setItem(te,r)}catch(c){if(!ie(c))throw c}return{visitor_id:u,visitor_token:r,support_url:typeof p.support_url=="string"?p.support_url:"mailto:info@zippio.com.au",install_url:typeof p.install_url=="string"?p.install_url:"mailto:info@zippio.com.au"}}async function he(e,t,i={}){const s=await ze(e);return{mode:"website",photoUrl:t,proxyBaseUrl:e.replace(/\/$/,""),visitorId:s.visitor_id,visitorToken:s.visitor_token,licensed:!0,installUrl:s.install_url,supportUrl:s.support_url,labels:{...W,...i}}}async function _e(e,t,i,s=null){const a=`${e.proxyBaseUrl}/website-chat`,p={visitor_id:e.visitorId,visitor_token:e.visitorToken,message:t,history:i};s!==null&&(p.screenshot=s);const u=await fetch(a,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify(p)}),r=await u.json();if(!u.ok){const b=typeof r.message=="string"?r.message:e.labels.errorGeneric;throw new Error(b)}const c=typeof r.reply=="string"?r.reply:"";if(c==="")throw new Error(e.labels.errorGeneric);return c}function we(e){const t=e.mode==="website"||e.licensed,i=t?" hidden":"",s=t?" zippio-zia-license-notice--hidden":"";return`
    <button type="button" class="zippio-zia-launcher" aria-expanded="false" aria-controls="zippio-zia-panel">
      ${l(e.labels.launcher)}
    </button>
    <button type="button" class="zippio-zia-need-help zippio-zia-need-help--hidden" hidden>
      ${l(e.labels.needHelp)}
    </button>
    <section id="zippio-zia-panel" class="zippio-zia-panel zippio-zia-panel--hidden" aria-label="Zia chat" hidden>
      <header class="zippio-zia-panel__header">
        <img class="zippio-zia-panel__photo" src="${g(e.photoUrl)}" alt="" width="40" height="40" decoding="async" />
        <div class="zippio-zia-panel__title">
          <span class="zippio-zia-panel__name">Zia AI</span>
        </div>
        <button type="button" class="zippio-zia-panel__close" aria-label="Close chat">×</button>
      </header>
      <div class="zippio-zia-transcript" role="log" aria-live="polite"></div>
      <p class="zippio-zia-license-notice${s}"${i}></p>
      <div class="zippio-zia-composer">
        <input
          type="file"
          class="zippio-zia-composer__file"
          accept="image/jpeg,image/png,image/webp"
          hidden
        />
        <button type="button" class="zippio-zia-composer__attach" data-licensed="${t?"true":"false"}" ${t?"":"disabled"} aria-label="${g(e.labels.attachScreenshot)}">
          ${l(e.labels.attachScreenshot)}
        </button>
        <textarea
          class="zippio-zia-composer__input"
          rows="2"
          placeholder="${g(e.labels.composerPlaceholder)}"
          aria-label="${g(e.labels.composerPlaceholder)}"
          data-licensed="${t?"true":"false"}"
          ${t?"":"disabled"}
        ></textarea>
        <button type="button" class="zippio-zia-composer__send" data-licensed="${t?"true":"false"}" ${t?"":"disabled"}>
          ${l(e.labels.send)}
        </button>
      </div>
      <form class="zippio-zia-waitlist zippio-zia-waitlist--hidden" hidden>
        <label class="zippio-zia-waitlist__permission">
          <input type="checkbox" class="zippio-zia-waitlist__permission-input" required />
          <span>${l(e.labels.waitlistPermission)}</span>
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${l(e.labels.waitlistName)}</span>
          <input type="text" class="zippio-zia-waitlist__name" required autocomplete="name" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${l(e.labels.waitlistBusiness)}</span>
          <input type="text" class="zippio-zia-waitlist__business" required autocomplete="organization" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${l(e.labels.waitlistEmail)}</span>
          <input type="email" class="zippio-zia-waitlist__email" required autocomplete="email" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${l(e.labels.waitlistPhone)}</span>
          <input type="tel" class="zippio-zia-waitlist__phone" required autocomplete="tel" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${l(e.labels.waitlistWebsite)}</span>
          <input type="url" class="zippio-zia-waitlist__website" required />
        </label>
        <div class="zippio-zia-waitlist__buttons">
          <button type="button" class="zippio-zia-waitlist__cancel">${l(e.labels.waitlistCancel)}</button>
          <button type="submit" class="zippio-zia-waitlist__submit">${l(e.labels.waitlistSubmit)}</button>
        </div>
      </form>
      <form class="zippio-zia-quote zippio-zia-quote--hidden" hidden>
        <label class="zippio-zia-quote__field">
          <span>${l(e.labels.waitlistName)}</span>
          <input type="text" class="zippio-zia-quote__name" required autocomplete="name" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${l(e.labels.waitlistBusiness)}</span>
          <input type="text" class="zippio-zia-quote__business" required autocomplete="organization" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${l(e.labels.waitlistEmail)}</span>
          <input type="email" class="zippio-zia-quote__email" required autocomplete="email" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${l(e.labels.waitlistPhone)}</span>
          <input type="tel" class="zippio-zia-quote__phone" required autocomplete="tel" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${l(e.labels.quoteCurrentWebsite)}</span>
          <input type="url" class="zippio-zia-quote__website" required />
        </label>
        <div class="zippio-zia-quote__buttons">
          <button type="button" class="zippio-zia-quote__cancel">${l(e.labels.quoteCancel)}</button>
          <button type="submit" class="zippio-zia-quote__submit">${l(e.labels.quoteSubmit)}</button>
        </div>
      </form>
      <footer class="zippio-zia-actions">
        <button type="button" class="zippio-zia-actions__quote zippio-zia-actions__quote--hidden" hidden>${l(e.labels.websiteQuoteYes)}</button>
        <button type="button" class="zippio-zia-actions__register">${l(e.labels.registerInterest)}</button>
        <a class="zippio-zia-actions__install" href="${g(e.installUrl)}" target="_blank" rel="noopener noreferrer">${l(e.labels.install)}</a>
        <a class="zippio-zia-actions__support" href="${g(e.supportUrl)}">${l(e.labels.support)}</a>
      </footer>
    </section>
  `}function l(e){return e.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;")}function g(e){return l(e)}function se(e){if(e.hidden||e.closest(".zippio-zia-root")!==null)return!1;const t=window.getComputedStyle(e);return t.display==="none"||t.visibility==="hidden"?!1:typeof e.checkVisibility=="function"?e.checkVisibility():e.getClientRects().length>0||e.isConnected}function ae(e){var t;return((t=e.textContent)==null?void 0:t.replace(/\s+/g," ").trim())??""}function ye(){const e=document.querySelector(".wrap.zippio-admin, .zippio-admin.wrap");if(!e)return"";const t=[];return e.querySelectorAll(".notice-error").forEach(i=>{if(!se(i))return;const s=ae(i);s!==""&&t.push(s)}),e.querySelectorAll('[id$="-status"]').forEach(i=>{if(!se(i)||i.style.color!=="red")return;const s=ae(i);s!==""&&t.push(s)}),t.join(`
`)}async function fe(e,t,i,s=null){var c,b;const a=new FormData;if(a.append("action",e.ajaxAction),a.append("nonce",e.nonce),a.append("message",t),a.append("history",JSON.stringify(i.slice(-12))),a.append("error_text",ye()),s!==null){const z=Uint8Array.from(atob(s.data),v=>v.charCodeAt(0)),y=new Blob([z],{type:s.media_type}),f=s.media_type==="image/png"?"png":s.media_type==="image/webp"?"webp":"jpg";a.append("screenshot",y,`screenshot.${f}`)}const p=await fetch(e.ajaxUrl,{method:"POST",body:a,credentials:"same-origin"});let u;try{u=await p.json()}catch(z){throw z instanceof Error?new Error(e.labels.errorGeneric):new Error(e.labels.errorGeneric)}if(!p.ok||typeof u!="object"||u===null)throw new Error(e.labels.errorGeneric);const r=u;if(r.success&&((c=r.data)!=null&&c.reply))return r.data.reply;throw typeof((b=r.data)==null?void 0:b.message)=="string"&&r.data.message!==""?new Error(r.data.message):typeof r.message=="string"&&r.message!==""?new Error(r.message):new Error(e.labels.errorGeneric)}const Se=5242880,qe=new Set(["image/jpeg","image/png","image/webp"]);function ge(e){return qe.has(e)}async function ve(e){if(!ge(e.type)||e.size<1||e.size>Se)throw new Error("invalid");const t=await e.arrayBuffer(),i=new Uint8Array(t);let s="";for(let a=0;a<i.length;a+=1)s+=String.fromCharCode(i[a]??0);return{media_type:e.type,data:btoa(s)}}async function Ee(e,t){const i=`${e.proxyBaseUrl}/website-quote`,s=await fetch(i,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify({visitor_id:e.visitorId,visitor_token:e.visitorToken,...t})}),a=await s.json();if(s.ok&&typeof a.message=="string"&&a.message!=="")return a.message;throw new Error(e.labels.errorGeneric)}async function Ae(e,t){var p;const i=new FormData;i.append("action",e.waitlistAjaxAction),i.append("nonce",e.nonce),i.append("permission",t.permission?"1":"0"),i.append("name",t.name),i.append("business",t.business),i.append("email",t.email),i.append("phone",t.phone),i.append("website",t.website);const s=await fetch(e.ajaxUrl,{method:"POST",body:i,credentials:"same-origin"}),a=await s.json();if(s.ok&&a.success&&typeof((p=a.data)==null?void 0:p.message)=="string")return a.data.message;throw new Error(e.labels.errorGeneric)}async function $e(e,t){const i=`${e.proxyBaseUrl}/website-waitlist`,s=await fetch(i,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify({visitor_id:e.visitorId,visitor_token:e.visitorToken,permission:t.permission,name:t.name,business:t.business,email:t.email,phone:t.phone,website:t.website})}),a=await s.json();if(s.ok&&typeof a.message=="string"&&a.message!=="")return a.message;throw new Error(e.labels.errorGeneric)}const ne="zippio_zia_after_setup_intro_v1";function oe(e){e instanceof DOMException&&e.name.length>0}function L(e){return e.mode==="website"||e.licensed}function ke(e){const t=document.createElement("div");return t.className="zippio-zia-root",t.innerHTML=we(e),xe(t,e),t}function pe(e,t=document.body){const i=ke(e);return t.append(i),i}function ce(e){const t=e.querySelector(".zippio-zia-panel"),i=e.querySelector(".zippio-zia-launcher");!t||!i||(t.classList.remove("zippio-zia-panel--hidden"),t.hidden=!1,i.setAttribute("aria-expanded","true"))}function xe(e,t){const i=e.querySelector(".zippio-zia-launcher"),s=e.querySelector(".zippio-zia-panel"),a=e.querySelector(".zippio-zia-panel__close"),p=e.querySelector(".zippio-zia-transcript"),u=e.querySelector(".zippio-zia-composer__input"),r=e.querySelector(".zippio-zia-composer__send"),c=e.querySelector(".zippio-zia-composer__attach"),b=e.querySelector(".zippio-zia-composer__file"),z=e.querySelector(".zippio-zia-need-help"),y=e.querySelector(".zippio-zia-license-notice"),f=e.querySelector(".zippio-zia-waitlist"),v=e.querySelector(".zippio-zia-actions__register"),R=e.querySelector(".zippio-zia-waitlist__permission-input"),O=e.querySelector(".zippio-zia-waitlist__name"),G=e.querySelector(".zippio-zia-waitlist__business"),N=e.querySelector(".zippio-zia-waitlist__email"),B=e.querySelector(".zippio-zia-waitlist__phone"),D=e.querySelector(".zippio-zia-waitlist__website"),M=e.querySelector(".zippio-zia-waitlist__cancel"),C=e.querySelector(".zippio-zia-waitlist__submit"),H=e.querySelector(".zippio-zia-composer"),Z=e.querySelector(".zippio-zia-actions"),E=e.querySelector(".zippio-zia-quote"),A=e.querySelector(".zippio-zia-actions__quote"),Y=e.querySelector(".zippio-zia-quote__name"),F=e.querySelector(".zippio-zia-quote__business"),V=e.querySelector(".zippio-zia-quote__email"),K=e.querySelector(".zippio-zia-quote__phone"),J=e.querySelector(".zippio-zia-quote__website"),Q=e.querySelector(".zippio-zia-quote__cancel"),U=e.querySelector(".zippio-zia-quote__submit");if(!i||!s||!a||!p||!u||!r||!c||!b||!z||!y||!f||!v||!R||!O||!G||!N||!B||!D||!M||!C||!H||!Z||!E||!A||!Y||!F||!V||!K||!J||!Q||!U)return;const I=t.mode==="website"||t.licensed;I||(v.hidden=!0),t.mode==="website"&&(A.hidden=!1,A.classList.remove("zippio-zia-actions__quote--hidden"));const $=[];let m=!1,k=null;t.mode==="plugin"&&!t.licensed?(y.textContent=t.labels.licenseRequired,y.hidden=!1,y.classList.remove("zippio-zia-license-notice--hidden")):(y.hidden=!0,y.classList.add("zippio-zia-license-notice--hidden"));const S=n=>{s.classList.toggle("zippio-zia-panel--hidden",!n),s.hidden=!n,i.setAttribute("aria-expanded",n?"true":"false")},T=t.mode==="plugin"&&t.shellMode==="after_setup",X=()=>{i.hidden=!0,i.classList.add("zippio-zia-launcher--hidden"),z.hidden=!1,z.classList.remove("zippio-zia-need-help--hidden")};T?X():(()=>{i.hidden=!1,i.classList.remove("zippio-zia-launcher--hidden"),z.hidden=!0,z.classList.add("zippio-zia-need-help--hidden")})(),i.addEventListener("click",()=>{S(s.hidden)}),z.addEventListener("click",()=>{S(!0)}),a.addEventListener("click",()=>{S(!1),T&&X()});const h=(n,o)=>{const d=document.createElement("article");if(d.className=`zippio-zia-message zippio-zia-message--${n}`,n==="assistant"){const w=document.createElement("img");w.className="zippio-zia-message__photo",w.src=t.photoUrl,w.alt="",w.width=32,w.height=32,w.decoding="async",d.append(w)}const _=document.createElement("div");_.className="zippio-zia-message__body",_.textContent=o,d.append(_),p.append(d),p.scrollTop=p.scrollHeight},de=n=>{if(T){try{if(window.localStorage.getItem(ne)==="1")return}catch(o){oe(o);return}S(!0),h("assistant",n.afterSetupIntro.congratulations),h("assistant",n.afterSetupIntro.waitlist_mention);try{window.localStorage.setItem(ne,"1")}catch(o){oe(o)}}};t.mode==="plugin"&&de(t),c.addEventListener("click",()=>{!L(t)||m||b.click()}),b.addEventListener("change",()=>{var o;const n=((o=b.files)==null?void 0:o[0])??null;b.value="",n!==null&&(async()=>{try{k=await ve(n),c.setAttribute("data-attached","true"),c.title=t.labels.screenshotAttached}catch{k=null,c.removeAttribute("data-attached"),c.title="",h("assistant",t.labels.screenshotInvalid)}})()});const ee=async()=>{if(!L(t)||m)return;const n=u.value.trim(),o=k;if(n===""&&o===null)return;m=!0,r.disabled=!0,r.textContent=t.labels.sending,u.disabled=!0,c.disabled=!0;const d=n!==""?n:t.labels.screenshotAttached;h("user",o!==null&&n!==""?`${n} (${t.labels.screenshotAttached})`:d),$.push({role:"user",content:d}),u.value="",k=null,c.removeAttribute("data-attached"),c.title="";try{const _=t.mode==="website"?await _e(t,n,$.slice(0,-1),o):await fe(t,n,$.slice(0,-1),o);h("assistant",_),$.push({role:"assistant",content:_})}catch(_){const w=_ instanceof Error?_.message:t.labels.errorGeneric;h("assistant",w)}finally{m=!1,r.disabled=!1,r.textContent=t.labels.send,c.disabled=!L(t),u.disabled=!1,u.focus()}};r.addEventListener("click",()=>{ee()}),u.addEventListener("keydown",n=>{n.key==="Enter"&&!n.shiftKey&&(n.preventDefault(),ee())});const q=(n,o)=>{f.classList.toggle("zippio-zia-waitlist--hidden",!n),f.hidden=!n,E.classList.toggle("zippio-zia-quote--hidden",!o),E.hidden=!o;const d=n||o;H.hidden=d,Z.hidden=d};v.addEventListener("click",()=>{!I||m||(S(!0),q(!0,!1))}),A.addEventListener("click",()=>{t.mode!=="website"||m||(S(!0),q(!1,!0))}),M.addEventListener("click",()=>{q(!1,!1)}),Q.addEventListener("click",()=>{q(!1,!1)}),f.addEventListener("submit",n=>{n.preventDefault(),!(!I||m)&&(async()=>{m=!0,C.disabled=!0;try{const o={permission:R.checked,name:O.value.trim(),business:G.value.trim(),email:N.value.trim(),phone:B.value.trim(),website:D.value.trim()},d=t.mode==="website"?await $e(t,o):await Ae(t,o);f.reset(),q(!1,!1),h("assistant",d)}catch(o){const d=o instanceof Error?o.message:t.labels.errorGeneric;h("assistant",d)}finally{m=!1,C.disabled=!1}})()}),E.addEventListener("submit",n=>{n.preventDefault(),!(t.mode!=="website"||m)&&(async()=>{m=!0,U.disabled=!0;try{const o={name:Y.value.trim(),business:F.value.trim(),email:V.value.trim(),phone:K.value.trim(),website:J.value.trim()},d=await Ee(t,o);E.reset(),q(!1,!1),h("assistant",d)}catch(o){const d=o instanceof Error?o.message:t.labels.errorGeneric;h("assistant",d)}finally{m=!1,U.disabled=!1}})()})}function ue(e){const t=e==null?void 0:e.photoUrl;return typeof t=="string"&&t!==""?t:me}const Ce="[data-zippio-zia-open], .zippio-zia-site-check-trigger";let j=null,x=!1,re=!1;function Ue(){if(j){ce(j),x=!1;return}x=!0}function Ie(e){j=e,x&&(ce(e),x=!1)}function Te(){re||(re=!0,document.addEventListener("click",e=>{!(e.target instanceof Element)||!e.target.closest(Ce)||(e.preventDefault(),Ue())}))}function Le(){var s,a;const e=window.zippioZia;if(!e||e.mode==="website")return;const t={...W,...e.labels??{}},i={mode:"plugin",photoUrl:ue(e),ajaxUrl:e.ajaxUrl??"",ajaxAction:e.ajaxAction??"",waitlistAjaxAction:e.waitlistAjaxAction??e.ajaxAction??"",nonce:e.nonce??"",licensed:e.licensed===!0,shellMode:e.shellMode==="after_setup"?"after_setup":"setup",afterSetupIntro:{congratulations:((s=e.afterSetupIntro)==null?void 0:s.congratulations)??"",waitlist_mention:((a=e.afterSetupIntro)==null?void 0:a.waitlist_mention)??""},installUrl:e.installUrl??"",supportUrl:e.supportUrl??"",labels:t};i.ajaxUrl===""||i.ajaxAction===""||pe(i)}async function Pe(){const e=window.zippioZia;if(!(!e||e.mode!=="website"||!e.proxyBaseUrl))try{const t=await he(e.proxyBaseUrl,ue(e),e.labels??{});typeof e.installUrl=="string"&&e.installUrl!==""&&(t.installUrl=e.installUrl);const i=pe(t);Ie(i)}catch(t){return t instanceof Error,void 0}}function le(){const e=window.zippioZia;if(e){if(e.mode==="website"){Te(),Pe();return}Le()}}document.readyState==="loading"?document.addEventListener("DOMContentLoaded",le):le();
