<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = require_customer();

function my_address(int $id, int $cid): ?array
{
    $st = db()->prepare('SELECT * FROM customer_addresses WHERE id = ? AND customer_id = ?');
    $st->execute([$id, $cid]);
    return $st->fetch() ?: null;
}

$edit = my_address((int) ($_GET['editar'] ?? 0), (int) $me['id']);
$v = [];
foreach (['label', 'name', 'address', 'postal_code', 'city'] as $k) $v[$k] = (string) ($edit[$k] ?? ($k === 'name' ? $me['name'] : ''));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $pdo = db();

    if ($action === 'save') {
        foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));
        $errors = address_errors($v);
        if ($v['label'] === '' || slen($v['label']) > 40) $errors[] = 'Dá um nome à morada (ex.: Casa).';
        if (!$errors) {
            if ($id && my_address($id, (int) $me['id'])) {
                $pdo->prepare('UPDATE customer_addresses SET label=?, name=?, address=?, postal_code=?, city=? WHERE id=? AND customer_id=?')
                    ->execute([...array_values($v), $id, $me['id']]);
            } else {
                $n = $pdo->prepare('SELECT COUNT(*) FROM customer_addresses WHERE customer_id = ?'); $n->execute([$me['id']]);
                $pdo->prepare('INSERT INTO customer_addresses (label,name,address,postal_code,city,customer_id,is_default) VALUES (?,?,?,?,?,?,?)')
                    ->execute([...array_values($v), $me['id'], $n->fetchColumn() ? 0 : 1]);
            }
            flash('Morada guardada.');
            redirect(url('conta/moradas.php'));
        }
    } elseif (my_address($id, (int) $me['id'])) {
        if ($action === 'default') {
            $pdo->prepare('UPDATE customer_addresses SET is_default = (id = ?) WHERE customer_id = ?')->execute([$id, $me['id']]);
            flash('Morada principal atualizada.');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM customer_addresses WHERE id = ? AND customer_id = ?')->execute([$id, $me['id']]);
            flash('Morada apagada.');
        }
        redirect(url('conta/moradas.php'));
    }
}

$st = db()->prepare('SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id');
$st->execute([$me['id']]);
$list = $st->fetchAll();

account_start('As minhas moradas', 'moradas');
echo alerts($errors);
?>
<?php if ($list): ?>
<div class="cards">
  <?php foreach ($list as $a): ?>
  <div class="panel">
    <h2><?= e($a['label']) ?><?php if ($a['is_default']): ?> <span class="badge">Principal</span><?php endif; ?></h2>
    <p><?= e($a['name']) ?><br><?= e($a['address']) ?><br><?= e($a['postal_code']) ?> <?= e($a['city']) ?></p>
    <div class="row-actions">
      <a href="<?= e(url('conta/moradas.php?editar=' . $a['id'])) ?>">Editar</a>
      <?php foreach (['default' => 'Tornar principal', 'delete' => 'Apagar'] as $act => $label): if ($act === 'default' && $a['is_default']) continue; ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="textlink" type="submit"><?= $label ?></button></form>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<form method="post" class="panel" novalidate action="<?= e(url('conta/moradas.php' . ($edit ? '?editar=' . $edit['id'] : ''))) ?>">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
  <h2><?= $edit ? 'Editar morada' : 'Nova morada' ?></h2>
  <div class="form-grid">
    <div class="fld"><label for="label">Nome da morada</label><input id="label" name="label" value="<?= e($v['label']) ?>" placeholder="Casa, Trabalho…"></div>
    <div class="fld"><label for="name">Destinatário</label><input id="name" name="name" value="<?= e($v['name']) ?>"></div>
    <div class="fld full"><label for="address">Morada</label><input id="address" name="address" value="<?= e($v['address']) ?>" autocomplete="street-address"></div>
    <div class="fld"><label for="postal_code">Código postal</label><input id="postal_code" name="postal_code" value="<?= e($v['postal_code']) ?>" placeholder="4700-000"></div>
    <div class="fld"><label for="city">Localidade</label><input id="city" name="city" value="<?= e($v['city']) ?>"></div>
  </div>
  <button class="btn btn-ink" type="submit">Guardar morada</button>
</form>
<?php account_end(); ?>
