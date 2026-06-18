import requests
import json

class GigaChat:
    def __init__(self, access_token):
        self.access_token = access_token
        self.api_url = "https://gigachat.devices.sberbank.ru/api/v1"
    
    def send_message(self, message, model="GigaChat", temperature=0.7, max_tokens=512):
        """Отправка сообщения модели"""
        url = f"{self.api_url}/chat/completions"
        
        headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'Authorization': f'Bearer {self.access_token}'
        }
        
        payload = {
            "model": model,
            "messages": [
                {
                    "role": "user",
                    "content": message
                }
            ],
            "temperature": temperature,
            "max_tokens": max_tokens
        }
        
        response = requests.post(url, headers=headers, json=payload, verify=False)
        
        if response.status_code == 200:
            return response.json()
        else:
            raise Exception(f"Ошибка отправки сообщения: {response.status_code} - {response.text}")

# Использование
if __name__ == "__main__":
    # Ваш существующий access token
    access_token = "eyJjdHkiOiJqd3QiLCJlbmMiOiJBMjU2Q0JDLUhTNTEyIiwiYWxnIjoiUlNBLU9BRVAtMjU2In0.rdhXFDvMypceeDn7Sv_YMBldzvR7NrB-JyxLVl0eFbqD5rS1fJlL_-JlEeCbtel6jiwGFpFfEmuc4FxaUWrfoM02H7i8LoyJAjAVAPL0o9wNSLPOPxGsu8arrJcBJwq_K7G2nB2Yoorv75aBxo27gsEIVAPkNm7f-TvRN3BEm7lHsH33KinggGp00h_uGmF9BNz6oaNxPtgetVd8uIyAcibr3X6zbxYjEF9lX6M0_ynpNogQf_J4g2FRT0gBYEgVc7zUbWUwzLK8AF0dgUqgf8QJva5fJwmvsip9w6a-ONApa1ZfoGV3N_EvJ6R7-dUTNVgMVyXrZ45Ns1Qj-DTB5w.TSEg9nZxLx2DgAMp4e-XPQ.8XUUroJm_EWKSA9u9quMWpB6hypB6RScpHRVZUpJ7enRcqvmj7sFYoLLGOaflV8udBg4IqcZAVdUHJ8hN5lFrirGJbLKFSScpmi1E34UZvVuErVbCVEHhSQLnOka_H-inV5eDnWH8AN6zcSiYtAuJnNhR_4Ah-_4LqnH013DnpFAJy7klsPgzmS9Tv0On-MjM53G7EXOOLdBJuGG9LRknu4CCysGNTL5UtVcwhayYOYIgLUZfDUNTxzEuAV0-KRDJBlFetVn9L7He6Tsraw4dw0gZqOvicMCDbrochiLvPMSAJ8URZJzI7THz7c7yXcp3a-doMqFKq02XL5WXX6ly98Q3AkCUjHaP1iBznqNRM0Au6qY8yLcgoCDq72OYkinchQncfLcCchH46lQiVDgD39nl4Mdz3m6alkb-r-Z5wgKFWlO7FRQq9hOEXne1o9nK9PNRFy3puC_CqeEdMjQlxVR-sn3OrLG2V_lGAI4P1z-5cw039G2alqYctrHWpMIleReSWCeKr4JQc8ndrIP-JPzheaRLgqkG4Dy4lLL8EfZQeji94lFnNLnx6CDtg8emP2xlc6lG1L0B_xJPWm2Bg9A_AdbNDhsDSvJyRXoa90-dKcH7I_mL4J79Bv4EsSZQQs5wAaanOJQLsmxbn8uXmb2L-mbi2OdAkqQ6N8HYbiclWOq5qo0OVA2qgnwXF_kZFjvSGVgOQCp8HmKGv0TKb9_mFcl53UPLNfAqlgeyYM.p3PuFecFadQgL1ONwe4lW8k8E1R5pGLU4cg-3PQaxao"
    
    gigachat = GigaChat(access_token)
    
    try:
        response = gigachat.send_message("Привет! Расскажи о возможностях GigaChat.")
        print("Ответ от GigaChat:")
        print(response['choices'][0]['message']['content'])
    except Exception as e:
        print(f"Ошибка: {e}")