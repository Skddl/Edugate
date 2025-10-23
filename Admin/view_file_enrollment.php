<?php
// admin/view_file_enrollment.php
// Secure viewer for files uploaded to EDUGATEEE/uploads
// Usage: view_file_enrollment.php?file=FILENAME.pdf         (view inline when possible)
//        view_file_enrollment.php?file=FILENAME.pdf&download=1   (force download)

$fileRaw = isset($_GET['file']) ? $_GET['file'] : '';
if ($fileRaw === '') {
    http_response_code(400);
    echo "❌ No file specified.";
    exit;
}

// sanitize filename
$file = basename($fileRaw);

// uploads folder (relative to admin/ -> sibling EDUGATEEE/uploads)
$uploadDir = realpath(__DIR__ . '/../EDUGATEEE/uploads');

if (!$uploadDir || !is_dir($uploadDir)) {
    http_response_code(500);
    echo "❌ Uploads folder not found.";
    exit;
}

// full path to file
$filePath = $uploadDir . DIRECTORY_SEPARATOR . $file;

// ensure resolved path is inside uploads (protect against traversal)
$real = realpath($filePath);
if ($real === false || strpos($real, $uploadDir) !== 0) {
    // nice Bootstrap-like HTML error (works when opened in browser)
    ?>
    <!doctype html>
    <html><head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width,initial-scale=1">
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="p-3">
      <div class="alert alert-danger">
        <strong>❌ File not found:</strong> <?= htmlspecialchars($file) ?><br>
        <small>Searched in: <code><?= htmlspecialchars($uploadDir . DIRECTORY_SEPARATOR . $file) ?></code></small>
      </div>
    </body></html>
    <?php
    exit;
}

// download requested?
if (isset($_GET['download'])) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($real) . '"');
    header('Content-Length: ' . filesize($real));
    readfile($real);
    exit;
}

// determine mime and show inline for images and PDFs
$mime = mime_content_type($real);
if (strpos($mime, 'image/') === 0 || $mime === 'application/pdf') {
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($real));
    readfile($real);
    exit;
}

// fallback: use Google Docs Viewer for other docs (docx/xls/ppt)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
// compute a URL to the uploads folder relative to the web root
$projectPath = dirname(dirname($_SERVER['SCRIPT_NAME'])); // e.g. "/Thesisbago"
$baseUrl = rtrim($protocol . $host . $projectPath, '/') . "/EDUGATEEE/uploads/";
$remoteUrl = $baseUrl . rawurlencode($file);

?><!doctype html>
<html><head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($file) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-0 m-0">
  <iframe src="https://docs.google.com/gview?url=<?= htmlspecialchars($remoteUrl) ?>&embedded=true" style="width:100%; height:100vh; border:0;"></iframe>
</body></html>
