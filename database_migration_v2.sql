-- ScrapBook SaaS - Database Migration v2
-- Safe additive migration for Global Settings & Idempotency (Duplicate Prevention)

USE `scrap_saas`;

-- 1. Add configurable company settings to `companies`
ALTER TABLE `companies`
    ADD COLUMN `address` VARCHAR(255) NULL AFTER `city`,
    ADD COLUMN `currency` VARCHAR(15) NOT NULL DEFAULT 'Rs.' AFTER `address`,
    ADD COLUMN `weight_unit` VARCHAR(10) NOT NULL DEFAULT 'kg' AFTER `currency`,
    ADD COLUMN `receipt_footer` VARCHAR(255) NULL AFTER `weight_unit`;

-- 2. Add `client_tx_id` for duplicate submission & offline sync idempotency
ALTER TABLE `trips`
    ADD COLUMN `client_tx_id` VARCHAR(64) NULL AFTER `created_by`,
    ADD UNIQUE INDEX `uq_trips_tx` (`company_id`, `client_tx_id`);

ALTER TABLE `purchases`
    ADD COLUMN `client_tx_id` VARCHAR(64) NULL AFTER `notes`,
    ADD UNIQUE INDEX `uq_purchases_tx` (`company_id`, `client_tx_id`);

ALTER TABLE `sales`
    ADD COLUMN `client_tx_id` VARCHAR(64) NULL AFTER `notes`,
    ADD UNIQUE INDEX `uq_sales_tx` (`company_id`, `client_tx_id`);

ALTER TABLE `expenses`
    ADD COLUMN `client_tx_id` VARCHAR(64) NULL AFTER `notes`,
    ADD UNIQUE INDEX `uq_expenses_tx` (`company_id`, `client_tx_id`);

ALTER TABLE `payments`
    ADD COLUMN `client_tx_id` VARCHAR(64) NULL AFTER `notes`,
    ADD UNIQUE INDEX `uq_payments_tx` (`company_id`, `client_tx_id`);

-- ============================================================
-- ROLLBACK SCRIPT (Run only if reverting v2 migration)
-- ============================================================
/*
ALTER TABLE `payments` DROP INDEX `uq_payments_tx`, DROP COLUMN `client_tx_id`;
ALTER TABLE `expenses` DROP INDEX `uq_expenses_tx`, DROP COLUMN `client_tx_id`;
ALTER TABLE `sales` DROP INDEX `uq_sales_tx`, DROP COLUMN `client_tx_id`;
ALTER TABLE `purchases` DROP INDEX `uq_purchases_tx`, DROP COLUMN `client_tx_id`;
ALTER TABLE `trips` DROP INDEX `uq_trips_tx`, DROP COLUMN `client_tx_id`;
ALTER TABLE `companies` DROP COLUMN `receipt_footer`, DROP COLUMN `weight_unit`, DROP COLUMN `currency`, DROP COLUMN `address`;
*/
