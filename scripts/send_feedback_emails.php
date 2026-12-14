<?php
/**
 * Worker CLI: mengirim antrean feedback yang sudah jatuh tempo melalui Google Apps Script.
 * Jalankan berkala memakai Windows Task Scheduler (misalnya setiap 5 menit).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$configPath = __DIR__ . '/../config/mail.local.php';
if (!is_file($configPath)) {
    fwrite(STDERR, "Konfigurasi belum ada. Salin config/mail.local.php.example menjadi config/mail.local.php dan isi URL/token.\n");
    exit(2);
}
$mailConfig = require $configPath;
$webAppUrl = trim((string)($mailConfig['apps_script_url'] ?? ''));
$token = trim((string)($mailConfig['webhook_token'] ?? ''));
$batchLimit = max(1, min(50, (int)($mailConfig['batch_limit'] ?? 10)));

if (!filter_var($webAppUrl, FILTER_VALIDATE_URL) || strpos($webAppUrl, 'https://script.google.com/macros/s/') !== 0 || substr($webAppUrl, -5) !== '/exec') {
    fwrite(STDERR, "apps_script_url belum valid. Tempel URL Web App Apps Script yang berakhiran /exec.\n");
    exit(2);
}
if ($token === '' || strpos($token, 'GANTI_DENGAN_') === 0) {
    fwrite(STDERR, "webhook_token belum diisi. Samakan dengan WEBHOOK_TOKEN di Code.gs.\n");
    exit(2);
}

$timezone = new DateTimeZone('Asia/Jakarta');
$now = new DateTimeImmutable('now', $timezone);
$nowSql = $now->format('Y-m-d H:i:s');

try {
    $stmt = $pdo->prepare(
        "SELECT * FROM download_feedback_queue
         WHERE scheduled_at <= :now_due
           AND (retry_at IS NULL OR retry_at <= :now_retry)
           AND (
             status = 'pending'
             OR (status = 'processing' AND updated_at < DATE_SUB(:stale_now, INTERVAL 30 MINUTE))
           )
         ORDER BY scheduled_at ASC, id ASC
         LIMIT " . $batchLimit
    );
    $stmt->execute([':now_due' => $nowSql, ':now_retry' => $nowSql, ':stale_now' => $nowSql]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal membaca antrean email: " . $e->getMessage() . "\n");
    exit(1);
}

if (!$rows) {
    echo "Tidak ada email feedback yang jatuh tempo.\n";
    exit(0);
}

$sent = 0;
$failed = 0;
foreach ($rows as $row) {
    $id = (int)$row['id'];
    try {
        // Klaim antrean agar worker yang berjalan bersamaan tidak memproses baris yang sama.
        $claim = $pdo->prepare(
            "UPDATE download_feedback_queue
             SET status = 'processing', attempts = attempts + 1, updated_at = ?
             WHERE id = ? AND (
               status = 'pending'
               OR (status = 'processing' AND updated_at < DATE_SUB(?, INTERVAL 30 MINUTE))
             )"
        );
        $claim->execute([$nowSql, $id, $nowSql]);
        if ($claim->rowCount() !== 1) continue;

        $payload = json_encode([
            'token' => $token,
            'queue_id' => (string)$id,
            'email' => (string)$row['recipient_email'],
        ], JSON_UNESCAPED_SLASHES);

        $responseBody = null;
        $transportError = null;
        if (function_exists('curl_init')) {
            $ch = curl_init($webAppUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 45,
            ]);
            $responseBody = curl_exec($ch);
            if ($responseBody === false) $transportError = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
                    'content' => $payload,
                    'timeout' => 45,
                    'ignore_errors' => true,
                    'follow_location' => 1,
                    'max_redirects' => 5,
                ],
            ]);
            $responseBody = @file_get_contents($webAppUrl, false, $context);
            $httpCode = 0;
            foreach (($http_response_header ?? []) as $headerLine) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $headerLine, $m)) $httpCode = (int)$m[1];
            }
            if ($responseBody === false) $transportError = 'HTTP request gagal. Periksa allow_url_fopen dan koneksi internet.';
        }

        $response = is_string($responseBody) ? json_decode($responseBody, true) : null;
        $ok = is_array($response) && !empty($response['ok']);
        if (!$ok) {
            $detail = $transportError ?: (is_array($response) ? (string)($response['error'] ?? 'Respons Apps Script tidak valid') : 'Respons Apps Script bukan JSON yang valid');
            if ($httpCode && $httpCode >= 400) $detail .= ' (HTTP ' . $httpCode . ')';
            throw new RuntimeException($detail);
        }

        $update = $pdo->prepare("UPDATE download_feedback_queue SET status = 'sent', sent_at = ?, retry_at = NULL, last_error = NULL, updated_at = ? WHERE id = ?");
        $update->execute([$nowSql, $nowSql, $id]);
        $sent++;
        echo "Queue #{$id}: email berhasil dikirim.\n";
    } catch (Throwable $e) {
        $failed++;
        $attempts = (int)($row['attempts'] ?? 0) + 1;
        $errorMessage = substr($e->getMessage(), 0, 2000);
        if ($attempts >= 3) {
            $update = $pdo->prepare("UPDATE download_feedback_queue SET status = 'failed', retry_at = NULL, last_error = ?, updated_at = ? WHERE id = ?");
            $update->execute([$errorMessage, $nowSql, $id]);
        } else {
            $retryAt = $now->modify('+1 hour')->format('Y-m-d H:i:s');
            $update = $pdo->prepare("UPDATE download_feedback_queue SET status = 'pending', retry_at = ?, last_error = ?, updated_at = ? WHERE id = ?");
            $update->execute([$retryAt, $errorMessage, $nowSql, $id]);
        }
        error_log('[SATRIA feedback email] Queue #' . $id . ': ' . $errorMessage);
        echo "Queue #{$id}: gagal (percobaan {$attempts}/3). " . $errorMessage . "\n";
    }
}

echo "Selesai. Terkirim: {$sent}; gagal diproses pada putaran ini: {$failed}.\n";
