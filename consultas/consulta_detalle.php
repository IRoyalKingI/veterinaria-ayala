<?php
// ============================================================
// consultas/consulta_detalle.php
// Detalle de la consulta mÃ©dica
// Muestra datos generales del paciente, constante fisiolÃ³gicas,
// diagnÃ³stico del historial clÃ­nico, y la receta (tratamientos).
// Cuenta con opciÃ³n para imprimir receta.
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarRol(['admin', 'veterinario']); // Solo admin y veterinario

$pdo = obtenerConexion();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header("Location: /veterinaria_ayala/consultas/index.php");
    exit;
}

// 1. Obtener datos de la Consulta, Mascota y Propietario
$stmtConsulta = $pdo->prepare("
    SELECT
        c.*,
        m.nombre AS mascota_nombre,
        m.especie AS mascota_especie,
        m.raza AS mascota_raza,
        m.sexo AS mascota_sexo,
        m.fecha_nacimiento AS mascota_fecha_nacimiento,
        CONCAT(p.nombre, ' ', p.apellidos) AS propietario_nombre,
        p.telefono AS propietario_telefono,
        p.email AS propietario_email,
        u.nombre AS veterinario_nombre
    FROM consultas c
    JOIN mascotas m ON c.mascota_id = m.id
    JOIN propietarios p ON m.propietario_id = p.id
    JOIN usuarios u ON c.veterinario_id = u.id
    WHERE c.id = :id
    LIMIT 1
");
$stmtConsulta->execute([':id' => $id]);
$consulta = $stmtConsulta->fetch();

if (!$consulta) {
    header("Location: /veterinaria_ayala/consultas/index.php");
    exit;
}

// 2. Obtener Historial ClÃ­nico (DiagnÃ³stico)
$stmtHistorial = $pdo->prepare("
    SELECT * FROM historial_clinico
    WHERE consulta_id = :consulta_id
    LIMIT 1
");
$stmtHistorial->execute([':consulta_id' => $id]);
$historial = $stmtHistorial->fetch();

// 3. Obtener Tratamientos recetados
$stmtTratamientos = $pdo->prepare("
    SELECT * FROM tratamientos
    WHERE consulta_id = :consulta_id
    ORDER BY id ASC
");
$stmtTratamientos->execute([':consulta_id' => $id]);
$tratamientos = $stmtTratamientos->fetchAll();

// Edad de la mascota en el momento actual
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

$tituloPagina = 'Detalle de Consulta #' . $consulta['id'];
$iconoPagina  = 'ðŸ©º';

include __DIR__ . '/../includes/header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
    <div class="pagina-titulo" style="margin:0;">
        <h1>ðŸ©º Consulta MÃ©dica #<?= $consulta['id'] ?></h1>
        <p>Realizada el <?= date('d/m/Y \a \l\a\s H:i', strtotime($consulta['fecha_consulta'])) ?></p>
    </div>
    <div style="display:flex; gap:8px;">
        <button onclick="window.print();" class="btn btn-secundario">ðŸ–¨ï¸ Imprimir Receta / Ficha</button>
        <a href="/veterinaria_ayala/mascotas/mascota_detalle.php?id=<?= $consulta['mascota_id'] ?>" class="btn btn-primario">ðŸ¾ Ficha de Paciente</a>
    </div>
</div>

<!-- ImpresiÃ³n de Estilos para FÃ³rmulas de Receta (Solo Print) -->
<style>
    @media print {
        /* Ocultar barra de navegaciÃ³n, header de app y botones de acciÃ³n */
        .sidebar, .header-top, .btn, .sidebar-enlace, aside, .sidebar-pie, header, footer, a[href*="index.php"] {
            display: none !important;
        }
        .contenido-principal {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .pagina-contenido {
            padding: 0 !important;
        }
        body {
            background: #fff;
            color: #000;
            font-size: 12pt;
        }
        .print-layout {
            display: block !important;
            border: 2px solid #333;
            padding: 20px;
            margin-top: 15px;
            border-radius: 8px;
        }
        .no-print {
            display: none !important;
        }
    }
</style>

<div class="print-layout" style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">

    <!-- FICHA DERECHA / DATOS PACIENTE -->
    <div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:24px;">
        <h3 style="font-size:0.95rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:16px;">
            ðŸ¾ Datos del Paciente y Propietario
        </h3>
        
        <div style="display:flex; flex-direction:column; gap:8px; font-size:0.9rem;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--color-borde); padding-bottom:6px;">
                <span style="color:var(--color-texto-suave);">Mascota:</span>
                <strong><?= htmlspecialchars($consulta['mascota_nombre']) ?> (<?= htmlspecialchars($consulta['mascota_especie']) ?>)</strong>
            </div>
            <?php if ($consulta['mascota_raza']): ?>
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--color-borde); padding-bottom:6px;">
                <span style="color:var(--color-texto-suave);">Raza:</span>
                <span><?= htmlspecialchars($consulta['mascota_raza']) ?></span>
            </div>
            <?php endif; ?>
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--color-borde); padding-bottom:6px;">
                <span style="color:var(--color-texto-suave);">Sexo:</span>
                <span><?= htmlspecialchars($consulta['mascota_sexo']) ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--color-borde); padding-bottom:6px;">
                <span style="color:var(--color-texto-suave);">Edad:</span>
                <span><?= calcularEdad($consulta['mascota_fecha_nacimiento']) ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--color-borde); padding-bottom:6px; margin-top:10px;">
                <span style="color:var(--color-texto-suave);">Propietario:</span>
                <strong><?= htmlspecialchars($consulta['propietario_nombre']) ?></strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--color-borde); padding-bottom:6px;">
                <span style="color:var(--color-texto-suave);">TelÃ©fono:</span>
                <span><?= htmlspecialchars($consulta['propietario_telefono']) ?></span>
            </div>
            <?php if ($consulta['propietario_email']): ?>
            <div style="display:flex; justify-content:space-between; border-bottom:1px solid var(--color-borde); padding-bottom:6px;">
                <span style="color:var(--color-texto-suave);">Email:</span>
                <span><?= htmlspecialchars($consulta['propietario_email']) ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CONSTANTES FISIOLÃ“GICAS -->
    <div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:24px;">
        <h3 style="font-size:0.95rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:16px;">
            ðŸ“Š Constantes FisiolÃ³gicas en Consulta
        </h3>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div style="text-align:center; padding:12px; background:var(--color-fondo); border-radius:var(--radio-borde);">
                <span style="font-size:0.8rem; color:var(--color-texto-suave); display:block; margin-bottom:4px;">Peso</span>
                <span style="font-size:1.3rem; font-weight:700; color:var(--color-texto);"><?= $consulta['peso_kg'] ? number_format($consulta['peso_kg'], 1) . ' kg' : 'â€”' ?></span>
            </div>
            <div style="text-align:center; padding:12px; background:var(--color-fondo); border-radius:var(--radio-borde);">
                <span style="font-size:0.8rem; color:var(--color-texto-suave); display:block; margin-bottom:4px;">Temperatura</span>
                <span style="font-size:1.3rem; font-weight:700; color:var(--color-texto);"><?= $consulta['temperatura_c'] ? $consulta['temperatura_c'] . ' Â°C' : 'â€”' ?></span>
            </div>
            <div style="text-align:center; padding:12px; background:var(--color-fondo); border-radius:var(--radio-borde); grid-column:span 2;">
                <span style="font-size:0.8rem; color:var(--color-texto-suave); display:block; margin-bottom:4px;">Frecuencia CardÃ­aca</span>
                <span style="font-size:1.2rem; font-weight:700; color:var(--color-texto);"><?= $consulta['frecuencia_cardiaca'] ? $consulta['frecuencia_cardiaca'] . ' lpm' : 'â€”' ?></span>
            </div>
        </div>
    </div>

