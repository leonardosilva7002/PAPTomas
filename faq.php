<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/page.php';

$fee = euro(SHIPPING_FEE); $free = euro(FREE_SHIPPING_FROM);
$faq = [
    'envios' => ['Encomendas e envios', [
        'Quanto tempo demora a entrega?' => 'As encomendas saem em 24 h para Portugal continental e costumam chegar em 1 a 3 dias úteis.',
        'Quanto custam os portes?' => "Os portes são $fee. Ficam grátis em compras a partir de $free.",
        'Como sei em que estado está a minha encomenda?' => 'Se compraste com a tua conta, vê em "Conta → Encomendas".',
    ]],
    'pagamentos' => ['Pagamentos e cupões', [
        'Que métodos de pagamento existem?' => implode(', ', PAYMENT_METHODS) . '. Esta é uma loja de demonstração, por isso nada é cobrado.',
        'Onde uso um cupão?' => 'Na página de finalizar encomenda, no campo "Cupão de desconto".',
    ]],
    'tamanhos' => ['Tamanhos', [
        'Como escolho o tamanho?' => 'Mede a circunferência da palma da mão dominante e usa o guia da página Tamanhos. Entre dois tamanhos, escolhe o maior.',
    ]],
    'cuidados' => ['Cuidados com o latex', [
        'Como lavo as luvas?' => 'Com água morna, à mão, logo depois de jogar. Sem máquina nem lixívia.',
        'Como as seco e guardo?' => 'À sombra e longe de fontes de calor. Guarda-as ainda ligeiramente húmidas.',
    ]],
];

page_start('Perguntas frequentes', 'faq');
foreach ($faq as $id => [$title, $items]) {
    echo '<div class="faq" id="' . e($id) . '"><h2>' . e($title) . '</h2>';
    foreach ($items as $q => $a) echo '<details><summary>' . e($q) . '</summary><p>' . e($a) . '</p></details>';
    echo '</div>';
}
echo '<p>Não encontraste a resposta? <a href="' . e(url('contactos.php')) . '">Fala connosco</a>.</p>';
page_end();
