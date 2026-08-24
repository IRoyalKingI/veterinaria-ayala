<?php
// ============================================================
// reportes/index.php
// Reportes Administrativos del Sistema
// Genera mÃ©tricas clave, totales de ingreso por rango de fechas,
// distribuciÃ³n de especies, y estadÃ­sticas de citas.
// ============================================================

$tituloPagina = 'Reportes Administrativos';
$iconoPagina  = 'ðŸ“Š';

require_once __DIR__ . '/../includes/header.php';
verificarRol(['admin', 'recepcionista']); // Solo admin y recepcionista acceden a reportes

$pdo = obtenerConexion();

// â”€â”€ Filtro de Fechas para Ingresos y Consultas â”€â”€
// Por defecto, muestra el mes en curso
$fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fechaFin    = $_GET['fecha_fin']    ?? date('Y-m-t');

// 1. MÃ©tricas de Ingresos y Consultas en Rango de Fechas
$stmtIngresos = $pdo->prepare("
    SELECT
        COUNT(id) AS total_consultas,
        SUM(costo) AS ingresos_totales,
        AVG(costo) AS costo_promedio
    FROM consultas
    WHERE DATE(fecha_consulta) BETWEEN :inicio AND :fin
");
$stmtIngresos->execute([':inicio' => $fechaInicio, ':fin' => $fechaFin]);
$metricasRango = $stmtIngresos->fetch();

// 2. DistribuciÃ³n de Mascotas por Especie
$especiesDistribucion = $pdo->query("
    SELECT especie, COUNT(*) AS total
    FROM mascotas
    WHERE activo = 1
    GROUP BY especie
    ORDER BY total DESC
")->fetchAll();

$totalMascotasActivas = array_sum(array_column($especiesDistribucion, 'total'));

// 3. DistribuciÃ³n de Citas por Estado
$citasEstados = $pdo->query("
    SELECT estado, COUNT(*) AS total
    FROM citas
    GROUP BY estado
    ORDER BY total DESC
")->fetchAll();

$totalCitasHistorial = array_sum(array_column($citasEstados, 'total'));

// 4. Mascotas mÃ¡s Visitadas (Top 5)
$topMascotas = $pdo->query("
    SELECT
        m.nombre AS mascota_nombre,
        m.especie,
        CONCAT(p.nombre, ' ', p.apellidos) AS propietario_nombre,
        COUNT(c.id) AS visitas
    FROM consultas c
    JOIN mascotas m ON c.mascota_id = m.id
    JOIN propietarios p ON m.propietario_id = p.id
    GROUP BY m.id
    ORDER BY visitas DESC
    LIMIT 5
")->fetchAll();
?>

<!-- Estilos exclusivos para ImpresiÃ³n de Reportes -->
<style>
    @media print {
        .sidebar, .header-top, .btn, form, footer, .no-print {
            display: none !important;
        }
        .contenido-principal {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .pagina-contenido {
            padding: 0 !important;
        }
        .reporte-seccion {
            page-break-inside: avoid;
            margin-bottom: 30px;
        }
        body {
            background: #fff;
            color: #000;
        }
    }
    .grafico-barra-bg {
        background: #e9ecef;
        border-radius: 4px;
        height: 10px;
        width: 100%;
        overflow: hidden;
        margin-top: 4px;
    }
    .grafico-barra-progreso {
        background: var(--color-primario);
        height: 100%;
        border-radius: 4px;
    }
</style>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
    <div class="pagina-titulo" style="margin:0;">
        <h1>ðŸ“Š Reportes Administrativos</h1>
        <p>EstadÃ­sticas del rendimiento del negocio, pacientes e ingresos de la clÃ­nica.</p>
    </div>
    <button onclick="window.print();" class="btn btn-secundario">ðŸ–¨ï¸ Imprimir Reporte</button>
</div>

<!-- FILTRO RANGO DE FECHAS (No se imprime) -->
<div class="no-print" style="background:var(--color-blanco); padding:18px 24px; border-radius:var(--radio-borde); box-shadow:var(--sombra); margin-bottom:24px;">
    <form method="GET" style="display:flex; align-items:flex-end; gap:16px; flex-wrap:wrap;">
        <div class="form-grupo" style="margin:0; flex:1; min-width:180px;">
            <label for="fecha_inicio">Fecha Inicio</label>
            <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?= htmlspecialchars($fechaInicio) ?>">
        </div>
        <div class="form-grupo" style="margin:0; flex:1; min-width:180px;">
            <label for="fecha_fin">Fecha Fin</label>
            <input type="date" id="fecha_fin" name="fecha_fin" value="<?= htmlspecialchars($fechaFin) ?>">
        </div>
        <button type="submit" class="btn btn-primario" style="width:auto; padding:11px 24px; height:42px;">ðŸ“Š Actualizar Reporte</button>
    </form>
</div>

<!-- ============================================ -->
<!-- MÃ‰TRICAS DE INGRESOS Y ATENCIÃ“N -->
<!-- ============================================ -->
<div class="reporte-seccion" style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px; margin-bottom:24px;">
    <h3 style="font-size:1.1rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:20px;">
        ðŸ’µ MÃ©tricas Financieras y Consultas (Periodo Seleccionado)
    </h3>
    <p style="font-size:0.875rem; color:var(--color-texto-suave); margin-bottom:20px;">
        Mostrando datos del **<?= date('d/m/Y', strtotime($fechaInicio)) ?>** al **<?= date('d/m/Y', strtotime($fechaFin)) ?>**
    </p>

    <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:20px;">
        <!-- Consultas realizadas -->
        <div style="padding:20px; background:var(--color-fondo); border-radius:var(--radio-borde); border-left:4px solid var(--color-info);">
            <span style="font-size:0.85rem; color:var(--color-texto-suave); display:block; margin-bottom:6px;">Consultas MÃ©dicas</span>
            <span style="font-size:1.8rem; font-weight:700; color:var(--color-texto);"><?= $metricasRango['total_consultas'] ?></span>
            <span style="font-size:0.75rem; color:var(--color-texto-suave); display:block; margin-top:4px;">Atenciones agendadas finalizadas</span>
        </div>

        <!-- Ingresos Totales -->
        <div style="padding:20px; background:var(--color-fondo); border-radius:var(--radio-borde); border-left:4px solid var(--color-exito);">
            <span style="font-size:0.85rem; color:var(--color-texto-suave); display:block; margin-bottom:6px;">Ingresos Totales</span>
            <span style="font-size:1.8rem; font-weight:700; color:var(--color-primario);">$<?= number_format($metricasRango['ingresos_totales'] ?? 0, 2) ?></span>
            <span style="font-size:0.75rem; color:var(--color-texto-suave); display:block; margin-top:4px;">Suma de costos cobrados por consulta</span>
        </div>

        <!-- Promedio por consulta -->
        <div style="padding:20px; background:var(--color-fondo); border-radius:var(--radio-borde); border-left:4px solid var(--color-acento);">
            <span style="font-size:0.85rem; color:var(--color-texto-suave); display:block; margin-bottom:6px;">Ticket Promedio</span>
            <span style="font-size:1.8rem; font-weight:700; color:var(--color-texto);">$<?= number_format($metricasRango['costo_promedio'] ?? 0, 2) ?></span>
            <span style="font-size:0.75rem; color:var(--color-texto-suave); display:block; margin-top:4px;">Costo promedio por consulta</span>
        </div>
    </div>
</div>

<!-- ============================================ -->
<!-- SECCIÃ“N DE DISTRIBUCIONES (GRÃFICOS CSS) -->
<!-- ============================================ -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:24px;">

    <!-- DistribuciÃ³n de Pacientes por Especie -->
    <div class="reporte-seccion" style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px;">
        <h3 style="font-size:1rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:18px;">
            ðŸ± DistribuciÃ³n de Especies (Mascotas Activas)
        </h3>

        <?php if (empty($especiesDistribucion)): ?>
            <p style="color:var(--color-texto-suave); font-style:italic;">No hay datos de mascotas registradas.</p>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:14px;">
                <?php foreach ($especiesDistribucion as $esp):
                    $porcentaje = $totalMascotasActivas > 0 ? round(($esp['total'] / $totalMascotasActivas) * 100, 1) : 0;
                ?>
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size:0.875rem;">
                            <span><strong><?= htmlspecialchars($esp['especie']) ?></strong></span>
                            <span><?= $esp['total'] ?> paciente(s) (<?= $porcentaje ?>%)</span>
                        </div>
                        <div class="grafico-barra-bg">
                            <div class="grafico-barra-progreso" style="width: <?= $porcentaje ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="margin-top:20px; font-size:0.8rem; color:var(--color-texto-suave); text-align:right;">
                Total de pacientes activos registrados: <strong><?= $totalMascotasActivas ?></strong>
            </div>
        <?php endif; ?>
    </div>

    <!-- EstadÃ­sticas del Historial de Citas -->
    <div class="reporte-seccion" style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px;">
        <h3 style="font-size:1rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:18px;">
            ðŸ“… Estado General de la Agenda (Historial de Citas)
        </h3>

        <?php if (empty($citasEstados)): ?>
            <p style="color:var(--color-texto-suave); font-style:italic;">No hay citas agendadas registradas.</p>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:14px;">
                <?php foreach ($citasEstados as $cE):
                    $porcentajeC = $totalCitasHistorial > 0 ? round(($cE['total'] / $totalCitasHistorial) * 100, 1) : 0;
                    $colorBarra = match($cE['estado']) {
                        'realizada'  => '#28a745',
                        'cancelada'  => '#dc3545',
                        'confirmada' => '#007bff',
                        'pendiente'  => '#ffc107',
                        default      => '#6c757d'
                    };
                ?>
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size:0.875rem;">
                            <span><strong><?= ucfirst($cE['estado']) ?></strong></span>
                            <span><?= $cE['total'] ?> cita(s) (<?= $porcentajeC ?>%)</span>
                        </div>
                        <div class="grafico-barra-bg">
                            <div class="grafico-barra-progreso" style="width: <?= $porcentajeC ?>%; background-color: <?= $colorBarra ?>;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="margin-top:20px; font-size:0.8rem; color:var(--color-texto-suave); text-align:right;">
                Total histÃ³rico de citas agendadas: <strong><?= $totalCitasHistorial ?></strong>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- ============================================ -->
<!-- TOP 5 MASCOTAS MÃS VISITADAS -->
<!-- ============================================ -->
<div class="reporte-seccion" style="background:var(--color-blanco); border-radius:var(--radio-borde); box-shadow:var(--sombra); padding:28px;">
    <h3 style="font-size:1rem; color:var(--color-primario); border-bottom:2px solid var(--color-primario-claro); padding-bottom:8px; margin-bottom:16px;">
        ðŸ† Top 5 Pacientes con Mayor Asistencia
    </h3>

    <?php if (empty($topMascotas)): ?>
        <p style="color:var(--color-texto-suave); font-style:italic;">No hay consultas mÃ©dicas registradas en la base de datos para computar este reporte.</p>
    <?php else: ?>
        <table class="tabla-general">
            <thead>
                <tr>
                    <th>Lugar</th>
                    <th>Nombre Mascota</th>
                    <th>Especie</th>
                    <th>Propietario / DueÃ±o</th>
                    <th>Total de Visitas Registradas</th>
                </tr>
            </thead>
            <tbody>
                <?php $rank = 1; foreach ($topMascotas as $m): ?>
                <tr>
                    <td><strong>#<?= $rank++ ?></strong></td>
                    <td><strong><?= htmlspecialchars($m['mascota_nombre']) ?></strong></td>
                    <td>
                        <span class="badge badge-azul"><?= htmlspecialchars($m['especie']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($m['propietario_nombre']) ?></td>
                    <td>
                        <strong style="color:var(--color-primario);"><?= $m['visitas'] ?> consulta(s)</strong>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>