</div>

<!-- DETALLE MÃ‰DICO (MOTIVO & DIAGNÃ“STICO) -->
<div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px; margin-top:20px;">
    <h3 style="font-size:0.95rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:16px;">
        ðŸ“ EvaluaciÃ³n MÃ©dica
    </h3>

    <div style="margin-bottom:16px;">
        <span style="font-size:0.85rem; font-weight:600; color:var(--color-texto-suave); display:block; margin-bottom:4px;">Motivo de Consulta</span>
        <p style="font-size:0.95rem; line-height:1.6;"><?= nl2br(htmlspecialchars($consulta['motivo'])) ?></p>
    </div>

    <?php if ($consulta['observaciones']): ?>
    <div style="margin-bottom:16px; padding:10px 14px; background:var(--color-fondo); border-radius:6px;">
        <span style="font-size:0.85rem; font-weight:600; color:var(--color-texto-suave); display:block; margin-bottom:4px;">Observaciones de ExploraciÃ³n</span>
        <p style="font-size:0.9rem; line-height:1.5; font-style:italic;"><?= nl2br(htmlspecialchars($consulta['observaciones'])) ?></p>
    </div>
    <?php endif; ?>

    <!-- DiagnÃ³stico e Indicaciones -->
    <?php if ($historial): ?>
    <div style="border-top:1px solid var(--color-borde); padding-top:16px; margin-top:16px; display:grid; grid-template-columns:1fr 1fr; gap:20px;">
        <div>
            <span style="font-size:0.85rem; font-weight:600; color:var(--color-primario); display:block; margin-bottom:4px;">DiagnÃ³stico ClÃ­nico</span>
            <p style="font-size:0.95rem; font-weight:500; line-height:1.6;"><?= nl2br(htmlspecialchars($historial['diagnostico'])) ?></p>
            <div style="margin-top:8px;">
                <span style="font-size:0.8rem; color:var(--color-texto-suave);">PronÃ³stico:</span>
                <span class="badge <?= $historial['pronostico'] === 'Favorable' ? 'badge-verde' : ($historial['pronostico'] === 'Reservado' ? 'badge-amarillo' : 'badge-rojo') ?>">
                    <?= htmlspecialchars($historial['pronostico']) ?>
                </span>
            </div>
        </div>
        <div>
            <span style="font-size:0.85rem; font-weight:600; color:var(--color-texto-suave); display:block; margin-bottom:4px;">Indicaciones de Cuidado (Casa)</span>
            <p style="font-size:0.9rem; line-height:1.6; color:var(--color-texto);"><?= $historial['indicaciones'] ? nl2br(htmlspecialchars($historial['indicaciones'])) : '<em>Ninguna en especÃ­fico.</em>' ?></p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- TRATAMIENTOS RECETADOS -->
