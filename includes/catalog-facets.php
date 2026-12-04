<?php
/**
 * Shared metadata facet analytics for the public statistics page and the
 * admin statistics detail endpoint. All counts are unique manuscripts.
 */

if (!function_exists('kandagaStatistikFacetConfigs')) {
    /**
     * Metadata facets that may hold more than one value per manuscript.
     * Identifiers come from a fixed whitelist, never from user input.
     *
     * @return array<string,array<string,string>>
     */
    function kandagaStatistikFacetConfigs(): array
    {
        return [
            'aksara' => [
                'label' => 'Aksara', 'master' => 'tb_aksara', 'relation' => 'naskah_aksara',
                'id_column' => 'id_aksara', 'name_column' => 'nama_aksara',
                'search_param' => 'aksara', 'cross_left' => 'Aksara', 'cross_right' => 'Bahasa',
            ],
            'bahasa' => [
                'label' => 'Bahasa', 'master' => 'tb_bahasa', 'relation' => 'naskah_bahasa',
                'id_column' => 'id_bahasa', 'name_column' => 'nama_bahasa',
                'search_param' => 'bahasa', 'cross_left' => 'Bahasa', 'cross_right' => 'Aksara',
            ],
            'alas_tulis' => [
                'label' => 'Alas tulis', 'master' => 'tb_alas_tulis', 'relation' => 'naskah_alas_tulis',
                'id_column' => 'id_alas_tulis', 'name_column' => 'nama_alas_tulis',
                'search_param' => 'alas_tulis', 'cross_left' => 'Alas tulis', 'cross_right' => 'Bahasa',
            ],
        ];
    }
}

if (!function_exists('kandagaStatistikFacetDataset')) {
    /**
     * Unique-manuscript counts, exclusive composition, multi counts, and pairs
     * for one metadata facet. No category count is summed into another total.
     *
     * @return array<string,mixed>
     */
    function kandagaStatistikFacetDataset(mysqli $conn, string $facet, int $totalNaskah): array
    {
        $configs = kandagaStatistikFacetConfigs();
        if (!isset($configs[$facet])) throw new InvalidArgumentException('Facet statistik tidak dikenal.');
        $config = $configs[$facet];
        $master = $config['master'];
        $relation = $config['relation'];
        $id = $config['id_column'];
        $name = $config['name_column'];

        $categories = [];
        $sql = "SELECT m.$id AS id, m.$name AS nama,
                       COUNT(DISTINCT j.id_naskah) AS jumlah,
                       COUNT(DISTINCT CASE WHEN x.cnt = 1 THEN j.id_naskah END) AS eksklusif,
                       COUNT(DISTINCT CASE WHEN x.cnt > 1 THEN j.id_naskah END) AS multi
                FROM $master m
                JOIN $relation j ON j.$id = m.$id
                JOIN katalog k ON k.id = j.id_naskah
                LEFT JOIN (SELECT id_naskah, COUNT(*) AS cnt FROM $relation GROUP BY id_naskah) x
                       ON x.id_naskah = j.id_naskah
                GROUP BY m.$id, m.$name
                ORDER BY jumlah DESC, m.$name ASC";
        $result = $conn->query($sql);
        while ($result && ($row = $result->fetch_assoc())) {
            $jumlah = (int)$row['jumlah'];
            $categories[] = [
                'id' => (int)$row['id'],
                'nama' => (string)$row['nama'],
                'jumlah' => $jumlah,
                'eksklusif' => (int)$row['eksklusif'],
                'multi' => (int)$row['multi'],
                'pct' => $totalNaskah > 0 ? round($jumlah / $totalNaskah * 100, 1) : 0.0,
                'multiPct' => $jumlah > 0 ? round((int)$row['multi'] / $jumlah * 100, 1) : 0.0,
            ];
        }

        $distribution = [];
        $distSql = "SELECT x.cnt, COUNT(*) AS n
                    FROM (SELECT j.id_naskah, COUNT(DISTINCT j.$id) AS cnt
                          FROM $relation j JOIN katalog k ON k.id = j.id_naskah
                          GROUP BY j.id_naskah) x
                    GROUP BY x.cnt";
        $distResult = $conn->query($distSql);
        while ($distResult && ($row = $distResult->fetch_assoc())) {
            $distribution[(int)$row['cnt']] = (int)$row['n'];
        }
        $single = $distribution[1] ?? 0;
        $multi2 = $distribution[2] ?? 0;
        $multi3 = 0;
        $linked = 0;
        $relations = 0;
        foreach ($distribution as $count => $naskah) {
            $linked += $naskah;
            $relations += $count * $naskah;
            if ($count >= 3) $multi3 += $naskah;
        }
        $multi = max(0, $linked - $single);
        $missing = max(0, $totalNaskah - $linked);

        $pairs = [];
        $pairSql = "SELECT a.$id AS id1, a.$name AS nama1, b.$id AS id2, b.$name AS nama2,
                           COUNT(DISTINCT x.id_naskah) AS naskah
                    FROM $relation x
                    JOIN $relation y ON y.id_naskah = x.id_naskah AND y.$id > x.$id
                    JOIN $master a ON a.$id = x.$id
                    JOIN $master b ON b.$id = y.$id
                    JOIN katalog k ON k.id = x.id_naskah
                    GROUP BY a.$id, a.$name, b.$id, b.$name
                    ORDER BY naskah DESC, a.$name ASC, b.$name ASC
                    LIMIT 8";
        $pairResult = $conn->query($pairSql);
        while ($pairResult && ($row = $pairResult->fetch_assoc())) {
            $pairs[] = [
                'id1' => (int)$row['id1'], 'nama1' => (string)$row['nama1'],
                'id2' => (int)$row['id2'], 'nama2' => (string)$row['nama2'],
                'naskah' => (int)$row['naskah'],
            ];
        }

        return [
            'key' => $facet,
            'label' => $config['label'],
            'search_param' => $config['search_param'],
            'cross_left' => $config['cross_left'],
            'cross_right' => $config['cross_right'],
            'categories' => $categories,
            'summary' => [
                'total' => $totalNaskah,
                'linked' => $linked,
                'single' => $single,
                'multi' => $multi,
                'multi2' => $multi2,
                'multi3' => $multi3,
                'missing' => $missing,
                'relations' => $relations,
                'linkedPct' => $totalNaskah > 0 ? round($linked / $totalNaskah * 100, 1) : 0.0,
                'multiPct' => $totalNaskah > 0 ? round($multi / $totalNaskah * 100, 1) : 0.0,
                'missingPct' => $totalNaskah > 0 ? round($missing / $totalNaskah * 100, 1) : 0.0,
            ],
            'composition' => [
                'labels' => ['1 kategori', '2 kategori', '3+ kategori', 'Belum terisi'],
                'values' => [$single, $multi2, $multi3, $missing],
            ],
            'pairs' => $pairs,
            'cross' => [],
        ];
    }
}

