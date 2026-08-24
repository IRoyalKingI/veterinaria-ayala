-- ============================================================
-- BASE DE DATOS: veterinaria_ayala
-- Sistema de Gestión Veterinaria - Veterinaria Ayala
-- Instituto Tecnológico Superior de Escárcega (ITSE)
-- Residencia Profesional 2024
-- ============================================================

-- Crear y seleccionar la base de datos
CREATE DATABASE IF NOT EXISTS veterinaria_ayala
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_spanish_ci;

USE veterinaria_ayala;

-- ============================================================
-- TABLA: usuarios
-- Almacena las cuentas del sistema con su rol asignado
-- Roles posibles: admin, veterinario, recepcionista
-- ============================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    contrasena    VARCHAR(255)  NOT NULL,           -- Almacenada con bcrypt
    rol           ENUM('admin','veterinario','recepcionista') NOT NULL DEFAULT 'recepcionista',
    activo        TINYINT(1)    NOT NULL DEFAULT 1, -- 1 = activo, 0 = desactivado
    creado_en     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME     ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ============================================================
-- TABLA: propietarios
-- Datos de los dueños de las mascotas
-- ============================================================
CREATE TABLE IF NOT EXISTS propietarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100)  NOT NULL,
    apellidos     VARCHAR(100)  NOT NULL,
    telefono      VARCHAR(20)   NOT NULL,
    email         VARCHAR(150),
    direccion     TEXT,
    creado_en     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME     ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ============================================================
-- TABLA: mascotas
-- Pacientes de la veterinaria, vinculadas a un propietario
-- ============================================================
CREATE TABLE IF NOT EXISTS mascotas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    propietario_id  INT UNSIGNED NOT NULL,
    nombre          VARCHAR(100) NOT NULL,
    especie         VARCHAR(50)  NOT NULL,          -- Perro, Gato, Ave, etc.
    raza            VARCHAR(100),
    sexo            ENUM('Macho','Hembra','Desconocido') NOT NULL DEFAULT 'Desconocido',
    fecha_nacimiento DATE,
    color           VARCHAR(50),
    peso_kg         DECIMAL(5,2),                   -- Peso en kilogramos
    esterilizado    TINYINT(1) DEFAULT 0,           -- 0 = No, 1 = Sí
    observaciones   TEXT,
    foto            VARCHAR(255),                   -- Ruta a la imagen (opcional)
    activo          TINYINT(1) NOT NULL DEFAULT 1,
    creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  DATETIME ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_mascota_propietario
        FOREIGN KEY (propietario_id) REFERENCES propietarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ============================================================
