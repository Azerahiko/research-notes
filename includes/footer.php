        </main>
    </div>
</div>

<dialog class="confirm-dialog" id="confirmDialog" aria-labelledby="confirmDialogTitle" aria-describedby="confirmDialogMessage">
    <div class="confirm-dialog__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 6h18M8 6V4h8v2m-11 0 1 14h12l1-14M10 11v5m4-5v5" />
        </svg>
    </div>
    <div class="confirm-dialog__content">
        <h2 id="confirmDialogTitle">Konfirmasi penghapusan</h2>
        <p id="confirmDialogMessage">Tindakan ini tidak dapat dibatalkan.</p>
    </div>
    <div class="confirm-dialog__actions">
        <button type="button" class="btn btn-secondary" data-confirm-cancel>Batal</button>
        <button type="button" class="btn btn-danger" data-confirm-accept>Hapus</button>
    </div>
</dialog>

<?php rn_notification_layers(); ?>



<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<?php if (is_file(__DIR__ . '/../assets/js/app.js')): ?>
    <script src="<?= esc(BASE_URL) ?>/assets/js/app.js"></script>
<?php endif; ?>
</body>

</html>