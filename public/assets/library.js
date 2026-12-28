(()=>{
'use strict';
const $=s=>document.querySelector(s), search=$('#find-tool');
if(search){
 const filter=()=>{
  let n=0;
  for(const group of document.querySelectorAll('.editorial-group')){
   let hits=0;
   for(const card of group.querySelectorAll('.editorial-card')){
    card.hidden=!!($('#category').value && $('#category').value!==group.querySelector('h2').textContent)||!search.value.toLowerCase().trim().split(/\s+/).every(w=>card.textContent.toLowerCase().includes(w));
    if(!card.hidden)hits++;
   }
   group.hidden=!hits;n+=hits;
  }
  $('#matches').textContent=n?n+' tool'+(n===1?'':'s'):'No matches. Try another word or category.';
 };
 search.oninput=$('#category').onchange=filter;filter();return;
}
const form=$('#utility');
if(!form)return;
const id=Number(form.dataset.tool), fields=[...form.querySelectorAll('[data-field]')], out=$('#answer'), box=$('#results'), status=$('#notice');
const check=(ok,msg='Check your input and try again.')=>{if(!ok)throw Error(msg)};
const lines=a=>a.join('\n'), tokens=s=>s.trim().split(/[\s,;]+/).filter(Boolean);
const uniq=a=>[...new Map(a.map(x=>[x.toLowerCase(),x])).values()];
function number(x){check(/^\d+$/.test(x)&&Number.isSafeInteger(+x),'Use whole numbers of zero or more.');return +x}
function csv(s,column){
 let rows=[],row=[],v='',quoted=false;
 for(let i=0;i<s.length;i++){
  const c=s[i];
  if(c==='"'){
   if(quoted&&s[i+1]==='"'){v+='"';i++}
   else quoted=!quoted;
  }else if(!quoted&&',\n'.includes(c)){
   row.push(v.trim());v='';
   if(c==='\n'){rows.push(row);row=[]}
  }else v+=c;
 }
 check(!quoted,'Close the quoted field in your CSV.');
 row.push(v.trim());rows.push(row);
 const h=rows.shift(), k=/^\d+$/.test(column)?+column-1:h.findIndex(x=>x.toLowerCase()===column.toLowerCase());
 check(k>=0&&k<h.length,'Choose a header or a column number starting at 1. Found '+h.join(', '));
 return lines(rows.map(r=>r[k]).filter(Boolean))
}
function lists(a,b){
 const arr=tokens(a), domains=()=>arr.map(x=>{check(/^[^@]+@[^@]+$/.test(x),'Use bare addresses with one @ per entry.');return x.split('@')[1].toLowerCase()});
 check(arr.length,'Paste some entries first.');
 switch(id){
 case 1:return lines(a.match(/[\w.!#$%&'*+/=?^_`{|}~-]+@(?:[a-z0-9-]+\.)+[a-z]{2,63}\b/gi)||[]);
 case 2:return arr.join({'Line breaks':'\n',Comma:', ',Semicolon:'; ',Space:' '}[b]);
 case 3:case 4:{
  const right=tokens(b), l=new Set(arr.map(x=>x.toLowerCase())),r=new Set(right.map(x=>x.toLowerCase()));
  check(r.size,'Enter a second list.');
  const left=arr.filter(x=>!r.has(x.toLowerCase()));
  if(id===4)return lines(left);
  return lines(['Shared',...uniq(arr.filter(x=>r.has(x.toLowerCase()))),'\nFirst only',...uniq(left),'\nSecond only',...uniq(right.filter(x=>!l.has(x.toLowerCase())))])
 }
 case 5:{
  const counts=new Map();for(const d of domains())counts.set(d,(counts.get(d)||0)+1);
  return lines([...counts].sort((x,y)=>y[1]-x[1]).map(([d,n])=>d+'  '+n+'  '+(100*n/arr.length).toFixed(2)+'%'))
 }
 case 6:{let size=number(b);check(size,'Use a batch size of at least one.');return lines(arr.map((x,i)=>i%size?x:'\nBatch '+(1+i/size)+'\n'+x)).trim()}
 case 7:return lines(arr.concat(tokens(b)));
 case 8:{
  let n=number(b)||arr.length;check(n<=arr.length,'The sample exceeds the list size.');
  for(let i=arr.length-1;i>0;i--){let j=Math.floor(Math.random()*(i+1));[arr[i],arr[j]]=[arr[j],arr[i]]}
  return lines(arr.slice(0,n))
 }
 case 9:{let n=uniq(arr).length;return lines(['Entries '+arr.length,'Unique '+n,'Duplicates '+(arr.length-n),'Blank lines '+a.split('\n').filter(x=>!x.trim()).length])}
 case 10:return lines(a.split('\n').map(x=>x.replace(/[\s\u200b-\u200f\u2060\ufeff]/g,'')).filter(Boolean));
 case 11:return lines([...new Set(domains())].sort());
 case 12:domains();return lines(arr.map(x=>x.split('@')[0]));
 case 13:{const ds=b==='Domain'?domains():null;return lines(arr.map((v,i)=>[ds?ds[i]:'',v]).sort(([d,x],[e,y])=>d.localeCompare(e)||x.localeCompare(y)).map(x=>x[1]))}
 case 14:return csv(a,b);
 case 15:return ['email',...arr.map(x=>'"'+(/^[=+\-@]/.test(x)?"'":'')+x.replaceAll('"','""')+'"')].join('\r\n')
 }
}
function domain(x,spfName=false){
 if(spfName && x.length<=253 && /^(?:[a-z0-9_][a-z0-9_-]{0,62}\.)+[a-z]{2,63}$/i.test(x))return x.toLowerCase();
 check(/^[\p{L}\p{N}\p{M}.-]+$/u.test(x)&&x.includes('.'),'Enter a domain without a URL or path.');
 const d=new URL('https://'+x).hostname;
 check(d.length<=253&&d.split('.').every(p=>/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/.test(p))&&!/^\d+$/.test(d.split('.').pop()),'Check the domain spelling.');
 return d
}
// Decode a browser-validated ASCII label with the RFC 3492 bias adaptation.
function unicode(label){
 if(!label.startsWith('xn--'))return label;
 let s=label.slice(4),p=s.lastIndexOf('-')+1,r=[...s.slice(0,Math.max(0,p-1))],n=128,i=0,bias=72;
 while(p<s.length){
  let old=i,w=1;
  for(let k=36;;k+=36){
   check(p<s.length);let c=s.charCodeAt(p++),digit=c<58?c-22:c-97,t=Math.min(26,Math.max(1,k-bias));
   i+=digit*w;if(digit<t)break;w*=36-t
  }
  let m=r.length+1,d=Math.floor((i-old)/(old?2:700)),k=0;d+=Math.floor(d/m);
  while(d>455){d=Math.floor(d/35);k+=36}
  bias=k+Math.floor(36*d/(d+38));n+=Math.floor(i/m);i%=m;r.splice(i++,0,String.fromCodePoint(n))
 }
 return r.join('')
}
function tags(s){
 const t=new Map();
 for(const part of s.split(';').map(x=>x.trim()).filter(Boolean)){
  const k=part.indexOf('='),key=part.slice(0,k).trim().toLowerCase();
  check(k>0&&!t.has(key),'Check for missing equals signs or repeated tags.');t.set(key,part.slice(k+1).trim())
 }
 return t
}
function email(x){check(/^[a-z0-9._%+-]+@[^@\s]+$/i.test(x),'Use a simple email address.');domain(x.split('@')[1]);return x}
function ip(x){
 if(x.includes(':')){check(/^[a-f0-9:]+$/i.test(x)&&new URL('https://['+x+']/').hostname,'Check the IPv6 address.');return 'ip6:'+x}
 check(x.split('.').length===4&&x.split('.').every(p=>/^(0|[1-9]\d{0,2})$/.test(p)&&+p<=255),'Check the IPv4 address.');return 'ip4:'+x
}
function spf(s){let parts=s.toLowerCase().split(/\s+/);check(parts.shift()==='v=spf1'&&parts.length,'Start each policy with v=spf1.');return parts}
function auth(a,b,c,d){
 switch(id){
 case 16:{let terms=[...tokens(a).map(x=>'include:'+domain(x,true)),...tokens(b).map(ip)];if(c==='Include')terms.push('mx');check(terms.length,'Choose an approved source.');return ['v=spf1',...new Set(terms),d].join(' ')}
 case 18:{
  const x=spf(a),y=spf(b),end=x.pop();
  check(end===y.pop()&&/^[~?-]all$/.test(end),'Use the same explicit non-pass default on both policies.');
  const all=[...new Set([...x,...y])];
  for(const t of all){
   if(t.startsWith('include:'))domain(t.slice(8),true);
   else if(/^ip[46]:/.test(t))check(ip(t.slice(4))===t);
   else check(['a','mx'].includes(t),'Merge only simple a, mx, include and single IP sources. Review complex policies manually.')
  }
  return ['v=spf1',...all,end].join(' ')
 }
 case 19:return lines(spf(a).map(t=>{
  let key=t.replace(/^[+?~-]/,'').split(/[:=/]/)[0],desc=({a:'host addresses',mx:'mail exchangers',include:'senders passing another policy',ip4:'IPv4 range',ip6:'IPv6 range',ptr:'reverse hostname (discouraged)',exists:'matching DNS name',all:'all remaining senders',redirect:'use another policy if unmatched',exp:'failure explanation'})[key]||'unrecognized term';
  return t+' — '+(t.includes('=')?'':({'-':'Fail','~':'Soft fail','?':'Neutral'}[t[0]]||'Pass')+' for ')+desc
 }));
 case 20:return 'v=DMARC1; p='+a+'; adkim='+c[0].toLowerCase()+'; aspf='+d[0].toLowerCase()+(b?'; rua=mailto:'+email(b):'');
 case 21:{
  const t=tags(a);check(t.get('v')==='DMARC1'&&['none','quarantine','reject'].includes(t.get('p')),'Use v=DMARC1 and a valid p policy.');
  return lines([...t].map(([k,v])=>k+' — '+({v:'Version',p:'Policy for failed messages',sp:'Subdomain policy',rua:'Aggregate reports',ruf:'Failure reports',pct:'Percentage',ri:'Report interval in seconds',fo:'Failure reporting options',adkim:'DKIM alignment',aspf:'SPF alignment',rf:'Report format'})[k]?.toString()+' · '+({s:'strict',r:'relaxed',none:'monitor only'}[v]||v))).replaceAll('undefined ·','Other tag ·')
 }
 case 22:{
  // Read only the plain fields needed for an aggregate report. Never build a DOM from a report.
  const stack=[],rows=[];
  let row=null;
  const xml=a;
  const error='Choose a plain DMARC aggregate XML report without declarations or extensions.';
  check(xml.length<5000000,error);
  for(const [part] of xml.matchAll(/<\?xml\s[^?]*\?>|<!--[\s\S]*?-->|<[^<>]*>|[^<]+|</g)){
   if(part.startsWith('<!--')||part.startsWith('<?xml '))continue;
   if(!part.startsWith('<')){
    const field=stack.at(-1);
    if(row && ['count','source_ip','dkim','spf','disposition'].includes(field)){
     if(['dkim','spf','disposition'].includes(field) && stack.at(-2)!=='policy_evaluated')continue;
     row[field]=part.trim();
    }
    continue;
   }
   const tag=part.match(/^<(\/?)([\w:.-]+)(?:\s[^<>]*)?>$/);
   check(tag && stack.length<80,error);
   const name=tag[2];
   if(tag[1]){
    check(name===stack.pop(),error);
    if(name==='row' && row){rows.push(row);row=null}
   }else if(!part.endsWith('/>')){
    stack.push(name);
    if(stack.join('/')==='feedback/record/row')row=Object.create(null);
   }
  }
  check(rows.length && !stack.length,error);
  let total=0,pass=0;
  const result=rows.map(row=>{
   const get=k=>row[k]||'unknown',n=number(get('count')),dk=get('dkim'),sp=get('spf');
   total+=n;if([dk,sp].includes('pass'))pass+=n;
   return [get('source_ip'),n+' messages','DKIM '+dk,'SPF '+sp,get('disposition')].join(' · ')
  });
  return lines([total+' messages · '+pass+' with at least one aligned pass',...result])
 }
 case 23:return keyInfo(a);
 case 24:return lines(headers(a).filter(([k])=>k==='dkim-signature').map(([,v])=>{const t=tags(v);check(t.get('s')&&t.get('d'),'Missing selector or domain.');return t.get('s')+' · '+t.get('d')+'\n'+t.get('s')+'._domainkey.'+t.get('d')}));
 case 26:{
  const url=x=>{let u=new URL(x);check(u.protocol==='https:'&&!u.username&&!u.password&&!x.includes(';'),'Use a public HTTPS URL without credentials or semicolons.');return u.href};
  return 'v=BIMI1; l='+url(a)+(b?'; a='+url(b):'')
 }
 case 30:{const ascii=domain(a);return 'Unicode  '+ascii.split('.').map(unicode).join('.')+'\nASCII  '+ascii}
 }
}
async function keyInfo(a){
 const t=tags(a.replace(/["\r\n]/g,'')),kind=t.get('k')||'rsa';
 check(t.has('p')&&!/private key/i.test(a),'Paste a public p= value only.');
 if(!t.get('p'))return 'Empty public key · revoked';
 const bytes=Uint8Array.from(atob(t.get('p').replace(/\s/g,'')),x=>x.charCodeAt(0));
 let bits;
 if(kind==='ed25519'){check(bytes.length===32,'Expected 32 bytes for Ed25519.');bits=256}
 else{check(kind==='rsa','Unsupported key type.');bits=(await crypto.subtle.importKey('spki',bytes,{name:'RSASSA-PKCS1-v1_5',hash:'SHA-256'},false,['verify'])).algorithm.modulusLength}
 return lines([kind.toUpperCase()+' · '+bits+' bits','Hashes '+(t.get('h')||'unspecified'),'Flags '+(t.get('t')||'none'),'Services '+(t.get('s')||'all')])
}

function headers(s){
 return s.split(/\n\s*\n/)[0].replace(/\n[ \t]+/g,' ').split('\n').map(x=>x.match(/^([\w-]+):\s*(.*)$/)).filter(Boolean).map(m=>[m[1].toLowerCase(),m[2]])
}
const codes={
 211:'System status',214:'Help response',220:'Service ready',221:'Closing connection',235:'Authentication successful',250:'Requested action completed',251:'Forwarding',252:'Cannot confirm user, will attempt delivery',334:'Authentication challenge',354:'Ready for message content',
 421:'Service unavailable',450:'Mailbox temporarily unavailable',451:'Local processing error',452:'Insufficient storage or too many recipients',454:'Temporary authentication or TLS issue',455:'Unable to process parameters',
 500:'Unrecognized command',501:'Invalid parameters',502:'Command unavailable',503:'Incorrect command order',504:'Unsupported parameter',521:'Host does not accept mail',530:'Authentication required',535:'Authentication failed',538:'Encryption required',550:'Mailbox unavailable or policy refusal',551:'Recipient not local',552:'Storage or message limit exceeded',553:'Invalid mailbox name',554:'Transaction failed',555:'Unsupported parameters',
 '1.0':'Address issue','1.1':'Unknown destination mailbox. Confirm the address with the recipient.','1.2':'Destination domain issue','1.3':'Invalid address syntax','1.6':'Mailbox moved','1.7':'Sender address syntax','1.8':'Sender domain issue','2.1':'Mailbox disabled','2.2':'Mailbox full','2.3':'Message too large for mailbox','3.4':'Message too large','4.1':'No answer from host','4.4':'Routing failure','4.7':'Delivery time expired','5.1':'Invalid command','6.0':'Content problem','7.0':'Security policy','7.1':'Delivery not authorized. Review the recipient policy.','7.8':'Authentication credentials rejected','7.26':'Authentication checks failed. Review SPF, DKIM and DMARC.'
};
function explain(code){
 const dotted=code.includes('.'),cls=code[0],desc=dotted?(codes[code.slice(2)]||['Other status','Address issue','Mailbox issue','Mail system issue','Routing issue','Protocol issue','Content issue','Policy issue'][+code.split('.')[1]]):codes[code];
 return code+' — '+(desc||'Provider-specific response')+'\n'+({2:'Success. Check later notices for final delivery.',3:'More information needed.',4:'Temporary failure. Allow queued retries and investigate if it persists.',5:'Permanent failure. Resolve the stated problem before retrying.'})[cls]
}
function delivery(a){
 if(id===32){
  const match=[...new Set(a.match(/\b[245]\.\d{1,3}\.\d{1,3}\b(?!\.\d)|(?<![\d.])(?:[45]\d\d)(?![\d.])/g)||[])].filter(x=>x.includes('.')||codes[x]);
  if(match.length)return lines(match.map(explain));
  for(const [p,s] of [[/mailbox full|quota exceeded/i,'Mailbox full. Ask the recipient to clear space.'],[/user unknown|unknown recipient|no such user/i,'Unknown recipient. Confirm the address before retrying.'],[/blocked|spam|policy/i,'Policy rejection. Review authentication and recipient consent.']])if(p.test(a))return s;
  return 'No recognized status. Look for Diagnostic-Code or Status in the original notice.'
 }
 if(id===33||id===34){check((id===33?/^[2345]\d\d$/:/^[245]\.\d{1,3}\.\d{1,3}$/).test(a),'Enter only the requested code.');return explain(a)}
 const h=headers(a),get=k=>h.filter(([name])=>name===k).map(x=>x[1]);
 const sender=['from','return-path','reply-to'].map(k=>k+' · '+(get(k).join(', ')||'not supplied'));
 const from=get('from')[0]?.match(/@([^>\s,]+)/)?.[1]?.toLowerCase();
 for(const k of ['return-path','reply-to']){
  const d=get(k)[0]?.match(/@([^>\s,]+)/)?.[1]?.toLowerCase();
  if(d&&from)sender.push(k+' domain '+(from===d?'matches':'differs from')+' From')
 }
 const results=get('authentication-results').flatMap(x=>[x.split(';')[0],...(x.match(/\b(?:spf|dkim|dmarc)\s*=\s*[\w-]+/gi)||[])]);
 let last;
 const hops=get('received').reverse().map((x,i)=>{
  const now=Date.parse(x.split(';').pop()),diff=(now-last)/1000;last=now;
  return 'Hop '+(i+1)+' · '+(isNaN(now)?'unknown date':new Date(now).toUTCString())+(isNaN(diff)?'':' · '+diff+' seconds')+'\n'+x
 });
 if(id===35){check(hops.length>=2,'Include at least two Received headers.');return lines(hops)}
 if(id===36)return lines(results);
 if(id===37){check(h.some(([k])=>['from','return-path','reply-to'].includes(k)),'Paste the original sender headers.');return lines(sender)}
 check(h.length,'Paste raw message headers.');
 return lines([...sender,'\nAuthentication',...(results.length?results:['No Authentication-Results header']),'\nDelivery',...(hops.length?hops:['No Received headers'])])
}
function metrics(...values){
 let [n,m,x,y,z]=values.map(number);
 const rate=(v,total)=>{check(v<=total,'A count exceeds its total.');return total?(v/total*100).toFixed(4).replace(/\.?0+$/,'')+'%':'Unavailable'};
 check(n,'Enter a positive total.');
 if(id<40)return (id===38?'Bounce rate ':'Complaint rate ')+rate(m,n);
 check(m<=n,'Bounces exceed attempts.');
 let d=n-m;return lines(['Delivered '+d+' · '+rate(d,n),'Clicks '+rate(x,d),'Unsubscribes '+rate(y,d),'Conversions '+rate(z,d)])
}
function compose(a,b,c,d,e){
 switch(id){
 case 41:{
  const n=[...a].length,letters=a.match(/[a-z]/gi)||[],caps=letters.filter(x=>x===x.toUpperCase()).length;
  return lines([n+' characters · '+tokens(a).length+' words',n>50?'Move important words toward the start to reduce truncation.':'Compact length.',letters.length>4&&caps/letters.length>.7?'Consider using sentence case.':'No excessive capitals detected.',/[!?]{2,}/.test(a)?'Reduce repeated punctuation.':'No repeated exclamation or question marks.',/\b(urgent|act now|last chance)\b/i.test(a)?'Check that the urgency is accurate.':''])
 }
 case 42:{
  for(const width of [320,640]){
   const el=document.createElement('div');el.className='inbox';el.style.width=width+'px';
   for(const v of [width===320?'Phone · 320 px':'Desktop · 640 px',a,b,c]){const p=document.createElement('div');p.textContent=v;el.append(p)}
   $('#preview').append(el)
  }
  return lines([a,b,c])
 }
 case 43:{
  // Convert to plain text without instantiating elements, fetching resources or evaluating markup.
  check(a.length<2000000,'Choose a smaller HTML fragment.');
  const output=[],skip=[],links=[];
  const attribute=(tag,key)=>{
   const match=tag.match(new RegExp('\\s'+key+'\\s*=\\s*(?:"([^"]*)"|\\x27([^\\x27]*)\\x27|([^\\s>]+))','i'));
   return match?(match[1]??match[2]??match[3]):'';
  };
  for(const [part] of a.matchAll(/<!--[\s\S]*?-->|<[^<>]*>|[^<]+|</g)){
   const tag=part.match(/^<\s*(\/?)\s*([a-z0-9]+)/i);
   if(!tag){if(!skip.length&&!part.startsWith('<!'))output.push(part);continue}
   const name=tag[2].toLowerCase();
   if(skip.length){if(tag[1]&&skip.at(-1)===name)skip.pop();continue}
   if(!tag[1] && !/^(?:img|br|hr|input|meta|link)$/.test(name) &&
      (/^(?:script|style|head|title|iframe|object|svg|noscript)$/.test(name)||/\shidden\b/i.test(part))){
    if(!part.endsWith('/>'))skip.push(name);
    continue;
   }
   if(name==='a'){
    if(!tag[1])links.push(attribute(part,'href'));
    else{const url=links.pop();if(url&&/^(?:https?:|mailto:)/i.test(url))output.push(' ('+url+')')}
   }else if(name==='img')output.push(attribute(part,'alt'));
   else if(name==='td')output.push(' ');
   else if(/^(?:br|p|div|tr|li|h[1-6]|hr)$/.test(name))output.push(name==='li'&&!tag[1]?'\n• ':'\n');
  }
  const entities={amp:'&',lt:'<',gt:'>',quot:'"',apos:"'",nbsp:' '};
  return output.join('').replace(/&(amp|lt|gt|quot|apos|nbsp);/g,(_,k)=>entities[k])
   .replace(/[ \t]+/g,' ').replace(/\n\s*\n+/g,'\n\n').trim()
 }
 case 44:{
  let size=new TextEncoder().encode(a).length,n=4*Math.ceil(number(b)/3),extra=n+2*Math.ceil(n/76);
  return lines(['Source '+size+' bytes','Encoded attachments ≈ '+extra+' bytes','Estimated total '+(size+extra)+' bytes before MIME headers',size>=100*1024?'Large source. Some clients may clip the message.':'Clipping depends on the client and final markup.'])
 }
 case 45:{
  const recipients=x=>tokens(x).map(email).map(v=>encodeURIComponent(v).replaceAll('%40','@')).join(',');
  const params=[['cc',b],['bcc',c],['subject',d],['body',e]].filter(x=>x[1]).map(([k,v])=>k+'='+(k.endsWith('cc')?recipients(v):encodeURIComponent(v.replace(/\n/g,'\r\n'))));
  return 'mailto:'+recipients(a)+(params.length?'?'+params.join('&'):'')
 }
 }
}
let version=0;
function reset(){version++;out.value='';box.hidden=true;status.textContent='';$('#preview').replaceChildren()}
form.oninput=reset;
form.onreset=reset;
const file=$('#local-file');
if(file)file.onchange=async()=>{
 const f=file.files[0],v=version;if(!f)return;
 if(f.size>5000000){status.textContent='Choose a file under 5 MB.';fields[0].value='';return}
 const data=await f.text();if(version===v)fields[0].value=data.replace(/\r\n?/g,'\n')
};
form.addEventListener("submit",async event=>{
 event.stopImmediatePropagation();
 event.preventDefault();reset();let v=version;
 try{
  const args=fields.map((x,i)=>i===0&&[9,14,44].includes(id)?x.value:x.value.trim());
  check(args.every((x,i)=>!fields[i].required||x.trim()),'Fill in the required fields.');
  check(args.join('').length<=5000000,'Try a smaller input.');
  const value=await (id<=15?lists:id<=30?auth:id<=37?delivery:id<=40?metrics:compose)(...args);
  if(v!==version)return;
  if(!value){status.textContent=id===4?'No entries remain.':'No matching entries found.';return}
  out.value=value;box.hidden=false;status.textContent='Result ready.';box.scrollIntoView({block:'nearest'})
 }catch(err){status.textContent=err.name==='Error'?err.message:'Check the supplied format and try again.'}
},true);
$('#copy').onclick=async()=>{try{await navigator.clipboard.writeText(out.value);status.textContent='Copied.'}catch{out.select();status.textContent='Select Copy to copy the highlighted result.'}};
$('#save').onclick=()=>{
 const link=document.createElement('a'),csv=id===15;
 link.href=URL.createObjectURL(new Blob([csv?out.value.replace(/\n/g,'\r\n'):out.value],{type:csv?'text/csv':'text/plain'}));
 link.download=location.pathname.split('/').at(-2)+(csv?'.csv':'.txt');link.click();setTimeout(()=>URL.revokeObjectURL(link.href),30000)
};
})();

