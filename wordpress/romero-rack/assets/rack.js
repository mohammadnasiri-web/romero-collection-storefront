(()=>{'use strict';
function initRack(root){
 const stage=root.querySelector('.rack-stage');
 const cards=Array.from(root.querySelectorAll('.rack-card'));
 const dots=Array.from(root.querySelectorAll('.rack-dot'));
 const live=root.querySelector('.rack-sr');
 if(!stage||cards.length<2)return;
 let current=Math.max(0,Math.min(cards.length-1,Number(root.dataset.start)||0));
 let startX=null, startY=null, dragged=false;
 function offsetFor(i){let d=i-current;const half=Math.floor(cards.length/2);if(d>half)d-=cards.length;if(d< -half)d+=cards.length;return d}
 function render(){
  const step=Math.min(stage.clientWidth*.31,310);
  const depth=stage.clientWidth<760?100:145;
  cards.forEach((card,i)=>{
   const d=offsetFor(i),visible=Math.abs(d)<=2,active=d===0;
   card.style.transform='translate3d('+Math.round(d*step)+'px,0,'+(-Math.abs(d)*depth)+'px) rotateY('+(-d*19)+'deg) rotateZ('+(d*1.1)+'deg) scale('+(active?1:.94)+')';
   card.style.zIndex=String(10-Math.abs(d));
   card.dataset.visible=String(visible);
   card.dataset.active=String(active);
   card.setAttribute('aria-hidden',String(!active));
   const link=card.querySelector('a');
   if(link)link.tabIndex=active?0:-1;
  });
  dots.forEach((dot,i)=>{dot.setAttribute('aria-current',String(i===current));dot.setAttribute('aria-label','نمایش استایل '+(i+1)+' از '+cards.length)});
  if(live)live.textContent='استایل '+(current+1)+' از '+cards.length+': '+(cards[current].querySelector('strong')?.textContent||'');
 }
 function go(n){current=(n+cards.length)%cards.length;render()}
 root.querySelector('[data-rack-prev]')?.addEventListener('click',()=>go(current-1));
 root.querySelector('[data-rack-next]')?.addEventListener('click',()=>go(current+1));
 dots.forEach((dot,i)=>dot.addEventListener('click',()=>go(i)));
 cards.forEach((card,i)=>card.addEventListener('click',event=>{
  if(dragged){event.preventDefault();return}
  if(i!==current){event.preventDefault();go(i)}
 }));
 stage.addEventListener('dragstart',event=>event.preventDefault());
 stage.addEventListener('pointerdown',event=>{
  if(event.button!==0&&event.pointerType==='mouse')return;
  startX=event.clientX;startY=event.clientY;dragged=false;
 });
 stage.addEventListener('pointermove',event=>{
  if(startX===null)return;
  if(Math.abs(event.clientX-startX)>8){
   stage.classList.add('is-dragging');
   if(stage.setPointerCapture&&!stage.hasPointerCapture(event.pointerId))stage.setPointerCapture(event.pointerId);
  }
 });
 stage.addEventListener('pointerup',event=>{
  if(startX===null)return;
  const dx=event.clientX-startX,dy=event.clientY-startY;
  stage.classList.remove('is-dragging');
  startX=null;startY=null;
  if(Math.abs(dx)>32&&Math.abs(dx)>Math.abs(dy)*1.1){dragged=true;go(current+(dx<0?1:-1));setTimeout(()=>dragged=false,60)}
 });
 stage.addEventListener('pointercancel',()=>{startX=null;startY=null;stage.classList.remove('is-dragging')});
 root.addEventListener('keydown',event=>{
  if(event.key==='ArrowLeft'){event.preventDefault();go(current+1)}
  if(event.key==='ArrowRight'){event.preventDefault();go(current-1)}
 });
 if('ResizeObserver'in window)new ResizeObserver(render).observe(stage);
 else window.addEventListener('resize',render,{passive:true});
 render();
}
function boot(){document.querySelectorAll('.romero-rack').forEach(root=>{if(root.dataset.rackReady)return;root.dataset.rackReady='true';initRack(root)})}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
if(window.elementorFrontend?.hooks)window.elementorFrontend.hooks.addAction('frontend/element_ready/romero_rack.default',boot);
})();

