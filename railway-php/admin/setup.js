'use strict';
const box=document.getElementById('setup-code');
if(box && /^#setup=[a-f0-9]{64}$/.test(location.hash)){
  box.value=location.hash.slice(7);
  history.replaceState(null,'',location.pathname+location.search);
}
