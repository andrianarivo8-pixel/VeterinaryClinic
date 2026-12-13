
document.addEventListener('DOMContentLoaded',()=>{
 const menu=document.querySelector('[data-menu-toggle]');
 const side=document.querySelector('.sidebar');
 if(menu&&side) menu.addEventListener('click',()=>side.classList.toggle('open'));
 document.querySelectorAll('[data-search-table]').forEach(input=>{
  input.addEventListener('input',()=>{
   const table=document.querySelector(input.dataset.searchTable);
   if(!table)return;
   const q=input.value.toLocaleLowerCase();
   table.querySelectorAll('tbody tr').forEach(row=>row.hidden=!row.innerText.toLocaleLowerCase().includes(q));
  });
 });
 document.querySelectorAll('[data-loading-form]').forEach(form=>{
  form.addEventListener('submit',()=>{
   const button=form.querySelector('[type="submit"]');
   if(button){button.disabled=true;button.dataset.original=button.innerHTML;button.innerHTML='Enregistrement…';}
  });
 });
 document.querySelectorAll('[data-prescriptions-list]').forEach(list=>{
  const form=list.closest('form');
  const template=form?.querySelector('[data-prescription-template]');
  const addButton=form?.querySelector('[data-prescription-add]');
  let nextIndex=Number.parseInt(list.dataset.nextIndex || '0',10);
  if(addButton&&template) addButton.addEventListener('click',()=>{
   list.insertAdjacentHTML('beforeend',template.innerHTML.replace(/__INDEX__/g,String(nextIndex++)));
  });
  list.addEventListener('click',event=>{
   const target=event.target;
   if(target instanceof Element&&target.closest('[data-prescription-remove]')){
    target.closest('.prescription-row')?.remove();
   }
  });
 });
 document.querySelectorAll('[data-sale-lines]').forEach(list=>{
  const form=list.closest('form');
  const template=form?.querySelector('[data-sale-template]');
  const addButton=form?.querySelector('[data-sale-add]');
  let nextIndex=Number.parseInt(list.dataset.nextIndex || '0',10);
  const updateRow=row=>{
   const select=row.querySelector('[data-sale-product]');
   const option=select?.selectedOptions[0];
   const stock=row.querySelector('[data-sale-stock]');
   const price=row.querySelector('[data-sale-price]');
   if(stock) stock.textContent=option?.dataset.stock ? option.dataset.stock : 'Sélectionnez un produit';
   if(price) price.textContent=option?.dataset.price ? Number(option.dataset.price).toLocaleString('fr-FR')+' Ar' : '—';
  };
  list.querySelectorAll('[data-sale-row]').forEach(row=>{
   row.querySelector('[data-sale-product]')?.addEventListener('change',()=>updateRow(row));
   updateRow(row);
  });
  if(addButton&&template) addButton.addEventListener('click',()=>{
   list.insertAdjacentHTML('beforeend',template.innerHTML.replace(/__INDEX__/g,String(nextIndex++)));
   const row=list.lastElementChild;
   row?.querySelector('[data-sale-product]')?.addEventListener('change',()=>updateRow(row));
   if(row) updateRow(row);
  });
  list.addEventListener('click',event=>{
   const target=event.target;
   if(target instanceof Element&&target.closest('[data-sale-remove]')){
    const rows=list.querySelectorAll('[data-sale-row]');
    if(rows.length>1) target.closest('[data-sale-row]')?.remove();
   }
  });
 });
 const ownerSearch=document.querySelector('[data-owner-search]');
 const ownerSearchType=document.querySelector('[data-owner-search-type]');
 const ownerSearchButton=document.querySelector('[data-owner-search-button]');
 const ownerSearchReset=document.querySelector('[data-owner-search-reset]');
 const ownerOptions=document.querySelectorAll('[data-owner-option]');
 const ownerNoResult=document.querySelector('[data-owner-no-result]');
 const ownerCount=document.querySelector('[data-owner-count]');
 const ownerVisible=document.querySelector('[data-owner-visible]');
 const normalizeOwnerSearch=value=>value.toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]/g,'');
 const updateOwnerCount=()=>{
  if(ownerCount) ownerCount.textContent=String(document.querySelectorAll('[data-owner-option] input:checked').length)+' sélectionné(s)';
 };
 const filterOwners=()=>{
  const query=ownerSearch ? normalizeOwnerSearch(ownerSearch.value) : '';
  const type=ownerSearchType ? ownerSearchType.value : 'name';
  let visible=0;
  ownerOptions.forEach(option=>{
   const rawValue=type==='phone' ? option.dataset.phone : type==='id' ? option.dataset.id : option.dataset.name;
   const value=normalizeOwnerSearch(rawValue || '');
   const match=query===''||value.includes(query);
   option.hidden=!match;
   if(match) visible++;
  });
  if(ownerNoResult) ownerNoResult.hidden=visible!==0;
  if(ownerVisible) ownerVisible.textContent=visible+' résultat(s)';
 };
 if(ownerSearchButton) ownerSearchButton.addEventListener('click',filterOwners);
 if(ownerSearch) ownerSearch.addEventListener('input',filterOwners);
 if(ownerSearch) ownerSearch.addEventListener('keydown',event=>{
  if(event.key==='Enter'){event.preventDefault();filterOwners();}
 });
 if(ownerSearchReset) ownerSearchReset.addEventListener('click',()=>{
  if(ownerSearch) ownerSearch.value='';
  if(ownerSearchType) ownerSearchType.value='name';
  filterOwners();
 });
 if(ownerSearchType) ownerSearchType.addEventListener('change',filterOwners);
 ownerOptions.forEach(option=>option.querySelector('input')?.addEventListener('change',updateOwnerCount));
 updateOwnerCount();
 filterOwners();
 document.querySelectorAll('.form-archiver').forEach(form=>{
  form.addEventListener('submit',event=>{
   if(!confirm(form.dataset.confirmation || 'Voulez-vous vraiment archiver ce propriétaire ?')) event.preventDefault();
  });
 });
 document.querySelectorAll('[data-demo-link]').forEach(a=>a.addEventListener('click',e=>e.preventDefault()));
});
