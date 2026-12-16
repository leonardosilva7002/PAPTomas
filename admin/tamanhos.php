<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = $_POST['action'] ?? '';
    $size = (int) ($_POST['size'] ?? 0);

    if ($action === 'delete') {
        $used = db()->prepare('SELECT COUNT(*) FROM product_sizes WHERE size = ?');
        $used->execute([$size]);
        if ($used->fetchColumn())            flash('Há produtos com o tamanho ' . $size . '. Retira-o primeiro desses produtos.', 'error');
        elseif (count(size_guide()) < 2)     flash('Tem de ficar pelo menos um tamanho.', 'error');
        else { db()->prepare('DELETE FROM sizes WHERE size = ?')->execute([$size]); flash('Tamanho apagado.'); }
    } else {
        $num = fn($v) => (float) str_replace(',', '.', (string) $v);
        $min = $num($_POST['cm_min'] ?? '');
        $max = $num($_POST['cm_max'] ?? '');
        $age = trim((string) ($_POST['age_label'] ?? ''));
        /* as medidas têm de crescer com o número do tamanho */
        $clash = false;
        foreach (size_guide() as $r) {
            if ((int) $r['size'] < $size && (float) $r['cm_min'] >= $min) $clash = true;
            if ((int) $r['size'] > $size && (float) $r['cm_min'] <= $min) $clash = true;
        }
        if ($size < 1 || $size > 20)                      flash('O tamanho tem de ser um número de 1 a 20.', 'error');
        elseif ($min < 5 || $max > 40 || $max < $min)     flash('Indica medidas entre 5 e 40 cm, com o máximo igual ou maior que o mínimo.', 'error');
        elseif (slen($age) > 80)                          flash('A descrição da idade tem 80 caracteres no máximo.', 'error');
        elseif ($clash)                                   flash('As medidas têm de crescer com o tamanho: revê o mínimo do tamanho ' . $size . '.', 'error');
        elseif ($action === 'add' && in_array($size, size_numbers(), true)) flash('Esse tamanho já existe.', 'error');
        else {
            db()->prepare('REPLACE INTO sizes (size, cm_min, cm_max, age_label) VALUES (?,?,?,?)')->execute([$size, $min, $max, $age]);
            flash('Tamanho ' . $size . ' guardado.');
        }
    }
    redirect(url('admin/tamanhos.php'));
}

$rows = size_guide();
admin_header('Tamanhos', 'tamanhos');
?>
<p class="muted">Estas medidas aparecem na página inicial e no <a href="<?= e(url('tamanhos.php')) ?>" target="_blank">guia de tamanhos</a>. Os tamanhos criados aqui ficam disponíveis no formulário de produto. No site, a última linha aparece como «ou mais».</p>
<section class="card flush">
<table class="a-table">
  <thead><tr><th>Tamanho</th><th>De (cm)</th><th>Até (cm)</th><th>Idade orientativa</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $n = (int) $r['size']; ?>
    <tr>
      <td><b><?= $n ?></b></td>
      <td><input form="f<?= $n ?>" name="cm_min" value="<?= (float) $r['cm_min'] ?>" inputmode="decimal" aria-label="Mínimo do tamanho <?= $n ?>" required></td>
      <td><input form="f<?= $n ?>" name="cm_max" value="<?= (float) $r['cm_max'] ?>" inputmode="decimal" aria-label="Máximo do tamanho <?= $n ?>" required></td>
      <td><input form="f<?= $n ?>" name="age_label" value="<?= e($r['age_label']) ?>" maxlength="80" aria-label="Idade do tamanho <?= $n ?>"></td>
      <td class="actions">
        <form method="post" id="f<?= $n ?>"><?= csrf_field() ?><input type="hidden" name="size" value="<?= $n ?>"><input type="hidden" name="action" value="save"><button class="a-btn" type="submit">Guardar</button></form>
        <form method="post" onsubmit="return confirm('Apagar o tamanho <?= $n ?>?')"><?= csrf_field() ?><input type="hidden" name="size" value="<?= $n ?>"><input type="hidden" name="action" value="delete"><button class="link danger" type="submit">Apagar</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</section>

<form method="post" class="card form">
  <h2>Novo tamanho</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="grid-2">
    <div><label for="size">Tamanho</label><input id="size" name="size" type="number" min="1" max="20" required></div>
    <div><label for="age_label">Idade orientativa</label><input id="age_label" name="age_label" maxlength="80"></div>
    <div><label for="cm_min">De (cm)</label><input id="cm_min" name="cm_min" inputmode="decimal" required></div>
    <div><label for="cm_max">Até (cm)</label><input id="cm_max" name="cm_max" inputmode="decimal" required></div>
  </div>
  <div class="form-actions"><button class="a-btn" type="submit">Adicionar tamanho</button></div>
</form>
<?php admin_footer();
