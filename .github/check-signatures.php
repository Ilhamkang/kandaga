<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/admin/includes/release-signature.php';

function testSignedManifest(array $manifest, string $pair): array {
    $manifest['signature'] = [
        'algorithm' => 'Ed25519',
        'key_id' => hash('sha256', sodium_crypto_sign_publickey($pair)),
        'value' => base64_encode(sodium_crypto_sign_detached(
            KandagaReleaseSignature::message($manifest), sodium_crypto_sign_secretkey($pair)
        )),
    ];
    return json_decode(json_encode($manifest, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
}

function expectRejected(array $manifest, array $keys): void {
    try {
        KandagaReleaseSignature::verify($manifest, $keys);
    } catch (RuntimeException $e) {
        return;
    }
    throw new RuntimeException('Verifikasi seharusnya menolak manifest uji.');
}

$old = sodium_crypto_sign_keypair();
$next = sodium_crypto_sign_keypair();
$a = base64_encode(sodium_crypto_sign_publickey($old));
$b = base64_encode(sodium_crypto_sign_publickey($next));
$transition = testSignedManifest([
    'version' => '3.1.84', 'release_keys' => [$a, $b],
    'files' => ['admin/update.php' => hash('sha256', 'contoh')],
    'delete' => [], 'migrations' => [], 'description' => 'Uji — pembaruan',
], $old);
KandagaReleaseSignature::verify($transition, [$a]);
$rotated = testSignedManifest(['version'=>'3.1.85', 'release_keys'=>[$b]], $next);
KandagaReleaseSignature::verify($rotated, $transition['release_keys']);
expectRejected($rotated, [$a]);
expectRejected($transition, [$b]);
expectRejected($transition, []);
$unsigned = $transition;
unset($unsigned['signature']);
expectRejected($unsigned, [$a]);
foreach (['files', 'delete', 'migrations', 'release_keys', 'version'] as $field) {
    $changed = $transition;
    $changed[$field] = ['perubahan'];
    expectRejected($changed, [$a]);
}
echo "Verifikasi manifest dan rotasi kunci lulus.\n";
