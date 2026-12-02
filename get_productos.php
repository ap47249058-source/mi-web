<?php
// Incluimos el archivo que contiene la clase de conexión
include 'config/conexion.php';

header('Content-Type: application/json; charset=utf-8');

$categoria = isset($_GET['categoria']) ? $_GET['categoria'] : 'Todos';

try {
    $database = new BaseDatos();
    $db = $database->conectar();

    if (!$db) {
        if (ob_get_length()) ob_clean();
        echo json_encode(["error" => "No se pudo establecer la conexión con la base de datos."]);
        exit;
    }

    if ($categoria === 'Todos') {
        $query = "SELECT id_producto, nombre, categoria, precio, stock, imagen FROM productos";
        $stmt = $db->prepare($query);
        $stmt->execute();
    } else {
        $query = "SELECT id_producto, nombre, categoria, precio, stock, imagen FROM productos WHERE categoria = :categoria";
        $stmt = $db->prepare($query);
        $stmt->execute(['categoria' => $categoria]);
    }
    
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Limpiamos cualquier salida no deseada antes de responder el JSON
    if (ob_get_length()) ob_clean();
    echo json_encode($productos);

} catch (Exception $e) {
    if (ob_get_length()) ob_clean();
    echo json_encode(["error" => $e->getMessage()]);
}
?>