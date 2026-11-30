<?php
/**
 * Pembaca metadata manifest IIIF untuk halaman viewer.
 *
 * Hanya manifest https dari host yang sudah dikenal yang diambil. Manifest
 * dipakai sebagai lapisan informasi dari penyedia, bukan sebagai pengganti
 * data kanonik KANDAGA. Tidak ada citra yang diunduh atau disimpan lokal.
 */
if (!function_exists('kandagaIiifManifestHosts')) {
    function kandagaIiifManifestHosts(): array
    {
        return [
            'www.vhmml.org',
            'digitalcollections.universiteitleiden.nl',
            'iiif.bodleian.ox.ac.uk',
            'khastara-storage.perpusnas.go.id',
            'eap.bl.uk',
        ];
    }
}

if (!function_exists('kandagaIiifNormalizeManifestUrl')) {
    function kandagaIiifNormalizeManifestUrl($value): string
    {
        $value = trim((string) $value);
        if ($value === '' || strlen($value) > 2048 || preg_match('/\s/', $value)) {
            return '';
        }
        $parts = parse_url($value);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return '';
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || isset($parts['user'], $parts['pass'])) {
            return '';
        }
        if (!in_array($host, kandagaIiifManifestHosts(), true)) {
            return '';
        }
        $addresses = gethostbynamel($host);
        if (is_array($addresses)) {
            foreach ($addresses as $address) {
                if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return '';
                }
            }
        }
        return $value;
    }
}

