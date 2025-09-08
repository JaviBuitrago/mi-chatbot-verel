<?php
header('Access-Control-Allow-Origin: *');
// ¡SOLUCIÓN FINAL!
// MANTÉN TU CLAVE DE API DE GOOGLE GEMINI AQUÍ EN EL SERVIDOR
$gemini_api_key = 'AIzaSyAx1S86i0GyPsHlz8h77UclGh1GS_UYiB0';

// URL del endpoint de la API de Gemini
$api_url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=' . $gemini_api_key;

// Asegurar que solo se acepten peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Obtener los datos JSON enviados desde JavaScript
$input_json = file_get_contents('php://input');
$input_data = json_decode($input_json, true);

// Preparamos la respuesta para el navegador
header('Content-Type: application/json');

// Manejar caso de datos vacíos o inválidos
if (empty($input_data) || !isset($input_data['question'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No se recibió una pregunta válida.']);
    exit;
}
$user_question = $input_data['question'];

// Preparar el cuerpo de la solicitud para la IA de Gemini
$request_body = json_encode([
    'contents' => [
        [
            'role' => 'user',
            'parts' => [
                ['text' => $user_question]
            ]
        ]
    ]
]);

// Inicializar cURL para hacer la solicitud (Esta es la versión más confiable)
$ch = curl_init($api_url);

// Configurar las opciones de cURL
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $request_body);

// TEMPORALMENTE DESHABILITAR LA VERIFICACIÓN SSL PARA EL DIAGNÓSTICO
// Esto resuelve problemas de certificado en algunos servidores de GoDaddy
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

// Ejecutar la solicitud y obtener la respuesta de la IA
$response = curl_exec($ch);

// Manejar errores de cURL
if (curl_errno($ch)) {
    $curl_error = curl_error($ch);
    echo json_encode(['error' => 'Error de cURL: ' . $curl_error]);
    exit;
}

// Cerrar la sesión cURL
curl_close($ch);

// Decodificar la respuesta JSON de Gemini
$ai_response_data = json_decode($response, true);

// Manejar posibles errores en la respuesta de Gemini
if (isset($ai_response_data['error'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de la API: ' . $ai_response_data['error']['message']]);
    exit;
}

// Asegurarse de que el formato de respuesta sea el esperado
if (!isset($ai_response_data['candidates'][0]['content']['parts'][0]['text'])) {
    http_response_code(500);
    echo json_encode(['error' => 'La API de Gemini no devolvió una respuesta de texto válida. Asegúrate de que la clave de API sea correcta y esté activa.']);
    exit;
}

// Obtener el contenido de la respuesta
$ai_response_content = $ai_response_data['candidates'][0]['content']['parts'][0]['text'];

// Devolver la respuesta al JavaScript
echo json_encode(['response' => $ai_response_content]);
?>