<?php
// Siklus status verifikasi DATASET:
// Diunggah -> Proses verifikasi -> (Proses verifikasi kembali, hanya jika pernah diminta revisi)
// -> Disetujui. "Turun status" hanya muncul jika dataset yang sudah disetujui diturunkan lagi;
// alur normalnya tetap berakhir di Disetujui.
// Catatan: class Siklus (tanpa "Dataset") dipakai fitur Perencanaan, jangan diubah di sini.
// Kolom datasets.status (waiting_for_verification / waiting_for_revision / approved)
// tetap dipertahankan supaya dashboard dan halaman produsen yang lama tidak berubah.
class SiklusDataset
{
    public static function stages()
    {
        return [
            'diunggah' => ['label' => 'Diunggah', 'col' => 'diunggah_at', 'desc' => 'Dataset diunggah oleh produsen data.'],
            'proses_verifikasi' => ['label' => 'Proses verifikasi', 'col' => 'verifikasi_at', 'desc' => 'Kelengkapan dan isi berkas dicocokkan dengan metadata.'],
            'proses_verifikasi_kembali' => ['label' => 'Proses verifikasi kembali', 'col' => 'verifikasi_kembali_at', 'desc' => 'Produsen memperbaiki berkas, lalu diverifikasi ulang.'],
            'disetujui' => ['label' => 'Disetujui', 'col' => 'disetujui_at', 'desc' => 'Dataset terverifikasi dan tampil di katalog.'],
            'turun_status' => ['label' => 'Turun status', 'col' => 'turun_status_at', 'desc' => 'Dataset diturunkan dari katalog dan perlu diverifikasi ulang.'],
        ];
    }

    // Tahap yang tidak punya opsi "Perlu revisi".
    public static function noRevisionStages()
    {
        return ['disetujui', 'turun_status'];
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
        if (in_array($st, ['approved', 'published'], true)) return 'disetujui';
        if (self::needsRevision($dataset)) return 'proses_verifikasi';
        return 'diunggah';
    }

    public static function badge($dataset)
    {
        $key = self::current($dataset);
        $label = self::stages()[$key]['label'];
        if ($key === 'disetujui') return ['label' => 'Disetujui', 'class' => 'bg-success'];
        if ($key === 'turun_status') return ['label' => 'Turun status', 'class' => 'bg-danger'];
        if (self::needsRevision($dataset)) return ['label' => 'Perlu revisi · ' . $label, 'class' => 'bg-warning text-dark'];
        $map = [
            'diunggah' => 'bg-secondary',
            'proses_verifikasi' => 'bg-info text-dark',
            'proses_verifikasi_kembali' => 'bg-dark',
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