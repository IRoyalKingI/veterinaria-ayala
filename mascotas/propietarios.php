<?php
// ============================================================
// mascotas/propietarios.php
// Lista todos los propietarios registrados con buscador
// Permite acceder al detalle, editar o agregar nuevos
// ============================================================

$tituloPagina = 'Propietarios';
$iconoPagina  = 'ðŸ‘¤';

require_once __DIR__ . '/../includes/header.php';

$pdo = obtenerConexion();

// â”€â”€ BÃºsqueda por nombre, apellidos o telÃ©fono â”€â”€
$busqueda = trim($_GET['buscar'] ?? '');
$termino  = "%{$busqueda}%";

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.nombre,
        p.apellidos,
        p.telefono,
        p.email,
        COUNT(m.id) AS total_mascotas
    FROM propietarios p
    LEFT JOIN mascotas m ON m.propietario_id = p.id AND m.activo = 1
    WHERE (
        p.nombre    LIKE :termino OR
        p.apellidos LIKE :termino OR
        p.telefono  LIKE :termino OR
        p.email     LIKE :termino
    )
    GROUP BY p.id
    ORDER BY p.apellidos, p.nombre ASC
");
$stmt->execute([':termino' => $termino]);
$propietarios = $stmt->fetchAll();

// Mensaje flash de operaciÃ³n exitosa
$msg = $_GET['msg'] ?? '';
?>

<div class="pagina-titulo">
    <h1>Propietarios registrados</h1>
    <p>Gestiona los datos de los dueÃ±os de las mascotas</p>
</div>

<?php if ($msg === 'creado'): ?>
    <div class="alerta alerta-exito">âœ… Propietario registrado correctamente.</div>
<?php elseif ($msg === 'actualizado'): ?>
    <div class="alerta alerta-exito">âœ… Datos actualizados correctamente.</div>
<?php endif; ?>

<!-- Barra de acciones -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; flex-wrap:wrap; gap:12px;">

    <!-- Buscador -->
    <form method="GET" style="display:flex; gap:8px; flex:1; max-width:400px;">
        <input
            type="text"
            name="buscar"
            placeholder="ðŸ” Buscar por nombre, telÃ©fono o email..."
            value="<?= htmlspecialchars($busqueda) ?>"
            style="flex:1; padding:9px 14px; border:1.5px solid var(--color-borde);
                   border-radius:var(--radio-borde); font-family:inherit; font-size:0.9rem;"
        >
        <button type="submit" class="btn btn-primario" style="width:auto; padding:9px 18px;">Buscar</button>
        <?php if ($busqueda): ?>
            <a href="/veterinaria_ayala/mascotas/propietarios.php" class="btn btn-secundario">âœ•</a>
        <?php endif; ?>
    </form>

    <a href="/veterinaria_ayala/mascotas/propietario_form.php" class="btn btn-primario">
        âž• Nuevo propietario
    </a>
</div>

<!-- Tabla de propietarios -->
<div class="tabla-contenedor">
    <div class="tabla-cabecera">
        <h3>ðŸ‘¤ Propietarios (<?= count($propietarios) ?>)</h3>
    </div>

    <?php if (empty($propietarios)): ?>
        <p style="padding:28px; text-align:center; color:var(--color-texto-suave);">
            <?= $busqueda ? "No se encontraron propietarios con \"" . htmlspecialchars($busqueda) . "\"." : "AÃºn no hay propietarios registrados." ?>
        </p>
    <?php else: ?>
        <table class="tabla-general">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre completo</th>
                    <th>TelÃ©fono</th>
                    <th>Email</th>
                    <th>Mascotas</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($propietarios as $p): ?>
                <tr>
                    <td style="color:var(--color-texto-suave);"><?= $p['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellidos']) ?></strong>
                    </td>
                    <td><?= htmlspecialchars($p['telefono']) ?></td>
                    <td><?= $p['email'] ? htmlspecialchars($p['email']) : '<span style="color:var(--color-texto-suave)">â€”</span>' ?></td>
                    <td>
                        <span class="badge badge-verde"><?= $p['total_mascotas'] ?> mascota<?= $p['total_mascotas'] != 1 ? 's' : '' ?></span>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a href="/veterinaria_ayala/mascotas/index.php?propietario_id=<?= $p['id'] ?>"
                               class="btn btn-secundario btn-sm" title="Ver mascotas">ðŸ¾ Mascotas</a>
                            <a href="/veterinaria_ayala/mascotas/propietario_form.php?id=<?= $p['id'] ?>"
                               class="btn btn-secundario btn-sm" title="Editar">âœï¸</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


