<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/page.php';
page_start('Trocas e devoluções');
?>
<div class="prose">
  <p class="fine">Texto de demonstração de um projeto académico. Numa loja real deve ser revisto por um jurista.</p>
  <h2>Direito de livre resolução</h2>
  <p>Nas compras online tens 14 dias, a contar da receção, para desistir da compra sem teres de dar uma justificação (Decreto-Lei n.º 24/2014).</p>
  <h2>Condições</h2>
  <ul>
    <li>A luva deve estar sem uso em campo, com a etiqueta e na embalagem original.</li>
    <li>Junta o número da encomenda.</li>
  </ul>
  <h2>Como pedir</h2>
  <p>Envia o pedido pela <a href="<?= e(url('contactos.php')) ?>">página de contactos</a> ou para ola@cleansheet.pt. Recebes as instruções de envio por email.</p>
  <h2>Reembolso</h2>
  <p>O reembolso é feito pelo mesmo meio de pagamento, até 14 dias depois de sabermos da tua decisão. Podemos aguardar até receber o artigo ou a prova de envio.</p>
  <h2>Trocas e defeitos</h2>
  <p>A troca de tamanho depende do stock disponível. Os produtos com defeito de fabrico estão abrangidos pela garantia legal de 3 anos; o desgaste normal do latex não é defeito.</p>
</div>
<?php page_end(); ?>
