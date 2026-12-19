import { programs } from '/donasi/programs.js';
const byId = id => document.getElementById(id);
const categories = ['Semua','Sedekah','Wakaf','Zakat','Pendidikan'];
const state = {category:'Semua',query:''};
const node = (tag,txt,cls) => {const e=document.createElement(tag);if(txt)e.textContent=txt;if(cls)e.className=cls;return e;};
const buttons = categories.map(category => {
 const button=node('button',category);
 button.type='button';
 button.onclick=()=>{state.category=category;render();};
 byId('filters').append(button);
 return button;
});
const tiles = programs.map(program => {
 const card=node('article','','tile');
 const tag=node('span',program.type,'tag');
 const icon=node('span',program.icon,'icon');icon.setAttribute('aria-hidden','true');
 const top=node('div','','tile-head');top.append(icon,tag);
 const link=node('a','Pilih Program →','tile-link');
 link.href='/donasi/?program='+encodeURIComponent(program.id);link.setAttribute('aria-label','Pilih program '+program.name);
 card.append(top,node('h3',program.name),node('p',program.description),link);
 byId('cards').append(card);
 return [program,card];
});
function render(){
 let count=0;
 buttons.forEach((button,index)=>button.setAttribute('aria-pressed',String(categories[index]===state.category)));
 for(const [program,card] of tiles){
  const match=(state.category==='Semua'||state.category===program.type)
   && (program.name+' '+program.description+' '+program.type).toLocaleLowerCase('id-ID').includes(state.query);
  card.hidden=!match;
  if(match)count++;
 }
 byId('count').textContent=count+' program';
 byId('empty').hidden=!!count;
}
byId('search').addEventListener('input',event=>{state.query=event.target.value.trim().toLocaleLowerCase('id-ID');render();});
render();
