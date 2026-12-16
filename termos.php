<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/page.php';
page_start('Termos e condições');
?>
<div class="prose">
  <p class="fine">Texto de demonstração de um projeto académico. Numa loja real deve ser revisto por um jurista.</p>
  <h2>Quem somos</h2>
  <p>A CleanSheet Co. é uma loja de demonstração criada no âmbito de uma PAP. Não há vendas nem pagamentos reais.</p>
  <h2>Conta de cliente</h2>
  <p>És responsável pelos dados que indicas e por manter a tua password em segredo. Podemos bloquear contas usadas de forma abusiva.</p>
  <h2>Preços e encomendas</h2>
  <p>Os preços estão em euros e incluem IVA. Os portes aparecem antes de confirmares a encomenda. A encomenda depende de haver stock.</p>
  <h2>Cupões</h2>
  <p>Cada encomenda aceita um cupão, sujeito ao valor mínimo, à validade e ao limite de utilizações. Não são convertíveis em dinheiro.</p>
  <h2>Devoluções</h2>
  <p>Aplica-se a <a href="<?= e(url('devolucoes.php')) ?>">política de trocas e devoluções</a>.</p>
  <h2>Litígios</h2>
  <p>Aplica-se a lei portuguesa. Em caso de conflito de consumo podes recorrer a uma entidade de resolução alternativa de litígios ou ao Livro de Reclamações.</p>
</div>
<?php page_end(); ?>
