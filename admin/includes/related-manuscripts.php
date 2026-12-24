<div class="modal fade" id="bibRelated" tabindex="-1" aria-labelledby="bibRelatedTitle" aria-hidden="true"
     data-base="<?= htmlspecialchars(BASE_URL, ENT_QUOTES) ?>" data-source="<?= htmlspecialchars($relatedSource, ENT_QUOTES) ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div><h2 class="modal-title h5" id="bibRelatedTitle">Naskah terkait</h2><div class="small text-muted text-break" id="bibRelatedSource"></div></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="list-group list-group-flush" id="bibRelatedList"></div>
                <div role="status" class="small text-center text-muted" id="bibRelatedStatus"></div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2 w-100" id="bibMore" hidden>Muat lagi</button>
            </div>
        </div>
    </div>
</div>
<script src="<?= BASE_URL ?>/admin/assets/js/admin-pustaka.js?v=<?= htmlspecialchars(kandagaVersion()) ?>"></script>
