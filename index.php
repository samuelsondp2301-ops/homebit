<?php
session_start();
require_once __DIR__ . '/config/db.php';

$user = $_SESSION['user'] ?? null;

$stmtProps = $pdo->query("
    SELECT i.id_inmueble, i.titulo, i.descripcion, i.tipo_inmueble AS tipo, i.precio, i.direccion, i.ciudad, i.estado,
           COALESCE((SELECT f.url FROM fotografia f WHERE f.id_inmueble = i.id_inmueble ORDER BY f.orden ASC LIMIT 1), 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=80') AS foto
    FROM inmueble i
    ORDER BY i.id_inmueble DESC
");
$allProperties = $stmtProps->fetchAll();

$publishedProperties = array_filter($allProperties, function ($p) {
    return $p['estado'] !== 'Borrador';
});

$ciudades = array_unique(array_map(function ($p) {
    return $p['ciudad'];
}, $publishedProperties));
sort($ciudades);

$clientVisits = [];
$clientProcesses = [];
$clientInquiries = [];

if ($user && $user['rol'] === 'Cliente') {
    $stmtV = $pdo->prepare("
      SELECT v.id_visita, DATE(v.fecha_visita) AS fecha, TIME_FORMAT(v.fecha_visita, '%H:%i') AS hora, v.estado, v.observaciones AS notas,
               i.titulo AS titulo_inmueble, i.ciudad
        FROM visita v
        JOIN inmueble i ON v.id_inmueble = i.id_inmueble
        WHERE v.id_usuario = ?
        ORDER BY v.id_visita DESC
    ");
    $stmtV->execute([$user['id']]);
    $clientVisits = $stmtV->fetchAll();

    $stmtP = $pdo->prepare("
        SELECT e.id_proceso, e.tipo_proceso, e.estado, e.fecha_inicio AS created_at,
               i.titulo AS titulo_inmueble, i.ciudad, i.precio
        FROM expediente e
       JOIN usuario_expediente ue ON e.id_proceso = ue.idproceso
JOIN inmueble i ON e.id_inmueble = i.id_inmueble
WHERE ue.idusuario = ?
        ORDER BY e.id_proceso DESC
    ");
    $stmtP->execute([$user['id']]);
    $clientProcesses = $stmtP->fetchAll();
}

$adminVisits = [];
$adminProcesses = [];
$adminInquiries = [];

if ($user && $user['rol'] === 'Administrador') {
    $adminVisits = $pdo->query("
       SELECT v.id_visita, DATE(v.fecha_visita) AS fecha, TIME_FORMAT(v.fecha_visita, '%H:%i') AS hora, v.estado, v.observaciones AS notas,
               i.titulo AS titulo_inmueble, i.ciudad, CONCAT(u.nombre, ' ', u.apellido) AS cliente_nombre, u.correo AS cliente_email
        FROM visita v
        JOIN inmueble i ON v.id_inmueble = i.id_inmueble
        JOIN usuario u ON v.id_usuario = u.id_usuario
        ORDER BY v.id_visita DESC
    ")->fetchAll();

    $adminProcesses = $pdo->query("
        SELECT e.id_proceso, e.tipo_proceso, e.estado, e.fecha_inicio AS created_at,
               i.titulo AS titulo_inmueble, i.ciudad, i.precio, CONCAT(u.nombre, ' ', u.apellido) AS cliente_nombre, u.correo AS cliente_email
        FROM expediente e
        JOIN inmueble i ON e.id_inmueble = i.id_inmueble
       JOIN usuario_expediente ue ON e.id_proceso = ue.idproceso
JOIN usuario u ON ue.idusuario = u.id_usuario
        ORDER BY e.id_proceso DESC
    ")->fetchAll();
}

function formatCOP($num) {
    return '$' . number_format((float)$num, 0, ',', '.') . ' COP';
}
?>
<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homebit | Gestión Inmobiliaria &amp; Arquitectura Residencial</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'hb-white': '#FFFFFF',
                        'hb-surface': '#F8FAFC',
                        'hb-sky-soft': '#E0F2FE',
                        'hb-sky-border': '#BAE6FD',
                        'hb-sky-accent': '#38BDF8',
                        'hb-navy': '#0A192F',
                        'hb-navy-light': '#0F294A',
                        'hb-primary': '#1D4ED8',
                        'hb-primary-dark': '#1E40AF',
                        'hb-turquoise': '#06B6D4',
                        'hb-turquoise-dark': '#0891B2'
                    },
                    fontFamily: {
                        serif: ['"Playfair Display"', 'Georgia', 'serif'],
                        sans: ['"Plus Jakarta Sans"', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="bg-hb-white text-hb-navy font-sans antialiased">

    <div id="toast-container" class="fixed bottom-24 right-4 sm:right-6 z-[90] flex flex-col gap-3 pointer-events-none max-w-sm w-full"></div>

    <header class="fixed top-0 left-0 right-0 z-40 bg-hb-white/95 backdrop-blur-md border-b border-hb-sky-border/80 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20 gap-3">
                <a href="#inicio" class="flex items-center gap-3 shrink-0">
                    <span class="hb-logo-frame w-11 h-11 rounded-xl flex items-center justify-center">
                        <svg class="w-8 h-8" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M24 10L34 7V33H24V10Z" fill="#38BDF8"/>
                            <path d="M7 26L19 16.5L31 26V35.5H7V26Z" fill="#0A192F" stroke="#FFFFFF" stroke-width="2.2"/>
                            <path d="M5 34.5C12 42 29 42.5 43 29" stroke="#06B6D4" stroke-width="2.6" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <div class="flex flex-col text-left">
                        <span class="font-serif text-xl sm:text-2xl tracking-wider font-bold text-hb-navy leading-none">HOMEBIT</span>
                        <span class="text-[10px] tracking-[0.22em] uppercase text-hb-primary font-semibold mt-1">Real Estate</span>
                    </div>
                </a>

                <nav class="hidden lg:flex items-center space-x-7">
                    <a href="#propiedades" class="text-sm font-medium text-hb-navy hover:text-hb-primary">Portafolio</a>
                    <a href="#nosotros" class="text-sm font-medium text-hb-navy hover:text-hb-primary">Nosotros</a>
                    <a href="#estilos-de-vida" class="text-sm font-medium text-hb-navy hover:text-hb-primary">Colecciones</a>
                    <a href="#contacto" class="text-sm font-medium text-hb-navy hover:text-hb-primary">Contacto</a>
                </nav>

                <div class="flex items-center gap-2.5">
                    <?php if (!$user): ?>
                        <button type="button" onclick="openAuthModal('Cliente', 'register')" class="hidden md:inline-flex items-center gap-1.5 border border-hb-sky-border hover:border-hb-primary bg-hb-white text-hb-navy text-xs font-semibold px-3.5 py-2.5 rounded-full">
                            <i data-lucide="user-plus" class="w-3.5 h-3.5 text-hb-primary"></i>
                            <span>Crear Cuenta</span>
                        </button>
                        <div class="relative">
                            <button type="button" onclick="toggleLoginDropdown(event)" class="inline-flex items-center gap-2 border border-hb-sky-border bg-hb-sky-soft/85 text-hb-navy text-xs sm:text-sm font-semibold px-4 py-2.5 rounded-full">
                                <i data-lucide="user-circle" class="w-4 h-4 text-hb-primary"></i>
                                <span>Ingresar</span>
                            </button>
                            <div id="login-dropdown-menu" class="hidden absolute right-0 mt-2.5 w-72 bg-hb-white rounded-2xl shadow-2xl border border-hb-sky-border p-2 z-50">
                                <button type="button" onclick="openAuthModal('Cliente', 'login')" class="w-full text-left flex items-start gap-3 p-2.5 rounded-xl hover:bg-hb-sky-soft/75">
                                    <div class="w-9 h-9 rounded-lg bg-hb-sky-soft text-hb-primary flex items-center justify-center shrink-0">
                                        <i data-lucide="home" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-semibold text-hb-navy">Portal Clientes</span>
                                        <span class="block text-[11px] text-hb-navy-light/75">Iniciar sesión o crear cuenta</span>
                                    </div>
                                </button>
                                <button type="button" onclick="openAuthModal('Administrador', 'login')" class="w-full text-left flex items-start gap-3 p-2.5 rounded-xl hover:bg-hb-sky-soft/75 mt-1">
                                    <div class="w-9 h-9 rounded-lg bg-hb-navy text-hb-turquoise flex items-center justify-center shrink-0">
                                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-semibold text-hb-navy">Acceso Administrador</span>
                                        <span class="block text-[11px] text-hb-navy-light/75">CRUD, solicitudes y visitas</span>
                                    </div>
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <button type="button" onclick="openModalById('<?= $user['rol'] === 'Administrador' ? 'admin-dashboard-modal' : 'client-dashboard-modal' ?>')" class="inline-flex items-center gap-2.5 bg-hb-sky-soft border border-hb-sky-border text-hb-navy text-xs font-semibold px-4 py-2 rounded-full">
                            <span class="w-2.5 h-2.5 rounded-full bg-hb-turquoise"></span>
                            <div class="text-left">
                                <span class="block leading-tight"><?= htmlspecialchars($user['nombres']) ?></span>
                                <span class="block text-[9px] uppercase tracking-wider text-hb-primary leading-none mt-0.5"><?= htmlspecialchars($user['rol']) ?></span>
                            </div>
                            <i data-lucide="layout-dashboard" class="w-3.5 h-3.5 text-hb-primary ml-1"></i>
                        </button>
                        <a href="backend/auth.php?action=logout" title="Cerrar sesión" class="p-2.5 rounded-full text-hb-navy-light hover:text-red-600 hover:bg-red-50">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <section id="inicio" class="relative pt-24 pb-14 lg:pt-28 lg:pb-20 bg-hb-surface">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative rounded-3xl overflow-hidden shadow-2xl min-h-[540px] flex flex-col justify-between p-6 sm:p-12 lg:p-16 border border-hb-sky-border/70 bg-gradient-to-br from-hb-navy via-hb-navy-light to-hb-primary-dark">
                <img src="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1800&q=85" alt="Residencia Homebit" class="absolute inset-0 w-full h-full object-cover opacity-55">
                <div class="absolute inset-0 bg-gradient-to-t from-hb-navy via-hb-navy/65 to-hb-navy/40"></div>

                <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-hb-navy/80 border border-hb-sky-accent/40 text-white text-xs font-medium uppercase">
                        <span class="w-2 h-2 rounded-full bg-hb-turquoise"></span>
                        Plataforma Inmobiliaria Homebit • PHP &amp; MySQL
                    </span>
                    <button type="button" onclick="openWhatsAppQuick()" class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-hb-white/95 text-hb-navy text-xs font-semibold shadow-sm">
                        <i data-lucide="message-circle" class="w-3.5 h-3.5 text-hb-turquoise-dark"></i>
                        <span>Asesoría Directa WhatsApp</span>
                    </button>
                </div>

                <div class="relative z-10 max-w-3xl my-auto py-8">
                    <h1 class="font-serif text-4xl sm:text-5xl lg:text-6xl text-white font-medium leading-[1.12]">
                        Arquitectura que eleva el <span class="italic text-hb-turquoise font-normal">arte de habitar</span>.
                    </h1>
                    <p class="mt-5 text-base sm:text-lg text-hb-sky-soft/90 font-light max-w-xl">
                        Gestiona propiedades, agenda visitas privadas y consulta disponibilidad conectada directamente a MySQL.
                    </p>
                </div>

                <div class="relative z-10 bg-white/95 backdrop-blur-md p-4 rounded-2xl shadow-xl border border-sky-200">
                    <form onsubmit="event.preventDefault(); filterPropertiesDOM(); document.getElementById('propiedades').scrollIntoView({behavior:'smooth'});" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-center">
                        <div class="px-3.5 py-2 rounded-xl bg-white border border-sky-100">
                            <label for="search-location" class="block text-[11px] uppercase font-bold text-hb-navy-light mb-1">Ciudad</label>
                            <select id="search-location" onchange="filterPropertiesDOM()" class="hb-hero-select w-full text-sm font-semibold text-hb-navy focus:outline-none">
                                <option value="all">Todas las ciudades</option>
                                <?php foreach ($ciudades as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="px-3.5 py-2 rounded-xl bg-white border border-sky-100">
                            <label for="search-type" class="block text-[11px] uppercase font-bold text-hb-navy-light mb-1">Tipo de Inmueble</label>
                            <select id="search-type" onchange="filterPropertiesDOM()" class="hb-hero-select w-full text-sm font-semibold text-hb-navy focus:outline-none">
                                <option value="all">Todos los tipos</option>
                                <option value="Casa">Casa</option>
                                <option value="Apartamento">Apartamento</option>
                            </select>
                        </div>
                        <div class="px-3.5 py-2 rounded-xl bg-white border border-sky-100">
                            <label for="search-budget" class="block text-[11px] uppercase font-bold text-hb-navy-light mb-1">Presupuesto Máximo</label>
                            <select id="search-budget" onchange="filterPropertiesDOM()" class="hb-hero-select w-full text-sm font-semibold text-hb-navy focus:outline-none">
                                <option value="all">Cualquier valor (COP)</option>
                                <option value="600000000">Hasta $600.000.000 COP</option>
                                <option value="1500000000">Hasta $1.500.000.000 COP</option>
                                <option value="2500000000">Hasta $2.500.000.000 COP</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="flex-1 bg-hb-primary hover:bg-hb-primary-dark text-white font-semibold text-sm py-3.5 px-5 rounded-xl shadow-md">
                                Ver Catálogo
                            </button>
                            <button type="button" onclick="resetFilters()" title="Limpiar filtros" class="p-3.5 rounded-xl bg-sky-100 hover:bg-sky-200 text-hb-navy border border-sky-300">
                                <i data-lucide="rotate-ccw" class="w-4 h-4 text-hb-primary"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section id="propiedades" class="py-16 lg:py-24 bg-hb-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between mb-8 gap-6">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-[0.2em] text-hb-primary">Portafolio Homebit</span>
                    <h2 class="font-serif text-3xl sm:text-4xl lg:text-5xl text-hb-navy mt-2">Inmuebles Publicados</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="applyQuickFilter('all')" class="px-4 py-2 rounded-full text-xs font-semibold bg-hb-primary text-white">Todos</button>
                    <button type="button" onclick="applyQuickFilter('Casa')" class="px-4 py-2 rounded-full text-xs font-semibold bg-hb-sky-soft text-hb-navy hover:bg-hb-primary hover:text-white">Casas</button>
                    <button type="button" onclick="applyQuickFilter('Apartamento')" class="px-4 py-2 rounded-full text-xs font-semibold bg-hb-sky-soft text-hb-navy hover:bg-hb-primary hover:text-white">Apartamentos</button>
                </div>
            </div>

            <div class="mb-6 p-3.5 rounded-2xl bg-hb-surface border border-hb-sky-border">
                <input type="text" id="catalog-keyword-input" oninput="filterPropertiesDOM()" placeholder="Buscar por nombre del inmueble, ciudad o dirección..." class="w-full px-4 py-2.5 rounded-xl bg-hb-white border border-hb-sky-border text-xs sm:text-sm text-hb-navy focus:outline-none focus:border-hb-primary">
            </div>

            <div class="flex items-center justify-between gap-4 mb-8 pb-4 border-b border-hb-sky-border text-xs text-hb-navy-light">
                <p id="catalog-count-label" class="font-medium">Mostrando <?= count($publishedProperties) ?> inmuebles publicados en Homebit</p>
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-hb-turquoise"></span> Conectado a MySQL (`homebit_db`)</span>
            </div>

            <div id="properties-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($publishedProperties as $prop): ?>
                    <article
                        class="property-card-item group bg-hb-white rounded-3xl overflow-hidden border border-hb-sky-border/80 shadow-sm hover:shadow-xl transition-all flex flex-col"
                        data-id="<?= (int)$prop['id_inmueble'] ?>"
                        data-titulo="<?= htmlspecialchars($prop['titulo']) ?>"
                        data-type="<?= htmlspecialchars($prop['tipo']) ?>"
                        data-city="<?= htmlspecialchars($prop['ciudad']) ?>"
                        data-direccion="<?= htmlspecialchars($prop['direccion']) ?>"
                        data-price="<?= (int)$prop['precio'] ?>"
                        data-precio-fmt="<?= formatCOP($prop['precio']) ?>"
                        data-estado="<?= htmlspecialchars($prop['estado']) ?>"
                        data-foto="<?= htmlspecialchars($prop['foto']) ?>"
                        data-desc="<?= htmlspecialchars($prop['descripcion']) ?>"
                        data-search="<?= htmlspecialchars(strtolower($prop['titulo'] . ' ' . $prop['ciudad'] . ' ' . $prop['direccion'] . ' ' . $prop['tipo'])) ?>"
                    >
                        <div class="relative h-60 overflow-hidden bg-hb-navy">
                            <img src="<?= htmlspecialchars($prop['foto']) ?>" alt="<?= htmlspecialchars($prop['titulo']) ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <div class="absolute top-3 left-3 flex items-center gap-2">
                                <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/90 text-white"><?= htmlspecialchars($prop['estado']) ?></span>
                                <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-hb-navy/80 text-white"><?= htmlspecialchars($prop['tipo']) ?></span>
                            </div>
                        </div>
                        <div class="p-6 flex flex-col flex-1 justify-between space-y-4">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-hb-primary">
                                    <?= htmlspecialchars($prop['ciudad']) ?> • <?= htmlspecialchars($prop['direccion']) ?>
                                </p>
                                <h3 class="font-serif text-xl text-hb-navy mt-1.5"><?= htmlspecialchars($prop['titulo']) ?></h3>
                                <p class="text-xs text-hb-navy-light/85 mt-2"><?= htmlspecialchars($prop['descripcion']) ?></p>
                            </div>
                            <div class="pt-4 border-t border-hb-sky-soft space-y-3">
                                <p class="font-serif text-2xl font-semibold text-hb-primary"><?= formatCOP($prop['precio']) ?></p>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" onclick="openDetailFromCard(this)" class="py-2.5 px-3 rounded-xl bg-hb-primary hover:bg-hb-primary-dark text-white text-xs font-semibold">
                                        Ver Detalles
                                    </button>
                                    <button type="button" onclick="openWhatsAppQuick('Hola Homebit, me interesa <?= htmlspecialchars($prop['titulo']) ?> en <?= htmlspecialchars($prop['ciudad']) ?>')" class="py-2.5 px-3 rounded-xl bg-hb-sky-soft hover:bg-hb-sky-border text-hb-navy text-xs font-semibold">
                                        WhatsApp
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="nosotros" class="py-20 bg-hb-navy text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-6 space-y-6">
                <span class="text-xs font-semibold uppercase tracking-[0.22em] text-hb-turquoise">Nosotros • Filosofía Homebit</span>
                <h2 class="font-serif text-3xl sm:text-4xl lg:text-5xl leading-tight">Curaduría arquitectónica y asesoría patrimonial con rigor.</h2>
                <p class="text-hb-sky-soft/85 font-light leading-relaxed text-base">
                    Seleccionamos inmuebles de alto valor estético y estructural, acompañando cada operación con trazabilidad documental, visitas programadas y atención directa.
                </p>
            </div>
            <div class="lg:col-span-6 grid grid-cols-2 gap-5">
                <div class="bg-hb-navy-light border border-hb-sky-accent/25 rounded-2xl p-6">
                    <span class="font-serif text-4xl text-hb-sky-accent">100%</span>
                    <h3 class="text-xs font-semibold uppercase text-white mt-3">Trazabilidad Legal</h3>
                </div>
                <div class="bg-hb-navy-light border border-hb-sky-accent/25 rounded-2xl p-6">
                    <span class="font-serif text-4xl text-hb-turquoise">24/7</span>
                    <h3 class="text-xs font-semibold uppercase text-white mt-3">Agendamiento Web</h3>
                </div>
            </div>
        </div>
    </section>

    <section id="estilos-de-vida" class="py-20 bg-hb-surface border-b border-hb-sky-border/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="font-serif text-3xl sm:text-4xl text-hb-navy mb-8">Tipologías Residenciales</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div onclick="applyQuickFilter('Casa'); document.getElementById('propiedades').scrollIntoView({behavior:'smooth'});" class="group relative h-80 rounded-3xl overflow-hidden cursor-pointer shadow-lg bg-hb-navy">
                    <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1000&q=80" alt="Casas" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                    <div class="absolute inset-0 bg-gradient-to-t from-hb-navy/90 via-hb-navy/30 to-transparent"></div>
                    <div class="absolute bottom-0 p-6 text-white">
                        <h3 class="font-serif text-2xl">Casas</h3>
                    </div>
                </div>
                <div onclick="applyQuickFilter('Apartamento'); document.getElementById('propiedades').scrollIntoView({behavior:'smooth'});" class="group relative h-80 rounded-3xl overflow-hidden cursor-pointer shadow-lg bg-hb-navy">
                    <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=80" alt="Apartamentos" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                    <div class="absolute inset-0 bg-gradient-to-t from-hb-navy/90 via-hb-navy/30 to-transparent"></div>
                    <div class="absolute bottom-0 p-6 text-white">
                        <h3 class="font-serif text-2xl">Apartamentos</h3>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="contacto" class="py-20 bg-hb-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-hb-surface p-8 sm:p-10 rounded-3xl shadow-lg border border-hb-sky-border">
                <span class="text-xs font-semibold uppercase tracking-[0.2em] text-hb-primary">Contacto Directo</span>
                <h3 class="font-serif text-2xl sm:text-3xl text-hb-navy mt-2">Envía tu Solicitud</h3>
                <form action="backend/acciones.php" method="POST" class="mt-6 space-y-4">
                    <input type="hidden" name="accion" value="crear_solicitud">
                    <div>
                        <label class="block text-xs font-semibold text-hb-navy mb-1">Nombre completo *</label>
                        <input type="text" name="nombre" required minlength="3" placeholder="Ej. Sofía Valdivia" class="w-full px-4 py-3 rounded-xl bg-hb-white border border-hb-sky-border text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hb-navy mb-1">Correo electrónico *</label>
                        <input type="email" name="email" required placeholder="sofia@homebit.com" class="w-full px-4 py-3 rounded-xl bg-hb-white border border-hb-sky-border text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hb-navy mb-1">Tipo de solicitud *</label>
                        <select name="tipo" class="w-full px-4 py-3 rounded-xl bg-hb-white border border-hb-sky-border text-sm">
                            <option value="Compra de Inmueble">Compra de Inmueble</option>
                            <option value="Consignar Propiedad">Consignar Propiedad en Venta</option>
                            <option value="Asesoría Jurídica">Asesoría Jurídica</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hb-navy mb-1">Mensaje *</label>
                        <textarea name="mensaje" rows="3" required minlength="5" placeholder="Describe tu requerimiento..." class="w-full px-4 py-3 rounded-xl bg-hb-white border border-hb-sky-border text-sm"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-hb-primary hover:bg-hb-primary-dark text-white font-semibold text-sm py-3.5 rounded-xl shadow-md">
                        Enviar Solicitud
                    </button>
                </form>
            </div>
        </div>
    </section>

    <footer class="bg-hb-navy text-hb-sky-soft/85 py-10 border-t border-hb-sky-accent/25 text-center text-xs">
        <p>&copy; 2026 Homebit Real Estate • Conectado a PHP 8 &amp; MySQL.</p>
    </footer>

    <!-- MODAL DETALLES INMUEBLE -->
    <div id="property-detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-hb-navy/80 backdrop-blur-sm">
        <div class="bg-hb-white rounded-3xl max-w-4xl w-full max-h-[92vh] overflow-y-auto shadow-2xl border border-hb-sky-border relative p-6 sm:p-8">
            <button type="button" onclick="closeModalById('property-detail-modal')" class="absolute top-4 right-4 w-9 h-9 rounded-full bg-hb-navy text-white flex items-center justify-center">✕</button>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 space-y-4">
                    <img id="detail-img" src="" alt="Inmueble" class="w-full h-64 object-cover rounded-2xl">
                    <div class="flex gap-2">
                        <span id="detail-estado" class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500 text-white"></span>
                        <span id="detail-tipo" class="px-3 py-1 rounded-full text-xs font-semibold bg-hb-navy text-white"></span>
                    </div>
                    <p id="detail-ubicacion" class="text-xs font-semibold text-hb-primary uppercase"></p>
                    <h3 id="detail-titulo" class="font-serif text-2xl text-hb-navy"></h3>
                    <p id="detail-precio" class="font-serif text-2xl font-bold text-hb-primary"></p>
                    <p id="detail-desc" class="text-sm text-hb-navy-light"></p>
                </div>
                <div class="lg:col-span-5 bg-hb-surface p-5 rounded-2xl border border-hb-sky-border space-y-5">
                    <div>
                        <h4 class="font-serif text-lg text-hb-navy mb-2">Iniciar Proceso</h4>
                        <form action="backend/acciones.php" method="POST" class="grid grid-cols-2 gap-2">
                            <input type="hidden" name="accion" value="iniciar_proceso">
                            <input type="hidden" name="id_inmueble" id="detail-id-proceso">
                            <button type="submit" name="modalidad" value="Compra" class="py-2.5 rounded-xl bg-hb-primary text-white text-xs font-semibold">Solicitar Compra</button>
                            <button type="submit" name="modalidad" value="Arriendo" class="py-2.5 rounded-xl bg-hb-sky-soft text-hb-navy text-xs font-semibold">Solicitar Arriendo</button>
                        </form>
                    </div>
                    <div>
                        <h4 class="font-serif text-lg text-hb-navy mb-2">Agendar Visita</h4>
                        <form action="backend/acciones.php" method="POST" class="space-y-3 text-xs">
                            <input type="hidden" name="accion" value="agendar_visita">
                            <input type="hidden" name="id_inmueble" id="detail-id-visita">
                            <input type="date" name="fecha" required min="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl bg-hb-white border border-hb-sky-border">
                            <select name="hora" class="w-full px-3 py-2 rounded-xl bg-hb-white border border-hb-sky-border">
                                <option value="09:00 AM">09:00 AM</option>
                                <option value="11:00 AM">11:00 AM</option>
                                <option value="02:00 PM">02:00 PM</option>
                                <option value="04:00 PM">04:00 PM</option>
                            </select>
                            <textarea name="notas" rows="2" placeholder="Observaciones..." class="w-full px-3 py-2 rounded-xl bg-hb-white border border-hb-sky-border"></textarea>
                            <button type="submit" class="w-full py-3 rounded-xl bg-hb-navy text-white font-semibold">Confirmar Visita</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL AUTENTICACIÓN & REGISTRO -->
    <div id="auth-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-hb-navy/80 backdrop-blur-sm">
        <div class="bg-hb-white rounded-3xl max-w-lg w-full max-h-[92vh] overflow-y-auto shadow-2xl border border-hb-sky-border relative">
            <button type="button" onclick="closeModalById('auth-modal')" class="absolute top-4 right-4 w-9 h-9 rounded-full bg-hb-sky-soft text-hb-navy flex items-center justify-center">✕</button>
            <div class="bg-hb-surface p-6 border-b border-hb-sky-border">
                <span class="text-[10px] font-semibold uppercase tracking-widest text-hb-primary">Homebit Acceso Seguro</span>
                <h3 id="auth-modal-heading" class="font-serif text-2xl text-hb-navy mt-0.5">Portal Clientes</h3>
               <div class="grid grid-cols-2 gap-1.5 bg-hb-sky-soft/75 p-1 rounded-xl border border-hb-sky-border mt-4">
                    <button type="button" id="tab-role-client" onclick="setAuthMode('Cliente', 'login')" class="py-2 px-3 rounded-lg text-xs font-semibold bg-hb-primary text-white transition-all">Cliente</button>
                    <button type="button" id="tab-role-admin" onclick="setAuthMode('Administrador', 'login')" class="py-2 px-3 rounded-lg text-xs font-semibold text-hb-navy transition-all">Administrador</button>
                </div>
                <div id="client-subtabs" class="flex items-center gap-5 mt-4 pt-3 border-t border-hb-sky-border text-xs">
                    <button type="button" id="subtab-mode-login" onclick="setAuthMode('Cliente', 'login')" class="font-semibold text-hb-navy border-b-2 border-hb-turquoise pb-1 transition-all">Iniciar Sesión</button>
                    <button type="button" id="subtab-mode-register" onclick="setAuthMode('Cliente', 'register')" class="font-medium text-hb-navy-light pb-1 transition-all">Crear Cuenta</button>
                </div>
            </div>

            <form action="backend/auth.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="role" id="auth-input-role" value="Cliente">
                <input type="hidden" name="mode" id="auth-input-mode" value="login">

                <div class="bg-hb-sky-soft/80 border border-hb-sky-border rounded-2xl p-3 flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold text-hb-navy">Autocompletar Demo:</span>
                    <div class="flex gap-2">
                        <button type="button" onclick="fillDemoCredentials('client')" class="px-2.5 py-1.5 rounded-lg bg-hb-white border border-hb-sky-border text-[11px] font-semibold">Cliente</button>
                        <button type="button" onclick="fillDemoCredentials('admin')" class="px-2.5 py-1.5 rounded-lg bg-hb-navy text-white text-[11px] font-semibold">Admin</button>
                    </div>
                </div>

                <div id="auth-register-fields" class="hidden space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <input type="text" name="nombres" placeholder="Nombres *" class="w-full px-3.5 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border text-sm">
                        <input type="text" name="apellidos" placeholder="Apellidos *" class="w-full px-3.5 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <select name="tipo_doc" class="w-full px-3.5 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border text-sm">
                            <option value="CC">CC</option>
                            <option value="CE">CE</option>
                            <option value="PAS">Pasaporte</option>
                        </select>
                        <input type="text" name="n_doc" placeholder="N° Documento *" class="w-full px-3.5 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border text-sm">
                    </div>
                    <input type="tel" name="telefono" placeholder="Teléfono Celular *" class="w-full px-3.5 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border text-sm">
                </div>

                <input type="email" name="email" id="auth-email" required placeholder="Correo electrónico *" class="w-full px-4 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border text-sm">
                <input type="password" name="password" id="auth-password" required minlength="6" placeholder="Contraseña *" class="w-full px-4 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border text-sm">

                <div id="auth-admin-code-group" class="hidden">
                    <input type="text" name="admin_code" id="auth-admin-code" placeholder="Código Admin (HOMEBIT-99)" class="w-full px-4 py-2.5 rounded-xl bg-hb-sky-soft/60 border border-hb-turquoise text-sm font-mono uppercase">
                </div>

                <button type="submit" class="w-full bg-hb-primary hover:bg-hb-primary-dark text-white font-semibold text-sm py-3.5 rounded-xl shadow-md">
                    <span id="auth-submit-text">Ingresar al Portal</span>
                </button>
            </form>
        </div>
    </div>

    <?php if ($user && $user['rol'] === 'Cliente'): ?>
    <!-- MODAL PANEL CLIENTE -->
    <div id="client-dashboard-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-hb-navy/80 backdrop-blur-sm">
        <div class="bg-hb-white rounded-3xl max-w-4xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-hb-sky-border">
            <div class="bg-hb-navy text-white p-6 flex justify-between items-center">
                <div>
               <h3 class="font-serif text-2xl">Hola, <?= htmlspecialchars($user['nombres']) ?></h3>
                    <p class="text-xs text-hb-sky-soft/80"><?= htmlspecialchars($user['email']) ?></p>
                </div>
                <button type="button" onclick="closeModalById('client-dashboard-modal')" class="w-9 h-9 rounded-full bg-white/10 text-white">✕</button>
            </div>
            <div class="p-6 space-y-6">
                <div>
                    <h4 class="font-serif text-lg text-hb-navy mb-2">Mis Procesos Inmobiliarios (<?= count($clientProcesses) ?>)</h4>
                    <?php if (empty($clientProcesses)): ?>
                        <p class="text-xs text-hb-navy-light">No tienes procesos activos todavía.</p>
                    <?php else: foreach ($clientProcesses as $pr): ?>
                        <div class="p-3 rounded-xl bg-hb-surface border border-hb-sky-border flex justify-between items-center mb-2">
                            <div>
                                <p class="font-semibold text-sm"><?= htmlspecialchars($pr['titulo_inmueble']) ?> (<?= htmlspecialchars($pr['modalidad']) ?>)</p>
                                <p class="text-xs text-hb-navy-light"><?= formatCOP($pr['precio']) ?></p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-hb-sky-soft text-hb-primary"><?= htmlspecialchars($pr['estado']) ?></span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
                <div>
                    <h4 class="font-serif text-lg text-hb-navy mb-2">Mis Visitas Agendadas (<?= count($clientVisits) ?>)</h4>
                    <?php if (empty($clientVisits)): ?>
                        <p class="text-xs text-hb-navy-light">No tienes visitas programadas.</p>
                    <?php else: foreach ($clientVisits as $v): ?>
                        <div class="p-3 rounded-xl bg-hb-surface border border-hb-sky-border flex justify-between items-center mb-2">
                            <div>
                                <p class="font-semibold text-sm"><?= htmlspecialchars($v['titulo_inmueble']) ?></p>
                                <p class="text-xs text-hb-navy-light"><?= htmlspecialchars($v['fecha']) ?> • <?= htmlspecialchars($v['hora']) ?> • Estado: <strong><?= htmlspecialchars($v['estado']) ?></strong></p>
                            </div>
                            <?php if ($v['estado'] !== 'Cancelada'): ?>
                                <form action="backend/acciones.php" method="POST">
                                    <input type="hidden" name="accion" value="cancelar_visita">
                                    <input type="hidden" name="id_visita" value="<?= (int)$v['id_visita'] ?>">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-semibold">Cancelar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($user && $user['rol'] === 'Administrador'): ?>
    <!-- MODAL PANEL ADMINISTRADOR -->
    <div id="admin-dashboard-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-hb-navy/85 backdrop-blur-sm">
        <div class="bg-hb-white rounded-3xl max-w-6xl w-full max-h-[92vh] overflow-y-auto shadow-2xl border border-hb-sky-border">
            <div class="bg-hb-navy text-white p-6 flex justify-between items-center">
                <div>
                    <h3 class="font-serif text-2xl">Gestión Operativa Homebit (MySQL)</h3>
                    <p class="text-xs text-hb-sky-soft/80">CRUD Inmuebles, Solicitudes y Visitas en tiempo real</p>
                </div>
                <button type="button" onclick="closeModalById('admin-dashboard-modal')" class="w-9 h-9 rounded-full bg-white/10 text-white">✕</button>
            </div>

            <div class="p-6 space-y-8">
                <!-- Crear nuevo inmueble -->
                <div class="p-5 rounded-2xl bg-hb-surface border border-hb-sky-border">
                    <h4 class="font-serif text-xl text-hb-navy mb-3">+ Publicar Nuevo Inmueble en MySQL</h4>
                    <form action="backend/acciones.php" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <input type="hidden" name="accion" value="crear_inmueble">
                        <input type="text" name="titulo" required placeholder="Título del inmueble *" class="px-3 py-2.5 rounded-xl bg-white border border-hb-sky-border">
                        <select name="tipo" class="px-3 py-2.5 rounded-xl bg-white border border-hb-sky-border">
                            <option value="Casa">Casa</option>
                            <option value="Apartamento">Apartamento</option>
                        </select>
                        <input type="text" name="ciudad" required placeholder="Ciudad (ej. Bogotá) *" class="px-3 py-2.5 rounded-xl bg-white border border-hb-sky-border">
                        <input type="text" name="direccion" required placeholder="Dirección *" class="px-3 py-2.5 rounded-xl bg-white border border-hb-sky-border">
                        <input type="number" name="precio" required min="500000" placeholder="Precio COP *" class="px-3 py-2.5 rounded-xl bg-white border border-hb-sky-border">
                        <select name="estado" class="px-3 py-2.5 rounded-xl bg-white border border-hb-sky-border">
                            <option value="Disponible">Disponible (Publicado)</option>
                            <option value="Borrador">Borrador (Oculto)</option>
                            <option value="Reservado">Reservado</option>
                        </select>
                        <input type="url" name="foto" required value="https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=85" class="sm:col-span-3 px-3 py-2.5 rounded-xl bg-white border border-hb-sky-border">
                        <textarea name="descripcion" rows="2" required placeholder="Descripción *" class="sm:col-span-3 px-3 py-2.5 rounded-xl bg-white border border-hb-sky-border"></textarea>
                        <button type="submit" class="sm:col-span-3 py-3 rounded-xl bg-hb-primary text-white font-semibold">Guardar Inmueble en MySQL</button>
                    </form>
                </div>

                <!-- Inventario CRUD -->
                <div>
                    <h4 class="font-serif text-xl text-hb-navy mb-3">Inmuebles en Base de Datos (<?= count($allProperties) ?>)</h4>
                    <div class="space-y-2.5">
                        <?php foreach ($allProperties as $prop): ?>
                            <div
                                class="admin-prop-row p-4 rounded-2xl bg-hb-surface border border-hb-sky-border flex flex-wrap items-center justify-between gap-3"
                                data-id="<?= (int)$prop['id_inmueble'] ?>"
                                data-titulo="<?= htmlspecialchars($prop['titulo']) ?>"
                                data-type="<?= htmlspecialchars($prop['tipo']) ?>"
                                data-city="<?= htmlspecialchars($prop['ciudad']) ?>"
                                data-direccion="<?= htmlspecialchars($prop['direccion']) ?>"
                                data-price="<?= (int)$prop['precio'] ?>"
                                data-estado="<?= htmlspecialchars($prop['estado']) ?>"
                                data-foto="<?= htmlspecialchars($prop['foto']) ?>"
                                data-desc="<?= htmlspecialchars($prop['descripcion']) ?>"
                            >
                                <div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-hb-sky-soft text-hb-primary"><?= htmlspecialchars($prop['estado']) ?></span>
                                    <p class="font-semibold text-sm text-hb-navy mt-1"><?= htmlspecialchars($prop['titulo']) ?></p>
                                    <p class="text-xs text-hb-navy-light"><?= htmlspecialchars($prop['tipo']) ?> • <?= htmlspecialchars($prop['ciudad']) ?> • <?= formatCOP($prop['precio']) ?></p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <form action="backend/acciones.php" method="POST">
                                        <input type="hidden" name="accion" value="cambiar_estado_inmueble">
                                        <input type="hidden" name="id_inmueble" value="<?= (int)$prop['id_inmueble'] ?>">
                                        <input type="hidden" name="nuevo_estado" value="<?= $prop['estado'] === 'Borrador' ? 'Disponible' : 'Borrador' ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-hb-sky-soft text-hb-navy text-xs font-semibold">
                                            <?= $prop['estado'] === 'Borrador' ? 'Publicar' : 'Pasar a Borrador' ?>
                                        </button>
                                    </form>
                                    <button type="button" onclick="openEditFromRow(this)" class="px-3 py-1.5 rounded-xl bg-hb-primary text-white text-xs font-semibold">Editar</button>
                                    <form action="backend/acciones.php" method="POST" onsubmit="return confirm('¿Eliminar este inmueble de MySQL?');">
                                        <input type="hidden" name="accion" value="eliminar_inmueble">
                                        <input type="hidden" name="id_inmueble" value="<?= (int)$prop['id_inmueble'] ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-red-50 text-red-600 text-xs font-semibold">Eliminar</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Solicitudes y Visitas -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div>
                        <h4 class="font-serif text-lg text-hb-navy mb-2">Solicitudes Recibidas (<?= count($adminInquiries) ?>)</h4>
                        <?php foreach ($adminInquiries as $inq): ?>
                            <div class="p-3 rounded-xl bg-hb-surface border border-hb-sky-border mb-2 text-xs">
                                <p class="font-bold"><?= htmlspecialchars($inq['nombre']) ?> (<?= htmlspecialchars($inq['email']) ?>) — <?= htmlspecialchars($inq['tipo']) ?></p>
                                <p class="text-hb-navy-light mt-1"><?= htmlspecialchars($inq['mensaje']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <h4 class="font-serif text-lg text-hb-navy mb-2">Visitas Agendadas (<?= count($adminVisits) ?>)</h4>
                        <?php foreach ($adminVisits as $vis): ?>
                            <div class="p-3 rounded-xl bg-hb-surface border border-hb-sky-border mb-2 text-xs flex justify-between items-center">
                                <div>
                                    <p class="font-bold"><?= htmlspecialchars($vis['titulo_inmueble']) ?></p>
                                    <p><?= htmlspecialchars($vis['cliente_nombre']) ?> • <?= htmlspecialchars($vis['fecha']) ?> <?= htmlspecialchars($vis['hora']) ?></p>
                                </div>
                                <span class="font-semibold text-hb-primary"><?= htmlspecialchars($vis['estado']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL EDITAR INMUEBLE -->
    <div id="edit-property-modal" class="fixed inset-0 z-[60] hidden items-center justify-center p-4 bg-hb-navy/85 backdrop-blur-sm">
        <div class="bg-hb-white rounded-3xl max-w-xl w-full p-6 shadow-2xl border border-hb-sky-border relative">
            <button type="button" onclick="closeModalById('edit-property-modal')" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-hb-sky-soft text-hb-navy">✕</button>
            <h3 class="font-serif text-2xl text-hb-navy mb-4">Editar Inmueble en MySQL</h3>
            <form action="backend/acciones.php" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <input type="hidden" name="accion" value="editar_inmueble">
                <input type="hidden" name="id_inmueble" id="edit-prop-id">
                <input type="text" name="titulo" id="edit-prop-titulo" required class="sm:col-span-2 px-3 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border">
                <select name="tipo" id="edit-prop-tipo" class="px-3 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border">
                    <option value="Casa">Casa</option>
                    <option value="Apartamento">Apartamento</option>
                </select>
                <input type="text" name="ciudad" id="edit-prop-ciudad" required class="px-3 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border">
                <input type="text" name="direccion" id="edit-prop-direccion" required class="px-3 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border">
                <input type="number" name="precio" id="edit-prop-precio" required class="px-3 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border">
                <select name="estado" id="edit-prop-estado" class="sm:col-span-2 px-3 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border">
                    <option value="Disponible">Disponible</option>
                    <option value="Borrador">Borrador</option>
                    <option value="Reservado">Reservado</option>
                    <option value="Vendido">Vendido</option>
                </select>
                <input type="url" name="foto" id="edit-prop-foto" required class="sm:col-span-2 px-3 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border">
                <textarea name="descripcion" id="edit-prop-descripcion" rows="3" required class="sm:col-span-2 px-3 py-2.5 rounded-xl bg-hb-surface border border-hb-sky-border"></textarea>
                <button type="submit" class="sm:col-span-2 py-3 rounded-xl bg-hb-primary text-white font-semibold">Guardar Cambios</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script src="js/app.js"></script>
</body>
</html>