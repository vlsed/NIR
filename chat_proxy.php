<?php
/**
 * Прокси для взаимодействия с RAG API
 * Этот файл обрабатывает AJAX запросы из чата
 */

require_once 'api_client.php';

// Настройки API
$api_url = 'http://localhost:8000'; // URL вашего Python API
$api_key = ''; // Опционально

$client = new RAGAPIClient($api_url, $api_key);

// Получаем данные из запроса
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['question'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Вопрос не указан'
    ]);
    exit;
}

$question = trim($input['question']);
$limit = $input['limit'] ?? 3;
$threshold = $input['threshold'] ?? 0.5;

if (empty($question)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Вопрос не может быть пустым'
    ]);
    exit;
}

// Отправляем запрос к RAG API
$result = $client->askQuestion($question, $limit, $threshold);

// Возвращаем результат
header('Content-Type: application/json');
echo json_encode($result);
?>