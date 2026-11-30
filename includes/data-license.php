<?php
/**
 * Kebijakan lisensi data, provenansi citra, dan pembatasan publikasi KANDAGA.
 *
 * Modul ini hanya merangkum kebijakan. Ia tidak mengalihkan hak atas karya
 * pihak ketiga dan tidak mengubah data kanonik di database.
 */
if (!function_exists('kandagaLicenseMatrix')) {
    /**
     * Matriks lisensi data yang ditampilkan di halaman kebijakan dan dipakai
     * sebagai dasar kolom sumber/lisensi/rights pada ekspor satuan.
     *
     * @return array<int,array{jenis:string,lisensi:string,url:string,catatan:string}>
     */
    function kandagaLicenseMatrix(): array
    {
        return [
            [
                'jenis' => 'Fakta katalog: judul, kode inventaris, aksara, bahasa, alas tulis, tahun, dan data deskriptif fisik',
                'lisensi' => 'CC BY 4.0',
                'url' => 'https://creativecommons.org/licenses/by/4.0/deed.id',
                'catatan' => 'Atribusi tetap dianjurkan dengan menyebut KANDAGA Union Catalog dan sumber asalnya.',
            ],
            [
                'jenis' => 'Teks deskripsi asli yang disusun kurator KANDAGA',
                'lisensi' => 'CC BY-NC-SA 4.0',
                'url' => 'https://creativecommons.org/licenses/by-nc-sa/4.0/deed.id',
                'catatan' => 'Berlaku hanya untuk teks yang hak ciptanya memang melekat pada KANDAGA.',
            ],
            [
                'jenis' => 'Teks saduran katalog cetak, buku inventaris, disertasi, atau jurnal',
                'lisensi' => '© sumber',
                'url' => '',
                'catatan' => 'Ditampilkan sebagai rujukan dengan atribusi; tidak dilisensikan ulang oleh KANDAGA.',
            ],
            [
                'jenis' => 'Citra naskah, pratinjau lokal, manifest IIIF, dan logo penyedia',
                'lisensi' => 'Hak penyedia',
                'url' => '',
                'catatan' => 'Tunduk pada ketentuan repositori atau pemilik hak masing-masing; KANDAGA tidak mengklaim hak.',
            ],
            [
                'jenis' => 'Kode aplikasi KANDAGA',
                'lisensi' => 'AGPL-3.0',
                'url' => 'https://github.com/Ilhamkang/kandaga/blob/main/LICENSE',
                'catatan' => 'Tidak meliputi data naskah, metadata, maupun materi pihak ketiga.',
            ],
        ];
    }
}

if (!function_exists('kandagaRecordLicense')) {
    /**
     * Ringkasan lisensi per rekaman untuk ditulis ke dalam ekspor satuan.
     *
     * @param array<string,mixed> $row
     * @param array<int,string> $sources Daftar sitasi bibliografi terkait.
     * @return array{sumber:string,lisensi:string,rights:string}
     */
    function kandagaRecordLicense(array $row, array $sources = [], string $rightsUrl = ''): array
    {
        $parts = ['KANDAGA Union Catalog'];
        foreach (['nama_tempat', 'penyedia_akses'] as $field) {
            $value = trim(strip_tags((string) ($row[$field] ?? '')));
            if ($value !== '') $parts[] = $value;
        }
        foreach ($sources as $source) {
            $source = trim(strip_tags((string) $source));
            if ($source !== '' && !in_array($source, $parts, true)) $parts[] = $source;
        }
        $parts = array_values(array_unique($parts));

        $rights = trim($rightsUrl);
        if ($rights === '' || !filter_var($rights, FILTER_VALIDATE_URL)) {
            $base = defined('BASE_URL') && BASE_URL !== '' ? BASE_URL : 'https://katalog.kairaga.com';
            $rights = rtrim($base, '/') . '/pages/data-license';
        }

        return [
            'sumber' => implode('; ', $parts),
            'lisensi' => 'CC BY 4.0 (fakta); CC BY-NC-SA 4.0 (teks asli KANDAGA); '
                . '© sumber (teks katalog cetak, hanya rujukan beratribusi, tidak dilisensikan ulang); '
                . 'hak penyedia (citra)',
            'rights' => $rights,
        ];
    }
}

