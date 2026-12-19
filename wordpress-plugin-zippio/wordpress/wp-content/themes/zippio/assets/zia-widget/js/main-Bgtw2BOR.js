const ie=""+new URL("../assets/jazzy-BSodCoAP.webp",import.meta.url).href,V="zippio_zia_visitor_id",W={launcher:"Chat with Zia",aiLabel:"Zia · AI",composerPlaceholder:"Type your message…",attachScreenshot:"Attach screenshot",screenshotAttached:"Screenshot attached",screenshotInvalid:"Use a JPEG, PNG, or WebP image up to 5 MB.",send:"Send",install:"Install",support:"Support",licenseRequired:"",sending:"Sending…",errorGeneric:"Something went wrong. Try again.",needHelp:"Need help?",registerInterest:"Register interest",waitlistPermission:"Yes, let me know when it launches",waitlistName:"Your name",waitlistBusiness:"Business name",waitlistEmail:"Email",waitlistPhone:"Phone",waitlistWebsite:"Website",waitlistSubmit:"Send my details",waitlistCancel:"Cancel",websiteQuoteYes:"Yes, quote my website",quoteCurrentWebsite:"Current website address",quoteSubmit:"Request quote",quoteCancel:"Cancel"};function ne(){try{const e=window.localStorage.getItem(V);if(e&&e.length>0)return e;const t=crypto.randomUUID();return window.localStorage.setItem(V,t),t}catch(e){return e instanceof DOMException,crypto.randomUUID()}}async function le(e){const t=`${e.replace(/\/$/,"")}/website-config`,i=await fetch(t,{method:"GET",headers:{Accept:"application/json"}});if(!i.ok)throw new Error(W.errorGeneric);const a=await i.json();return{support_url:typeof a.support_url=="string"?a.support_url:"mailto:info@zippio.com.au",install_url:typeof a.install_url=="string"?a.install_url:"mailto:info@zippio.com.au"}}async function oe(e,t,i={}){const a=await le(e);return{mode:"website",photoUrl:t,proxyBaseUrl:e.replace(/\/$/,""),visitorId:ne(),licensed:!0,installUrl:a.install_url,supportUrl:a.support_url,labels:{...W,...i}}}async function re(e,t,i,a=null){const n=`${e.proxyBaseUrl}/website-chat`,d={visitor_id:e.visitorId,message:t,history:i};a!==null&&(d.screenshot=a);const u=await fetch(n,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify(d)}),r=await u.json();if(!u.ok){const m=typeof r.message=="string"?r.message:e.labels.errorGeneric;throw new Error(m)}const c=typeof r.reply=="string"?r.reply:"";if(c==="")throw new Error(e.labels.errorGeneric);return c}function pe(e){const t=e.mode==="website"||e.licensed,i=t?" hidden":"",a=t?" zippio-zia-license-notice--hidden":"";return`
    <button type="button" class="zippio-zia-launcher" aria-expanded="false" aria-controls="zippio-zia-panel">
      ${o(e.labels.launcher)}
    </button>
    <button type="button" class="zippio-zia-need-help zippio-zia-need-help--hidden" hidden>
      ${o(e.labels.needHelp)}
    </button>
    <section id="zippio-zia-panel" class="zippio-zia-panel zippio-zia-panel--hidden" aria-label="Zia chat" hidden>
      <header class="zippio-zia-panel__header">
        <img class="zippio-zia-panel__photo" src="${E(e.photoUrl)}" alt="" width="40" height="40" decoding="async" />
        <div class="zippio-zia-panel__title">
          <span class="zippio-zia-panel__name">Zia</span>
          <span class="zippio-zia-panel__ai-label">${o(e.labels.aiLabel)}</span>
        </div>
        <button type="button" class="zippio-zia-panel__close" aria-label="Close chat">×</button>
      </header>
      <div class="zippio-zia-transcript" role="log" aria-live="polite"></div>
      <p class="zippio-zia-license-notice${a}"${i}></p>
      <div class="zippio-zia-composer">
        <input
          type="file"
          class="zippio-zia-composer__file"
          accept="image/jpeg,image/png,image/webp"
          hidden
        />
        <button type="button" class="zippio-zia-composer__attach" data-licensed="${t?"true":"false"}" ${t?"":"disabled"} aria-label="${E(e.labels.attachScreenshot)}">
          ${o(e.labels.attachScreenshot)}
        </button>
        <textarea
          class="zippio-zia-composer__input"
          rows="2"
          placeholder="${E(e.labels.composerPlaceholder)}"
          aria-label="${E(e.labels.composerPlaceholder)}"
          data-licensed="${t?"true":"false"}"
          ${t?"":"disabled"}
        ></textarea>
        <button type="button" class="zippio-zia-composer__send" data-licensed="${t?"true":"false"}" ${t?"":"disabled"}>
          ${o(e.labels.send)}
        </button>
      </div>
      <form class="zippio-zia-waitlist zippio-zia-waitlist--hidden" hidden>
        <label class="zippio-zia-waitlist__permission">
          <input type="checkbox" class="zippio-zia-waitlist__permission-input" required />
          <span>${o(e.labels.waitlistPermission)}</span>
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${o(e.labels.waitlistName)}</span>
          <input type="text" class="zippio-zia-waitlist__name" required autocomplete="name" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${o(e.labels.waitlistBusiness)}</span>
          <input type="text" class="zippio-zia-waitlist__business" required autocomplete="organization" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${o(e.labels.waitlistEmail)}</span>
          <input type="email" class="zippio-zia-waitlist__email" required autocomplete="email" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${o(e.labels.waitlistPhone)}</span>
          <input type="tel" class="zippio-zia-waitlist__phone" required autocomplete="tel" />
        </label>
        <label class="zippio-zia-waitlist__field">
          <span>${o(e.labels.waitlistWebsite)}</span>
          <input type="url" class="zippio-zia-waitlist__website" required />
        </label>
        <div class="zippio-zia-waitlist__buttons">
          <button type="button" class="zippio-zia-waitlist__cancel">${o(e.labels.waitlistCancel)}</button>
          <button type="submit" class="zippio-zia-waitlist__submit">${o(e.labels.waitlistSubmit)}</button>
        </div>
      </form>
      <form class="zippio-zia-quote zippio-zia-quote--hidden" hidden>
        <label class="zippio-zia-quote__field">
          <span>${o(e.labels.waitlistName)}</span>
          <input type="text" class="zippio-zia-quote__name" required autocomplete="name" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${o(e.labels.waitlistBusiness)}</span>
          <input type="text" class="zippio-zia-quote__business" required autocomplete="organization" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${o(e.labels.waitlistEmail)}</span>
          <input type="email" class="zippio-zia-quote__email" required autocomplete="email" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${o(e.labels.waitlistPhone)}</span>
          <input type="tel" class="zippio-zia-quote__phone" required autocomplete="tel" />
        </label>
        <label class="zippio-zia-quote__field">
          <span>${o(e.labels.quoteCurrentWebsite)}</span>
          <input type="url" class="zippio-zia-quote__website" required />
        </label>
        <div class="zippio-zia-quote__buttons">
          <button type="button" class="zippio-zia-quote__cancel">${o(e.labels.quoteCancel)}</button>
          <button type="submit" class="zippio-zia-quote__submit">${o(e.labels.quoteSubmit)}</button>
        </div>
      </form>
      <footer class="zippio-zia-actions">
        <button type="button" class="zippio-zia-actions__quote zippio-zia-actions__quote--hidden" hidden>${o(e.labels.websiteQuoteYes)}</button>
        <button type="button" class="zippio-zia-actions__register">${o(e.labels.registerInterest)}</button>
        <a class="zippio-zia-actions__install" href="${E(e.installUrl)}" target="_blank" rel="noopener noreferrer">${o(e.labels.install)}</a>
        <a class="zippio-zia-actions__support" href="${E(e.supportUrl)}">${o(e.labels.support)}</a>
      </footer>
    </section>
  `}function o(e){return e.replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;")}function E(e){return o(e)}async function ce(e,t,i,a=null){var c,m;const n=new FormData;if(n.append("action",e.ajaxAction),n.append("nonce",e.nonce),n.append("message",t),n.append("history",JSON.stringify(i.slice(-12))),a!==null){const z=Uint8Array.from(atob(a.data),g=>g.charCodeAt(0)),y=new Blob([z],{type:a.media_type}),f=a.media_type==="image/png"?"png":a.media_type==="image/webp"?"webp":"jpg";n.append("screenshot",y,`screenshot.${f}`)}const d=await fetch(e.ajaxUrl,{method:"POST",body:n,credentials:"same-origin"});let u;try{u=await d.json()}catch(z){throw z instanceof Error?new Error(e.labels.errorGeneric):new Error(e.labels.errorGeneric)}if(!d.ok||typeof u!="object"||u===null)throw new Error(e.labels.errorGeneric);const r=u;if(r.success&&((c=r.data)!=null&&c.reply))return r.data.reply;throw typeof((m=r.data)==null?void 0:m.message)=="string"&&r.data.message!==""?new Error(r.data.message):typeof r.message=="string"&&r.message!==""?new Error(r.message):new Error(e.labels.errorGeneric)}const ue=5242880,de=new Set(["image/jpeg","image/png","image/webp"]);function be(e){return de.has(e)}async function me(e){if(!be(e.type)||e.size<1||e.size>ue)throw new Error("invalid");const t=await e.arrayBuffer(),i=new Uint8Array(t);let a="";for(let n=0;n<i.length;n+=1)a+=String.fromCharCode(i[n]??0);return{media_type:e.type,data:btoa(a)}}async function ze(e,t){const i=`${e.proxyBaseUrl}/website-quote`,a=await fetch(i,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify(t)}),n=await a.json();if(a.ok&&typeof n.message=="string"&&n.message!=="")return n.message;throw new Error(e.labels.errorGeneric)}async function he(e,t){var d;const i=new FormData;i.append("action",e.waitlistAjaxAction),i.append("nonce",e.nonce),i.append("permission",t.permission?"1":"0"),i.append("name",t.name),i.append("business",t.business),i.append("email",t.email),i.append("phone",t.phone),i.append("website",t.website);const a=await fetch(e.ajaxUrl,{method:"POST",body:i,credentials:"same-origin"}),n=await a.json();if(a.ok&&n.success&&typeof((d=n.data)==null?void 0:d.message)=="string")return n.data.message;throw new Error(e.labels.errorGeneric)}async function we(e,t){const i=`${e.proxyBaseUrl}/website-waitlist`,a=await fetch(i,{method:"POST",headers:{Accept:"application/json","Content-Type":"application/json"},body:JSON.stringify({permission:t.permission,name:t.name,business:t.business,email:t.email,phone:t.phone,website:t.website})}),n=await a.json();if(a.ok&&typeof n.message=="string"&&n.message!=="")return n.message;throw new Error(e.labels.errorGeneric)}const X="zippio_zia_after_setup_intro_v1";function ee(e){e instanceof DOMException&&e.name.length>0}function I(e){return e.mode==="website"||e.licensed}function _e(e){const t=document.createElement("div");return t.className="zippio-zia-root",t.innerHTML=pe(e),fe(t,e),t}function ae(e,t=document.body){const i=_e(e);return t.append(i),i}function ye(e){const t=e.querySelector(".zippio-zia-panel"),i=e.querySelector(".zippio-zia-launcher");!t||!i||(t.classList.remove("zippio-zia-panel--hidden"),t.hidden=!1,i.setAttribute("aria-expanded","true"))}function fe(e,t){const i=e.querySelector(".zippio-zia-launcher"),a=e.querySelector(".zippio-zia-panel"),n=e.querySelector(".zippio-zia-panel__close"),d=e.querySelector(".zippio-zia-transcript"),u=e.querySelector(".zippio-zia-composer__input"),r=e.querySelector(".zippio-zia-composer__send"),c=e.querySelector(".zippio-zia-composer__attach"),m=e.querySelector(".zippio-zia-composer__file"),z=e.querySelector(".zippio-zia-need-help"),y=e.querySelector(".zippio-zia-license-notice"),f=e.querySelector(".zippio-zia-waitlist"),g=e.querySelector(".zippio-zia-actions__register"),k=e.querySelector(".zippio-zia-waitlist__permission-input"),T=e.querySelector(".zippio-zia-waitlist__name"),G=e.querySelector(".zippio-zia-waitlist__business"),B=e.querySelector(".zippio-zia-waitlist__email"),N=e.querySelector(".zippio-zia-waitlist__phone"),O=e.querySelector(".zippio-zia-waitlist__website"),M=e.querySelector(".zippio-zia-waitlist__cancel"),U=e.querySelector(".zippio-zia-waitlist__submit"),R=e.querySelector(".zippio-zia-composer"),D=e.querySelector(".zippio-zia-actions"),v=e.querySelector(".zippio-zia-quote"),$=e.querySelector(".zippio-zia-actions__quote"),Z=e.querySelector(".zippio-zia-quote__name"),H=e.querySelector(".zippio-zia-quote__business"),Y=e.querySelector(".zippio-zia-quote__email"),F=e.querySelector(".zippio-zia-quote__phone"),J=e.querySelector(".zippio-zia-quote__website"),K=e.querySelector(".zippio-zia-quote__cancel"),C=e.querySelector(".zippio-zia-quote__submit");if(!i||!a||!n||!d||!u||!r||!c||!m||!z||!y||!f||!g||!k||!T||!G||!B||!N||!O||!M||!U||!R||!D||!v||!$||!Z||!H||!Y||!F||!J||!K||!C)return;const L=t.mode==="website"||t.licensed;L||(g.hidden=!0),t.mode==="website"&&($.hidden=!1,$.classList.remove("zippio-zia-actions__quote--hidden"));const A=[];let b=!1,x=null;t.mode==="plugin"&&!t.licensed?(y.textContent=t.labels.licenseRequired,y.hidden=!1,y.classList.remove("zippio-zia-license-notice--hidden")):(y.hidden=!0,y.classList.add("zippio-zia-license-notice--hidden"));const q=s=>{a.classList.toggle("zippio-zia-panel--hidden",!s),a.hidden=!s,i.setAttribute("aria-expanded",s?"true":"false")},j=t.mode==="plugin"&&t.shellMode==="after_setup",P=()=>{i.hidden=!0,i.classList.add("zippio-zia-launcher--hidden"),z.hidden=!1,z.classList.remove("zippio-zia-need-help--hidden")};j?P():(()=>{i.hidden=!1,i.classList.remove("zippio-zia-launcher--hidden"),z.hidden=!0,z.classList.add("zippio-zia-need-help--hidden")})(),i.addEventListener("click",()=>{q(a.hidden)}),z.addEventListener("click",()=>{q(!0)}),n.addEventListener("click",()=>{q(!1),j&&P()});const h=(s,l)=>{const p=document.createElement("article");if(p.className=`zippio-zia-message zippio-zia-message--${s}`,s==="assistant"){const _=document.createElement("img");_.className="zippio-zia-message__photo",_.src=t.photoUrl,_.alt="",_.width=32,_.height=32,_.decoding="async",p.append(_)}const w=document.createElement("div");w.className="zippio-zia-message__body",w.textContent=l,p.append(w),d.append(p),d.scrollTop=d.scrollHeight},se=s=>{if(j){try{if(window.localStorage.getItem(X)==="1")return}catch(l){ee(l);return}q(!0),h("assistant",s.afterSetupIntro.congratulations),h("assistant",s.afterSetupIntro.waitlist_mention);try{window.localStorage.setItem(X,"1")}catch(l){ee(l)}window.setTimeout(()=>{q(!1),P()},100)}};t.mode==="plugin"&&se(t),c.addEventListener("click",()=>{!I(t)||b||m.click()}),m.addEventListener("change",()=>{var l;const s=((l=m.files)==null?void 0:l[0])??null;m.value="",s!==null&&(async()=>{try{x=await me(s),c.setAttribute("data-attached","true"),c.title=t.labels.screenshotAttached}catch{x=null,c.removeAttribute("data-attached"),c.title="",h("assistant",t.labels.screenshotInvalid)}})()});const Q=async()=>{if(!I(t)||b)return;const s=u.value.trim(),l=x;if(s===""&&l===null)return;b=!0,r.disabled=!0,r.textContent=t.labels.sending,u.disabled=!0,c.disabled=!0;const p=s!==""?s:t.labels.screenshotAttached;h("user",l!==null&&s!==""?`${s} (${t.labels.screenshotAttached})`:p),A.push({role:"user",content:p}),u.value="",x=null,c.removeAttribute("data-attached"),c.title="";try{const w=t.mode==="website"?await re(t,s,A.slice(0,-1),l):await ce(t,s,A.slice(0,-1),l);h("assistant",w),A.push({role:"assistant",content:w})}catch(w){const _=w instanceof Error?w.message:t.labels.errorGeneric;h("assistant",_)}finally{b=!1,r.disabled=!1,r.textContent=t.labels.send,c.disabled=!I(t),u.disabled=!1,u.focus()}};r.addEventListener("click",()=>{Q()}),u.addEventListener("keydown",s=>{s.key==="Enter"&&!s.shiftKey&&(s.preventDefault(),Q())});const S=(s,l)=>{f.classList.toggle("zippio-zia-waitlist--hidden",!s),f.hidden=!s,v.classList.toggle("zippio-zia-quote--hidden",!l),v.hidden=!l;const p=s||l;R.hidden=p,D.hidden=p};g.addEventListener("click",()=>{!L||b||(q(!0),S(!0,!1))}),$.addEventListener("click",()=>{t.mode!=="website"||b||(q(!0),S(!1,!0))}),M.addEventListener("click",()=>{S(!1,!1)}),K.addEventListener("click",()=>{S(!1,!1)}),f.addEventListener("submit",s=>{s.preventDefault(),!(!L||b)&&(async()=>{b=!0,U.disabled=!0;try{const l={permission:k.checked,name:T.value.trim(),business:G.value.trim(),email:B.value.trim(),phone:N.value.trim(),website:O.value.trim()},p=t.mode==="website"?await we(t,l):await he(t,l);f.reset(),S(!1,!1),h("assistant",p)}catch(l){const p=l instanceof Error?l.message:t.labels.errorGeneric;h("assistant",p)}finally{b=!1,U.disabled=!1}})()}),v.addEventListener("submit",s=>{s.preventDefault(),!(t.mode!=="website"||b)&&(async()=>{b=!0,C.disabled=!0;try{const l={name:Z.value.trim(),business:H.value.trim(),email:Y.value.trim(),phone:F.value.trim(),website:J.value.trim()},p=await ze(t,l);v.reset(),S(!1,!1),h("assistant",p)}catch(l){const p=l instanceof Error?l.message:t.labels.errorGeneric;h("assistant",p)}finally{b=!1,C.disabled=!1}})()})}function qe(e){document.querySelectorAll("[data-zippio-zia-open]").forEach(t=>{t.addEventListener("click",i=>{i.preventDefault(),ye(e)})})}function Se(){var a,n;const e=window.zippioZia;if(!e||e.mode==="website")return;const t={...W,...e.labels??{}},i={mode:"plugin",photoUrl:ie,ajaxUrl:e.ajaxUrl??"",ajaxAction:e.ajaxAction??"",waitlistAjaxAction:e.waitlistAjaxAction??e.ajaxAction??"",nonce:e.nonce??"",licensed:e.licensed===!0,shellMode:e.shellMode==="after_setup"?"after_setup":"setup",afterSetupIntro:{congratulations:((a=e.afterSetupIntro)==null?void 0:a.congratulations)??"",waitlist_mention:((n=e.afterSetupIntro)==null?void 0:n.waitlist_mention)??""},installUrl:e.installUrl??"",supportUrl:e.supportUrl??"",labels:t};i.ajaxUrl===""||i.ajaxAction===""||ae(i)}async function Ee(){const e=window.zippioZia;if(!(!e||e.mode!=="website"||!e.proxyBaseUrl))try{const t=await oe(e.proxyBaseUrl,ie,e.labels??{});typeof e.installUrl=="string"&&e.installUrl!==""&&(t.installUrl=e.installUrl);const i=ae(t);qe(i)}catch(t){return t instanceof Error,void 0}}function te(){const e=window.zippioZia;if(e){if(e.mode==="website"){Ee();return}Se()}}document.readyState==="loading"?document.addEventListener("DOMContentLoaded",te):te();
