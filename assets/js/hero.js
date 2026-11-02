/* Hero interativo (baliza vista de cima) — código original */
(function(){
  "use strict";
  const { INK, PINK, GL, LATEX, polar, clamp } = window.CS;
  function initHero(){
    const hero = document.getElementById('hero');
    const cv = document.getElementById('pitch');
    const ctx = cv.getContext('2d');
    const hudSaves = document.getElementById('hudSaves');
    const hudGoals = document.getElementById('hudGoals');
    const hudMsg = document.getElementById('hudMsg');
    const hudHint = document.getElementById('hudHint');
    const popLayer = document.getElementById('popLayer');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const coarse = window.matchMedia('(hover: none)').matches;
    hudHint.textContent = coarse ? 'Arrasta o dedo para defender.' : 'Mexe o rato para defender.';

    let W = 0, H = 0, dpr = 1, L = {};
    const ease = t => 1 - Math.pow(1 - t, 3);
    const prog = (T, start, dur) => clamp((T - start) / dur, 0, 1);

    function layout(){
      const r = hero.getBoundingClientRect();
      W = r.width; H = r.height;
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
      const wide = W >= 900;
      const G = wide ? clamp(W * 0.26, 300, 400) : clamp(W * 0.46, 170, 260);
      const cx = wide ? W * 0.70 : W * 0.5;
      const netD = G * 0.17;
      const goalY = (wide ? 128 : 108) + netD;
      const spotD = Math.min(G * (wide ? 1.05 : 0.95), (H - goalY) * (wide ? 0.5 : 0.34));
      L = {
        wide, G, cx, netD, goalY, spotD, spotY: goalY + spotD,
        sixW: G * 2.5, sixD: spotD * 0.5,
        penW: G * 5.5, penD: spotD * 1.5, arcR: spotD * 0.83,
        gh: G * 0.52, br: G * 0.05
      };
      if(!glove.init){ glove.x = cx; glove.y = goalY + G * 0.16; glove.init = true; }
      else { glove.x = clamp(glove.x, cx - G, cx + G); glove.y = goalY + G * 0.16; }
    }

    /* ---------- estado ---------- */
    const glove = { x:0, y:0, rot:0, sq:1, init:false };
    let ball = null, spawnT = 1.15, nextShot = 1.75, shots = 0;
    const parts = [], rings = [], ripples = [];
    let saves = 0, goals = 0, flash = 0, msgTimer = 0;
    let userControl = false, lastMove = -99, ptr = { x:0, y:0 };
    let T0 = 0, last = 0, running = false, raf = 0;
    const nowT = () => (performance.now() - T0) / 1000;

    /* ---------- HUD / pops ---------- */
    function bumpHud(el, v){
      el.textContent = String(v).padStart(2,'0');
      el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump');
    }
    function say(text){
      hudMsg.textContent = text; hudMsg.classList.add('show');
      clearTimeout(msgTimer); msgTimer = setTimeout(() => hudMsg.classList.remove('show'), 2600);
    }
    function pop(text, x, y, bad){
      const s = document.createElement('span');
      s.className = 'pop' + (bad ? ' bad' : '');
      s.textContent = text;
      s.style.left = clamp(x, 90, W - 90) + 'px';
      s.style.top = Math.max(y, 150) + 'px';
      popLayer.appendChild(s);
      s.addEventListener('animationend', () => s.remove());
    }

    /* ---------- lógica ---------- */
    function launch(T){
      const first = shots === 0;
      const tx = first ? L.cx - L.G * 0.22 : L.cx + (Math.random() - 0.5) * L.G * 0.86;
      ball = {
        x:L.cx, y:L.spotY, sx:L.cx, sy:L.spotY, tx, ty:L.goalY, t:0,
        dur: first ? 1.15 : Math.max(0.85, 1.35 - saves * 0.02) + Math.random() * 0.2,
        rot:0, spin:(Math.random() < .5 ? -1 : 1) * (9 + Math.random() * 6),
        state:'fly', launchT:T, alpha:1, vx:0, vy:0, hold:0
      };
      shots++;
    }
    function burst(x, y, n){
      for(let i = 0; i < n; i++){
        const a = Math.random() * Math.PI * 2, sp = 90 + Math.random() * 260;
        parts.push({ x, y, vx:Math.cos(a) * sp, vy:Math.sin(a) * sp, life:0, max:0.5 + Math.random() * 0.4,
                     size:2 + Math.random() * 4, color: Math.random() < .3 ? PINK : '#fff' });
      }
    }
    const SAYS = ['Defendido!', 'Agarrou!', 'Nem pensar.', 'Fica por aqui.'];
    function save(T){
      ball.state = 'rebound';
      const a = Math.PI / 2 + (Math.random() - 0.5) * 1.5, sp = 380 + Math.random() * 160;
      ball.vx = Math.cos(a) * sp; ball.vy = Math.sin(a) * sp;
      rings.push({ x:ball.x, y:ball.y, t:T });
      burst(ball.x, ball.y, saves === 0 ? 26 : 14);
      glove.sq = 1.2;
      flash = saves === 0 ? 0.32 : 0.12;
      saves++; bumpHud(hudSaves, saves);
      pop(saves === 1 ? 'Defendido!' : SAYS[Math.floor(Math.random() * SAYS.length)], ball.x, ball.y - 40);
    }
    function conceded(T){
      ball.state = 'net'; ball.vy = -150; ball.hold = 0;
      ripples.push({ x:ball.x, y:L.goalY, t:T, amp:15 });
      goals++; bumpHud(hudGoals, goals);
      pop('Golo…', ball.x, L.goalY + 70, true);
      say('Com as luvas certas, isto não acontecia. Tenta outra vez.');
    }

    function update(dt, T){
      const userActive = userControl && (T - lastMove) < 3.2;
      let tx, ty;
      if(userActive){
        tx = clamp(ptr.x, L.cx - L.G * 0.62, L.cx + L.G * 0.62);
        ty = clamp(ptr.y, L.goalY - L.G * 0.02, L.goalY + L.G * 0.7);
      }else if(ball && ball.state === 'fly' && (T - ball.launchT) > 0.22){
        tx = ball.tx; ty = L.goalY + L.G * 0.08;
      }else{
        tx = L.cx + Math.sin(T * 0.9) * L.G * 0.12; ty = L.goalY + L.G * 0.16;
      }
      const k = 1 - Math.exp(-dt * (userActive ? 18 : 9));
      const ox = glove.x;
      glove.x += (tx - glove.x) * k; glove.y += (ty - glove.y) * k;
      const vx = (glove.x - ox) / Math.max(dt, 0.001);
      glove.rot += (clamp(vx * 0.0011, -0.5, 0.5) - glove.rot) * (1 - Math.exp(-dt * 12));
      glove.sq += (1 - glove.sq) * (1 - Math.exp(-dt * 9));
      flash = Math.max(0, flash - dt * 0.9);

      if(!ball && T >= nextShot) launch(T);

      if(ball){
        if(ball.state === 'fly'){
          ball.t += dt / ball.dur;
          const p = Math.min(ball.t, 1);
          ball.x = ball.sx + (ball.tx - ball.sx) * p;
          ball.y = ball.sy + (ball.ty - ball.sy) * p;
          ball.rot += ball.spin * dt;
          if(Math.hypot(ball.x - glove.x, ball.y - glove.y) < L.gh * 0.38 + L.br * 0.6) save(T);
          else if(p >= 1) conceded(T);
        }else if(ball.state === 'rebound'){
          ball.x += ball.vx * dt; ball.y += ball.vy * dt;
          const f = Math.exp(-dt * 1.6); ball.vx *= f; ball.vy *= f;
          ball.rot += ball.spin * dt * 0.5; ball.alpha -= dt * 0.95;
          if(ball.alpha <= 0){ ball = null; spawnT = T; nextShot = T + 0.8 + Math.random() * 0.5; }
        }else if(ball.state === 'net'){
          ball.y += ball.vy * dt; ball.vy *= Math.exp(-dt * 3.2);
          ball.y = Math.max(ball.y, L.goalY - L.netD * 0.78);
          ball.rot += ball.spin * dt * 0.15;
          ball.hold += dt;
          if(ball.hold > 1.0) ball.alpha -= dt * 1.6;
          if(ball.alpha <= 0){ ball = null; spawnT = T; nextShot = T + 0.9; }
        }
      }
      for(let i = parts.length - 1; i >= 0; i--){
        const p = parts[i]; p.life += dt;
        if(p.life > p.max){ parts.splice(i,1); continue; }
        p.x += p.vx * dt; p.y += p.vy * dt; p.vx *= Math.exp(-dt * 3); p.vy *= Math.exp(-dt * 3);
      }
      for(let i = rings.length - 1; i >= 0; i--) if(T - rings[i].t > 0.55) rings.splice(i,1);
      for(let i = ripples.length - 1; i >= 0; i--) if(T - ripples[i].t > 2.4) ripples.splice(i,1);
    }

    /* ---------- desenho ---------- */
    function rr(x, y, w, h, r){
      ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
      ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
    }
    function dashPath(build, len, p){
      if(p <= 0) return;
      ctx.beginPath(); build();
      ctx.setLineDash([len, len]); ctx.lineDashOffset = len * (1 - p);
      ctx.stroke(); ctx.setLineDash([]);
    }
    function drawBall(x, y, r, rot, alpha, scale){
      ctx.save(); ctx.globalAlpha = alpha; ctx.translate(x, y); ctx.scale(scale, scale);
      ctx.fillStyle = 'rgba(21,16,61,.28)';
      ctx.beginPath(); ctx.ellipse(r * 0.35, r * 0.5, r, r * 0.9, 0, 0, 7); ctx.fill();
      ctx.rotate(rot);
      ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(0, 0, r, 0, 7); ctx.fill();
      ctx.fillStyle = INK; ctx.strokeStyle = INK; ctx.lineCap = 'butt';
      const k = r / 50;
      ctx.beginPath();
      for(let i = 0; i < 5; i++){ const v = polar(17 * k, -90 + 72 * i); i ? ctx.lineTo(v[0], v[1]) : ctx.moveTo(v[0], v[1]); }
      ctx.closePath(); ctx.fill();
      for(let i = 0; i < 5; i++){
        const a = -90 + 72 * i, v = polar(17 * k, a), t = polar(31 * k, a), p1 = polar(44 * k, a - 16), p2 = polar(44 * k, a + 16);
        ctx.lineWidth = 3.5 * k; ctx.beginPath(); ctx.moveTo(v[0], v[1]); ctx.lineTo(t[0], t[1]); ctx.stroke();
        ctx.beginPath(); ctx.moveTo(p1[0], p1[1]); ctx.lineTo(t[0], t[1]); ctx.lineTo(p2[0], p2[1]); ctx.closePath(); ctx.fill();
      }
      ctx.lineWidth = Math.max(1.5, r * 0.1); ctx.beginPath(); ctx.arc(0, 0, r - ctx.lineWidth / 2, 0, 7); ctx.stroke();
      ctx.restore();
    }
    function drawGlove(x, y, h, color, rot, sq, alpha){
      const s = h / 180;
      ctx.save(); ctx.globalAlpha = alpha; ctx.translate(x, y); ctx.rotate(rot); ctx.scale(s * sq, s * sq); ctx.translate(-50, -62);
      ctx.lineJoin = 'round'; ctx.lineCap = 'round';
      ctx.shadowColor = 'rgba(21,16,61,.38)'; ctx.shadowBlur = 20; ctx.shadowOffsetY = 12;
      ctx.fillStyle = INK; ctx.strokeStyle = INK;
      GL.base.forEach(sh => {
        ctx.beginPath();
        if(sh[0] === 'r'){ rr(sh[1], sh[2], sh[3], sh[4], sh[5]); ctx.lineWidth = 6; ctx.fill(); ctx.stroke(); }
        else { ctx.moveTo(sh[1], sh[2]); ctx.lineTo(sh[3], sh[4]); ctx.lineWidth = sh[5] + 6; ctx.stroke(); }
      });
      ctx.shadowColor = 'transparent';
      GL.base.forEach(sh => {
        ctx.beginPath();
        if(sh[0] === 'r'){ rr(sh[1], sh[2], sh[3], sh[4], sh[5]); ctx.fillStyle = color; ctx.fill(); }
        else { ctx.moveTo(sh[1], sh[2]); ctx.lineTo(sh[3], sh[4]); ctx.lineWidth = sh[5]; ctx.strokeStyle = color; ctx.stroke(); }
      });
      GL.inner.forEach(sh => {
        ctx.beginPath();
        if(sh[0] === 'r'){ rr(sh[1], sh[2], sh[3], sh[4], sh[5]); ctx.fillStyle = LATEX; ctx.fill(); }
        else { ctx.moveTo(sh[1], sh[2]); ctx.lineTo(sh[3], sh[4]); ctx.lineWidth = sh[5]; ctx.strokeStyle = LATEX; ctx.stroke(); }
      });
      ctx.beginPath(); const st = GL.strap; rr(st[1], st[2], st[3], st[4], st[5]); ctx.fillStyle = '#fff'; ctx.fill();
      ctx.fillStyle = 'rgba(21,16,61,.22)';
      GL.dots.forEach(d => { ctx.beginPath(); ctx.arc(d[0], d[1], 1.7, 0, 7); ctx.fill(); });
      ctx.restore();
    }
    function drawNet(T, a){
      if(a <= 0) return;
      const x0 = L.cx - L.G / 2, x1 = L.cx + L.G / 2, y0 = L.goalY - L.netD, y1 = L.goalY;
      const sig = 2 * Math.pow(L.G * 0.22, 2);
      const disp = (x, y) => {
        let d = 0;
        for(const r of ripples){
          const dt = T - r.t; if(dt < 0) continue;
          const dist = Math.hypot(x - r.x, y - r.y);
          d += r.amp * Math.exp(-dt * 2.6) * Math.exp(-(dist * dist) / sig) * Math.cos(dt * 26 - dist * 0.04);
        }
        const dep = Math.sin(Math.PI * (y1 - y) / (y1 - y0));
        const sid = Math.sin(Math.PI * (x - x0) / (x1 - x0));
        return d * dep * sid;
      };
      ctx.save(); ctx.globalAlpha = a * 0.55; ctx.strokeStyle = '#fff'; ctx.lineWidth = 1;
      const cols = Math.round(L.G / 16), rows = Math.max(3, Math.round(L.netD / 14));
      for(let i = 0; i <= cols; i++){
        const x = x0 + (x1 - x0) * i / cols; ctx.beginPath();
        for(let j = 0; j <= 8; j++){ const y = y0 + (y1 - y0) * j / 8, d = disp(x, y); j ? ctx.lineTo(x, y - d) : ctx.moveTo(x, y - d); }
        ctx.stroke();
      }
      for(let j = 0; j <= rows; j++){
        const y = y0 + (y1 - y0) * j / rows; ctx.beginPath();
        for(let i = 0; i <= cols * 2; i++){ const x = x0 + (x1 - x0) * i / (cols * 2), d = disp(x, y); i ? ctx.lineTo(x, y - d) : ctx.moveTo(x, y - d); }
        ctx.stroke();
      }
      ctx.restore();
    }

    function render(T){
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, W, H);
      const { G, cx, goalY, netD, spotY } = L;

      // riscas do relvado
      const sa = ease(prog(T, 0.05, 0.9));
      ctx.fillStyle = 'rgba(21,16,61,' + (0.12 * sa).toFixed(3) + ')';
      const sh = G * 0.55;
      for(let i = 0; goalY + i * sh < H; i++) if(i % 2 === 1) ctx.fillRect(0, goalY + i * sh, W, sh);

      // linhas de campo (desenham-se à entrada)
      ctx.strokeStyle = 'rgba(255,255,255,.9)'; ctx.lineWidth = Math.max(2, G * 0.007); ctx.lineCap = 'butt'; ctx.lineJoin = 'miter';
      const pg = prog(T, 0.1, 0.7);
      if(pg > 0){ const m = Math.max(cx, W - cx) * ease(pg); ctx.beginPath(); ctx.moveTo(cx - m, goalY); ctx.lineTo(cx + m, goalY); ctx.stroke(); }
      dashPath(() => { ctx.moveTo(cx - L.sixW / 2, goalY); ctx.lineTo(cx - L.sixW / 2, goalY + L.sixD); ctx.lineTo(cx + L.sixW / 2, goalY + L.sixD); ctx.lineTo(cx + L.sixW / 2, goalY); },
               2 * L.sixD + L.sixW, ease(prog(T, 0.25, 0.8)));
      dashPath(() => { ctx.moveTo(cx - L.penW / 2, goalY); ctx.lineTo(cx - L.penW / 2, goalY + L.penD); ctx.lineTo(cx + L.penW / 2, goalY + L.penD); ctx.lineTo(cx + L.penW / 2, goalY); },
               2 * L.penD + L.penW, ease(prog(T, 0.4, 0.9)));
      const dy = L.penD - L.spotD;
      if(dy < L.arcR){
        const dx = Math.sqrt(L.arcR * L.arcR - dy * dy), th0 = Math.atan2(dy, dx);
        dashPath(() => { ctx.arc(cx, spotY, L.arcR, th0, Math.PI - th0); }, L.arcR * (Math.PI - 2 * th0), ease(prog(T, 0.55, 0.8)));
      }
      const ps = ease(prog(T, 0.95, 0.3));
      ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(cx, spotY, G * 0.013 * ps, 0, 7); ctx.fill();

      // rede e baliza
      drawNet(T, ease(prog(T, 0.5, 0.8)));
      const pf = ease(prog(T, 0.15, 0.6));
      if(pf > 0){
        ctx.lineWidth = Math.max(5, G * 0.017); ctx.lineCap = 'round'; ctx.lineJoin = 'round';
        dashPath(() => { ctx.moveTo(cx - G / 2, goalY); ctx.lineTo(cx - G / 2, goalY - netD); ctx.lineTo(cx + G / 2, goalY - netD); ctx.lineTo(cx + G / 2, goalY); },
                 2 * netD + G, pf);
        ctx.beginPath(); ctx.moveTo(cx - G / 2, goalY); ctx.lineTo(cx - G / 2 + G * pf, goalY); ctx.stroke();
      }

      // bola parada na marca
      const spawnP = ease(prog(T, spawnT, 0.3));
      if(!ball && spawnP > 0) drawBall(cx, spotY, L.br, 0.4, 1, spawnP);

      // anéis e partículas
      rings.forEach(r => {
        const p = (T - r.t) / 0.55;
        ctx.strokeStyle = 'rgba(255,255,255,' + (0.85 * (1 - p)).toFixed(3) + ')'; ctx.lineWidth = 3 * (1 - p) + 1;
        ctx.beginPath(); ctx.arc(r.x, r.y, G * 0.08 + ease(p) * G * 0.34, 0, 7); ctx.stroke();
      });
      parts.forEach(p => {
        ctx.globalAlpha = 1 - p.life / p.max; ctx.fillStyle = p.color;
        ctx.beginPath(); ctx.arc(p.x, p.y, p.size, 0, 7); ctx.fill();
      });
      ctx.globalAlpha = 1;

      if(ball) drawBall(ball.x, ball.y, L.br, ball.rot, ball.alpha, 1);

      // luva
      const gi = ease(prog(T, 0.9, 0.7));
      if(gi > 0) drawGlove(glove.x, glove.y - (1 - gi) * 90, L.gh, PINK, glove.rot, glove.sq * (0.7 + 0.3 * gi), gi);

      if(flash > 0){ ctx.fillStyle = 'rgba(255,255,255,' + flash.toFixed(3) + ')'; ctx.fillRect(0, 0, W, H); }
    }

    /* ---------- ciclo ---------- */
    function frame(now){
      if(!running) return;
      const dt = Math.min(0.05, (now - last) / 500); last = now;
      const T = (now - T0) / 1000;
      update(dt, T); render(T);
      raf = requestAnimationFrame(frame);
    }
    function start(){ if(running || reduce) return; running = true; last = performance.now(); raf = requestAnimationFrame(frame); }
    function stop(){ running = false; cancelAnimationFrame(raf); }

    function onPointer(e){
      const r = hero.getBoundingClientRect();
      ptr.x = e.clientX - r.left; ptr.y = e.clientY - r.top;
      userControl = true; lastMove = nowT();
      hudHint.classList.add('gone');
    }
    hero.addEventListener('pointermove', onPointer);
    hero.addEventListener('pointerdown', onPointer);

    T0 = performance.now();
    layout();
    if(reduce){
      spawnT = 0; render(10);
      new ResizeObserver(() => { layout(); render(10); }).observe(hero);
      return;
    }
    new ResizeObserver(layout).observe(hero);
    new IntersectionObserver(es => {
      es.forEach(en => { if(en.isIntersecting) start(); else stop(); });
    }, { threshold:0.05 }).observe(hero);
    start();
  }
  window.CS.initHero = initHero;
})();
