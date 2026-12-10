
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
 document.querySelectorAll('.form-archiver').forEach(form=>{
  form.addEventListener('submit',event=>{
   if(!confirm('Voulez-vous vraiment archiver ce propriétaire ?')) event.preventDefault();
  });
 });
 document.querySelectorAll('[data-demo-link]').forEach(a=>a.addEventListener('click',e=>e.preventDefault()));
});
