<?php
class Setting
{
    private $filePath;

    /**
     * Parameter $pdo tetap dipertahankan (dan boleh null) supaya semua kode
     * yang sudah memanggil `new Setting($this->pdo)` tidak perlu diubah.
     * Data setting sekarang disimpan di file JSON, bukan di database,
     * jadi tidak butuh tabel/migrasi SQL sama sekali.
     */
    public function __construct($pdo = null)
    {
        $this->filePath = __DIR__ . '/../uploads/settings.json';
    }

    public function get($key, $default = null)
    {
        $data = $this->readAll();
        if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
            return $default;
        }
        return $data[$key];
    }

    public function set($key, $value)
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        // Buka file (buat kalau belum ada) lalu kunci supaya aman
        // kalau ada dua request yang menulis bersamaan.
        $fp = fopen($this->filePath, 'c+');
        if (!$fp) {
            return false;
        }

        flock($fp, LOCK_EX);
        $current = $this->readFromHandle($fp);
        $current[$key] = $value;

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

        return true;
    }

    private function readAll()
    {
        if (!is_file($this->filePath)) {
            return [];
        }
        $fp = fopen($this->filePath, 'r');
        if (!$fp) {
            return [];
        }
        flock($fp, LOCK_SH);
        $data = $this->readFromHandle($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        return $data;
    }

    private function readFromHandle($fp)
    {
        rewind($fp);
        $content = stream_get_contents($fp);
        if ($content === false || trim($content) === '') {
            return [];
        }
        $data = json_decode($content, true);
        return is_array($data) ? $data : [];
    }
}