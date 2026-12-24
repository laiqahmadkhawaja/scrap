        </main>
    </div> <!-- End app-main -->
</div> <!-- End app-wrapper -->

<?php if (($_SESSION['role'] ?? '') !== 'super_admin' && !empty($_SESSION['user_id'])): ?>
    <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
    <nav class="mobile-bottom-nav d-lg-none">
        <a href="<?= base_url('index.php') ?>" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span><?= e(t('home_short')) ?></span>
        </a>
        <a href="<?= base_url('trips.php') ?>" class="<?= in_array($currentPage, ['trips.php', 'trip_detail.php', 'kanda_parchi.php']) ? 'active' : '' ?>">
            <i class="bi bi-truck"></i>
            <span><?= e(t('trips_short')) ?></span>
        </a>
        <a href="<?= base_url('parties.php') ?>" class="<?= in_array($currentPage, ['parties.php', 'party_ledger.php']) ? 'active' : '' ?>">
            <i class="bi bi-shop"></i>
            <span><?= e(t('khata_short')) ?></span>
        </a>
        <a href="<?= base_url('payments.php') ?>" class="<?= $currentPage === 'payments.php' ? 'active' : '' ?>">
            <i class="bi bi-cash-coin"></i>
            <span><?= e(t('cash_short')) ?></span>
        </a>
        <a href="<?= base_url('reports.php') ?>" class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span><?= e(t('reports_short')) ?></span>
        </a>
    </nav>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/offline-sync.js') ?>"></script>
</body>
</html>
