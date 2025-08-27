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

	if (!isset($request->egreso_id)) {

		$database->query('INSERT INTO inventarios.inv_egreso (
			fk_usuario_id,
			fk_bodega_id,
			egreso_fecha,
			egreso_numero,
			egreso_total,
			egreso_observacion,
			egreso_estado
		) VALUES (
			:fk_usuario_id,
			:fk_bodega_id,
			:egreso_fecha,
			:egreso_numero,
			:egreso_total,
			:egreso_observacion,
			:egreso_estado
		) RETURNING egreso_id');

		$request->fk_usuario_id = 1; //TODO: asignacion temporal, se debe obtener desde el front o desde la sesion
		$database->bind(':fk_usuario_id',     prop($request, 'fk_usuario_id'));
		$database->bind(':fk_bodega_id',      prop($request, 'fk_bodega_id'));
		$database->bind(':egreso_fecha',      prop($request, 'egreso_fecha'));
		$database->bind(':egreso_numero',     prop($request, 'egreso_numero'));
		$database->bind(':egreso_total',      prop($request, 'egreso_total'));
		$database->bind(':egreso_observacion', prop($request, 'egreso_observacion'));
		$database->bind(':egreso_estado',     prop($request, 'egreso_estado', 'ACTIVO'));

		$row = $database->single();
		// $database->debugDumpParams();
		$egreso_id = $row['egreso_id'];

		// Insertar detalles
		$detalles = prop($request, 'detalles'); // arreglo de objetos detalle
		if (is_array($detalles)) {
			foreach ($detalles as $detalle) {
				$database->query('INSERT INTO inventarios.inv_egreso_detalle (
                fk_egreso_id,
                fk_producto_id,
                detalle_cantidad,
                detalle_costounitario
            ) VALUES (
                :fk_egreso_id,
                :fk_producto_id,
                :detalle_cantidad,
                :detalle_costounitario
            )');

				$database->bind(':fk_egreso_id',      $egreso_id);
				$database->bind(':fk_producto_id',    prop($detalle, 'fk_producto_id'));
				$database->bind(':detalle_cantidad',  prop($detalle, 'detalle_cantidad'));
				$database->bind(':detalle_costounitario', prop($detalle, 'detalle_costounitario'));

				$database->execute();
			}
		}
		// $inserted = $database->single(); // ejecuta y devuelve resultado
		if (!$egreso_id) {
			jsonResponse(['error' => 'Error al insertar', 'msg' => $database->getErrors()[2]], 500);
		}
		$database->endTransaction();
		$database->closeConnection();
		jsonResponse(['msg' => 'Registro creado con exito', 'id' => $row['egreso_id']], 201);
	} else {

		$egreso_id = prop($request, 'egreso_id');
		// $database = new Database();
		$database->query('UPDATE inventarios.inv_egreso SET
							fk_usuario_id       = :fk_usuario_id,
							fk_bodega_id        = :fk_bodega_id,
							egreso_fecha        = :egreso_fecha,
							egreso_numero       = :egreso_numero,
							egreso_total        = :egreso_total,
							egreso_observacion  = :egreso_observacion,
							egreso_estado       = :egreso_estado
						WHERE egreso_id = :egreso_id');

		$request->fk_usuario_id = 1; //TODO: asignacion temporal, se debe obtener desde el front o desde la sesion
		$database->bind(':egreso_id',         prop($request, 'egreso_id'));
		$database->bind(':fk_usuario_id',     prop($request, 'fk_usuario_id'));
		$database->bind(':fk_bodega_id',      prop($request, 'fk_bodega_id'));
		$database->bind(':egreso_fecha',      prop($request, 'egreso_fecha'));
		$database->bind(':egreso_numero',     prop($request, 'egreso_numero'));
		$database->bind(':egreso_total',      prop($request, 'egreso_total'));
		$database->bind(':egreso_observacion', prop($request, 'egreso_observacion'));
		$database->bind(':egreso_estado',     prop($request, 'egreso_estado', 'ACTIVO'));

		$success = $database->execute();

		// Eliminar detalles anteriores
		$database->query('DELETE FROM inventarios.inv_egreso_detalle WHERE fk_egreso_id = :egreso_id');
		$database->bind(':egreso_id', $egreso_id);
		$database->execute();
		// Insertar nuevos detalles
		$detalles = prop($request, 'detalles');
		if (is_array($detalles)) {
			foreach ($detalles as $detalle) {
				$database->query('INSERT INTO inventarios.inv_egreso_detalle (
					fk_egreso_id,
					fk_producto_id,
					detalle_cantidad,
					detalle_costounitario
				) VALUES (
					:fk_egreso_id,
					:fk_producto_id,
					:detalle_cantidad,
					:detalle_costounitario
				)');
				$database->bind(':fk_egreso_id',      $egreso_id);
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
		jsonResponse(['msg' => 'Registro actualizado con exito', 'id' => $request->egreso_id], 200);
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
