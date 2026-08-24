<?php
// ============================================================
// dashboard/index.php
// Panel principal del sistema (post-login)
//
// Muestra estadÃ­sticas generales y un resumen de actividad
// reciente. El contenido varÃ­a segÃºn el rol del usuario.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarSesion(); // Requiere sesiÃ³n activa

$pdo     = obtenerConexion();
$usuario = obtenerUsuarioActual();

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// Consultas de estadÃ­sticas generales
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€

// Total de mascotas registradas y activas
$totalMascotas = $pdo->query("SELECT COUNT(*) FROM mascotas WHERE activo = 1")->fetchColumn();

// Total de propietarios registrados
$totalPropietarios = $pdo->query("SELECT COUNT(*) FROM propietarios")->fetchColumn();

// Consultas realizadas en el mes actual
$totalConsultasMes = $pdo->query("
    SELECT COUNT(*) FROM consultas
    WHERE MONTH(fecha_consulta) = MONTH(CURDATE())
    AND   YEAR(fecha_consulta)  = YEAR(CURDATE())
")->fetchColumn();

// Citas pendientes (desde hoy en adelante)
$citasPendientes = $pdo->query("
    SELECT COUNT(*) FROM citas
    WHERE estado = 'pendiente'
    AND   fecha_cita >= CURDATE()
")->fetchColumn();

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// PrÃ³ximas citas (mÃ¡ximo 5)
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$proximasCitas = $pdo->query("
    SELECT
        c.fecha_cita,
        c.motivo,
        c.estado,
        m.nombre  AS mascota_nombre,
        m.especie AS mascota_especie,
        CONCAT(p.nombre, ' ', p.apellidos) AS propietario_nombre
    FROM citas c
    JOIN mascotas   m ON c.mascota_id    = m.id
    JOIN propietarios p ON m.propietario_id = p.id
    WHERE c.estado IN ('pendiente', 'confirmada')
    AND   c.fecha_cita >= NOW()
    ORDER BY c.fecha_cita ASC
    LIMIT 5
")->fetchAll();

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// Ãšltimas consultas (mÃ¡ximo 5)
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$ultimasConsultas = $pdo->query("
    SELECT
        con.fecha_consulta,
        con.motivo,
        m.nombre  AS mascota_nombre,
        m.especie AS mascota_especie,
        CONCAT(u.nombre) AS veterinario_nombre
    FROM consultas con
    JOIN mascotas m ON con.mascota_id     = m.id
    JOIN usuarios u ON con.veterinario_id = u.id
    ORDER BY con.fecha_consulta DESC
    LIMIT 5
")->fetchAll();

// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// Variables para header.php
// â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$tituloPagina = 'Dashboard';
$iconoPagina  = 'ðŸ ';

include __DIR__ . '/../includes/header.php';
?>

<!-- Saludo personalizado -->
<div class="pagina-titulo">
    <h1>Â¡Bienvenido, <?= htmlspecialchars(explode(' ', $usuario['nombre'])[0]) ?>! ðŸ‘‹</h1>
    <p>AquÃ­ tienes un resumen del dÃ­a â€” <?= date('d \d\e F \d\e Y', strtotime('today')) ?></p>
</div>

<!-- â”€â”€ EstadÃ­sticas principales â”€â”€ -->
<div class="stats-grid">

    <div class="stat-card">
        <div class="stat-icono">ðŸ¾</div>
        <div class="stat-info">
            <div class="numero"><?= $totalMascotas ?></div>
            <div class="etiqueta">Mascotas registradas</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icono">ðŸ‘¤</div>
        <div class="stat-info">
            <div class="numero"><?= $totalPropietarios ?></div>
            <div class="etiqueta">Propietarios</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icono">ðŸ©º</div>
        <div class="stat-info">
            <div class="numero"><?= $totalConsultasMes ?></div>
            <div class="etiqueta">Consultas este mes</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icono">ðŸ“…</div>
        <div class="stat-info">
            <div class="numero"><?= $citasPendientes ?></div>
            <div class="etiqueta">Citas pendientes</div>
        </div>
    </div>

</div>

<!-- â”€â”€ Grilla inferior: prÃ³ximas citas + Ãºltimas consultas â”€â”€ -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">

    <!-- PRÃ“XIMAS CITAS -->
    <div class="tabla-contenedor">
        <div class="tabla-cabecera">
            <h3>ðŸ“… PrÃ³ximas citas</h3>
            <a href="/veterinaria_ayala/citas/index.php" class="btn btn-secundario btn-sm">Ver todas</a>
        </div>

        <?php if (empty($proximasCitas)): ?>
            <p style="padding:20px; color:var(--color-texto-suave); text-align:center;">
                No hay citas prÃ³ximas agendadas.
            </p>
        <?php else: ?>
            <table class="tabla-general">
                <thead>
                    <tr>
                        <th>Mascota</th>
                        <th>Fecha</th>
                        <th>Motivo</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proximasCitas as $cita): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($cita['mascota_nombre']) ?></strong><br>
                            <small style="color:var(--color-texto-suave)">
                                <?= htmlspecialchars($cita['propietario_nombre']) ?>
                            </small>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($cita['fecha_cita'])) ?></td>
                        <td><?= htmlspecialchars($cita['motivo']) ?></td>
                        <td>
                            <?php
                            $badgeCita = match($cita['estado']) {
                                'pendiente'  => 'badge-amarillo',
                                'confirmada' => 'badge-azul',
                                'realizada'  => 'badge-verde',
                                'cancelada'  => 'badge-rojo',
                                default      => 'badge-gris',
                            };
                            ?>
                            <span class="badge <?= $badgeCita ?>">
                                <?= ucfirst($cita['estado']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- ÃšLTIMAS CONSULTAS -->
    <div class="tabla-contenedor">
        <div class="tabla-cabecera">
            <h3>ðŸ©º Ãšltimas consultas</h3>
            <?php if (in_array($usuario['rol'], ['admin', 'veterinario'])): ?>
                <a href="/veterinaria_ayala/consultas/index.php" class="btn btn-secundario btn-sm">Ver todas</a>
            <?php endif; ?>
        </div>

        <?php if (empty($ultimasConsultas)): ?>
            <p style="padding:20px; color:var(--color-texto-suave); text-align:center;">
                No hay consultas registradas aÃºn.
            </p>
        <?php else: ?>
            <table class="tabla-general">
                <thead>
                    <tr>
                        <th>Mascota</th>
                        <th>Fecha</th>
                        <th>Motivo</th>
                        <th>Veterinario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimasConsultas as $consulta): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($consulta['mascota_nombre']) ?></strong><br>
                            <small style="color:var(--color-texto-suave)">
                                <?= htmlspecialchars($consulta['mascota_especie']) ?>
                            </small>
                        </td>
                        <td><?= date('d/m/Y', strtotime($consulta['fecha_consulta'])) ?></td>
                        <td><?= htmlspecialchars($consulta['motivo']) ?></td>
                        <td><?= htmlspecialchars($consulta['veterinario_nombre']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


