<?php
// Tag GA4 untuk halaman publik sengaja dinonaktifkan. KANDAGA menggunakan
// statistik agregat lokal dan tidak mengirim data pengunjung ke layanan eksternal.
// Pengaturan ini tidak bergantung pada konfigurasi lokal agar tidak aktif kembali
// tanpa keputusan kebijakan dan pemberitahuan privasi yang sesuai.
require_once __DIR__ . '/../config/analytics.php';
$kandagaGaSettings = kandagaAnalyticsSettings();
$kandagaGaId = (string) ($kandagaGaSettings['google_measurement_id'] ?? '');
$kandagaGaPublicEnabled = !empty($kandagaGaSettings['ga4_public_enabled']);
if ($kandagaGaPublicEnabled && $kandagaGaId !== ''):
?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars($kandagaGaId, ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '<?= htmlspecialchars($kandagaGaId, ENT_QUOTES, 'UTF-8') ?>', {anonymize_ip: true});
</script>
<?php endif; ?>
