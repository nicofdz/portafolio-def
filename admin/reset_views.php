<?php
// admin/reset_views.php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: index.php?error=' . urlencode('Solicitud inválida o expirada.'));
    exit;
}

try {
    $pdo->exec("UPDATE portfolio_settings SET view_count = 0");
    header('Location: index.php?success=' . urlencode('El contador de visitas se ha reiniciado correctamente.'));
    exit;
} catch (PDOException $e) {
    error_log('Error al reiniciar contador de visitas: ' . $e->getMessage());
    header('Location: index.php?error=' . urlencode('No se pudo reiniciar el contador de visitas.'));
    exit;
}
