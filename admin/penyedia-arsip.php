<?php
// Preserve bookmarks and submissions from the previous standalone form.
require_once __DIR__ . '/includes/request.php';
kandagaAuthorize(true);
header('Location: ' . BASE_URL . '/admin/index.php?page=manage-referensi&tab=penyedia',
    true, $_SERVER['REQUEST_METHOD'] === 'POST' ? 307 : 302);
exit;
