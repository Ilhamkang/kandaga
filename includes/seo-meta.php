<?php
/** Centralized SEO and social-preview metadata for public Kandaga pages. */
if (!defined('BASE_URL')) { return; }

if (!function_exists('kandagaSeoEscape')) {
    function kandagaSeoEscape($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    function kandagaSeoAbsoluteUrl(string $url): string {
        if (preg_match('~^https?://~i', $url)) return $url;
        $forwarded = strtolower(trim((string)(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? '')));
        if ($forwarded === 'https' || $forwarded === 'http') {
            $scheme = $forwarded;
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        }
        return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . '/' . ltrim($url, '/');
    }
    function kandagaSeoDescription(string $value, string $fallback): string {
        $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
        if ($value === '') return $fallback;
        return function_exists('mb_substr') ? mb_substr($value, 0, 240, 'UTF-8') : substr($value, 0, 240);
    }
}

$seoType = $seoType ?? 'website';
$seoTitle = trim((string)($seoTitle ?? 'KANDAGA — Katalog Naskah Sunda'));
$seoDescription = kandagaSeoDescription((string)($seoDescription ?? ''), 'Katalog digital manuskrip dan pengetahuan pernaskahan Sunda.');
$seoUrl = kandagaSeoAbsoluteUrl((string)($seoUrl ?? (BASE_URL . '/')));

$seoImageSize = $seoImageSize ?? [];
if (!is_array($seoImageSize)) { $seoImageSize = []; }
$seoImageWidth = (int)($seoImageSize[0] ?? 0);
$seoImageHeight = (int)($seoImageSize[1] ?? 0);
$seoImage = trim((string)($seoImage ?? ''));
if ($seoImage !== '') {
    $seoImage = kandagaSeoAbsoluteUrl($seoImage);
} else {
    $fallbackFile = defined('ROOT_PATH') ? ROOT_PATH . '/assets/images/msc-placeholder.png' : '';
    if ($fallbackFile !== '' && is_file($fallbackFile)) {
        $seoImage = kandagaSeoAbsoluteUrl(BASE_URL . '/assets/images/msc-placeholder.png');
        if ($seoImageWidth <= 0 || $seoImageHeight <= 0) {
            $fallbackDims = @getimagesize($fallbackFile);
            if (is_array($fallbackDims)) {
                $seoImageWidth = (int)$fallbackDims[0];
                $seoImageHeight = (int)$fallbackDims[1];
            }
        }
    }
}
?>
<meta name="description" content="<?= kandagaSeoEscape($seoDescription) ?>">
<link rel="canonical" href="<?= kandagaSeoEscape($seoUrl) ?>">
<meta property="og:title" content="<?= kandagaSeoEscape($seoTitle) ?>">
<meta property="og:description" content="<?= kandagaSeoEscape($seoDescription) ?>">
<meta property="og:url" content="<?= kandagaSeoEscape($seoUrl) ?>">
<meta property="og:type" content="<?= kandagaSeoEscape($seoType === 'manuscript' ? 'article' : 'website') ?>">
<?php if ($seoImage !== ''): ?>
<meta property="og:image" content="<?= kandagaSeoEscape($seoImage) ?>">
<?php if (preg_match('~^https://~i', $seoImage)): ?>
<meta property="og:image:secure_url" content="<?= kandagaSeoEscape($seoImage) ?>">
<?php endif; ?>
<?php if ($seoImageWidth > 0 && $seoImageHeight > 0): ?>
<meta property="og:image:width" content="<?= $seoImageWidth ?>">
<meta property="og:image:height" content="<?= $seoImageHeight ?>">
<?php endif; ?>
<meta property="og:image:alt" content="<?= kandagaSeoEscape($seoTitle) ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= kandagaSeoEscape($seoTitle) ?>">
<meta name="twitter:description" content="<?= kandagaSeoEscape($seoDescription) ?>">
<?php if ($seoImage !== ''): ?>
<meta name="twitter:image" content="<?= kandagaSeoEscape($seoImage) ?>">
<meta name="twitter:image:alt" content="<?= kandagaSeoEscape($seoTitle) ?>">
<?php endif; ?>
<?php if ($seoType === 'manuscript' && !empty($row) && is_array($row)):
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'CreativeWork',
        'name' => (string)($row['judul'] ?? $seoTitle),
        'url' => $seoUrl,
        'description' => $seoDescription,
    ];
    if (!empty($row['kode_inventaris'])) $schema['identifier'] = (string)$row['kode_inventaris'];
    if (!empty($row['nama_tempat'])) $schema['holdingArchive'] = ['@type' => 'ArchiveOrganization', 'name' => (string)$row['nama_tempat']];
    if (!empty($string_bahasa) && $string_bahasa !== '-') $schema['inLanguage'] = (string)$string_bahasa;
    if ($seoImage !== '') $schema['image'] = $seoImage;
    $schema['isPartOf'] = ['@type' => 'WebSite', 'name' => 'KANDAGA — Katalog Naskah Sunda', 'url' => kandagaSeoAbsoluteUrl(BASE_URL . '/')];
    $breadcrumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
        ['@type'=>'ListItem','position'=>1,'name'=>'Beranda','item'=>kandagaSeoAbsoluteUrl(BASE_URL . '/')],
        ['@type'=>'ListItem','position'=>2,'name'=>'Pencarian Naskah','item'=>kandagaSeoAbsoluteUrl(BASE_URL . '/search')],
        ['@type'=>'ListItem','position'=>3,'name'=>(string)($row['judul'] ?? $seoTitle),'item'=>$seoUrl]
    ]];
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script type="application/ld+json"><?= json_encode($breadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php elseif ($seoType === 'website'): ?>
<script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@type'=>'WebSite','name'=>'KANDAGA — Katalog Naskah Sunda','url'=>$seoUrl,'potentialAction'=>['@type'=>'SearchAction','target'=>kandagaSeoAbsoluteUrl(BASE_URL . '/search?search={search_term_string}'),'query-input'=>'required name=search_term_string']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
