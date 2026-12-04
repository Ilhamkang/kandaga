<?php
/**
 * Kandaga canonical catalogue filter helpers.
 *
 * Every definition and query below reads tables that already contain saved
 * manuscripts. Import queues, drafts, CSV rows and importer audit tables are
 * deliberately excluded: the importer remains an independent module.
 */
if (!function_exists('kandagaCatalogFilterDefinitions')) {
    /**
     * Master/relation pairs that can safely drive contextual facet counts.
     *
     * @return array<string,array{id:string,name:string,master:string,alias:string,relation:?string,relation_column:?string}>
     */
    function kandagaCatalogFilterDefinitions(array $keys = []): array
    {
        $all = [
            'aksara' => ['id' => 'id_aksara', 'name' => 'nama_aksara', 'master' => 'tb_aksara', 'alias' => 'a', 'relation' => 'naskah_aksara', 'relation_column' => 'id_aksara'],
            'bahasa' => ['id' => 'id_bahasa', 'name' => 'nama_bahasa', 'master' => 'tb_bahasa', 'alias' => 'b', 'relation' => 'naskah_bahasa', 'relation_column' => 'id_bahasa'],
            'alas_tulis' => ['id' => 'id_alas_tulis', 'name' => 'nama_alas_tulis', 'master' => 'tb_alas_tulis', 'alias' => 'm', 'relation' => 'naskah_alas_tulis', 'relation_column' => 'id_alas_tulis'],
            'id_lokasi' => ['id' => 'id_lokasi', 'name' => 'nama_tempat', 'master' => 'tb_lokasi', 'alias' => 'l', 'relation' => null, 'relation_column' => null],
            'bibliografi' => ['id' => 'id', 'name' => 'judul', 'master' => 'tb_bibliografi', 'alias' => 'bib', 'relation' => 'naskah_bibliografi', 'relation_column' => 'id_bibliografi'],
        ];
        if ($keys === []) return $all;
        return array_intersect_key($all, array_flip($keys));
    }
}

if (!function_exists('kandagaCatalogIntParam')) {
    function kandagaCatalogIntParam(array $query, string $key): ?int
    {
        if (!isset($query[$key]) || !is_scalar($query[$key])) return null;
        $value = filter_var($query[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $value === false ? null : (int)$value;
    }
}

if (!function_exists('kandagaCatalogEnumParam')) {
    function kandagaCatalogEnumParam(array $query, string $key, array $allowed): string
    {
        $value = $query[$key] ?? '';
        if (!is_scalar($value)) return '';
        $value = trim((string)$value);
        return in_array($value, $allowed, true) ? $value : '';
    }
}

if (!function_exists('kandagaCatalogDateParam')) {
    function kandagaCatalogDateParam(array $query, string $key): string
    {
        $value = $query[$key] ?? '';
        if (!is_scalar($value)) return '';
        $value = trim((string)$value);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $match)) return '';
        return checkdate((int)$match[2], (int)$match[3], (int)$match[4]) ? $value : '';
    }
}

if (!function_exists('kandagaDigitalAccessFilterParams')) {
    /** Checkbox state for the advanced-search digital-access filter. */
    function kandagaDigitalAccessFilterParams(array $query): array
    {
        $iiif = isset($query['digital_iiif']) && is_scalar($query['digital_iiif'])
            && (string)$query['digital_iiif'] === '1';
        $pdf = isset($query['digital_pdf']) && is_scalar($query['digital_pdf'])
            && (string)$query['digital_pdf'] === '1';
        return ['iiif' => $iiif, 'pdf' => $pdf];
    }
}

if (!function_exists('kandagaDigitalAccessFilterCondition')) {
    /**
     * Canonical SQL clause for IIIF/PDF availability. The checkboxes act as a
     * union: IIIF only, PDF only, or both ticked = "has IIIF or PDF".
     *
     * @return array{0:string,1:array<int,string>,2:string}
     */
    function kandagaDigitalAccessFilterCondition(array $query, string $alias = 'k'): array
    {
        $flags = kandagaDigitalAccessFilterParams($query);
        $parts = [];
        if ($flags['iiif']) {
            $parts[] = "TRIM(COALESCE($alias.iiif_manifest, '')) REGEXP '^https?://[^[:space:]]+$'";
        }
        if ($flags['pdf']) {
            $parts[] = "TRIM(COALESCE($alias.url_pdf, '')) REGEXP '^https?://[^[:space:]]+$'";
        }
        if ($parts === []) return ['', [], ''];
        return ['(' . implode(' OR ', $parts) . ')', [], ''];
    }
}

