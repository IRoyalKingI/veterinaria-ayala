<?php
// ============================================================
// vacunas/index.php
// GestiÃ³n de Vacunas: CatÃ¡logo de vacunas y registro
// de dosis aplicadas a los pacientes (vacunaciones).
// ============================================================

$tituloPagina = 'Control de Vacunas';
$iconoPagina  = 'ðŸ’‰';

require_once __DIR__ . '/../includes/header.php';
verificarRol(['admin', 'veterinario']); // Solo admin y veterinarios

$pdo = obtenerConexion();
$usuario = obtenerUsuarioActual();

// Capturar tab seleccionada (por defecto 'aplicaciones')
$tab = $_GET['tab'] ?? 'aplicaciones';

// Mensajes flash
$msg = $_GET['msg'] ?? '';

// â”€â”€ CONSULTAS DE TAB: HISTORIAL DE APLICACIONES â”€â”€
$busquedaApp = trim($_GET['buscar_app'] ?? '');
$terminoApp  = "%{$busquedaApp}%";

$stmtApp = $pdo->prepare("
    SELECT
        va.id,
        va.fecha_aplicacion,
        va.proxima_dosis,
        va.lote,
        va.observaciones,
        v.nombre AS vacuna_nombre,
        m.nombre AS mascota_nombre,
        m.especie AS mascota_especie,
        m.id AS mascota_id,
        u.nombre AS veterinario_nombre
    FROM vacunaciones va
    JOIN vacunas v ON va.vacuna_id = v.id
    JOIN mascotas m ON va.mascota_id = m.id
    JOIN usuarios u ON va.veterinario_id = u.id
    WHERE (
        v.nombre LIKE :termino OR
        m.nombre LIKE :termino OR
        u.nombre LIKE :termino
    )
    ORDER BY va.fecha_aplicacion DESC
    LIMIT 100
");
$stmtApp->execute([':termino' => $terminoApp]);
$aplicaciones = $stmtApp->fetchAll();


// â”€â”€ CONSULTAS DE TAB: CATÃLOGO DE VACUNAS â”€â”€
$busquedaCat = trim($_GET['buscar_cat'] ?? '');
$terminoCat  = "%{$busquedaCat}%";

$stmtCat = $pdo->prepare("
    SELECT * FROM vacunas
    WHERE (nombre LIKE :termino OR descripcion LIKE :termino OR especie LIKE :termino)
    ORDER BY especie ASC, nombre ASC
");
$stmtCat->execute([':termino' => $terminoCat]);
$catalogo = $stmtCat->fetchAll();
?>

<div class="pagina-titulo">
    <h1>ðŸ’‰ Control y GestiÃ³n de Vacunas</h1>
    <p>Registra las vacunas aplicadas a los pacientes y gestiona el catÃ¡logo de biolÃ³gicos disponibles.</p>
</div>

<?php if ($msg === 'vacuna_creada'): ?>
    <div class="alerta alerta-exito">âœ… Vacuna aÃ±adida al catÃ¡logo correctamente.</div>
<?php elseif ($msg === 'vacuna_actualizada'): ?>
    <div class="alerta alerta-exito">âœ… Datos de la vacuna actualizados.</div>
<?php elseif ($msg === 'aplicacion_creada'): ?>
    <div class="alerta alerta-exito">âœ… VacunaciÃ³n registrada con Ã©xito.</div>
<?php endif; ?>

<!-- Tabs de navegaciÃ³n -->
<div style="display:flex; border-bottom:2px solid var(--color-borde); margin-bottom:20px; gap:4px;">
    <a href="?tab=aplicaciones"
       style="padding:10px 20px; font-weight:600; font-size:0.95rem; border-bottom: 3px solid <?= $tab === 'aplicaciones' ? 'var(--color-primario)' : 'transparent' ?>;
              color: <?= $tab === 'aplicaciones' ? 'var(--color-primario)' : 'var(--color-texto-suave)' ?>; text-decoration:none;">
        ðŸ“‹ Historial de Aplicaciones
    </a>
    <a href="?tab=catalogo"
       style="padding:10px 20px; font-weight:600; font-size:0.95rem; border-bottom: 3px solid <?= $tab === 'catalogo' ? 'var(--color-primario)' : 'transparent' ?>;
              color: <?= $tab === 'catalogo' ? 'var(--color-primario)' : 'var(--color-texto-suave)' ?>; text-decoration:none;">
        ðŸ“¦ CatÃ¡logo de Vacunas
    </a>
</div>

<!-- ============================================ -->
<!-- CONTENIDO: HISTORIAL DE APLICACIONES -->
<!-- ============================================ -->
<?php if ($tab === 'aplicaciones'): ?>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; flex-wrap:wrap; gap:12px;">
        <form method="GET" style="display:flex; gap:8px; flex:1; max-width:400px;">
            <input type="hidden" name="tab" value="aplicaciones">
            <input
                type="text"
                name="buscar_app"
                placeholder="ðŸ” Buscar por vacuna, mascota o veterinario..."
                value="<?= htmlspecialchars($busquedaApp) ?>"
                style="flex:1; padding:9px 14px; border:1.5px solid var(--color-borde);
                       border-radius:var(--radio-borde); font-family:inherit; font-size:0.9rem;"
            >
            <button type="submit" class="btn btn-primario" style="width:auto; padding:9px 18px;">Buscar</button>
            <?php if ($busquedaApp): ?>
                <a href="?tab=aplicaciones" class="btn btn-secundario">âœ•</a>
            <?php endif; ?>
        </form>

        <a href="/veterinaria_ayala/vacunas/vacunacion_form.php" class="btn btn-primario">
            ðŸ’‰ Registrar VacunaciÃ³n
        </a>
    </div>

    <div class="tabla-contenedor">
        <div class="tabla-cabecera">
            <h3>ðŸ“‹ Registro de Vacunaciones Aplicadas (<?= count($aplicaciones) ?>)</h3>
        </div>

        <?php if (empty($aplicaciones)): ?>
            <p style="padding:28px; text-align:center; color:var(--color-texto-suave);">
                <?= $busquedaApp ? "No se encontraron registros de vacunaciÃ³n." : "AÃºn no se han registrado vacunas aplicadas." ?>
            </p>
        <?php else: ?>
            <table class="tabla-general">
                <thead>
                    <tr>
                        <th>Fecha AplicaciÃ³n</th>
                        <th>Paciente</th>
                        <th>Vacuna</th>
                        <th>PrÃ³xima Dosis / Refuerzo</th>
                        <th>Lote</th>
                        <th>Veterinario</th>
                        <th>Notas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aplicaciones as $app): ?>
                    <tr>
                        <td><strong><?= date('d/m/Y', strtotime($app['fecha_aplicacion'])) ?></strong></td>
                        <td>
                            <a href="/veterinaria_ayala/mascotas/mascota_detalle.php?id=<?= $app['mascota_id'] ?>" style="font-weight:600;">
                                <?= htmlspecialchars($app['mascota_nombre']) ?>
                            </a><br>
                            <small style="color:var(--color-texto-suave);"><?= htmlspecialchars($app['mascota_especie']) ?></small>
                        </td>
                        <td><strong><?= htmlspecialchars($app['vacuna_nombre']) ?></strong></td>
                        <td>
                            <?php if ($app['proxima_dosis']): ?>
                                <?php
                                $fechaProxima = new DateTime($app['proxima_dosis']);
                                $hoy = new DateTime();
                                $diasRestantes = (int)$hoy->diff($fechaProxima)->format('%r%a');

                                if ($diasRestantes < 0) {
                                    $badgeClase = 'badge-rojo';
                                } elseif ($diasRestantes <= 15) {
                                    $badgeClase = 'badge-amarillo';
                                } else {
                                    $badgeClase = 'badge-verde';
                                }
                                ?>
                                <span class="badge <?= $badgeClase ?>">
                                    <?= date('d/m/Y', strtotime($app['proxima_dosis'])) ?>
                                </span>
                            <?php else: ?>
                                <span style="color:var(--color-texto-suave);">â€” (Ãšnica dosis)</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars($app['lote'] ?? 'â€”') ?></code></td>
                        <td><?= htmlspecialchars($app['veterinario_nombre']) ?></td>
                        <td><small style="color:var(--color-texto-suave);"><?= htmlspecialchars($app['observaciones'] ?? 'â€”') ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- ============================================ -->
<!-- CONTENIDO: CATÃLOGO DE VACUNAS -->
<!-- ============================================ -->
<?php if ($tab === 'catalogo'): ?>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; flex-wrap:wrap; gap:12px;">
        <form method="GET" style="display:flex; gap:8px; flex:1; max-width:400px;">
            <input type="hidden" name="tab" value="catalogo">
            <input
                type="text"
                name="buscar_cat"
                placeholder="ðŸ” Buscar vacuna por nombre o descripciÃ³n..."
                value="<?= htmlspecialchars($busquedaCat) ?>"
                style="flex:1; padding:9px 14px; border:1.5px solid var(--color-borde);
                       border-radius:var(--radio-borde); font-family:inherit; font-size:0.9rem;"
            >
            <button type="submit" class="btn btn-primario" style="width:auto; padding:9px 18px;">Buscar</button>
            <?php if ($busquedaCat): ?>
                <a href="?tab=catalogo" class="btn btn-secundario">âœ•</a>
            <?php endif; ?>
        </form>

        <?php if ($usuario['rol'] === 'admin'): ?>
            <a href="/veterinaria_ayala/vacunas/vacuna_form.php" class="btn btn-primario">
                âž• AÃ±adir Vacuna
            </a>
        <?php endif; ?>
    </div>

    <div class="tabla-contenedor">
        <div class="tabla-cabecera">
            <h3>ðŸ“¦ CatÃ¡logo de Vacunas Registradas (<?= count($catalogo) ?>)</h3>
        </div>

        <?php if (empty($catalogo)): ?>
            <p style="padding:28px; text-align:center; color:var(--color-texto-suave);">
                <?= $busquedaCat ? "No se encontraron vacunas en el catÃ¡logo." : "AÃºn no hay vacunas dadas de alta en el catÃ¡logo." ?>
            </p>
        <?php else: ?>
            <table class="tabla-general">
                <thead>
                    <tr>
                        <th>Nombre de Vacuna</th>
                        <th>Especie a la que aplica</th>
                        <th>DescripciÃ³n</th>
                        <th>Estado</th>
                        <?php if ($usuario['rol'] === 'admin'): ?>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($catalogo as $v): ?>
                    <tr style="<?= !$v['activo'] ? 'opacity:0.55;' : '' ?>">
                        <td><strong><?= htmlspecialchars($v['nombre']) ?></strong></td>
                        <td>
                            <span class="badge badge-azul">
                                <?= $v['especie'] ? htmlspecialchars($v['especie']) : 'Cualquiera' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($v['descripcion'] ?? 'â€”') ?></td>
                        <td>
                            <span class="badge <?= $v['activo'] ? 'badge-verde' : 'badge-rojo' ?>">
                                <?= $v['activo'] ? 'Disponible' : 'Inactiva' ?>
                            </span>
                        </td>
                        <?php if ($usuario['rol'] === 'admin'): ?>
                            <td>
                                <a href="/veterinaria_ayala/vacunas/vacuna_form.php?id=<?= $v['id'] ?>"
                                   class="btn btn-secundario btn-sm">âœï¸ Editar</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>


