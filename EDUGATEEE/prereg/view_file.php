<?php
// ✅ Handles both pre_reg and enrollment document viewing/downloading

$file = isset($_GET['file']) ? urldecode(basename($_GET['file'])) : '';
if (empty($file)) {
    exit("❌ No file specified.");
}

// ✅ Points to your central uploads folder (works for both pre_reg and enrollment)
$uploadDir = realpath(__DIR__ . '/../uploads'); 

if (!$uploadDir || !is_dir($uploadDir)) {
    exit("❌ Uploads folder not found.");
}

$path = $uploadDir . DIRECTORY_SEPARATOR . $file;

// --- File check ---
if (!file_exists($path)) {
    echo "<div style='font-family: Arial; margin: 20px; padding: 15px; border: 1px solid #dc3545; color: #dc3545; background: #f8d7da; border-radius: 8px;'>
            ❌ <strong>File not found:</strong> " . htmlspecialchars($file) . "<br>
            <small>Searched in: <code>" . htmlspecialchars($path) . "</code></small>
          </div>";
    exit;
}

// --- Determine MIME type ---
$mime = mime_content_type($path);

// --- Download handler ---
if (isset($_GET['download'])) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($file) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

// --- Inline view for PDFs/images ---
if (str_starts_with($mime, 'image/') || $mime === 'application/pdf') {
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

// --- Fallback for other document types (Word, Excel, etc.) ---
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$projectPath = dirname(dirname($_SERVER['SCRIPT_NAME']));
$baseUrl = rtrim($protocol . $host . $projectPath, '/') . "/EDUGATEEE/uploads/";
$url = urlencode($baseUrl . $file);

echo '<iframe src="https://docs.google.com/gview?url=' . $url . '&embedded=true"
        style="width:100%; height:80vh;" frameborder="0"></iframe>';
?>
