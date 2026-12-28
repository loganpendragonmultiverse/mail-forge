const pricingCalculator=document.querySelector('[data-pricing-calculator]');
if(pricingCalculator){
  const packs=JSON.parse(pricingCalculator.dataset.pricingPacks);
  const tierInput=pricingCalculator.querySelector('[data-calc-tier]');
  const countInput=pricingCalculator.querySelector('[data-calc-count]');
  const message=pricingCalculator.querySelector('[data-calc-message]');
  const details=pricingCalculator.querySelector('[data-calc-details]');
  const number=new Intl.NumberFormat('en-US');
  const update=()=>{
    const count=Number(countInput.value);
    details.hidden=true;
    if(!Number.isSafeInteger(count)||count<1||count>Number(countInput.max)){
      message.textContent='Enter 1 to '+number.format(Number(countInput.max))+' unique addresses.';
      return;
    }
    const pack=packs.filter(item=>item.credit_type===tierInput.value&&item.credits>=count).sort((a,b)=>a.credits-b.credits)[0];
    if(!pack){
      message.textContent='No single '+tierInput.selectedOptions[0].text+' pack covers '+number.format(count)+' checks. This estimate compares one pack at a time.';
      return;
    }
    message.textContent='Smallest single pack that covers '+number.format(count)+' checks:';
    pricingCalculator.querySelector('[data-calc-pack]').textContent=tierInput.selectedOptions[0].text+' · '+number.format(pack.credits)+' checks';
    pricingCalculator.querySelector('[data-calc-price]').textContent=pack.price+' USD';
    pricingCalculator.querySelector('[data-calc-checks]').textContent=number.format(pack.credits);
    pricingCalculator.querySelector('[data-calc-leftover]').textContent=number.format(pack.credits-count);
    details.hidden=false;
  };
  tierInput.addEventListener('change',update);
  countInput.addEventListener('input',update);
  update();
}
