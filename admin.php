<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Панель администратора | Управление документами</title>
    <style>
        /* Подключение шрифтов (DINPro-Medium для заголовков, Arial для текста) */
        @font-face {
            font-family: 'DINPro';
            src: local('DINPro-Medium'),
                 local('DINPro Medium'),
                 local('DINPro'),
                 url('https://fonts.cdnfonts.com/s/14872/DINPro-Medium.woff') format('woff');
            font-weight: 500;
            font-style: normal;
            font-display: swap;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #FFFFFF;
            font-family: 'Arial', 'Helvetica Neue', Helvetica, sans-serif;
            color: #1F2A3E;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ШАПКА: глубокий синий #004589 (как в auto.html и bot.html) */
        .university-header {
            padding: 1rem 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 20;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        /* Пустой логотип-заглушка, как в других файлах (там был только img, но стилизуем под единый вид) */
        .logo-area {
            display: flex;
            align-items: baseline;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .logo-area h1 {
            font-family: 'DINPro', 'DIN', 'Segoe UI', system-ui, sans-serif;
            font-weight: 500;
            font-size: 1.7rem;
            color: white;
            margin: 0;
            line-height: 1.2;
        }

        .admin-badge {
            background-color: rgba(255,255,255,0.2);
            border-radius: 40px;
            padding: 0.25rem 0.9rem;
            font-size: 0.75rem;
            font-family: 'Arial', sans-serif;
            color: #FFE6CC;
            border-left: 2px solid #F07C00;
        }

        .header-links {
            display: flex;
            gap: 1.5rem;
        }

        .header-links a {
            color: white;
            text-decoration: none;
            font-size: 0.95rem;
            font-family: 'Arial', sans-serif;
            transition: opacity 0.2s;
            opacity: 0.9;
        }

        .header-links a:hover {
            opacity: 1;
            text-decoration: underline;
        }

        /* Основной контейнер */
        .admin-container {
            max-width: 1280px;
            width: 100%;
            margin: 2rem auto;
            padding: 0 1.5rem;
            flex: 1;
        }

        /* Карточка админа */
        .admin-card {
            background: #FFFFFF;
            border-radius: 28px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05), 0 5px 12px rgba(0, 0, 0, 0.02);
            border: 1px solid #EFF0F2;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card-header {
            padding: 1.5rem 2rem;
            background-color: #F9FAFD;
            border-bottom: 1px solid #EDEFF2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card-header h2 {
            font-family: 'DINPro', 'DIN', 'Segoe UI', sans-serif;
            font-weight: 500;
            font-size: 1.6rem;
            color: #004589;
            letter-spacing: -0.2px;
        }

        .stats-info {
            background-color: #EFF5FF;
            border-radius: 40px;
            padding: 0.4rem 1.2rem;
            font-size: 0.85rem;
            color: #004589;
            font-weight: 500;
        }

        /* Область загрузки */
        .upload-section {
            padding: 2rem 2rem 1.5rem 2rem;
            background: #FFFFFF;
            border-bottom: 1px solid #F0F2F5;
        }

        .section-title {
            font-family: 'DINPro', 'DIN', 'Segoe UI', sans-serif;
            font-weight: 500;
            font-size: 1.2rem;
            color: #1F2A3E;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .upload-area {
            background-color: #FCFDFE;
            border: 2px dashed #CDD5E0;
            border-radius: 24px;
            padding: 2rem 1.5rem;
            text-align: center;
            transition: all 0.2s;
            cursor: pointer;
        }

        .upload-area:hover {
            border-color: #004589;
            background-color: #F8FAFE;
        }

        .upload-icon {
            font-size: 2.4rem;
            margin-bottom: 0.5rem;
        }

        .upload-text {
            font-size: 0.95rem;
            color: #3A4A5C;
            margin-bottom: 0.5rem;
        }

        .file-input {
            display: none;
        }

        .upload-btn-custom {
            background-color: #F07C00;
            color: white;
            border: none;
            border-radius: 40px;
            padding: 0.5rem 1.5rem;
            font-size: 0.85rem;
            font-family: 'DINPro', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 1rem;
            display: inline-block;
        }

        .upload-btn-custom:hover {
            background-color: #E06E00;
        }

        .file-preview-row {
            margin-top: 1.2rem;
            font-size: 0.85rem;
            background: #F4F7FB;
            border-radius: 60px;
            padding: 0.5rem 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            flex-wrap: wrap;
        }

        /* Список документов */
        .documents-list-section {
            padding: 1.5rem 2rem 2rem 2rem;
        }

        .list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.2rem;
            flex-wrap: wrap;
            gap: 0.8rem;
        }

        .search-box {
            display: flex;
            align-items: center;
            background: #F8F9FC;
            border-radius: 40px;
            padding: 0.3rem 1rem;
            border: 1px solid #E2E6EA;
        }

        .search-box input {
            border: none;
            background: transparent;
            padding: 0.5rem 0.2rem;
            font-size: 0.85rem;
            width: 200px;
            outline: none;
        }

        .table-wrapper {
            overflow-x: auto;
            border-radius: 20px;
            border: 1px solid #EDEFF2;
        }

        .documents-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .documents-table th {
            text-align: left;
            padding: 1rem 1.2rem;
            background-color: #F9FAFD;
            font-weight: 600;
            color: #1F2A3E;
            border-bottom: 1px solid #E4E8ED;
            font-family: 'DINPro', sans-serif;
        }

        .documents-table td {
            padding: 1rem 1.2rem;
            border-bottom: 1px solid #F0F2F5;
            vertical-align: middle;
        }

        .documents-table tr:hover {
            background-color: #FCFDFF;
        }

        .file-name {
            font-weight: 500;
            color: #004589;
            word-break: break-all;
            cursor: pointer;
            text-decoration: none;
        }

        .file-name:hover {
            text-decoration: underline;
            color: #F07C00;
        }

        .file-size {
            color: #6C7A8A;
            font-size: 0.8rem;
        }

        .delete-btn {
            background: none;
            border: none;
            color: #C23B22;
            cursor: pointer;
            font-size: 1.2rem;
            transition: transform 0.1s;
            padding: 0.3rem 0.6rem;
            border-radius: 30px;
        }

        .delete-btn:hover {
            background-color: #FFEFED;
            color: #A72F18;
            transform: scale(1.05);
        }

        .empty-row td {
            text-align: center;
            padding: 2.5rem;
            color: #8E9AA8;
        }

        /* Уведомления (тосты) */
        .toast-message {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: #1F2A3E;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            font-size: 0.85rem;
            z-index: 1000;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            animation: fadeInUp 0.2s ease;
            border-left: 4px solid #F07C00;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        footer {
            background-color: #F8F9FC;
            border-top: 1px solid #EDEFF2;
            padding: 1.2rem;
            text-align: center;
            font-size: 0.7rem;
            color: #6C7A8A;
        }

        @media (max-width: 680px) {
            .admin-container {
                padding: 0 1rem;
            }
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .upload-section, .documents-list-section {
                padding: 1.5rem;
            }
            .documents-table th, .documents-table td {
                padding: 0.8rem;
            }
            .header-container {
                flex-direction: column;
                align-items: flex-start;
            }
            .university-header {
                padding: 1rem 1.2rem;
            }
        }
    </style>
</head>
<body>


<header class="university-header">
    <img src="logotype-big.svg" >
</header>


<main class="admin-container">
    <div class="admin-card">
        <div class="card-header">
            <h2>📄 Управление документами</h2>
            <div class="stats-info" id="statsInfo">Загружено документов: <span id="docsCount">0</span></div>
        </div>

        <!-- Зона загрузки файлов -->
        <div class="upload-section">
            <div class="section-title">
                <span>📎 Загрузить новый документ</span>
            </div>
            <div class="upload-area" id="uploadArea">
                <div class="upload-icon">📂</div>
                <div class="upload-text">Перетащите файл сюда или нажмите для выбора</div>
                <input type="file" id="fileInput" class="file-input" multiple>
                <button type="button" class="upload-btn-custom" id="triggerFileBtn">Выбрать файлы</button>
            </div>
            <div id="uploadPreview" style="margin-top: 1rem;"></div>
        </div>

        <!-- Список документов с возможностью удаления -->
        <div class="documents-list-section">
            <div class="list-header">
                <div class="section-title" style="margin-bottom: 0;">
                    <span>📑 Все документы</span>
                </div>
                <div class="search-box">
                    <span>🔍</span>
                    <input type="text" id="searchInput" placeholder="Фильтр по названию...">
                </div>
            </div>
            <div class="table-wrapper">
                <table class="documents-table" id="documentsTable">
                    <thead>
                        <tr><th>Название файла</th><th>Размер</th><th>Дата загрузки</th><th style="width: 70px;">Действие</th></tr>
                    </thead>
                    <tbody id="documentsTbody">
                        <tr class="empty-row"><td colspan="4">📭 Документы отсутствуют. Загрузите первый документ.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>



<script>
    // ---------- Управление документами через API ----------
const API_URL = 'http://localhost:8000';
let documents = [];
let currentFilter = '';

// ============================================
// 1. ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ (определены первыми)
// ============================================

function showToast(message, isError = false) {
    // Удаляем старый тост
    const existingToast = document.querySelector('.toast-message');
    if (existingToast) existingToast.remove();
    
    const toast = document.createElement('div');
    toast.className = 'toast-message';
    toast.style.backgroundColor = isError ? '#B13E3E' : '#1F2A3E';
    toast.style.borderLeftColor = '#F07C00';
    toast.innerText = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        if (toast && toast.parentNode) toast.remove();
    }, 3500);
}

