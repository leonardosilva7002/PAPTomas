/* Comportamento comum a todas as páginas da loja */
(function(){
  'use strict';
  const CS = window.CS;
  const base = document.querySelector('meta[name="cs-base"]').content;
  const csrf = document.querySelector('meta[name="cs-csrf"]').content;
  const header = document.getElementById('siteHeader');
  const hasHero = !!document.getElementById('hero');

  CS.hydrate();

  /* ---------- cabeçalho transparente só no topo da página inicial ---------- */
  function updateHeader(){
    header.classList.toggle('solid', !hasHero || window.scrollY > 40 || header.classList.contains('nav-open'));
  }
  window.addEventListener('scroll', updateHeader, { passive:true });
  updateHeader();

  /* ---------- menu móvel ---------- */
  const menuBtn = document.getElementById('menuBtn');
  function setNav(open){
    header.classList.toggle('nav-open', open);
    menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    updateHeader();
  }
  menuBtn.addEventListener('click', () => setNav(!header.classList.contains('nav-open')));
  document.querySelectorAll('#mainNav a').forEach(a => a.addEventListener('click', () => setNav(false)));
  document.addEventListener('keydown', e => { if(e.key === 'Escape') setNav(false); });

  /* ---------- botão "Adicionar" dos cartões de produto ---------- */
  document.addEventListener('click', async e => {
    const btn = e.target.closest('.add-btn[data-product-id]');
    if(!btn || btn.disabled) return;
    const size = parseInt(btn.parentElement.querySelector('.size-select').value, 10);
    const ok = await window.CSCart.add(+btn.dataset.productId, +btn.dataset.colorId, size, 1);
    if(!ok) return;
    btn.textContent = 'Adicionado ✓'; btn.classList.add('added');
    setTimeout(() => { btn.textContent = 'Adicionar'; btn.classList.remove('added'); }, 1200);
  });

  /* ---------- favoritos ---------- */
  document.addEventListener('click', async e => {
    const btn = e.target.closest('[data-wish]');
    if(!btn) return;
    try{
      const r = await fetch(base + '/api/wishlist.php', {
        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
        body: JSON.stringify({ product_id:+btn.dataset.wish })
      });
      const j = await r.json();
      if(j.ok) document.querySelectorAll('[data-wish="' + btn.dataset.wish + '"]').forEach(b => b.setAttribute('aria-pressed', j.on ? 'true' : 'false'));
      else if(j.login) location.href = j.login + '?voltar=' + encodeURIComponent(location.pathname + location.search);
      else alert(j.error);
    }catch(err){ alert('Sem ligação ao servidor. Tenta novamente.'); }
  });

  /* ---------- newsletter ---------- */
  const form = document.getElementById('newsletterForm');
  if(form){
    const formMsg = document.getElementById('formMsg');
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const email = document.getElementById('newsletterEmail').value.trim();
      try{
        const r = await fetch(base + '/api/newsletter.php', {
          method:'POST', headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
          body: JSON.stringify({ email })
        });
        const j = await r.json();
        formMsg.textContent = j.ok ? j.message : j.error;
        if(j.ok) form.reset();
      }catch(err){ formMsg.textContent = 'Sem ligação ao servidor. Tenta novamente.'; }
    });
  }

  /* ---------- página de produto ---------- */
  const detail = document.getElementById('productDetail');
  if(detail){
    const productId = +detail.dataset.productId;
    const addBig = document.getElementById('addBig');
    const stockNote = document.getElementById('stockNote');
    const qtyEl = document.getElementById('qtyValue');
    let color = { id:+detail.dataset.colorId, hex:detail.dataset.hex, name:detail.dataset.colorName };
    let size = parseInt(detail.dataset.size, 10) || 0;
    let stock = parseInt(detail.dataset.stock, 10) || 0;
    let qty = 1;

    function updateStock(){
      qty = Math.min(qty, Math.max(1, stock)); qtyEl.textContent = qty;
      stockNote.textContent = stock > 0 && stock <= 3 ? 'Últimas ' + stock + ' unidades neste tamanho.' : '';
    }
    updateStock();

    /* galeria da cor escolhida: miniaturas, setas, teclado e deslizar no telemóvel */
    const gallery = JSON.parse(document.getElementById('galleryData').textContent);
    const thumbs = document.getElementById('thumbs'), mainImg = document.getElementById('pImg'), noImg = document.getElementById('pNoImg');
    const prevB = document.getElementById('galPrev'), nextB = document.getElementById('galNext'), count = document.getElementById('galCount');
    let list = [], cur = 0;
    function renderGallery(){
      const has = list.length > 0, multi = list.length > 1;
      mainImg.hidden = !has; noImg.hidden = has;
      if(has) mainImg.src = list[cur];
      prevB.hidden = nextB.hidden = count.hidden = thumbs.hidden = !multi;
      count.textContent = (cur + 1) + ' / ' + list.length;
      thumbs.innerHTML = '';
      if(multi) list.forEach((src, i) => {
        const b = document.createElement('button'); b.type = 'button'; b.className = i === cur ? 'selected' : '';
        b.setAttribute('aria-label', 'Ver imagem ' + (i + 1));
        const im = document.createElement('img'); im.src = src; im.alt = '';
        b.appendChild(im); b.addEventListener('click', () => show(i)); thumbs.appendChild(b);
      });
    }
    function show(i){ cur = (i + list.length) % list.length; renderGallery(); }
    function setGallery(colorId){ list = gallery[colorId] || []; cur = 0; renderGallery(); }
    prevB.addEventListener('click', () => show(cur - 1));
    nextB.addEventListener('click', () => show(cur + 1));
    document.addEventListener('keydown', e => {
      if(list.length < 2 || /INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName)) return;
      if(e.key === 'ArrowLeft') show(cur - 1);
      if(e.key === 'ArrowRight') show(cur + 1);
    });
    let x0 = null;
    const stageEl = document.getElementById('pStage');
    stageEl.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive:true });
    stageEl.addEventListener('touchend', e => {
      if(x0 === null || list.length < 2) return;
      const dx = e.changedTouches[0].clientX - x0; x0 = null;
      if(Math.abs(dx) > 40) show(cur + (dx < 0 ? 1 : -1));
    });
    setGallery(color.id);

    detail.querySelectorAll('#colorSwatches .swatch').forEach(sw => sw.addEventListener('click', () => {
      detail.querySelectorAll('#colorSwatches .swatch').forEach(s => s.classList.remove('selected'));
      sw.classList.add('selected');
      color = { id:+sw.dataset.colorId, hex:sw.dataset.hex, name:sw.dataset.name };
      document.getElementById('colorValue').textContent = color.name;
      setGallery(color.id);
    }));
    detail.querySelectorAll('#sizePills .size-pill:not([disabled])').forEach(pill => pill.addEventListener('click', () => {
      detail.querySelectorAll('#sizePills .size-pill').forEach(p => p.classList.remove('selected'));
      pill.classList.add('selected');
      size = parseInt(pill.dataset.size, 10); stock = parseInt(pill.dataset.stock, 10);
      document.getElementById('sizeValue').textContent = 'Tam. ' + size;
      updateStock();
    }));
    document.getElementById('qtyStepper').addEventListener('click', e => {
      const b = e.target.closest('button'); if(!b) return;
      if(b.dataset.act === 'inc') qty = Math.min(qty + 1, stock);
      if(b.dataset.act === 'dec') qty = Math.max(1, qty - 1);
      qtyEl.textContent = qty;
    });
    addBig.addEventListener('click', async () => {
      if(!size) return;
      const ok = await window.CSCart.add(productId, color.id, size, qty);
      if(!ok) return;
      addBig.textContent = 'Adicionado ✓'; addBig.classList.add('added');
      setTimeout(() => { addBig.textContent = 'Adicionar ao carrinho'; addBig.classList.remove('added'); }, 1300);
    });
  }

  /* ---------- arranque: espera pelas fontes e dispara a entrada orquestrada ---------- */
  function go(){
    if(document.documentElement.classList.contains('ready')) return;
    document.documentElement.classList.add('ready');
    if(hasHero && CS.initHero) CS.initHero();
  }
  const fontsReady = document.fonts && document.fonts.load
    ? Promise.all([document.fonts.load('900 100px "Big Shoulders Display"'), document.fonts.load('400 16px "Schibsted Grotesk"')])
    : Promise.resolve();
  Promise.race([fontsReady, new Promise(r => setTimeout(r, 1500))]).then(go, go);
})();
