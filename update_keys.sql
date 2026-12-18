-- Update Bikyensub Monnify & Bardetech keys in database
-- Run in phpMyAdmin on adilahlx_superior if not using .env overrides

UPDATE `edutech_settings` SET `setting_value` = 'https://api.monnify.com' WHERE UPPER(`setting_key`) = 'MONNIFY_BASE_URL';
UPDATE `edutech_settings` SET `setting_value` = 'MK_PROD_KRUAL42VFK' WHERE UPPER(`setting_key`) = 'MONNIFY_API_KEY';
UPDATE `edutech_settings` SET `setting_value` = '7QPJKML5HDK9A0WHT0G1122RTMA5G8RC' WHERE UPPER(`setting_key`) = 'MONNIFY_API_SECRET';

UPDATE `api_settings` SET `api_key` = '9b25b12bc10c1eab882d891d6196b09952d49ec9' WHERE LOWER(TRIM(`api_name`)) = 'bardetech';
