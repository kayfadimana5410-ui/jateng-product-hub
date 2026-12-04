        </div>
    </div>
</div>
<div id="toast-root" aria-live="polite"></div>
<dialog id="confirm-dialog" class="dialog">
    <form method="dialog">
        <h3>Konfirmasi</h3>
        <p id="confirm-text">Yakin?</p>
        <div class="dialog-actions">
            <button value="cancel" class="btn btn-ghost-dark">Batal</button>
            <button value="ok" class="btn btn-danger" id="confirm-ok">Ya, hapus</button>
        </div>
    </form>
</dialog>
<script id="flash-data" type="application/json"><?= json_encode(pull_flash(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
