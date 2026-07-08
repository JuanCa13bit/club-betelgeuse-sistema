<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director']);

// Obtener todas las maestrías con sus requisitos
$maestrias = $conn->query("
    SELECT m.id, m.nombre_maestria, m.codigo_maestria,
           mr.id AS requisito_id, mr.cantidad_minima,
           CASE 
               WHEN mr.categoria_id IS NOT NULL AND mr.especialidad_id IS NULL 
               THEN CONCAT('📁 Categoría: ', c.nombre_categoria)
               WHEN mr.especialidad_id IS NOT NULL 
               THEN CONCAT('⭐ ', e.nombre_especialidad)
               ELSE 'Otro requisito'
           END AS descripcion,
           mr.categoria_id, mr.especialidad_id,
           c.nombre_categoria,
           e.nombre_especialidad
    FROM maestrias m
    LEFT JOIN maestria_requisitos mr ON m.id = mr.maestria_id
    LEFT JOIN categorias_especialidades c ON mr.categoria_id = c.id
    LEFT JOIN especialidades e ON mr.especialidad_id = e.id
    ORDER BY m.id, mr.categoria_id, mr.especialidad_id
");

// Organizar datos por maestría
$maestrias_data = [];
while ($row = $maestrias->fetch_assoc()) {
    $id = $row['id'];
    if (!isset($maestrias_data[$id])) {
        $maestrias_data[$id] = [
            'nombre' => $row['nombre_maestria'],
            'codigo' => $row['codigo_maestria'],
            'requisitos' => []
        ];
    }
    if ($row['requisito_id']) {
        $maestrias_data[$id]['requisitos'][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Maestrías y Especialidades · Club Betelgeuse</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-club: #1e40af;
            --accent-club: #f59e0b;
            --bg-main: #f8fafc;
            --card-shadow: 0 10px 40px -10px rgba(15, 23, 42, 0.08), 0 4px 20px -6px rgba(15, 23, 42, 0.04);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: linear-gradient(165deg, #f0f4ff 0%, #f8fafc 40%, #fff 100%); min-height: 100vh; }

        .navbar-maestria {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 14px 0;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .navbar-maestria .navbar-brand {
            font-weight: 700; font-size: 1.1rem; color: white !important; transition: var(--transition);
        }
        .navbar-maestria .navbar-brand:hover { color: var(--accent-club) !important; }

        .maestria-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.8);
        }
        .maestria-card h5 {
            font-weight: 800;
            color: var(--primary-club);
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .maestria-card h5 small {
            font-weight: 500;
            color: #64748b;
            font-size: 0.8rem;
        }
        .requisito-badge {
            display: inline-block;
            background: #f1f5f9;
            border-radius: 20px;
            padding: 4px 14px;
            font-size: 0.85rem;
            margin: 2px;
            font-weight: 500;
        }
        .requisito-badge.categoria {
            background: #e0e7ff;
            color: #3730a3;
        }
        .requisito-badge.especialidad {
            background: #fef3c7;
            color: #92400e;
        }

        @media (max-width: 768px) {
            .maestria-card { padding: 20px; }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-maestria">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="bi bi-arrow-left-circle me-2"></i> Volver al Panel</a>
        </div>
    </nav>

    <div class="container py-4">
        <h2 class="fw-bold mb-4"><i class="bi bi-award-fill text-warning me-2"></i>Requisitos de Maestrías</h2>

        <?php foreach ($maestrias_data as $maestria): ?>
            <div class="maestria-card">
                <h5>
                    <?= htmlspecialchars($maestria['nombre']) ?>
                    <small class="ms-2">[<?= htmlspecialchars($maestria['codigo']) ?>]</small>
                </h5>
                <div>
                    <?php foreach ($maestria['requisitos'] as $req): ?>
                        <span class="requisito-badge <?= $req['categoria_id'] ? 'categoria' : 'especialidad' ?>">
                            <?= $req['descripcion'] ?> (<?= $req['cantidad_minima'] ?>)
                        </span>
                    <?php endforeach; ?>
                    <?php if (empty($maestria['requisitos'])): ?>
                        <span class="text-muted">Sin requisitos definidos.</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>