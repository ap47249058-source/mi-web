<?php
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');

// Conexión a la base de datos MySQL (XAMPP)
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "glowstyle_db";

$conexion = new mysqli($host, $user, $pass, $dbname);

if ($conexion->connect_error) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error de conexión a la base de datos: ' . $conexion->connect_error
    ]);
    exit;
}

$conexion->set_charset("utf8");

// Leer entrada JSON enviada desde JavaScript
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['carrito']) || empty($data['carrito'])) {
    echo json_encode(['success' => false, 'message' => 'El carrito está vacío o no se recibieron los datos.']);
    exit;
}

$carrito = $data['carrito'];
$total = floatval($data['total']);
$nombre = isset($data['cliente_nombre']) ? trim($data['cliente_nombre']) : '';
$apellido = isset($data['cliente_apellido']) ? trim($data['cliente_apellido']) : '';
$telefono = isset($data['cliente_telefono']) ? trim($data['cliente_telefono']) : '';
$metodo_pago = isset($data['metodo_pago']) ? trim($data['metodo_pago']) : '';

// Iniciar transacción MySQL
$conexion->begin_transaction();

try {
    // 1. Insertar la cabecera del pedido
    $stmtPedido = $conexion->prepare("INSERT INTO pedidos (total, cliente_nombre, cliente_apellido, cliente_telefono, metodo_pago) VALUES (?, ?, ?, ?, ?)");
    if (!$stmtPedido) {
        throw new Exception("Error al preparar la consulta en pedidos: " . $conexion->error);
    }

    $stmtPedido->bind_param("dssss", $total, $nombre, $apellido, $telefono, $metodo_pago);

    if (!$stmtPedido->execute()) {
        throw new Exception("Error al guardar el pedido: " . $stmtPedido->error);
    }

    $id_pedido = $conexion->insert_id;

    // 2. Verificar si existe la columna 'nombre_producto' en 'detalle_pedidos'
    $colCheck = $conexion->query("SHOW COLUMNS FROM detalle_pedidos LIKE 'nombre_producto'");
    $tieneNombreProd = ($colCheck && $colCheck->num_rows > 0);

    if ($tieneNombreProd) {
        $stmtDetalle = $conexion->prepare("INSERT INTO detalle_pedidos (id_pedido, id_producto, nombre_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?, ?)");
    } else {
        $stmtDetalle = $conexion->prepare("INSERT INTO detalle_pedidos (id_pedido, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
    }

    if (!$stmtDetalle) {
        throw new Exception("Error al preparar detalle de pedidos: " . $conexion->error);
    }

    foreach ($carrito as $item) {
        // Capturar ID del producto (soporta 'id', 'id_producto', o 'producto_id')
        $id_prod = 0;
        if (isset($item['id']) && intval($item['id']) > 0) {
            $id_prod = intval($item['id']);
        } elseif (isset($item['id_producto']) && intval($item['id_producto']) > 0) {
            $id_prod = intval($item['id_producto']);
        } elseif (isset($item['producto_id']) && intval($item['producto_id']) > 0) {
            $id_prod = intval($item['producto_id']);
        }

        $cantidad = intval($item['cantidad']);
        $precio = floatval($item['precio']);

        // Capturar o consultar el Nombre del Producto
        $nombre_prod = '';
        if (isset($item['nombre']) && !empty(trim($item['nombre']))) {
            $nombre_prod = trim($item['nombre']);
        } elseif (isset($item['nombre_producto']) && !empty(trim($item['nombre_producto']))) {
            $nombre_prod = trim($item['nombre_producto']);
        }

        // Recuperar desde la base de datos si falta el ID o el Nombre
        if ($id_prod > 0 && empty($nombre_prod)) {
            $consultaProd = $conexion->query("SELECT nombre FROM productos WHERE id_producto = $id_prod");
            if ($consultaProd && $rowProd = $consultaProd->fetch_assoc()) {
                $nombre_prod = $rowProd['nombre'];
            }
        } elseif ($id_prod === 0 && !empty($nombre_prod)) {
            $nombre_escapado = $conexion->real_escape_string($nombre_prod);
            $consultaId = $conexion->query("SELECT id_producto FROM productos WHERE nombre = '$nombre_escapado'");
            if ($consultaId && $rowId = $consultaId->fetch_assoc()) {
                $id_prod = intval($rowId['id_producto']);
            }
        }

        // Guardar detalle en la base de datos
        if ($tieneNombreProd) {
            $stmtDetalle->bind_param("iisid", $id_pedido, $id_prod, $nombre_prod, $cantidad, $precio);
        } else {
            $stmtDetalle->bind_param("iiid", $id_pedido, $id_prod, $cantidad, $precio);
        }
        
        if (!$stmtDetalle->execute()) {
            throw new Exception("Error al insertar producto en detalle: " . $stmtDetalle->error);
        }
    }

    // Confirmar todas las inserciones
    $conexion->commit();

    echo json_encode([
        'success' => true, 
        'id_pedido' => $id_pedido, 
        'message' => '¡Pedido registrado con éxito!'
    ]);

} catch (Exception $e) {
    // Revertir en caso de cualquier fallo
    $conexion->rollback();
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conexion->close();
?>