if (!function_exists('kandagaAvailableColumns')) {
    /**
     * Mengembalikan kolom yang benar-benar tersedia pada skema aktif.
     * Dipakai agar halaman publik tetap berjalan sebelum migrasi 025/026
     * dijalankan, sementara helper kebijakan memakai nilai default yang aman.
     *
     * @param mysqli $conn
     * @param array<int,string> $wanted
     * @return array<int,string>
     */
    function kandagaAvailableColumns($conn, string $table, array $wanted): array
    {
        $available = [];
        if (!($conn instanceof mysqli)) return $available;
        try {
            $stmt = $conn->prepare(
                'SELECT COLUMN_NAME FROM information_schema.COLUMNS
                 WHERE table_schema = DATABASE() AND table_name = ?'
            );
            if (!$stmt) return $available;
            $stmt->bind_param('s', $table);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) $available[$row['COLUMN_NAME']] = true;
            $stmt->close();
        } catch (Throwable $e) {
            return [];
        }
        return array_values(array_filter($wanted, static fn($column): bool => isset($available[$column])));
    }
}

if (!function_exists('kandagaPublicationAllowsImage')) {
    /**
     * Naskah sakral/adat hanya mendapat pratinjau bila status terbit DAN bukti
     * persetujuan tertulis/terdokumentasi tercatat. Rekaman lama tanpa kolom
     * dianggap terbit agar data existing tidak hilang (default "terbit").
     *
     * @param array<string,mixed> $row
     */
    function kandagaPublicationAllowsImage(array $row): bool
    {
        $status = trim((string) ($row['izin_publikasi'] ?? 'terbit'));
        if ($status !== '' && $status !== 'terbit') return false;
        $sensitif = (int) ($row['sensitif_adat'] ?? 0) === 1;
        if (!$sensitif) return true;
        return trim((string) ($row['bukti_persetujuan'] ?? '')) !== '';
    }
}

if (!function_exists('kandagaImageProvenance')) {
    /**
     * Provenansi ringkas untuk pratinjau lokal/eksternal.
     *
     * @param array<string,mixed> $row
     * @param array<string,mixed> $provider
     * @return array{penyedia:string,sumber:string,rights:string,catatan:string}
     */
    function kandagaImageProvenance(array $row, array $provider = []): array
    {
        $penyedia = trim(strip_tags((string) ($provider['nama'] ?? ($row['penyedia_akses'] ?? ''))));
        if ($penyedia === '') $penyedia = 'Provenansi belum tercatat';
        $sumber = trim(strip_tags((string) ($row['nama_tempat'] ?? ($row['tempat'] ?? ''))));
        if ($sumber === '') $sumber = 'Belum tercatat';
        $rights = trim((string) ($provider['web_proyek'] ?? ($row['url_repositori'] ?? '')));
        if ($rights !== '' && !filter_var($rights, FILTER_VALIDATE_URL)) $rights = '';
        return [
            'penyedia' => $penyedia,
            'sumber' => $sumber,
            'rights' => $rights,
            'catatan' => 'Pratinjau lokal/eksternal tunduk pada atribusi dan ketentuan penyedia; '
                . 'KANDAGA tidak mengklaim hak atas citra.',
        ];
    }
}

