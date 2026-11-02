<?php
/* Upload de imagens de produto: valida o conteúdo real do ficheiro (não só a extensão),
   gera um nome aleatório e devolve o caminho relativo que fica guardado na BD. */
const UPLOAD_DIR_REL  = 'uploads/products';
const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;
const MAX_IMAGES_PER_COLOR = 8;

/* "8M" / "2G" / "512K" -> bytes */
function ini_bytes(string $v): int
{
    $v = trim($v); $n = (float) $v;
    return (int) match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
}
/* Limites reais do servidor (php.ini), usados também pelo browser para otimizar as fotos */
function upload_limits(): array
{
    return [
        'file' => min(ini_bytes((string) ini_get('upload_max_filesize')) ?: UPLOAD_MAX_BYTES, UPLOAD_MAX_BYTES),
        'post' => ini_bytes((string) ini_get('post_max_size')) ?: 8388608,
    ];
}

/* Converte $_FILES['images'] (formato "multiple") numa lista simples; ignora campos vazios */
function uploaded_files(string $field, $idx = null): array
{
    $out = [];
    $F = $_FILES[$field] ?? null;
    if (!$F) return $out;
    // com $idx lê o campo "color_images[IDX][]" (um grupo de ficheiros por cor)
    $pick = fn(string $k) => (array) ($idx === null ? ($F[$k] ?? []) : ($F[$k][$idx] ?? []));
    $names = $pick('name'); $tmps = $pick('tmp_name'); $errs = $pick('error'); $sizes = $pick('size');
    foreach ($names as $i => $name) {
        if (($errs[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $name, 'tmp' => $tmps[$i], 'error' => $errs[$i], 'size' => $sizes[$i]];
    }
    return $out;
}

/* Devolve [extensão, null] se a imagem for válida, ou [null, mensagem de erro] */
function check_image(array $f): array
{
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE)
        return [null, '«' . $f['name'] . '» excede o limite do servidor (upload_max_filesize = ' . ini_get('upload_max_filesize') . ').'];
    if ($f['size'] > UPLOAD_MAX_BYTES)
        return [null, '«' . $f['name'] . '» é demasiado grande (máx. 5 MB).'];
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp']))
        return [null, 'Não foi possível carregar «' . $f['name'] . '».'];
    $info = @getimagesize($f['tmp']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) return [null, '«' . $f['name'] . '» não é uma imagem JPG, PNG ou WebP.'];
    return [$types[$info[2]], null];
}

/* Move o ficheiro para a pasta de uploads e devolve o caminho relativo (ex.: uploads/products/ab12.jpg) */
function store_image(array $f, string $ext): ?string
{
    $dir = dirname(__DIR__) . '/' . UPLOAD_DIR_REL;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp'], $dir . '/' . $name)) return null;
    return UPLOAD_DIR_REL . '/' . $name;
}

function delete_image_file(string $rel): void
{
    // só apaga dentro da pasta de uploads
    if (!str_starts_with($rel, UPLOAD_DIR_REL . '/') || str_contains($rel, '..')) return;
    $file = dirname(__DIR__) . '/' . $rel;
    if (is_file($file)) @unlink($file);
}