function formatFileSize(bytes) {
    if (!bytes || bytes === 0) return '0 Б';
    const k = 1024;
    const sizes = ['Б', 'КБ', 'МБ', 'ГБ'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

function formatDate(isoString) {
    if (!isoString) return '—';
    try {
        const d = new Date(isoString);
        return d.toLocaleDateString('ru-RU', { 
            day: '2-digit', 
            month: '2-digit', 
            year: 'numeric', 
            hour: '2-digit', 
            minute: '2-digit' 
        });
    } catch {
        return isoString;
    }
}

// ============================================
// 2. ФУНКЦИИ РАБОТЫ С ДАННЫМИ
// ============================================

function renderDocumentsTable() {
    const tbody = document.getElementById('documentsTbody');
    if (!tbody) return;
    
    const filter = currentFilter.toLowerCase();
    let filteredDocs = documents.filter(doc => 
        doc.source && doc.source.toLowerCase().includes(filter)
    );
    
    if (filteredDocs.length === 0) {
        tbody.innerHTML = `
            <tr class="empty-row">
                <td colspan="4">
                    ${documents.length === 0 ? '📭 Документы отсутствуют. Загрузите первый документ.' : '📭 Документы не найдены по вашему запросу.'}
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = '';
    filteredDocs.forEach((doc, index) => {
        const row = tbody.insertRow();
        
        // Название (источник)
        const nameCell = row.insertCell(0);
        const nameSpan = document.createElement('span');
        nameSpan.className = 'file-name';
        nameSpan.innerText = doc.source || 'Без имени';
        nameSpan.title = 'Нажмите для просмотра';
        nameSpan.addEventListener('click', () => {
            showDocumentText(doc);
        });
        nameCell.appendChild(nameSpan);
        
        // Размер (длина текста)
        const sizeCell = row.insertCell(1);
        sizeCell.className = 'file-size';
        sizeCell.innerText = formatFileSize(doc.length || 0);
        
        // Дата (берем из metadata или текущую)
        const dateCell = row.insertCell(2);
        const dateStr = doc.metadata && doc.metadata.uploaded_at ? doc.metadata.uploaded_at : new Date().toISOString();
        dateCell.innerText = formatDate(dateStr);
        
        // Кнопка удаления
        const actionCell = row.insertCell(3);
        const delBtn = document.createElement('button');
        delBtn.innerHTML = '🗑️';
        delBtn.className = 'delete-btn';
        delBtn.title = 'Удалить документ';
        delBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            deleteDocument(doc.id);
        });
        actionCell.appendChild(delBtn);
    });
}

function updateStats() {
    const countSpan = document.getElementById('docsCount');
    if (countSpan) countSpan.innerText = documents.length;
}

function showDocumentText(doc) {
    // Ищем полный текст документа
    fetch(`${API_URL}/documents`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.documents) {
                const fullDoc = data.data.documents.find(d => d.id === doc.id);
                if (fullDoc) {
                    const text = fullDoc.text || 'Текст не доступен';
                    const preview = text.length > 1000 ? text.substring(0, 1000) + '\n\n... (текст обрезан)' : text;
                    alert(`📄 ${doc.source}\n\n${preview}`);
                }
            }
        })
        .catch(error => {
            console.error('Ошибка получения текста:', error);
            showToast('❌ Не удалось загрузить текст документа', true);
        });
}

    function deleteDocument(docId) {
        if (!confirm(`Вы уверены, что хотите удалить этот документ?`)) {
            return;
        }
        
        showToast(`⏳ Удаление документа ID: ${docId}...`, false);
        
        fetch(`${API_URL}/documents/${docId}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(data => {
                    throw new Error(data.error || `HTTP ${response.status}`);
                });
            }
            return response.json();
        })
        .then(data => {
            console.log('Delete response:', data);
            
            if (data.success) {
                showToast(`✅ ${data.data.message || 'Документ удален'}`, false);
                // Обновляем список документов
                loadDocumentsFromAPI();
            } else {
                showToast(`❌ Ошибка удаления: ${data.error || 'Неизвестная ошибка'}`, true);
            }
        })
        .catch(error => {
            console.error('Delete error:', error);
            showToast(`❌ Ошибка: ${error.message}`, true);
        });
    }

