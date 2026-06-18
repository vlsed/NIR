<?php
/**
 * Прокси для загрузки документов в RAG систему
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

function logMessage($message) {
    $log = date('Y-m-d H:i:s') . " - " . $message . "\n";
    file_put_contents(__DIR__ . '/upload_debug.log', $log, FILE_APPEND);
}

function findPython() {
    $paths = [
        'python',
        'python3',
        'py',
        'C:\\Users\\HomePC\\AppData\\Local\\Programs\\Python\\Python310\\python.exe',
        'C:\\Python310\\python.exe',
        'C:\\Python3\\python.exe'
    ];
    
    foreach ($paths as $path) {
        $output = shell_exec("\"$path\" --version 2>&1");
        if (strpos($output, 'Python') !== false) {
            return $path;
        }
    }
    return 'python';
}

$PYTHON = findPython();
logMessage("Используется Python: $PYTHON");

logMessage("=== Новый запрос ===");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!isset($_FILES['document'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Файл не загружен']);
    exit;
}

if ($_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'Файл слишком большой',
        UPLOAD_ERR_FORM_SIZE => 'Файл слишком большой',
        UPLOAD_ERR_PARTIAL => 'Файл загружен частично',
        UPLOAD_ERR_NO_FILE => 'Файл не выбран',
        UPLOAD_ERR_NO_TMP_DIR => 'Нет временной папки',
        UPLOAD_ERR_CANT_WRITE => 'Ошибка записи',
        UPLOAD_ERR_EXTENSION => 'Ошибка расширения'
    ];
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $errors[$_FILES['document']['error']] ?? 'Неизвестная ошибка']);
    exit;
}

$file = $_FILES['document'];
$file_name = $file['name'];
$tmp_path = $file['tmp_name'];
$file_size = $file['size'];

logMessage("Файл: $file_name, Размер: $file_size");

if ($file_size > 10 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Файл слишком большой. Максимум 10MB']);
    exit;
}

$file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
logMessage("Расширение: $file_extension");

$text_content = '';

try {
    switch ($file_extension) {
        case 'txt':
            $text_content = file_get_contents($tmp_path);
            if ($text_content === false) {
                throw new Exception('Не удалось прочитать текстовый файл');
            }
            break;
            
        case 'pdf':
            logMessage("Извлечение текста из PDF...");
            $text_content = extractPdfText($tmp_path, $PYTHON);
            break;
            
        case 'doc':
        case 'docx':
            logMessage("Извлечение текста из Word...");
            $text_content = extractWordText($tmp_path, $PYTHON);
            break;
            
        default:
            throw new Exception('Неподдерживаемый формат: ' . $file_extension);
    }
    
    if (empty(trim($text_content))) {
        throw new Exception('Не удалось извлечь текст из файла');
    }
    
    logMessage("Текст извлечен, длина: " . strlen($text_content));
    logMessage("Первые 200 символов: " . substr($text_content, 0, 200));
    
    $result = sendToRagApi($text_content, $file_name, $file_size, $file_extension);
    
    echo json_encode([
        'success' => true,
        'data' => $result,
        'message' => 'Документ успешно загружен'
    ]);
    
} catch (Exception $e) {
    $errorMsg = $e->getMessage();
    logMessage("Ошибка: " . $errorMsg);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $errorMsg
    ]);
}

function sendToRagApi($text, $fileName, $fileSize, $fileType) {
    $apiUrl = 'http://localhost:8000/add-document';
    
    if (strlen($text) > 50000) {
        logMessage("Текст обрезан до 50000 символов");
        $text = substr($text, 0, 50000);
    }
    
    $data = [
        'text' => $text,
        'source' => 'upload_' . $fileName,
        'metadata' => [
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'uploaded_at' => date('Y-m-d H:i:s'),
            'file_type' => $fileType
        ]
    ];
    
    $jsonData = json_encode($data);
    if ($jsonData === false) {
        throw new Exception('Ошибка кодирования JSON: ' . json_last_error_msg());
    }
    
    logMessage("Отправка данных в API, размер JSON: " . strlen($jsonData));
    
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($jsonData),
                'Accept: application/json'
            ],
            'content' => $jsonData,
            'timeout' => 60,
            'ignore_errors' => true
        ]
    ];
    
    $context = stream_context_create($options);
    $response = @file_get_contents($apiUrl, false, $context);
    
    if ($response === false) {
        $error = error_get_last();
        $errorMsg = $error ? $error['message'] : 'Неизвестная ошибка';
        logMessage("Ошибка запроса: " . $errorMsg);
        throw new Exception('Не удалось подключиться к API: ' . $errorMsg);
    }
    
    logMessage("Ответ от API: " . substr($response, 0, 500));
    
    $statusCode = 200;
    if (isset($http_response_header[0])) {
        preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $matches);
        if (isset($matches[1])) {
            $statusCode = (int)$matches[1];
        }
    }
    
    if ($statusCode !== 200) {
        $errorData = json_decode($response, true);
        if ($errorData) {
            $errorMsg = '';
            if (isset($errorData['detail'])) {
                $errorMsg = is_array($errorData['detail']) ? json_encode($errorData['detail'], JSON_UNESCAPED_UNICODE) : $errorData['detail'];
            } elseif (isset($errorData['error'])) {
                $errorMsg = is_array($errorData['error']) ? json_encode($errorData['error'], JSON_UNESCAPED_UNICODE) : $errorData['error'];
            } else {
                $errorMsg = 'Неизвестная ошибка';
            }
            throw new Exception('Ошибка API: ' . $errorMsg);
        }
        throw new Exception("HTTP ошибка: $statusCode");
    }
    
    $result = json_decode($response, true);
    if ($result === null) {
        throw new Exception('Ошибка парсинга JSON ответа: ' . json_last_error_msg());
    }
    
    return $result;
}

function extractPdfText($pdfPath, $pythonCmd) {
    // Python скрипт с правильной кодировкой UTF-8
    $pythonScript = <<<'PYTHON'
import sys
import PyPDF2
import io

# Устанавливаем кодировку для вывода
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8', errors='replace')
sys.stderr = io.TextIOWrapper(sys.stderr.buffer, encoding='utf-8', errors='replace')

try:
    pdf_file = sys.argv[1]
    text = ''
    
    with open(pdf_file, 'rb') as file:
        pdf_reader = PyPDF2.PdfReader(file)
        for page in pdf_reader.pages:
            page_text = page.extract_text()
            if page_text:
                text += page_text + '\n'
    
    # Заменяем проблемные символы
    text = text.replace('\u2212', '-')  # Заменяем длинное тире на обычное
    text = text.replace('\u2014', '-')  # Заменяем другое тире
    text = text.replace('\u2013', '-')  # Заменяем короткое тире
    
    # Выводим текст
    print(text)
    
except Exception as e:
    print(f"ERROR: {str(e)}", file=sys.stderr)
    sys.exit(1)
PYTHON;

    $tempScript = tempnam(sys_get_temp_dir(), 'pdf_extract_') . '.py';
    file_put_contents($tempScript, $pythonScript);
    
    // Устанавливаем кодировку для вывода
    $command = sprintf(
        'chcp 65001 > nul && "%s" "%s" "%s" 2>&1',
        $pythonCmd,
        $tempScript,
        $pdfPath
    );
    
    logMessage("Выполнение команды: " . $command);
    $output = shell_exec($command);
    unlink($tempScript);
    
    if (strpos($output, 'ERROR:') !== false) {
        $error = str_replace('ERROR: ', '', $output);
        throw new Exception('PDF ошибка: ' . trim($error));
    }
    
    return trim($output);
}

function extractWordText($docPath, $pythonCmd) {
    $extension = pathinfo($docPath, PATHINFO_EXTENSION);
    
    if ($extension === 'docx' && class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($docPath) === true) {
            $content = $zip->getFromName('word/document.xml');
            $zip->close();
            if ($content) {
                $text = strip_tags($content);
                $text = preg_replace('/\s+/', ' ', $text);
                return trim($text);
            }
        }
    }
    
    $pythonScript = <<<'PYTHON'
import sys
import os
import io

sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8', errors='replace')
sys.stderr = io.TextIOWrapper(sys.stderr.buffer, encoding='utf-8', errors='replace')

def extract_docx(file_path):
    try:
        import docx2txt
        return docx2txt.process(file_path)
    except ImportError:
        try:
            from docx import Document
            doc = Document(file_path)
            return '\n'.join([paragraph.text for paragraph in doc.paragraphs])
        except ImportError:
            return None

def extract_doc(file_path):
    try:
        with open(file_path, 'rb') as f:
            content = f.read()
        import re
        text = re.findall(b'[\x20-\x7E]{4,}', content)
        if text:
            result = b' '.join(text).decode('utf-8', errors='ignore')
            return result
        return None
    except:
        return None

file_path = sys.argv[1]
ext = os.path.splitext(file_path)[1].lower()

text = None
if ext == '.docx':
    text = extract_docx(file_path)
elif ext == '.doc':
    text = extract_doc(file_path)

if text:
    print(text)
else:
    print("ERROR: Не удалось извлечь текст", file=sys.stderr)
    sys.exit(1)
PYTHON;

    $tempScript = tempnam(sys_get_temp_dir(), 'word_extract_') . '.py';
    file_put_contents($tempScript, $pythonScript);
    
    $command = sprintf(
        'chcp 65001 > nul && "%s" "%s" "%s" 2>&1',
        $pythonCmd,
        $tempScript,
        $docPath
    );
    
    logMessage("Выполнение команды: " . $command);
    $output = shell_exec($command);
    unlink($tempScript);
    
    if (strpos($output, 'ERROR:') !== false) {
        $error = str_replace('ERROR: ', '', $output);
        throw new Exception('Word ошибка: ' . trim($error));
    }
    
    return trim($output);
}
?>