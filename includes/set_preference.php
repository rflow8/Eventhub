<?php
// Set user preference via AJAX
require_once 'auth.php';
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $theme    = in_array($_POST['theme'] ?? '', ['light','dark']) ? $_POST['theme'] : null;
    $language = isset($_POST['language']) ? sanitize($_POST['language']) : null;

    if ($theme) {
        $stmt = $conn->prepare("UPDATE users SET theme=? WHERE id=?");
        $stmt->bind_param("si", $theme, $_SESSION['user_id']);
        $stmt->execute();
    }
    if ($language) {
        $stmt = $conn->prepare("UPDATE users SET language=? WHERE id=?");
        $stmt->bind_param("si", $language, $_SESSION['user_id']);
        $stmt->execute();
    }

    echo json_encode(['ok' => true]);
}
