USE `satria_brida`;

ALTER TABLE `users`
MODIFY `role` ENUM('super_admin','produsen','publik','pimpinan','verifikator') NOT NULL DEFAULT 'publik';

UPDATE users
SET email = 'admin@satria.local', password = '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu'
WHERE role = 'super_admin' OR email = 'admin@satria.local';

UPDATE users
SET email = 'produsen@satria.local', password = '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu'
WHERE role = 'produsen' OR email = 'produsen@brida.local' OR email = 'produsen@satria.local';

UPDATE users
SET email = 'pimpinan@satria.local', password = '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu'
WHERE role = 'pimpinan' OR email IN ('pimpin@satria.local', 'pimpinan@brida.local', 'pimpinan@satria.local');

UPDATE users
SET email = 'verifikator@satria.local', password = '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu'
WHERE role = 'verifikator' OR email = 'verifikator@satria.local';