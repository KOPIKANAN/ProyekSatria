<?php
// ------------------------------------------------------------------
// Peta status dokumen/triwulan SI-CAKAB (label & warna badge) yang
// dipakai SERAGAM di semua halaman: dashboard (index.php), daftar
// evaluasi (admin_list.php), detail evaluasi (admin_detail.php), dan
// detail laporan pelapor (detail.php).
//
// SEBELUMNYA peta ini di-copy-paste terpisah di keempat file view di
// atas, dan salinan-salinannya sempat tidak sinkron - salah satunya
// bahkan tidak mendaftarkan status "menunggu_pelaksanaan_tl" sama
// sekali, sehingga yang tampil ke pengguna adalah teks kode mentah
// ("menunggu_pelaksanaan_tl") alih-alih label yang mudah dibaca.
// Supaya tidak terulang, SEMUA view sekarang wajib memanggil fungsi
// ini, bukan mendefinisikan peta status sendiri-sendiri.
//
// Urutan status normal (per triwulan/dokumen):
//   1. (belum ada baris triwulan sama sekali)  -> 'draft' (fallback,
//      TIDAK pernah benar-benar tersimpan di DB - hanya dipakai saat
//      belum ada data yang diisi pelapor).
//   2. menunggu_evaluasi        - pelapor sudah isi realisasi, menunggu evaluator.
//   3a. tidak_ada_evaluasi      - evaluator menandai TW ini tidak perlu dievaluasi (selesai).
//   3b. sudah_dievaluasi        - evaluator sudah mengisi hasil evaluasi & rekomendasi.
//   4. menunggu_pelaksanaan_tl  - pelapor sudah kirim rencana tindak lanjut, menunggu pelaksanaannya.
//   5. tindak_lanjut_dikirim    - pelapor sudah kirim hasil pelaksanaan tindak lanjut.
//   6. selesai                  - didefinisikan untuk kelengkapan tampilan, TAPI saat ini
//      belum ada kode manapun yang benar-benar men-set status ini (lihat catatan di
//      SiCakabController::adminSubmitEvaluasi() / submitHasilTindakLanjut()).
// ------------------------------------------------------------------
function sicakabStatusInfo($status)
{
    static $map = [
        'draft'                   => ['label' => 'Belum Diisi', 'class' => 'bg-secondary'],
        'menunggu_evaluasi'       => ['label' => 'Menunggu Evaluasi', 'class' => 'bg-warning text-dark'],
        'tidak_ada_evaluasi'      => ['label' => 'Tidak Ada Evaluasi', 'class' => 'bg-secondary'],
        'sudah_dievaluasi'        => ['label' => 'Sudah Dievaluasi', 'class' => 'bg-success'],
        'menunggu_pelaksanaan_tl' => ['label' => 'Menunggu Pelaksanaan Tindak Lanjut', 'class' => 'bg-info text-dark'],
        'tindak_lanjut_dikirim'   => ['label' => 'Hasil Tindak Lanjut Dikirim', 'class' => 'bg-primary'],
        'selesai'                 => ['label' => 'Selesai', 'class' => 'bg-success'],
    ];
    $key = ($status === null || $status === '') ? 'draft' : $status;
    // Fallback terakhir: kalaupun ada status baru di masa depan yang
    // belum didaftarkan di $map, tampilkan sebagai "Belum Diisi" alih-
    // alih membocorkan teks kode mentah ke pengguna.
    return $map[$key] ?? $map['draft'];
}

function checkLogin()
{
    if (!isset($_SESSION['user'])) {
        header('Location: index.php?route=login');
        exit;
    }
}
function checkAdmin()
{
    checkLogin();
    if ($_SESSION['user']['role'] !== 'super_admin') {
        header('Location: index.php?route=dashboard');
        exit;
    }
}
// Khusus pengelolaan SI-CAKAB (Kelola Dropdown & Kelola Target): super_admin
// dan pimpinan sama-sama berwenang, karena Bagian "Tujuan, Sasaran, dan
// Program" tidak dipetakan ke divisi manapun sehingga perlu ditangani salah
// satu dari kedua role ini. Kewenangan admin lain (hapus laporan siapa pun,
// dll) tetap eksklusif lewat checkAdmin()/isAdmin().
function checkSicakabManage()
{
    checkLogin();
    $role = strtolower(trim($_SESSION['user']['role'] ?? ''));
    if (!in_array($role, ['super_admin', 'pimpinan'], true)) {
        header('Location: index.php?route=dashboard');
        exit;
    }
}
function checkProdusen()
{
    checkLogin();
    $role = strtolower(trim($_SESSION['user']['role']));
    if (!in_array($role, ['produsen_data', 'produsen'])) {
        header('Location: index.php?route=dashboard');
        exit;
    }
}
function checkVerifikator()
{
    checkLogin();
    $role = strtolower(trim($_SESSION['user']['role']));
    if ($role !== 'verifikator') {
        header('Location: index.php?route=dashboard');
        exit;
    }
}

function canAccessRoute($route)
{
    if (!isset($_SESSION['user'])) return false;
    
    $role = strtolower(trim($_SESSION['user']['role']));
    $allowedRoutes = getAllowedRoutesByRole($role);
    
    return in_array($route, $allowedRoutes);
}

function getAllowedRoutesByRole($role)
{
    $role = strtolower(trim($role));
    
    $baseRoutes = ['dashboard', 'catalog', 'si-cakab', 'logout'];
    
    $roleRoutes = [
        'super_admin' => ['dashboard', 'catalog', 'dataset', 'approvals', 'feedbacks', 'metadata', 'users', 'stats', 'integration', 'logs', 'deadlines', 'notifications', 'si-cakab', 'si-cakab-evaluasi', 'si-cakab-evaluasi-detail', 'si-cakab-dropdown', 'si-cakab-target', 'logout'],
        'verifikator' => ['dashboard', 'catalog', 'approvals', 'feedbacks', 'stats', 'integration', 'notifications', 'si-cakab', 'si-cakab-evaluasi', 'si-cakab-evaluasi-detail', 'logout'],
        'produsen' => ['dashboard', 'catalog', 'dataset', 'metadata', 'feedbacks', 'notifications', 'si-cakab', 'logout'],
        'produsen_data' => ['dashboard', 'catalog', 'dataset', 'metadata', 'feedbacks', 'notifications', 'si-cakab', 'logout'],
        'pimpinan' => ['dashboard', 'catalog', 'feedbacks', 'si-cakab', 'si-cakab-evaluasi', 'si-cakab-evaluasi-detail', 'si-cakab-dropdown', 'si-cakab-target', 'logout'],
        'publik' => ['catalog', 'si-cakab', 'logout'],
    ];
    
    return $roleRoutes[$role] ?? $baseRoutes;
}

function canManageUsers()
{
    if (!isset($_SESSION['user'])) return false;
    return $_SESSION['user']['role'] === 'super_admin';
}

function canViewUsers()
{
    if (!isset($_SESSION['user'])) return false;
    $role = strtolower(trim($_SESSION['user']['role']));
    return $role === 'super_admin';
}
function checkRoles($roles = [])
{
    checkLogin();
    $role = strtolower(trim($_SESSION['user']['role']));
    $normalized = array_unique(array_merge($roles, array_map(function ($r) {
        return $r === 'produsen_data' ? 'produsen' : $r;
    }, $roles)));
    if ($normalized && !in_array($role, $normalized)) {
        header('Location: index.php?route=dashboard');
        exit;
    }
}
