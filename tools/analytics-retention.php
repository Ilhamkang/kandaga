<?php
/**
 * Pemeliharaan retensi analitik KANDAGA (CLI).
 *
 * Menjalankan anonimisasi IP jaringan dan penghapusan log lama sesuai
 * config/analytics.php:detail_retention_days (default 90 hari). Tidak mencetak
 * alamat IP atau informasi sensitif lainnya.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/analytics.php';

$days = (int) kandagaAnalyticsSettings()['detail_retention_days'];

try {
    $maskSql = static function (string $column): string {
        return "CASE
            WHEN {$column} REGEXP '^[0-9]+\\\\.[0-9]+\\\\.[0-9]+\\\\.[0-9]+$'
                THEN INET_NTOA(INET_ATON({$column}) & 0xFFFFFF00)
            WHEN INET6_ATON({$column}) IS NOT NULL
                THEN INET6_NTOA(INET6_ATON({$column}) & UNHEX('FFFFFFFFFFFFFFFF0000000000000000'))
            ELSE '' END";
    };

    $ipNaskah = $maskSql('ip_address');
    $conn->query("UPDATE naskah_views SET ip_address = {$ipNaskah}, user_agent = NULL WHERE ip_address IS NOT NULL OR user_agent IS NOT NULL");

    $ipWebsite = $maskSql('ip_address');
    $conn->query("UPDATE website_visits SET ip_address = {$ipWebsite}, user_agent = NULL WHERE ip_address IS NOT NULL OR user_agent IS NOT NULL");

    $ipUser = $maskSql('ip_address');
    $conn->query("UPDATE user_logs SET ip_address = {$ipUser} WHERE ip_address IS NOT NULL");

    $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));
    $delete = static function (mysqli $conn, string $table, string $column, string $cutoff): int {
        $stmt = $conn->prepare("DELETE FROM {$table} WHERE {$column} < ?");
        $stmt->bind_param('s', $cutoff);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    };

    $a = $delete($conn, 'naskah_views', 'visited_at', $cutoff);
    $b = $delete($conn, 'website_visits', 'visited_at', $cutoff);
    $c = $delete($conn, 'user_logs', 'waktu', $cutoff);

    echo "retensi_hari={$days}\n";
    echo "dihapus_naskah_views={$a}\n";
    echo "dihapus_website_visits={$b}\n";
    echo "dihapus_user_logs={$c}\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Gagal menjalankan retensi analitik: ' . $error->getMessage() . "\n");
    exit(1);
}
