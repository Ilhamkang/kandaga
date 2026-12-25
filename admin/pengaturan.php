<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/request.php';
require_once __DIR__ . '/../includes/mail-settings.php';
kandagaAuthorize(true);
$settings = kandagaMailSettings($conn);
require_once __DIR__.'/../includes/registration.php';
$registration = kandagaRegistrationSettings($conn);
$error = trim((string)($_GET['error'] ?? ''));
?><div class="admin-page-header d-flex justify-content-between align-items-start mb-3"><div><h1><i class="fa-solid fa-sliders me-2"></i>Pengaturan</h1><p>Kelola layanan dan perilaku administratif Kandaga dalam satu tempat.</p></div></div>
<?php if (isset($_GET['saved'])): ?><div class="alert alert-success">Pengaturan email tersimpan. SMTP tetap nonaktif sampai koneksi diuji.</div><?php endif; ?>
<?php if (isset($_GET['tested'])): ?><div class="alert alert-success">Email uji berhasil dikirim. Balasan feedback sekarang aktif.</div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if (isset($_GET['registration'])): ?><div class="alert alert-success">Pengaturan pendaftaran tersimpan.</div><?php endif; ?>
<section class="kandaga-settings-card mb-3">
    <h2>Pendaftaran kontributor</h2>
    <?php if (!kandagaRegistrationReady($conn)): ?>
        <p>Jalankan migrasi 028 melalui Pusat Pembaruan sebelum membuka pendaftaran.</p>
    <?php else: ?>
    <p class="kandaga-settings-help">Konfirmasi email wajib untuk pendaftaran publik baru. Mode berlaku saat email dikonfirmasi. Akun lama dan akun buatan admin tetap mengikuti persetujuan yang sudah ada.</p>
    <?php if (!$settings['enabled'] || !$registration['site_url']): ?>
        <div class="alert alert-warning">Lengkapi pengaturan pendaftaran dan aktifkan SMTP melalui email uji agar tautan terkirim.</div>
    <?php endif; ?>
    <form method="post" action="<?= BASE_URL ?>/admin/actions/mail-settings.php">
        <input type="hidden" name="action" value="registration">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <div class="row g-3 mb-3">
            <label class="col-md-4">Setelah konfirmasi
                <select name="mode" class="form-select">
                    <option value="manual">Tunggu persetujuan admin</option>
                    <option value="auto" <?= $registration['automatic'] ? 'selected' : '' ?>>Setujui kontributor otomatis</option>
                </select>
            </label>
            <label class="col-md-4">URL utama KANDAGA
                <input class="form-control" type="url" name="site_url" placeholder="https://katalog.example.org" maxlength="500" value="<?= htmlspecialchars($registration['site_url']) ?>" required>
                <small>Sertakan subfolder instalasi jika ada.</small>
            </label>
            <label class="col-md-4">Email notifikasi admin
                <input class="form-control" type="email" name="notify_email" value="<?= htmlspecialchars($registration['notify_email']) ?>" required>
            </label>
        </div>
        <button class="btn btn-primary">Simpan pengaturan pendaftaran</button>
    </form>
    <?php endif; ?>
