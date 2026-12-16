<?php
/* Calculadora + tabela de tamanhos (página inicial e tamanhos.php). Dados definidos no gestor. */
$rows = size_guide();
$last = count($rows) - 1;
$lo = $rows ? max(5, floor((float) $rows[0]['cm_min']) - 1) : 14;
$hi = $rows ? ceil((float) $rows[$last]['cm_max']) : 28;
?>
<div class="sizes-grid">
  <div class="tool">
    <label for="handInput">Circunferência da palma</label>
    <div class="cm"><input type="number" id="handInput" min="5" max="40" step="0.5" value="21"><span>cm</span></div>
    <input type="range" class="ruler" id="handRange" min="<?= $lo ?>" max="<?= $hi ?>" step="0.5" value="21" aria-label="Régua da circunferência da palma, em centímetros">
    <div class="result">
      <div class="glove-prev" id="sizeGlove"></div>
      <div>
        <div class="big" id="sizeBig" aria-live="polite">–</div>
        <div class="sub">Tamanho recomendado</div>
      </div>
    </div>
    <p class="tip">Entre tamanhos, escolhe sempre o maior — a luva estica menos do que encolhe.</p>
  </div>
  <table class="size-table" id="sizeTable">
    <thead><tr><th>Circunferência</th><th>Tamanho</th><th>Idade orientativa</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $i => $r): ?>
      <tr data-size="<?= (int) $r['size'] ?>" data-min="<?= (float) $r['cm_min'] ?>"><td><?= e(size_range($r, $i === $last)) ?></td><td><?= (int) $r['size'] ?></td><td><?= e($r['age_label']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
