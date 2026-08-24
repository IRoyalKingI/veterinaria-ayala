<?php
// ============================================================
// mascotas/mascota_detalle.php
// Perfil completo de una mascota:
//   - Datos generales
//   - Historial de consultas
//   - Vacunas aplicadas
//   - PrÃ³ximas citas
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarSesion();

$pdo = obtenerConexion();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header("Location: /veterinaria_ayala/mascotas/index.php");
    exit;
}

// Carga la mascota y su propietario
$stmt = $pdo->prepare("
    SELECT
        m.*,
        CONCAT(p.nombre,' ',p.apellidos) AS propietario_nombre,
        p.telefono   AS propietario_telefono,
        p.email      AS propietario_email,
        p.direccion  AS propietario_direccion,
        p.id         AS propietario_id
    FROM mascotas m
    JOIN propietarios p ON m.propietario_id = p.id
    WHERE m.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$mascota = $stmt->fetch();

if (!$mascota) {
    header("Location: /veterinaria_ayala/mascotas/index.php");
    exit;
}

// Consultas de la mascota (Ãºltimas 10)
$consultas = $pdo->prepare("
    SELECT
        c.id,
        c.fecha_consulta,
        c.motivo,
        c.peso_kg,
        c.temperatura_c,
        c.costo,
        u.nombre AS veterinario
    FROM consultas c
    JOIN usuarios u ON c.veterinario_id = u.id
    WHERE c.mascota_id = :id
    ORDER BY c.fecha_consulta DESC
    LIMIT 10
");
$consultas->execute([':id' => $id]);
$consultas = $consultas->fetchAll();

// Vacunas aplicadas
$vacunas = $pdo->prepare("
    SELECT
        va.fecha_aplicacion,
        va.proxima_dosis,
        va.lote,
        v.nombre AS vacuna_nombre,
        u.nombre AS veterinario
    FROM vacunaciones va
    JOIN vacunas   v ON va.vacuna_id      = v.id
    JOIN usuarios  u ON va.veterinario_id = u.id
    WHERE va.mascota_id = :id
    ORDER BY va.fecha_aplicacion DESC
");
$vacunas->execute([':id' => $id]);
$vacunas = $vacunas->fetchAll();

// PrÃ³ximas citas
$citas = $pdo->prepare("
    SELECT
        c.fecha_cita,
        c.motivo,
        c.estado,
        u.nombre AS veterinario
    FROM citas c
    JOIN usuarios u ON c.veterinario_id = u.id
    WHERE c.mascota_id = :id
      AND c.fecha_cita >= NOW()
      AND c.estado IN ('pendiente','confirmada')
    ORDER BY c.fecha_cita ASC
    LIMIT 5
");
$citas->execute([':id' => $id]);
$citas = $citas->fetchAll();

// Calcula la edad
function calcularEdad(?string $fecha): string {
    if (!$fecha) return 'Desconocida';
    $nac  = new DateTime($fecha);
    $hoy  = new DateTime();
    $diff = $hoy->diff($nac);
    $partes = [];
    if ($diff->y)  $partes[] = $diff->y  . ' aÃ±o'  . ($diff->y  > 1 ? 's' : '');
    if ($diff->m)  $partes[] = $diff->m  . ' mes'  . ($diff->m  > 1 ? 'es' : '');
    return $partes ? implode(' y ', $partes) : 'Menos de 1 mes';
}

$msg = $_GET['msg'] ?? '';
$tituloPagina = 'Perfil de ' . $mascota['nombre'];
$iconoPagina  = 'ðŸ¾';

include __DIR__ . '/../includes/header.php';
?>

<!-- Mensajes flash -->
<?php if ($msg === 'creado'): ?>
    <div class="alerta alerta-exito">âœ… Mascota registrada correctamente.</div>
<?php elseif ($msg === 'actualizado'): ?>
    <div class="alerta alerta-exito">âœ… Datos actualizados correctamente.</div>
<?php endif; ?>

<!-- Encabezado de perfil -->
<div style="display:flex; justify-content:space-between; align-items:flex-start;
            flex-wrap:wrap; gap:16px; margin-bottom:24px;">
    <div>
        <div style="display:flex; align-items:center; gap:14px;">
            <!-- Avatar de la mascota -->
            <div style="width:68px; height:68px; border-radius:50%;
                        background:var(--color-primario-claro);
                        display:flex; align-items:center; justify-content:center;
                        font-size:2rem; flex-shrink:0;">
                <?= match(strtolower($mascota['especie'])) {
                    'perro'   => 'ðŸ•',
                    'gato'    => 'ðŸˆ',
                    'ave'     => 'ðŸ¦',
                    'conejo'  => 'ðŸ‡',
                    'hÃ¡mster', 'hamster' => 'ðŸ¹',
                    'reptil'  => 'ðŸ¦Ž',
                    default   => 'ðŸ¾'
                } ?>
            </div>
            <div>
                <h1 style="font-size:1.6rem; margin-bottom:4px;">
                    <?= htmlspecialchars($mascota['nombre']) ?>
                    <?php if (!$mascota['activo']): ?>
                        <span class="badge badge-rojo" style="font-size:0.8rem; vertical-align:middle;">Baja</span>
                    <?php endif; ?>
                </h1>
                <p style="color:var(--color-texto-suave);">
                    <?= htmlspecialchars($mascota['especie']) ?>
                    <?= $mascota['raza'] ? ' Â· ' . htmlspecialchars($mascota['raza']) : '' ?>
                    Â· <?= htmlspecialchars($mascota['sexo']) ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Acciones rÃ¡pidas -->
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <?php if (in_array($usuario['rol'], ['admin', 'veterinario'])): ?>
            <a href="/veterinaria_ayala/consultas/consulta_form.php?mascota_id=<?= $id ?>"
               class="btn btn-primario">ðŸ©º Nueva consulta</a>
            <a href="/veterinaria_ayala/vacunas/vacunacion_form.php?mascota_id=<?= $id ?>"
               class="btn btn-secundario">ðŸ’‰ Registrar vacuna</a>
        <?php endif; ?>
        <a href="/veterinaria_ayala/citas/cita_form.php?mascota_id=<?= $id ?>"
           class="btn btn-secundario">ðŸ“… Agendar cita</a>
        <a href="/veterinaria_ayala/mascotas/mascota_form.php?id=<?= $id ?>"
           class="btn btn-secundario">âœï¸ Editar</a>
    </div>
</div>

<!-- Grilla principal de info -->
<div style="display:grid; grid-template-columns:340px 1fr; gap:20px; align-items:start;">

    <!-- Columna izquierda: datos personales -->
    <div style="display:flex; flex-direction:column; gap:20px;">

        <!-- Ficha de la mascota -->
        <div style="background:var(--color-blanco); border-radius:var(--radio-borde);
                    box-shadow:var(--sombra); padding:24px;">
            <h3 style="font-size:0.95rem; color:var(--color-primario);
                       border-bottom:2px solid var(--color-primario-claro);
                       padding-bottom:8px; margin-bottom:16px;">
                ðŸ“‹ Ficha del paciente
            </h3>
            <?php
            $ficha = [
                'Edad'           => calcularEdad($mascota['fecha_nacimiento']),
                'Fecha nac.'     => $mascota['fecha_nacimiento']
                                    ? date('d/m/Y', strtotime($mascota['fecha_nacimiento'])) : 'â€”',
                'Color / Pelaje' => $mascota['color']    ?: 'â€”',
                'Peso actual'    => $mascota['peso_kg']  ? number_format($mascota['peso_kg'], 2) . ' kg' : 'â€”',
                'Esterilizado'   => $mascota['esterilizado'] ? 'âœ… SÃ­' : 'âŒ No',
            ];
            foreach ($ficha as $etiq => $val):
            ?>
                <div style="display:flex; justify-content:space-between;
                            padding:8px 0; border-bottom:1px solid var(--color-borde);">
                    <span style="color:var(--color-texto-suave); font-size:0.87rem;"><?= $etiq ?></span>
                    <span style="font-weight:500; font-size:0.87rem;"><?= $val ?></span>
                </div>
            <?php endforeach; ?>

            <?php if ($mascota['observaciones']): ?>
                <div style="margin-top:14px;">
                    <p style="font-size:0.82rem; color:var(--color-texto-suave); margin-bottom:4px;">âš ï¸ Observaciones</p>
                    <p style="font-size:0.875rem; background:var(--color-fondo);
                               padding:10px 12px; border-radius:6px; line-height:1.5;">
                        <?= nl2br(htmlspecialchars($mascota['observaciones'])) ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Datos del propietario -->
        <div style="background:var(--color-blanco); border-radius:var(--radio-borde);
                    box-shadow:var(--sombra); padding:24px;">
            <h3 style="font-size:0.95rem; color:var(--color-primario);
                       border-bottom:2px solid var(--color-primario-claro);
                       padding-bottom:8px; margin-bottom:16px;">
                ðŸ‘¤ Propietario
            </h3>
            <?php
            $datosP = [
                'Nombre'    => $mascota['propietario_nombre'],
                'TelÃ©fono'  => $mascota['propietario_telefono'],
                'Email'     => $mascota['propietario_email']    ?: 'â€”',
                'DirecciÃ³n' => $mascota['propietario_direccion'] ?: 'â€”',
            ];
            foreach ($datosP as $etiq => $val):
            ?>
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap;
                            padding:8px 0; border-bottom:1px solid var(--color-borde); gap:6px;">
                    <span style="color:var(--color-texto-suave); font-size:0.87rem;"><?= $etiq ?></span>
                    <span style="font-weight:500; font-size:0.87rem; text-align:right;"><?= htmlspecialchars($val) ?></span>
                </div>
            <?php endforeach; ?>
            <div style="margin-top:14px;">
                <a href="/veterinaria_ayala/mascotas/propietario_form.php?id=<?= $mascota['propietario_id'] ?>"
                   class="btn btn-secundario btn-sm">âœï¸ Editar propietario</a>
            </div>
        </div>

        <!-- PrÃ³ximas citas -->
        <?php if (!empty($citas)): ?>
        <div style="background:var(--color-blanco); border-radius:var(--radio-borde);
                    box-shadow:var(--sombra); padding:24px;">
            <h3 style="font-size:0.95rem; color:var(--color-primario);
                       border-bottom:2px solid var(--color-primario-claro);
                       padding-bottom:8px; margin-bottom:16px;">
                ðŸ“… PrÃ³ximas citas
            </h3>
            <?php foreach ($citas as $cita): ?>
                <div style="padding:10px 0; border-bottom:1px solid var(--color-borde);">
                    <div style="font-weight:500; font-size:0.87rem;">
                        <?= date('d/m/Y H:i', strtotime($cita['fecha_cita'])) ?>
                        <?php
                        $bc = match($cita['estado']) {
                            'pendiente'  => 'badge-amarillo',
                            'confirmada' => 'badge-azul',
                            default      => 'badge-gris'
                        };
                        ?>
                        <span class="badge <?= $bc ?>" style="margin-left:8px;"><?= ucfirst($cita['estado']) ?></span>
                    </div>
                    <div style="font-size:0.82rem; color:var(--color-texto-suave); margin-top:2px;">
                        <?= htmlspecialchars($cita['motivo']) ?> Â· Dr. <?= htmlspecialchars($cita['veterinario']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>

    <!-- Columna derecha: historial y vacunas -->
    <div style="display:flex; flex-direction:column; gap:20px;">

        <!-- Historial de consultas -->
        <div class="tabla-contenedor">
            <div class="tabla-cabecera">
                <h3>ðŸ©º Historial de consultas (<?= count($consultas) ?>)</h3>
                <?php if (in_array($usuario['rol'], ['admin','veterinario'])): ?>
                    <a href="/veterinaria_ayala/consultas/consulta_form.php?mascota_id=<?= $id ?>"
                       class="btn btn-primario btn-sm">âž• Nueva</a>
                <?php endif; ?>
            </div>

            <?php if (empty($consultas)): ?>
                <p style="padding:20px; color:var(--color-texto-suave); text-align:center;">
                    No hay consultas registradas aÃºn.
                </p>
            <?php else: ?>
                <table class="tabla-general">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Motivo</th>
                            <th>Peso</th>
                            <th>Temp.</th>
                            <th>Veterinario</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($consultas as $c): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($c['fecha_consulta'])) ?></td>
                            <td><?= htmlspecialchars($c['motivo']) ?></td>
                            <td><?= $c['peso_kg'] ? number_format($c['peso_kg'], 1) . ' kg' : 'â€”' ?></td>
                            <td><?= $c['temperatura_c'] ? $c['temperatura_c'] . 'Â°C' : 'â€”' ?></td>
                            <td><?= htmlspecialchars($c['veterinario']) ?></td>
                            <td>
                                <a href="/veterinaria_ayala/consultas/consulta_detalle.php?id=<?= $c['id'] ?>"
                                   class="btn btn-secundario btn-sm">ðŸ‘ï¸ Ver</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Vacunas aplicadas -->
        <div class="tabla-contenedor">
            <div class="tabla-cabecera">
                <h3>ðŸ’‰ Vacunas aplicadas (<?= count($vacunas) ?>)</h3>
                <?php if (in_array($usuario['rol'], ['admin','veterinario'])): ?>
                    <a href="/veterinaria_ayala/vacunas/vacunacion_form.php?mascota_id=<?= $id ?>"
                       class="btn btn-primario btn-sm">âž• Registrar</a>
                <?php endif; ?>
            </div>

            <?php if (empty($vacunas)): ?>
                <p style="padding:20px; color:var(--color-texto-suave); text-align:center;">
                    No hay vacunas registradas aÃºn.
                </p>
            <?php else: ?>
                <table class="tabla-general">
                    <thead>
                        <tr>
                            <th>Vacuna</th>
                            <th>Fecha aplicaciÃ³n</th>
                            <th>PrÃ³xima dosis</th>
                            <th>Lote</th>
                            <th>AplicÃ³</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vacunas as $v): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($v['vacuna_nombre']) ?></strong></td>
                            <td><?= date('d/m/Y', strtotime($v['fecha_aplicacion'])) ?></td>
                            <td>
                                <?php if ($v['proxima_dosis']): ?>
                                    <?php
                                    $hoy       = new DateTime();
                                    $proxima   = new DateTime($v['proxima_dosis']);
                                    $diasRest  = (int)$hoy->diff($proxima)->format('%r%a');
                                    $clase     = $diasRest < 0 ? 'badge-rojo' : ($diasRest <= 30 ? 'badge-amarillo' : 'badge-verde');
                                    ?>
                                    <span class="badge <?= $clase ?>">
                                        <?= date('d/m/Y', strtotime($v['proxima_dosis'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:var(--color-texto-suave);">â€”</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $v['lote'] ? htmlspecialchars($v['lote']) : 'â€”' ?></td>
                            <td><?= htmlspecialchars($v['veterinario']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- Volver al listado -->
<div style="margin-top:20px;">
    <a href="/veterinaria_ayala/mascotas/index.php" class="btn btn-secundario">â† Volver al listado</a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


