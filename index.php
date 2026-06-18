<?php
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;

    // Проверка логина и пароля
    if ($username === 'user' && $password === 'user') {
        $_SESSION['role'] = 'user';
        $_SESSION['username'] = $username;
        
        if ($remember) {
            setcookie('user_session', base64_encode($username), time() + 86400 * 30, '/');
        }
        
        header('Location: user.php');
        exit();
        
    } elseif ($username === 'admin' && $password === 'admin') {
        $_SESSION['role'] = 'admin';
        $_SESSION['username'] = $username;
        
        if ($remember) {
            setcookie('user_session', base64_encode($username), time() + 86400 * 30, '/');
        }
        
        header('Location: admin.php');
        exit();
        
    } else {
        $error = 'Неверный логин или пароль';
    }
}

// Проверка cookie "запомнить меня"
if (empty($error) && isset($_COOKIE['user_session'])) {
    $savedUser = base64_decode($_COOKIE['user_session']);
    if ($savedUser === 'user') {
        $_SESSION['role'] = 'user';
        header('Location: bot.php');
        exit();
    } elseif ($savedUser === 'admin') {
        $_SESSION['role'] = 'admin';
        header('Location: admin.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Университетский портал | Вход в систему</title>
    <link rel="stylesheet" href="style-common.css">
    <style>
        body {
            background-color: #FFFFFF;
            font-family: 'Arial', 'Helvetica Neue', Helvetica, sans-serif;
            color: #1F2A3E;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .university-header {
            padding: 1rem 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .header-container {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .logo-area h1 {
            font-family: 'DINPro', 'DIN', 'Segoe UI', system-ui, sans-serif;
            font-weight: 500;
            font-size: 1.8rem;
            color: white;
            margin: 0;
        }

        .logo-area p {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.85);
            margin-top: 0.25rem;
        }

        .header-links a {
            color: white;
            text-decoration: none;
            font-size: 0.95rem;
            transition: opacity 0.2s;
        }

        .header-links a:hover {
            opacity: 0.85;
            text-decoration: underline;
        }

        .auth-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.5rem;
        }

        .auth-card {
            background: #FFFFFF;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
            max-width: 480px;
            width: 100%;
            padding: 2.2rem 2rem 2.5rem;
            border: 1px solid #EFF0F2;
        }

        .auth-title {
            font-family: 'DINPro', 'DIN', 'Segoe UI', system-ui, sans-serif;
            font-weight: 500;
            font-size: 1.9rem;
            color: #004589;
            margin-bottom: 0.5rem;
        }

        .auth-sub {
            font-size: 0.95rem;
            color: #5F6C7A;
            margin-bottom: 2rem;
            border-left: 3px solid #F07C00;
            padding-left: 0.75rem;
        }

        .input-group {
            margin-bottom: 1.5rem;
        }

        .input-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #1F2A3E;
        }

        .input-field {
            width: 90%;
            padding: 0.9rem 1rem;
            font-size: 1rem;
            border: 1px solid #DCE1E6;
            border-radius: 14px;
            transition: all 0.2s;
            outline: none;
        }

        .input-field:focus {
            border-color: #004589;
            box-shadow: 0 0 0 3px rgba(0, 69, 137, 0.1);
        }

        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1.2rem 0 1.8rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .checkbox-label input {
            width: 18px;
            height: 18px;
            accent-color: #004589;
        }

        .btn-login {
            width: 100%;
            background-color: #F07C00;
            color: white;
            border: none;
            border-radius: 40px;
            padding: 0.9rem 0;
            font-size: 1.1rem;
            font-family: 'DINPro', 'DIN', 'Segoe UI', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 1.2rem;
        }

        .btn-login:hover {
            background-color: #E06E00;
            transform: translateY(-1px);
        }

        .error-message {
            background-color: #FFF2F0;
            border: 1px solid #FFCDCC;
            border-radius: 30px;
            padding: 10px 16px;
            font-size: 0.85rem;
            color: #B13E3E;
            text-align: center;
            margin-top: 1rem;
        }

        .demo-hint {
            background-color: #F9FAFB;
            border-radius: 16px;
            padding: 0.8rem 1rem;
            margin-top: 1.5rem;
            font-size: 0.75rem;
            text-align: center;
            border-left: 3px solid #F07C00;
        }

        .footer {
            background-color: #F8F9FC;
            border-top: 1px solid #EDEFF2;
            padding: 1.5rem 2rem;
            text-align: center;
            font-size: 0.75rem;
            color: #6C7A8A;
        }

        @media (max-width: 550px) {
            .auth-card { padding: 1.5rem; }
            .auth-title { font-size: 1.7rem; }
        }
    </style>
</head>
<body>

<header class="university-header">
   <img src="logotype-big.svg" >
</header>

<main class="auth-main">
    <div class="auth-card">
        <h2 class="auth-title">Добро пожаловать</h2>

        <form method="POST" action="">
            <div class="input-group">
                <label for="username">Логин</label>
                <input type="text" id="username" name="username" class="input-field" 
                       autocomplete="username" required>
            </div>

            <div class="input-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" class="input-field" 
                       autocomplete="current-password" required>
            </div>

            <div class="options-row">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember"> Запомнить меня
                </label>
            </div>

            <button type="submit" class="btn-login">Войти в систему →</button>
        </form>

        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>


    </div>
</main>


</body>
</html>