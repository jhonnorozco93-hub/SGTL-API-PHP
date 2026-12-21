
<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

$conexion = new mysqli(
    "localhost",
    "root",
    "",
    "gestion_tiempo_db"
);

if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode([
        "error" => "Error de conexión a la base de datos"
    ]);
    exit;
}

$conexion->set_charset("utf8mb4");

$accion = $_GET["accion"] ?? "";

function responder($datos, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );
    exit;
}

function obtenerDatos() {
    $datos = json_decode(file_get_contents("php://input"), true);
    if (!is_array($datos)) {
        $datos = $_POST;
    }
    return $datos;
}

switch ($accion) {
    case "listar":
        if ($_SERVER["REQUEST_METHOD"] !== "GET") {
            responder(["error" => "Utiliza GET"], 405);
        }

        $resultado = $conexion->query(
            "SELECT id, nombre, correo, cargo, salario
             FROM empleados ORDER BY id"
        );

        $empleados = [];
        while ($fila = $resultado->fetch_assoc()) {
            $empleados[] = $fila;
        }

        responder($empleados);
        break;

    case "consultar":
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            responder(["error" => "Utiliza POST"], 405);
        }

        $datos = obtenerDatos();
        $id = filter_var(
            $datos["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            responder(["error" => "Debes enviar un ID válido"], 400);
        }

        $stmt = $conexion->prepare(
            "SELECT id, nombre, correo, cargo, salario
             FROM empleados WHERE id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $empleado = $resultado->fetch_assoc();

        if (!$empleado) {
            responder(["error" => "Empleado no encontrado"], 404);
        }

        responder($empleado);
        break;

    case "registrar":
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            responder(["error" => "Utiliza POST"], 405);
        }

        $datos = obtenerDatos();
        $nombre = trim($datos["nombre"] ?? "");
        $correo = trim($datos["correo"] ?? "");
        $cargo = trim($datos["cargo"] ?? "");
        $salario = $datos["salario"] ?? null;

        if (
            $nombre === "" ||
            !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
            $cargo === "" ||
            !is_numeric($salario) ||
            (float)$salario < 0
        ) {
            responder([
                "error" => "Envía nombre, correo válido, cargo y salario no negativo"
            ], 400);
        }

        $stmt = $conexion->prepare(
            "INSERT INTO empleados (nombre, correo, cargo, salario)
             VALUES (?, ?, ?, ?)"
        );
        $salario = (float)$salario;
        $stmt->bind_param(
            "sssd",
            $nombre,
            $correo,
            $cargo,
            $salario
        );

        if (!$stmt->execute()) {
            if ($stmt->errno === 1062) {
                responder(["error" => "El correo ya está registrado"], 409);
            }
            responder(["error" => "No se pudo registrar el empleado"], 500);
        }

        responder([
            "mensaje" => "Empleado registrado correctamente",
            "id" => $conexion->insert_id
        ], 201);
        break;

    case "actualizar":
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            responder(["error" => "Utiliza POST"], 405);
        }

        $datos = obtenerDatos();
        $id = filter_var(
            $datos["id"] ?? null,
            FILTER_VALIDATE_INT
        );
        $nombre = trim($datos["nombre"] ?? "");
        $correo = trim($datos["correo"] ?? "");
        $cargo = trim($datos["cargo"] ?? "");
        $salario = $datos["salario"] ?? null;

        if (
            !$id || $id < 1 ||
            $nombre === "" ||
            !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
            $cargo === "" ||
            !is_numeric($salario) ||
            (float)$salario < 0
        ) {
            responder(["error" => "Datos incompletos o inválidos"], 400);
        }

        $stmt = $conexion->prepare(
            "UPDATE empleados
             SET nombre = ?, correo = ?, cargo = ?, salario = ?
             WHERE id = ?"
        );
        $salario = (float)$salario;
        $stmt->bind_param(
            "sssdi",
            $nombre,
            $correo,
            $cargo,
            $salario,
            $id
        );
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            $verificar = $conexion->prepare(
                "SELECT id FROM empleados WHERE id = ?"
            );
            $verificar->bind_param("i", $id);
            $verificar->execute();

            if (!$verificar->get_result()->fetch_assoc()) {
                responder(["error" => "Empleado no encontrado"], 404);
            }
        }

        responder(["mensaje" => "Empleado actualizado correctamente"]);
        break;

    case "eliminar":
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            responder(["error" => "Utiliza POST"], 405);
        }

        $datos = obtenerDatos();
        $id = filter_var(
            $datos["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            responder(["error" => "Debes enviar un ID válido"], 400);
        }

        $stmt = $conexion->prepare(
            "DELETE FROM empleados WHERE id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            responder(["error" => "Empleado no encontrado"], 404);
        }

        responder(["mensaje" => "Empleado eliminado correctamente"]);
        break;

    default:
        responder([
            "mensaje" => "API de Gestión del Tiempo Laboral",
            "operaciones" => [
                "GET ?accion=listar",
                "POST ?accion=consultar",
                "POST ?accion=registrar",
                "POST ?accion=actualizar",
                "POST ?accion=eliminar"
            ]
        ]);
}
