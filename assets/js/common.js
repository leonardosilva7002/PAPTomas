/* Luva, bola e cores — partilhado por todas as páginas (extraído do projeto original) */
window.CS = (function(){
  "use strict";
  const INK = '#15103D', PINK = '#FF3D8B';
  const clamp = (v,a,b) => Math.max(a, Math.min(b, v));

  /* =========================================================
     Luva e bola — desenhadas uma só vez, usadas em SVG e canvas
     ========================================================= */
  // ['r', x, y, w, h, raio]  |  ['l', x1, y1, x2, y2, espessura]
  const GL = {
    base:[
      ['r',21,16,14,50,7],['r',36,7,14,58,7],['r',51,9,14,56,7],['r',66,20,13,46,6.5],
      ['r',21,48,58,52,16],['l',24,84,7,56,14],['r',27,96,46,22,6]
    ],
    inner:[
      ['r',24,19,8,44,4],['r',39,10,8,52,4],['r',54,12,8,50,4],['r',69,23,7,40,3.5],
      ['r',24,51,52,38,11],['l',24,82,10,58,8]
    ],
    strap:['r',27,104,46,7,3],
    dots:[[36,68],[50,68],[64,68],[36,80],[50,80],[64,80]]
  };
  const LATEX = '#FBFAFF';

  function svgShape(sh, fill, stroke, grow){
    if(sh[0]==='r'){
      const [,x,y,w,h,r] = sh;
      return `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${r}" fill="${fill}"${stroke?` stroke="${stroke}" stroke-width="6" stroke-linejoin="round"`:''}/>`;
    }
    const [,x1,y1,x2,y2,w] = sh;
    return `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${stroke||fill}" stroke-width="${w+(grow||0)}" stroke-linecap="round"/>`;
  }
  function gloveSVG(color, outline){
    let o = '';
    if(outline) o += GL.base.map(sh => sh[0]==='r' ? svgShape(sh,outline,outline) : svgShape(sh,outline,outline,6)).join('');
    o += GL.base.map(sh => svgShape(sh,color)).join('');
    o += GL.inner.map(sh => svgShape(sh,LATEX)).join('');
    o += svgShape(GL.strap,'#fff');
    o += GL.dots.map(d => `<circle cx="${d[0]}" cy="${d[1]}" r="1.7" fill="${INK}" opacity=".22"/>`).join('');
    return `<svg viewBox="-4 -4 108 132" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${o}</svg>`;
  }

  // Bola: pentágono central + 5 raios + 5 manchas
  function polar(r, deg){ const a = deg*Math.PI/180; return [r*Math.cos(a), r*Math.sin(a)]; }
  const BALL_SVG = (function(){
    let s = `<svg viewBox="-50 -50 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle r="46" fill="#fff" stroke="${INK}" stroke-width="5"/>`;
    const pent = [0,1,2,3,4].map(k => polar(17, -90+72*k).join(',')).join(' ');
    s += `<polygon points="${pent}" fill="${INK}"/>`;
    for(let k=0;k<5;k++){
      const a = -90+72*k, v = polar(17,a), t = polar(31,a), p1 = polar(44,a-16), p2 = polar(44,a+16);
      s += `<line x1="${v[0]}" y1="${v[1]}" x2="${t[0]}" y2="${t[1]}" stroke="${INK}" stroke-width="3.5"/>`;
      s += `<polygon points="${p1.join(',')} ${t.join(',')} ${p2.join(',')}" fill="${INK}"/>`;
    }
    return s + '</svg>';
  })();

  const LINES_SVG = `<svg class="stage-lines" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
    <g fill="none" stroke="#fff" stroke-opacity=".17" stroke-width="1.4" vector-effect="non-scaling-stroke">
      <path vector-effect="non-scaling-stroke" d="M0 14H100M20 14V32H80V14M-5 14V60H105V14M33 60A20 20 0 0 0 67 60"/>
    </g>
    <circle cx="50" cy="46" r="1.2" fill="#fff" fill-opacity=".3"/>
  </svg>`;

  /* ---------- cores ---------- */
  function hexToRgb(h){ h = h.replace('#',''); return [0,2,4].map(i => parseInt(h.substr(i,2),16)); }
  function mix(a,b,t){
    const A = hexToRgb(a), B = hexToRgb(b);
    return '#' + A.map((v,i) => Math.round(v*(1-t)+B[i]*t).toString(16).padStart(2,'0')).join('');
  }
  const stageBg = hex => mix(hex, INK, 0.74);
  const euro = n => n.toFixed(2).replace(".", ",") + " €";

  /* Preenche os marcadores [data-glove], [data-ball], [data-lines] que o PHP deixa no HTML */
  function hydrate(root){
    (root || document).querySelectorAll("[data-glove]").forEach(el => { if(!el.firstChild) el.innerHTML = gloveSVG(el.dataset.glove, el.dataset.outline || null); });
    (root || document).querySelectorAll("[data-ball]").forEach(el => { if(!el.firstChild) el.innerHTML = BALL_SVG; });
    (root || document).querySelectorAll("[data-lines]").forEach(el => { if(!el.firstChild) el.outerHTML = LINES_SVG; });
  }
  return { INK, PINK, GL, LATEX, polar, clamp, gloveSVG, BALL_SVG, LINES_SVG, stageBg, euro, hydrate };
})();
