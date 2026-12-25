<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/admin/includes/update-engine.php';

$baseline = KandagaUpdater::json(dirname(__DIR__).'/update-manifest.json');
// Exercise the adaptive policy even if a later release explicitly mandates full backup.
$baseline['backup'] = ['default'=>'auto', 'database'=>'auto', 'allow_code_only'=>true];
$ready = array_map(static fn($m) => $m + ['state'=>'applied'], $baseline['migrations']);
$last = array_key_last($ready);
function checkBackup(array $package, array $states, string $expected, string $source='upload'): void {
    $plan = KandagaUpdater::backupPlan($package, $states, $source);
    if ($plan['recommended_backup'] !== $expected ||
        $plan['code_only_allowed'] !== ($expected === 'code') ||
        in_array('code', $plan['backup_options'], true) !== ($expected === 'code') ||
        !in_array('full', $plan['backup_options'], true) || !$plan['backup_reason']) {
        throw new RuntimeException('Rekomendasi cadangan salah: '.json_encode($plan));
    }
}
checkBackup($baseline, $ready, 'code');
checkBackup($baseline, $ready, 'code', 'repository');
checkBackup($baseline, $ready, 'full', 'database');
checkBackup($baseline, [], 'full');
foreach (['pending','verify_existing','unknown'] as $state) {
    $changed = $ready;
    $changed[$last]['state'] = $state;
    checkBackup($baseline, $changed, 'full');
}
$changed = $ready;
$changed[0]['sha256'] = str_repeat('0', 64);
checkBackup($baseline, $changed, 'full');
$forced = $baseline;
$forced['backup']['allow_code_only'] = false;
checkBackup($forced, $ready, 'full');
$forced = $baseline;
$forced['backup']['database'] = 'required';
checkBackup($forced, $ready, 'full');
checkBackup(['migrations'=>[]], [], 'code');
echo "Kebijakan cadangan otomatis lulus.\n";
