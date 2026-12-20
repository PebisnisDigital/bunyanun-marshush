(() => {
  const f=document.querySelector('#article-form'); if(!f)return;
  const $=id=>document.getElementById(id), field=name=>f.elements.namedItem(name);
  const body=field('body'), status=$('seo-status'), panel=$('seo-checks'), preview=$('article-preview');
  const knownGroups=new Map();
  let timer=0, controller, revision=0;
  const text=(tag,value,className)=>{const e=document.createElement(tag);e.textContent=value;if(className)e.className=className;return e;};
  function showChecks(checks){
    const groups=new Map(); for(const c of checks){if(!groups.has(c.group))groups.set(c.group,[]);groups.get(c.group).push(c);}
    for(const [name,items] of groups){
      let rendered=knownGroups.get(name);
      if(!rendered){
        const group=document.createElement('details'), summary=text('summary',''), ul=document.createElement('ul');
        group.append(summary,ul);panel.append(group);rendered={summary,ul};knownGroups.set(name,rendered);
      }
      rendered.summary.textContent=name+' · '+items.reduce((n,c)=>n+c.earned,0)+'/'+items.reduce((n,c)=>n+c.max,0);
      rendered.ul.replaceChildren(...items.map(c=>{
        const li=document.createElement('li');
        li.append(text('strong',c.label+' ('+c.earned+'/'+c.max+')',c.earned===c.max?'seo-pass':'seo-improve'),text('small',c.earned===c.max?'Sudah baik.':c.tip));
        return li;
      }));
    }
  }
  async function analyze(v){
    controller?.abort();controller=new AbortController();
    const fd=new URLSearchParams();
    for(const k of ['csrf','title','slug','excerpt','body','seo_title','focus_keyword','cover_alt'])fd.set(k,field(k).value);
    fd.set('action','article-seo');fd.set('format_article',field('format_article').checked?'yes':'no');
    const cover=field('cover').value.trim();
    fd.set('has_cover',field('cover_file').files.length||field('keep_cover')?.checked||/^https:\/\//i.test(cover)?'yes':'no');
    fd.set('preview',preview.open?'yes':'no');
    try{
      const response=await fetch('/admin/?tab=artikel',{method:'POST',body:fd,signal:controller.signal,credentials:'same-origin',cache:'no-store'});
      if(!response.ok)throw Error('SEO check unavailable'); const data=await response.json();
      if(v!==revision)return;
      const value=data.score;
      $('seo-score').textContent=value===null?'— / 100':value+' / 100';
      $('seo-progress').value=value??0;
      status.textContent=value===null?'Mulai menulis untuk melihat skor.':value>=80?'Teroptimasi secara internal.':value>=50?'Cukup baik. Cek saran di bawah.':'Masih bisa ditingkatkan. Buka checklist untuk melihat saran.';
      $('seo-stats').textContent=data.stats.words+' kata · '+data.stats.headings+' subjudul · '+data.stats.internal+' tautan internal · '+data.stats.images+' gambar';
      showChecks(data.checks);
      $('seo-url').textContent=f.dataset.origin+'/artikel/'+(data.preview.slug||'…');
      $('seo-result-title').textContent=(data.preview.title||'Judul artikel')+' | Bunyanun Marshush';
      $('seo-result-desc').textContent=data.preview.summary||'Ringkasan artikel akan tampil di sini.';
      if(preview.open&&typeof data.html==='string')$('article-rendered').innerHTML=data.html;
    }catch (error){if(v===revision&&error.name!=='AbortError')status.textContent='Skor belum bisa dihitung. Coba lagi atau muat ulang jika sesi berakhir.';}
  }
  function schedule(immediate=false){
    clearTimeout(timer); controller?.abort(); const v=++revision;
    $('seo-desc-count').textContent=Array.from(field('excerpt').value).length+' karakter · panduan 70–165.';
    timer=setTimeout(()=>analyze(v),immediate?0:450);
  }
  f.addEventListener('invalid',event=>{ for(let d=event.target.closest('details');d;d=d.parentElement?.closest('details'))d.open=true; },true);
  f.addEventListener('input',()=>schedule());
  f.addEventListener('change',()=>schedule());
  preview.addEventListener('toggle',()=>{if(preview.open)schedule(true);});
  for(const button of f.querySelectorAll('[data-preview-size]'))button.addEventListener('click',()=>{
    $('search-card').classList.toggle('compact',button.dataset.previewSize==='mobile');
    for(const item of f.querySelectorAll('[data-preview-size]'))item.setAttribute('aria-pressed',String(item===button));
  });
  for(const button of f.querySelectorAll('[data-editor-command]'))button.addEventListener('click',()=>{
    const cmd=button.dataset.editorCommand;const start=body.selectionStart,end=body.selectionEnd,selection=body.value.slice(start,end);
    const prefix={h2:'## ',h3:'### ',h4:'#### ',list:'- ',ordered:'1. ',quote:'> '}[cmd];
    let insert;
    if(prefix)insert=(start>0&&body.value[start-1]!=='\n'?'\n':'')+prefix+(selection||'Tulis di sini')+(body.value[end]&&body.value[end]!=='\n'?'\n':'');
    else if(cmd==='table')insert='\n\n| Judul 1 | Judul 2 |\n| --- | --- |\n| Isi 1 | Isi 2 |\n\n';
    else if(cmd==='link'||cmd==='image'){
      const url=window.prompt(cmd==='image'?'Alamat gambar (HTTPS)':'Alamat tautan (HTTPS atau /artikel/...)');
      if(!url)return;
      if(!(/^https:\/\/[^\s)]+$/i.test(url)||(cmd==='link'&&/^\/(?!\/)[^\s)]+$/.test(url)))){status.textContent='Alamat tautan tidak valid.';return;}
      const label=(selection||(cmd==='image'?'Deskripsi gambar':'Teks tautan')).replace(/[\[\]\n]/g,' ').slice(0,200);
      insert=(cmd==='image'?'!':'')+'['+label+']('+url+')';
    }else{
      const mark={bold:'**',italic:'*',underline:'__'}[cmd];if(!mark)return;
      insert=mark+(selection||'Teks')+mark;
    }
    field('format_article').checked=true;body.focus();
    if(!document.execCommand('insertText',false,insert))body.setRangeText(insert,start,end,'end');
    schedule();
  });
  schedule(true);
})();
