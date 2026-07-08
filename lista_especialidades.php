<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director','secretario']);

$especialidades = $conn->query("
    SELECT e.id, e.nombre_especialidad, c.nombre_categoria
    FROM especialidades e
    JOIN categorias_especialidades c ON e.categoria_id = c.id
    ORDER BY c.nombre_categoria, e.nombre_especialidad
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lista de Especialidades · Club Betelgeuse</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; padding: 30px; }
        .table-card { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 8px 30px rgba(0,0,0,0.04); }
        th { background: #1e40af; color: white; font-size: 0.85rem; padding: 14px; }
        td { padding: 10px 14px; font-size: 0.9rem; }
        tr:hover { background: #f1f5f9; }
    </style>
</head>
<body>
    <div class="container">
        <h2 class="mb-4"><i class="bi bi-star-fill text-warning"></i> Lista de Especialidades (<?= $especialidades->num_rows ?>)</h2>
        <div class="table-card table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>ID</th><th>Nombre de la especialidad</th><th>Categoría</th></tr></thead>
                <tbody>
                    <?php while ($esp = $especialidades->fetch_assoc()): ?>
                        <tr>
                            <td><?= $esp['id'] ?></td>
                            <td><?= htmlspecialchars($esp['nombre_especialidad']) ?></td>
                            <td><?= htmlspecialchars($esp['nombre_categoria']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>