</section>
<div class="kandaga-settings-grid">
 <section class="kandaga-settings-card"><h2>Email &amp; Notifikasi</h2><p class="kandaga-settings-help">Gunakan SMTP mailbox <code>katalog@kairaga.com</code> untuk membalas feedback dari dashboard. Password tidak disimpan di tabel maupun di ZIP.</p>
  <div class="kandaga-settings-status mb-3"><strong><?= $settings['password_configured'] ? 'Kredensial SMTP tersedia' : 'SMTP belum dikonfigurasi' ?></strong><span class="small text-muted">Status pengiriman: <?= (int)$settings['enabled'] ? 'aktif' : 'nonaktif' ?> · Simpan lalu kirim email uji untuk mengaktifkan.</span></div>
  <form method="post" action="<?= BASE_URL ?>/admin/actions/mail-settings.php"><input type="hidden" name="action" value="save"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
   <div class="row g-2"><div class="mb-3 col-md-8"><label class="form-label" for="smtpHost">SMTP host</label><input id="smtpHost" class="form-control" name="smtp_host" value="<?= htmlspecialchars($settings['smtp_host'], ENT_QUOTES, 'UTF-8') ?>" placeholder="mail.example.com" required></div><div class="mb-3 col-md-4"><label class="form-label" for="smtpPort">Port</label><input id="smtpPort" class="form-control" type="number" min="1" max="65535" name="smtp_port" value="<?= (int)$settings['smtp_port'] ?>" required></div></div>
   <div class="row g-2"><div class="mb-3 col-md-5"><label class="form-label" for="smtpEncryption">Enkripsi</label><select id="smtpEncryption" class="form-select" name="encryption"><option value="ssl" <?= $settings['encryption']==='ssl'?'selected':'' ?>>SSL</option><option value="tls" <?= $settings['encryption']==='tls'?'selected':'' ?>>STARTTLS</option><option value="none" <?= $settings['encryption']==='none'?'selected':'' ?>>Tanpa enkripsi</option></select></div><div class="mb-3 col-md-7"><label class="form-label" for="smtpUsername">Username SMTP</label><input id="smtpUsername" class="form-control" type="email" name="username" value="<?= htmlspecialchars($settings['username'], ENT_QUOTES, 'UTF-8') ?>" placeholder="katalog@kairaga.com" required></div></div>
   <div class="mb-3"><label class="form-label" for="smtpPassword">Password SMTP</label><input id="smtpPassword" class="form-control" type="password" name="password" value="" autocomplete="new-password" placeholder="Kosongkan jika tidak berubah"><small class="form-text text-muted">Ditulis ke file rahasia lokal server, bukan ke database.</small></div>
   <div class="row g-2"><div class="mb-3 col-md-7"><label class="form-label" for="fromEmail">Alamat pengirim</label><input id="fromEmail" class="form-control" type="email" name="from_email" value="<?= htmlspecialchars($settings['from_email'], ENT_QUOTES, 'UTF-8') ?>" required></div><div class="mb-3 col-md-5"><label class="form-label" for="fromName">Nama pengirim</label><input id="fromName" class="form-control" name="from_name" value="<?= htmlspecialchars($settings['from_name'], ENT_QUOTES, 'UTF-8') ?>" required></div></div>
   <div class="mb-3"><label class="form-label" for="testRecipient">Penerima email uji</label><input id="testRecipient" class="form-control" type="email" name="test_recipient" value="<?= htmlspecialchars($settings['test_recipient'], ENT_QUOTES, 'UTF-8') ?>" placeholder="admin@example.com"></div>
   <div class="kandaga-settings-actions"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan pengaturan</button><button class="btn btn-outline-secondary" type="submit" name="action" value="test" formaction="<?= BASE_URL ?>/admin/actions/mail-settings.php"><i class="fa-solid fa-paper-plane me-1"></i>Kirim email uji</button></div>
  </form>
 </section>
 <aside class="kandaga-settings-card"><h2>Bagian pengaturan</h2><p class="kandaga-settings-help">Pengaturan dibuat bertahap agar layanan baru tidak mengganggu katalog.</p><a class="d-block py-2" href="index.php?page=pengaturan"><i class="fa-solid fa-envelope me-2"></i>Email &amp; Notifikasi</a><a class="d-block py-2" href="index.php?page=manage-referensi"><i class="fa-solid fa-scroll me-2"></i>Preferensi Katalog</a><a class="d-block py-2" href="index.php?page=profil-user"><i class="fa-solid fa-user-gear me-2"></i>Profil Pengguna</a><a class="d-block py-2" href="index.php?page=update"><i class="fa-solid fa-cloud-arrow-down me-2"></i>Pusat Pembaruan</a><hr><small class="text-muted">File rahasia: <?= htmlspecialchars(basename($settings['config_path']), ENT_QUOTES, 'UTF-8') ?></small></aside>
</div>