// ============================================
// 3. ЗАГРУЗКА И ВЫГРУЗКА ДОКУМЕНТОВ
// ============================================

function loadDocumentsFromAPI() {
    console.log('📚 Загрузка документов из API...');
    
    fetch(`${API_URL}/documents`, {
        method: 'GET',
        headers: {
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('📚 Получены документы:', data);
        
        if (data.success && data.data && data.data.documents) {
            documents = data.data.documents;
            renderDocumentsTable();
            updateStats();
            showToast(`📚 Загружено ${documents.length} документов`, false);
        } else {
            documents = [];
            renderDocumentsTable();
            updateStats();
            showToast('📭 В базе нет документов', false);
        }
    })
    .catch(error => {
        console.error('❌ Ошибка загрузки документов:', error);
        showToast('❌ Не удалось загрузить список документов из API. Проверьте, запущен ли сервер.', true);
        documents = [];
        renderDocumentsTable();
        updateStats();
    });
}

function uploadDocumentToAPI(file) {
    const formData = new FormData();
    formData.append('document', file);
    
    showToast(`⏳ Загрузка "${file.name}" в систему...`, false);
    
    fetch('upload_proxy.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            return response.text().then(text => {
                console.error('HTTP Error:', response.status, text);
                throw new Error(`HTTP ${response.status}: ${text.substring(0, 200)}`);
            });
        }
        return response.json();
    })
    .then(data => {
        console.log('Upload response:', data);
        
        if (data.success) {
            showToast(`✅ "${file.name}" успешно загружен в базу знаний`, false);
            // Обновляем список документов из API
            setTimeout(loadDocumentsFromAPI, 1000);
        } else {
            const errorMsg = data.error || 'Неизвестная ошибка';
            showToast(`❌ Ошибка загрузки "${file.name}": ${errorMsg}`, true);
        }
    })
    .catch(error => {
        console.error('Upload error:', error);
        showToast(`❌ Ошибка: ${error.message}`, true);
    });
}

