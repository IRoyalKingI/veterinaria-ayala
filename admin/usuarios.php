<?php
// ============================================================
// admin/usuarios.php
// GestiÃ³n de Usuarios del Sistema
// Solo accesible para usuarios Administradores.
// Muestra lista de usuarios, buscador, y permite activar/desactivar.
// ============================================================

$tituloPagina = 'GestiÃ³n de Usuarios';
$iconoPagina  = 'âš™ï¸';

require_once __DIR__ . '/../includes/header.php';
verificarRol(['admin']); // Solo administradores

$pdo = obtenerConexion();
$usuarioActual = obtenerUsuarioActual();

// BÃºsqueda
$busqueda = trim($_GET['buscar'] ?? '');
$termino  = "%{$busqueda}%";

$stmt = $pdo->prepare("
    SELECT id, nombre, email, rol, activo, creado_en
    FROM usuarios
    WHERE (nombre LIKE :termino OR email LIKE :termino OR rol LIKE :termino)
    ORDER BY rol ASC, nombre ASC
");
$stmt->execute([':termino' => $termino]);
$usuarios = $stmt->fetchAll();

$msg = $_GET['msg'] ?? '';
?>

<div class="pagina-titulo">
    <h1>âš™ï¸ Usuarios del Sistema</h1>
    <p>Administra los accesos del personal (Administradores, Veterinarios y Recepcionistas).</p>
</div>

<?php if ($msg === 'creado'): ?>
    <div class="alerta alerta-exito">âœ… Usuario registrado con Ã©xito.</div>
<?php elseif ($msg === 'actualizado'): ?>
    <div class="alerta alerta-exito">âœ… Datos del usuario actualizados.</div>
<?php endif; ?>

<!-- Acciones -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; flex-wrap:wrap; gap:12px;">
    <form method="GET" style="display:flex; gap:8px; flex:1; max-width:400px;">
        <input
            type="text"
            name="buscar"
            placeholder="ðŸ” Buscar por nombre, email o rol..."
            value="<?= htmlspecialchars($busqueda) ?>"
            style="flex:1; padding:9px 14px; border:1.5px solid var(--color-borde);
                   border-radius:var(--radio-borde); font-family:inherit; font-size:0.9rem;"
        >
        <button type="submit" class="btn btn-primario" style="width:auto; padding:9px 18px;">Buscar</button>
        <?php if ($busqueda): ?>
            <a href="/veterinaria_ayala/admin/usuarios.php" class="btn btn-secundario">âœ•</a>
        <?php endif; ?>
    </form>

    <a href="/veterinaria_ayala/admin/usuario_form.php" class="btn btn-primario">
        âž• Registrar Usuario
    </a>
</div>

<!-- Tabla de Usuarios -->
<div class="tabla-contenedor">
    <div class="tabla-cabecera">
        <h3>ðŸ‘¥ Cuentas de Acceso (<?= count($usuarios) ?>)</h3>
    </div>

    <table class="tabla-general">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Correo ElectrÃ³nico</th>
                <th>Rol</th>
                <th>Fecha de Registro</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr style="<?= !$u['activo'] ? 'opacity:0.55;' : '' ?>">
                <td><?= $u['id'] ?></td>
                <td><strong><?= htmlspecialchars($u['nombre']) ?></strong></td>
                <td><code><?= htmlspecialchars($u['email']) ?></code></td>
                <td>
                    <?php
                    $badgeRol = match($u['rol']) {
                        'admin'         => 'badge-rojo',
                        'veterinario'   => 'badge-azul',
                        'recepcionista' => 'badge-verde',
                        default         => 'badge-gris',
                    };
                    ?>
                    <span class="badge <?= $badgeRol ?>">
                        <?= etiquetaRol($u['rol']) ?>
                    </span>
                </td>
                <td><?= date('d/m/Y H:i', strtotime($u['creado_en'])) ?></td>
                <td>
                    <span class="badge <?= $u['activo'] ? 'badge-verde' : 'badge-rojo' ?>">
                        <?= $u['activo'] ? 'Activo' : 'Desactivado' ?>
                    </span>
                </td>
                <td>
                    <div style="display:flex; gap:6px;">
                        <a href="/veterinaria_ayala/admin/usuario_form.php?id=<?= $u['id'] ?>"
                           class="btn btn-secundario btn-sm">âœï¸ Editar</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


