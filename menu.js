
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
if(menuButton) new MutationObserver(()=>document.body.classList.toggle('menu-open',menuButton.getAttribute('aria-expanded')==='true')).observe(menuButton,{attributes:true,attributeFilter:['aria-expanded']});