function handleFiles(files) {
    if (!files || files.length === 0) return;
    
    for (let file of files) {
        if (file.size > 10 * 1024 * 1024) {
            showToast(`Файл "${file.name}" >10 МБ, пропущен.`, true);
            continue;
        }
        
        const allowedExtensions = ['txt', 'pdf', 'doc', 'docx'];
        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowedExtensions.includes(ext)) {
            showToast(`Формат "${ext}" не поддерживается. Используйте: ${allowedExtensions.join(', ')}`, true);
            continue;
        }
        
        uploadDocumentToAPI(file);
    }
}

// ============================================
// 4. ИНИЦИАЛИЗАЦИЯ (запускается после загрузки страницы)
// ============================================

// Drag & drop и кнопки
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Загрузка панели администратора...');
    
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('fileInput');
    const triggerBtn = document.getElementById('triggerFileBtn');
    const searchInput = document.getElementById('searchInput');
    
    if (uploadArea) {
        uploadArea.addEventListener('click', (e) => {
            if (e.target === triggerBtn || triggerBtn.contains(e.target)) return;
            fileInput.click();
        });
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#004589';
            uploadArea.style.backgroundColor = '#F4F9FF';
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = '#CDD5E0';
            uploadArea.style.backgroundColor = '#FCFDFE';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#CDD5E0';
            uploadArea.style.backgroundColor = '#FCFDFE';
            const files = e.dataTransfer.files;
            if (files.length) handleFiles(files);
        });
    }
    
    if (triggerBtn) {
        triggerBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            fileInput.click();
        });
    }
    
    if (fileInput) {
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length) handleFiles(e.target.files);
            fileInput.value = '';
        });
    }
    
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            currentFilter = e.target.value;
            renderDocumentsTable();
        });
    }
    
    // Загружаем документы
    loadDocumentsFromAPI();
    
    // Обновляем список каждые 30 секунд
    setInterval(loadDocumentsFromAPI, 30000);
    
    // Показываем уведомление
    setTimeout(() => {
        showToast('📚 Панель администратора загружена', false);
    }, 500);
});
</script>
</body>
</html>