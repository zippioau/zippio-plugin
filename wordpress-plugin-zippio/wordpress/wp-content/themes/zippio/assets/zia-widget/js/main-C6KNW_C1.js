const pe=""+new URL("../assets/zia-BSodCoAP.webp",import.meta.url).href,L="zippio_zia_visitor_id",X="zippio_zia_visitor_token";function ee(e){return e instanceof DOMException}const P={launcher:"Chat with Zia",aiLabel:"Zia · AI",composerPlaceholder:"Type your message…",attachScreenshot:"Attach screenshot",screenshotAttached:"Screenshot attached",screenshotInvalid:"Use a JPEG, PNG, or WebP image up to 5 MB.",send:"Send",install:"Install",support:"Support",licenseRequired:"",sending:"Sending…",errorGeneric:"Something went wrong. Try again.",needHelp:"Need help?",registerInterest:"Register interest",waitlistPermission:"Yes, let me know when it launches",waitlistName:"Your name",waitlistBusiness:"Business name",waitlistEmail:"Email",waitlistPhone:"Phone",waitlistWebsite:"Website",waitlistSubmit:"Send my details",waitlistCancel:"Cancel",websiteQuoteYes:"Yes, quote my website",quoteCurrentWebsite:"Current website address",quoteSubmit:"Request quote",quoteCancel:"Cancel"};function ce(){try{const e=window.localStorage.getItem(L);if(e&&e.length>0)return e;const t=crypto.randomUUID();return window.localStorage.setItem(L,t),t}catch(e){return e instanceof DOMException,crypto.randomUUID()}}async function de(e){const t=ce();let i="";try{i=window.localStorage.getItem(X)??""}catch(c){if(!ee(c))throw c}const s=new URL(`${e.replace(/\/$/,"")}/website-config`);s.searchParams.set("visitor_id",t),i!==""&&s.searchParams.set("visitor_token",i);const a=await fetch(s.toString(),{method:"GET",headers:{Accept:"application/json"}});if(!a.ok)throw new Error(P.errorGeneric);const p=await a.json(),d=typeof p.visitor_id=="string"&&p.visitor_id!==""?p.visitor_id:t,r=typeof p.visitor_token=="string"?p.visitor_token:"";try{window.localStorage.setItem(L,d),r!==""&&window.localStorage.setItem(X,r)}catch(c){if(!ee(c))throw c}return{visitor_id:d,visitor_token:r,support_url:typeof p.support_url=="string"?p.support_url:"mailto:info@zippio.com.au",install_url:typeof p.install_url=="string"?p.install_url:"mailto:info@zippio.com.au"}}async function ue(e,t,i={}){const s=await de(e);return{mode:"website",photoUrl:t,proxyBaseUrl:e.replace(/\/$/,""),visitorId:s.visitor_id,visitorToken:s.visitor_token,licensed:!0,installUrl:s.install_url,supportUrl:s.support_url,labels:{...P,...i}}}async function me(e,t,i,s=null){const a=`${e.proxyBaseUrl}/website-chat`,p={visitor_id:e.visitorId,visitor_token:e.visitorToken,message:t,history:i};s!==null&&(p.screenshot=s);const d=await fetch(a,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify(p)}),r=await d.json();if(!d.ok){const b=typeof r.message=="string"?r.message:e.labels.errorGeneric;throw new Error(b)}const c=typeof r.reply=="string"?r.reply:"";if(c==="")throw new Error(e.labels.errorGeneric);return c}function be(e){const t=e.mode==="website"||e.licensed,i=t?" hidden":"",s=t?" zippio-zia-license-notice--hidden":"";return`
    <button type="button" class="zippio-zia-launcher" aria-expanded="false" aria-controls="zippio-zia-panel">
      ${l(e.labels.launcher)}
    </button>
    <button type="button" class="zippio-zia-need-help zippio-zia-need-help--hidden" hidden>
      ${l(e.labels.needHelp)}
    </button>
    <section id="zippio-zia-panel" class="zippio-zia-panel zippio-zia-panel--hidden" aria-label="Zia chat" hidden>
      <header class="zippio-zia-panel__header">
        <img class="zippio-zia-panel__photo" src="${v(e.photoUrl)}" alt="" width="40" height="40" decoding="async" />
        <div class="zippio-zia-panel__title">
          <span class="zippio-zia-panel__name">Zia</span>
          <span class="zippio-zia-panel__ai-label">${l(e.labels.aiLabel)}</span>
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
          ${l(e.labels.attachScreenshot)}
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
        <a class="zippio-zia-actions__install" href="${v(e.installUrl)}" target="_blank" rel="noopener noreferrer">${l(e.labels.install)}</a>
        <a class="zippio-zia-actions__support" href="${v(e.supportUrl)}">${l(e.labels.support)}</a>
      </footer>
    </section>
  `}function l(e){return e.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;")}function v(e){return l(e)}function te(e){if(e.hidden||e.closest(".zippio-zia-root")!==null)return!1;const t=window.getComputedStyle(e);return t.display==="none"||t.visibility==="hidden"?!1:typeof e.checkVisibility=="function"?e.checkVisibility():e.getClientRects().length>0||e.isConnected}function ie(e){var t;return((t=e.textContent)==null?void 0:t.replace(/\s+/g," ").trim())??""}function ze(){const e=document.querySelector(".wrap.zippio-admin, .zippio-admin.wrap");if(!e)return"";const t=[];return e.querySelectorAll(".notice-error").forEach(i=>{if(!te(i))return;const s=ie(i);s!==""&&t.push(s)}),e.querySelectorAll('[id$="-status"]').forEach(i=>{if(!te(i)||i.style.color!=="red")return;const s=ie(i);s!==""&&t.push(s)}),t.join(`
`)}async function he(e,t,i,s=null){var c,b;const a=new FormData;if(a.append("action",e.ajaxAction),a.append("nonce",e.nonce),a.append("message",t),a.append("history",JSON.stringify(i.slice(-12))),a.append("error_text",ze()),s!==null){const z=Uint8Array.from(atob(s.data),E=>E.charCodeAt(0)),y=new Blob([z],{type:s.media_type}),f=s.media_type==="image/png"?"png":s.media_type==="image/webp"?"webp":"jpg";a.append("screenshot",y,`screenshot.${f}`)}const p=await fetch(e.ajaxUrl,{method:"POST",body:a,credentials:"same-origin"});let d;try{d=await p.json()}catch(z){throw z instanceof Error?new Error(e.labels.errorGeneric):new Error(e.labels.errorGeneric)}if(!p.ok||typeof d!="object"||d===null)throw new Error(e.labels.errorGeneric);const r=d;if(r.success&&((c=r.data)!=null&&c.reply))return r.data.reply;throw typeof((b=r.data)==null?void 0:b.message)=="string"&&r.data.message!==""?new Error(r.data.message):typeof r.message=="string"&&r.message!==""?new Error(r.message):new Error(e.labels.errorGeneric)}const _e=5242880,we=new Set(["image/jpeg","image/png","image/webp"]);function ye(e){return we.has(e)}async function fe(e){if(!ye(e.type)||e.size<1||e.size>_e)throw new Error("invalid");const t=await e.arrayBuffer(),i=new Uint8Array(t);let s="";for(let a=0;a<i.length;a+=1)s+=String.fromCharCode(i[a]??0);return{media_type:e.type,data:btoa(s)}}async function Se(e,t){const i=`${e.proxyBaseUrl}/website-quote`,s=await fetch(i,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify({visitor_id:e.visitorId,visitor_token:e.visitorToken,...t})}),a=await s.json();if(s.ok&&typeof a.message=="string"&&a.message!=="")return a.message;throw new Error(e.labels.errorGeneric)}async function qe(e,t){var p;const i=new FormData;i.append("action",e.waitlistAjaxAction),i.append("nonce",e.nonce),i.append("permission",t.permission?"1":"0"),i.append("name",t.name),i.append("business",t.business),i.append("email",t.email),i.append("phone",t.phone),i.append("website",t.website);const s=await fetch(e.ajaxUrl,{method:"POST",body:i,credentials:"same-origin"}),a=await s.json();if(s.ok&&a.success&&typeof((p=a.data)==null?void 0:p.message)=="string")return a.data.message;throw new Error(e.labels.errorGeneric)}async function ve(e,t){const i=`${e.proxyBaseUrl}/website-waitlist`,s=await fetch(i,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify({visitor_id:e.visitorId,visitor_token:e.visitorToken,permission:t.permission,name:t.name,business:t.business,email:t.email,phone:t.phone,website:t.website})}),a=await s.json();if(s.ok&&typeof a.message=="string"&&a.message!=="")return a.message;throw new Error(e.labels.errorGeneric)}const se="zippio_zia_after_setup_intro_v1";function ae(e){e instanceof DOMException&&e.name.length>0}function T(e){return e.mode==="website"||e.licensed}function Ee(e){const t=document.createElement("div");return t.className="zippio-zia-root",t.innerHTML=be(e),Ae(t,e),t}function oe(e,t=document.body){const i=Ee(e);return t.append(i),i}function ge(e){const t=e.querySelector(".zippio-zia-panel"),i=e.querySelector(".zippio-zia-launcher");!t||!i||(t.classList.remove("zippio-zia-panel--hidden"),t.hidden=!1,i.setAttribute("aria-expanded","true"))}function Ae(e,t){const i=e.querySelector(".zippio-zia-launcher"),s=e.querySelector(".zippio-zia-panel"),a=e.querySelector(".zippio-zia-panel__close"),p=e.querySelector(".zippio-zia-transcript"),d=e.querySelector(".zippio-zia-composer__input"),r=e.querySelector(".zippio-zia-composer__send"),c=e.querySelector(".zippio-zia-composer__attach"),b=e.querySelector(".zippio-zia-composer__file"),z=e.querySelector(".zippio-zia-need-help"),y=e.querySelector(".zippio-zia-license-notice"),f=e.querySelector(".zippio-zia-waitlist"),E=e.querySelector(".zippio-zia-actions__register"),j=e.querySelector(".zippio-zia-waitlist__permission-input"),W=e.querySelector(".zippio-zia-waitlist__name"),O=e.querySelector(".zippio-zia-waitlist__business"),G=e.querySelector(".zippio-zia-waitlist__email"),N=e.querySelector(".zippio-zia-waitlist__phone"),R=e.querySelector(".zippio-zia-waitlist__website"),B=e.querySelector(".zippio-zia-waitlist__cancel"),k=e.querySelector(".zippio-zia-waitlist__submit"),M=e.querySelector(".zippio-zia-composer"),D=e.querySelector(".zippio-zia-actions"),g=e.querySelector(".zippio-zia-quote"),A=e.querySelector(".zippio-zia-actions__quote"),Z=e.querySelector(".zippio-zia-quote__name"),H=e.querySelector(".zippio-zia-quote__business"),Y=e.querySelector(".zippio-zia-quote__email"),F=e.querySelector(".zippio-zia-quote__phone"),V=e.querySelector(".zippio-zia-quote__website"),J=e.querySelector(".zippio-zia-quote__cancel"),U=e.querySelector(".zippio-zia-quote__submit");if(!i||!s||!a||!p||!d||!r||!c||!b||!z||!y||!f||!E||!j||!W||!O||!G||!N||!R||!B||!k||!M||!D||!g||!A||!Z||!H||!Y||!F||!V||!J||!U)return;const C=t.mode==="website"||t.licensed;C||(E.hidden=!0),t.mode==="website"&&(A.hidden=!1,A.classList.remove("zippio-zia-actions__quote--hidden"));const $=[];let m=!1,x=null;t.mode==="plugin"&&!t.licensed?(y.textContent=t.labels.licenseRequired,y.hidden=!1,y.classList.remove("zippio-zia-license-notice--hidden")):(y.hidden=!0,y.classList.add("zippio-zia-license-notice--hidden"));const S=n=>{s.classList.toggle("zippio-zia-panel--hidden",!n),s.hidden=!n,i.setAttribute("aria-expanded",n?"true":"false")},I=t.mode==="plugin"&&t.shellMode==="after_setup",K=()=>{i.hidden=!0,i.classList.add("zippio-zia-launcher--hidden"),z.hidden=!1,z.classList.remove("zippio-zia-need-help--hidden")};I?K():(()=>{i.hidden=!1,i.classList.remove("zippio-zia-launcher--hidden"),z.hidden=!0,z.classList.add("zippio-zia-need-help--hidden")})(),i.addEventListener("click",()=>{S(s.hidden)}),z.addEventListener("click",()=>{S(!0)}),a.addEventListener("click",()=>{S(!1),I&&K()});const h=(n,o)=>{const u=document.createElement("article");if(u.className=`zippio-zia-message zippio-zia-message--${n}`,n==="assistant"){const w=document.createElement("img");w.className="zippio-zia-message__photo",w.src=t.photoUrl,w.alt="",w.width=32,w.height=32,w.decoding="async",u.append(w)}const _=document.createElement("div");_.className="zippio-zia-message__body",_.textContent=o,u.append(_),p.append(u),p.scrollTop=p.scrollHeight},le=n=>{if(I){try{if(window.localStorage.getItem(se)==="1")return}catch(o){ae(o);return}S(!0),h("assistant",n.afterSetupIntro.congratulations),h("assistant",n.afterSetupIntro.waitlist_mention);try{window.localStorage.setItem(se,"1")}catch(o){ae(o)}}};t.mode==="plugin"&&le(t),c.addEventListener("click",()=>{!T(t)||m||b.click()}),b.addEventListener("change",()=>{var o;const n=((o=b.files)==null?void 0:o[0])??null;b.value="",n!==null&&(async()=>{try{x=await fe(n),c.setAttribute("data-attached","true"),c.title=t.labels.screenshotAttached}catch{x=null,c.removeAttribute("data-attached"),c.title="",h("assistant",t.labels.screenshotInvalid)}})()});const Q=async()=>{if(!T(t)||m)return;const n=d.value.trim(),o=x;if(n===""&&o===null)return;m=!0,r.disabled=!0,r.textContent=t.labels.sending,d.disabled=!0,c.disabled=!0;const u=n!==""?n:t.labels.screenshotAttached;h("user",o!==null&&n!==""?`${n} (${t.labels.screenshotAttached})`:u),$.push({role:"user",content:u}),d.value="",x=null,c.removeAttribute("data-attached"),c.title="";try{const _=t.mode==="website"?await me(t,n,$.slice(0,-1),o):await he(t,n,$.slice(0,-1),o);h("assistant",_),$.push({role:"assistant",content:_})}catch(_){const w=_ instanceof Error?_.message:t.labels.errorGeneric;h("assistant",w)}finally{m=!1,r.disabled=!1,r.textContent=t.labels.send,c.disabled=!T(t),d.disabled=!1,d.focus()}};r.addEventListener("click",()=>{Q()}),d.addEventListener("keydown",n=>{n.key==="Enter"&&!n.shiftKey&&(n.preventDefault(),Q())});const q=(n,o)=>{f.classList.toggle("zippio-zia-waitlist--hidden",!n),f.hidden=!n,g.classList.toggle("zippio-zia-quote--hidden",!o),g.hidden=!o;const u=n||o;M.hidden=u,D.hidden=u};E.addEventListener("click",()=>{!C||m||(S(!0),q(!0,!1))}),A.addEventListener("click",()=>{t.mode!=="website"||m||(S(!0),q(!1,!0))}),B.addEventListener("click",()=>{q(!1,!1)}),J.addEventListener("click",()=>{q(!1,!1)}),f.addEventListener("submit",n=>{n.preventDefault(),!(!C||m)&&(async()=>{m=!0,k.disabled=!0;try{const o={permission:j.checked,name:W.value.trim(),business:O.value.trim(),email:G.value.trim(),phone:N.value.trim(),website:R.value.trim()},u=t.mode==="website"?await ve(t,o):await qe(t,o);f.reset(),q(!1,!1),h("assistant",u)}catch(o){const u=o instanceof Error?o.message:t.labels.errorGeneric;h("assistant",u)}finally{m=!1,k.disabled=!1}})()}),g.addEventListener("submit",n=>{n.preventDefault(),!(t.mode!=="website"||m)&&(async()=>{m=!0,U.disabled=!0;try{const o={name:Z.value.trim(),business:H.value.trim(),email:Y.value.trim(),phone:F.value.trim(),website:V.value.trim()},u=await Se(t,o);g.reset(),q(!1,!1),h("assistant",u)}catch(o){const u=o instanceof Error?o.message:t.labels.errorGeneric;h("assistant",u)}finally{m=!1,U.disabled=!1}})()})}function re(e){const t=e==null?void 0:e.photoUrl;return typeof t=="string"&&t!==""?t:pe}function $e(e){document.querySelectorAll("[data-zippio-zia-open]").forEach(t=>{t.addEventListener("click",i=>{i.preventDefault(),ge(e)})})}function xe(){var s,a;const e=window.zippioZia;if(!e||e.mode==="website")return;const t={...P,...e.labels??{}},i={mode:"plugin",photoUrl:re(e),ajaxUrl:e.ajaxUrl??"",ajaxAction:e.ajaxAction??"",waitlistAjaxAction:e.waitlistAjaxAction??e.ajaxAction??"",nonce:e.nonce??"",licensed:e.licensed===!0,shellMode:e.shellMode==="after_setup"?"after_setup":"setup",afterSetupIntro:{congratulations:((s=e.afterSetupIntro)==null?void 0:s.congratulations)??"",waitlist_mention:((a=e.afterSetupIntro)==null?void 0:a.waitlist_mention)??""},installUrl:e.installUrl??"",supportUrl:e.supportUrl??"",labels:t};i.ajaxUrl===""||i.ajaxAction===""||oe(i)}async function ke(){const e=window.zippioZia;if(!(!e||e.mode!=="website"||!e.proxyBaseUrl))try{const t=await ue(e.proxyBaseUrl,re(e),e.labels??{});typeof e.installUrl=="string"&&e.installUrl!==""&&(t.installUrl=e.installUrl);const i=oe(t);$e(i)}catch(t){return t instanceof Error,void 0}}function ne(){const e=window.zippioZia;if(e){if(e.mode==="website"){ke();return}xe()}}document.readyState==="loading"?document.addEventListener("DOMContentLoaded",ne):ne();