if (!function_exists('kandagaStatistikCrossFacetData')) {
    /**
     * Simple cross-facet pairs: aksara x bahasa and alas tulis x bahasa.
     * Each row is a unique-manuscript count, not a sum of relations.
     *
     * @return array<string,array<int,array<string,mixed>>>
     */
    function kandagaStatistikCrossFacetData(mysqli $conn): array
    {
        $aksaraBahasa = [];
        $sql = "SELECT a.id_aksara AS left_id, a.nama_aksara AS left_name,
                       b.id_bahasa AS right_id, b.nama_bahasa AS right_name,
                       COUNT(DISTINCT x.id_naskah) AS naskah
                FROM naskah_aksara x
                JOIN naskah_bahasa y ON y.id_naskah = x.id_naskah
                JOIN tb_aksara a ON a.id_aksara = x.id_aksara
                JOIN tb_bahasa b ON b.id_bahasa = y.id_bahasa
                JOIN katalog k ON k.id = x.id_naskah
                GROUP BY a.id_aksara, a.nama_aksara, b.id_bahasa, b.nama_bahasa
                ORDER BY naskah DESC, a.nama_aksara ASC, b.nama_bahasa ASC
                LIMIT 10";
        $result = $conn->query($sql);
        while ($result && ($row = $result->fetch_assoc())) {
            $aksaraBahasa[] = [
                'left_id' => (int)$row['left_id'], 'left' => (string)$row['left_name'],
                'right_id' => (int)$row['right_id'], 'right' => (string)$row['right_name'],
                'count' => (int)$row['naskah'],
            ];
        }

        $bahasaAksara = [];
        foreach ($aksaraBahasa as $row) {
            $bahasaAksara[] = [
                'left_id' => $row['right_id'], 'left' => $row['right'],
                'right_id' => $row['left_id'], 'right' => $row['left'],
                'count' => $row['count'],
            ];
        }

        $alasBahasa = [];
        $sql = "SELECT a.id_alas_tulis AS left_id, a.nama_alas_tulis AS left_name,
                       b.id_bahasa AS right_id, b.nama_bahasa AS right_name,
                       COUNT(DISTINCT x.id_naskah) AS naskah
                FROM naskah_alas_tulis x
                JOIN naskah_bahasa y ON y.id_naskah = x.id_naskah
                JOIN tb_alas_tulis a ON a.id_alas_tulis = x.id_alas_tulis
                JOIN tb_bahasa b ON b.id_bahasa = y.id_bahasa
                JOIN katalog k ON k.id = x.id_naskah
                GROUP BY a.id_alas_tulis, a.nama_alas_tulis, b.id_bahasa, b.nama_bahasa
                ORDER BY naskah DESC, a.nama_alas_tulis ASC, b.nama_bahasa ASC
                LIMIT 10";
        $result = $conn->query($sql);
        while ($result && ($row = $result->fetch_assoc())) {
            $alasBahasa[] = [
                'left_id' => (int)$row['left_id'], 'left' => (string)$row['left_name'],
                'right_id' => (int)$row['right_id'], 'right' => (string)$row['right_name'],
                'count' => (int)$row['naskah'],
            ];
        }

        return ['aksara_bahasa' => $aksaraBahasa, 'bahasa_aksara' => $bahasaAksara, 'alas_bahasa' => $alasBahasa];
    }
}

