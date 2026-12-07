// ------Ventanas de confirmación del sistema (reemplazan al confirm() del navegador)
// ------Uso en HTML:  <form data-confirm="¿Eliminar...?" data-confirm-titulo="Eliminar" data-confirm-boton="Sí, eliminar" data-confirm-tipo="peligro">
// ------              <a href="..." data-confirm="¿Salir?">     (también funciona en enlaces)
// ------Uso en JS:    if(await tfConfirmar({titulo:'...',mensaje:'...',boton:'...',peligro:true})) { ... }
(function(){
  let caja=null;
  function crear(){
    caja=document.createElement('div');caja.className='modal tfc';caja.hidden=true;
    caja.innerHTML='<div class="mbox" role="dialog" aria-modal="true" aria-labelledby="tfcT"><h2 id="tfcT"></h2><p class="tfcM"></p>'
      +'<div class="acc"><button type="button" class="tfcSi"></button> <button type="button" class="mini tfcNo">Cancelar</button></div></div>';
    document.body.append(caja);
  }
  window.tfConfirmar=function(o){
    if(!caja) crear();
    o=o||{};
    caja.querySelector('#tfcT').textContent=(o.peligro?'⚠️ ':'')+(o.titulo||'Confirmar');
    caja.querySelector('.tfcM').textContent=o.mensaje||'¿Deseas continuar?';
    const si=caja.querySelector('.tfcSi'),no=caja.querySelector('.tfcNo');
    si.textContent=o.boton||'Sí, continuar';si.classList.toggle('peligro',!!o.peligro);
    caja.hidden=false;const antes=document.activeElement;(o.peligro?no:si).focus();
    return new Promise(res=>{
      const fin=v=>{caja.hidden=true;si.onclick=no.onclick=caja.onclick=null;removeEventListener('keydown',tecla,true);if(antes&&antes.focus)antes.focus();res(v);};
      const tecla=e=>{if(e.key==='Escape'){e.preventDefault();fin(false);}};
      si.onclick=()=>fin(true);no.onclick=()=>fin(false);caja.onclick=e=>{if(e.target===caja)fin(false);};
      addEventListener('keydown',tecla,true);
    });
  };
  const opciones=el=>({mensaje:el.dataset.confirm,titulo:el.dataset.confirmTitulo,boton:el.dataset.confirmBoton,peligro:el.dataset.confirmTipo==='peligro'});
  // ------Formularios: se detiene el envío, se pregunta y, si aceptan, se envía de nuevo
  document.addEventListener('submit',async e=>{
    const f=e.target;if(!f.dataset||!f.dataset.confirm)return;
    if(f._tfOk){f._tfOk=false;return;}
    e.preventDefault();const boton=e.submitter;
    if(await tfConfirmar(opciones(f))){f._tfOk=true;f.requestSubmit?f.requestSubmit(boton||undefined):f.submit();}
  },true);
  // ------Enlaces con data-confirm
  document.addEventListener('click',async e=>{
    const a=e.target.closest&&e.target.closest('a[data-confirm]');if(!a)return;
    e.preventDefault();if(await tfConfirmar(opciones(a)))location.href=a.href;
  },true);
})();
