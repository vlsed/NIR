from flask import Flask, request, jsonify
from flask_cors import CORS
import sys
import io
import re
import json
import os
from datetime import datetime

# Устанавливаем кодировку для вывода
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8', errors='replace')
sys.stderr = io.TextIOWrapper(sys.stderr.buffer, encoding='utf-8', errors='replace')

app = Flask(__name__)
CORS(app, resources={r"/*": {"origins": "*", "methods": ["GET", "POST", "DELETE", "OPTIONS"]}})
app.config['MAX_CONTENT_LENGTH'] = 50 * 1024 * 1024

# Файл для хранения документов
DATA_FILE = 'documents_data.json'

documents = []
doc_counter = 0

# Функции для работы с файлом
def load_documents():
    global documents, doc_counter
    
    if os.path.exists(DATA_FILE):
        try:
            with open(DATA_FILE, 'r', encoding='utf-8') as f:
                data = json.load(f)
                documents = data.get('documents', [])
                doc_counter = data.get('doc_counter', 0)
                print(f"📚 Загружено {len(documents)} документов из файла")
                return True
        except Exception as e:
            print(f"⚠️ Ошибка загрузки данных: {e}")
            return False
    else:
        print("📭 Файл с данными не найден, создаем новый")
        return False

def save_documents():
    try:
        data = {
            'documents': documents,
            'doc_counter': doc_counter,
            'last_updated': str(datetime.now())
        }
        with open(DATA_FILE, 'w', encoding='utf-8') as f:
            json.dump(data, f, ensure_ascii=False, indent=2)
        print(f"💾 Сохранено {len(documents)} документов в файл")
        return True
    except Exception as e:
        print(f"❌ Ошибка сохранения данных: {e}")
        return False

# Загружаем документы при старте
load_documents()

# Функция для поиска релевантных частей документа
def find_relevant_chunks(text, query, num_chunks=3, chunk_size=1000):
    chunks = []
    for i in range(0, len(text), chunk_size):
        chunks.append({
            'text': text[i:i+chunk_size],
            'start': i,
            'end': min(i+chunk_size, len(text))
        })
    
    query_words = set(query.lower().split())
    relevant_chunks = []
    
    for chunk in chunks:
        chunk_words = set(chunk['text'].lower().split())
        overlap = len(query_words & chunk_words)
        score = overlap / max(len(query_words), 1)
        
        keywords = ['конкурс', 'платные', 'бакалавриат', 'специалитет', 'профессиональное образование', 'отдельный конкурс']
        keyword_score = 0
        for kw in keywords:
            if kw in chunk['text'].lower():
                keyword_score += 2
        
        total_score = score + keyword_score
        
        if total_score > 0:
            relevant_chunks.append({
                'text': chunk['text'],
                'score': total_score,
                'position': chunk['start']
            })
    
    relevant_chunks.sort(key=lambda x: x['score'], reverse=True)
    return relevant_chunks[:num_chunks]

def find_answer(text, query):
    patterns = [
        r'(отдельный конкурс[^.]*\.)',
        r'(конкурс[^.]*платные[^.]*\.)',
        r'(поступающих[^.]*платные[^.]*\.)',
        r'(бакалавриат[^.]*конкурс[^.]*\.)',
        r'(специалитет[^.]*конкурс[^.]*\.)',
        r'(профессиональное образование[^.]*конкурс[^.]*\.)'
    ]
    
    answers = []
    for pattern in patterns:
        matches = re.findall(pattern, text, re.IGNORECASE)
        if matches:
            answers.extend(matches)
    
    if answers:
        return '\n'.join(answers[:3])
    
    relevant = find_relevant_chunks(text, query, num_chunks=2)
    if relevant:
        return '\n\n'.join([chunk['text'] for chunk in relevant])
    
    return None