if (!function_exists('kandagaStatistikMetadataFacets')) {
    /** @return array<string,array<string,mixed>> */
    function kandagaStatistikMetadataFacets(mysqli $conn, int $totalNaskah): array
    {
        $facets = [];
        foreach (array_keys(kandagaStatistikFacetConfigs()) as $facet) {
            $facets[$facet] = kandagaStatistikFacetDataset($conn, $facet, $totalNaskah);
        }
        $cross = kandagaStatistikCrossFacetData($conn);
        $facets['aksara']['cross'] = $cross['aksara_bahasa'];
        $facets['bahasa']['cross'] = $cross['bahasa_aksara'];
        $facets['alas_tulis']['cross'] = $cross['alas_bahasa'];
        return $facets;
    }
}

if (!function_exists('kandagaStatistikFacetCount')) {
    /** Count unique manuscripts for an OR/AND selection inside one facet. */
    function kandagaStatistikFacetCount(mysqli $conn, string $facet, array $ids, string $mode): int
    {
        $configs = kandagaStatistikFacetConfigs();
        if (!isset($configs[$facet])) throw new InvalidArgumentException('Facet tidak dikenal.');
        $clean = [];
        foreach ($ids as $id) {
            if (!is_scalar($id) || !is_numeric($id)) throw new InvalidArgumentException('ID kategori tidak valid.');
            $id = (int)$id;
            if ($id <= 0) throw new InvalidArgumentException('ID kategori tidak valid.');
            $clean[$id] = $id;
        }
        $clean = array_values($clean);
        if (count($clean) > 20) throw new InvalidArgumentException('Terlalu banyak kategori.');
        if ($clean === []) return 0;

        $relation = $configs[$facet]['relation'];
        $column = $configs[$facet]['id_column'];
        $placeholders = implode(',', array_fill(0, count($clean), '?'));
        if ($mode === 'all') {
            $sql = "SELECT COUNT(*) AS total FROM katalog k WHERE (
                        SELECT COUNT(DISTINCT j.$column) FROM $relation j
                        WHERE j.id_naskah = k.id AND j.$column IN ($placeholders)
                    ) = ?";
            $types = str_repeat('i', count($clean)) . 'i';
            $params = array_merge($clean, [count($clean)]);
        } else {
            $sql = "SELECT COUNT(*) AS total FROM katalog k WHERE EXISTS (
                        SELECT 1 FROM $relation j
                        WHERE j.id_naskah = k.id AND j.$column IN ($placeholders)
                    )";
            $types = str_repeat('i', count($clean));
            $params = $clean;
        }
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) throw new RuntimeException('Gagal menyiapkan hitungan facet.');
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        return (int)($row['total'] ?? 0);
    }
}

if (!function_exists('kandagaStatistikTotalNaskah')) {
    /** Total unique catalogue records used as the statistics denominator. */
    function kandagaStatistikTotalNaskah(mysqli $conn): int
    {
        $result = $conn->query('SELECT COUNT(*) AS total FROM katalog');
        return $result ? (int)($result->fetch_assoc()['total'] ?? 0) : 0;
    }
}

if (!function_exists('kandagaStatistikFacetLinkedCount')) {
    /** Lightweight count of unique manuscripts linked to one facet. */
    function kandagaStatistikFacetLinkedCount(mysqli $conn, string $facet): int
    {
        $configs = kandagaStatistikFacetConfigs();
        if (!isset($configs[$facet])) throw new InvalidArgumentException('Facet statistik tidak dikenal.');
        $relation = $configs[$facet]['relation'];
        $result = $conn->query("SELECT COUNT(DISTINCT j.id_naskah) AS total
                                FROM $relation j
                                JOIN katalog k ON k.id = j.id_naskah");
        return $result ? (int)($result->fetch_assoc()['total'] ?? 0) : 0;
    }
}

if (!function_exists('kandagaStatistikFacetDetail')) {
    /** Full facet payload including the top cross-facet rows. */
    function kandagaStatistikFacetDetail(mysqli $conn, string $facet, int $totalNaskah): array
    {
        $data = kandagaStatistikFacetDataset($conn, $facet, $totalNaskah);
        $cross = kandagaStatistikCrossFacetData($conn);
        $data['cross'] = match ($facet) {
            'aksara' => $cross['aksara_bahasa'],
            'bahasa' => $cross['bahasa_aksara'],
            'alas_tulis' => $cross['alas_bahasa'],
            default => [],
        };
        return $data;
    }
}
