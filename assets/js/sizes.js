/* Calculadora de tamanhos — código original */
(function(){
  "use strict";
  const { PINK, clamp, gloveSVG } = window.CS;
  const handInput = document.getElementById('handInput');
  const handRange = document.getElementById('handRange');
  const sizeBig = document.getElementById('sizeBig');
  const sizeGlove = document.getElementById('sizeGlove');
  const sizeRows = Array.from(document.querySelectorAll('#sizeTable tbody tr'));
  sizeGlove.innerHTML = gloveSVG(PINK, null);

  function sizeFor(cm){
    if(cm < 16.5) return 4; if(cm < 18.5) return 5; if(cm < 20.5) return 6;
    if(cm < 22.5) return 7; if(cm < 24.5) return 8; if(cm < 26) return 9; return 10;
  }
  function setHand(cm, from){
    cm = clamp(cm, 10, 30);
    const s = sizeFor(cm);
    sizeBig.textContent = s;
    sizeGlove.style.setProperty('--s', (0.6 + (s - 4) * 0.08).toFixed(2));
    sizeRows.forEach(r => r.classList.toggle('active', r.dataset.sizes.split(',').includes(String(s))));
    if(from !== 'num') handInput.value = cm;
    if(from !== 'range') handRange.value = clamp(cm, 14, 28);
  }
  handInput.addEventListener('input', () => { const v = parseFloat(handInput.value); if(!isNaN(v) && v > 0) setHand(v,'num'); });
  handRange.addEventListener('input', () => setHand(parseFloat(handRange.value),'range'));
  setHand(21);
})();
