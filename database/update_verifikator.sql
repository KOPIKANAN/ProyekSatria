USE `satria_brida`;
ALTER TABLE `users`
MODIFY `role` ENUM('super_admin','produsen','publik','pimpinan','verifikator') NOT NULL DEFAULT 'publik';
INSERT INTO users (name,email,password,role)
VALUES ('Verifikator','verifikator@satria.local','$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu','verifikator')
ON DUPLICATE KEY UPDATE email='verifikator@satria.local', password='$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu', role='verifikator';
