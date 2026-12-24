<?php
/**
 * Safe, idempotent auto-migration runner (v1 -> v2).
 * Runs once per session when PDO connects, ensuring live servers
 * automatically receive v2 schema columns without manual SQL imports.
 */
function run_auto_migrations(PDO $pdo): void {
    if (!empty($_SESSION['db_migrated_v2'])) {
        return;
    }

    try {
        // 1. Check & add company settings columns
        $colCheck = $pdo->query("SHOW COLUMNS FROM `companies` LIKE 'address'")->fetch();
        if (!$colCheck) {
            $pdo->exec("
                ALTER TABLE `companies`
                    ADD COLUMN `address` VARCHAR(255) NULL AFTER `city`,
                    ADD COLUMN `currency` VARCHAR(15) NOT NULL DEFAULT 'Rs.' AFTER `address`,
                    ADD COLUMN `weight_unit` VARCHAR(10) NOT NULL DEFAULT 'kg' AFTER `currency`,
                    ADD COLUMN `receipt_footer` VARCHAR(255) NULL AFTER `weight_unit`
            ");
        }

        // 2. Check & add client_tx_id idempotency columns
        $txTables = ['trips', 'purchases', 'sales', 'expenses', 'payments'];
        foreach ($txTables as $tbl) {
            $hasTx = $pdo->query("SHOW COLUMNS FROM `{$tbl}` LIKE 'client_tx_id'")->fetch();
            if (!$hasTx) {
                $pdo->exec("
                    ALTER TABLE `{$tbl}`
                        ADD COLUMN `client_tx_id` VARCHAR(64) NULL,
                        ADD UNIQUE INDEX `uq_{$tbl}_tx` (`company_id`, `client_tx_id`)
                ");
            }
        }

        $_SESSION['db_migrated_v2'] = true;
    } catch (Throwable $e) {
        error_log('ScrapBook Auto-Migration Error: ' . $e->getMessage());
    }
}