if (!function_exists('kandagaCatalogLikeTerm')) {
    /** Escape LIKE metacharacters using '=' as the SQL ESCAPE character. */
    function kandagaCatalogLikeTerm(string $value): string
    {
        return '%' . strtr($value, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
    }
}

if (!function_exists('kandagaCatalogKeywordCondition')) {
    /**
     * Shared keyword clause over saved manuscript columns and master labels.
     *
     * @return array{0:string,1:array<int,string>,2:string}
     */
    function kandagaCatalogKeywordCondition(string $keyword, string $alias = 'k'): array
    {
        if ($keyword === '') return ['', [], ''];
        $sql = "($alias.judul LIKE ? ESCAPE '=' OR l.nama_tempat LIKE ? ESCAPE '=' OR l.negara LIKE ? ESCAPE '='"
            . " OR $alias.kode_inventaris LIKE ? ESCAPE '=' OR $alias.riwayat_naskah LIKE ? ESCAPE '='"
            . " OR $alias.deskripsi_fisik LIKE ? ESCAPE '=' OR $alias.deskripsi_isi LIKE ? ESCAPE '='"
            . " OR $alias.kata_kunci LIKE ? ESCAPE '='"
            . " OR EXISTS (SELECT 1 FROM naskah_aksara ka JOIN tb_aksara aa ON aa.id_aksara = ka.id_aksara WHERE ka.id_naskah = $alias.id AND aa.nama_aksara LIKE ? ESCAPE '=')"
            . " OR EXISTS (SELECT 1 FROM naskah_bahasa kb JOIN tb_bahasa bb ON bb.id_bahasa = kb.id_bahasa WHERE kb.id_naskah = $alias.id AND bb.nama_bahasa LIKE ? ESCAPE '=')"
            . " OR EXISTS (SELECT 1 FROM naskah_alas_tulis km JOIN tb_alas_tulis mm ON mm.id_alas_tulis = km.id_alas_tulis WHERE km.id_naskah = $alias.id AND mm.nama_alas_tulis LIKE ? ESCAPE '='))";
        return [$sql, array_fill(0, 11, kandagaCatalogLikeTerm($keyword)), str_repeat('s', 11)];
    }
}

if (!function_exists('kandagaCatalogFacetOptions')) {
    /**
     * Build facet counts from actual canonical relations.
     *
     * Context may contain keyword_clause/keyword_params/keyword_types and an
     * extra_where fragment with its own extra_params/extra_types. The extra
     * fragment is used by the admin module for non-facet filters and scope so
     * counts stay consistent with the result list.
     *
     * @return array<string,array<int,array{id:int,nama:string,jumlah:int}>>
     */
    function kandagaCatalogFacetOptions(mysqli $conn, array $query, array $definitions, array $context = []): array
    {
        $keywordClause = (string)($context['keyword_clause'] ?? '');
        $keywordParams = (array)($context['keyword_params'] ?? []);
        $keywordTypes = (string)($context['keyword_types'] ?? '');
        $extraWhere = (string)($context['extra_where'] ?? '');
        $extraParams = (array)($context['extra_params'] ?? []);
        $extraTypes = (string)($context['extra_types'] ?? '');

        $selected = [];
        foreach ($definitions as $param => $definition) {
            $selected[$param] = kandagaCatalogIntParam($query, $param);
        }

        $sets = [];
        foreach ($definitions as $param => $definition) {
            $conditions = [];
            $params = [];
            $types = '';

            // Constraints from the other selected dimensions only. A dimension
            // must never filter its own option list.
            foreach ($definitions as $otherParam => $otherDefinition) {
                if ($otherParam === $param || $selected[$otherParam] === null) continue;
                if ($otherDefinition['relation'] === null) {
                    $conditions[] = 'k.id_lokasi = ?';
                } else {
                    $conditions[] = 'EXISTS (SELECT 1 FROM ' . $otherDefinition['relation'] . ' rel_' . $otherParam
                        . ' WHERE rel_' . $otherParam . '.id_naskah = k.id'
                        . ' AND rel_' . $otherParam . '.' . $otherDefinition['relation_column'] . ' = ?)';
                }
                $params[] = $selected[$otherParam];
                $types .= 'i';
            }

            if ($keywordClause !== '') {
                $conditions[] = $keywordClause;
                $params = array_merge($params, $keywordParams);
                $types .= $keywordTypes;
            }
            if ($extraWhere !== '') {
                $conditions[] = $extraWhere;
                $params = array_merge($params, $extraParams);
                $types .= $extraTypes;
            }

            $where = $conditions ? implode(' AND ', $conditions) : '1=1';

            if ($definition['relation'] !== null) {
                $sql = 'SELECT ' . $definition['alias'] . '.' . $definition['id'] . ' AS id, '
                    . $definition['alias'] . '.' . $definition['name'] . ' AS nama, COUNT(DISTINCT k.id) AS jumlah '
                    . 'FROM ' . $definition['master'] . ' ' . $definition['alias'] . ' '
                    . 'JOIN ' . $definition['relation'] . ' rel_self ON rel_self.' . $definition['relation_column'] . ' = ' . $definition['alias'] . '.' . $definition['id'] . ' '
                    . 'JOIN katalog k ON k.id = rel_self.id_naskah '
                    . 'LEFT JOIN tb_lokasi l ON l.id_lokasi = k.id_lokasi '
                    . 'WHERE ' . $where . ' '
                    . 'GROUP BY ' . $definition['alias'] . '.' . $definition['id'] . ', ' . $definition['alias'] . '.' . $definition['name'] . ' '
                    . 'ORDER BY ' . $definition['alias'] . '.' . $definition['name'];
            } else {
                $sql = 'SELECT l.id_lokasi AS id, l.nama_tempat AS nama, COUNT(DISTINCT k.id) AS jumlah '
                    . 'FROM tb_lokasi l JOIN katalog k ON k.id_lokasi = l.id_lokasi '
                    . 'WHERE ' . $where . ' GROUP BY l.id_lokasi, l.nama_tempat ORDER BY l.nama_tempat';
            }

            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) throw new RuntimeException('Gagal menyiapkan opsi filter katalog.');
            if ($params !== []) mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);

            $options = [];
            while ($row = mysqli_fetch_assoc($res)) {
                $options[(int)$row['id']] = [
                    'id' => (int)$row['id'],
                    'nama' => (string)$row['nama'],
                    'jumlah' => (int)$row['jumlah'],
                ];
            }
            mysqli_stmt_close($stmt);

            // Keep a chosen value visible even when another selection makes it
            // impossible, so the user can undo a conflicting filter state.
            if ($selected[$param] !== null && !isset($options[$selected[$param]])) {
                $nameStmt = mysqli_prepare($conn, 'SELECT ' . $definition['name'] . ' AS nama FROM ' . $definition['master'] . ' WHERE ' . $definition['id'] . ' = ?');
                if ($nameStmt) {
                    $id = $selected[$param];
                    mysqli_stmt_bind_param($nameStmt, 'i', $id);
                    mysqli_stmt_execute($nameStmt);
                    $fallback = mysqli_fetch_assoc(mysqli_stmt_get_result($nameStmt));
                    mysqli_stmt_close($nameStmt);
                }
                $options[$selected[$param]] = [
                    'id' => $selected[$param],
                    'nama' => $fallback['nama'] ?? ('#' . $selected[$param]),
                    'jumlah' => 0,
                ];
            }

            $sets[$param] = array_values($options);
            usort($sets[$param], static function ($a, $b) {
                return strcasecmp($a['nama'], $b['nama']);
            });
        }

        return $sets;
    }
}