<div style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px; margin-top:20px;">
    <h3 style="font-size:0.95rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:16px;">
        ðŸ’Š Receta y Tratamiento Indicado
    </h3>

    <?php if (empty($tratamientos)): ?>
        <p style="color:var(--color-texto-suave); font-style:italic;">No se prescribieron medicamentos en esta consulta.</p>
    <?php else: ?>
        <table class="tabla-general">
            <thead>
                <tr>
                    <th>Medicamento</th>
                    <th>Dosis</th>
                    <th>Frecuencia</th>
                    <th>DuraciÃ³n</th>
                    <th>VÃ­a de Adm.</th>
                    <th>Indicaciones / Notas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tratamientos as $t): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($t['medicamento']) ?></strong></td>
                    <td><?= htmlspecialchars($t['dosis'] ?? 'â€”') ?></td>
                    <td><?= htmlspecialchars($t['frecuencia'] ?? 'â€”') ?></td>
                    <td><?= htmlspecialchars($t['duracion'] ?? 'â€”') ?></td>
                    <td><span class="badge badge-azul"><?= htmlspecialchars($t['via'] ?? 'Oral') ?></span></td>
                    <td><small style="color:var(--color-texto-suave);"><?= htmlspecialchars($t['observaciones'] ?? 'Sin observaciones') ?></small></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- INFORMACIÃ“N DE VETERINARIO & COSTO -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px; padding:15px; background:var(--color-primario-claro); border-radius:var(--radio-borde);">
    <span style="font-size:0.9rem; color:var(--color-primario); font-weight:600;">
        ðŸ©º Veterinario: Dr. <?= htmlspecialchars($consulta['veterinario_nombre']) ?>
    </span>
    <span style="font-size:1.1rem; font-weight:700; color:var(--color-primario);">
        Total Consulta: $<?= number_format($consulta['costo'], 2) ?>
    </span>
</div>

<div class="no-print" style="margin-top:20px; display:flex; gap:10px;">
    <a href="/veterinaria_ayala/consultas/index.php" class="btn btn-secundario">â† Volver a consultas</a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