-- TABLA: consultas
-- Registro de cada visita médica de una mascota
-- ============================================================
CREATE TABLE IF NOT EXISTS consultas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mascota_id      INT UNSIGNED NOT NULL,
    veterinario_id  INT UNSIGNED NOT NULL,          -- Usuario con rol veterinario
    fecha_consulta  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo          TEXT         NOT NULL,           -- Motivo de la consulta
    peso_kg         DECIMAL(5,2),                   -- Peso registrado en esa consulta
    temperatura_c   DECIMAL(4,1),                   -- Temperatura en grados Celsius
    frecuencia_cardiaca INT,                        -- Latidos por minuto
    observaciones   TEXT,
    costo           DECIMAL(8,2) DEFAULT 0.00,
    creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_consulta_mascota
        FOREIGN KEY (mascota_id) REFERENCES mascotas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_consulta_veterinario
        FOREIGN KEY (veterinario_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ============================================================
-- TABLA: historial_clinico
-- Diagnósticos y notas médicas detalladas por consulta
-- ============================================================
CREATE TABLE IF NOT EXISTS historial_clinico (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consulta_id     INT UNSIGNED NOT NULL,
    diagnostico     TEXT NOT NULL,
    pronostico      TEXT,
    indicaciones    TEXT,                           -- Instrucciones para el dueño
    creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_historial_consulta
        FOREIGN KEY (consulta_id) REFERENCES consultas(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ============================================================
-- TABLA: vacunas
-- Catálogo de vacunas disponibles en la veterinaria
-- ============================================================
CREATE TABLE IF NOT EXISTS vacunas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(150) NOT NULL,
    descripcion TEXT,
    especie     VARCHAR(50),                        -- A qué especie aplica (o NULL = todas)
    activo      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ============================================================
-- TABLA: vacunaciones
-- Registro de cada vacuna aplicada a una mascota
-- ============================================================
CREATE TABLE IF NOT EXISTS vacunaciones (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mascota_id      INT UNSIGNED NOT NULL,
    vacuna_id       INT UNSIGNED NOT NULL,
    veterinario_id  INT UNSIGNED NOT NULL,
    fecha_aplicacion DATE        NOT NULL,
    proxima_dosis    DATE,                          -- Fecha de refuerzo (opcional)
    lote            VARCHAR(50),                    -- Número de lote del biológico
    observaciones   TEXT,
    creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vacunacion_mascota
        FOREIGN KEY (mascota_id) REFERENCES mascotas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_vacunacion_vacuna
        FOREIGN KEY (vacuna_id) REFERENCES vacunas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_vacunacion_veterinario
        FOREIGN KEY (veterinario_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ============================================================
-- TABLA: tratamientos
-- Medicamentos y tratamientos recetados en una consulta
-- ============================================================
CREATE TABLE IF NOT EXISTS tratamientos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consulta_id     INT UNSIGNED NOT NULL,
    medicamento     VARCHAR(150) NOT NULL,
    dosis           VARCHAR(100),                   -- Ej: "5 mg/kg"
    frecuencia      VARCHAR(100),                   -- Ej: "Cada 8 horas"
    duracion        VARCHAR(100),                   -- Ej: "7 días"
    via             VARCHAR(50),                    -- Oral, IM, IV, Tópico, etc.
    observaciones   TEXT,
    creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tratamiento_consulta
        FOREIGN KEY (consulta_id) REFERENCES consultas(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

-- ============================================================
-- TABLA: citas
-- Agenda de citas programadas
-- ============================================================
CREATE TABLE IF NOT EXISTS citas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mascota_id      INT UNSIGNED NOT NULL,
    veterinario_id  INT UNSIGNED NOT NULL,
    creada_por      INT UNSIGNED NOT NULL,          -- Usuario que registró la cita
    fecha_cita      DATETIME     NOT NULL,
    motivo          VARCHAR(255) NOT NULL,
    estado          ENUM('pendiente','confirmada','realizada','cancelada')
                    NOT NULL DEFAULT 'pendiente',
    observaciones   TEXT,
    creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  DATETIME ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cita_mascota
        FOREIGN KEY (mascota_id) REFERENCES mascotas(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cita_veterinario
        FOREIGN KEY (veterinario_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cita_creada_por
        FOREIGN KEY (creada_por) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;


-- ============================================================
-- DATOS INICIALES (SEED)
-- ============================================================

-- Usuarios de prueba
-- Contraseñas generadas con password_hash('1234', PASSWORD_BCRYPT)
-- En producción se deben cambiar por contraseñas seguras
INSERT INTO usuarios (nombre, email, contrasena, rol) VALUES
(
    'Administrador Sistema',
    'admin@veterinariaayala.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- contraseña: password
    'admin'
),
(
    'Dr. Harry Maldonado Ayala',
    'veterinario@veterinariaayala.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'veterinario'
),
(
    'Lucía Martínez',
    'recepcion@veterinariaayala.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'recepcionista'
);

-- Catálogo inicial de vacunas
INSERT INTO vacunas (nombre, descripcion, especie) VALUES
('Parvovirus',         'Vacuna contra el parvovirus canino',           'Perro'),
('Distemper (Moquillo)','Vacuna contra el distemper canino',           'Perro'),
('Rabia',              'Vacuna antirrábica obligatoria',                NULL),
('Leptospirosis',      'Protección contra leptospira spp.',            'Perro'),
('Leucemia Felina',    'Vacuna contra la leucemia viral felina (FeLV)', 'Gato'),
('Panleucopenia',      'Vacuna triple felina (PRC)',                    'Gato'),
('Bordetella',         'Tos de las perreras',                          'Perro');

