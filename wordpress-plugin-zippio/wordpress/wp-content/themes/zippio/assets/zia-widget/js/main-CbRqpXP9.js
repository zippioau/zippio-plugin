const ae=""+new URL("../assets/jazzy-BSodCoAP.webp",import.meta.url).href,T="zippio_zia_visitor_id",re="zippio_zia_visitor_token";function le(e){return e instanceof DOMException}const j={launcher:"Chat with Zia",aiLabel:"Zia · AI",composerPlaceholder:"Type your message…",attachScreenshot:"Attach screenshot",screenshotAttached:"Screenshot attached",screenshotInvalid:"Use a JPEG, PNG, or WebP image up to 5 MB.",send:"Send",install:"Install",support:"Support",licenseRequired:"",sending:"Sending…",errorGeneric:"Something went wrong. Try again.",needHelp:"Need help?",registerInterest:"Register interest",waitlistPermission:"Yes, let me know when it launches",waitlistName:"Your name",waitlistBusiness:"Business name",waitlistEmail:"Email",waitlistPhone:"Phone",waitlistWebsite:"Website",waitlistSubmit:"Send my details",waitlistCancel:"Cancel",websiteQuoteYes:"Yes, quote my website",quoteCurrentWebsite:"Current website address",quoteSubmit:"Request quote",quoteCancel:"Cancel"};function pe(){try{const e=window.localStorage.getItem(T);if(e&&e.length>0)return e;const t=crypto.randomUUID();return window.localStorage.setItem(T,t),t}catch(e){return e instanceof DOMException,crypto.randomUUID()}}async function ce(e){const t=pe(),i=new URL(`${e.replace(/\/$/,"")}/website-config`);i.searchParams.set("visitor_id",t);const s=await fetch(i.toString(),{method:"GET",headers:{Accept:"application/json"}});if(!s.ok)throw new Error(j.errorGeneric);const a=await s.json(),d=typeof a.visitor_id=="string"&&a.visitor_id!==""?a.visitor_id:t,p=typeof a.visitor_token=="string"?a.visitor_token:"";try{window.localStorage.setItem(T,d),p!==""&&window.localStorage.setItem(re,p)}catch(l){if(!le(l))throw l}return{visitor_id:d,visitor_token:p,support_url:typeof a.support_url=="string"?a.support_url:"mailto:info@zippio.com.au",install_url:typeof a.install_url=="string"?a.install_url:"mailto:info@zippio.com.au"}}async function de(e,t,i={}){const s=await ce(e);return{mode:"website",photoUrl:t,proxyBaseUrl:e.replace(/\/$/,""),visitorId:s.visitor_id,visitorToken:s.visitor_token,licensed:!0,installUrl:s.install_url,supportUrl:s.support_url,labels:{...j,...i}}}async function ue(e,t,i,s=null){const a=`${e.proxyBaseUrl}/website-chat`,d={visitor_id:e.visitorId,visitor_token:e.visitorToken,message:t,history:i};s!==null&&(d.screenshot=s);const p=await fetch(a,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify(d)}),l=await p.json();if(!p.ok){const m=typeof l.message=="string"?l.message:e.labels.errorGeneric;throw new Error(m)}const u=typeof l.reply=="string"?l.reply:"";if(u==="")throw new Error(e.labels.errorGeneric);return u}function be(e){const t=e.mode==="website"||e.licensed,i=t?" hidden":"",s=t?" zippio-zia-license-notice--hidden":"";return`
    <button type="button" class="zippio-zia-launcher" aria-expanded="false" aria-controls="zippio-zia-panel">
      ${r(e.labels.launcher)}
    </button>
    <button type="button" class="zippio-zia-need-help zippio-zia-need-help--hidden" hidden>
      ${r(e.labels.needHelp)}
    </button>
    <section id="zippio-zia-panel" class="zippio-zia-panel zippio-zia-panel--hidden" aria-label="Zia chat" hidden>
      <header class="zippio-zia-panel__header">
        <img class="zippio-zia-panel__photo" src="${v(e.photoUrl)}" alt="" width="40" height="40" decoding="async" />
        <div class="zippio-zia-panel__title">
          <span class="zippio-zia-panel__name">Zia</span>
          <span class="zippio-zia-panel__ai-label">${r(e.labels.aiLabel)}</span>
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
        <button type="button" class="zippio-zia-composer__attach" data-licensed="${t?"true":"false"}" ${t?"":"disabled"} aria-label="${v(e.labels.attachScreenshot)}">
          ${r(e.labels.attachScreenshot)}
        </button>
        <textarea
          class="zippio-zia-composer__input"
          rows="2"
          placeholder="${v(e.labels.composerPlaceholder)}"
          aria-label="${v(e.labels.composerPlaceholder)}"
          data-licensed="${t?"true":"false"}"
          ${t?"":"disabled"}
        ></textarea>
        <button type="button" class="zippio-zia-composer__send" data-licensed="${t?"true":"false"}" ${t?"":"disabled"}>
          ${r(e.labels.send)}
        </button>
      </div>
      <form class="zippio-zia-waitlist zippio-zia-waitlist--hidden" hidden>
        <label class="zippio-zia-waitlist__permission">
          <input type="checkbox" class="zippio-zia-waitlist__permission-input" required />
          <span>${r(e.labels.waitlistPermission)}</span>
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${r(e.labels.waitlistName)}</span>
          <input type="text" class="zippio-zia-waitlist__name" required autocomplete="name" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${r(e.labels.waitlistBusiness)}</span>
          <input type="text" class="zippio-zia-waitlist__business" required autocomplete="organization" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${r(e.labels.waitlistEmail)}</span>
          <input type="email" class="zippio-zia-waitlist__email" required autocomplete="email" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${r(e.labels.waitlistPhone)}</span>
          <input type="tel" class="zippio-zia-waitlist__phone" required autocomplete="tel" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${r(e.labels.waitlistWebsite)}</span>
          <input type="url" class="zippio-zia-waitlist__website" required />
        </label>
        <div class="zippio-zia-waitlist__buttons">
          <button type="button" class="zippio-zia-waitlist__cancel">${r(e.labels.waitlistCancel)}</button>
          <button type="submit" class="zippio-zia-waitlist__submit">${r(e.labels.waitlistSubmit)}</button>
        </div>
      </form>
      <form class="zippio-zia-quote zippio-zia-quote--hidden" hidden>
        <label class="zippio-zia-quote__field">
          <span>${r(e.labels.waitlistName)}</span>
          <input type="text" class="zippio-zia-quote__name" required autocomplete="name" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${r(e.labels.waitlistBusiness)}</span>
          <input type="text" class="zippio-zia-quote__business" required autocomplete="organization" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${r(e.labels.waitlistEmail)}</span>
          <input type="email" class="zippio-zia-quote__email" required autocomplete="email" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${r(e.labels.waitlistPhone)}</span>
          <input type="tel" class="zippio-zia-quote__phone" required autocomplete="tel" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${r(e.labels.quoteCurrentWebsite)}</span>
          <input type="url" class="zippio-zia-quote__website" required />
        </label>
        <div class="zippio-zia-quote__buttons">
          <button type="button" class="zippio-zia-quote__cancel">${r(e.labels.quoteCancel)}</button>
          <button type="submit" class="zippio-zia-quote__submit">${r(e.labels.quoteSubmit)}</button>
        </div>
      </form>
      <footer class="zippio-zia-actions">
        <button type="button" class="zippio-zia-actions__quote zippio-zia-actions__quote--hidden" hidden>${r(e.labels.websiteQuoteYes)}</button>
        <button type="button" class="zippio-zia-actions__register">${r(e.labels.registerInterest)}</button>
        <a class="zippio-zia-actions__install" href="${v(e.installUrl)}" target="_blank" rel="noopener noreferrer">${r(e.labels.install)}</a>
        <a class="zippio-zia-actions__support" href="${v(e.supportUrl)}">${r(e.labels.support)}</a>
      </footer>
    </section>
  `}function r(e){return e.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;")}function v(e){return r(e)}function X(e){if(e.hidden||e.closest(".zippio-zia-root")!==null)return!1;const t=window.getComputedStyle(e);return t.display==="none"||t.visibility==="hidden"?!1:typeof e.checkVisibility=="function"?e.checkVisibility():e.getClientRects().length>0||e.isConnected}function ee(e){var t;return((t=e.textContent)==null?void 0:t.replace(/\s+/g," ").trim())??""}function me(){const e=document.querySelector(".wrap.zippio-admin, .zippio-admin.wrap");if(!e)return"";const t=[];return e.querySelectorAll(".notice-error").forEach(i=>{if(!X(i))return;const s=ee(i);s!==""&&t.push(s)}),e.querySelectorAll('[id$="-status"]').forEach(i=>{if(!X(i)||i.style.color!=="red")return;const s=ee(i);s!==""&&t.push(s)}),t.join(`
`)}async function ze(e,t,i,s=null){var u,m;const a=new FormData;if(a.append("action",e.ajaxAction),a.append("nonce",e.nonce),a.append("message",t),a.append("history",JSON.stringify(i.slice(-12))),a.append("error_text",me()),s!==null){const z=Uint8Array.from(atob(s.data),E=>E.charCodeAt(0)),y=new Blob([z],{type:s.media_type}),f=s.media_type==="image/png"?"png":s.media_type==="image/webp"?"webp":"jpg";a.append("screenshot",y,`screenshot.${f}`)}const d=await fetch(e.ajaxUrl,{method:"POST",body:a,credentials:"same-origin"});let p;try{p=await d.json()}catch(z){throw z instanceof Error?new Error(e.labels.errorGeneric):new Error(e.labels.errorGeneric)}if(!d.ok||typeof p!="object"||p===null)throw new Error(e.labels.errorGeneric);const l=p;if(l.success&&((u=l.data)!=null&&u.reply))return l.data.reply;throw typeof((m=l.data)==null?void 0:m.message)=="string"&&l.data.message!==""?new Error(l.data.message):typeof l.message=="string"&&l.message!==""?new Error(l.message):new Error(e.labels.errorGeneric)}const he=5242880,_e=new Set(["image/jpeg","image/png","image/webp"]);function we(e){return _e.has(e)}async function ye(e){if(!we(e.type)||e.size<1||e.size>he)throw new Error("invalid");const t=await e.arrayBuffer(),i=new Uint8Array(t);let s="";for(let a=0;a<i.length;a+=1)s+=String.fromCharCode(i[a]??0);return{media_type:e.type,data:btoa(s)}}async function fe(e,t){const i=`${e.proxyBaseUrl}/website-quote`,s=await fetch(i,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify({visitor_id:e.visitorId,visitor_token:e.visitorToken,...t})}),a=await s.json();if(s.ok&&typeof a.message=="string"&&a.message!=="")return a.message;throw new Error(e.labels.errorGeneric)}async function Se(e,t){var d;const i=new FormData;i.append("action",e.waitlistAjaxAction),i.append("nonce",e.nonce),i.append("permission",t.permission?"1":"0"),i.append("name",t.name),i.append("business",t.business),i.append("email",t.email),i.append("phone",t.phone),i.append("website",t.website);const s=await fetch(e.ajaxUrl,{method:"POST",body:i,credentials:"same-origin"}),a=await s.json();if(s.ok&&a.success&&typeof((d=a.data)==null?void 0:d.message)=="string")return a.data.message;throw new Error(e.labels.errorGeneric)}async function qe(e,t){const i=`${e.proxyBaseUrl}/website-waitlist`,s=await fetch(i,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify({visitor_id:e.visitorId,visitor_token:e.visitorToken,permission:t.permission,name:t.name,business:t.business,email:t.email,phone:t.phone,website:t.website})}),a=await s.json();if(s.ok&&typeof a.message=="string"&&a.message!=="")return a.message;throw new Error(e.labels.errorGeneric)}const te="zippio_zia_after_setup_intro_v1";function ie(e){e instanceof DOMException&&e.name.length>0}function L(e){return e.mode==="website"||e.licensed}function ve(e){const t=document.createElement("div");return t.className="zippio-zia-root",t.innerHTML=be(e),ge(t,e),t}function ne(e,t=document.body){const i=ve(e);return t.append(i),i}function Ee(e){const t=e.querySelector(".zippio-zia-panel"),i=e.querySelector(".zippio-zia-launcher");!t||!i||(t.classList.remove("zippio-zia-panel--hidden"),t.hidden=!1,i.setAttribute("aria-expanded","true"))}function ge(e,t){const i=e.querySelector(".zippio-zia-launcher"),s=e.querySelector(".zippio-zia-panel"),a=e.querySelector(".zippio-zia-panel__close"),d=e.querySelector(".zippio-zia-transcript"),p=e.querySelector(".zippio-zia-composer__input"),l=e.querySelector(".zippio-zia-composer__send"),u=e.querySelector(".zippio-zia-composer__attach"),m=e.querySelector(".zippio-zia-composer__file"),z=e.querySelector(".zippio-zia-need-help"),y=e.querySelector(".zippio-zia-license-notice"),f=e.querySelector(".zippio-zia-waitlist"),E=e.querySelector(".zippio-zia-actions__register"),P=e.querySelector(".zippio-zia-waitlist__permission-input"),W=e.querySelector(".zippio-zia-waitlist__name"),O=e.querySelector(".zippio-zia-waitlist__business"),G=e.querySelector(".zippio-zia-waitlist__email"),N=e.querySelector(".zippio-zia-waitlist__phone"),B=e.querySelector(".zippio-zia-waitlist__website"),R=e.querySelector(".zippio-zia-waitlist__cancel"),k=e.querySelector(".zippio-zia-waitlist__submit"),M=e.querySelector(".zippio-zia-composer"),D=e.querySelector(".zippio-zia-actions"),g=e.querySelector(".zippio-zia-quote"),A=e.querySelector(".zippio-zia-actions__quote"),Z=e.querySelector(".zippio-zia-quote__name"),H=e.querySelector(".zippio-zia-quote__business"),Y=e.querySelector(".zippio-zia-quote__email"),F=e.querySelector(".zippio-zia-quote__phone"),V=e.querySelector(".zippio-zia-quote__website"),J=e.querySelector(".zippio-zia-quote__cancel"),C=e.querySelector(".zippio-zia-quote__submit");if(!i||!s||!a||!d||!p||!l||!u||!m||!z||!y||!f||!E||!P||!W||!O||!G||!N||!B||!R||!k||!M||!D||!g||!A||!Z||!H||!Y||!F||!V||!J||!C)return;const U=t.mode==="website"||t.licensed;U||(E.hidden=!0),t.mode==="website"&&(A.hidden=!1,A.classList.remove("zippio-zia-actions__quote--hidden"));const $=[];let b=!1,x=null;t.mode==="plugin"&&!t.licensed?(y.textContent=t.labels.licenseRequired,y.hidden=!1,y.classList.remove("zippio-zia-license-notice--hidden")):(y.hidden=!0,y.classList.add("zippio-zia-license-notice--hidden"));const S=n=>{s.classList.toggle("zippio-zia-panel--hidden",!n),s.hidden=!n,i.setAttribute("aria-expanded",n?"true":"false")},I=t.mode==="plugin"&&t.shellMode==="after_setup",K=()=>{i.hidden=!0,i.classList.add("zippio-zia-launcher--hidden"),z.hidden=!1,z.classList.remove("zippio-zia-need-help--hidden")};I?K():(()=>{i.hidden=!1,i.classList.remove("zippio-zia-launcher--hidden"),z.hidden=!0,z.classList.add("zippio-zia-need-help--hidden")})(),i.addEventListener("click",()=>{S(s.hidden)}),z.addEventListener("click",()=>{S(!0)}),a.addEventListener("click",()=>{S(!1),I&&K()});const h=(n,o)=>{const c=document.createElement("article");if(c.className=`zippio-zia-message zippio-zia-message--${n}`,n==="assistant"){const w=document.createElement("img");w.className="zippio-zia-message__photo",w.src=t.photoUrl,w.alt="",w.width=32,w.height=32,w.decoding="async",c.append(w)}const _=document.createElement("div");_.className="zippio-zia-message__body",_.textContent=o,c.append(_),d.append(c),d.scrollTop=d.scrollHeight},oe=n=>{if(I){try{if(window.localStorage.getItem(te)==="1")return}catch(o){ie(o);return}S(!0),h("assistant",n.afterSetupIntro.congratulations),h("assistant",n.afterSetupIntro.waitlist_mention);try{window.localStorage.setItem(te,"1")}catch(o){ie(o)}}};t.mode==="plugin"&&oe(t),u.addEventListener("click",()=>{!L(t)||b||m.click()}),m.addEventListener("change",()=>{var o;const n=((o=m.files)==null?void 0:o[0])??null;m.value="",n!==null&&(async()=>{try{x=await ye(n),u.setAttribute("data-attached","true"),u.title=t.labels.screenshotAttached}catch{x=null,u.removeAttribute("data-attached"),u.title="",h("assistant",t.labels.screenshotInvalid)}})()});const Q=async()=>{if(!L(t)||b)return;const n=p.value.trim(),o=x;if(n===""&&o===null)return;b=!0,l.disabled=!0,l.textContent=t.labels.sending,p.disabled=!0,u.disabled=!0;const c=n!==""?n:t.labels.screenshotAttached;h("user",o!==null&&n!==""?`${n} (${t.labels.screenshotAttached})`:c),$.push({role:"user",content:c}),p.value="",x=null,u.removeAttribute("data-attached"),u.title="";try{const _=t.mode==="website"?await ue(t,n,$.slice(0,-1),o):await ze(t,n,$.slice(0,-1),o);h("assistant",_),$.push({role:"assistant",content:_})}catch(_){const w=_ instanceof Error?_.message:t.labels.errorGeneric;h("assistant",w)}finally{b=!1,l.disabled=!1,l.textContent=t.labels.send,u.disabled=!L(t),p.disabled=!1,p.focus()}};l.addEventListener("click",()=>{Q()}),p.addEventListener("keydown",n=>{n.key==="Enter"&&!n.shiftKey&&(n.preventDefault(),Q())});const q=(n,o)=>{f.classList.toggle("zippio-zia-waitlist--hidden",!n),f.hidden=!n,g.classList.toggle("zippio-zia-quote--hidden",!o),g.hidden=!o;const c=n||o;M.hidden=c,D.hidden=c};E.addEventListener("click",()=>{!U||b||(S(!0),q(!0,!1))}),A.addEventListener("click",()=>{t.mode!=="website"||b||(S(!0),q(!1,!0))}),R.addEventListener("click",()=>{q(!1,!1)}),J.addEventListener("click",()=>{q(!1,!1)}),f.addEventListener("submit",n=>{n.preventDefault(),!(!U||b)&&(async()=>{b=!0,k.disabled=!0;try{const o={permission:P.checked,name:W.value.trim(),business:O.value.trim(),email:G.value.trim(),phone:N.value.trim(),website:B.value.trim()},c=t.mode==="website"?await qe(t,o):await Se(t,o);f.reset(),q(!1,!1),h("assistant",c)}catch(o){const c=o instanceof Error?o.message:t.labels.errorGeneric;h("assistant",c)}finally{b=!1,k.disabled=!1}})()}),g.addEventListener("submit",n=>{n.preventDefault(),!(t.mode!=="website"||b)&&(async()=>{b=!0,C.disabled=!0;try{const o={name:Z.value.trim(),business:H.value.trim(),email:Y.value.trim(),phone:F.value.trim(),website:V.value.trim()},c=await fe(t,o);g.reset(),q(!1,!1),h("assistant",c)}catch(o){const c=o instanceof Error?o.message:t.labels.errorGeneric;h("assistant",c)}finally{b=!1,C.disabled=!1}})()})}function Ae(e){document.querySelectorAll("[data-zippio-zia-open]").forEach(t=>{t.addEventListener("click",i=>{i.preventDefault(),Ee(e)})})}function $e(){var s,a;const e=window.zippioZia;if(!e||e.mode==="website")return;const t={...j,...e.labels??{}},i={mode:"plugin",photoUrl:ae,ajaxUrl:e.ajaxUrl??"",ajaxAction:e.ajaxAction??"",waitlistAjaxAction:e.waitlistAjaxAction??e.ajaxAction??"",nonce:e.nonce??"",licensed:e.licensed===!0,shellMode:e.shellMode==="after_setup"?"after_setup":"setup",afterSetupIntro:{congratulations:((s=e.afterSetupIntro)==null?void 0:s.congratulations)??"",waitlist_mention:((a=e.afterSetupIntro)==null?void 0:a.waitlist_mention)??""},installUrl:e.installUrl??"",supportUrl:e.supportUrl??"",labels:t};i.ajaxUrl===""||i.ajaxAction===""||ne(i)}async function xe(){const e=window.zippioZia;if(!(!e||e.mode!=="website"||!e.proxyBaseUrl))try{const t=await de(e.proxyBaseUrl,ae,e.labels??{});typeof e.installUrl=="string"&&e.installUrl!==""&&(t.installUrl=e.installUrl);const i=ne(t);Ae(i)}catch(t){return t instanceof Error,void 0}}function se(){const e=window.zippioZia;if(e){if(e.mode==="website"){xe();return}$e()}}document.readyState==="loading"?document.addEventListener("DOMContentLoaded",se):se();
