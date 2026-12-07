USE `satria_brida`;
-- Form "Set Tenggat Waktu" disederhanakan menjadi hanya Tanggal + Jam (tanpa pilih dataset),
-- sehingga dataset_id pada document_deadlines wajib nullable agar INSERT tidak gagal.
ALTER TABLE document_deadlines MODIFY dataset_id INT NULL DEFAULT NULL;
