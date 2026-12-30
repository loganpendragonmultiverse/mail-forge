document.querySelector('[data-menu]')?.addEventListener('click',event=>{const nav=document.querySelector('[data-nav]');const open=nav.classList.toggle('open');event.currentTarget.setAttribute('aria-expanded',String(open));});
document.querySelectorAll('[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!confirm(form.dataset.confirm))event.preventDefault();}));
setTimeout(()=>document.querySelector('.flashes')?.remove(),7000);

document.querySelectorAll('form[action="/jobs/"]').forEach(form=>{
  const token=document.createElement('input');token.type='hidden';token.name='job_request_token';token.value=crypto.randomUUID().replaceAll('-','');form.append(token);
});
document.querySelectorAll('form:not([action="/jobs/"])').forEach(form=>form.addEventListener('submit',()=>{
  const button=form.querySelector('button[type="submit"],button:not([type])');if(!button)return;
  queueMicrotask(()=>{button.disabled=true;button.setAttribute('aria-disabled','true');button.dataset.originalLabel=button.textContent;button.textContent='Submitting…';});
}));

const tierTabs=[...document.querySelectorAll('[data-check-tier]')];
if(tierTabs.length){
  const tierPanels=[...document.querySelectorAll('[data-tier-panel]')];
  const tierInputs=[...document.querySelectorAll('[data-tier-input]')];
  const tierSubmits=[...document.querySelectorAll('[data-tier-submit]')];
  const activateTier=tier=>{
    tierTabs.forEach(tab=>{const active=tab.dataset.checkTier===tier;tab.setAttribute('aria-selected',String(active));tab.tabIndex=active?0:-1;});
    tierPanels.forEach(panel=>{panel.hidden=panel.dataset.tierPanel!==tier;});
    tierInputs.forEach(input=>{input.value=tier;});
    tierSubmits.forEach(button=>{button.textContent=tier==='full'?button.dataset.advancedLabel:button.dataset.simpleLabel;});document.dispatchEvent(new Event('mf-tier'));
  };
  tierTabs.forEach((tab,index)=>{
    tab.addEventListener('click',()=>activateTier(tab.dataset.checkTier));
    tab.addEventListener('keydown',event=>{if(!['ArrowLeft','ArrowRight'].includes(event.key))return;event.preventDefault();const step=event.key==='ArrowRight'?1:-1;const next=tierTabs[(index+step+tierTabs.length)%tierTabs.length];next.focus();activateTier(next.dataset.checkTier);});
  });
  const initialTier=document.querySelector('[data-initial-tier]')?.dataset.initialTier;
  activateTier(initialTier==='full'||location.hash==='#advanced-check-tab'?'full':'hygiene');
}

const inputMethodTabs=[...document.querySelectorAll('[data-input-method]')];
if(inputMethodTabs.length){
  const inputPanels=[...document.querySelectorAll('[data-input-panel]')];
  const activateInput=method=>{
    inputMethodTabs.forEach(tab=>{tab.setAttribute('aria-selected',String(tab.dataset.inputMethod===method));tab.tabIndex=tab.dataset.inputMethod===method?0:-1});
    inputPanels.forEach(panel=>{panel.hidden=panel.dataset.inputPanel!==method;});
  };
  inputMethodTabs.forEach(tab=>tab.addEventListener('click',()=>activateInput(tab.dataset.inputMethod)));
  const requested=location.hash.replace('#','');
  activateInput(['single','paste','upload'].includes(requested)?requested:'single');
}

const sampleTabs=[...document.querySelectorAll('[data-sample-tier]')];
if(sampleTabs.length){
  const samplePanels=[...document.querySelectorAll('[data-sample-panel]')];
  const activateSample=tier=>{
    sampleTabs.forEach(tab=>{const active=tab.dataset.sampleTier===tier;tab.setAttribute('aria-selected',String(active));tab.tabIndex=active?0:-1;});
    samplePanels.forEach(panel=>{panel.hidden=panel.dataset.samplePanel!==tier;});
  };
  sampleTabs.forEach((tab,index)=>{
    tab.addEventListener('click',()=>activateSample(tab.dataset.sampleTier));
    tab.addEventListener('keydown',event=>{if(!['ArrowLeft','ArrowRight'].includes(event.key))return;event.preventDefault();const step=event.key==='ArrowRight'?1:-1;const next=sampleTabs[(index+step+sampleTabs.length)%sampleTabs.length];next.focus();activateSample(next.dataset.sampleTier);});
  });
  activateSample('simple');
}


(()=>{
'use strict';
const $=(sel,node=document)=>node.querySelector(sel);
const sample=$('#mixed-example');
if(sample){
 const rows=[
 ['ava@studio.example','Passed','Passed','Mail routing looks valid.','The provider also reports acceptance.'],
 ['ava@studio.example','Duplicate','Duplicate','Same as row 1. Removed before charging.','Same as row 1. Removed before charging.'],
 ['lee@studoi.example','Review','Review','Possible typo. Check the original domain.','Confirm the spelling before changing it.'],
 ['mo@office.example','Passed','Catch-all','Routing looks valid. Mailbox acceptance is unknown.','This domain accepts arbitrary addresses. The individual inbox is unconfirmed.'],
 ['ed@harbor.example','Inconclusive','Inconclusive','A temporary routing failure prevented a verdict.','No reliable mailbox answer was available.']
 ];
 const buttons=[...sample.querySelectorAll('[data-demo]')];
 function show(index){
  buttons.forEach((btn,i)=>btn.setAttribute('aria-pressed',String(i===index)));
  $('#demo-total').textContent='5 rows − 1 duplicate = 4 '+(index?'Advanced credits · Example balance 20 → 16':'Simple credits · New account 10 → 6');
  $('#mixed-rows').replaceChildren();
  rows.forEach((r,i)=>{
    let line=document.createElement('li');
    for(let [type,value] of [['span',(i+1)+'  '+r[0]],['strong',r[index+1]],['span',r[index+3]]]){
     let el=document.createElement(type); el.textContent=value;line.append(el)
    }
    $('#mixed-rows').append(line)
  });
  $('#mixed-download').onclick=()=>{
   let csv='source_row,email,example_result\r\n'+rows.map((r,i)=>[i+1,r[0],r[index+1]]).filter(v=>v[2]!=='Duplicate').map(v=>v.join(',')).join('\r\n');
   const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='mail-forge-fictional-example.csv';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),15000)
  }
 }
 buttons.forEach((btn,i)=>btn.onclick=()=>show(i));show(0)
}
let help=null;
function hide(){if(!help)return;help.setAttribute('aria-expanded','false');help.removeAttribute('aria-describedby');$('#check-explanation')?.remove();help=null}
for(const btn of document.querySelectorAll('.field-help')){
 btn.setAttribute('aria-expanded','false');
 btn.addEventListener('click',e=>{
  if(help===btn){if(btn.dataset.hovered&&e.detail){delete btn.dataset.hovered;return}hide();return}hide();help=btn;
  const tip=document.createElement('div');tip.id='check-explanation';tip.setAttribute('role','tooltip');tip.textContent=btn.dataset.help;
  document.body.append(tip);btn.setAttribute('aria-expanded','true');btn.setAttribute('aria-describedby',tip.id);
  const rec=btn.getBoundingClientRect();tip.style.left=Math.max(10,Math.min(innerWidth-tip.offsetWidth-12,rec.left-25))+'px';
  tip.style.top=Math.max(10,rec.bottom+tip.offsetHeight+12<innerHeight?rec.bottom+8:rec.top-tip.offsetHeight-8)+'px'
 });
 btn.addEventListener('blur',hide);btn.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse'&&help!==btn){btn.click();btn.dataset.hovered='1'}});btn.addEventListener('pointerleave',()=>{delete btn.dataset.hovered;if(help===btn&&document.activeElement!==btn)hide()})
}
addEventListener('keydown',e=>{if(e.key==='Escape')hide()});addEventListener('scroll',hide,true);addEventListener('resize',hide);
for (const form of document.querySelectorAll('form[action="/jobs/"]')){
 const submit=$('[data-tier-submit]',form),file=$('[data-list-file]',form),picker=$('[data-column-picker]',form),select=$('[data-email-column]',form),tier=$('[data-tier-input]',form);
 let receipt=false,pending=false,revision=0,committing=false;
 const report=document.createElement('div');report.className='mf-preview';report.setAttribute('role','status');report.tabIndex=-1;submit.before(report);
 const reset=()=>{
  revision++;receipt=false;pending=false;report.replaceChildren();
  submit.disabled=false;submit.textContent='Preview credit use';
  $('[name=mf_confirm]',form)?.remove()
 };
 const token=$('[name=job_request_token]',form);
 if(!token){report.textContent='Reload this page to preview your list.';submit.disabled=true;continue}
 function updateFile(){
  select.replaceChildren(new Option('Choose automatically','auto'));picker.hidden=true;
  $('[data-upload-preview]',form).textContent=file.files.length?'File selected. Preview to see the available columns and cost.':'Choose a file to preview.'
 }
 if(file){updateFile();file.addEventListener('change',updateFile)}
 form.addEventListener('input',reset);
 form.addEventListener('change',reset);
 document.addEventListener('mf-tier',reset);
 window.addEventListener('pageshow',e=>{if(e.persisted){committing=false;reset();report.textContent='Check your dashboard for any submitted job before starting another.'}});
 reset();
 form.addEventListener('submit',async e=>{
  if(committing||pending){e.preventDefault();return}
  if(receipt){
   const input=document.createElement('input');input.type='hidden';input.name='mf_confirm';input.value='yes';form.append(input);
   committing=true;submit.disabled=true;submit.textContent='Submitting once…';return
  }
  e.preventDefault();const run=++revision;pending=true;submit.disabled=true;report.textContent='Counting addresses. No credits used.';
  const body=new FormData(form);body.set('mf_review','1');
  const ctl=new AbortController(),timer=setTimeout(()=>ctl.abort(),40000);
  try{
   const res=await fetch('/validate/preview/',{method:'POST',body,credentials:'same-origin',cache:'no-store',signal:ctl.signal,redirect:'error'});
   const plan=await res.json();if(run!==revision)return;
   if(plan.error){report.textContent=plan.error;return}
   if(!res.ok||!Number.isInteger(plan.unique)||plan.tier!==tier.value)throw Error();
   if(select){
    const labels=Object.entries(plan.labels);select.replaceChildren();
    for(const [value,title] of labels)select.add(new Option(title,value));
    select.value=String(plan.selected);picker.hidden=labels.length<2;
    $('[data-upload-preview]',form).textContent=labels.length>1?'Check the selected column. Changing it requires a new preview.':'One list selected.'
   }
   const label=tier.value==='full'?'Advanced':'Simple',remaining=plan.balance-plan.unique;
   report.replaceChildren();
   const write=(tag,text)=>{const el=document.createElement(tag);el.textContent=text;report.append(el)};
   write('strong',plan.scanned.toLocaleString()+(plan.scanned===1?' entry · ':' entries · ')+plan.blank+' blank · '+plan.ignored+' without @ (including headers) · '+plan.duplicates+(plan.duplicates===1?' duplicate':' duplicates'));
   if(plan.changes){
    const c=plan.changes;
    write('p',(c.previousJob?'Compared with job #'+c.previousJob:'First available list')+' · '+c.added+' added · '+c.removed+' absent · '+c.changed+' with changed duplicate counts · '+c.unchanged+' unchanged.');
    write('p',c.suppressed+' excluded by suppression rules ('+c.newlyExcluded+' previously included). No credits for those addresses.');
    for(const [reason,count] of Object.entries(c.reasons))write('p',reason+' · '+count);
   }
   if(select && Object.keys(plan.labels).length>1 && crypto.subtle){
    const key='mf-mapping-v1:'+Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256',new TextEncoder().encode(JSON.stringify([plan.kind,plan.labels]))))).join('.');
    if(run!==revision)return;
    const button=(title,action)=>{const b=document.createElement('button');b.type='button';b.textContent=title;b.addEventListener('click',action);report.append(b)};
    try{
     const saved=localStorage.getItem(key);
     if(saved!==null && Object.hasOwn(plan.labels,saved)){
      button('Use saved column '+plan.labels[saved],()=>{select.value=saved;reset();form.requestSubmit()});
      button('Forget saved mapping',()=>{localStorage.removeItem(key);reset()});
     }
     button('Remember selected column on this device',()=>{localStorage.setItem(key,select.value);write('p','Mapping saved for matching column layouts.')});
    }catch{write('p','Column saving unavailable in this browser.')}
   }
   write('p',plan.unique.toLocaleString()+(plan.unique===1?' unique address × 1 ':' unique addresses × 1 ')+label+' credit. '+(remaining>=0?'Balance '+plan.balance.toLocaleString()+' → '+remaining.toLocaleString():'Short by '+(-remaining).toLocaleString()+(remaining===-1?' credit.':' credits.')));
   if(!plan.unique)write('p','No addresses found. Choose another column or check the list.');
   else if(remaining<0)write('p','Choose a smaller list or buy credits before submitting.');
   else{
    receipt=true;submit.textContent='Confirm and use '+plan.unique.toLocaleString()+' '+label+' credit'+(plan.unique===1?'':'s');
    write('p',(tier.value==='full'||plan.unique>100?'This list will enter the queue. Follow the job from your dashboard.':'This list normally finishes during submission.')+' Preview valid for 15 minutes.');
   }
   report.focus()
  }catch{if(run===revision)report.textContent='Preview interrupted. No credits used. Check your connection or sign in again, then retry.'}
  finally{clearTimeout(timer);if(run===revision){pending=false;submit.disabled=false}}
 })
}
})();
inputMethodTabs.forEach((btn,i)=>btn.addEventListener('keydown',e=>{
 if(!['ArrowRight','ArrowLeft'].includes(e.key))return;
 e.preventDefault();const next=inputMethodTabs[(i+(e.key==='ArrowRight'?1:2))%3];next.focus();next.click()
}));
