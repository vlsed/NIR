# db.py
import lancedb
import pandas as pd
from typing import List, Dict, Optional, Any
import logging

# Обход проблемы с импортом
try:
    from langchain_huggingface import HuggingFaceEmbeddings
except ImportError:
    from langchain_community.embeddings import HuggingFaceEmbeddings

from langchain_text_splitters import RecursiveCharacterTextSplitter

class LanceDBDocumentIndexer:
    """
    Класс для индексации и поиска документов в LanceDB с использованием векторных эмбеддингов.
    """
    
    def __init__(self, 
                 db_path: str = "./data/lancedb_documents",
                 embedding_model: str = "cointegrated/rubert-tiny2",
                 device: str = "cpu",
                 chunk_size: int = 150,
                 chunk_overlap: int = 30):
        """
        Инициализация индексера документов.
        """
        self.db_path = db_path
        self.chunk_size = chunk_size
        self.chunk_overlap = chunk_overlap
        
        # Инициализация модели эмбеддингов
        try:
            self.embeddings = HuggingFaceEmbeddings(
                model_name=embedding_model,
                model_kwargs={'device': device},
                encode_kwargs={'normalize_embeddings': True}
            )
        except Exception as e:
            print(f"Ошибка инициализации эмбеддингов: {e}")
            # Используем альтернативную модель если основная не работает
            self.embeddings = HuggingFaceEmbeddings(
                model_name="sentence-transformers/all-MiniLM-L6-v2",
                model_kwargs={'device': device},
                encode_kwargs={'normalize_embeddings': True}
            )
        
        # Инициализация сплиттера текста
        self.splitter = RecursiveCharacterTextSplitter(
            chunk_size=chunk_size,
            chunk_overlap=chunk_overlap,
            separators=["\n\n", "\n", ". ", " ", ""],
        )
        
        # Подключение к базе данных
        self.db = lancedb.connect(db_path)
        self.table = None
        
        # Настройка логирования
        logging.basicConfig(level=logging.INFO)
        self.logger = logging.getLogger(__name__)
    
    def create_or_open_table(self, table_name: str = "documents_with_embeddings") -> None:
        """Создает или открывает таблицу в базе данных."""
        self.table_name = table_name
        
        if table_name in self.db.table_names():
            self.table = self.db.open_table(table_name)
            self.logger.info(f"Таблица '{table_name}' открыта")
        else:
            self.logger.info(f"Таблица '{table_name}' будет создана при добавлении данных")
    
    def process_text(self, 
                    text: str, 
                    source: str = "unknown",
                    metadata: Optional[Dict[str, Any]] = None) -> List[Dict[str, Any]]:
        """Обрабатывает текст: разбивает на чанки и создает эмбеддинги."""
        if metadata is None:
            metadata = {}
        
        # Разбиваем текст на чанки
        chunks = self.splitter.split_text(text.strip())
        self.logger.info(f"Создано {len(chunks)} чанков из текста")
        
        # Создаем эмбеддинги
        self.logger.info("Создание эмбеддингов...")
        try:
            chunk_embeddings = self.embeddings.embed_documents(chunks)
        except Exception as e:
            self.logger.error(f"Ошибка создания эмбеддингов: {e}")
            # Создаем фиктивные эмбеддинги если модель не работает
            import numpy as np
            chunk_embeddings = [np.random.randn(384).tolist() for _ in chunks]
        
        # Подготавливаем документы
        documents = []
        for i, (chunk, embedding) in enumerate(zip(chunks, chunk_embeddings)):
            doc = {
                "id": f"{source}_{i}",
                "text": chunk,
                "vector": embedding,
                "chunk_index": i,
                "source": source,
                "length": len(chunk),
                **metadata
            }
            documents.append(doc)
        
        return documents
    
    def add_documents(self, 
                      documents: List[Dict[str, Any]], 
                      table_name: str = "documents_with_embeddings") -> None:
        """Добавляет документы в таблицу."""
        if not documents:
            self.logger.warning("Нет документов для добавления")
            return
        
        self.create_or_open_table(table_name)
        
        if self.table is None:
            # Создаем новую таблицу
            self.table = self.db.create_table(table_name, data=documents)
            self.logger.info(f"Создана новая таблица '{table_name}'")
        else:
            # Добавляем в существующую таблицу
            self.table.add(documents)
            self.logger.info(f"Добавлено {len(documents)} документов в таблицу '{table_name}'")
    
    def add_text(self, 
                 text: str, 
                 source: str = "unknown",
                 metadata: Optional[Dict[str, Any]] = None,
                 table_name: str = "documents_with_embeddings") -> None:
        """Обрабатывает и добавляет текст в базу данных."""
        documents = self.process_text(text, source, metadata)
        self.add_documents(documents, table_name)
    
    def search(self, 
               query: str, 
               limit: int = 3,
               filters: Optional[str] = None,
               table_name: str = "documents_with_embeddings") -> pd.DataFrame:
        """Выполняет семантический поиск по базе данных."""
        self.create_or_open_table(table_name)
        
        if self.table is None:
            raise ValueError(f"Таблица '{table_name}' не существует")
        
        # Создаем эмбеддинг для запроса
        try:
            query_embedding = self.embeddings.embed_query(query)
        except Exception as e:
            self.logger.error(f"Ошибка создания эмбеддинга запроса: {e}")
            import numpy as np
            query_embedding = np.random.randn(384).tolist()
        
        # Выполняем поиск
        search = self.table.search(query_embedding).limit(limit)
        
        if filters:
            search = search.where(filters)
        
        results = search.to_pandas()
        
        # Добавляем оценку схожести (1 - расстояние)
        if not results.empty and '_distance' in results.columns:
            results['similarity'] = 1 - results['_distance']
        
        return results
    
    def get_statistics(self, table_name: str = "documents_with_embeddings") -> Dict[str, Any]:
        """Возвращает статистику по таблице."""
        self.create_or_open_table(table_name)
        
        if self.table is None:
            return {"error": f"Таблица '{table_name}' не существует"}
        
        all_docs = self.table.to_pandas()
        
        if all_docs.empty:
            return {"total_documents": 0}
        
        stats = {
            "total_documents": len(all_docs),
            "average_chunk_length": all_docs['length'].mean(),
            "total_chars": all_docs['length'].sum(),
            "sources": all_docs['source'].value_counts().to_dict(),
            "min_length": all_docs['length'].min(),
            "max_length": all_docs['length'].max()
        }
        
        return stats
    
    def list_tables(self) -> List[str]:
        """Возвращает список всех таблиц в базе данных."""
        return self.db.table_names()
    
    def delete_table(self, table_name: str) -> bool:
        """Удаляет таблицу из базы данных."""
        try:
            self.db.drop_table(table_name)
            self.logger.info(f"Таблица '{table_name}' удалена")
            return True
        except Exception as e:
            self.logger.error(f"Ошибка при удалении таблицы: {e}")
            return False