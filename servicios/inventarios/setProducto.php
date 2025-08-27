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

	if (!isset($request->producto_id)) {

		$database->query('INSERT INTO inventarios.inv_productos (
			fk_usuario_id,fk_marca_id,fk_impuesto_id,fk_categoria_id,producto_nombre,producto_modelo,producto_descripcion,producto_ultimocosto,producto_costopromedio,producto_precioventa,producto_observacion,producto_imagen
		) VALUES (
			:fk_usuario_id,:fk_marca_id,:fk_impuesto_id,:fk_categoria_id,:producto_nombre,:producto_modelo,:producto_descripcion,:producto_ultimocosto,:producto_costopromedio,:producto_precioventa,:producto_observacion,:producto_imagen
		) RETURNING producto_id');

		$request->fk_usuario_id = 1; //TODO: asignacion temporal, se debe obtener desde el front o desde la sesion
		$database->bind(':fk_usuario_id',        prop($request, 'fk_usuario_id'));
		$database->bind(':fk_marca_id',          prop($request, 'fk_marca_id'));
		$database->bind(':fk_impuesto_id',       prop($request, 'fk_impuesto_id'));
		$database->bind(':fk_categoria_id',      prop($request, 'fk_categoria_id'));
		$database->bind(':producto_nombre',      prop($request, 'producto_nombre'));
		$database->bind(':producto_modelo',      prop($request, 'producto_modelo'));
		$database->bind(':producto_descripcion', prop($request, 'producto_descripcion'));
		$database->bind(':producto_ultimocosto', prop($request, 'producto_ultimocosto'));
		$database->bind(':producto_costopromedio', prop($request, 'producto_costopromedio'));
		$database->bind(':producto_precioventa', prop($request, 'producto_precioventa'));
		$database->bind(':producto_observacion', prop($request, 'producto_observacion'));
		$database->bind(':producto_imagen',      prop($request, 'producto_imagen'));

		$inserted = $database->single(); // ejecuta y devuelve resultado
		if (!$inserted) {
			jsonResponse(['error' => 'Error al insertar', 'msg' => $database->getErrors()[2]], 500);
		}
		$database->endTransaction();
		$database->closeConnection();
		jsonResponse(['msg' => 'Registro creado con exito', 'id' => $inserted['producto_id']], 201);
	} else {

		// $database = new Database();
		$database->query('UPDATE inventarios.inv_productos SET
							fk_usuario_id        = :fk_usuario_id,
							fk_marca_id          = :fk_marca_id,
							fk_impuesto_id       = :fk_impuesto_id,
							fk_categoria_id      = :fk_categoria_id,
							producto_nombre      = :producto_nombre,
							producto_modelo      = :producto_modelo,
							producto_descripcion = :producto_descripcion,
							producto_ultimocosto = :producto_ultimocosto,
							producto_costopromedio = :producto_costopromedio,
							producto_precioventa = :producto_precioventa,
							producto_observacion = :producto_observacion,
							producto_imagen      = :producto_imagen,
							producto_estado      = :producto_estado
						WHERE producto_id = :producto_id');


		$database->bind(':producto_id',           prop($request, 'producto_id'));
		$database->bind(':fk_usuario_id',         prop($request, 'fk_usuario_id'));
		$database->bind(':fk_marca_id',           prop($request, 'fk_marca_id'));
		$database->bind(':fk_impuesto_id',        prop($request, 'fk_impuesto_id'));
		$database->bind(':fk_categoria_id',       prop($request, 'fk_categoria_id'));
		$database->bind(':producto_nombre',       prop($request, 'producto_nombre'));
		$database->bind(':producto_modelo',       prop($request, 'producto_modelo'));
		$database->bind(':producto_descripcion',  prop($request, 'producto_descripcion'));
		$database->bind(':producto_ultimocosto',  prop($request, 'producto_ultimocosto'));
		$database->bind(':producto_costopromedio', prop($request, 'producto_costopromedio'));
		$database->bind(':producto_precioventa',  prop($request, 'producto_precioventa'));
		$database->bind(':producto_observacion',  prop($request, 'producto_observacion'));
		$database->bind(':producto_imagen',       prop($request, 'producto_imagen'));
		$database->bind(':producto_estado',       prop($request, 'producto_estado'));

		$success = $database->execute();

		if (!$success) {
			jsonResponse(['error' => 'Error al actualizar', 'msg' => $database->getErrors()[2]], 500);
		}
		$database->endTransaction();
		$database->closeConnection();
		jsonResponse(['msg' => 'Registro actualizado con exito', 'id' => $request->producto_id], 200);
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