if (!function_exists('kandagaBibliographyStatusDefinitions')) {
    /**
     * Relation states shared by the public statistics card and search facet.
     * "ringkasan" entries overlap; "eksklusif" entries partition every
     * manuscript exactly once.
     *
     * @return array<string,array{label:string,group:string,note:string}>
     */
    function kandagaBibliographyStatusDefinitions(): array
    {
        return [
            'katalog' => ['label' => 'Katalog', 'group' => 'ringkasan', 'note' => 'Naskah yang memiliki relasi ke entri katalog.'],
            'penelitian' => ['label' => 'Penelitian', 'group' => 'ringkasan', 'note' => 'Naskah yang memiliki relasi referensi primer atau sekunder.'],
            'keduanya' => ['label' => 'Katalog + penelitian', 'group' => 'ringkasan', 'note' => 'Naskah yang tercatat di katalog sekaligus sudah diteliti.'],
            'katalog_saja' => ['label' => 'Hanya katalog', 'group' => 'eksklusif', 'note' => 'Tercatat di katalog, tetapi belum diteliti.'],
            'penelitian_saja' => ['label' => 'Hanya penelitian', 'group' => 'eksklusif', 'note' => 'Sudah diteliti, tetapi belum tercatat di katalog.'],
            'belum' => ['label' => 'Belum terhubung', 'group' => 'eksklusif', 'note' => 'Belum memiliki relasi katalog maupun penelitian.'],
        ];
    }
}

