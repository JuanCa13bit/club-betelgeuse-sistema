<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
verificar_sesion(['admin','director','secretario']);

// Filtro
$filtro_activo = $_GET['estado'] ?? 'activos';
if ($filtro_activo === 'inactivos') {
    $where = 'm.activo = 0';
} elseif ($filtro_activo === 'todos') {
    $where = '1';
} else {
    $where = 'm.activo = 1';
}

// Búsqueda
$buscar = trim($_GET['buscar'] ?? '');
if (!empty($buscar)) {
    $buscar = $conn->real_escape_string($buscar);
    $where .= " AND (u.nombre LIKE '%$buscar%' OR u.apellido LIKE '%$buscar%' OR u.dni LIKE '%$buscar%')";
}

// Ordenación
$sort = $_GET['sort'] ?? 'id';
$order = $_GET['order'] ?? 'desc';
$allowed_sorts = ['nombre', 'dni', 'tipo', 'unidad', 'clases', 'id'];
if (!in_array($sort, $allowed_sorts)) $sort = 'id';
$order = ($order === 'asc') ? 'asc' : 'desc';
$next_order = ($order === 'desc') ? 'asc' : 'desc';

$sort_sql = '';
switch ($sort) {
    case 'nombre': $sort_sql = "u.apellido $order, u.nombre $order"; break;
    case 'dni':    $sort_sql = "u.dni $order"; break;
    case 'tipo':   $sort_sql = "m.tipo $order"; break;
    case 'unidad': $sort_sql = "un.nombre $order"; break;
    case 'clases': $sort_sql = "clases_regular $order"; break;
    default:       $sort_sql = "m.id $order"; break;
}

