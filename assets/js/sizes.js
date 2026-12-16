/* Calculadora de tamanhos: as medidas vêm da tabela da página (configurável no gestor) */
(function(){
  "use strict";
  const { PINK, clamp, gloveSVG } = window.CS;
  const handInput = document.getElementById('handInput');
  const handRange = document.getElementById('handRange');
  const sizeBig = document.getElementById('sizeBig');
  const sizeGlove = document.getElementById('sizeGlove');
  const rows = Array.from(document.querySelectorAll('#sizeTable tbody tr'));
  if(!handInput || !rows.length) return;
  sizeGlove.innerHTML = gloveSVG(PINK, null);

  function setHand(cm, from){
    cm = clamp(cm, 5, 40);
    // o maior tamanho cujo mínimo (com meio centímetro de folga) a mão já atinge
    let i = 0;
    rows.forEach((r, k) => { if(cm >= parseFloat(r.dataset.min) - 0.5) i = k; });
    sizeBig.textContent = rows[i].dataset.size;
    sizeGlove.style.setProperty('--s', Math.min(1.1, 0.6 + i * 0.08).toFixed(2));
    rows.forEach((r, k) => r.classList.toggle('active', k === i));
    if(from !== 'num') handInput.value = cm;
    if(from !== 'range') handRange.value = cm;
  }
  handInput.addEventListener('input', () => { const v = parseFloat(handInput.value); if(!isNaN(v) && v > 0) setHand(v,'num'); });
  handRange.addEventListener('input', () => setHand(parseFloat(handRange.value),'range'));
  setHand(21);
})();
