<?php
define('IS_ADMIN_AREA', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $id = (int) ($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'add':
            $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
            $type = ($_POST['type'] ?? '') === 'fixed' ? 'fixed' : 'percent';
            $value = (float) str_replace(',', '.', (string) ($_POST['value'] ?? ''));
            $min = max(0, (float) str_replace(',', '.', (string) ($_POST['min_subtotal'] ?? '0')));
            $uses = (int) ($_POST['max_uses'] ?? 0);
            $exp = (string) ($_POST['expires_on'] ?? '');
            if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code))             flash('Código: 3 a 30 letras, números, _ ou -.', 'error');
            elseif ($value <= 0 || $value > ($type === 'percent' ? 90 : 9999)) flash('Valor inválido (percentagem até 90%).', 'error');
            elseif ($exp !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) flash('Data inválida.', 'error');
            else {
                try {
                    db()->prepare('INSERT INTO coupons (code,type,value,min_subtotal,max_uses,expires_on) VALUES (?,?,?,?,?,?)')
                        ->execute([$code, $type, $value, $min, $uses > 0 ? $uses : null, $exp ?: null]);
                    flash('Cupão «' . $code . '» criado.');
                } catch (PDOException $ex) { flash('Já existe um cupão com esse código.', 'error'); }
            }
            break;
        case 'toggle':
            db()->prepare('UPDATE coupons SET active = 1 - active WHERE id = ?')->execute([$id]);
            flash('Cupão atualizado.');
            break;
        case 'delete':
            db()->prepare('DELETE FROM coupons WHERE id = ?')->execute([$id]);
            flash('Cupão apagado. As encomendas antigas mantêm o desconto.');
            break;
    }
    redirect(url('admin/cupoes.php'));
}

$rows = db()->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
admin_header('Cupões', 'cupoes');
?>
<section class="card flush">
<table class="a-table">
  <thead><tr><th>Código</th><th>Desconto</th><th>Mínimo</th><th>Usos</th><th>Validade</th><th>Ativo</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $c): ?>
    <tr class="<?= $c['active'] ? '' : 'off' ?>">
      <td><b><?= e($c['code']) ?></b></td>
      <td><?= $c['type'] === 'percent' ? (float) $c['value'] . '%' : euro($c['value']) ?></td>
      <td><?= $c['min_subtotal'] > 0 ? euro($c['min_subtotal']) : '—' ?></td>
      <td><?= (int) $c['used_count'] ?><?= $c['max_uses'] !== null ? ' / ' . (int) $c['max_uses'] : '' ?></td>
      <td><?= $c['expires_on'] ? date('d/m/Y', strtotime($c['expires_on'])) : 'Sem limite' ?></td>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="pill <?= $c['active'] ? 'on' : '' ?>" type="submit"><?= $c['active'] ? 'Sim' : 'Não' ?></button></form></td>
      <td class="actions"><form method="post" onsubmit="return confirm('Apagar este cupão?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><input type="hidden" name="action" value="delete"><button class="link danger" type="submit">Apagar</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">Sem cupões.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>

<form method="post" class="card form">
  <h2>Novo cupão</h2>
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="grid-2">
    <div><label for="code">Código</label><input id="code" name="code" maxlength="30" required></div>
    <div><label for="type">Tipo</label><select id="type" name="type"><option value="percent">Percentagem (%)</option><option value="fixed">Valor fixo (€)</option></select></div>
    <div><label for="value">Valor</label><input id="value" name="value" inputmode="decimal" required></div>
    <div><label for="min_subtotal">Compra mínima (€)</label><input id="min_subtotal" name="min_subtotal" inputmode="decimal" value="0"></div>
    <div><label for="max_uses">Limite de utilizações <small>(vazio = sem limite)</small></label><input id="max_uses" name="max_uses" type="number" min="1"></div>
    <div><label for="expires_on">Válido até <small>(vazio = sem limite)</small></label><input id="expires_on" name="expires_on" type="date"></div>
  </div>
  <div class="form-actions"><button class="a-btn" type="submit">Criar cupão</button></div>
</form>
<?php admin_footer();