@app.route('/health', methods=['GET', 'OPTIONS'])
def health():
    if request.method == 'OPTIONS':
        return jsonify({})
    return jsonify({
        "status": "ok", 
        "message": "RAG System is running",
        "documents_count": len(documents)
    })

@app.route('/add-document', methods=['POST', 'OPTIONS'])
def add_document():
    global doc_counter
    
    if request.method == 'OPTIONS':
        return jsonify({})
    
    try:
        data = request.get_json(silent=True)
        if not data:
            return jsonify({"success": False, "error": "Нет данных"}), 422
        
        text = data.get('text', '')
        source = data.get('source', 'unknown')
        metadata = data.get('metadata', {})
        
        if not text or len(text.strip()) == 0:
            return jsonify({"success": False, "error": "Текст пустой"}), 422
        
        text = text.replace('\u2212', '-').replace('\u2014', '-').replace('\u2013', '-')
        
        doc_counter += 1
        documents.append({
            'id': doc_counter,
            'text': text,
            'source': source,
            'metadata': metadata
        })
        
        save_documents()
        
        print(f"✅ Добавлен документ #{doc_counter}: {source} (длина: {len(text)})")
        
        return jsonify({
            "success": True,
            "data": {
                "message": f"Документ добавлен. Всего: {len(documents)}",
                "source": source,
                "id": doc_counter
            }
        })
        
    except Exception as e:
        print(f"❌ Ошибка: {str(e)}")
        return jsonify({"success": False, "error": str(e)}), 500

@app.route('/ask', methods=['POST', 'OPTIONS'])
def ask():
    if request.method == 'OPTIONS':
        return jsonify({})
    
    try:
        data = request.get_json(silent=True)
        if not data:
            return jsonify({"success": False, "error": "Нет данных"}), 422
        
        question = data.get('question', '')
        if not question:
            return jsonify({"success": False, "error": "Вопрос пустой"}), 422
        
        print(f"❓ Вопрос: {question}")
        
        answer = f"📝 Вопрос: {question}\n\n"
        
        if documents:
            answer += f"📚 Найдено документов: {len(documents)}\n\n"
            
            found_answer = None
            found_source = None
            
            for doc in documents:
                doc_answer = find_answer(doc['text'], question)
                if doc_answer:
                    found_answer = doc_answer
                    found_source = doc['source']
                    break
            
            if found_answer:
                answer += "✅ **Найден ответ:**\n\n"
                answer += found_answer
                answer += "\n\n📎 Источник: " + found_source
            else:
                answer += "🔍 **Наиболее релевантные части документов:**\n\n"
                
                all_chunks = []
                for doc in documents:
                    chunks = find_relevant_chunks(doc['text'], question, num_chunks=2)
                    for chunk in chunks:
                        all_chunks.append({
                            'text': chunk['text'],
                            'score': chunk['score'],
                            'source': doc['source']
                        })
                
                all_chunks.sort(key=lambda x: x['score'], reverse=True)
                
                if all_chunks:
                    for i, chunk in enumerate(all_chunks[:3]):
                        answer += f"📄 {i+1}. {chunk['text']}\n"
                        answer += f"   Источник: {chunk['source']}\n\n"
                else:
                    answer += "⚠️ Не найдено релевантных документов для ответа на ваш вопрос.\n"
        else:
            answer += "⚠️ В базе нет документов. Загрузите документы через /add-document"
        
        return jsonify({
            "success": True,
            "data": {
                "answer": answer,
                "found_documents": len(documents) > 0,
                "total_documents": len(documents)
            }
        })
        
    except Exception as e:
        print(f"❌ Ошибка: {str(e)}")
        return jsonify({"success": False, "error": str(e)}), 500

@app.route('/documents', methods=['GET'])
def list_documents():
    docs = []
    for doc in documents:
        docs.append({
            'id': doc['id'],
            'source': doc['source'],
            'length': len(doc['text']),
            'metadata': doc.get('metadata', {})
        })
    return jsonify({
        "success": True,
        "data": {
            "total": len(docs),
            "documents": docs
        }
    })

