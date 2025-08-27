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

	if (!isset($request->categoria_id)) {

		$database->query('INSERT INTO inventarios.inv_categorias (
			categoria_nombre
		) VALUES (
			:categoria_nombre ) RETURNING categoria_id ');

		$database->bind(':categoria_nombre', prop($request, 'categoria_nombre'));

		$inserted = $database->single(); // ejecuta y devuelve resultado
		if (!$inserted) {
			jsonResponse(['error' => 'Error al insertar', 'msg' => $database->getErrors()[2]], 500);
		}
		$database->endTransaction();
		$database->closeConnection();
		jsonResponse(['msg' => 'Registro creado con exito', 'id' => $inserted['categoria_id']], 201);
	} else {

		// $database = new Database();
		$database->query('UPDATE inventarios.inv_categorias SET 
						categoria_nombre = :categoria_nombre,
						categoria_estado = :categoria_estado
					WHERE categoria_id = :categoria_id');


		$database->bind(':categoria_id', prop($request, 'categoria_id'));
		$database->bind(':categoria_nombre', prop($request, 'categoria_nombre'));
		$database->bind(':categoria_estado', prop($request, 'categoria_estado'));

		$success = $database->execute();

		if (!$success) {
			jsonResponse(['error' => 'Error al actualizar', 'msg' => $database->getErrors()[2]], 500);
		}
		$database->endTransaction();
		$database->closeConnection();
		jsonResponse(['msg' => 'Registro actualizado con exito', 'id' => $request->categoria_id], 200);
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
