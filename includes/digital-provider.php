<?php
/**
 * Master penyedia arsip digital.
 *
 * Menyimpan identitas proyek digitalisasi (nama, web, logo, keterangan, dan
 * kontak) agar halaman viewer tidak perlu menampilkan seluruh metadata katalog
 * maupun manifest. Data ini bukan klaim lisensi atas citra naskah.
 */
if (!function_exists('kandagaDigitalProviderSchemaReady')) {
    function kandagaDigitalProviderSchemaReady(mysqli $conn): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            $table = (int) $conn->query(
                "SELECT COUNT(*) AS total FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_penyedia_arsip'"
            )->fetch_assoc()['total'];
            $column = (int) $conn->query(
                "SELECT COUNT(*) AS total FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'katalog'
                   AND COLUMN_NAME = 'id_penyedia_arsip'"
            )->fetch_assoc()['total'];
            $ready = $table > 0 && $column > 0;
        } catch (Throwable $error) {
            $ready = false;
        }
        return $ready;
    }
}

if (!function_exists('kandagaDigitalProviderOptions')) {
    /** @return array<int,string> */
    function kandagaDigitalProviderOptions(mysqli $conn, bool $activeOnly = true): array
    {
        if (!kandagaDigitalProviderSchemaReady($conn)) {
            return [];
        }
        $sql = 'SELECT id_penyedia_arsip, nama FROM tb_penyedia_arsip';
        if ($activeOnly) {
            $sql .= ' WHERE aktif = 1';
        }
        $sql .= ' ORDER BY urutan, nama';
        $result = $conn->query($sql);
        $options = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $options[(int) $row['id_penyedia_arsip']] = (string) $row['nama'];
            }
        }
        return $options;
    }
}

if (!function_exists('kandagaDigitalProviderFetch')) {
    /** @return array<string,mixed>|null */
    function kandagaDigitalProviderFetch(mysqli $conn, int $id): ?array
    {
        if ($id < 1 || !kandagaDigitalProviderSchemaReady($conn)) {
            return null;
        }
        $stmt = $conn->prepare(
            'SELECT id_penyedia_arsip, nama, web_proyek, logo_url, keterangan,
                    email_kontak, urutan, aktif
             FROM tb_penyedia_arsip WHERE id_penyedia_arsip = ?'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }
}

if (!function_exists('kandagaDigitalProviderResolve')) {
    /**
     * Ambil penyedia dari relasi kanonik; untuk data lama/import, cocokkan nama
     * yang tersimpan di penyedia_akses.
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    function kandagaDigitalProviderResolve(mysqli $conn, array $row): array
    {
        if (!kandagaDigitalProviderSchemaReady($conn)) {
            return [];
        }
        $id = (int) ($row['id_penyedia_arsip'] ?? 0);
        if ($id > 0) {
            $provider = kandagaDigitalProviderFetch($conn, $id);
            if ($provider) {
                return $provider;
            }
        }
        $name = trim((string) ($row['penyedia_akses'] ?? ''));
        if ($name === '') {
            return [];
        }
        $stmt = $conn->prepare(
            'SELECT id_penyedia_arsip, nama, web_proyek, logo_url, keterangan,
                    email_kontak, urutan, aktif
             FROM tb_penyedia_arsip WHERE nama = ? LIMIT 1'
        );
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $result = $stmt->get_result();
        $provider = $result->fetch_assoc();
        $stmt->close();
        return $provider ?: [];
    }
}

if (!function_exists('kandagaDigitalProviderUsage')) {
    function kandagaDigitalProviderUsage(mysqli $conn, int $id): int
    {
        if ($id < 1 || !kandagaDigitalProviderSchemaReady($conn)) {
            return 0;
        }
        $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM katalog WHERE id_penyedia_arsip = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }
}

if (!function_exists('kandagaDigitalProviderSanitize')) {
    /** @return array{data:array<string,mixed>,errors:array<int,string>} */
    function kandagaDigitalProviderSanitize(array $input): array
    {
        $errors = [];
        $nama = trim(strip_tags((string) ($input['nama'] ?? '')));
        if ($nama === '') {
            $errors[] = 'Nama penyedia wajib diisi.';
        } elseif (mb_strlen($nama, 'UTF-8') > 255) {
            $errors[] = 'Nama penyedia maksimal 255 karakter.';
        }

        $urls = [];
        foreach (['web_proyek' => 'Web proyek', 'logo_url' => 'URL logo'] as $field => $label) {
            $value = trim((string) ($input[$field] ?? ''));
            if ($value !== '') {
                if (mb_strlen($value, 'UTF-8') > 255 || !filter_var($value, FILTER_VALIDATE_URL)
                    || !in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                    $errors[] = $label . ' harus berupa URL http/https maksimal 255 karakter.';
                }
            }
            $urls[$field] = $value;
        }

        $email = trim((string) ($input['email_kontak'] ?? ''));
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 255)) {
            $errors[] = 'Informasi kontak harus berupa alamat email yang valid.';
        }

        $keterangan = trim(strip_tags((string) ($input['keterangan'] ?? '')));
        if (mb_strlen($keterangan, 'UTF-8') > 500) {
            $errors[] = 'Keterangan maksimal 500 karakter.';
        }

        $urutan = filter_var($input['urutan'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]);
        if ($urutan === false) {
            $urutan = 0;
        }

        return [
            'data' => [
                'nama' => $nama,
                'web_proyek' => $urls['web_proyek'],
                'logo_url' => $urls['logo_url'],
                'keterangan' => $keterangan,
                'email_kontak' => $email,
                'urutan' => (int) $urutan,
                'aktif' => !empty($input['aktif']) ? 1 : 0,
            ],
            'errors' => $errors,
        ];
    }
}
