<?php
/**
 * Класс для взаимодействия с RAG API (версия без cURL)
 */
class RAGAPIClient {
    private $api_url;
    private $api_key;
    private $timeout;
    
    public function __construct($api_url = 'http://localhost:8000', $api_key = '', $timeout = 30) {
        $this->api_url = rtrim($api_url, '/');
        $this->api_key = $api_key;
        $this->timeout = $timeout;
    }
    
    /**
     * Отправка вопроса к RAG системе
     */
    public function askQuestion($question, $limit = 3, $threshold = 0.5) {
        $url = $this->api_url . '/ask';
        
        $data = [
            'question' => $question,
            'limit' => $limit,
            'threshold' => $threshold
        ];
        
        return $this->makeRequest('POST', $url, $data);
    }
    
    /**
     * Добавление документа в базу знаний
     */
    public function addDocument($text, $source = 'web_upload', $metadata = []) {
        $url = $this->api_url . '/add-document';
        
        $data = [
            'text' => $text,
            'source' => $source,
            'metadata' => $metadata
        ];
        
        return $this->makeRequest('POST', $url, $data);
    }
    
    /**
     * Поиск релевантных документов
     */
    public function searchDocuments($query, $limit = 3) {
        $url = $this->api_url . '/documents/search';
        
        $data = [
            'question' => $query,
            'limit' => $limit
        ];
        
        return $this->makeRequest('POST', $url, $data);
    }
    
    /**
     * Получение статистики
     */
    public function getStatistics() {
        $url = $this->api_url . '/documents/stats';
        return $this->makeRequest('GET', $url);
    }
    
    /**
     * Выполнение HTTP запроса без cURL
     */
    private function makeRequest($method, $url, $data = null) {
        $options = [
            'http' => [
                'method' => $method,
                'header' => "Content-Type: application/json\r\n" .
                           "Accept: application/json\r\n",
                'timeout' => $this->timeout,
                'ignore_errors' => true
            ]
        ];
        
        // Добавляем API ключ если есть
        if (!empty($this->api_key)) {
            $options['http']['header'] .= "X-API-Key: " . $this->api_key . "\r\n";
        }
        
        // Добавляем данные для POST запроса
        if ($method === 'POST' && $data !== null) {
            $json_data = json_encode($data);
            if ($json_data === false) {
                return [
                    'success' => false,
                    'error' => 'Ошибка кодирования JSON: ' . json_last_error_msg()
                ];
            }
            $options['http']['content'] = $json_data;
            $options['http']['header'] .= "Content-Length: " . strlen($json_data) . "\r\n";
        }
        
        // Создаем контекст
        $context = stream_context_create($options);
        
        // Выполняем запрос
        $response = @file_get_contents($url, false, $context);
        
        // Получаем HTTP статус
        $httpCode = 200;
        if (isset($http_response_header[0])) {
            preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $matches);
            if (isset($matches[1])) {
                $httpCode = (int)$matches[1];
            }
        }
        
        if ($response === false) {
            return [
                'success' => false,
                'error' => 'Не удалось выполнить запрос. Проверьте, запущен ли API на ' . $this->api_url,
                'http_code' => $httpCode
            ];
        }
        
        $result = json_decode($response, true);
        if ($result === null) {
            return [
                'success' => false,
                'error' => 'Ошибка парсинга JSON ответа',
                'raw_response' => substr($response, 0, 200),
                'http_code' => $httpCode
            ];
        }
        
        if ($httpCode !== 200) {
            return [
                'success' => false,
                'error' => $result['detail'] ?? ($result['error'] ?? 'Unknown error'),
                'http_code' => $httpCode,
                'raw_response' => $response
            ];
        }
        
        return [
            'success' => true,
            'data' => $result
        ];
    }
}
?>