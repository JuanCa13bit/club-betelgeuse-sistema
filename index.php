<?php
require_once 'includes/config.php';

// Obtener ganadores por año
$ganadores = $conn->query("
    SELECT g.anio, g.posicion, g.puntaje_total, u.nombre, u.apellido, un.nombre AS unidad
    FROM ganadores_anuales g
    JOIN miembros m ON g.miembro_id = m.id
    JOIN usuarios u ON m.usuario_id = u.id
    LEFT JOIN miembro_unidad mu ON m.id = mu.miembro_id
    LEFT JOIN unidades un ON mu.unidad_id = un.id
    ORDER BY g.anio DESC, g.posicion ASC
");

$por_anio = [];
while ($g = $ganadores->fetch_assoc()) {
    $por_anio[$g['anio']][] = $g;
}

// Top 10 del año actual
$top10 = $conn->query("
    SELECT u.nombre, u.apellido, un.nombre AS unidad, COUNT(le.id) AS total_especialidades
    FROM miembros m
    JOIN usuarios u ON m.usuario_id = u.id
    LEFT JOIN miembro_unidad mu ON m.id = mu.miembro_id
    LEFT JOIN unidades un ON mu.unidad_id = un.id
    LEFT JOIN logros_especialidad le ON m.id = le.miembro_id AND le.anio = YEAR(CURDATE())
    WHERE m.activo = 1 AND m.tipo = 'conquistador'
    GROUP BY m.id, u.nombre, u.apellido, un.nombre
    ORDER BY total_especialidades DESC
    LIMIT 10
");

$max_especialidades = 0;
$top10_data = [];
if ($top10 && $top10->num_rows > 0) {
    while ($row = $top10->fetch_assoc()) {
        $top10_data[] = $row;
        if ($row['total_especialidades'] > $max_especialidades) {
            $max_especialidades = $row['total_especialidades'];
        }
    }
}

// Datos de contacto (actualizados con tu información real)
$contacto = [
    'telefono'      => '+51 903 100 911',
    'telefono_puro' => '51903100911',  // solo dígitos para WhatsApp
    'email'         => 'clubbetelgeuse2017@gmail.com',
    'facebook'      => 'https://www.facebook.com/conquisbetelgeuse',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Club de Conquistadores Betelgeuse</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-blue: #0F2A60;
            --primary-light: #184194;
            --secondary-cyan: #148994;
            --accent-yellow: #FFD300;
            --accent-red: #D92211;
            --bg-light: #F7FAFC;
            --text-dark: #1A202C;
            --card-shadow: 0 12px 30px rgba(15, 42, 96, 0.04), 0 4px 12px rgba(0, 0, 0, 0.02);
            --transition-smooth: all 0.35s cubic-bezier(0.25, 1, 0.5, 1);
        }

        * { font-family: 'Montserrat', sans-serif; }
        html { scroll-behavior: smooth; }
        body { 
            background: var(--bg-light); 
            color: var(--text-dark); 
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        /* ========== NAVBAR ========== */
        .navbar-custom {
            background: rgba(15, 42, 90, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 14px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            transition: all 0.4s cubic-bezier(0.25, 1, 0.5, 1);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        .navbar-custom.scrolled {
            background: rgba(15, 42, 90, 0.98);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.25);
            padding: 10px 0;
        }
        .navbar-custom .navbar-brand {
            font-weight: 800;
            font-size: 1.3rem;
            color: #ffffff !important;
            letter-spacing: 0.5px;
            transition: var(--transition-smooth);
        }
        .navbar-custom .navbar-brand span {
            color: var(--accent-yellow);
        }
        .navbar-custom .nav-link {
            font-weight: 600;
            font-size: 0.95rem;
            color: rgba(255,255,255,0.8) !important;
            padding: 8px 16px !important;
            border-radius: 20px;
            transition: var(--transition-smooth);
            position: relative;
        }
        .navbar-custom .nav-link::after {
            content: '';
            position: absolute;
            bottom: 2px;
            left: 50%;
            transform: translateX(-50%) scale(0);
            width: 20px;
            height: 2px;
            background: var(--accent-yellow);
            border-radius: 10px;
            transition: transform 0.3s ease;
        }
        .navbar-custom .nav-link:hover::after {
            transform: translateX(-50%) scale(1);
        }
        .navbar-custom .nav-link:hover {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.08);
        }
        .btn-outline-warning {
            border-color: var(--accent-yellow);
            color: var(--accent-yellow);
            font-weight: 700;
            transition: var(--transition-smooth);
        }
        .btn-outline-warning:hover {
            background: var(--accent-yellow);
            color: #000 !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 211, 0, 0.3);
        }

        /* ========== HERO ========== */
        .hero {
            background: radial-gradient(ellipse at 80% 20%, rgba(20, 137, 148, 0.35) 0%, transparent 55%),
                        radial-gradient(ellipse at 20% 80%, rgba(255, 211, 0, 0.08) 0%, transparent 50%),
                        linear-gradient(135deg, #0B1F47 0%, #030A1A 100%);
            position: relative;
            padding: 200px 0 150px;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.02'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            animation: heroDrift 60s linear infinite;
            pointer-events: none;
        }
        @keyframes heroDrift {
            0% { transform: translate(0, 0); }
            100% { transform: translate(30px, 30px); }
        }
        .hero h1 {
            font-weight: 800;
            font-size: 4.2rem;
            color: #ffffff;
            letter-spacing: -1px;
            line-height: 1.1;
            text-shadow: 0 2px 30px rgba(0,0,0,0.3);
        }
        .hero .lead {
            color: rgba(255,255,255,0.7);
            font-size: 1.25rem;
            font-weight: 500;
            max-width: 600px;
            margin: 0 auto;
        }
        .hero .btn-cta {
            background: var(--accent-red);
            color: white;
            border: none;
            font-weight: 700;
            padding: 16px 44px;
            font-size: 1.05rem;
            letter-spacing: 0.5px;
            transition: var(--transition-smooth);
            box-shadow: 0 10px 30px rgba(217, 34, 17, 0.4);
            position: relative;
            overflow: hidden;
        }
        .hero .btn-cta::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 60%);
            opacity: 0;
            transition: opacity 0.3s;
        }
        .hero .btn-cta:hover::after { opacity: 1; }
        .hero .btn-cta:hover {
            background: #b81b0e;
            transform: translateY(-4px);
            box-shadow: 0 18px 35px rgba(217, 34, 17, 0.55);
        }
        .scroll-indicator {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            animation: bounce 2s infinite;
            color: rgba(255,255,255,0.6);
            font-size: 1.8rem;
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateX(-50%) translateY(0); }
            40% { transform: translateX(-50%) translateY(-15px); }
            60% { transform: translateX(-50%) translateY(-7px); }
        }

        /* ========== SECTION TITLES ========== */
        .section-title {
            font-weight: 800;
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 55px;
            color: var(--primary-blue);
            letter-spacing: -0.5px;
            position: relative;
        }
        .section-title::after {
            content: '';
            display: block;
            width: 60px;
            height: 5px;
            background: linear-gradient(90deg, var(--secondary-cyan), var(--accent-yellow));
            margin: 18px auto 0;
            border-radius: 10px;
        }
        .text-white.section-title::after {
            background: linear-gradient(90deg, var(--accent-yellow), #fff);
        }

        /* ========== HALL OF FAME ========== */
        .year-header { margin-bottom: 50px; }
        .year-badge {
            background: var(--primary-blue);
            color: #ffffff;
            padding: 14px 32px;
            border-radius: 40px;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 10px 25px rgba(15, 42, 96, 0.2);
            display: inline-block;
            letter-spacing: 0.5px;
        }
        
        .winner-card {
            background: white;
            border-radius: 28px;
            padding: 42px 30px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.25, 1, 0.5, 1);
            box-shadow: 0 15px 35px rgba(15, 42, 96, 0.05), 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid rgba(0,0,0,0.03);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .winner-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, transparent, rgba(0,0,0,0.05), transparent);
        }
        .winner-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 45px rgba(15, 42, 96, 0.12);
        }
        
        .winner-card.gold { 
            background: linear-gradient(180deg, #FFFEF5 0%, #FFFFFF 100%);
            border: 2px solid rgba(255, 211, 0, 0.4);
            box-shadow: 0 20px 40px rgba(255, 211, 0, 0.15);
        }
        .winner-card.gold::before {
            background: linear-gradient(90deg, transparent, var(--accent-yellow), transparent);
            height: 6px;
        }
        .winner-card.silver { 
            background: linear-gradient(180deg, #F8FAFC 0%, #FFFFFF 100%);
            border: 2px solid rgba(203, 213, 225, 0.5);
        }
        .winner-card.bronze { 
            background: linear-gradient(180deg, #FFF9F5 0%, #FFFFFF 100%);
            border: 2px solid rgba(237, 137, 54, 0.3);
        }
        .winner-card.gold:hover {
            box-shadow: 0 30px 50px rgba(255, 211, 0, 0.25);
        }
        
        .medal-icon {
            font-size: 4.5rem;
            line-height: 1;
            margin-bottom: 20px;
            filter: drop-shadow(0 8px 12px rgba(0,0,0,0.1));
            transition: transform 0.3s ease;
        }
        .winner-card:hover .medal-icon {
            transform: scale(1.1) rotate(-5deg);
        }
        .winner-name {
            font-weight: 700;
            font-size: 1.4rem;
            color: var(--primary-blue);
            margin-bottom: 8px;
        }
        .winner-unit {
            color: #718096;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        .winner-score {
            align-self: center;
            background: #EDF2F7;
            color: var(--primary-blue);
            padding: 10px 24px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.95rem;
            transition: var(--transition-smooth);
            letter-spacing: 0.3px;
        }
        .winner-card.gold .winner-score {
            background: var(--accent-yellow);
            color: #000;
            box-shadow: 0 6px 15px rgba(255, 211, 0, 0.3);
        }

        /* ========== TOP 10 ========== */
        .top-table-card {
            background: white;
            border-radius: 28px;
            box-shadow: 0 15px 35px rgba(15, 42, 96, 0.05);
            border: 1px solid rgba(0,0,0,0.02);
            overflow: hidden;
            padding: 5px;
        }
        .table-custom th {
            background: #FFFFFF;
            color: #718096;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 22px 24px;
            border-bottom: 2px solid #F1F5F9;
        }
        .table-custom td {
            padding: 18px 24px;
            vertical-align: middle;
            color: var(--text-dark);
            border-bottom: 1px solid #F1F5F9;
            transition: background 0.2s ease;
        }
        .table-custom tbody tr:hover td {
            background-color: #F8FAFC;
        }
        .table-custom tr:last-child td { border-bottom: none; }
        
        .rank-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 0.95rem;
            background: #EDF2F7;
            color: #4A5568;
            transition: var(--transition-smooth);
        }
        .rank-1 { background: #FFF9E6; color: #D69E2E; font-size: 1.1rem; box-shadow: 0 4px 12px rgba(214, 158, 46, 0.2); }
        .rank-2 { background: #E2E8F0; color: #4A5568; }
        .rank-3 { background: #FFFAF0; color: #DD6B20; }

        .avatar-placeholder {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: linear-gradient(135deg, rgba(20, 137, 148, 0.12), rgba(15, 42, 96, 0.08));
            color: var(--secondary-cyan);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .progress-bar-custom {
            height: 6px;
            border-radius: 10px;
            background: #EDF2F7;
            overflow: hidden;
            margin-top: 5px;
        }
        .progress-fill {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(90deg, var(--secondary-cyan), #1AA5B0);
            transition: width 1s cubic-bezier(0.25, 1, 0.5, 1);
        }

        /* ========== NOSOTROS ========== */
        .nosotros-section {
            background: linear-gradient(160deg, #0B1F47 0%, #020813 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }
        .nosotros-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 30% 70%, rgba(20, 137, 148, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }
        .nosotros-section .icon-box {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 28px;
            padding: 50px 35px;
            transition: all 0.4s cubic-bezier(0.25, 1, 0.5, 1);
            height: 100%;
            position: relative;
            z-index: 1;
            backdrop-filter: blur(5px);
        }
        .nosotros-section .icon-box:hover {
            transform: translateY(-8px);
            background: rgba(255, 255, 255, 0.07);
            border-color: rgba(255, 255, 255, 0.2);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .nosotros-section .icon-circle {
            width: 80px;
            height: 80px;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 2.2rem;
            transition: transform 0.3s ease;
            box-shadow: 0 12px 28px rgba(0,0,0,0.25);
        }
        .nosotros-section .icon-box:hover .icon-circle {
            transform: scale(1.08) rotate(3deg);
        }

        /* ========== GALERIA ========== */
        .carousel-item img {
            height: 450px;
            object-fit: cover;
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        .carousel {
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(15, 42, 96, 0.1);
        }
        .carousel-control-prev-icon,
        .carousel-control-next-icon {
            background-color: var(--primary-blue);
            border-radius: 50%;
            padding: 20px;
        }

        /* ========== CONTACTO ========== */
        .contact-card {
            background: white;
            border-radius: 28px;
            padding: 45px;
            box-shadow: var(--card-shadow);
            text-align: center;
            transition: var(--transition-smooth);
            height: 100%;
        }
        .contact-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 45px rgba(15, 42, 96, 0.12);
        }
        .contact-icon {
            font-size: 2.5rem;
            color: var(--secondary-cyan);
            margin-bottom: 20px;
        }
        .social-links a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border-radius: 16px;
            background: #F1F5F9;
            color: var(--primary-blue);
            font-size: 1.4rem;
            margin: 0 8px;
            transition: var(--transition-smooth);
        }
        .social-links a:hover {
            background: var(--primary-blue);
            color: white;
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(15, 42, 96, 0.3);
        }

        /* ========== FOOTER ========== */
        .footer {
            background: #030914;
            color: #718096;
            padding: 45px 0;
            font-size: 0.95rem;
            border-top: 1px solid rgba(255,255,255,0.04);
        }

        /* ========== RESPONSIVE ========== */
        @media (min-width: 768px) {
            .winner-card.gold {
                transform: scale(1.06);
                z-index: 2;
            }
            .winner-card.gold:hover {
                transform: scale(1.09) translateY(-6px);
            }
        }
        @media (max-width: 768px) {
            .hero { padding: 160px 0 100px; }
            .hero h1 { font-size: 2.6rem; }
            .section-title { font-size: 2rem; }
            .podium-row { 
                display: flex; 
                flex-direction: column !important; 
                gap: 1.5rem; 
            }
            .podium-order-1 { order: 1 !important; }
            .podium-order-2 { order: 2 !important; }
            .podium-order-3 { order: 3 !important; }
            .winner-card.gold { transform: none; }
            .winner-card.gold:hover { transform: translateY(-8px); }
            .carousel-item img {
                height: 280px;
            }
            .contact-card {
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom fixed-top" id="mainNav">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <img src="assets/img/logo.png" alt="Logo Betelgeuse" style="height: 40px; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));">
                <span>CLUB <span>BETELGEUSE</span></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item"><a class="nav-link" href="#ganadores"><i class="bi bi-trophy-fill me-1"></i> Hall de la Fama</a></li>
                    <li class="nav-item"><a class="nav-link" href="#top10"><i class="bi bi-bar-chart-fill me-1"></i> Top 10</a></li>
                    <li class="nav-item"><a class="nav-link" href="#galeria"><i class="bi bi-images me-1"></i> Galería</a></li>
                    <li class="nav-item"><a class="nav-link" href="#nosotros"><i class="bi bi-info-circle-fill me-1"></i> Nosotros</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contacto"><i class="bi bi-telephone-fill me-1"></i> Contacto</a></li>
                </ul>
                <a href="login.php" class="btn btn-outline-warning ms-lg-4 rounded-pill px-4 fw-bold shadow-sm py-2">
                    <i class="bi bi-lock-fill me-1"></i> Acceso
                </a>
            </div>
        </div>
    </nav>

    <section class="hero text-center d-flex align-items-center">
        <div class="container position-relative" data-aos="fade-up" data-aos-duration="1000">
            <img src="assets/img/logo.png" alt="Logo Club Betelgeuse" style="height: 150px; margin-bottom: 25px; filter: drop-shadow(0 15px 30px rgba(0,0,0,0.5)); background: transparent;" data-aos="zoom-in" data-aos-delay="200">
            <h1 class="mb-2" data-aos="fade-up" data-aos-delay="400">Club de Conquistadores</h1>
            <h2 class="display-3 mb-4" style="color: var(--accent-yellow); font-weight: 800; letter-spacing: 1px;" data-aos="fade-up" data-aos-delay="500">BETELGEUSE</h2>
            <p class="lead mb-5" data-aos="fade-up" data-aos-delay="600">Formando líderes para el servicio de Dios y la comunidad</p>
            <a href="#ganadores" class="btn btn-cta rounded-pill" data-aos="fade-up" data-aos-delay="700">
                <i class="bi bi-trophy-fill me-2"></i> Explorar Ganadores
            </a>
        </div>
        <div class="scroll-indicator">
            <i class="bi bi-chevron-compact-down"></i>
        </div>
    </section>

    <section id="ganadores" class="py-5">
        <div class="container py-5">
            <h2 class="section-title" data-aos="fade-up">🏆 Salón de la Fama</h2>
            
            <?php if (!empty($por_anio)): ?>
                <?php foreach ($por_anio as $anio => $ganadores_anio): ?>
                    
                    <div class="text-center year-header" data-aos="fade-up">
                        <span class="year-badge"><i class="bi bi-calendar3 me-2"></i>Edición <?= $anio ?></span>
                    </div>

                    <?php 
                    $podio = [1 => null, 2 => null, 3 => null];
                    foreach ($ganadores_anio as $g) {
                        if (in_array($g['posicion'], [1, 2, 3])) {
                            $podio[$g['posicion']] = $g;
                        }
                    }
                    ?>

                    <div class="row g-4 justify-content-center align-items-center podium-row mb-5">
                        <?php if ($podio[2]): $g = $podio[2]; ?>
                        <div class="col-md-4 podium-order-2" data-aos="fade-right" data-aos-delay="100">
                            <div class="winner-card silver">
                                <div class="medal-icon">🥈</div>
                                <div class="winner-name"><?= htmlspecialchars($g['nombre'] . ' ' . $g['apellido']) ?></div>
                                <div class="winner-unit"><i class="bi bi-shield-fill text-secondary me-1"></i><?= htmlspecialchars($g['unidad'] ?? 'Sin unidad') ?></div>
                                <span class="winner-score"><?= number_format($g['puntaje_total'], 1) ?> pts</span>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($podio[1]): $g = $podio[1]; ?>
                        <div class="col-md-4 podium-order-1" data-aos="fade-up" data-aos-delay="200">
                            <div class="winner-card gold py-5">
                                <div class="medal-icon">🥇</div>
                                <div class="winner-name fs-3"><?= htmlspecialchars($g['nombre'] . ' ' . $g['apellido']) ?></div>
                                <div class="winner-unit"><i class="bi bi-shield-fill text-warning me-1"></i><?= htmlspecialchars($g['unidad'] ?? 'Sin unidad') ?></div>
                                <span class="winner-score"><?= number_format($g['puntaje_total'], 1) ?> pts</span>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($podio[3]): $g = $podio[3]; ?>
                        <div class="col-md-4 podium-order-3" data-aos="fade-left" data-aos-delay="300">
                            <div class="winner-card bronze">
                                <div class="medal-icon">🥉</div>
                                <div class="winner-name"><?= htmlspecialchars($g['nombre'] . ' ' . $g['apellido']) ?></div>
                                <div class="winner-unit"><i class="bi bi-shield-fill me-1" style="color:#ED8936"></i><?= htmlspecialchars($g['unidad'] ?? 'Sin unidad') ?></div>
                                <span class="winner-score"><?= number_format($g['puntaje_total'], 1) ?> pts</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5 bg-white rounded-4 shadow-sm mx-auto" style="max-width: 500px;" data-aos="fade-up">
                    <i class="bi bi-trophy text-body-tertiary" style="font-size: 4rem;"></i>
                    <h5 class="mt-3 fw-bold text-secondary">Aún no hay ganadores registrados</h5>
                    <p class="text-muted small px-4">¡Pronto conoceremos a los conquistadores más destacados de este año!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section id="top10" class="py-5 bg-white">
        <div class="container py-5">
            <h2 class="section-title" data-aos="fade-up">📊 Top 10 — Especialidades <?= date('Y') ?></h2>
            
            <?php if (!empty($top10_data)): ?>
                <div class="row">
                    <div class="col-lg-9 mx-auto" data-aos="fade-up" data-aos-delay="200">
                        <div class="top-table-card table-responsive">
                            <table class="table table-custom align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 100px;" class="text-center">Puesto</th>
                                        <th>Conquistador</th>
                                        <th>Unidad</th>
                                        <th class="text-end" style="width: 200px;">Especialidades</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $pos = 1; foreach ($top10_data as $t): 
                                        $porcentaje = $max_especialidades > 0 ? ($t['total_especialidades'] / $max_especialidades) * 100 : 0;
                                    ?>
                                        <tr>
                                            <td class="text-center">
                                                <span class="rank-badge <?= $pos <= 3 ? 'rank-'.$pos : '' ?>">
                                                    <?= $pos ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="avatar-placeholder">
                                                        <?= mb_substr($t['nombre'], 0, 1) . mb_substr($t['apellido'], 0, 1) ?>
                                                    </div>
                                                    <span class="fw-bold text-dark" style="font-size:0.95rem;"><?= htmlspecialchars($t['nombre'] . ' ' . $t['apellido']) ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-secondary rounded-pill px-3 py-2 fw-semibold border">
                                                    <i class="bi bi-tag-fill me-1 text-muted"></i><?= htmlspecialchars($t['unidad'] ?? 'Sin unidad') ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex align-items-center justify-content-end gap-2">
                                                    <span class="fw-bold" style="color: var(--secondary-cyan); font-size: 1.05rem;">
                                                        <i class="bi bi-patch-check-fill me-1"></i><?= $t['total_especialidades'] ?>
                                                    </span>
                                                </div>
                                                <div class="progress-bar-custom" style="width: 100%;">
                                                    <div class="progress-fill" style="width: <?= $porcentaje ?>%;"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php $pos++; endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-5" data-aos="fade-up">
                    <i class="bi bi-bar-chart text-body-tertiary" style="font-size: 4rem;"></i>
                    <h5 class="mt-3 text-muted fw-bold">Sin actividad registrada en <?= date('Y') ?></h5>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ========== GALERÍA DE ACTIVIDADES ========== -->
    <section id="galeria" class="py-5 bg-light">
        <div class="container py-5">
            <h2 class="section-title" data-aos="fade-up">📸 Galería de Actividades</h2>
            <div class="row justify-content-center">
                <div class="col-lg-10" data-aos="fade-up" data-aos-delay="200">
                    <div id="carouselActividades" class="carousel slide carousel-fade" data-bs-ride="carousel">
                        <div class="carousel-indicators">
                            <button type="button" data-bs-target="#carouselActividades" data-bs-slide-to="0" class="active"></button>
                            <button type="button" data-bs-target="#carouselActividades" data-bs-slide-to="1"></button>
                            <button type="button" data-bs-target="#carouselActividades" data-bs-slide-to="2"></button>
                            <button type="button" data-bs-target="#carouselActividades" data-bs-slide-to="3"></button>
                            <button type="button" data-bs-target="#carouselActividades" data-bs-slide-to="4"></button>
                        </div>
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <img src="assets/img/actividades/campamento.jpg" class="d-block w-100" alt="Campamento">
                                <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-pill px-4 py-2">
                                    <h5 class="fw-bold">Campamento</h5>
                                    <p>Convivencia y aventura al aire libre.</p>
                                </div>
                            </div>
                            <div class="carousel-item">
                                <img src="assets/img/actividades/bautizo.jpg" class="d-block w-100" alt="Bautizo">
                                <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-pill px-4 py-2">
                                    <h5 class="fw-bold">Bautizo</h5>
                                    <p>Un paso espiritual importante para nuestros conquistadores.</p>
                                </div>
                            </div>
                            <div class="carousel-item">
                                <img src="assets/img/actividades/conscurso2025.jpg" class="d-block w-100" alt="Concurso 2025">
                                <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-pill px-4 py-2">
                                    <h5 class="fw-bold">Concurso 2025</h5>
                                    <p>Demostrando talentos y trabajo en equipo.</p>
                                </div>
                            </div>
                            <div class="carousel-item">
                                <img src="assets/img/actividades/clausura2025.jpg" class="d-block w-100" alt="Clausura 2025">
                                <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-pill px-4 py-2">
                                    <h5 class="fw-bold">Clausura 2025</h5>
                                    <p>Fin de un ciclo lleno de aprendizajes.</p>
                                </div>
                            </div>
                            <div class="carousel-item">
                                <img src="assets/img/actividades/especialidad.jpg" class="d-block w-100" alt="Especialidad">
                                <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-pill px-4 py-2">
                                    <h5 class="fw-bold">Especialidad</h5>
                                    <p>Desarrollando nuevas habilidades.</p>
                                </div>
                            </div>
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#carouselActividades" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Anterior</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#carouselActividades" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Siguiente</span>
                        </button>
                    </div>
                    <p class="text-muted text-center mt-3 fst-italic">Síguenos en Facebook para ver más momentos especiales.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ========== NOSOTROS ========== -->
    <section id="nosotros" class="py-5 nosotros-section">
        <div class="container py-5 text-center">
            <h2 class="section-title text-white" data-aos="fade-up">ℹ️ Nuestro Enfoque</h2>
            <div class="row g-4 mt-2">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="icon-box">
                        <div class="icon-circle" style="background: rgba(255, 211, 0, 0.15); color: var(--accent-yellow);">
                            <i class="bi bi-heart-fill"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Servicio</h4>
                        <p class="opacity-75 small lh-lg">Comprometidos firmemente con Dios y nuestra comunidad mediante iniciativas de soporte y asistencia desinteresada.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="icon-box">
                        <div class="icon-circle" style="background: rgba(217, 34, 17, 0.15); color: var(--accent-red);">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Compañerismo</h4>
                        <p class="opacity-75 small lh-lg">Fomentando lazos fraternales saludables, el trabajo colectivo y la empatía en cada una de nuestras actividades.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="icon-box">
                        <div class="icon-circle" style="background: rgba(20, 137, 148, 0.15); color: var(--secondary-cyan);">
                            <i class="bi bi-book-fill"></i>
                        </div>
                        <h4 class="fw-bold mb-3">Aprendizaje</h4>
                        <p class="opacity-75 small lh-lg">Desarrollando talentos prácticos, obtención de nuevas especialidades científicas, técnicas y de liderazgo integral.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ========== CONTACTO ========== -->
    <section id="contacto" class="py-5 bg-light">
        <div class="container py-5">
            <h2 class="section-title" data-aos="fade-up">📞 Contacto & Redes Sociales</h2>
            <div class="row g-4 justify-content-center">
                <div class="col-md-5" data-aos="fade-right" data-aos-delay="100">
                    <div class="contact-card">
                        <div class="contact-icon"><i class="bi bi-telephone-fill"></i></div>
                        <h4 class="fw-bold mb-3">Llámanos</h4>
                        <p class="fs-5 text-dark mb-1"><?= htmlspecialchars($contacto['telefono']) ?></p>
                        <p class="text-muted small">Lunes a Viernes 9am - 6pm</p>
                        <hr>
                        <div class="contact-icon mt-4"><i class="bi bi-envelope-fill"></i></div>
                        <h4 class="fw-bold mb-3">Correo Electrónico</h4>
                        <p class="fs-6 text-dark"><?= htmlspecialchars($contacto['email']) ?></p>
                    </div>
                </div>
                <div class="col-md-5" data-aos="fade-left" data-aos-delay="200">
                    <div class="contact-card">
                        <div class="contact-icon"><i class="bi bi-share-fill"></i></div>
                        <h4 class="fw-bold mb-4">Síguenos</h4>
                        <p class="text-muted small mb-4">Entérate de nuestras actividades y eventos en tiempo real.</p>
                        <div class="social-links d-flex justify-content-center flex-wrap gap-3">
                            <a href="<?= $contacto['facebook'] ?>" target="_blank" title="Facebook"><i class="bi bi-facebook"></i></a>
                            <!-- Puedes agregar más redes cuando las tengas -->
                        </div>
                        <hr class="my-4">
                        <p class="small text-muted mb-0">¡También puedes escribirnos por WhatsApp!</p>
                        <a href="https://wa.me/<?= $contacto['telefono_puro'] ?>" target="_blank" class="btn btn-success rounded-pill mt-2 px-4">
                            <i class="bi bi-whatsapp me-2"></i> Enviar mensaje
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer text-center">
        <div class="container">
            <p class="mb-2">© <?= date('Y') ?> Club de Conquistadores <strong style="color: var(--accent-yellow);">Betelgeuse</strong></p>
            <span class="opacity-50 small">Desarrollado para el crecimiento y liderazgo juvenil de manera íntegra</span>
        </div>
    </footer>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({
            once: true,
            offset: 50,
            duration: 800,
            easing: 'ease-out-cubic'
        });

        window.addEventListener('scroll', function() {
            const nav = document.getElementById('mainNav');
            if (window.scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>