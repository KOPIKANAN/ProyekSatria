USE `satria_brida`;
ALTER TABLE `users`
MODIFY `role` ENUM('super_admin','produsen','publik','pimpinan','verifikator') NOT NULL DEFAULT 'publik';
INSERT INTO users (name,email,password,role)
VALUES ('Pimpinan','pimpinan@satria.local','$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu','pimpinan')
ON DUPLICATE KEY UPDATE email='pimpinan@satria.local', password='$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu', role='pimpinan';
