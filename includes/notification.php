<?php
/**
 * Komponen notifikasi aplikasi.
 * Pemanggilan:
 * - rn_notification_button()  di dalam .topbar
 * - rn_notification_layers()  sebelum penutup </body>
 */

if (!function_exists('rn_notification_button')) {
    function rn_notification_button(): void
    {
        ?>
        <button type="button" class="notification-btn" id="notificationButton"
            data-notification-user="<?= (int) ($_SESSION['user_id'] ?? 0) ?>"
            aria-label="Riwayat notifikasi" aria-haspopup="dialog"
            aria-controls="notificationHistory" aria-expanded="false">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Z" />
                <path d="M10 21h4" />
            </svg>
            <span class="notification-count" id="notificationCount" hidden></span>
        </button>
        <?php
    }

    function rn_notification_layers(): void
    {
        ?>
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
                    <button type="button" class="notification-history__close"
                        data-notification-close aria-label="Tutup riwayat notifikasi">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" aria-hidden="true">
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

        <?php
    }
}
