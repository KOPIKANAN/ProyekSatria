USE `satria_brida`;

-- Tambah kolom divisi untuk mengelompokkan user role 'produsen'
-- per bagian (Sekretariat / Inovasi / Litbang). Kolom ini bersifat
-- opsional (NULL) untuk role selain produsen.
ALTER TABLE `users`
  ADD COLUMN `divisi` ENUM('sekretariat','inovasi','litbang') NULL DEFAULT NULL AFTER `role`;

-- Akun contoh: 2 user per divisi. Password semua akun = 123456
-- (hash sama dengan akun contoh lain di sistem ini).
INSERT INTO users (name, email, password, role, divisi) VALUES
('Produsen Sekretariat 1', 'produsen.sekretariat1@satria.local', '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu', 'produsen', 'sekretariat'),
('Produsen Sekretariat 2', 'produsen.sekretariat2@satria.local', '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu', 'produsen', 'sekretariat'),
('Produsen Inovasi 1', 'produsen.inovasi1@satria.local', '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu', 'produsen', 'inovasi'),
('Produsen Inovasi 2', 'produsen.inovasi2@satria.local', '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu', 'produsen', 'inovasi'),
('Produsen Litbang 1', 'produsen.litbang1@satria.local', '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu', 'produsen', 'litbang'),
('Produsen Litbang 2', 'produsen.litbang2@satria.local', '$2y$10$oNaBFIGSDJMjeRYMyB1EKu9i.UaKD//otdkv0zm/Xsnpz0H2kgIfu', 'produsen', 'litbang')
ON DUPLICATE KEY UPDATE
  password = VALUES(password),
  role = VALUES(role),
  divisi = VALUES(divisi);
