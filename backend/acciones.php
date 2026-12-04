<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$accion = $_POST['accion'] ?? '';
$user = $_SESSION['user'] ?? null;

if ($accion === 'crear_solicitud') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tipo = trim($_POST['tipo'] ?? 'Información General');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if (strlen($nombre) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($mensaje) < 5) {
        header("Location: ../index.php?error=solicitud_invalida#contacto");
        exit;
    }

    $textoWhatsApp = "Hola Homebit, soy *$nombre* ($email).\n*Tipo de solicitud:* $tipo\n*Mensaje:* $mensaje";
    header("Location: https://wa.me/573175329929?text=" . urlencode($textoWhatsApp));
    exit;
}

if ($accion === 'agendar_visita') {
    if (!$user || $user['rol'] !== 'Cliente') {
        header("Location: ../index.php?error=requiere_cliente");
        exit;
    }
    $idProp = (int)($_POST['id_propiedad'] ?? 0);
    $fecha = trim($_POST['fecha_visita'] ?? '');
    $hora = trim($_POST['hora_visita'] ?? '');
    $notas = trim($_POST['notas'] ?? '');

    if (!$idProp || !$fecha || !$hora) {
        header("Location: ../index.php?error=datos_visita");
        exit;
    }

    $fechaHora = $fecha . ' ' . $hora . ':00';

    $stmtExp = $pdo->prepare("INSERT INTO expediente (id_inmueble, tipo_proceso, estado, fecha_inicio, rol_expediente, created_at, updated_at) VALUES (?, 'Visita Comercial', 'Activo', CURDATE(), 'Cliente', NOW(), NOW())");
    $stmtExp->execute([$idProp]);
    $idProceso = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO visita (fecha_visita, estado, observaciones, id_inmueble, id_usuario, id_proceso, created_at, updated_at) VALUES (?, 'Pendiente', ?, ?, ?, ?, NOW(), NOW())");
    $stmt->execute([$fechaHora, $notas, $idProp, $user['id'], $idProceso]);

    header("Location: ../index.php?msg=visita_agendada");
    exit;
}

if ($accion === 'iniciar_proceso') {
    if (!$user || $user['rol'] !== 'Cliente') {
        header("Location: ../index.php?error=requiere_cliente");
        exit;
    }
    $idProp = (int)($_POST['id_propiedad'] ?? 0);
    $tipoProceso = trim($_POST['tipo_proceso'] ?? 'Compra');

    if ($idProp) {
        $stmt = $pdo->prepare("INSERT INTO expediente (id_inmueble, tipo_proceso, estado, fecha_inicio, rol_expediente, created_at, updated_at) VALUES (?, ?, 'En Estudio', CURDATE(), 'Cliente', NOW(), NOW())");
        $stmt->execute([$idProp, $tipoProceso]);
        $idProceso = $pdo->lastInsertId();

        $stmtUe = $pdo->prepare("INSERT INTO usuario_expediente (idusuario, idproceso, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        $stmtUe->execute([$user['id'], $idProceso]);
    }
    header("Location: ../index.php?msg=proceso_iniciado");
    exit;
}

if ($user && $user['rol'] === 'Administrador') {
    if ($accion === 'crear_inmueble') {
        $titulo = trim($_POST['titulo'] ?? '');
        $tipo = trim($_POST['tipo'] ?? 'Casa');
        $ciudad = trim($_POST['ciudad'] ?? 'Bogotá');
        $direccion = trim($_POST['direccion'] ?? '');
        $precio = (float)($_POST['precio'] ?? 0);
        $estado = trim($_POST['estado'] ?? 'Disponible');
        $foto = trim($_POST['foto_url'] ?? '') ?: 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=80';
        $desc = trim($_POST['descripcion'] ?? '');

        if ($titulo && $precio > 0) {
            $stmt = $pdo->prepare("INSERT INTO inmueble (titulo, descripcion, tipo_inmueble, precio, direccion, ciudad, estado, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([$titulo, $desc, $tipo, $precio, $direccion, $ciudad, $estado]);
            $idInm = $pdo->lastInsertId();

            $stmtFoto = $pdo->prepare("INSERT INTO fotografia (id_inmueble, url, descripcion, orden, fecha_publicacion, created_at, updated_at) VALUES (?, ?, 'Portada', 1, NOW(), NOW(), NOW())");
            $stmtFoto->execute([$idInm, $foto]);
        }
        header("Location: ../index.php?msg=inmueble_creado");
        exit;
    }

    if ($accion === 'editar_inmueble') {
        $id = (int)($_POST['id'] ?? 0);
        $titulo = trim($_POST['titulo'] ?? '');
        $tipo = trim($_POST['tipo'] ?? 'Casa');
        $ciudad = trim($_POST['ciudad'] ?? 'Bogotá');
        $direccion = trim($_POST['direccion'] ?? '');
        $precio = (float)($_POST['precio'] ?? 0);
        $estado = trim($_POST['estado'] ?? 'Disponible');
        $foto = trim($_POST['foto_url'] ?? '');
        $desc = trim($_POST['descripcion'] ?? '');

        if ($id && $titulo && $precio > 0) {
            $stmt = $pdo->prepare("UPDATE inmueble SET titulo=?, tipo_inmueble=?, ciudad=?, direccion=?, precio=?, estado=?, descripcion=?, updated_at=NOW() WHERE id_inmueble=?");
            $stmt->execute([$titulo, $tipo, $ciudad, $direccion, $precio, $estado, $desc, $id]);

            if ($foto) {
                $stmtF = $pdo->prepare("UPDATE fotografia SET url=?, updated_at=NOW() WHERE id_inmueble=? AND orden=1");
                $stmtF->execute([$foto, $id]);
            }
        }
        header("Location: ../index.php?msg=inmueble_actualizado");
        exit;
    }

    if ($accion === 'eliminar_inmueble') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $pdo->prepare("DELETE FROM fotografia WHERE id_inmueble = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM visita WHERE id_inmueble = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM expediente WHERE id_inmueble = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM inmueble WHERE id_inmueble = ?")->execute([$id]);
        }
        header("Location: ../index.php?msg=inmueble_eliminado");
        exit;
    }

    if ($accion === 'estado_visita') {
        $id = (int)($_POST['id_visita'] ?? 0);
        $estado = trim($_POST['estado'] ?? 'Confirmada');
        if ($id) {
            $stmt = $pdo->prepare("UPDATE visita SET estado = ?, updated_at = NOW() WHERE id_visita = ?");
            $stmt->execute([$estado, $id]);
        }
        header("Location: ../index.php?msg=visita_actualizada");
        exit;
    }
}

header("Location: ../index.php");