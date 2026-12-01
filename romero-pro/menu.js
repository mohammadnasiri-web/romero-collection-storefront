document.querySelectorAll('.mega-layout').forEach(layout => {
  const buttons = layout.querySelectorAll('[data-menu-group]');
  const panels = layout.querySelectorAll('[data-menu-panel]');
  buttons.forEach(button => button.addEventListener('click', () => {
    const selected = button.dataset.menuGroup;
    buttons.forEach(item => {
      const active = item === button;
      item.classList.toggle('active', active);
      item.setAttribute('aria-selected', String(active));
    });
    panels.forEach(panel => panel.classList.toggle('active', panel.dataset.menuPanel === selected));
  }));
});
const menu = document.getElementById('mega-menu') || document.getElementById('mega');
const triggers = [...document.querySelectorAll('[aria-controls="mega-menu"],[aria-controls="mega"]')];
if (menu && triggers.length) {
  const positionMenu = () => {
    const header = document.querySelector('.header');
    if (header) document.documentElement.style.setProperty('--menu-top', Math.round(header.getBoundingClientRect().bottom) + 'px');
  };
  const setOpen = opened => {
    menu.classList.toggle('open', opened);
    triggers.forEach(trigger => {
      trigger.setAttribute('aria-expanded', String(opened));
      trigger.classList.toggle('current', opened && trigger.classList.contains('bottom-category'));
    });
    document.body.classList.toggle('menu-open', opened);
    if (opened) positionMenu();
  };
  triggers.forEach(trigger => trigger.addEventListener('click', event => {
    event.preventDefault();
    setOpen(!menu.classList.contains('open'));
  }));
  document.addEventListener('click', event => {
    if (!menu.contains(event.target) && !triggers.some(trigger => trigger.contains(event.target))) setOpen(false);
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && menu.classList.contains('open')) {
      setOpen(false);
      triggers.find(trigger => trigger.offsetParent !== null)?.focus();
    }
  });
  window.addEventListener('resize', positionMenu);
  window.addEventListener('scroll', () => {
    if (document.body.classList.contains('menu-open')) positionMenu();
  }, {passive:true});
}

// Shared category mobile navigation points to the prototype cart.
document.querySelectorAll('.mobile-bottom a').forEach(a=>{if(a.textContent.includes('سبد خرید')&&a.getAttribute('href')==='women.html')a.setAttribute('href','../cart.html')});

// Shared order for every existing category header, preserving original link nodes.
;(()=>{document.querySelectorAll('.main-nav,.subnav,.head-links,.menu').forEach(nav=>{const items=[...nav.children].filter(x=>x.matches('a.nav-choice'));const get=name=>items.find(a=>a.getAttribute('href')?.split('/').pop()===name+'.html');const w=get('women'),winter=get('winter-sets'),outlet=get('outlet');if(!w||!winter||!outlet)return;const label=winter.lastElementChild;if(label)label.textContent='ست زمستانی';outlet.classList.add('nav-outlet');w.after(winter);winter.after(outlet)})})();
