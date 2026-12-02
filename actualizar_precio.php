<?php
// actualizar_precio.php
include 'config/conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto = isset($_POST['id_producto']) ? intval($_POST['id_producto']) : 0;
    $precio = isset($_POST['precio']) ? floatval($_POST['precio']) : 0.0;

    if ($id_producto > 0 && $precio >= 0) {
        try {
            $query = "UPDATE productos SET precio = :precio WHERE id_producto = :id_producto";
            $stmt = $pdo->prepare($query);
            $resultado = $stmt->execute([
                'precio' => $precio,
                'id_producto' => $id_producto
            ]);

            if ($resultado) {
                echo json_encode(["success" => true, "message" => "Precio actualizado correctamente"]);
            } else {
                echo json_encode(["success" => false, "message" => "No se pudo actualizar"]);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(["success" => false, "error" => $e->getMessage()]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Datos inválidos"]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Método no permitido"]);
}
?>