<?php
if (PHP_SAPI !== 'cli') exit;
putenv('KANDAGA_FORCE_HTTPS=1');
require dirname(__DIR__) . '/config/bootstrap.php';

function checkPolicy(bool $ok, string $name): void {
    if (!$ok) throw new RuntimeException("Kebijakan gagal: $name");
}
$cookie = session_get_cookie_params();
checkPolicy($cookie['secure'] && $cookie['httponly'] && $cookie['samesite'] === 'Lax', 'cookie HTTPS');
checkPolicy(ini_get('session.use_strict_mode') && ini_get('session.use_only_cookies'), 'sesi');
checkPolicy(strlen($_SESSION['csrf_token']) === 64, 'token formulir');
checkPolicy(!kandagaSessionExpired(43199, 0, 41400), 'sesi aktif');
checkPolicy(kandagaSessionExpired(43200, 0, 43199), 'batas absolut');
checkPolicy(kandagaSessionExpired(1800, 0, 0), 'batas tidak aktif');
checkPolicy(kandagaMatchesOrigin('https://katalog.test', 'KATALOG.test:443', true), 'HTTPS');
checkPolicy(kandagaMatchesOrigin('http://localhost:8080', 'localhost:8080', false), 'port lokal');
checkPolicy(!kandagaMatchesOrigin('https://katalog.test', 'katalog.test:8443', true), 'port berbeda');
checkPolicy(!kandagaMatchesOrigin('http://katalog.test', 'katalog.test', true), 'skema berbeda');
checkPolicy(!kandagaMatchesOrigin('null', 'katalog.test', true), 'origin tidak diketahui');
session_destroy();
echo "Kebijakan sesi dan Origin sesuai.\n";
