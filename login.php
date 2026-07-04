<?php
require_once 'includes/config.php';

// Pista para recuperación de contraseña
$pista_admin = 'Snow Betelgeuse 2017';

// Verificar bloqueo por intentos fallidos
if (isset($_SESSION['login_bloqueo']) && $_SESSION['login_bloqueo'] > time()) {
    $minutos_restantes = ceil(($_SESSION['login_bloqueo'] - time()) / 60);
    $error = "Demasiados intentos fallidos. Intenta de nuevo en $minutos_restantes minutos.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, nombre, password_hash, rol FROM usuarios WHERE email = ? AND rol IN ('admin','director','secretario','tesorero')");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password_hash'])) {
            // Regenerar ID de sesión para prevenir session fixation
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $row['id'];
            $_SESSION['nombre'] = $row['nombre'];
            $_SESSION['rol'] = $row['rol'];
            unset($_SESSION['intentos_fallidos']);
            header("Location: dashboard.php");
            exit;
        }
    }

    // Contabilizar intento fallido
    $_SESSION['intentos_fallidos'] = ($_SESSION['intentos_fallidos'] ?? 0) + 1;

    if ($_SESSION['intentos_fallidos'] >= 5) {
        $_SESSION['login_bloqueo'] = time() + (15 * 60); // 15 minutos
        $error = "Demasiados intentos fallidos. Has sido bloqueado por 15 minutos.";
    } else {
        $intentos_restantes = 5 - $_SESSION['intentos_fallidos'];
        $error = "Credenciales incorrectas. Te quedan $intentos_restantes intentos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · Club Betelgeuse</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #133579;
            --accent-yellow: #FFD300;
        }
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body {
            background: linear-gradient(135deg, var(--primary-blue) 0%, #0d2353 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: white;
            border-radius: 24px;
            padding: 40px 35px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 420px;
        }
        .login-card .logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .login-card .logo img { height: 70px; }
        .login-card h3 {
            font-weight: 800;
            color: var(--primary-blue);
            text-align: center;
            margin-bottom: 8px;
        }
        .login-card p {
            color: #64748b;
            text-align: center;
            font-size: 0.9rem;
            margin-bottom: 25px;
        }
        .form-control {
            border-radius: 12px;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            font-weight: 500;
        }
        .form-control:focus {
            border-color: var(--accent-yellow);
            box-shadow: 0 0 0 3px rgba(255, 211, 0, 0.15);
        }
        .input-group .form-control {
            border-radius: 12px 0 0 12px;
        }
        .input-group-text {
            border-radius: 0 12px 12px 0;
            border: 1px solid #e2e8f0;
            border-left: none;
        }
        .btn-login {
            background: linear-gradient(135deg, var(--primary-blue) 0%, #1e40af 100%);
            color: white;
            border: none;
            font-weight: 700;
            padding: 12px;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(19, 53, 121, 0.3);
        }
        .alert {
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .btn-pista {
            color: #94a3b8;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            border: none;
            background: none;
            padding: 0;
        }
        .btn-pista:hover {
            color: var(--primary-blue);
        }
        .pista-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            margin-top: 10px;
            font-size: 0.85rem;
            color: #475569;
            display: none;
        }
        .pista-box.show {
            display: block;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo">
            <img src="assets/img/logo.png" alt="Club Betelgeuse">
        </div>
        <h3>Club Betelgeuse</h3>
        <p>Panel de Administración</p>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Contraseña</label>
                <div class="input-group">
                    <input type="password" name="password" class="form-control" id="password" required>
                    <span class="input-group-text bg-white" onclick="togglePassword()" style="cursor: pointer;">
                        <i class="bi bi-eye-fill" id="ojoIcono"></i>
                    </span>
                </div>
            </div>
            <button type="submit" class="btn btn-login w-100 mb-3">
                <i class="bi bi-shield-lock-fill me-2"></i> Ingresar
            </button>
            <div class="text-center">
                <button type="button" class="btn-pista" onclick="mostrarPista()">
                    <i class="bi bi-question-circle"></i> ¿Olvidaste tu contraseña?
                </button>
                <div class="pista-box" id="pistaBox">
                    <i class="bi bi-lightbulb-fill text-warning me-1"></i>
                    <strong>Pista:</strong> <?= $pista_admin ?>
                </div>
            </div>
        </form>
        <div class="text-center mt-3">
            <a href="index.php" class="text-muted small">← Volver al inicio</a>
        </div>
    </div>

    <script>
    function togglePassword() {
        const pass = document.getElementById('password');
        const icon = document.getElementById('ojoIcono');
        if (pass.type === 'password') {
            pass.type = 'text';
            icon.className = 'bi bi-eye-slash-fill';
        } else {
            pass.type = 'password';
            icon.className = 'bi bi-eye-fill';
        }
    }

    function mostrarPista() {
        const box = document.getElementById('pistaBox');
        box.classList.toggle('show');
    }
    </script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>