if (!function_exists('kandagaBibliographyStatusCondition')) {
    /**
     * Canonical EXISTS clause for one bibliography relation state. The
     * normalised LOWER(TRIM(kategori)) check mirrors pages/statistik.php.
     *
     * @return array{0:string,1:array<int,mixed>,2:string}
     */
    function kandagaBibliographyStatusCondition(string $status, string $alias = 'k'): array
    {
        $catalog = "EXISTS (SELECT 1 FROM naskah_bibliografi nb
                    JOIN tb_bibliografi b ON b.id = nb.id_bibliografi
                    WHERE nb.id_naskah = $alias.id
                      AND LOWER(TRIM(b.kategori)) = 'katalog')";
        $research = "EXISTS (SELECT 1 FROM naskah_bibliografi nb
                    JOIN tb_bibliografi b ON b.id = nb.id_bibliografi
                    WHERE nb.id_naskah = $alias.id
                      AND LOWER(TRIM(b.kategori)) IN ('referensi primer','referensi sekunder'))";

        switch ($status) {
            case 'katalog':
                return [$catalog, [], ''];
            case 'penelitian':
                return [$research, [], ''];
            case 'keduanya':
                return ["($catalog AND $research)", [], ''];
            case 'katalog_saja':
                return ["($catalog AND NOT $research)", [], ''];
            case 'penelitian_saja':
                return ["(NOT $catalog AND $research)", [], ''];
            case 'belum':
                return ["(NOT $catalog AND NOT $research)", [], ''];
            default:
                return ['', [], ''];
        }
    }
}

if (!function_exists('kandagaBibliographyStatusCounts')) {
    /**
     * Count bibliography relation states in the current filter context.
     * Selected facet dimensions are applied, but the bibliography facet itself
     * is intentionally excluded so its options remain reachable.
     *
     * @return array<string,int>
     */
    function kandagaBibliographyStatusCounts(mysqli $conn, array $query, array $definitions, array $context = []): array
    {
        $keywordClause = (string)($context['keyword_clause'] ?? '');
        $keywordParams = (array)($context['keyword_params'] ?? []);
        $keywordTypes = (string)($context['keyword_types'] ?? '');
        $extraWhere = (string)($context['extra_where'] ?? '');
        $extraParams = (array)($context['extra_params'] ?? []);
        $extraTypes = (string)($context['extra_types'] ?? '');

        $conditions = [];
        $params = [];
        $types = '';
        foreach ($definitions as $param => $definition) {
            $selected = kandagaCatalogIntParam($query, $param);
            if ($selected === null) continue;
            if ($definition['relation'] === null) {
                $conditions[] = 'k.id_lokasi = ?';
            } else {
                $conditions[] = 'EXISTS (SELECT 1 FROM ' . $definition['relation'] . ' rel_' . $param
                    . ' WHERE rel_' . $param . '.id_naskah = k.id'
                    . ' AND rel_' . $param . '.' . $definition['relation_column'] . ' = ?)';
            }
            $params[] = $selected;
            $types .= 'i';
        }
        if ($keywordClause !== '') {
            $conditions[] = $keywordClause;
            $params = array_merge($params, $keywordParams);
            $types .= $keywordTypes;
        }
        if ($extraWhere !== '') {
            $conditions[] = $extraWhere;
            $params = array_merge($params, $extraParams);
            $types .= $extraTypes;
        }
        $where = $conditions ? implode(' AND ', $conditions) : '1=1';

        $catalog = kandagaBibliographyStatusCondition('katalog')[0];
        $research = kandagaBibliographyStatusCondition('penelitian')[0];
        $sql = "SELECT COUNT(*) AS total,
            SUM(CASE WHEN $catalog THEN 1 ELSE 0 END) AS katalog,
            SUM(CASE WHEN $research THEN 1 ELSE 0 END) AS penelitian,
            SUM(CASE WHEN $catalog AND $research THEN 1 ELSE 0 END) AS keduanya,
            SUM(CASE WHEN $catalog AND NOT $research THEN 1 ELSE 0 END) AS katalog_saja,
            SUM(CASE WHEN NOT $catalog AND $research THEN 1 ELSE 0 END) AS penelitian_saja,
            SUM(CASE WHEN NOT $catalog AND NOT $research THEN 1 ELSE 0 END) AS belum
            FROM katalog k
            LEFT JOIN tb_lokasi l ON l.id_lokasi = k.id_lokasi
            WHERE $where";

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) throw new RuntimeException('Gagal menyiapkan hitungan relasi bibliografi.');
        if ($params !== []) mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        $counts = [];
        foreach (['total', 'katalog', 'penelitian', 'keduanya', 'katalog_saja', 'penelitian_saja', 'belum'] as $key) {
            $counts[$key] = (int)($row[$key] ?? 0);
        }
        return $counts;
    }
}

