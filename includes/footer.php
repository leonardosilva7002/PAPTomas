</main>

<footer>
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <a class="logo" href="<?= e(url('index.php')) ?>" style="font-size:28px;"><span>CleanSheet</span><span class="co">Co.</span></a>
        <p>Luvas de guarda-redes desenhadas em Portugal, feitas para aguentar chuva, relva e nervos.</p>
      </div>
      <div>
        <h4>Loja</h4>
        <ul>
          <li><a href="<?= e(url('loja.php')) ?>">Coleção completa</a></li>
          <li><a href="<?= e(url('index.php#tamanhos')) ?>">Guia de tamanhos</a></li>
          <li><a href="<?= e(url('index.php#opinioes')) ?>">Opiniões</a></li>
        </ul>
      </div>
      <div>
        <h4>Apoio</h4>
        <ul>
          <li><a href="#">Trocas e devoluções</a></li>
          <li><a href="#">Prazos de envio</a></li>
          <li><a href="#">Cuidados com o latex</a></li>
        </ul>
      </div>
      <div>
        <h4>Contacto</h4>
        <ul>
          <li><a href="mailto:ola@cleansheet.pt">ola@cleansheet.pt</a></li>
          <li><a href="tel:+351210000000">+351 21 000 00 00</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> CleanSheet Co. Loja de demonstração — sem processamento de pagamentos real.</span>
      <span>Braga, Portugal</span>
    </div>
  </div>
  <div class="mega" aria-hidden="true">CleanSheet Co.</div>
</footer>

<div class="overlay" id="overlay"></div>
<aside class="cart-drawer" id="cartDrawer" aria-hidden="true" inert aria-label="Carrinho">
  <div class="cart-head">
    <h3>O teu carrinho</h3>
    <button class="close-cart" id="closeCart" aria-label="Fechar carrinho">×</button>
  </div>
  <div class="cart-items" id="cartItems"></div>
  <div class="cart-foot" id="cartFoot">
    <div class="cart-total-row"><span>Subtotal</span><span id="cartTotal">0,00 €</span></div>
    <a class="checkout-btn" id="checkoutBtn" href="<?= e(url('checkout.php')) ?>">Finalizar encomenda</a>
    <div class="cart-note" id="cartNote"></div>
  </div>
</aside>

<script src="<?= e(url('assets/js/common.js')) ?>"></script>
<script src="<?= e(url('assets/js/cart.js')) ?>"></script>
<?php foreach (($scripts ?? []) as $js): ?>
<script src="<?= e(url('assets/js/' . $js)) ?>"></script>
<?php endforeach; ?>
<script src="<?= e(url('assets/js/site.js')) ?>"></script>
</body>
</html>