@app.route('/documents/<int:doc_id>', methods=['GET'])
def get_document(doc_id):
    for doc in documents:
        if doc['id'] == doc_id:
            return jsonify({
                "success": True,
                "data": doc
            })
    return jsonify({"success": False, "error": "Документ не найден"}), 404

@app.route('/documents/<int:doc_id>', methods=['DELETE', 'OPTIONS'])
def delete_document(doc_id):
    """Удаление документа по ID"""
    if request.method == 'OPTIONS':
        return jsonify({})
    
    try:
        found = None
        for i, doc in enumerate(documents):
            if doc['id'] == doc_id:
                found = (i, doc)
                break
        
        if not found:
            return jsonify({"success": False, "error": f"Документ с ID {doc_id} не найден"}), 404
        
        index, doc = found
        doc_source = doc['source']
        
        documents.pop(index)
        save_documents()
        
        print(f"🗑️ Удален документ #{doc_id}: {doc_source}")
        
        return jsonify({
            "success": True,
            "data": {
                "message": f"Документ '{doc_source}' успешно удален",
                "id": doc_id,
                "source": doc_source,
                "remaining": len(documents)
            }
        })
        
    except Exception as e:
        print(f"❌ Ошибка удаления: {str(e)}")
        return jsonify({"success": False, "error": str(e)}), 500

@app.route('/documents/clear-all', methods=['POST', 'OPTIONS'])
def clear_all_documents():
    """Удаление всех документов"""
    if request.method == 'OPTIONS':
        return jsonify({})
    
    global documents, doc_counter
    
    try:
        count = len(documents)
        documents = []
        doc_counter = 0
        save_documents()
        
        print(f"🗑️ Удалены все {count} документов")
        
        return jsonify({
            "success": True,
            "data": {
                "message": f"Удалены все {count} документов",
                "deleted_count": count
            }
        })
        
    except Exception as e:
        print(f"❌ Ошибка удаления: {str(e)}")
        return jsonify({"success": False, "error": str(e)}), 500

@app.route('/search', methods=['POST', 'OPTIONS'])
def search_documents():
    if request.method == 'OPTIONS':
        return jsonify({})
    
    try:
        data = request.get_json(silent=True)
        if not data:
            return jsonify({"success": False, "error": "Нет данных"}), 422
        
        query = data.get('query', '')
        if not query:
            return jsonify({"success": False, "error": "Запрос пустой"}), 422
        
        results = []
        for doc in documents:
            chunks = find_relevant_chunks(doc['text'], query, num_chunks=3)
            for chunk in chunks:
                results.append({
                    'text': chunk['text'],
                    'score': chunk['score'],
                    'source': doc['source']
                })
        
        results.sort(key=lambda x: x['score'], reverse=True)
        
        return jsonify({
            "success": True,
            "data": {
                "results": results[:5],
                "total": len(results)
            }
        })
        
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500

@app.route('/stats', methods=['GET'])
def get_stats():
    return jsonify({
        "success": True,
        "data": {
            "total_documents": len(documents),
            "total_chars": sum(len(doc['text']) for doc in documents),
            "sources": list(set(doc['source'] for doc in documents))
        }
    })

if __name__ == '__main__':
    print("\n" + "="*60)
    print("🚀 ЗАПУСК RAG API с удалением")
    print("="*60)
    print(f"📚 Документов в базе: {len(documents)}")
    print(f"💾 Файл данных: {DATA_FILE}")
    print("="*60)
    print("📌 POST /add-document - добавить документ")
    print("📌 POST /ask - задать вопрос")
    print("📌 GET /documents - список документов")
    print("📌 DELETE /documents/<id> - удалить документ")
    print("📌 POST /documents/clear-all - удалить все")
    print("="*60 + "\n")
    
    app.run(host='0.0.0.0', port=8000, debug=True, threaded=True)