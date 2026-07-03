<?php
// Silenciar errores en pantalla para no romper el JSON
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');

try {
    require_once 'includes/config.php';
    require_once 'includes/auth.php';

    if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['rol'], ['admin','director','secretario'])) {
        echo json_encode(['success' => false, 'message' => 'Sesión expirada.']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['miembro_id'])) {
        echo json_encode(['success' => false, 'message' => 'Acceso no permitido.']);
        exit;
    }

    $miembro_id = intval($_POST['miembro_id']);

    // Obtener datos actuales del miembro (sin u.genero)
    $miembro_data = $conn->query("
        SELECT m.usuario_id, m.tipo, u.fecha_nacimiento AS fecha_anterior
        FROM miembros m
        JOIN usuarios u ON m.usuario_id = u.id
        WHERE m.id = $miembro_id
    ")->fetch_assoc();

    if (!$miembro_data) {
        echo json_encode(['success' => false, 'message' => 'Miembro no encontrado.']);
        exit;
    }

    $usuario_id = $miembro_data['usuario_id'];
    $tipo = $miembro_data['tipo'];

    // 1. Actualizar datos personales
    $campos = [
        'nombre' => $_POST['nombre'] ?? '',
        'apellido' => $_POST['apellido'] ?? '',
        'dni' => $_POST['dni'] ?? '',
        'celular' => $_POST['celular'] ?? '',
        'celular_emergencia' => $_POST['celular_emergencia'] ?? '',
        'fecha_nacimiento' => $_POST['fecha_nacimiento'] ?? '',
        'tipo_sangre' => $_POST['tipo_sangre'] ?? '',
        'alergias' => $_POST['alergias'] ?? '',
        'bautizado' => isset($_POST['bautizado']) ? 1 : 0
    ];

    $set = [];
    foreach ($campos as $campo => $valor) {
        $valor = $conn->real_escape_string($valor);
        $set[] = "$campo = '$valor'";
    }
    $conn->query("UPDATE usuarios SET " . implode(', ', $set) . " WHERE id = $usuario_id");

    $nueva_fecha = $_POST['fecha_nacimiento'];

    // 2. Recalcular clase y unidad para conquistadores si cambió la fecha
    if ($tipo == 'conquistador' && $nueva_fecha != $miembro_data['fecha_anterior']) {
        // Calcular edad oficial al 30 de junio actual
        $fecha_nac = new DateTime($nueva_fecha);
        $anio_actual = date('Y');
        $fecha_corte = new DateTime("$anio_actual-06-30");
        $edad_oficial = $fecha_corte->diff($fecha_nac)->y;

        // Actualizar clase
        $clase = $conn->query("SELECT id FROM clases_regulares WHERE edad_requerida = $edad_oficial")->fetch_assoc();
        $nueva_clase_id = $clase ? $clase['id'] : 'NULL';
        $conn->query("UPDATE miembros SET clase_actual_id = $nueva_clase_id WHERE id = $miembro_id");

        // Obtener género desde la unidad actual (si tiene)
        $genero = null;
        $unidad_actual = $conn->query("
            SELECT un.genero
            FROM miembro_unidad mu
            JOIN unidades un ON mu.unidad_id = un.id
            WHERE mu.miembro_id = $miembro_id
        ")->fetch_assoc();
        if ($unidad_actual) {
            $genero = $unidad_actual['genero'];
        }

        // Solo recalcular unidad si tenemos el género
        if ($genero) {
            $nueva_unidad = $conn->query("
                SELECT id FROM unidades
                WHERE genero = '$genero' AND edad_min <= $edad_oficial AND edad_max >= $edad_oficial
                LIMIT 1
            ")->fetch_assoc();

            $nueva_unidad_id = $nueva_unidad ? $nueva_unidad['id'] : null;

            if ($nueva_unidad_id) {
                $existe = $conn->query("SELECT id FROM miembro_unidad WHERE miembro_id = $miembro_id")->num_rows;
                if ($existe) {
                    $conn->query("UPDATE miembro_unidad SET unidad_id = $nueva_unidad_id WHERE miembro_id = $miembro_id");
                } else {
                    $conn->query("INSERT INTO miembro_unidad (miembro_id, unidad_id) VALUES ($miembro_id, $nueva_unidad_id)");
                }
            } else {
                // No se encontró unidad adecuada, eliminar asignación
                $conn->query("DELETE FROM miembro_unidad WHERE miembro_id = $miembro_id");
            }
        }
    } else {
        // Para líderes o si no cambió fecha, se permite cambiar unidad manualmente
        if (isset($_POST['unidad_id'])) {
            $unidad_id = intval($_POST['unidad_id']);
            if ($unidad_id > 0) {
                $existe = $conn->query("SELECT id FROM miembro_unidad WHERE miembro_id = $miembro_id")->num_rows;
                if ($existe) {
                    $conn->query("UPDATE miembro_unidad SET unidad_id = $unidad_id WHERE miembro_id = $miembro_id");
                } else {
                    $conn->query("INSERT INTO miembro_unidad (miembro_id, unidad_id) VALUES ($miembro_id, $unidad_id)");
                }
            } else {
                $conn->query("DELETE FROM miembro_unidad WHERE miembro_id = $miembro_id");
            }
        }
    }

    // 3. Para líderes: clase que lidera
    if ($tipo == 'lider' && isset($_POST['clase_lider_id'])) {
        $clase_lider_id = intval($_POST['clase_lider_id']);
        if ($clase_lider_id > 0) {
            $existe = $conn->query("SELECT id FROM lider_clase WHERE miembro_id = $miembro_id")->num_rows;
            if ($existe) {
                $conn->query("UPDATE lider_clase SET clase_regular_id = $clase_lider_id WHERE miembro_id = $miembro_id");
            } else {
                // Obtener unidad actual para el líder (puede ser null)
                $unidad_lider = $conn->query("SELECT unidad_id FROM miembro_unidad WHERE miembro_id = $miembro_id")->fetch_assoc();
                $unidad_id_lider = $unidad_lider ? $unidad_lider['unidad_id'] : 'NULL';
                $conn->query("INSERT INTO lider_clase (miembro_id, unidad_id, clase_regular_id) VALUES ($miembro_id, $unidad_id_lider, $clase_lider_id)");
            }
        } else {
            $conn->query("DELETE FROM lider_clase WHERE miembro_id = $miembro_id");
        }
    }

    // 4. Subir foto (sin cambios)
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $archivo = $_FILES['foto'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg','jpeg','png','gif','webp'];
        if (in_array($extension, $permitidas) && $archivo['size'] < 2097152) {
            $nombre_foto = 'miembro_' . $miembro_id . '_' . time() . '.' . $extension;
            $destino = 'assets/fotos/' . $nombre_foto;
            if (move_uploaded_file($archivo['tmp_name'], $destino)) {
                $anterior = $conn->query("SELECT foto FROM usuarios WHERE id = $usuario_id")->fetch_assoc()['foto'];
                if ($anterior && file_exists($anterior)) unlink($anterior);
                $conn->query("UPDATE usuarios SET foto = '$destino' WHERE id = $usuario_id");
            }
        }
    }

    echo json_encode(['success' => true, 'message' => 'Miembro actualizado correctamente.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error interno: ' . $e->getMessage()]);
}