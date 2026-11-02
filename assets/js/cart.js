/* Carrinho: o estado vive no servidor (sessão PHP); aqui só desenhamos a gaveta */
(function(){
  'use strict';
  const { euro } = window.CS;
  const base = document.querySelector('meta[name="cs-base"]').content;
  const csrf = document.querySelector('meta[name="cs-csrf"]').content;

  const itemsEl = document.getElementById('cartItems');
  const footEl  = document.getElementById('cartFoot');
  const totalEl = document.getElementById('cartTotal');
  const countEl = document.getElementById('cartCount');
  const noteEl  = document.getElementById('cartNote');
  const overlay = document.getElementById('overlay');
  const drawer  = document.getElementById('cartDrawer');

  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  async function api(action, data){
    try{
      const r = await fetch(base + '/api/cart.php', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
        body: JSON.stringify(Object.assign({action}, data || {}))
      });
      return await r.json();
    }catch(e){ return { ok:false, error:'Sem ligação ao servidor.' }; }
  }

  function render(cart, bumpIt){
    countEl.textContent = cart.count;
    if(bumpIt){ countEl.classList.remove('bump'); void countEl.offsetWidth; countEl.classList.add('bump'); }

    if(!cart.items.length){
      itemsEl.innerHTML = '<div class="cart-empty">O carrinho está vazio.<br>Adiciona umas luvas à altura do jogo.</div>';
      footEl.style.display = 'none';
      return;
    }
    footEl.style.display = 'block';
    itemsEl.innerHTML = cart.items.map(i => `
      <div class="cart-item">
        <div class="thumb">${i.image ? `<img src="${esc(i.image)}" alt="">` : ''}</div>
        <div class="cart-item-info">
          <span class="name">${esc(i.name)}</span>
          <span class="meta">Corte ${esc(i.cut)}, ${esc(i.color_name)}, tam. ${i.size}</span>
          <div class="qty-row">
            <button data-act="dec" data-key="${esc(i.key)}" aria-label="Menos um">−</button>
            <span>${i.qty}</span>
            <button data-act="inc" data-key="${esc(i.key)}" aria-label="Mais um"${i.qty >= i.max ? ' disabled' : ''}>+</button>
          </div>
          <button class="remove-link" data-act="rm" data-key="${esc(i.key)}">Remover</button>
        </div>
        <div class="cart-item-price">${euro(i.line_total)}</div>
      </div>`).join('');
    totalEl.textContent = euro(cart.subtotal);

    let note;
    if(cart.shipping === 0) note = 'Portes grátis nesta encomenda.';
    else note = 'Portes: ' + euro(cart.shipping) + '. Faltam ' + euro(cart.freeFrom - cart.subtotal) + ' para portes grátis.';
    noteEl.textContent = cart.notice || note;
  }

  function openDrawer(){
    drawer.classList.add('open'); overlay.classList.add('open');
    drawer.removeAttribute('inert'); drawer.setAttribute('aria-hidden','false');
  }
  function closeDrawer(){
    drawer.classList.remove('open'); overlay.classList.remove('open');
    drawer.setAttribute('inert',''); drawer.setAttribute('aria-hidden','true');
  }

  itemsEl.addEventListener('click', async e => {
    const btn = e.target.closest('[data-act]');
    if(!btn) return;
    const key = btn.dataset.key;
    let cart;
    if(btn.dataset.act === 'inc') cart = await api('change', { key, delta:1 });
    if(btn.dataset.act === 'dec') cart = await api('change', { key, delta:-1 });
    if(btn.dataset.act === 'rm')  cart = await api('remove', { key });
    if(cart && cart.ok) render(cart);
  });
  document.getElementById('openCart').addEventListener('click', openDrawer);
  document.getElementById('closeCart').addEventListener('click', closeDrawer);
  overlay.addEventListener('click', closeDrawer);
  document.addEventListener('keydown', e => { if(e.key === 'Escape') closeDrawer(); });

  window.CSCart = {
    async add(productId, colorId, size, qty){
      const cart = await api('add', { product_id:productId, color_id:colorId, size, qty });
      if(!cart.ok){ alert(cart.error || 'Não foi possível adicionar ao carrinho.'); return false; }
      render(cart, true); openDrawer();
      return true;
    }
  };

  api('get').then(cart => { if(cart.ok) render(cart); });
})();
