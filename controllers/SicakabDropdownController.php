<?php
class SicakabDropdownController extends BaseController
{
    
    
    private $reservedBagianKeys = ['tsp', 'sekretariat', 'litbangjirap', 'invensi'];

    private function model()
    {
        return new SicakabDropdownItem($this->pdo);
    }

    private function satuanModel()
    {
        return new SicakabSatuan($this->pdo);
    }

    private function slugify($text)
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        return trim($slug, '_') ?: ('item_' . substr(md5(uniqid('', true)), 0, 6));
    }

    public function manage()
    {
        checkSicakabManage();
        $model = $this->model();

        $parentIdRaw = $_GET['parent_id'] ?? '';
        $parentId = ($parentIdRaw === '' ? null : intval($parentIdRaw));
        $parent = $parentId ? $model->find($parentId) : null;

        if ($parentId && !$parent) {
            header('Location: index.php?route=si-cakab-dropdown&error_msg=' . urlencode('Item tidak ditemukan.'));
            exit;
        }

        $breadcrumb = $parent ? $model->breadcrumb($parentId) : [];
        $items = $model->children($parentId);
        $childLevel = $model->childLevelFor($parent); 

        return $this->render('sicakab/dropdown_manage', [
            'parent' => $parent,
            'breadcrumb' => $breadcrumb,
            'items' => $items,
            'childLevel' => $childLevel,
            'model' => $model,
            'reservedBagianKeys' => $this->reservedBagianKeys,
        ]);
    }

    public function store()
    {
        checkSicakabManage();
        $model = $this->model();

        $parentIdRaw = trim($_POST['parent_id'] ?? '');
        $parentId = ($parentIdRaw === '' ? null : intval($parentIdRaw));
        $parent = $parentId ? $model->find($parentId) : null;
        $label = trim($_POST['label'] ?? '');

        if ($label === '') {
            header('Location: index.php?route=si-cakab-dropdown' . ($parentId ? '&parent_id=' . $parentId : '') . '&error_msg=' . urlencode('Nama/label tidak boleh kosong.'));
            exit;
        }

        if ($parentId === null) {
            $level = 1;
        } else {
            if (!$parent) {
                header('Location: index.php?route=si-cakab-dropdown&error_msg=' . urlencode('Item induk tidak ditemukan.'));
                exit;
            }
            $level = $model->childLevelFor($parent);
            if ($level === null) {
                $chosen = intval($_POST['child_level'] ?? 0);
                if (!in_array($chosen, [2, 3], true)) {
                    header('Location: index.php?route=si-cakab-dropdown&parent_id=' . $parentId . '&error_msg=' . urlencode('Pilih dulu jenis turunan: Sub Bagian atau langsung Program/Kegiatan.'));
                    exit;
                }
                $level = $chosen;
            }
            if ($level === null) {
                header('Location: index.php?route=si-cakab-dropdown&parent_id=' . $parentId . '&error_msg=' . urlencode('Item pada level ini tidak bisa memiliki turunan.'));
                exit;
            }
        }

        $itemKey = null;
        if ($level === 1) {
            $itemKeyInput = trim($_POST['item_key'] ?? '');
            $itemKey = $this->slugify($itemKeyInput !== '' ? $itemKeyInput : $label);
        }

        $model->create($level, $parentId, $label, $itemKey);

        $levelLabel = $model->levelLabel($level);
        header('Location: index.php?route=si-cakab-dropdown' . ($parentId ? '&parent_id=' . $parentId : '') . '&ok=1&ok_msg=' . urlencode($levelLabel . ' "' . $label . '" berhasil ditambahkan.'));
        exit;
    }

    public function update()
    {
        checkSicakabManage();
        $model = $this->model();

        $id = intval($_POST['id'] ?? 0);
        $label = trim($_POST['label'] ?? '');
        $redirectParent = trim($_POST['redirect_parent_id'] ?? '');
        $suffix = $redirectParent !== '' ? '&parent_id=' . intval($redirectParent) : '';

        if ($id <= 0 || $label === '') {
            header('Location: index.php?route=si-cakab-dropdown' . $suffix . '&error_msg=' . urlencode('Data tidak valid.'));
            exit;
        }

        $model->update($id, $label);
        header('Location: index.php?route=si-cakab-dropdown' . $suffix . '&ok=1&ok_msg=' . urlencode('Perubahan berhasil disimpan.'));
        exit;
    }

    public function delete()
    {
        checkSicakabManage();
        $model = $this->model();

        $id = intval($_POST['id'] ?? 0);
        $redirectParent = trim($_POST['redirect_parent_id'] ?? '');
        $suffix = $redirectParent !== '' ? '&parent_id=' . intval($redirectParent) : '';

        $item = $model->find($id);
        if ($item) {
            $model->delete($id);
            header('Location: index.php?route=si-cakab-dropdown' . $suffix . '&ok=1&ok_msg=' . urlencode('"' . $item['label'] . '" beserta seluruh turunannya berhasil dihapus.'));
        } else {
            header('Location: index.php?route=si-cakab-dropdown' . $suffix . '&error_msg=' . urlencode('Item tidak ditemukan.'));
        }
        exit;
    }

    // ================= Kelola Satuan Target =================
    // Halaman terpisah (bukan bagian dari tree Bagian/Sub Bagian/Program di
    // atas) untuk mengelola daftar "Jenis Target" yang muncul di form
    // laporan & set target, mis. Dokumen, Persen, Laporan, Paket, Unit,
    // Rekomendasi, Indeks, dan satuan baru lain di masa depan.

    public function manageSatuan()
    {
        checkSicakabManage();
        $model = $this->satuanModel();
        $items = $model->all();

        return $this->render('sicakab/satuan_manage', [
            'items' => $items,
            'model' => $model,
        ]);
    }

    public function storeSatuan()
    {
        checkSicakabManage();
        $model = $this->satuanModel();

        $label = trim($_POST['label'] ?? '');
        $isPercen = !empty($_POST['is_percen']) ? 1 : 0;

        if ($label === '') {
            header('Location: index.php?route=si-cakab-satuan&error_msg=' . urlencode('Nama satuan tidak boleh kosong.'));
            exit;
        }

        $model->create($label, $isPercen);
        header('Location: index.php?route=si-cakab-satuan&ok=1&ok_msg=' . urlencode('Satuan "' . $label . '" berhasil ditambahkan.'));
        exit;
    }

    public function updateSatuan()
    {
        checkSicakabManage();
        $model = $this->satuanModel();

        $id = intval($_POST['id'] ?? 0);
        $label = trim($_POST['label'] ?? '');
        $isPercen = !empty($_POST['is_percen']) ? 1 : 0;

        if ($id <= 0 || $label === '') {
            header('Location: index.php?route=si-cakab-satuan&error_msg=' . urlencode('Data tidak valid.'));
            exit;
        }

        $model->update($id, $label, $isPercen);
        header('Location: index.php?route=si-cakab-satuan&ok=1&ok_msg=' . urlencode('Perubahan berhasil disimpan.'));
        exit;
    }

    public function toggleSatuan()
    {
        checkSicakabManage();
        $model = $this->satuanModel();

        $id = intval($_POST['id'] ?? 0);
        $item = $model->find($id);
        if (!$item) {
            header('Location: index.php?route=si-cakab-satuan&error_msg=' . urlencode('Item tidak ditemukan.'));
            exit;
        }

        $model->setActive($id, intval($item['is_active']) === 1 ? 0 : 1);
        header('Location: index.php?route=si-cakab-satuan&ok=1&ok_msg=' . urlencode(
            (intval($item['is_active']) === 1 ? 'Satuan dinonaktifkan.' : 'Satuan diaktifkan kembali.')
        ));
        exit;
    }

    public function deleteSatuan()
    {
        checkSicakabManage();
        $model = $this->satuanModel();

        $id = intval($_POST['id'] ?? 0);
        $item = $model->find($id);

        if (!$item) {
            header('Location: index.php?route=si-cakab-satuan&error_msg=' . urlencode('Item tidak ditemukan.'));
            exit;
        }
        if ($model->isReserved($item['item_key'])) {
            header('Location: index.php?route=si-cakab-satuan&error_msg=' . urlencode('Satuan "' . $item['label'] . '" dipakai sebagai bawaan sistem dan tidak bisa dihapus. Nonaktifkan saja bila tidak ingin dipakai lagi.'));
            exit;
        }
        $usage = $model->countUsage($item['item_key']);
        if ($usage > 0) {
            header('Location: index.php?route=si-cakab-satuan&error_msg=' . urlencode('Satuan "' . $item['label'] . '" masih dipakai oleh ' . $usage . ' data target/laporan dan tidak bisa dihapus. Nonaktifkan saja supaya tidak dipakai untuk data baru.'));
            exit;
        }

        $model->delete($id);
        header('Location: index.php?route=si-cakab-satuan&ok=1&ok_msg=' . urlencode('"' . $item['label'] . '" berhasil dihapus.'));
        exit;
    }
}
