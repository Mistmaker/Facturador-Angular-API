<?php
// use Spipu\Html2Pdf\Html2Pdf;
// DB configuration
include_once("../../classes/dbconfig.php");
include_once '../../classes/database.class.php';
// Retorna un json
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {

    $requestMethod = $_SERVER["REQUEST_METHOD"];
    $arrQueryStringParams = array();
    parse_str($_SERVER['QUERY_STRING'], $arrQueryStringParams);
    if (strtoupper($requestMethod) != 'GET') {
        $respuesta = json_encode(array('err' => false, 'mensaje' => 'Metodo no soportado'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    if (!isset($_GET['id'])) {
        $database = new Database();
        $database->query("SELECT * FROM inventarios.inv_ingreso i
                            INNER JOIN inventarios.inv_bodegas b ON i.fk_bodega_id = b.bodega_id ORDER BY ingreso_fecha DESC");
        $rows = $database->resultset();
        $database->closeConnection();
    } else {
        // limpia el parametro
        $id = htmlentities($_GET['id']);
        $database = new Database();
        $database->query("SELECT * FROM inventarios.inv_ingreso WHERE ingreso_id = :id");
        $database->bind('id', $id);
        $rows = $database->single();
        //detalles
        $database->query("SELECT *, (ROUND(detalle_cantidad*detalle_costounitario,2)) as detalle_preciototal FROM inventarios.inv_ingreso_detalle d INNER JOIN inventarios.inv_productos p on d.fk_producto_id = p.producto_id WHERE d.fk_ingreso_id = :id");
        $database->bind('id', $id);
        $rows_detalle = $database->resultset();
        $rows["detalles"] = $rows_detalle;

        $database->closeConnection();
    }
    echo json_encode($rows);
} catch (Throwable $th) {
    // throw $th;
    $respuesta = json_encode(array('err' => false, 'mensaje' => $th), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    echo $respuesta;
}