if (!function_exists('kandagaPublicLocationParts')) {
    /**
     * Satuan administratif yang boleh ditampilkan publik untuk lokasi pribadi.
     * Hanya kecamatan, kabupaten/kota, dan provinsi yang diambil; jalan, nomor,
     * kode pos, kontak, dan foto tidak pernah masuk ke keluaran ini.
     *
     * @param array<string,mixed> $row
     * @return array<int,string>
     */
    function kandagaPublicLocationParts(array $row): array
    {
        $kota = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($row['kota_kabupaten'] ?? ''))));
        $alamat = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($row['alamat'] ?? ''))));
        $sumber = $alamat;
        if ($kota !== '' && stripos($sumber, $kota) === false) $sumber .= ', ' . $kota;

        $bagian = [];
        $tambah = static function (string $label) use (&$bagian): void {
            $label = trim(preg_replace('/\s+/u', ' ', $label));
            $label = trim(preg_replace('/\s+\d{4,5}$/u', '', $label));
            if ($label === '') return;
            $kunci = strtolower(preg_replace(
                '/^(Provinsi|Daerah Khusus Ibukota|DKI|Kota|Kabupaten|Kab\.|Kecamatan|Kec\.)\s+/iu',
                '',
                $label
            ));
            foreach ($bagian as $ada) {
                $kunciAda = strtolower(preg_replace(
                    '/^(Provinsi|Daerah Khusus Ibukota|DKI|Kota|Kabupaten|Kab\.|Kecamatan|Kec\.)\s+/iu',
                    '',
                    $ada
                ));
                if ($kunciAda === $kunci) return;
            }
            $bagian[] = $label;
        };

        if (preg_match('/(?:Kecamatan|Kec\.)\s+([^,]+)/iu', $sumber, $cocok)) {
            $tambah('Kecamatan ' . trim($cocok[1]));
        }

        $adaKabupaten = false;
        if (preg_match('/(?<!Ibukota)\b(Kabupaten|Kab\.|Kota)\s+([^,]+)/iu', $sumber, $cocok)) {
            $jenis = preg_replace('/^Kab\./iu', 'Kabupaten', trim($cocok[1]));
            $tambah($jenis . ' ' . trim($cocok[2]));
            $adaKabupaten = true;
        }
        if ($kota !== '' && !$adaKabupaten) {
            $tambah(preg_replace('/^Kab\./iu', 'Kabupaten', $kota));
        }

        $adaProvinsi = false;
        if (preg_match('/(?:Provinsi|Daerah Khusus Ibukota|DKI)\s+[^,]+/iu', $sumber, $cocok)) {
            $tambah(trim($cocok[0]));
            $adaProvinsi = true;
        }
        if (!$adaProvinsi) {
            $daftarProvinsi = [
                'Aceh', 'Bali', 'Banten', 'Bengkulu', 'DI Yogyakarta', 'DKI Jakarta',
                'Gorontalo', 'Jambi', 'Jawa Barat', 'Jawa Tengah', 'Jawa Timur',
                'Kalimantan Barat', 'Kalimantan Selatan', 'Kalimantan Tengah',
                'Kalimantan Timur', 'Kalimantan Utara', 'Kepulauan Bangka Belitung',
                'Kepulauan Riau', 'Lampung', 'Maluku', 'Maluku Utara',
                'Nusa Tenggara Barat', 'Nusa Tenggara Timur', 'Papua', 'Papua Barat',
                'Papua Barat Daya', 'Papua Pegunungan', 'Papua Selatan', 'Papua Tengah',
                'Riau', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tengah',
                'Sulawesi Tenggara', 'Sulawesi Utara', 'Sumatera Barat',
                'Sumatera Selatan', 'Sumatera Utara',
            ];
            foreach ($daftarProvinsi as $provinsi) {
                if (preg_match('/(?<![[:alpha:]])' . preg_quote($provinsi, '/') . '(?![[:alpha:]])/iu', $sumber)) {
                    $tambah($provinsi);
                    break;
                }
            }
        }

        return $bagian;
    }
}

if (!function_exists('kandagaPublicLocationInfo')) {
    /**
     * Alamat lengkap hanya dipublikasikan untuk institusi atau bila ada izin
     * tertulis. Untuk lokasi pribadi, publik hanya melihat kecamatan,
     * kabupaten/kota, provinsi bila tercatat, serta foto lokasi generik.
     *
     * @param array<string,mixed> $row
     * @return array{alamat:string,foto:string,ringkas:bool,catatan:string}
     */
    function kandagaPublicLocationInfo(array $row): array
    {
        $jenis = trim((string) ($row['jenis_koleksi'] ?? 'institusi'));
        $diizinkan = $jenis === 'institusi' || !empty($row['izin_tampil_alamat']);
        $negara = trim((string) ($row['negara'] ?? ''));
        $lengkap = trim((string) ($row['alamat'] ?? ''));

        if ($diizinkan) {
            $alamat = trim($lengkap . ' ' . $negara);
            return [
                'alamat' => $alamat !== '' ? $alamat : '-',
                'foto' => trim((string) ($row['foto_lokasi'] ?? '')),
                'ringkas' => false,
                'catatan' => '',
            ];
        }

        $bagian = kandagaPublicLocationParts($row);
        if (!$bagian && $negara !== '') $bagian[] = $negara;
        return [
            'alamat' => $bagian ? implode(' · ', $bagian) : 'Lokasi pribadi/komunitas',
            'foto' => $jenis === 'pribadi' ? trim((string) ($row['foto_lokasi'] ?? '')) : '',
            'ringkas' => true,
            'catatan' => '',
        ];
    }
}
