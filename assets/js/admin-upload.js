/* Gestor — imagens por cor (arrastar e largar).
   Cada ".color-block" tem a sua caixa. Em cada uma:
   - os ficheiros juntam-se (não substituem a escolha anterior)
   - fotos grandes são otimizadas no browser para caberem nos limites do PHP
   - pré-visualização com × para retirar cada imagem */
(function(){
  'use strict';
  const form = document.getElementById('productForm');
  if(!form) return;
  const FILE_MAX = +form.dataset.fileMax, POST_MAX = +form.dataset.postMax, MAX_PER_COLOR = +form.dataset.maxImages;
  const OK_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
  const mb = n => (n / 1048576).toFixed(1).replace('.', ',') + ' MB';

  /* tamanho-alvo por foto: cabe no limite do ficheiro e (contando ~12 fotos) no limite do pedido */
  const TARGET = Math.max(150 * 1024, Math.min(FILE_MAX * 0.9, 1.5 * 1048576, (POST_MAX * 0.8) / 12));

  function decode(file){
    if(window.createImageBitmap) return createImageBitmap(file);
    return new Promise((res, rej) => { const i = new Image(); i.onload = () => res(i); i.onerror = rej; i.src = URL.createObjectURL(file); });
  }
  const toBlob = (cv, q) => new Promise(r => cv.toBlob(r, 'image/jpeg', q));

  /* devolve o File original se já for pequeno; senão uma versão JPEG otimizada */
  async function optimise(file){
    const bmp = await decode(file);                  // falha se o browser não perceber o formato (ex.: HEIC)
    const w0 = bmp.width, h0 = bmp.height;
    if(OK_TYPES.includes(file.type) && file.size <= TARGET && Math.max(w0, h0) <= 2400){ if(bmp.close) bmp.close(); return file; }
    let scale = Math.min(1, 2000 / Math.max(w0, h0)), blob = null;
    for(let round = 0; round < 8; round++){
      const cv = document.createElement('canvas');
      cv.width = Math.round(w0 * scale); cv.height = Math.round(h0 * scale);
      const ctx = cv.getContext('2d');
      ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
      ctx.drawImage(bmp, 0, 0, cv.width, cv.height);
      for(const q of [0.88, 0.78, 0.68, 0.58]){ blob = await toBlob(cv, q); if(blob && blob.size <= TARGET) break; }
      if(blob && blob.size <= TARGET) break;
      scale *= 0.85;
    }
    if(bmp.close) bmp.close();
    if(!blob || blob.size > FILE_MAX) throw new Error('size');
    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
  }

  function initBlock(block){
    if(block._dz) return;
    const zone = block.querySelector('.dropzone'), input = block.querySelector('.dz-input');
    const box = block.querySelector('.img-preview'), msg = block.querySelector('.dz-msg');
    const state = block._dz = { items: [], pending: 0 };
    const say = (t, bad) => { msg.textContent = t || ''; msg.classList.toggle('bad', !!bad); };

    const existing = () => block.querySelectorAll('.img-card').length - block.querySelectorAll('input[name="remove_img[]"]:checked').length;
    const slotsLeft = () => MAX_PER_COLOR - existing() - state.items.length - state.pending;

    function sync(){
      const dt = new DataTransfer();
      state.items.forEach(it => dt.items.add(it.file));
      input.files = dt.files;
      box.innerHTML = '';
      state.items.forEach((it, i) => {
        const d = document.createElement('div'); d.className = 'pv';
        const img = document.createElement('img'); img.src = it.url; img.alt = it.name;
        const b = document.createElement('button'); b.type = 'button'; b.className = 'pv-x'; b.setAttribute('aria-label', 'Retirar ' + it.name); b.textContent = '×';
        b.addEventListener('click', () => { URL.revokeObjectURL(it.url); state.items.splice(i, 1); sync(); say(''); });
        const s = document.createElement('span'); s.textContent = mb(it.file.size);
        d.append(img, b, s); box.appendChild(d);
      });
    }

    async function addFiles(list){
      const files = Array.from(list).filter(f => f.type.startsWith('image/') || /\.(jpe?g|png|webp|heic|heif|avif|gif|bmp)$/i.test(f.name));
      if(!files.length){ say('Isso não parece ser uma imagem. Usa JPG, PNG ou WebP.', true); return; }
      const problems = [];
      for(const f of files){
        if(slotsLeft() <= 0){ problems.push('Limite de ' + MAX_PER_COLOR + ' imagens por cor atingido.'); break; }
        state.pending++; say('A preparar as imagens…');
        try{
          const out = await optimise(f);
          state.pending--;
          state.items.push({ file: out, url: URL.createObjectURL(out), name: out.name });
          sync();
        }catch(e){
          state.pending--;
          problems.push('Não consegui usar «' + f.name + '». Converte-a para JPG ou PNG e tenta de novo.');
        }
      }
      sync();   // garante que só seguem as imagens já otimizadas
      say(problems.length ? problems.join(' ') : (state.items.length + ' imagem(ns) pronta(s) a guardar.'), problems.length > 0);
    }

    zone.addEventListener('click', () => input.click());
    zone.addEventListener('keydown', e => { if(e.key === 'Enter' || e.key === ' '){ e.preventDefault(); input.click(); } });
    input.addEventListener('change', () => addFiles(Array.from(input.files)));
    ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('over'); }));
    zone.addEventListener('drop', e => { if(e.dataTransfer && e.dataTransfer.files.length) addFiles(e.dataTransfer.files); });
  }

  form.querySelectorAll('.color-block').forEach(initBlock);
  window.CSUpload = { initBlock };

  // largar uma imagem fora de uma caixa não faz o browser abri-la noutro separador
  ['dragover', 'drop'].forEach(ev => window.addEventListener(ev, e => { if(!e.target.closest || !e.target.closest('.dropzone')) e.preventDefault(); }));

  /* antes de guardar */
  form.addEventListener('submit', e => {
    const blocks = Array.from(form.querySelectorAll('.color-block'));
    if(blocks.some(b => b._dz && b._dz.pending > 0)){ e.preventDefault(); alert('Aguarda um segundo: ainda estou a preparar as imagens.'); return; }
    const total = blocks.reduce((n, b) => n + (b._dz ? b._dz.items.reduce((m, it) => m + it.file.size, 0) : 0), 0);
    if(total > POST_MAX * 0.9){
      e.preventDefault();
      alert('As imagens somam ' + mb(total) + ' e o servidor aceita ' + mb(POST_MAX) + ' por envio. Retira algumas e guarda em duas vezes.');
    }
  });
})();
