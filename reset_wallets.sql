-- Wallet Reset Script for Bikyensub (adilahlx_superior)
-- Resets all wallet balances to 0.00 and clears wallet/funding history tables.
-- Review before running in phpMyAdmin / MySQL.

SET FOREIGN_KEY_CHECKS = 0;

UPDATE `wallet_tbl` SET `balance` = 0.00;
TRUNCATE TABLE `wallet_history_tbl`;
TRUNCATE TABLE `wallet_money_transfer_tbl`;
TRUNCATE TABLE `admin_wallet_adjustments`;
TRUNCATE TABLE `payment_history_tbl`;
TRUNCATE TABLE `monnify_webhook_events`;

SET FOREIGN_KEY_CHECKS = 1;
