<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director']);

$mensaje = '';
$mes_actual = date('n');
$permitido = ($mes_actual == 12); // Solo diciembre

// =============================================
// PROMOCIÓN MASIVA ÚNICA (ORDEN CORRECTO)
// =============================================
if ($permitido && isset($_POST['promover_todo'])) {
    $total_promovidos = 0;
    $total_lideres = 0;

    // 1. Guía -> Líder
    $guias = $conn->query("SELECT m.id, m.usuario_id FROM miembros m WHERE m.tipo = 'conquistador' AND m.activo = 1 AND m.clase_actual_id = (SELECT id FROM clases_regulares WHERE nombre = 'Guía')");
    while ($g = $guias->fetch_assoc()) {
        $conn->query("UPDATE miembros SET tipo = 'lider', clase_actual_id = NULL, rango = 'guia' WHERE id = {$g['id']}");
        $conn->query("UPDATE usuarios SET rol = 'lider' WHERE id = {$g['usuario_id']}");
        $total_lideres++;
    }

    // 2. Excursionista -> Guía
    $excursionistas = $conn->query("SELECT m.id, un.genero FROM miembros m JOIN miembro_unidad mu ON m.id = mu.miembro_id JOIN unidades un ON mu.unidad_id = un.id WHERE m.tipo = 'conquistador' AND m.activo = 1 AND m.clase_actual_id = (SELECT id FROM clases_regulares WHERE nombre = 'Excursionista')");
    while ($e = $excursionistas->fetch_assoc()) {
        $nueva_clase_id = $conn->query("SELECT id FROM clases_regulares WHERE nombre = 'Guía'")->fetch_assoc()['id'];
        $conn->query("UPDATE miembros SET clase_actual_id = $nueva_clase_id WHERE id = {$e['id']}");
        $total_promovidos++;
    }

    // 3. Pionero -> Excursionista
    $pioneros = $conn->query("SELECT m.id, un.genero, un.edad_max FROM miembros m JOIN miembro_unidad mu ON m.id = mu.miembro_id JOIN unidades un ON mu.unidad_id = un.id WHERE m.tipo = 'conquistador' AND m.activo = 1 AND m.clase_actual_id = (SELECT id FROM clases_regulares WHERE nombre = 'Pionero')");
    while ($p = $pioneros->fetch_assoc()) {
        $nueva_clase_id = $conn->query("SELECT id FROM clases_regulares WHERE nombre = 'Excursionista'")->fetch_assoc()['id'];
        $conn->query("UPDATE miembros SET clase_actual_id = $nueva_clase_id WHERE id = {$p['id']}");
        if ($p['edad_max'] == 13) {
            $nueva_unidad = $conn->query("SELECT id FROM unidades WHERE genero = '{$p['genero']}' AND edad_min <= 14 AND edad_max >= 14 LIMIT 1")->fetch_assoc();
            if ($nueva_unidad) {
                $conn->query("UPDATE miembro_unidad SET unidad_id = {$nueva_unidad['id']}, fecha_asignacion = CURDATE() WHERE miembro_id = {$p['id']}");
            }
        }
        $total_promovidos++;
    }

    // 4. Explorador -> Pionero
    $exploradores = $conn->query("SELECT m.id FROM miembros m WHERE m.tipo = 'conquistador' AND m.activo = 1 AND m.clase_actual_id = (SELECT id FROM clases_regulares WHERE nombre = 'Explorador')");
    while ($ex = $exploradores->fetch_assoc()) {
        $nueva_clase_id = $conn->query("SELECT id FROM clases_regulares WHERE nombre = 'Pionero'")->fetch_assoc()['id'];
        $conn->query("UPDATE miembros SET clase_actual_id = $nueva_clase_id WHERE id = {$ex['id']}");
        $total_promovidos++;
    }

    // 5. Compañero -> Explorador
    $companeros = $conn->query("SELECT m.id, un.genero, un.edad_max FROM miembros m JOIN miembro_unidad mu ON m.id = mu.miembro_id JOIN unidades un ON mu.unidad_id = un.id WHERE m.tipo = 'conquistador' AND m.activo = 1 AND m.clase_actual_id = (SELECT id FROM clases_regulares WHERE nombre = 'Compañero')");
    while ($c = $companeros->fetch_assoc()) {
        $nueva_clase_id = $conn->query("SELECT id FROM clases_regulares WHERE nombre = 'Explorador'")->fetch_assoc()['id'];
        $conn->query("UPDATE miembros SET clase_actual_id = $nueva_clase_id WHERE id = {$c['id']}");
        if ($c['edad_max'] == 11) {
            $nueva_unidad = $conn->query("SELECT id FROM unidades WHERE genero = '{$c['genero']}' AND edad_min <= 12 AND edad_max >= 12 LIMIT 1")->fetch_assoc();
            if ($nueva_unidad) {
                $conn->query("UPDATE miembro_unidad SET unidad_id = {$nueva_unidad['id']}, fecha_asignacion = CURDATE() WHERE miembro_id = {$c['id']}");
            }
        }
        $total_promovidos++;
    }

    // 6. Amigo -> Compañero
    $amigos = $conn->query("SELECT m.id FROM miembros m WHERE m.tipo = 'conquistador' AND m.activo = 1 AND m.clase_actual_id = (SELECT id FROM clases_regulares WHERE nombre = 'Amigo')");
    while ($a = $amigos->fetch_assoc()) {
        $nueva_clase_id = $conn->query("SELECT id FROM clases_regulares WHERE nombre = 'Compañero'")->fetch_assoc()['id'];
        $conn->query("UPDATE miembros SET clase_actual_id = $nueva_clase_id WHERE id = {$a['id']}");
        $total_promovidos++;
    }

    $mensaje = "¡Promoción masiva completada! $total_promovidos conquistadores avanzaron de clase y $total_lideres se convirtieron en líderes.";
}

