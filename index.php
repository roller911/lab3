<?php
session_start();

// Подключение к БД
$conn = new mysqli('localhost', 'root', '', 'lab3');

// Функция для хеширования пароля
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Функция проверки пароля
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// АВТОМАТИЧЕСКАЯ АВТОРИЗАЦИЯ через куки
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_user'])) {
    $userId = $_COOKIE['remember_user'];
    $result = $conn->query("SELECT * FROM users WHERE id = $userId");
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['bg_color'] = $user['bg_color'];
        $_SESSION['text_color'] = $user['text_color'];
    }
}

// РЕГИСТРАЦИЯ
if (isset($_POST['register'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $bg_color = $_POST['bg_color'] ?? '#ffffff';
    $text_color = $_POST['text_color'] ?? '#000000';
    
    // Проверяем, нет ли такого пользователя
    $check = $conn->query("SELECT id FROM users WHERE username = '$username'");
    
    if ($check->num_rows == 0) {
        $hashedPassword = hashPassword($password);
        $conn->query("INSERT INTO users (username, password, bg_color, text_color) 
                     VALUES ('$username', '$hashedPassword', '$bg_color', '$text_color')");
        
        echo "Регистрация успешна! Теперь войдите.";
    } else {
        echo "Пользователь уже существует!";
    }
}

// АВТОРИЗАЦИЯ
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    $result = $conn->query("SELECT * FROM users WHERE username = '$username'");
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        if (verifyPassword($password, $user['password'])) {
            // Сохраняем в сессии
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['bg_color'] = $user['bg_color'];
            $_SESSION['text_color'] = $user['text_color'];
            
            // Сохраняем в куки
            setcookie('user_bg_color', $user['bg_color'], time() + 86400 * 30, '/');
            setcookie('user_text_color', $user['text_color'], time() + 86400 * 30, '/');
            
            // Запоминаем пользователя (автовход)
            if ($remember) {
                setcookie('remember_user', $user['id'], time() + 86400 * 30, '/');
            }
            
            echo "Вход выполнен!";
        } else {
            echo "Неверный пароль!";
        }
    } else {
        echo "Пользователь не найден!";
    }
}

// СОХРАНЕНИЕ НАСТРОЕК
if (isset($_POST['save_settings']) && isset($_SESSION['user_id'])) {
    $bg_color = $_POST['bg_color'];
    $text_color = $_POST['text_color'];
    $user_id = $_SESSION['user_id'];
    
    $conn->query("UPDATE users SET bg_color = '$bg_color', text_color = '$text_color' WHERE id = $user_id");
    
    $_SESSION['bg_color'] = $bg_color;
    $_SESSION['text_color'] = $text_color;
    
    // Обновляем куки
    setcookie('user_bg_color', $bg_color, time() + 86400 * 30, '/');
    setcookie('user_text_color', $text_color, time() + 86400 * 30, '/');
    
    echo "Настройки сохранены!";
}

// ВЫХОД
if (isset($_GET['logout'])) {
    session_destroy();
    setcookie('remember_user', '', time() - 3600, '/');
    setcookie('user_bg_color', '', time() - 3600, '/');
    setcookie('user_text_color', '', time() - 3600, '/');
    header("Location: index.php");
    exit();
}

// Получаем настройки (из сессии или кук)
$bg_color = $_SESSION['bg_color'] ?? ($_COOKIE['user_bg_color'] ?? '#ffffff');
$text_color = $_SESSION['text_color'] ?? ($_COOKIE['user_text_color'] ?? '#000000');
?>

<!DOCTYPE html>
<html>
<head>
    <title>Простая авторизация</title>
    </head>
<body>

<h1>Простая система авторизации</h1>

<?php if (isset($_SESSION['user_id'])): ?>
    <!-- ЕСЛИ ПОЛЬЗОВАТЕЛЬ АВТОРИЗОВАН -->
    <div class="form-box">
        <h2>Привет, <?php echo $_SESSION['username']; ?>!</h2>
        
        <form method="POST">
            <h3>Настройки страницы:</h3>
            <label>Цвет фона:</label>
            <input type="color" name="bg_color" value="<?php echo $bg_color; ?>">
            
            <label>Цвет текста:</label>
            <input type="color" name="text_color" value="<?php echo $text_color; ?>">
            
            <button type="submit" name="save_settings">Сохранить настройки</button>
        </form>
        
        <p>Настройки сохраняются в БД и куки. При следующем входе будут восстановлены.</p>
        
        <a href="?logout=1"><button>Выйти</button></a>
    </div>

<?php else: ?>
    <!-- ЕСЛИ ПОЛЬЗОВАТЕЛЬ НЕ АВТОРИЗОВАН -->

    <!-- ФОРМА РЕГИСТРАЦИИ -->
    <div class="form-box">
        <h2>Регистрация</h2>
        <form method="POST">
            <input type="text" name="username" placeholder="Имя пользователя" required>
            <input type="password" name="password" placeholder="Пароль" required>
            
            <label>Настройки по умолчанию:</label>
            <input type="color" name="bg_color" value="#ffffff">
            <small>Цвет фона</small>
            
            <input type="color" name="text_color" value="#000000">
            <small>Цвет текста</small>
            
            <button type="submit" name="register">Зарегистрироваться</button>
        </form>
    </div>

    <!-- ФОРМА АВТОРИЗАЦИИ -->
    <div class="form-box">
        <h2>Вход</h2>
        <form method="POST">
            <input type="text" name="username" placeholder="Имя пользователя" required>
            <input type="password" name="password" placeholder="Пароль" required>
            
            <label>
                <input type="checkbox" name="remember"> Запомнить меня
                <small>(автовход при следующем посещении)</small>
            </label>
            
            <button type="submit" name="login">Войти</button>
        </form>
        
        <p>Тестовый пользователь: admin / 123456</p>
    </div>

<?php endif; ?>

<!-- ИНФОРМАЦИЯ О СИСТЕМЕ -->
<div class="form-box">
    <h3>Как работает система:</h3>
    <ol>
        <li><strong>Регистрация:</strong> Сохраняет логин, пароль (хешированный) и настройки в БД</li>
        <li><strong>Авторизация:</strong> Проверяет пароль, сохраняет данные в сессию и куки</li>
        <li><strong>"Запомнить меня":</strong> Сохраняет ID пользователя в куки на 30 дней</li>
        <li><strong>Автовход:</strong> При повторном посещении проверяет куки и автоматически входит</li>
        <li><strong>Настройки:</strong> Сохраняются в БД и передаются в куки для применения стилей</li>
        <li><strong>Выход:</strong> Удаляет все данные сессии и куки</li>
    </ol>
    
    <h3>Текущие значения:</h3>
    <p>Фон: <?php echo $bg_color; ?></p>
    <p>Текст: <?php echo $text_color; ?></p>
    <p>Статус: <?php echo isset($_SESSION['user_id']) ? 'Авторизован' : 'Не авторизован'; ?></p>
</div>

</body>
</html>