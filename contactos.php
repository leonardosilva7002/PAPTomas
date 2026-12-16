<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/page.php';

$me = customer();
$v = ['name' => $me['name'] ?? '', 'email' => $me['email'] ?? '', 'subject' => '', 'message' => ''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));
    if (slen($v['name']) < 3 || slen($v['name']) > 100)       $errors[] = 'Indica o teu nome.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 120) $errors[] = 'Introduz um email válido.';
    if (slen($v['subject']) < 3 || slen($v['subject']) > 150) $errors[] = 'Indica o assunto.';
    if (slen($v['message']) < 10 || slen($v['message']) > 3000) $errors[] = 'A mensagem deve ter entre 10 e 3000 caracteres.';
    // campo escondido: só os robôs o preenchem
    $bot = !empty($_POST['website']);
    if (!$errors && time() - ($_SESSION['last_contact'] ?? 0) < 30) $errors[] = 'Espera uns segundos antes de enviar outra mensagem.';
    if (!$errors) {
        if (!$bot) db()->prepare('INSERT INTO contact_messages (name,email,subject,message) VALUES (?,?,?,?)')->execute(array_values($v));
        $_SESSION['last_contact'] = time();
        flash('Mensagem enviada. Respondemos assim que possível.');
        redirect(url('contactos.php'));
    }
}

page_start('Contactos', 'contactos', 'Dúvidas sobre tamanhos, encomendas ou trocas? Escreve-nos.');
echo alerts($errors);
?>
<div class="checkout-grid">
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="fld"><label for="name">Nome</label><input id="name" name="name" value="<?= e($v['name']) ?>" autocomplete="name"></div>
      <div class="fld"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($v['email']) ?>" autocomplete="email"></div>
      <div class="fld full"><label for="subject">Assunto</label><input id="subject" name="subject" value="<?= e($v['subject']) ?>"></div>
      <div class="fld full"><label for="message">Mensagem</label><textarea id="message" name="message" rows="6"><?= e($v['message']) ?></textarea></div>
      <div class="sr" aria-hidden="true"><label>Não preencher<input name="website" tabindex="-1" autocomplete="off"></label></div>
    </div>
    <button type="submit" class="btn btn-block">Enviar mensagem</button>
  </form>
  <aside class="panel">
    <h2>Onde estamos</h2>
    <p>Praça da República<br>4710-305 Braga, Portugal<br><small>Morada de demonstração.</small></p>
    <p><a href="mailto:ola@cleansheet.pt">ola@cleansheet.pt</a><br><a href="tel:+351210000000">+351 21 000 00 00</a></p>
    <h2>Horário</h2>
    <p>Segunda a sexta: 9h00 – 18h00<br>Sábado: 9h00 – 13h00<br>Domingo e feriados: encerrado</p>
  </aside>
</div>
<iframe class="map" title="Mapa do centro de Braga" loading="lazy" referrerpolicy="no-referrer"
  src="https://www.openstreetmap.org/export/embed.html?bbox=-8.4320%2C41.5470%2C-8.4200%2C41.5550&amp;layer=mapnik&amp;marker=41.5511%2C-8.4229"></iframe>
<?php page_end(); ?>