// =============================================
// CAMBIO DE ASIGNACIÓN DE LÍDERES (MANUAL)
// =============================================
if (isset($_POST['actualizar_lider'])) {
    $lider_id = intval($_POST['lider_id']);
    $nueva_unidad = intval($_POST['nueva_unidad']);
    $nueva_clase = intval($_POST['nueva_clase']);
    
    $existe = $conn->query("SELECT id FROM lider_clase WHERE miembro_id = $lider_id")->num_rows;
    if ($existe) {
        $conn->query("UPDATE lider_clase SET unidad_id = $nueva_unidad, clase_regular_id = $nueva_clase, fecha_inicio = CURDATE() WHERE miembro_id = $lider_id");
    } else {
        $conn->query("INSERT INTO lider_clase (miembro_id, unidad_id, clase_regular_id, fecha_inicio) VALUES ($lider_id, $nueva_unidad, $nueva_clase, CURDATE())");
    }
    $mensaje = "Asignación de líder actualizada.";
}

// =============================================
// DATOS COMUNES
// =============================================
$clases = $conn->query("SELECT * FROM clases_regulares ORDER BY edad_requerida");
$unidades = $conn->query("SELECT * FROM unidades ORDER BY genero, edad_min");

// Líderes activos
$lideres = $conn->query("
    SELECT m.id, u.nombre, u.apellido, un.nombre AS unidad_actual, un.id AS unidad_id,
           COALESCE(lc.clase_regular_id, 0) AS clase_lider_id,
           COALESCE(cr.nombre, 'Sin asignar') AS clase_lider_nombre
    FROM miembros m
    JOIN usuarios u ON m.usuario_id = u.id
    LEFT JOIN miembro_unidad mu ON m.id = mu.miembro_id
    LEFT JOIN unidades un ON mu.unidad_id = un.id
    LEFT JOIN lider_clase lc ON m.id = lc.miembro_id
    LEFT JOIN clases_regulares cr ON lc.clase_regular_id = cr.id
    WHERE m.tipo = 'lider' AND m.activo = 1
    ORDER BY u.apellido, u.nombre
");

// Obtener miembros por clase para mostrar visualmente
$miembros_por_clase = [];
$clases_lista = $conn->query("SELECT id, nombre FROM clases_regulares ORDER BY edad_requerida");
while ($clase = $clases_lista->fetch_assoc()) {
    $miembros = $conn->query("
        SELECT u.nombre, u.apellido, un.nombre AS unidad
        FROM miembros m
        JOIN usuarios u ON m.usuario_id = u.id
        LEFT JOIN miembro_unidad mu ON m.id = mu.miembro_id
        LEFT JOIN unidades un ON mu.unidad_id = un.id
        WHERE m.tipo = 'conquistador' AND m.activo = 1 AND m.clase_actual_id = {$clase['id']}
        ORDER BY u.apellido, u.nombre
    ");
    $miembros_por_clase[$clase['nombre']] = $miembros;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Promoción y Líderes · Club Betelgeuse</title>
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

        .navbar-promo {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 14px 0;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .navbar-promo .navbar-brand {
            font-weight: 700; font-size: 1.1rem; color: white !important; transition: var(--transition);
        }
        .navbar-promo .navbar-brand:hover { color: var(--accent-club) !important; }

        .promo-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            border-radius: 32px;
            padding: 36px 36px;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.8);
            margin-top: 30px;
            margin-bottom: 40px;
        }
        .promo-header h2 { font-weight: 800; font-size: 1.9rem; color: #0f172a; }
        .promo-header p { color: #64748b; font-weight: 500; }

        .clase-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(241, 245, 249, 0.9);
        }
        .clase-card h6 {
            font-weight: 700;
            margin-bottom: 12px;
        }
        .miembro-badge {
            display: inline-block;
            background: #f1f5f9;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 0.85rem;
            margin: 2px;
            font-weight: 500;
        }

        .btn-masivo {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            border: none;
            font-weight: 700;
            font-size: 1.2rem;
            padding: 16px 40px;
            border-radius: 20px;
            transition: var(--transition);
            box-shadow: 0 12px 30px -8px rgba(245, 158, 11, 0.4);
            letter-spacing: 0.5px;
        }
        .btn-masivo:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 38px -10px rgba(245, 158, 11, 0.5);
        }

        .card-lider {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(241, 245, 249, 0.9);
            overflow: hidden;
        }

        .modal-content {
            border-radius: 24px;
            border: none;
            box-shadow: 0 20px 60px -10px rgba(15, 23, 42, 0.2);
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(16px);
        }
        .modal-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
            color: white;
            border-radius: 24px 24px 0 0;
            padding: 24px 32px;
            border-bottom: none;
        }
        .modal-header .btn-close { filter: brightness(0) invert(1); opacity: 0.8; }
        .modal-header .btn-close:hover { opacity: 1; }

        .restriction-box {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 16px;
            padding: 30px;
            text-align: center;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-promo">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="bi bi-arrow-left-circle me-2"></i> Volver al Panel</a>
        </div>
    </nav>

    <div class="container">
        <div class="promo-card">

            <div class="promo-header">
                <h2><i class="bi bi-calendar-check me-2" style="color: var(--accent-club);"></i>Promoción y Líderes</h2>
                <p>Revisa los conquistadores por clase y ejecuta la promoción masiva en diciembre.</p>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 mb-4" style="border-radius: 16px; border-left: 4px solid #10b981; background: #f0fdf4; color: #065f46; font-weight: 600;">
                    <i class="bi bi-check-circle-fill fs-4"></i>
                    <div><?= $mensaje ?></div>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- VISUALIZACIÓN DE CLASES -->
                <div class="col-md-7">
                    <?php foreach ($miembros_por_clase as $nombre_clase => $miembros): ?>
                        <div class="clase-card">
                            <h6><?= badge_clase($nombre_clase) ?> <span class="text-muted fw-normal">(<?= $miembros->num_rows ?> conquistadores)</span></h6>
                            <div>
                                <?php if ($miembros->num_rows > 0): ?>
                                    <?php while ($m = $miembros->fetch_assoc()): ?>
                                        <span class="miembro-badge"><?= htmlspecialchars($m['nombre'] . ' ' . $m['apellido']) ?> <small class="text-muted">(<?= $m['unidad'] ?? '?' ?>)</small></span>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <span class="text-muted">Vacío</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($permitido): ?>
                        <form method="post" class="text-center mt-4">
                            <button type="submit" name="promover_todo" class="btn btn-masivo"
                                    onclick="return confirm('¿Promover a TODOS los conquistadores?\n\nSe ejecutará en orden:\nGuía→Líder, Excursionista→Guía, Pionero→Excursionista, ...')">
                                <i class="bi bi-rocket-takeoff-fill me-2"></i> Promover a todos los conquistadores
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="restriction-box mt-4">
                            <i class="bi bi-lock-fill" style="font-size: 3rem; color: #f59e0b;"></i>
                            <h5 class="mt-3 fw-bold">Promoción no disponible</h5>
                            <p class="text-muted">La promoción de conquistadores solo está habilitada durante el mes de <strong>diciembre</strong>.</p>
                            <p class="badge bg-warning text-dark fs-6">Mes actual: <?= date('F') ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- LÍDERES -->
                <div class="col-md-5">
                    <div class="card-lider">
                        <div class="card-header bg-warning text-dark rounded-top-4">
                            <h5 class="mb-0"><i class="bi bi-person-badge me-2"></i>Designación de Líderes</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead class="table-light">
                                        <tr><th>Líder</th><th>Unidad</th><th>Clase</th><th></th></tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($lider = $lideres->fetch_assoc()): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($lider['nombre'] . ' ' . $lider['apellido']) ?></strong></td>
                                                <td><?= $lider['unidad_actual'] ?? '<span class="text-muted">-</span>' ?></td>
                                                <td><?= badge_clase($lider['clase_lider_nombre']) ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#modalLider<?= $lider['id'] ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <div class="modal fade" id="modalLider<?= $lider['id'] ?>" tabindex="-1">
                                                        <div class="modal-dialog modal-sm modal-dialog-centered">
                                                            <div class="modal-content">
                                                                <form method="post">
                                                                    <div class="modal-header">
                                                                        <h6 class="modal-title">Cambiar asignación</h6>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <input type="hidden" name="lider_id" value="<?= $lider['id'] ?>">
                                                                        <label class="form-label fw-semibold">Unidad</label>
                                                                        <select name="nueva_unidad" class="form-select form-select-sm mb-2">
                                                                            <?php $unidades->data_seek(0); while ($u = $unidades->fetch_assoc()): ?>
                                                                                <option value="<?= $u['id'] ?>" <?= $u['id'] == $lider['unidad_id'] ? 'selected' : '' ?>>
                                                                                    <?= $u['nombre'] ?> (<?= $u['genero'] ?> <?= $u['edad_min'] ?>-<?= $u['edad_max'] ?>)
                                                                                </option>
                                                                            <?php endwhile; ?>
                                                                        </select>
                                                                        <label class="form-label fw-semibold">Clase que lidera</label>
                                                                        <select name="nueva_clase" class="form-select form-select-sm">
                                                                            <option value="0">Ninguna</option>
                                                                            <?php $clases->data_seek(0); while ($cl = $clases->fetch_assoc()): ?>
                                                                                <option value="<?= $cl['id'] ?>" <?= $cl['id'] == $lider['clase_lider_id'] ? 'selected' : '' ?>><?= $cl['nombre'] ?></option>
                                                                            <?php endwhile; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="submit" name="actualizar_lider" class="btn btn-primary btn-sm">Guardar</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>