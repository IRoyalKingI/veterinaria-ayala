<?php
// ============================================================
// mascotas/mascota_form.php
// Formulario para CREAR o EDITAR una mascota
//
// Si recibe ?id=N â†’ modo ediciÃ³n
// Si no recibe id  â†’ modo creaciÃ³n
// Al crear, puede recibir ?propietario_id=N para pre-seleccionar dueÃ±o
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
verificarSesion();

$pdo = obtenerConexion();

$id            = isset($_GET['id']) ? (int)$_GET['id'] : null;
$editando      = $id !== null;
$propietarioId = (int)($_GET['propietario_id'] ?? 0);

// Valores por defecto del formulario
$datos = [
    'nombre'          => '',
    'propietario_id'  => $propietarioId,
    'especie'         => '',
    'raza'            => '',
    'sexo'            => 'Desconocido',
    'fecha_nacimiento'=> '',
    'color'           => '',
    'peso_kg'         => '',
    'esterilizado'    => 0,
    'observaciones'   => '',
];

$errores = [];

// â”€â”€ Modo ediciÃ³n: carga datos actuales â”€â”€
if ($editando) {
    $stmt = $pdo->prepare("SELECT * FROM mascotas WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $registro = $stmt->fetch();

    if (!$registro) {
        header("Location: /veterinaria_ayala/mascotas/index.php");
        exit;
    }
    $datos = $registro;
}

// Lista de propietarios para el selector
$propietarios = $pdo->query("
    SELECT id, CONCAT(nombre,' ',apellidos) AS nombre_completo
    FROM propietarios
    ORDER BY apellidos, nombre
")->fetchAll();

// Especies predefinidas en clÃ­nica veterinaria exÃ³tica/general
$especiesComunes = ['Perro', 'Gato', 'Ave', 'Conejo', 'Roedor', 'Reptil', 'Anfibio', 'Erizo', 'HurÃ³n', 'Otro'];

// â”€â”€ Procesa el formulario â”€â”€
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['nombre']           = trim($_POST['nombre']           ?? '');
    $datos['propietario_id']   = (int)($_POST['propietario_id']  ?? 0);
    $datos['especie']          = trim($_POST['especie']          ?? '');
    $datos['especie']          = ($_POST['especie'] === 'Otro')
                                    ? trim($_POST['especie_otro'] ?? '')
                                    : $datos['especie'];
    $datos['raza']             = trim($_POST['raza']             ?? '');
    $datos['sexo']             = trim($_POST['sexo']             ?? 'Desconocido');
    $datos['fecha_nacimiento'] = trim($_POST['fecha_nacimiento'] ?? '');
    $datos['color']            = trim($_POST['color']            ?? '');
    $datos['peso_kg']          = trim($_POST['peso_kg']          ?? '');
    $datos['esterilizado']     = isset($_POST['esterilizado']) ? 1 : 0;
    $datos['observaciones']    = trim($_POST['observaciones']    ?? '');

    // Validaciones
    if (empty($datos['nombre']))         $errores[] = 'El nombre de la mascota es obligatorio.';
    if ($datos['propietario_id'] === 0)  $errores[] = 'Debes seleccionar un propietario.';
    if (empty($datos['especie']))        $errores[] = 'La especie es obligatoria.';
    if (!in_array($datos['sexo'], ['Macho','Hembra','Desconocido'])) {
        $errores[] = 'Sexo no vÃ¡lido.';
    }
    if (!empty($datos['peso_kg']) && (!is_numeric($datos['peso_kg']) || $datos['peso_kg'] < 0)) {
        $errores[] = 'El peso debe ser un nÃºmero positivo.';
    }

    if (empty($errores)) {
        $params = [
            ':nombre'           => $datos['nombre'],
            ':propietario_id'   => $datos['propietario_id'],
            ':especie'          => $datos['especie'],
            ':raza'             => $datos['raza'] ?: null,
            ':sexo'             => $datos['sexo'],
            ':fecha_nacimiento' => $datos['fecha_nacimiento'] ?: null,
            ':color'            => $datos['color'] ?: null,
            ':peso_kg'          => $datos['peso_kg'] !== '' ? $datos['peso_kg'] : null,
            ':esterilizado'     => $datos['esterilizado'],
            ':observaciones'    => $datos['observaciones'] ?: null,
        ];

        if ($editando) {
            $stmt = $pdo->prepare("
                UPDATE mascotas SET
                    nombre = :nombre, propietario_id = :propietario_id,
                    especie = :especie, raza = :raza, sexo = :sexo,
                    fecha_nacimiento = :fecha_nacimiento, color = :color,
                    peso_kg = :peso_kg, esterilizado = :esterilizado,
                    observaciones = :observaciones
                WHERE id = :id
            ");
            $params[':id'] = $id;
            $stmt->execute($params);
            header("Location: /veterinaria_ayala/mascotas/mascota_detalle.php?id={$id}&msg=actualizado");
            exit;
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO mascotas
                    (nombre, propietario_id, especie, raza, sexo,
                     fecha_nacimiento, color, peso_kg, esterilizado, observaciones)
                VALUES
                    (:nombre, :propietario_id, :especie, :raza, :sexo,
                     :fecha_nacimiento, :color, :peso_kg, :esterilizado, :observaciones)
            ");
            $stmt->execute($params);
            $nuevaId = $pdo->lastInsertId();
            header("Location: /veterinaria_ayala/mascotas/mascota_detalle.php?id={$nuevaId}&msg=creado");
            exit;
        }
    }
}

$tituloPagina = $editando ? 'Editar mascota' : 'Nueva mascota';
$iconoPagina  = 'ðŸ¾';

include __DIR__ . '/../includes/header.php';
?>

<div class="pagina-titulo">
    <h1><?= $editando ? 'Editar mascota' : 'Registrar nueva mascota' ?></h1>
    <p><?= $editando ? 'Actualiza los datos del paciente.' : 'Completa el formulario para registrar un nuevo paciente.' ?></p>
</div>

<?php if (!empty($errores)): ?>
    <div class="alerta alerta-error">
        âš ï¸ <strong>Corrige los siguientes errores:</strong>
        <ul style="margin:6px 0 0 18px;">
            <?php foreach ($errores as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Formulario -->
<div style="background:var(--color-blanco); border-radius:var(--radio-borde);
            box-shadow:var(--sombra); padding:32px; max-width:700px;">

    <form method="POST" id="form-mascota">

        <!-- SecciÃ³n: Datos del paciente -->
        <h3 style="font-size:0.95rem; color:var(--color-primario);
                   border-bottom:2px solid var(--color-primario-claro);
                   padding-bottom:8px; margin-bottom:20px;">
            ðŸ¾ Datos del paciente
        </h3>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">

            <!-- Nombre -->
            <div class="form-grupo">
                <label for="nombre">Nombre <span style="color:var(--color-error)">*</span></label>
                <input type="text" id="nombre" name="nombre"
                       value="<?= htmlspecialchars($datos['nombre']) ?>"
                       placeholder="Ej: Max" required>
            </div>

            <!-- Propietario -->
            <div class="form-grupo">
                <label for="propietario_id">Propietario / DueÃ±o <span style="color:var(--color-error)">*</span></label>
                <select id="propietario_id" name="propietario_id" required
                        style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde);
                               border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                    <option value="">â€” Selecciona un propietario â€”</option>
                    <?php foreach ($propietarios as $prop): ?>
                        <option value="<?= $prop['id'] ?>"
                            <?= (int)$datos['propietario_id'] === (int)$prop['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($prop['nombre_completo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Especie -->
            <div class="form-grupo">
                <label for="especie">Especie <span style="color:var(--color-error)">*</span></label>
                <select id="especie" name="especie" onchange="toggleEspecieOtro(this)"
                        style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde);
                               border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                    <option value="">â€” Selecciona â€”</option>
                    <?php foreach ($especiesComunes as $esp): ?>
                        <option value="<?= $esp ?>"
                            <?php
                                $val = $datos['especie'];
                                echo (in_array($val, $especiesComunes) && $val === $esp) || ($esp === 'Otro' && !in_array($val, $especiesComunes) && $val !== '') ? 'selected' : '';
                            ?>>
                            <?= $esp ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Especie personalizada (visible solo si selecciona "Otro") -->
            <div class="form-grupo" id="campo-especie-otro"
                 style="display:<?= !in_array($datos['especie'], $especiesComunes) && $datos['especie'] !== '' ? 'block' : 'none' ?>">
                <label for="especie_otro">Especifica la especie <span style="color:var(--color-error)">*</span></label>
                <input type="text" id="especie_otro" name="especie_otro"
                       value="<?= !in_array($datos['especie'], $especiesComunes) ? htmlspecialchars($datos['especie']) : '' ?>"
                       placeholder="Ej: Tortuga, HurÃ³n...">
            </div>

            <!-- Raza -->
            <div class="form-grupo">
                <label for="raza">Raza <span style="color:var(--color-texto-suave); font-weight:400;">(opcional)</span></label>
                <input type="text" id="raza" name="raza"
                       value="<?= htmlspecialchars($datos['raza'] ?? '') ?>"
                       placeholder="Ej: Labrador Retriever">
            </div>

            <!-- Sexo -->
            <div class="form-grupo">
                <label for="sexo">Sexo</label>
                <select id="sexo" name="sexo"
                        style="width:100%; padding:11px 14px; border:1.5px solid var(--color-borde);
                               border-radius:var(--radio-borde); font-size:0.95rem; font-family:inherit; background:white;">
                    <option value="Desconocido" <?= $datos['sexo'] === 'Desconocido' ? 'selected' : '' ?>>Desconocido</option>
                    <option value="Macho"       <?= $datos['sexo'] === 'Macho'       ? 'selected' : '' ?>>Macho</option>
                    <option value="Hembra"      <?= $datos['sexo'] === 'Hembra'      ? 'selected' : '' ?>>Hembra</option>
                </select>
            </div>

            <!-- Fecha de nacimiento -->
            <div class="form-grupo">
                <label for="fecha_nacimiento">Fecha de nacimiento <span style="color:var(--color-texto-suave); font-weight:400;">(aproximada)</span></label>
                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento"
                       value="<?= htmlspecialchars($datos['fecha_nacimiento'] ?? '') ?>"
                       max="<?= date('Y-m-d') ?>">
            </div>

            <!-- Color -->
            <div class="form-grupo">
                <label for="color">Color / Pelaje</label>
                <input type="text" id="color" name="color"
                       value="<?= htmlspecialchars($datos['color'] ?? '') ?>"
                       placeholder="Ej: Amarillo, Negro con blanco">
            </div>

            <!-- Peso -->
            <div class="form-grupo">
                <label for="peso_kg">Peso actual (kg)</label>
                <input type="number" id="peso_kg" name="peso_kg"
                       value="<?= htmlspecialchars($datos['peso_kg'] ?? '') ?>"
                       placeholder="Ej: 12.5" step="0.01" min="0" max="999">
            </div>

        </div>

        <!-- Esterilizado -->
        <div style="margin-bottom:18px; display:flex; align-items:center; gap:10px;">
            <input type="checkbox" id="esterilizado" name="esterilizado"
                   value="1" <?= $datos['esterilizado'] ? 'checked' : '' ?>
                   style="width:18px; height:18px; cursor:pointer;">
            <label for="esterilizado" style="margin:0; cursor:pointer;">
                âœ‚ï¸ Esta mascota estÃ¡ <strong>esterilizada/castrada</strong>
            </label>
        </div>

        <!-- Observaciones -->
        <div class="form-grupo">
            <label for="observaciones">Observaciones generales</label>
            <textarea id="observaciones" name="observaciones" rows="3"
                      placeholder="Alergias conocidas, condiciones crÃ³nicas, notas importantes..."
                      style="width:100%; padding:10px 14px; border:1.5px solid var(--color-borde);
                             border-radius:var(--radio-borde); font-family:inherit; font-size:0.95rem; resize:vertical;"
                      ><?= htmlspecialchars($datos['observaciones'] ?? '') ?></textarea>
        </div>

        <!-- Botones -->
        <div style="display:flex; gap:12px; margin-top:8px;">
            <button type="submit" class="btn btn-primario" style="width:auto; padding:10px 28px;">
                <?= $editando ? 'ðŸ’¾ Guardar cambios' : 'âž• Registrar mascota' ?>
            </button>
            <a href="/veterinaria_ayala/mascotas/index.php" class="btn btn-secundario">â† Cancelar</a>
        </div>

    </form>
</div>

<script>
// Muestra u oculta el campo de especie personalizada
function toggleEspecieOtro(select) {
    const campo = document.getElementById('campo-especie-otro');
    const input = document.getElementById('especie_otro');
    if (select.value === 'Otro') {
        campo.style.display = 'block';
        input.required = true;
    } else {
        campo.style.display = 'none';
        input.required = false;
        input.value = '';
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>