$miembros = $conn->query("
    SELECT m.id, m.activo, m.tipo, u.nombre AS nombre_usuario, u.apellido, u.dni, u.foto,
           un.nombre AS unidad,
           GROUP_CONCAT(DISTINCT cr.nombre ORDER BY cr.edad_requerida SEPARATOR ', ') AS clases_regular,
           MAX(CASE WHEN cr.nombre = 'Guía' THEN 1 ELSE 0 END) AS tiene_guia
    FROM miembros m
    JOIN usuarios u ON m.usuario_id = u.id
    LEFT JOIN miembro_unidad mu ON m.id = mu.miembro_id
    LEFT JOIN unidades un ON mu.unidad_id = un.id
    LEFT JOIN logros_clase_regular lcr ON m.id = lcr.miembro_id
    LEFT JOIN clases_regulares cr ON lcr.clase_regular_id = cr.id
    WHERE $where
    GROUP BY m.id, u.nombre, u.apellido, u.dni, un.nombre, u.foto
    ORDER BY $sort_sql
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administrar Miembros · Club Betelgeuse</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>:root {
    --primary-club: #1e40af;
    --accent-club: #f59e0b;
    --bg-main: #f8fafc;
    --card-shadow: 0 10px 40px -10px rgba(15, 23, 42, 0.08), 0 4px 20px -6px rgba(15, 23, 42, 0.04);
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* { font-family: 'Plus Jakarta Sans', sans-serif; }
body { background: linear-gradient(165deg, #f0f4ff 0%, #f8fafc 40%, #fff 100%); min-height: 100vh; }

/* NAVBAR (sin cambios) */
.navbar-admin {
    background: rgba(15, 23, 42, 0.85);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    padding: 14px 0;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.navbar-admin .navbar-brand {
    font-weight: 700; font-size: 1.1rem; color: white !important; transition: var(--transition);
}
.navbar-admin .navbar-brand:hover { color: var(--accent-club) !important; }
.navbar-admin .user-badge {
    background: rgba(255,255,255,0.12); color: white; padding: 6px 16px;
    border-radius: 20px; font-weight: 600; font-size: 0.85rem;
}

/* TARJETA PRINCIPAL */
.admin-card {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(12px);
    border-radius: 32px; padding: 36px 36px;
    box-shadow: var(--card-shadow); border: 1px solid rgba(255, 255, 255, 0.8);
    margin-top: 30px; margin-bottom: 40px;
}
.admin-header h2 { font-weight: 800; font-size: 1.9rem; color: #0f172a; }
.admin-header p { color: #64748b; font-weight: 500; font-size: 0.95rem; }

/* FILTROS Y BUSCADOR */
.btn-filter {
    border-radius: 20px; font-weight: 600; font-size: 0.85rem; padding: 8px 20px;
    transition: var(--transition); border: 1px solid #e2e8f0; background: white; color: #64748b;
}
.btn-filter:hover, .btn-filter.active {
    background: var(--primary-club); color: white; border-color: var(--primary-club);
    box-shadow: 0 6px 16px rgba(30, 64, 175, 0.25);
}
.btn-filter.active { box-shadow: 0 4px 12px rgba(30, 64, 175, 0.3); }

.input-search {
    border-radius: 14px; border: 1px solid #e2e8f0; padding: 10px 16px;
    font-size: 0.9rem; font-weight: 500; background: rgba(255,255,255,0.7);
    backdrop-filter: blur(4px);
}
.input-search:focus { border-color: var(--accent-club); box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15); background: white; outline: none; }

/* TABLA */
.table-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(12px);
    border-radius: 24px; overflow: hidden;
    box-shadow: var(--card-shadow); border: 1px solid rgba(241, 245, 249, 0.9);
}
.table-card table { margin-bottom: 0; }
.table-card thead th {
    background: #f8fafc; font-weight: 700; font-size: 0.8rem; text-transform: uppercase;
    letter-spacing: 0.8px; color: #64748b; border-bottom: 2px solid #f1f5f9;
    padding: 16px 18px; white-space: nowrap;
}
.table-card thead th a { color: #64748b; text-decoration: none; display: flex; align-items: center; gap: 6px; }
.table-card thead th a:hover { color: var(--primary-club); }
.table-card thead th i { font-size: 0.7rem; opacity: 0.5; }
.table-card thead th i.active { opacity: 1; color: var(--primary-club); }
.table-card tbody td { padding: 14px 18px; vertical-align: middle; font-weight: 500; }
.table-card tbody tr { transition: var(--transition); }
.table-card tbody tr:hover { background: #f8fafc; transform: scale(1.005); box-shadow: 0 4px 12px rgba(0,0,0,0.02); }

/* AVATARES */
.avatar-circle { width: 46px; height: 46px; border-radius: 16px; object-fit: cover; border: 2px solid var(--accent-club); }
.avatar-placeholder {
    width: 46px; height: 46px; border-radius: 16px; background: linear-gradient(135deg, #1e40af, #1e3a8a);
    color: white; display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 1.1rem;
}

/* BADGES */
.badge-tipo { font-weight: 600; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; }
.badge-estado { font-weight: 600; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; }

/* ========== NUEVO DISEÑO: BOTÓN EDITAR ========== */
.btn-editar {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    color: white;
    border: none;
    font-weight: 700;
    font-size: 0.85rem;
    padding: 8px 22px;
    border-radius: 30px;
    transition: var(--transition);
    box-shadow: 0 6px 18px -6px rgba(59, 130, 246, 0.4);
    letter-spacing: 0.3px;
}
.btn-editar:hover {
    background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
    transform: translateY(-2px);
    box-shadow: 0 10px 24px -8px rgba(37, 99, 235, 0.5);
}

/* Botones de acción (baja, promover, reactivar) */
.btn-accion {
    border-radius: 30px; font-weight: 600; font-size: 0.8rem; padding: 6px 16px;
    transition: var(--transition); border: 1px solid #e2e8f0; background: white; color: #475569;
}
.btn-accion:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
.btn-outline-danger:hover { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
.btn-outline-success:hover { background: #dcfce7; color: #166534; border-color: #bbf7d0; }

/* ========== NUEVO DISEÑO: MODALES (EFECTO VIDRIO) ========== */
.modal-content {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(16px);
    border-radius: 32px;
    border: 1px solid rgba(255, 255, 255, 0.8);
    box-shadow: 0 25px 70px -12px rgba(15, 23, 42, 0.25);
}
.modal-header {
    background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
    color: white;
    border-radius: 32px 32px 0 0;
    padding: 24px 32px;
    border-bottom: none;
}
.modal-header .btn-close { filter: brightness(0) invert(1); opacity: 0.8; transition: var(--transition); }
.modal-header .btn-close:hover { opacity: 1; }
.modal-body { padding: 32px; }
.modal-footer { border-top: 1px solid rgba(0,0,0,0.05); padding: 24px 32px; }

/* Para los modales de Clases y Especialidades */
#modalClases .modal-header, #modalEspecialidades .modal-header {
    background: linear-gradient(135deg, #334155 0%, #1e293b 100%);
}
#modalEspecialidades .modal-header {
    background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
}

/* Botones dentro de los modales */
.modal-body .btn-primary {
    background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
    border: none;
    border-radius: 20px;
    font-weight: 600;
    padding: 10px 24px;
    transition: var(--transition);
}
.modal-body .btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(30, 64, 175, 0.3);
}
.modal-body .btn-outline-secondary, .modal-body .btn-outline-primary {
    border-radius: 20px;
    font-weight: 600;
    padding: 10px 24px;
    transition: var(--transition);
}
.modal-body .btn-outline-secondary:hover, .modal-body .btn-outline-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

/* Formularios dentro del modal */
.modal-body .form-control, .modal-body .form-select {
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    padding: 10px 16px;
    font-weight: 500;
    background: rgba(255,255,255,0.8);
}
.modal-body .form-control:focus, .modal-body .form-select:focus {
    border-color: var(--accent-club);
    box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.1);
    background: white;
}

/* Alertas */
.alert-promoted {
    border-radius: 20px; border-left: 6px solid #10b981; background: #f0fdf4;
    color: #065f46; font-weight: 600; padding: 16px 20px;
}

/* Responsive */
@media (max-width: 768px) {
    .admin-card { padding: 24px 20px; border-radius: 24px; }
    .admin-header h2 { font-size: 1.6rem; }
    .modal-content { border-radius: 24px; }
    .modal-header { border-radius: 24px 24px 0 0; padding: 20px 24px; }
    .modal-body { padding: 24px; }
}</style>
</head>
<body>

    <nav class="navbar navbar-admin">
        <div class="container d-flex justify-content-between align-items-center">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-arrow-left-circle me-2"></i> Volver al Panel
            </a>
            <span class="user-badge">
                <?= htmlspecialchars($_SESSION['nombre']) ?> · <?= ucfirst($_SESSION['rol']) ?>
            </span>
        </div>
    </nav>

    <div class="container">
        <div class="admin-card">

            <div class="admin-header">
                <h2><i class="bi bi-people-fill me-2" style="color: var(--accent-club);"></i>Administración de Miembros</h2>
                <p>Gestiona los integrantes del club, filtralos por estado y realiza acciones rápidas.</p>
            </div>

            <?php if (isset($_GET['promovido'])): ?>
                <div class="alert alert-promoted d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill fs-4"></i>
                    <div>¡Miembro promovido a Líder exitosamente!</div>
                </div>
            <?php endif; ?>

            <!-- Filtros -->
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="?estado=activos&sort=<?= $sort ?>&order=<?= $order ?>&buscar=<?= urlencode($buscar) ?>" class="btn-filter <?= $filtro_activo=='activos'?'active':'' ?>">
                    <i class="bi bi-check-circle me-1"></i> Activos
                </a>
                <a href="?estado=inactivos&sort=<?= $sort ?>&order=<?= $order ?>&buscar=<?= urlencode($buscar) ?>" class="btn-filter <?= $filtro_activo=='inactivos'?'active':'' ?>">
                    <i class="bi bi-dash-circle me-1"></i> Inactivos
                </a>
                <a href="?estado=todos&sort=<?= $sort ?>&order=<?= $order ?>&buscar=<?= urlencode($buscar) ?>" class="btn-filter <?= $filtro_activo=='todos'?'active':'' ?>">
                    <i class="bi bi-grid me-1"></i> Todos
                </a>
            </div>

            <!-- Buscador -->
            <form class="row g-2 mb-4">
                <input type="hidden" name="estado" value="<?= $filtro_activo ?>">
                <input type="hidden" name="sort" value="<?= $sort ?>">
                <input type="hidden" name="order" value="<?= $order ?>">
                <div class="col-md-5 col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0" style="border-radius: 12px 0 0 12px;"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="buscar" class="form-control input-search border-start-0" placeholder="Nombre o DNI" value="<?= htmlspecialchars($buscar) ?>">
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold" style="border-radius: 12px !important;">
                        <i class="bi bi-search me-1"></i> Buscar
                    </button>
                </div>
                <?php if (!empty($buscar)): ?>
                    <div class="col-auto">
                        <a href="?estado=<?= $filtro_activo ?>&sort=<?= $sort ?>&order=<?= $order ?>" class="btn btn-outline-secondary rounded-3 px-3 fw-semibold" style="border-radius: 12px !important;">
                            <i class="bi bi-x-lg"></i> Limpiar
                        </a>
                    </div>
                <?php endif; ?>
            </form>

            <!-- Tabla de miembros -->
            <div class="table-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nombre</th>
                                <th>DNI</th>
                                <th>Tipo</th>
                                <th>Unidad</th>
                                <th>Clases</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($m = $miembros->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if ($m['foto']): ?>
                                        <img src="<?= $m['foto'] ?>" alt="Foto" class="avatar-circle">
                                    <?php else: ?>
                                        <div class="avatar-placeholder">
                                            <?= strtoupper(substr($m['nombre_usuario'], 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong class="text-dark"><?= htmlspecialchars($m['nombre_usuario'] . ' ' . $m['apellido']) ?></strong></td>
                                <td class="text-secondary"><?= $m['dni'] ?></td>
                                <td>
                                    <?php if ($m['tipo'] === 'lider'): ?>
                                        <span class="badge-tipo bg-warning bg-opacity-10 text-warning">👤 Líder</span>
                                    <?php else: ?>
                                        <span class="badge-tipo bg-info bg-opacity-10 text-info">🧒 Conquistador</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $m['unidad'] ?? '<span class="text-muted">-</span>' ?></td>
                                <td>
                                    <?php if (!empty($m['clases_regular'])): ?>
                                        <?php foreach (explode(', ', $m['clases_regular']) as $cl): ?>
                                            <?= badge_clase($cl) ?>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($m['activo']): ?>
                                        <span class="badge-estado bg-success bg-opacity-10 text-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge-estado bg-secondary bg-opacity-10 text-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button class="btn btn-editar" onclick="editarMiembro(<?= $m['id'] ?>)">
                                            <i class="bi bi-pencil me-1"></i> Editar
                                        </button>
                                        <?php if ($m['activo']): ?>
                                            <a href="cambiar_estado.php?id=<?= $m['id'] ?>&accion=desactivar" class="btn btn-accion btn-outline-danger">
                                                <i class="bi bi-person-x"></i> Dar de baja
                                            </a>
                                            <?php if ($m['tipo'] == 'conquistador' && $m['tiene_guia'] == 1): ?>
                                                <a href="promover.php?id=<?= $m['id'] ?>" class="btn btn-accion btn-outline-success"
                                                   onclick="return confirm('¿Promover a Líder?')">
                                                    <i class="bi bi-arrow-up-circle"></i> Promover
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="cambiar_estado.php?id=<?= $m['id'] ?>&accion=activar" class="btn btn-accion btn-outline-success">
                                                <i class="bi bi-person-check"></i> Reactivar
                                            </a>
                                        <?php endif; ?>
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

    <!-- Modales (Editar, Clases, Especialidades) -->
    <div class="modal fade" id="modalEditarMiembro" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Editar Miembro</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="contenidoEditar"></div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="modalClases" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-secondary text-white">
                    <h5 class="modal-title"><i class="bi bi-book-fill me-2"></i>Clases</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="contenidoClases"></div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="modalEspecialidades" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-star-fill me-2"></i>Especialidades</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="contenidoEspecialidades"></div>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Inicializar referencias a modales
        const modalEditar = new bootstrap.Modal(document.getElementById('modalEditarMiembro'));
        const modalClases = new bootstrap.Modal(document.getElementById('modalClases'));
        const modalEspecialidades = new bootstrap.Modal(document.getElementById('modalEspecialidades'));

        // --- Delegación de eventos para todos los submits ---
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form.id === 'formEditarMiembro') {
                e.preventDefault();
                const formData = new FormData(form);
                fetch('actualizar_miembro.php', {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.text())
                .then(text => {
                    try {
                        const data = JSON.parse(text);
                        if (data.success) {
                            alert(data.message);
                            modalEditar.hide();
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    } catch {
                        console.error('Respuesta no JSON:', text);
                        alert('Error inesperado. Mira la consola (F12).');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Error de red.');
                });
            }
            else if (form.id === 'formClases') {
                e.preventDefault();
                const formData = new FormData(form);
                fetch('actualizar_clases.php', { method: 'POST', body: formData })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            modalClases.hide();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    });
            }
            else if (form.id === 'formEspecialidades') {
                e.preventDefault();
                const formData = new FormData(form);
                fetch('actualizar_especialidades.php', { method: 'POST', body: formData })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            modalEspecialidades.hide();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    });
            }
        });

        function editarMiembro(id) {
            document.getElementById('contenidoEditar').innerHTML = '<div class="text-center p-5"><div class="spinner-border"></div></div>';
            modalEditar.show();
            fetch('get_editar_miembro.php?id=' + id)
                .then(r => r.text())
                .then(html => {
                    document.getElementById('contenidoEditar').innerHTML = html;
                });
        }

        function abrirClases(id) {
            document.getElementById('contenidoClases').innerHTML = '<div class="text-center p-5"><div class="spinner-border"></div></div>';
            modalClases.show();
            fetch('get_clases_miembro.php?id=' + id)
                .then(r => r.text())
                .then(html => {
                    document.getElementById('contenidoClases').innerHTML = html;
                });
        }

        function abrirEspecialidades(id) {
            document.getElementById('contenidoEspecialidades').innerHTML = '<div class="text-center p-5"><div class="spinner-border"></div></div>';
            modalEspecialidades.show();
            fetch('get_especialidades_miembro.php?id=' + id)
                .then(r => r.text())
                .then(html => {
                    document.getElementById('contenidoEspecialidades').innerHTML = html;
                });
        }
    </script>
</body>
</html>