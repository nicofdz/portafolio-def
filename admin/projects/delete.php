<?php
// admin/projects/delete.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../upload_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: index.php?error=' . urlencode('Solicitud inválida o expirada.'));
    exit;
}

$id = $_POST['id'] ?? '';

if (!isValidUuid($id)) {
    header('Location: index.php?error=' . urlencode('ID de proyecto inválido.'));
    exit;
}

try {
    $fetchStmt = $pdo->prepare("SELECT image_urls FROM projects WHERE id = :id");
    $fetchStmt->execute([':id' => $id]);
    $project = $fetchStmt->fetch();

    $stmt = $pdo->prepare("DELETE FROM projects WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if ($project && !empty($project['image_urls'])) {
        foreach (parsePgArray($project['image_urls']) as $imgPath) {
            deleteStoredFile($imgPath);
        }
    }

    header('Location: index.php?success=' . urlencode('Proyecto eliminado con éxito.'));
    exit;
} catch (PDOException $e) {
    error_log('Error al eliminar proyecto: ' . $e->getMessage());
    header('Location: index.php?error=' . urlencode('No se pudo eliminar el proyecto.'));
    exit;
}
