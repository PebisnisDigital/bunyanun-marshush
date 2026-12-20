for(const button of document.querySelectorAll('[data-password-toggle]')){
  const field=document.getElementById(button.dataset.passwordToggle);
  if(!field) continue;
  const label=field.labels?.[0]?.textContent.trim().toLowerCase()||'sandi';
  button.hidden=false;
  button.addEventListener('click',()=>{
    const show=field.type==='password';
    field.type=show?'text':'password';
    button.textContent=show?'Sembunyikan':'Lihat';
    button.setAttribute('aria-label',(show?'Sembunyikan ':'Tampilkan ')+label);
    button.setAttribute('aria-pressed',String(show));
  });
}
