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

<div class="notification-toast-region" id="notificationToastRegion"
    role="region" aria-label="Notifikasi" aria-live="polite" aria-relevant="additions"></div>

<dialog class="notification-history-dialog" id="notificationHistory"
    aria-labelledby="notificationHistoryTitle">
    <div class="notification-history__panel">
        <header class="notification-history__header">
            <div>
                <h2 id="notificationHistoryTitle">Riwayat notifikasi</h2>
                <p>Notifikasi terbaru dari aktivitas akun ini.</p>
            </div>
            <button type="button" class="notification-history__close" data-notification-close aria-label="Tutup riwayat notifikasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" />
                </svg>
            </button>
        </header>
        <div class="notification-history__list" id="notificationHistoryList" aria-live="polite">
            <p class="notification-history__empty">Belum ada notifikasi.</p>
        </div>
        <footer class="notification-history__footer">
            <span class="notification-history__hint">Riwayat tersimpan pada browser ini.</span>
            <button type="button" class="btn btn-danger btn-sm" id="notificationClearAll">Hapus semua</button>
        </footer>
    </div>
</dialog>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<?php if (is_file(__DIR__ . '/../assets/js/app.js')): ?>
    <script src="<?= esc(BASE_URL) ?>/assets/js/app.js"></script>
<?php endif; ?>
</body>

</html>