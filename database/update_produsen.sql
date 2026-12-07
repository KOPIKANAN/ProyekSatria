USE `satria_brida`;
ALTER TABLE `users`
MODIFY `role` ENUM('super_admin','produsen','publik','pimpinan','verifikator') NOT NULL DEFAULT 'publik';
UPDATE users
SET email = 'produsen@satria.local', password = '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu'
WHERE email IN ('produsen@brida.local', 'produsen@satria.local') OR role = 'produsen';
SELECT email, LENGTH(password) AS len FROM users WHERE email = 'produsen@satria.local';
