<?php
session_start();
require_once __DIR__ . '/../core/Database.php';

use Core\Database;

if (isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM wp_lottery_admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $admin['username'];
        header('Location: index.php');
        exit;
    } else {
        $error = '用户名或密码无效';
    }
}

// Generate default admin if not exists or ensure password is correct (for demo convenience)
$db = Database::getInstance();
$hash = password_hash('123456', PASSWORD_DEFAULT);
$check = $db->query("SELECT * FROM wp_lottery_admins WHERE username = 'admin'")->fetch();
if (!$check) {
    $db->prepare("INSERT INTO wp_lottery_admins (username, password) VALUES ('admin', ?)")->execute([$hash]);
} else {
    // Force update password for demo to ensure it works
    $db->prepare("UPDATE wp_lottery_admins SET password = ? WHERE username = 'admin'")->execute([$hash]);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <title>管理员登录 - 庄园抽奖系统</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white rounded-xl shadow-lg p-8">
        <div class="text-center mb-10">
            <h1 class="text-3xl font-bold text-gray-800">后台管理中心</h1>
            <p class="text-gray-500 mt-2">抽奖系统独立模块</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded mb-6 text-sm">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label class="block text-sm font-medium text-gray-700">用户名</label>
                <input type="text" name="username" required
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 p-2 border">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">密码</label>
                <input type="password" name="password" required
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 p-2 border">
            </div>
            <button type="submit"
                class="w-full bg-indigo-600 text-white py-2 rounded-md hover:bg-indigo-700 font-bold transition">登录系统</button>
        </form>

        <div class="mt-8 text-center text-xs text-gray-400">
            默认账号: admin / 123456
        </div>
    </div>
</body>

</html>