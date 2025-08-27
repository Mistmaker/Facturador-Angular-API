<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// DB configuration
include_once("../../classes/dbconfig.php");
include_once '../../classes/database.class.php';

// Retorna un json
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Origin, Content-Type, Accept");
header("Access-Control-Allow-Methods: POST, PUT, OPTIONS");

// Función utilitaria para respuestas JSON con código HTTP
function jsonResponse($data, int $httpCode = 200)
{
	http_response_code($httpCode);
	echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}
function prop($obj, $prop, $default = null)
{
	return property_exists($obj, $prop) ? $obj->$prop : $default;
}
// fin de funciones utilitarias

// Manejar la preflight request (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
	// Respondemos con éxito sin continuar ejecución
	http_response_code(200);
	exit();
}

// echo json_encode($request);
try {

	// $arrQueryStringParams = array();
	// parse_str($_SERVER['QUERY_STRING'], $arrQueryStringParams);
	$requestMethod = $_SERVER["REQUEST_METHOD"];
	if (!in_array(strtoupper($requestMethod), array("POST", "PUT"))) {
		jsonResponse(['error' => 'Método no permitido'], 405);
	}

	$postdata = file_get_contents("php://input");
	$request = json_decode($postdata);
	if (!$request) {
		jsonResponse(['error' => 'Datos JSON inválidos'], 400);
	}

	$database = new Database();
	$database->beginTransaction();

	if (!isset($request->ingreso_id)) {

		$database->query('INSERT INTO inventarios.inv_ingreso (
			fk_usuario_id,
			fk_bodega_id,
			ingreso_fecha,
			ingreso_numero,
			ingreso_total,
			ingreso_observacion,
			ingreso_estado
		) VALUES (
			:fk_usuario_id,
			:fk_bodega_id,
			:ingreso_fecha,
			:ingreso_numero,
			:ingreso_total,
			:ingreso_observacion,
			:ingreso_estado
		) RETURNING ingreso_id');

		$request->fk_usuario_id = 1; //TODO: asignacion temporal, se debe obtener desde el front o desde la sesion
		$database->bind(':fk_usuario_id',     prop($request, 'fk_usuario_id'));
		$database->bind(':fk_bodega_id',      prop($request, 'fk_bodega_id'));
		$database->bind(':ingreso_fecha',     prop($request, 'ingreso_fecha'));
		$database->bind(':ingreso_numero',    prop($request, 'ingreso_numero'));
		$database->bind(':ingreso_total',     prop($request, 'ingreso_total'));
		$database->bind(':ingreso_observacion', prop($request, 'ingreso_observacion'));
		$database->bind(':ingreso_estado',    prop($request, 'ingreso_estado', 'ACTIVO'));

		$row = $database->single();
		$ingreso_id = $row['ingreso_id'];

		// Insertar detalles
		$detalles = prop($request, 'detalles'); // arreglo de objetos detalle
		if (is_array($detalles)) {
			foreach ($detalles as $detalle) {
				$database->query('INSERT INTO inventarios.inv_ingreso_detalle (
					fk_ingreso_id,
					fk_producto_id,
					detalle_cantidad,
					detalle_costounitario
				) VALUES (
					:fk_ingreso_id,
					:fk_producto_id,
					:detalle_cantidad,
					:detalle_costounitario
				)');
				$database->bind(':fk_ingreso_id',     $ingreso_id);
				$database->bind(':fk_producto_id',    prop($detalle, 'fk_producto_id'));
				$database->bind(':detalle_cantidad',  prop($detalle, 'detalle_cantidad'));
				$database->bind(':detalle_costounitario', prop($detalle, 'detalle_costounitario'));
				$database->execute();
			}
		}
		// $inserted = $database->single(); // ejecuta y devuelve resultado
		if (!$ingreso_id) {
			jsonResponse(['error' => 'Error al insertar', 'msg' => $database->getErrors()[2]], 500);
		}
		$database->endTransaction();
		$database->closeConnection();
		jsonResponse(['msg' => 'Registro creado con exito', 'id' => $row['ingreso_id']], 201);
	} else {

		$ingreso_id = prop($request, 'ingreso_id');
		// $database = new Database();
		$database->query('UPDATE inventarios.inv_ingreso SET
							fk_usuario_id     = :fk_usuario_id,
							fk_bodega_id      = :fk_bodega_id,
							ingreso_fecha     = :ingreso_fecha,
							ingreso_numero    = :ingreso_numero,
							ingreso_total     = :ingreso_total,
							ingreso_observacion = :ingreso_observacion,
							ingreso_estado    = :ingreso_estado
						WHERE ingreso_id = :ingreso_id');

		$request->fk_usuario_id = 1; //TODO: asignacion temporal, se debe obtener desde el front o desde la sesion
		$database->bind(':ingreso_id',        prop($request, 'ingreso_id'));
		$database->bind(':fk_usuario_id',     prop($request, 'fk_usuario_id'));
		$database->bind(':fk_bodega_id',      prop($request, 'fk_bodega_id'));
		$database->bind(':ingreso_fecha',     prop($request, 'ingreso_fecha'));
		$database->bind(':ingreso_numero',    prop($request, 'ingreso_numero'));
		$database->bind(':ingreso_total',     prop($request, 'ingreso_total'));
		$database->bind(':ingreso_observacion', prop($request, 'ingreso_observacion'));
		$database->bind(':ingreso_estado',    prop($request, 'ingreso_estado', 'ACTIVO'));

		$success = $database->execute();

		// Eliminar detalles existentes
		$database->query('DELETE FROM inventarios.inv_ingreso_detalle WHERE fk_ingreso_id = :ingreso_id');
		$database->bind(':ingreso_id', $ingreso_id);
		$database->execute();
		$detalles = prop($request, 'detalles');
		if (is_array($detalles)) {
			foreach ($detalles as $detalle) {
				$database->query('INSERT INTO inventarios.inv_ingreso_detalle (
                fk_ingreso_id,
                fk_producto_id,
                detalle_cantidad,
                detalle_costounitario
            ) VALUES (
                :fk_ingreso_id,
                :fk_producto_id,
                :detalle_cantidad,
                :detalle_costounitario
            )');

				$database->bind(':fk_ingreso_id',     $ingreso_id);
				$database->bind(':fk_producto_id',    prop($detalle, 'fk_producto_id'));
				$database->bind(':detalle_cantidad',  prop($detalle, 'detalle_cantidad'));
				$database->bind(':detalle_costounitario', prop($detalle, 'detalle_costounitario'));
				$database->execute();
			}
		}


		if (!$success) {
			jsonResponse(['error' => 'Error al actualizar', 'msg' => $database->getErrors()[2]], 500);
		}
		$database->endTransaction();
		$database->closeConnection();
		jsonResponse(['msg' => 'Registro actualizado con exito', 'id' => $request->ingreso_id], 200);
	}
} catch (Throwable $th) {
	// throw $th;
	// $respuesta = json_encode(array('err' => true, 'mensaje2' => $th), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
	$database->cancelTransaction();
	jsonResponse([
		'error' => 'Excepción no controlada',
		'message' => $th->getMessage(),
		'trace' => $th->getTraceAsString()
	], 500);
}
