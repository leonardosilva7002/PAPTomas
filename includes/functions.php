<?php
/* ---------- utilitários ---------- */
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function euro(float|int|string $n): string { return number_format((float) $n, 2, ',', '.') . ' €'; }
function redirect(string $to) { header('Location: ' . $to); exit; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(): bool { return isset($_POST['csrf']) && hash_equals(csrf_token(), (string) $_POST['csrf']); }
function csrf_require(): void
{
    if (!csrf_ok()) { http_response_code(419); exit('Pedido inválido ou sessão expirada. Volta atrás e tenta de novo.'); }
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* Cor do "palco" de cada produto: mistura da cor da luva com a tinta (igual ao design original) */
function stage_bg(string $hex): string
{
    $mix = static function (string $a, string $b, float $t): string {
        $A = sscanf(ltrim($a, '#'), '%02x%02x%02x');
        $B = sscanf(ltrim($b, '#'), '%02x%02x%02x');
        $o = '#';
        for ($i = 0; $i < 3; $i++) $o .= str_pad(dechex((int) round($A[$i] * (1 - $t) + $B[$i] * $t)), 2, '0', STR_PAD_LEFT);
        return $o;
    };
    return $mix($hex, '#15103D', 0.74);
}

/* Categorias (cortes), pela ordem definida no gestor */
function categories(): array
{
    static $rows = null;
    return $rows ??= db()->query('SELECT * FROM categories ORDER BY position, id')->fetchAll();
}
function cuts(): array { return array_column(categories(), 'name'); }

/* ---------- tamanhos (guia configurável no gestor) ---------- */
function size_guide(): array { return db()->query('SELECT * FROM sizes ORDER BY size')->fetchAll(); }
function size_numbers(): array { return array_map(fn($r) => (int) $r['size'], size_guide()); }
function size_range(array $r, bool $last): string
{
    $cm = fn($v) => str_replace('.', ',', (string) (float) $v);
    return $last ? $cm($r['cm_min']) . ' cm ou mais' : $cm($r['cm_min']) . ' – ' . $cm($r['cm_max']) . ' cm';
}

/* ---------- produtos ---------- */
function attach_variants(array $rows): array
{
    if (!$rows) return [];
    $ids = array_column($rows, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));

    $st = db()->prepare("SELECT id, product_id, name, hex FROM product_colors WHERE product_id IN ($in) ORDER BY id");
    $st->execute($ids);
    $colors = [];
    foreach ($st as $c) $colors[$c['product_id']][] = ['id' => (int) $c['id'], 'name' => $c['name'], 'hex' => $c['hex']];

    $st = db()->prepare("SELECT product_id, size, stock FROM product_sizes WHERE product_id IN ($in) ORDER BY size");
    $st->execute($ids);
    $sizes = [];
    foreach ($st as $s) $sizes[$s['product_id']][] = ['size' => (int) $s['size'], 'stock' => (int) $s['stock']];

    $st = db()->prepare("SELECT product_id, color_id, path FROM product_images WHERE product_id IN ($in) ORDER BY position, id");
    $st->execute($ids);
    $images = [];   // [produto][cor (0 = sem cor)] => caminhos
    foreach ($st as $im) $images[$im['product_id']][(int) $im['color_id']][] = $im['path'];

    foreach ($rows as &$r) {
        // imagens do produto = as da primeira cor que tenha fotos (usadas nos cartões da loja)
        $byColor = $images[$r['id']] ?? [];
        $r['images'] = [];
        foreach ($colors[$r['id']] ?? [] as $c) if (!empty($byColor[$c['id']])) { $r['images'] = $byColor[$c['id']]; break; }
        if (!$r['images']) $r['images'] = $byColor[0] ?? [];
        // cada cor tem as suas; se não tiver, usa as gerais ou as do produto
        foreach ($colors[$r['id']] ?? [] as $k => $c) $colors[$r['id']][$k]['images'] = $byColor[$c['id']] ?? ($byColor[0] ?? $r['images']);
        $r['id']        = (int) $r['id'];
        $r['price']     = (float) $r['price'];
        $r['old_price'] = $r['old_price'] !== null ? (float) $r['old_price'] : null;
        $r['colors']    = $colors[$r['id']] ?? [];
        $r['sizes']     = $sizes[$r['id']] ?? [];
    }
    return $rows;
}

function fetch_products(array $o = []): array
{
    $where = ['p.active = 1']; $params = [];
    if (!empty($o['cut']) && in_array($o['cut'], cuts(), true)) { $where[] = 'p.cut = ?'; $params[] = $o['cut']; }
    if (!empty($o['q'])) {
        $like = '%' . addcslashes($o['q'], '%_\\') . '%';
        $where[] = '(p.name LIKE ? OR p.cut LIKE ?)'; $params[] = $like; $params[] = $like;
    }
    if (isset($o['ids'])) {
        if (!$o['ids']) return [];
        $where[] = 'p.id IN (' . implode(',', array_fill(0, count($o['ids']), '?')) . ')';
        array_push($params, ...$o['ids']);
    }
    if (!empty($o['featured'])) $where[] = 'p.featured = 1';
    $order = match ($o['sort'] ?? '') { 'price-asc' => 'p.price ASC', 'price-desc' => 'p.price DESC', default => 'p.id ASC' };
    $sql = 'SELECT p.* FROM products p WHERE ' . implode(' AND ', $where) . " ORDER BY $order";
    if (!empty($o['limit'])) $sql .= ' LIMIT ' . (int) $o['limit'];
    $st = db()->prepare($sql);
    $st->execute($params);
    return attach_variants($st->fetchAll());
}

function fetch_product(int $id, bool $onlyActive = true): ?array
{
    $st = db()->prepare('SELECT * FROM products WHERE id = ?' . ($onlyActive ? ' AND active = 1' : ''));
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ? attach_variants([$row])[0] : null;
}

function total_stock(array $p): int { return array_sum(array_column($p['sizes'], 'stock')); }

/* Cartão de produto (loja, destaques e "também podes gostar") */
function render_tile(array $p, bool $compact = false): string
{
    $c = $p['colors'][0] ?? ['id' => 0, 'hex' => '#7C84A8'];
    $avail = array_values(array_filter($p['sizes'], fn($s) => $s['stock'] > 0));
    $href = url('produto.php?id=' . $p['id']);
    ob_start(); ?>
    <article class="tile">
      <?= wish_button($p['id']) ?>
      <a class="stage" href="<?= e($href) ?>" style="--bg:<?= e(stage_bg($c['hex'])) ?>" aria-label="Ver <?= e($p['name']) ?>">
        <?php if ($p['images']): ?><img src="<?= e(url($p['images'][0])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php if (count($p['images']) > 1): ?><img class="alt" src="<?= e(url($p['images'][1])) ?>" alt="" loading="lazy"><span class="more-photos"><?= count($p['images']) ?> fotos</span><?php endif; ?><?php else: ?><span class="noimg">Sem imagem</span><?php endif; ?>
        <span class="tag"><?= e($p['cut']) ?></span>
        <?php if ($p['old_price']): ?><span class="tag sale">Saldo</span><?php endif; ?>
      </a>
      <div class="tile-body">
        <div class="tile-top">
          <h3><a href="<?= e($href) ?>"><?= e($p['name']) ?></a></h3>
          <div class="price-col"><span class="price"><?= euro($p['price']) ?></span><?php if ($p['old_price']): ?><span class="price-old"><?= euro($p['old_price']) ?></span><?php endif; ?></div>
        </div>
        <p class="tile-desc"><?= e($p['description']) ?></p>
        <?php if (!$compact): ?>
        <div class="buy">
          <?php if ($avail): ?>
            <label class="sr" for="sz-<?= $p['id'] ?>">Tamanho</label>
            <select class="field size-select" id="sz-<?= $p['id'] ?>">
              <?php foreach ($avail as $s): ?><option value="<?= $s['size'] ?>">Tam. <?= $s['size'] ?></option><?php endforeach; ?>
            </select>
            <button class="add-btn" data-product-id="<?= $p['id'] ?>" data-color-id="<?= (int) $c['id'] ?>">Adicionar</button>
          <?php else: ?>
            <button class="add-btn" disabled>Esgotado</button>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </article>
    <?php return ob_get_clean();
}

/* ---------- carrinho (guardado na sessão; preços e stock vêm sempre da BD) ---------- */
function cart_key(int $pid, int $cid, int $size): string { return "$pid-$cid-$size"; }

function cart_lines(): array
{
    $raw = $_SESSION['cart'] ?? [];
    $lines = [];
    $st = db()->prepare(
        'SELECT p.id AS pid, p.name, p.cut, p.price, COALESCE((SELECT path FROM product_images WHERE product_id = p.id AND (color_id = c.id OR color_id IS NULL) ORDER BY (color_id IS NULL), position, id LIMIT 1), (SELECT path FROM product_images WHERE product_id = p.id ORDER BY position, id LIMIT 1)) AS img, c.id AS cid, c.name AS cname, c.hex, s.size, s.stock
           FROM products p
           JOIN product_colors c ON c.product_id = p.id AND c.id = ?
           JOIN product_sizes  s ON s.product_id = p.id AND s.size = ?
          WHERE p.id = ? AND p.active = 1'
    );
    foreach ($raw as $key => $it) {
        $st->execute([$it['color_id'], $it['size'], $it['product_id']]);
        $r = $st->fetch();
        if (!$r || (int) $r['stock'] < 1) { unset($_SESSION['cart'][$key]); continue; }
        $qty = min((int) $it['qty'], (int) $r['stock']);
        $_SESSION['cart'][$key]['qty'] = $qty;
        $lines[] = [
            'key' => $key, 'product_id' => (int) $r['pid'], 'name' => $r['name'], 'cut' => $r['cut'],
            'price' => (float) $r['price'], 'color_id' => (int) $r['cid'], 'color_name' => $r['cname'],
            'color_hex' => $r['hex'], 'image' => $r['img'] ? url($r['img']) : null, 'size' => (int) $r['size'], 'qty' => $qty, 'max' => (int) $r['stock'],
            'line_total' => round((float) $r['price'] * $qty, 2),
        ];
    }
    return $lines;
}

/* Portes grátis contam pelo subtotal antes do desconto */
function cart_totals(array $lines, ?array $coupon = null): array
{
    $subtotal = round(array_sum(array_column($lines, 'line_total')), 2);
    $count    = (int) array_sum(array_column($lines, 'qty'));
    $shipping = ($subtotal <= 0 || $subtotal >= FREE_SHIPPING_FROM) ? 0.0 : SHIPPING_FEE;
    $discount = $coupon ? coupon_discount($coupon, $subtotal) : 0.0;
    return ['count' => $count, 'subtotal' => $subtotal, 'discount' => $discount, 'shipping' => $shipping,
            'total' => round($subtotal - $discount + $shipping, 2)];
}

/* ---------- cupões ---------- */
function find_coupon(string $code, bool $lock = false): ?array
{
    $st = db()->prepare('SELECT * FROM coupons WHERE code = ?' . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([strtoupper(trim($code))]);
    return $st->fetch() ?: null;
}
/* Devolve a razão por que o cupão não pode ser usado, ou null se for válido */
function coupon_error(?array $c, float $subtotal): ?string
{
    if (!$c || !$c['active'])                                          return 'Esse cupão não existe ou já não está ativo.';
    if ($c['expires_on'] !== null && $c['expires_on'] < date('Y-m-d')) return 'Esse cupão já expirou.';
    if ($c['max_uses'] !== null && $c['used_count'] >= $c['max_uses']) return 'Esse cupão já atingiu o limite de utilizações.';
    if ($subtotal < (float) $c['min_subtotal'])                        return 'Esse cupão só vale para compras a partir de ' . euro($c['min_subtotal']) . '.';
    return null;
}
function coupon_discount(array $c, float $subtotal): float
{
    $d = $c['type'] === 'percent' ? $subtotal * (float) $c['value'] / 100 : (float) $c['value'];
    return round(min($d, $subtotal), 2);
}

/* Comprimento de texto UTF-8 sem depender da extensão mbstring */
function slen(string $s): int { return (int) preg_match_all('/./su', $s); }
