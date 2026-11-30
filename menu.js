
document.querySelectorAll('.mega-layout').forEach(layout=>{
 const buttons=layout.querySelectorAll('[data-menu-group]');
 const panels=layout.querySelectorAll('[data-menu-panel]');
 buttons.forEach(button=>button.addEventListener('click',()=>{
   const selected=button.dataset.menuGroup;
   buttons.forEach(item=>{const active=item===button;item.classList.toggle('active',active);item.setAttribute('aria-selected',String(active))});
   panels.forEach(panel=>panel.classList.toggle('active',panel.dataset.menuPanel===selected));
 }));
});
const menuButton=document.getElementById('mega-toggle')||document.getElementById('menu-button');
if(menuButton){
 const positionMenu=()=>{
  const header=document.querySelector('.header');
  if(header) document.documentElement.style.setProperty('--menu-top',Math.round(header.getBoundingClientRect().bottom)+'px');
 };
 new MutationObserver(()=>{
  const opened=menuButton.getAttribute('aria-expanded')==='true';
  document.body.classList.toggle('menu-open',opened);
  if(opened) positionMenu();
 }).observe(menuButton,{attributes:true,attributeFilter:['aria-expanded']});
 window.addEventListener('resize',positionMenu);
 window.addEventListener('scroll',()=>{if(document.body.classList.contains('menu-open')) positionMenu()},{passive:true});
}