if (!function_exists('kandagaBibliographyStatusOptions')) {
    /**
     * Group counts into the two UI sections used by the search sidebar/modal.
     *
     * @param array<string,int> $counts
     * @return array{ringkasan:array<int,array<string,mixed>>,eksklusif:array<int,array<string,mixed>>}
     */
    function kandagaBibliographyStatusOptions(array $counts): array
    {
        $groups = ['ringkasan' => [], 'eksklusif' => []];
        foreach (kandagaBibliographyStatusDefinitions() as $status => $definition) {
            $groups[$definition['group']][] = [
                'id' => $status,
                'nama' => $definition['label'],
                'jumlah' => (int)($counts[$status] ?? 0),
                'note' => $definition['note'],
            ];
        }
        return $groups;
    }
}

if (!function_exists('kandagaBibliographyRelationStats')) {
    /**
     * Aggregate bibliography relation status over unique catalogue manuscripts.
     * Uses EXISTS + normalised kategori to avoid duplicate relation rows.
     *
     * @return array{total:int,catalogued:int,researched:int,both:int,only_catalog:int,only_research:int,none:int,linked:int,updated_at:?string}
     */
    function kandagaBibliographyRelationStats(mysqli $conn): array
    {
        $stats = [
            'total' => 0,
            'catalogued' => 0,
            'researched' => 0,
            'both' => 0,
            'only_catalog' => 0,
            'only_research' => 0,
            'none' => 0,
            'linked' => 0,
            'updated_at' => null,
        ];
        $sql = "SELECT COUNT(*) AS total,
            SUM(CASE WHEN EXISTS(SELECT 1 FROM naskah_bibliografi nb
                       JOIN tb_bibliografi b ON b.id=nb.id_bibliografi
                       WHERE nb.id_naskah=k.id
                         AND LOWER(TRIM(b.kategori)) = 'katalog')
                     THEN 1 ELSE 0 END) AS catalogued,
            SUM(CASE WHEN EXISTS(SELECT 1 FROM naskah_bibliografi nb
                       JOIN tb_bibliografi b ON b.id=nb.id_bibliografi
                       WHERE nb.id_naskah=k.id
                         AND LOWER(TRIM(b.kategori)) IN ('referensi primer','referensi sekunder'))
                     THEN 1 ELSE 0 END) AS researched,
            SUM(CASE WHEN EXISTS(SELECT 1 FROM naskah_bibliografi nb
                       JOIN tb_bibliografi b ON b.id=nb.id_bibliografi
                       WHERE nb.id_naskah=k.id
                         AND LOWER(TRIM(b.kategori)) = 'katalog')
                      AND EXISTS(SELECT 1 FROM naskah_bibliografi nb
                       JOIN tb_bibliografi b ON b.id=nb.id_bibliografi
                       WHERE nb.id_naskah=k.id
                         AND LOWER(TRIM(b.kategori)) IN ('referensi primer','referensi sekunder'))
                     THEN 1 ELSE 0 END) AS both_relations,
            MAX(GREATEST(COALESCE(k.tanggal_input,'1000-01-01'),COALESCE(k.tanggal_update,'1000-01-01'))) AS updated_at
            FROM katalog k";
        $result = $conn->query($sql);
        $row = $result ? $result->fetch_assoc() : null;
        if (!is_array($row)) return $stats;
        $stats['total'] = (int)($row['total'] ?? 0);
        $stats['catalogued'] = (int)($row['catalogued'] ?? 0);
        $stats['researched'] = (int)($row['researched'] ?? 0);
        $stats['both'] = (int)($row['both_relations'] ?? 0);
        $stats['only_catalog'] = max(0, $stats['catalogued'] - $stats['both']);
        $stats['only_research'] = max(0, $stats['researched'] - $stats['both']);
        $stats['linked'] = $stats['catalogued'] + $stats['researched'] - $stats['both'];
        $stats['none'] = max(0, $stats['total'] - $stats['linked']);
        $stats['updated_at'] = isset($row['updated_at']) ? (string)$row['updated_at'] : null;
        return $stats;
    }
}
