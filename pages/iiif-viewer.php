<?php
require_once __DIR__ . '/../config/bootstrap.php';
/**
 * iiif-viewer.php
 *
 * Viewer menampilkan manifest yang tersimpan pada data kanonik naskah.
 * Parameter manifest dari URL tidak dipakai sebagai sumber kebenaran.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/digital-access.php';
require_once __DIR__ . '/../includes/digital-provider.php';
require_once __DIR__ . '/../includes/iiif-manifest-meta.php';
require_once __DIR__ . '/../includes/data-license.php';

$id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
$requestedManifest = trim((string) filter_input(INPUT_GET, 'manifest', FILTER_SANITIZE_URL));

$judul = 'IIIF Viewer';
$kode = '';
$row = [];
$manifest = '';
$manifestMismatch = false;
$found = false;

$providerReady = kandagaDigitalProviderSchemaReady($conn);
$providerColumn = $providerReady ? ', k.id_penyedia_arsip' : '';
// Kolom status persetujuan hanya diminta bila migrasi 025 sudah diterapkan.
$legalColumns = kandagaAvailableColumns($conn, 'katalog', ['sensitif_adat', 'izin_publikasi', 'bukti_persetujuan']);
$legalColumn = $legalColumns ? ', k.' . implode(', k.', $legalColumns) : '';

if ($id !== null && $id !== false && $id !== '') {
    $stmt = $conn->prepare(
        "SELECT k.judul, k.kode_inventaris, k.penyedia_akses$providerColumn,
                k.url_repositori, k.iiif_manifest$legalColumn
         FROM katalog k WHERE k.id = ?"
    );
    $bindId = (int) $id;
    $stmt->bind_param('i', $bindId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($fetched = $result->fetch_assoc()) {
        $row = $fetched;
        $found = true;
        $judul = (string) $row['judul'];
        $kode = (string) $row['kode_inventaris'];
        $manifest = trim((string) ($row['iiif_manifest'] ?? ''));
        $manifestMismatch = $requestedManifest !== '' && $requestedManifest !== $manifest;
    }
    $stmt->close();
}

$provider = $found ? kandagaDigitalProviderResolve($conn, $row) : [];
$providerName = trim((string) ($provider['nama'] ?? ($row['penyedia_akses'] ?? '')));
$providerWeb = kandagaNormalizeDigitalUrl($provider['web_proyek'] ?? '');
$providerLogo = kandagaNormalizeDigitalUrl($provider['logo_url'] ?? '');
$providerNote = trim(strip_tags((string) ($provider['keterangan'] ?? '')));
$providerEmail = trim((string) ($provider['email_kontak'] ?? ''));
if ($providerEmail !== '' && !filter_var($providerEmail, FILTER_VALIDATE_EMAIL)) {
    $providerEmail = '';
}

$manifestUrl = kandagaNormalizeDigitalUrl($manifest);
$manifestMeta = $manifestUrl !== ''
    ? kandagaIiifManifestMeta($manifestUrl)
    : ['ok' => false, 'error' => 'Naskah ini tidak memiliki manifest IIIF yang tersimpan.', 'url' => ''];

$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$renderValue = static function ($value, string $url = '') use ($escape): string {
    $text = trim((string) $value);
    if ($text === '') {
        return '<span class="iiif-muted">Belum tercatat</span>';
    }
    if ($url !== '') {
        return '<a href="' . $escape($url) . '" target="_blank" rel="noopener noreferrer">' . $escape($text) . '</a>';
    }
    return $escape($text);
};

$manifestLabel = trim((string) ($manifestMeta['label'] ?? ''));
$manifestAttribution = trim((string) ($manifestMeta['attribution'] ?? ''));
$manifestRights = kandagaNormalizeDigitalUrl($manifestMeta['rights'] ?? '');
$itemPermalink = kandagaNormalizeDigitalUrl($row['url_repositori'] ?? '');
if ($itemPermalink === '') {
    $itemPermalink = kandagaNormalizeDigitalUrl($manifestMeta['permalink'] ?? '');
}
$imageAllowed = $found ? kandagaPublicationAllowsImage($row) : false;
$imageProvenance = $found ? kandagaImageProvenance($row, $provider) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($judul) ?> - Viewer</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tify.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style-index.css">

    <style>
        html, body { min-height: 100%; margin: 0; background-color: var(--kandaga-surface, #f8fafc); }
        .content-wrapper { padding-top: 20px; padding-bottom: 48px; }

        .viewer-header { margin-bottom: 15px; }
        .viewer-title { font-size: 1.5rem; font-weight: 700; color: var(--kandaga-heading, #0f172a); margin-bottom: 0; }
        .viewer-code { color: var(--kandaga-muted, #64748b); font-size: 0.9rem; font-family: monospace; }
        .viewer-back { font-size: .875rem; margin-top: .5rem; }

        .viewer-box {
            background: var(--kandaga-card, #fff);
            border: 1px solid var(--kandaga-border, #e2e8f0);
            border-radius: 15px;
            padding: 15px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, .08);
            height: 62vh;
            min-height: 420px;
            position: relative;
        }

        #tify-canvas { width: 100%; height: 100%; }
        .loading-state { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); }

        .iiif-identity { margin-top: 1.25rem; }
        .iiif-identity__card {
            background: var(--kandaga-card, #fff);
            border: 1px solid var(--kandaga-border, #e2e8f0);
            border-radius: 15px;
            padding: 1.25rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
        }
        .iiif-identity__body { display: flex; align-items: flex-start; gap: 1.5rem; }
        .iiif-summary {
            flex: 1 1 auto;
            display: grid;
            grid-template-columns: minmax(120px, 150px) minmax(0, 1fr);
            gap: .55rem .9rem;
            font-size: .9rem;
            margin-bottom: 0;
        }
        .iiif-summary dt { color: var(--kandaga-muted, #64748b); font-weight: 600; }
        .iiif-summary dd { margin: 0; color: var(--kandaga-text, #334155); overflow-wrap: anywhere; }
        .iiif-identity a { color: var(--kandaga-primary-strong, #115e59); }
        .iiif-muted { color: var(--kandaga-muted, #64748b); font-style: italic; }
        .iiif-logo-column {
            flex: 0 0 190px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .55rem;
        }
        .iiif-logo-panel {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 110px;
            padding: .85rem .75rem;
            border: 1px solid var(--kandaga-border, #e2e8f0);
            border-radius: 12px;
            background: var(--kandaga-surface, #f8fafc);
        }
        .iiif-logo { display: block; max-width: 170px; max-height: 90px; width: auto; height: auto; object-fit: contain; }
        .iiif-logo-missing { color: var(--kandaga-muted, #64748b); font-size: .75rem; text-align: center; }
        .iiif-logo-info { font-size: .8rem; line-height: 1; padding: .4rem .5rem; }
        .iiif-note {
            color: var(--kandaga-muted, #64748b);
            font-size: .78rem;
            margin-top: .85rem;
            margin-bottom: 0;
        }
        .iiif-disclaimer-list {
            padding-left: 1.15rem;
            font-size: .88rem;
            color: var(--kandaga-text, #334155);
        }
        .iiif-disclaimer-list li + li { margin-top: .5rem; }
        .iiif-disclaimer-list a { color: var(--kandaga-primary-strong, #115e59); }
        .iiif-alert {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            border-radius: 8px;
            font-size: .85rem;
            padding: .75rem .9rem;
            margin-bottom: .9rem;
        }

        @media (max-width: 767.98px) {
            .content-wrapper { padding-left: 12px; padding-right: 12px; }
            .viewer-box { height: 55vh; min-height: 340px; padding: 10px; }
            .iiif-identity__card { padding: 1rem; }
            .iiif-identity__body { flex-direction: column; gap: 1rem; }
            .iiif-logo-column { flex: 0 0 auto; width: 100%; }
            .iiif-logo-panel { min-height: 90px; }
            .iiif-logo { max-height: 80px; }
        }
        @media (max-width: 575.98px) {
            .iiif-summary { grid-template-columns: 1fr; gap: .15rem; }
            .iiif-summary dd { margin-bottom: .55rem; }
        }
    </style>
<?php include __DIR__ . '/../includes/module-head.php'; ?>
</head>

<body class="kandaga-module kandaga-standalone-page kandaga-viewer-page">

    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="content-wrapper container">
        <?php if ($found && !$imageAllowed): ?>
            <div class="alert alert-warning text-center mt-5">
                <i class="fas fa-shield-alt me-2" aria-hidden="true"></i>
                Naskah ini berstatus terbatas/menunggu persetujuan atau ditandai sensitif tanpa bukti persetujuan. Hanya metadata yang ditampilkan; viewer IIIF tidak tersedia.
            </div>
        <?php elseif ($found && $manifestUrl !== ''): ?>
            <div class="viewer-header">
                <h1 class="viewer-title"><?= $escape($judul) ?></h1>
                <?php if ($kode !== ''): ?>
                    <div class="viewer-code"><i class="fas fa-barcode me-1"></i> Kode: <?= $escape($kode) ?></div>
                <?php endif; ?>
                <div class="viewer-back">
                    <a href="<?= $escape(BASE_URL . '/detail?id=' . (int) $id) ?>"><i class="fas fa-arrow-left me-1"></i> Kembali ke detail naskah</a>
                </div>
            </div>

            <div class="viewer-box" id="viewer-container">
                <div id="tify-canvas">
                    <div class="loading-state text-muted"><i class="fas fa-spinner fa-spin me-2"></i> Memuat Naskah...</div>
                </div>
            </div>

            <section class="iiif-identity" aria-label="Identitas arsip digital">
                <?php if ($manifestMismatch): ?>
                    <div class="iiif-alert"><i class="fas fa-shield-alt me-2" aria-hidden="true"></i> Parameter <code>manifest</code> pada URL tidak dipakai karena berbeda dengan manifest yang tersimpan untuk naskah ini.</div>
                <?php endif; ?>

                <article class="iiif-identity__card">
                    <div class="iiif-identity__body">
                        <dl class="iiif-summary">
                            <dt>Penyedia</dt>
                            <dd><?= $renderValue($providerName) ?></dd>

                            <dt>Label Manifest</dt>
                            <dd><?= $renderValue($manifestLabel) ?></dd>

                            <dt>Permalink</dt>
                            <dd><?= $renderValue($itemPermalink, $itemPermalink) ?></dd>

                            <dt>Deksripsi</dt>
                            <dd><?= $renderValue($providerNote) ?></dd>

                            <dt>Web proyek</dt>
                            <dd><?= $renderValue($providerWeb, $providerWeb) ?></dd>

                            <dt>Informasi kontak</dt>
                            <dd>
                                <?php if ($providerEmail !== ''): ?>
                                    <a href="mailto:<?= $escape($providerEmail) ?>"><?= $escape($providerEmail) ?></a>
                                <?php else: ?>
                                    <span class="iiif-muted">Belum tercatat</span>
                                <?php endif; ?>
                            </dd>

                            <dt>Atribusi</dt>
                            <dd>
                                <?= $renderValue($manifestAttribution) ?>
                                <?php if ($manifestRights !== ''): ?>
                                    <a class="ms-2 small" href="<?= $escape($manifestRights) ?>" target="_blank" rel="noopener noreferrer">Ketentuan penyedia</a>
                                <?php endif; ?>
                            </dd>
                        </dl>

                        <div class="iiif-logo-column">
                            <div class="iiif-logo-panel">
                                <?php if ($providerLogo !== ''): ?>
                                    <img class="iiif-logo" src="<?= $escape($providerLogo) ?>" alt="Logo proyek <?= $escape($providerName ?: 'penyedia') ?>">
                                <?php else: ?>
                                    <span class="iiif-logo-missing"><i class="fas fa-image me-1" aria-hidden="true"></i> Logo penyedia belum tersedia</span>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-light text-info border iiif-logo-info w-100 d-inline-flex align-items-center justify-content-center gap-1"
                                    data-bs-toggle="modal" data-bs-target="#modalDisklaimerIiif"
                                    title="Keterangan penafian" aria-label="Lihat keterangan penafian">
                                <i class="fas fa-circle-info" aria-hidden="true"></i><span>Disclaimer</span>
                            </button>
                        </div>
                    </div>

                    <?php if (empty($manifestMeta['ok'])): ?>
                        <p class="iiif-note"><i class="fas fa-circle-info me-1" aria-hidden="true"></i> Metadata manifest tidak dapat dimuat: <?= $escape($manifestMeta['error'] ?? 'tidak diketahui') ?></p>
                    <?php endif; ?>
                </article>
            </section>

            <div class="modal fade" id="modalDisklaimerIiif" tabindex="-1" aria-labelledby="modalDisklaimerIiifTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalDisklaimerIiifTitle"><i class="fas fa-circle-info me-2" aria-hidden="true"></i>Keterangan Penafian</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-3">
                                Viewer ini menyajikan citra melalui mekanisme distribusi data standar IIIF dari manifest yang tersimpan pada data kanonik naskah. KANDAGA tidak mengelola, menyalin, atau mengklaim hak atas citra eksternal; atribusi dan ketentuan penggunaannya tetap mengikuti penyedia repositori.
                            </p>
                            <ul class="iiif-disclaimer-list mb-3">
                                <li>
                                    <strong>Provenansi pratinjau:</strong>
                                    <?= $renderValue($imageProvenance['penyedia']) ?>
                                    · <?= $escape($imageProvenance['sumber']) ?>
                                    <?php if ($imageProvenance['rights'] !== ''): ?>
                                        · <a href="<?= $escape($imageProvenance['rights']) ?>" target="_blank" rel="noopener noreferrer">Ketentuan penyedia</a>
                                    <?php endif; ?>
                                </li>
                                <li>Pratinjau lokal dan eksternal mengikuti ketentuan yang sama.</li>
                                <li>Logo penyedia ditampilkan sebagai atribusi; haknya tetap pada penyedia.</li>
                            </ul>
                            <p class="small text-muted mb-0">Untuk keterangan lebih lanjut, silakan menghubungi langsung penyedia repositori terkait.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif (!$found): ?>
            <div class="alert alert-danger text-center mt-5"><i class="fas fa-exclamation-triangle me-2"></i> Data naskah tidak ditemukan.</div>
        <?php else: ?>
            <div class="alert alert-warning text-center mt-5"><i class="fas fa-exclamation-triangle me-2"></i> Naskah ini tidak memiliki manifest IIIF yang tersimpan.</div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="<?= BASE_URL ?>/assets/js/jquery-3.6.0.min.js"></script>
    <script src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= BASE_URL ?>/assets/js/tify.js"></script>

    <?php if ($found && $imageAllowed && $manifestUrl !== ''): ?>
    <script>
        $(document).ready(function() {
            try {
                new Tify({
                    container: '#tify-canvas',
                    manifestUrl: <?= json_encode($manifestUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                });
                $('.loading-state').hide();
            } catch (e) {
                console.error('Tify gagal dimuat:', e);
                $('#tify-canvas').html('<div class="alert alert-danger">Viewer gagal memuat manifest.</div>');
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
