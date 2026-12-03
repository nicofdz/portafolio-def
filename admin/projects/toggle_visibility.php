<?php
// admin/projects/toggle_visibility.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: index.php?error=' . urlencode('Solicitud inválida o expirada.'));
    exit;
}

$id        = $_POST['id'] ?? '';
$isVisible = isset($_POST['is_visible']);

if (!isValidUuid($id)) {
    header('Location: index.php?error=' . urlencode('ID de proyecto inválido.'));
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE projects SET is_visible = :is_visible WHERE id = :id");
    $stmt->bindValue(':is_visible', $isVisible, PDO::PARAM_BOOL);
    $stmt->bindValue(':id', $id, PDO::PARAM_STR);
    $stmt->execute();

    header('Location: index.php?success=' . urlencode('Visibilidad del proyecto actualizada.'));
    exit;
} catch (PDOException $e) {
    error_log('Error al actualizar visibilidad de proyecto: ' . $e->getMessage());
    header('Location: index.php?error=' . urlencode('No se pudo actualizar la visibilidad del proyecto.'));
    exit;
}
