(()=>{
 const input=document.querySelector('#find-tool'),groups=[...document.querySelectorAll('.mf-group')];
 input.closest('.mf-search').hidden=false;
 const filter=()=>{
  const words=input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
  let total=0;
  for(const group of groups){
   let count=0;
   for(const section of group.querySelectorAll('section')){
    let shown=0;
    for(const card of section.querySelectorAll('a')){
     const str=[group.querySelector('strong').textContent,section.querySelector('h2').textContent,card.querySelector('strong').textContent,card.querySelector('span').textContent].join(' ').toLowerCase();
     card.hidden=!words.every(w=>str.includes(w));if(!card.hidden)shown++;
    }
    section.hidden=!shown;count+=shown;
   }
   group.hidden=!count;group.querySelector('b').textContent=count;
   group.open=words.length?!!count:location.hash==='#'+group.id;
   total+=count;
  }
  document.querySelector('.mf-short').hidden=!!words.length;
  document.querySelector('#matches').textContent=!words.length?'':total?total+' matching tool'+(total===1?'':'s'):'No matches. Try a shorter search or clear the field.';
 };
 input.oninput=filter;
 document.querySelector('#reset-find').onclick=()=>{input.value='';filter();input.focus()};
 function jump(){
  const group=groups.find(g=>'#'+g.id===location.hash);
  if(group){input.value='';filter();group.scrollIntoView()}
 }
 window.addEventListener('hashchange',jump);filter();jump()
})();
