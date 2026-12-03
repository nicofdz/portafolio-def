<?php
// admin/certifications/delete.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../upload_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: index.php?error=' . urlencode('Solicitud inválida o expirada.'));
    exit;
}

$id = $_POST['id'] ?? '';

if (!isValidUuid($id)) {
    header('Location: index.php?error=' . urlencode('ID de certificación inválido.'));
    exit;
}

try {
    $fetchStmt = $pdo->prepare("SELECT file_url FROM certifications WHERE id = :id");
    $fetchStmt->execute([':id' => $id]);
    $cert = $fetchStmt->fetch();

    $stmt = $pdo->prepare("DELETE FROM certifications WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if ($cert && !empty($cert['file_url'])) {
        deleteStoredFile($cert['file_url']);
    }

    header('Location: index.php?success=' . urlencode('Certificación eliminada con éxito.'));
    exit;
} catch (PDOException $e) {
    error_log('Error al eliminar certificación: ' . $e->getMessage());
    header('Location: index.php?error=' . urlencode('No se pudo eliminar la certificación.'));
    exit;
}
