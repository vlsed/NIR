import PyPDF2
import threading
import queue

class PDFStreamProcessor:
    def __init__(self, pdf_path, batch_size=10):
        self.pdf_path = pdf_path
        self.batch_size = batch_size
        self.queue = queue.Queue(maxsize=5)  # ограничиваем очередь
        
    def producer(self):
        """Читает PDF и помещает страницы в очередь"""
        with open(self.pdf_path, 'rb') as file:
            pdf_reader = PyPDF2.PdfReader(file)
            total_pages = len(pdf_reader.pages)
            
            batch = []
            for page_num in range(total_pages):
                page = pdf_reader.pages[page_num]
                text = page.extract_text()
                batch.append({
                    'page': page_num + 1,
                    'text': text
                })
                
                # Когда набрали batch_size страниц, отправляем в очередь
                if len(batch) >= self.batch_size or page_num == total_pages - 1:
                    self.queue.put(batch)
                    batch = []
            
            # Сигнал окончания
            self.queue.put(None)
    
    def consumer(self):
        """Обрабатывает данные из очереди"""
        while True:
            batch = self.queue.get()
            if batch is None:
                break
            
            print(f"Получен батч из {len(batch)} страниц")
            for page_data in batch:
                # Обработка каждой страницы
                process_page(page_data)
                print(page_data)
            
            self.queue.task_done()
    
    def process(self):
        """Запуск потоковой обработки"""
        producer_thread = threading.Thread(target=self.producer)
        consumer_thread = threading.Thread(target=self.consumer)
        
        producer_thread.start()
        consumer_thread.start()
        
        producer_thread.join()
        consumer_thread.join()

def process_page(page_data):
    """Функция обработки страницы"""
    print(f"Обработана страница {page_data['page']}, "
          f"символов: {len(page_data['text'])}")

# Использование
processor = PDFStreamProcessor("./data/NK_RF_21.01.2025.pdf", batch_size=5)
processor.process()