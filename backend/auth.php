<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'login';
    $role = $_POST['role'] ?? 'Cliente';
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($mode === 'register') {
        $nombreCompleto = trim($_POST['nombres'] ?? $_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');

        if (strlen($nombreCompleto) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            header("Location: ../index.php?error=datos_invalidos");
            exit;
        }

        $stmt = $pdo->prepare("SELECT id_usuario FROM usuario WHERE correo = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            header("Location: ../index.php?error=email_duplicado");
            exit;
        }

        $partes = explode(' ', $nombreCompleto, 2);
        $nombre = $partes[0];
        $apellido = $partes[1] ?? 'Cliente';
        $docTemp = 'CC-' . rand(10000000, 99999999);
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO usuario (nombre, apellido, correo, contrasena, telefono, fecha_registro, estado, n_documento, tipo_documento, created_at, updated_at) VALUES (?, ?, ?, ?, ?, NOW(), 1, ?, 'CC', NOW(), NOW())");
        $stmt->execute([$nombre, $apellido, $email, $hash, $telefono, $docTemp]);
        $nuevoId = $pdo->lastInsertId();

        $stmtRol = $pdo->prepare("INSERT INTO usuario_rol (id_usuario, id_rol, fecha_asignacion, created_at, updated_at) VALUES (?, 1, NOW(), NOW(), NOW())");
        $stmtRol->execute([$nuevoId]);

        $_SESSION['user'] = [
            'id' => $nuevoId,
            'nombres' => trim($nombre . ' ' . $apellido),
            'email' => $email,
            'rol' => 'Cliente'
        ];
        header("Location: ../index.php?msg=registro_exitoso");
        exit;
    }

    if ($role === 'Administrador') {
        $adminCode = trim($_POST['admin_code'] ?? '');
        if ($adminCode !== 'HOMEBIT-99') {
            header("Location: ../index.php?error=codigo_admin_invalido");
            exit;
        }
    }

    $stmt = $pdo->prepare("
        SELECT u.*, r.nombre AS nombre_rol
        FROM usuario u
        INNER JOIN usuario_rol ur ON u.id_usuario = ur.id_usuario
        INNER JOIN rol r ON ur.id_rol = r.id_rol
        WHERE u.correo = ? AND r.nombre = ? AND u.estado = 1
        LIMIT 1
    ");
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['contrasena'])) {
        $_SESSION['user'] = [
            'id' => $user['id_usuario'],
            'nombres' => trim($user['nombre'] . ' ' . $user['apellido']),
            'email' => $user['correo'],
            'rol' => $user['nombre_rol']
        ];
        header("Location: ../index.php?msg=bienvenido");
        exit;
    }

    header("Location: ../index.php?error=credenciales_incorrectas");
    exit;
}

if (isset($_GET['logout']) || ($_GET['action'] ?? '') === 'logout') {
    session_destroy();
    header("Location: ../index.php?msg=sesion_cerrada");
    exit;
}