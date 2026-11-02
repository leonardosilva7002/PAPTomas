<?php
require __DIR__ . '/includes/bootstrap.php';

$navActive = 'home';
$featured  = fetch_products(['featured' => true, 'limit' => 4]);
$scripts   = ['hero.js', 'sizes.js'];
require __DIR__ . '/includes/header.php';
?>

  <section class="hero" id="hero">
    <canvas id="pitch" aria-hidden="true"></canvas>
    <div id="popLayer" aria-hidden="true"></div>

    <div class="hud fade-in" style="--d:1.4s" aria-hidden="true">
      <div class="board">
        <div class="cell"><b id="hudSaves">00</b><span>Defesas</span></div>
        <div class="cell goals"><b id="hudGoals">00</b><span>Golos sofridos</span></div>
      </div>
      <p class="hint" id="hudHint">Mexe o rato para defender.</p>
      <p class="hudmsg" id="hudMsg"></p>
    </div>

    <div class="hero-copy">
      <h1 class="hero-title"><span class="line"><span>Baliza</span></span><span class="line"><span>doiminada!</span></span></h1>
      <p class="lede fade-in" style="--d:1.1s">Luvas de guarda-redes com latex que agarra à chuva, ao suor e ao minuto 93.</p>
      <div class="hero-ctas fade-in" style="--d:1.25s">
        <a href="<?= e(url('loja.php')) ?>" class="btn btn-pink">Ver a loja</a>
        <a href="#tamanhos" class="btn btn-line">Descobrir o meu tamanho</a>
      </div>
    </div>
  </section>

  <div class="led" aria-label="+3.200 guarda-redes a usar CleanSheet. 4 mm de latex alemão em todos os modelos. Envio em 24 horas para Portugal continental.">
    <div class="led-track">
      <div class="led-group">
        <span class="led-item">+3.200 guarda-redes a usar CleanSheet</span>
        <span class="led-item">4 mm de latex alemão em todos os modelos</span>
        <span class="led-item">Envio em 24 h para Portugal continental</span>
      </div>
      <div class="led-group" aria-hidden="true">
        <span class="led-item">+3.200 guarda-redes a usar CleanSheet</span>
        <span class="led-item">4 mm de latex alemão em todos os modelos</span>
        <span class="led-item">Envio em 24 h para Portugal continental</span>
      </div>
    </div>
  </div>

  <section class="sec" id="destaques">
    <div class="wrap">
      <div class="sec-head">
        <h2 class="sec-title">As mais pedidas pelos guarda-redes</h2>
        <p class="sec-copy">Quatro luvas para começar. Cada corte muda a forma como a bola se agarra à palma — na loja filtras por corte e ordenas por preço.</p>
      </div>
      <?php if ($featured): ?>
      <div class="grid">
        <?php foreach ($featured as $p) echo render_tile($p); ?>
      </div>
      <?php endif; ?>
      <div class="section-cta">
        <a class="btn btn-ink" href="<?= e(url('loja.php')) ?>">Ver toda a loja</a>
        <p>Envio em 24 h para Portugal continental.</p>
      </div>
    </div>
  </section>

  <section class="sec sizes" id="tamanhos">
    <div class="wrap">
      <div class="sec-head">
        <h2 class="sec-title">Mede a mão, não adivinhes o número</h2>
        <p class="sec-copy">Mede a circunferência da palma da mão dominante, em centímetros, com a mão aberta e os dedos juntos. Arrasta a régua ou escreve o valor.</p>
      </div>
      <div class="sizes-grid">
        <div class="tool">
          <label for="handInput">Circunferência da palma</label>
          <div class="cm"><input type="number" id="handInput" min="10" max="30" step="0.5" value="21"><span>cm</span></div>
          <input type="range" class="ruler" id="handRange" min="14" max="28" step="0.5" value="21" aria-label="Régua da circunferência da palma, em centímetros">
          <div class="result">
            <div class="glove-prev" id="sizeGlove"></div>
            <div>
              <div class="big" id="sizeBig" aria-live="polite">7</div>
              <div class="sub">Tamanho recomendado</div>
            </div>
          </div>
          <p class="tip">Entre tamanhos, escolhe sempre o maior — a luva estica menos do que encolhe.</p>
        </div>
        <table class="size-table" id="sizeTable">
          <thead><tr><th>Circunferência</th><th>Tamanho</th><th>Idade orientativa</th></tr></thead>
          <tbody>
            <tr data-sizes="4"><td>15 – 16 cm</td><td>4</td><td>7 – 9 anos</td></tr>
            <tr data-sizes="5"><td>17 – 18 cm</td><td>5</td><td>10 – 12 anos</td></tr>
            <tr data-sizes="6"><td>19 – 20 cm</td><td>6</td><td>13 – 15 anos</td></tr>
            <tr data-sizes="7"><td>21 – 22 cm</td><td>7</td><td>Adulto, mão pequena</td></tr>
            <tr data-sizes="8"><td>23 – 24 cm</td><td>8</td><td>Adulto, mão média</td></tr>
            <tr data-sizes="9,10"><td>25 cm ou mais</td><td>9 – 10</td><td>Adulto, mão grande</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <section class="sec" id="opinioes">
    <div class="wrap">
      <div class="sec-head">
        <h2 class="sec-title">Testado entre balizas, não em laboratório</h2>
        <span></span>
      </div>
      <div class="quotes">
        <blockquote class="quote lead">
          <p>“Jogo na terceira divisão distrital e a aderência aguenta os 90 minutos, mesmo com relva molhada. É a primeira luva que não troco ao intervalo.”</p>
          <cite>Guarda-redes sénior, Braga</cite>
        </blockquote>
        <blockquote class="quote s1">
          <p>“Comprei o modelo de treino para o meu filho e o corte Roll ajudou-o a perder o medo de bola. As costuras aguentam bem os treinos de terça e quinta.”</p>
          <cite>Encarregado de educação, escola de guarda-redes</cite>
        </blockquote>
        <blockquote class="quote s2">
          <p>“A versão com proteção de dedos foi decisiva depois de uma entorse. Sinto-me segura para sair ao ar sem pensar duas vezes.”</p>
          <cite>Guarda-redes, futebol feminino distrital</cite>
        </blockquote>
      </div>
    </div>
  </section>

  <section class="sec newsletter" id="newsletter">
    <div class="wrap">
      <div class="nl-grid">
        <h2 class="sec-title">Sabe primeiro quando chegam tamanhos novos</h2>
        <div>
          <p>Sem spam — só reposições de stock, lançamentos e dicas de manutenção de latex.</p>
          <form class="newsletter-form" id="newsletterForm" novalidate>
            <label class="sr" for="newsletterEmail">Email</label>
            <input type="email" id="newsletterEmail" placeholder="o-teu-email@exemplo.com" required>
            <button type="submit">Subscrever</button>
          </form>
          <div class="form-msg" id="formMsg" role="status"></div>
        </div>
      </div>
    </div>
  </section>

<?php require __DIR__ . '/includes/footer.php'; ?>
