<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/page.php';
page_start('Privacidade e cookies');
?>
<div class="prose">
  <p class="fine">Texto de demonstração de um projeto académico. Numa loja real deve ser revisto por um jurista.</p>
  <h2>Que dados guardamos</h2>
  <ul>
    <li>Conta: nome, email, telemóvel e password (guardada apenas como hash).</li>
    <li>Moradas, favoritos e encomendas.</li>
    <li>Mensagens enviadas pelo formulário de contacto e emails subscritos na newsletter.</li>
  </ul>
  <h2>Para que servem</h2>
  <p>Para gerir a tua conta, preparar encomendas, responder-te e, se subscreveres, enviar novidades. Não vendemos dados.</p>
  <h2 id="cookies">Cookies</h2>
  <p>Usamos apenas cookies essenciais de sessão: <code>cs_shop</code> (carrinho e conta) e <code>cs_admin</code> (gestor). Não usamos cookies de publicidade nem de estatística.</p>
  <h2>Serviços externos</h2>
  <p>As letras do site são carregadas do Google Fonts e o mapa dos contactos vem do OpenStreetMap. Estes serviços recebem o teu endereço IP.</p>
  <h2>Os teus direitos</h2>
  <p>Podes ver e corrigir os teus dados em "Conta" e apagar a conta em "Os meus dados". Para outros pedidos (acesso, portabilidade, apagamento), escreve para ola@cleansheet.pt. Também podes reclamar junto da CNPD.</p>
</div>
<?php page_end(); ?>
