<?php
include '../db/connection.php';

// CREATE / UPDATE / DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ---------------- CREATE ----------------
    if ($action === 'create') {
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '';

        $stmt = $conn->prepare("INSERT INTO announcements (title, content) VALUES (?, ?)");
        $stmt->bind_param("ss", $title, $content);
        $stmt->execute();

        $id = $stmt->insert_id;

        echo '
        <div class="card mb-2" id="announcement-' . $id . '">
          <div class="card-body d-flex justify-content-between align-items-start">
            <div>
              <h5 class="card-title">' . htmlspecialchars($title) . '</h5>
              <p class="card-text">' . htmlspecialchars($content) . '</p>
              <small class="text-muted">' . date("Y-m-d H:i:s") . '</small>
            </div>
            <div class="d-flex flex-column">
              <button class="btn btn-sm btn-warning mb-1 edit-btn" data-id="' . $id . '">Edit</button>
              <button class="btn btn-sm btn-danger delete-btn" data-id="' . $id . '">Delete</button>
            </div>
          </div>
        </div>';
        exit;
    }

    // ---------------- DELETE ----------------
    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        echo "success"; 
        exit;
    }

    // ---------------- UPDATE ----------------
    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '';

        $stmt = $conn->prepare("UPDATE announcements SET title=?, content=? WHERE id=?");
        $stmt->bind_param("ssi", $title, $content, $id);
        $stmt->execute();

        echo "success"; 
        exit;
    }
}