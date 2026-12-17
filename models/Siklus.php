<?php
// Siklus status verifikasi dataset: Diunggah -> Proses peninjauan -> Proses verifikasi
// -> (Proses peninjauan kembali, hanya jika pernah diminta revisi) -> Sukses.
// Kolom datasets.status (waiting_for_verification / waiting_for_revision / approved)
// tetap dipertahankan supaya dashboard dan halaman produsen yang lama tidak berubah.
class Siklus
{
    public static function stages()
    {
        return [
            'diunggah' => ['label' => 'Diunggah', 'col' => 'diunggah_at', 'desc' => 'Dataset diunggah oleh produsen data.'],
            'proses_peninjauan' => ['label' => 'Proses peninjauan', 'col' => 'peninjauan_at', 'desc' => 'Kelengkapan berkas diperiksa.'],
            'proses_verifikasi' => ['label' => 'Proses verifikasi', 'col' => 'verifikasi_at', 'desc' => 'Isi berkas dicocokkan dengan metadata.'],
            'proses_peninjauan_kembali' => ['label' => 'Proses peninjauan kembali', 'col' => 'peninjauan_kembali_at', 'desc' => 'Produsen memperbaiki berkas, lalu ditinjau ulang.'],
            'sukses' => ['label' => 'Disetujui', 'col' => 'sukses_at', 'desc' => 'Dataset terverifikasi dan tampil di katalog.'],
        ];
    }

    public static function needsRevision($dataset)
    {
        $st = strtolower(trim((string)($dataset['status'] ?? '')));
        return in_array($st, ['waiting_for_revision', 'revised'], true);
    }

    public static function current($dataset)
    {
        $key = (string)($dataset['status_siklus'] ?? '');
        if (isset(self::stages()[$key])) return $key;
        $st = strtolower(trim((string)($dataset['status'] ?? '')));
        if (in_array($st, ['approved', 'published'], true)) return 'sukses';
        if (self::needsRevision($dataset)) return 'proses_verifikasi';
        return 'diunggah';
    }

    public static function badge($dataset)
    {
        $key = self::current($dataset);
        $label = self::stages()[$key]['label'];
        if ($key === 'sukses') return ['label' => 'Disetujui', 'class' => 'bg-success'];
        if (self::needsRevision($dataset)) return ['label' => 'Perlu revisi · ' . $label, 'class' => 'bg-warning text-dark'];
        $map = [
            'diunggah' => 'bg-secondary',
            'proses_peninjauan' => 'bg-primary',
            'proses_verifikasi' => 'bg-info text-dark',
            'proses_peninjauan_kembali' => 'bg-dark',
        ];
        return ['label' => $label, 'class' => $map[$key] ?? 'bg-secondary'];
    }

    public static function formatTime($value)
    {
        if (!$value) return '';
        $t = strtotime((string)$value);
        if (!$t) return '';
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y, H:i', $t);
    }
}