<?php
// ============================================================
// config/database.php
// ConexiÃ³n a la base de datos usando PDO
//
// PDO (PHP Data Objects) es la forma recomendada de conectarse
// a MySQL en PHP porque:
//   1. Usa consultas preparadas (evita SQL Injection)
//   2. Maneja errores con excepciones (mÃ¡s fÃ¡cil de depurar)
//   3. Es portable a otros motores de BD si fuera necesario
// ============================================================

define('DB_HOST', 'localhost');   // Servidor de base de datos (XAMPP = localhost)
define('DB_NAME', 'veterinaria_ayala');
define('DB_USER', 'root');        // Usuario por defecto en XAMPP
define('DB_PASS', '');            // ContraseÃ±a vacÃ­a por defecto en XAMPP
define('DB_CHARSET', 'utf8mb4');

/**
 * Retorna una instancia PDO conectada a la base de datos.
 * Se usa el patrÃ³n "funciÃ³n que retorna conexiÃ³n" para
 * evitar repetir el cÃ³digo de conexiÃ³n en cada archivo.
 */
function obtenerConexion(): PDO {
    static $pdo = null; // Se crea una sola vez (singleton simple)

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST .
               ";dbname=" . DB_NAME .
               ";charset=" . DB_CHARSET;

        $opciones = [
            // Lanza excepciones en lugar de errores silenciosos
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Devuelve resultados como arrays asociativos por defecto
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Habilita la emulaciÃ³n de consultas preparadas para permitir reutilizar parÃ¡metros con nombre
            PDO::ATTR_EMULATE_PREPARES   => true,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        } catch (PDOException $e) {
            // En producciÃ³n nunca mostrar detalles del error al usuario
            error_log("Error de conexiÃ³n BD: " . $e->getMessage());
            die("Error al conectar con la base de datos. Contacte al administrador.");
        }
    }

    return $pdo;
}