if (!function_exists('kandagaIiifPlainValue')) {
    function kandagaIiifPlainValue($value): string
    {
        if (is_array($value)) {
            $parts = [];
            foreach ($value as $item) {
                $text = kandagaIiifPlainValue($item);
                if ($text !== '' && !in_array($text, $parts, true)) {
                    $parts[] = $text;
                }
            }
            return implode('; ', $parts);
        }
        if (is_bool($value)) {
            return $value ? 'ya' : 'tidak';
        }
        if (!is_scalar($value)) {
            return '';
        }
        $text = strip_tags((string) $value);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}

if (!function_exists('kandagaIiifLinkableUrl')) {
    function kandagaIiifLinkableUrl($value): string
    {
        $value = kandagaIiifPlainValue($value);
        if ($value === '' || !filter_var($value, FILTER_VALIDATE_URL) || preg_match('/\s/', $value)) {
            return '';
        }
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $value : '';
    }
}

if (!function_exists('kandagaIiifMetadataValue')) {
    /** @return array{label:string,value:string,url:string} */
    function kandagaIiifMetadataValue($item): array
    {
        if (!is_array($item)) {
            return ['label' => '', 'value' => kandagaIiifPlainValue($item), 'url' => kandagaIiifLinkableUrl($item)];
        }
        $value = kandagaIiifPlainValue($item['value'] ?? $item['@value'] ?? '');
        return [
            'label' => kandagaIiifPlainValue($item['label'] ?? ''),
            'value' => $value,
            'url' => kandagaIiifLinkableUrl($item['value'] ?? $item['@value'] ?? ''),
        ];
    }
}

if (!function_exists('kandagaIiifFindMetadata')) {
    /** @param array<int,array{label:string,value:string,url:string}> $metadata */
    function kandagaIiifFindMetadata(array $metadata, string $pattern): string
    {
        foreach ($metadata as $item) {
            if (preg_match($pattern, $item['label'])) {
                return $item['value'];
            }
        }
        return '';
    }
}

if (!function_exists('kandagaIiifNormalizeManifest')) {
    /** @return array<string,mixed> */
    function kandagaIiifNormalizeManifest(array $data, string $url): array
    {
        $metadata = [];
        foreach ((array) ($data['metadata'] ?? []) as $item) {
            $entry = kandagaIiifMetadataValue($item);
            if ($entry['label'] !== '' && $entry['value'] !== '') {
                $metadata[] = $entry;
            }
        }

        $sequences = (array) ($data['sequences'] ?? []);
        $firstSequence = isset($sequences[0]) && is_array($sequences[0]) ? $sequences[0] : [];
        $canvasCount = count((array) ($firstSequence['canvases'] ?? []));
        if ($canvasCount === 0) {
            $canvasCount = count((array) ($data['items'] ?? []));
        }

        $attribution = kandagaIiifPlainValue($data['attribution'] ?? '');
        if ($attribution === '' && isset($data['provider'])) {
            $attribution = kandagaIiifPlainValue($data['provider']);
        }

        return [
            'ok' => true,
            'url' => $url,
            'host' => strtolower((string) parse_url($url, PHP_URL_HOST)),
            'context' => kandagaIiifPlainValue($data['@context'] ?? ''),
            'manifest_id' => kandagaIiifPlainValue($data['@id'] ?? $data['id'] ?? ''),
            'type' => kandagaIiifPlainValue($data['@type'] ?? $data['type'] ?? ''),
            'label' => kandagaIiifPlainValue($data['label'] ?? ''),
            'metadata' => $metadata,
            'attribution' => $attribution,
            'logo' => kandagaIiifLinkableUrl($data['logo'] ?? ''),
            'rights' => kandagaIiifLinkableUrl($data['license'] ?? $data['rights'] ?? '')
                ?: kandagaIiifLinkableUrl(kandagaIiifFindMetadata($metadata, '/rights|hak|licen|terms/i')),
            'permalink' => kandagaIiifLinkableUrl(kandagaIiifFindMetadata($metadata, '/permalink|tautan tetap/i')),
            'repository' => kandagaIiifFindMetadata($metadata, '/repository|koleksi/i'),
            'shelfmark' => kandagaIiifFindMetadata($metadata, '/shelfmark|kode|inventaris/i'),
            'canvas_count' => $canvasCount,
            'viewing_direction' => kandagaIiifPlainValue($data['viewingDirection'] ?? $data['viewingDirection'] ?? ''),
            'error' => '',
        ];
    }
}

if (!function_exists('kandagaIiifFetchManifestMeta')) {
    /** @return array<string,mixed> */
    function kandagaIiifFetchManifestMeta(string $url): array
    {
        $current = kandagaIiifNormalizeManifestUrl($url);
        if ($current === '') {
            return ['ok' => false, 'error' => 'URL manifest tidak memenuhi pembatasan host https yang dikenal.', 'url' => $url];
        }

        for ($hop = 0; $hop <= 3; $hop++) {
            $body = '';
            $location = '';
            $ch = curl_init($current);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'KANDAGA-IIIF-Metadata/1.0',
                CURLOPT_HTTPHEADER => ['Accept: application/ld+json, application/json;q=0.9, */*;q=0.1'],
                CURLOPT_HEADERFUNCTION => static function ($handle, $line) use (&$location): int {
                    if (stripos($line, 'Location:') === 0) {
                        $location = trim(substr($line, 9));
                    }
                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION => static function ($handle, $chunk) use (&$body): int {
                    if (strlen($body) + strlen($chunk) > 5242880) {
                        return 0;
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                },
            ]);
            $success = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($success === false || $error !== '') {
                return ['ok' => false, 'error' => 'Manifest tidak dapat diambil: ' . ($error !== '' ? $error : 'respons terlalu besar.'), 'url' => $url];
            }
            if ($status >= 300 && $status < 400 && $location !== '') {
                $next = kandagaIiifNormalizeManifestUrl($location);
                if ($next === '') {
                    return ['ok' => false, 'error' => 'Pengalihan manifest mengarah ke host yang tidak dikenal.', 'url' => $url];
                }
                $current = $next;
                continue;
            }
            if ($status < 200 || $status >= 300) {
                return ['ok' => false, 'error' => 'Penyedia manifest merespons HTTP ' . $status . '.', 'url' => $url];
            }
            break;
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            return ['ok' => false, 'error' => 'Isi manifest bukan JSON yang valid.', 'url' => $url];
        }
        return kandagaIiifNormalizeManifest($data, $current);
    }
}

if (!function_exists('kandagaIiifManifestMeta')) {
    /** @return array<string,mixed> */
    function kandagaIiifManifestMeta(string $url): array
    {
        $url = kandagaIiifNormalizeManifestUrl($url);
        if ($url === '') {
            return ['ok' => false, 'error' => 'URL manifest tidak tersedia atau tidak dikenal.', 'url' => $url];
        }

        $directory = sys_get_temp_dir() . '/kandaga-iiif-meta';
        $cacheFile = $directory . '/' . hash('sha256', $url) . '.json';
        if (is_file($cacheFile) && time() - (int) filemtime($cacheFile) < 600) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached['ok'])) {
                return $cached;
            }
        }

        $meta = kandagaIiifFetchManifestMeta($url);
        if (!empty($meta['ok'])) {
            @mkdir($directory, 0700, true);
            @file_put_contents($cacheFile, json_encode($meta), LOCK_EX);
        }
        return $meta;
    }
}
