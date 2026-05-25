<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/LotteryService.php';

use Core\Database;

$db = Database::getInstance();

// Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_prize':
                $stmt = $db->prepare("INSERT INTO wp_lottery_prizes (name, quality, rate, is_active, use_card_code, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['name'],
                    $_POST['quality'],
                    $_POST['rate'],
                    isset($_POST['is_active']) ? 1 : 0,
                    isset($_POST['use_card_code']) ? 1 : 0,
                    !empty($_POST['start_time']) ? $_POST['start_time'] : null,
                    !empty($_POST['end_time']) ? $_POST['end_time'] : null
                ]);
                break;
            case 'update_config':
                foreach (['cost_per_draw', 'pity_threshold_precious', 'pity_threshold_rare', 'pity_threshold_limited'] as $key) {
                    $stmt = $db->prepare("UPDATE wp_lottery_config SET config_value = ? WHERE config_key = ?");
                    $stmt->execute([$_POST[$key], $key]);
                }
                break;
            case 'batch_cards':
                $prizeId = $_POST['prize_id'];
                $lines = explode("\n", $_POST['cards_data']);
                foreach ($lines as $line) {
                    $parts = explode(",", trim($line));
                    if (count($parts) >= 2) {
                        $stmt = $db->prepare("INSERT INTO wp_lottery_cards (prize_id, card_number, card_password) VALUES (?, ?, ?)");
                        $stmt->execute([$prizeId, $parts[0], $parts[1]]);
                    }
                }
                break;
        }
    }
}

// Fetch data
$prizes = $db->query("SELECT * FROM wp_lottery_prizes")->fetchAll();
$configStmt = $db->query("SELECT * FROM wp_lottery_config");
$config = [];
while ($row = $configStmt->fetch())
    $config[$row['config_key']] = $row['config_value'];

$highValueWins = $db->query("SELECT * FROM wp_lottery_high_value_wins ORDER BY created_at DESC LIMIT 50")->fetchAll();
$allLogs = $db->query("SELECT l.*, u.user_login FROM wp_lottery_logs l JOIN wp_users u ON l.user_id = u.ID ORDER BY l.created_at DESC LIMIT 100")->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <title>管理后台 - 庄园抽奖系统</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 min-h-screen text-gray-800">
    <nav class="bg-indigo-700 text-white p-4 shadow-lg">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">抽奖系统管理后台</h1>
            <div class="space-x-4">
                <a href="#prizes" class="hover:text-indigo-200">奖品管理</a>
                <a href="#config" class="hover:text-indigo-200">全局配置</a>
                <a href="#logs" class="hover:text-indigo-200">抽奖明细</a>
                <a href="/public/index.php" class="bg-white/20 px-3 py-1 rounded text-sm hover:bg-white/30">返回前台</a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-12">

        <!-- High Value Wins Notification -->
        <?php if (!empty($highValueWins)): ?>
            <section class="bg-white rounded-xl shadow-sm border border-orange-100 overflow-hidden">
                <div class="bg-orange-50 px-6 py-4 border-b border-orange-100 flex justify-between items-center">
                    <h2 class="text-lg font-bold text-orange-800">🔥 高价值中奖通知</h2>
                    <span class="text-xs text-orange-600 bg-orange-100 px-2 py-1 rounded-full">最新 50 条</span>
                </div>
                <div class="p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach (array_slice($highValueWins, 0, 6) as $win): ?>
                        <div class="flex items-center space-x-4 p-3 rounded-lg bg-orange-50/50 border border-orange-100">
                            <div
                                class="w-10 h-10 rounded-full bg-orange-200 flex items-center justify-center text-orange-700 font-bold">
                                <?php echo substr($win['user_login'], 0, 1); ?>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-gray-900">
                                    <?php echo $win['user_login']; ?> 抽中了
                                </div>
                                <div class="text-xs text-orange-600 font-bold">
                                    <?php echo $win['prize_name']; ?> (
                                    <?php echo $win['quality']; ?>)
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Config Section -->
        <section id="config" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <h2 class="text-lg font-bold">系统全局配置</h2>
            </div>
            <form method="POST" class="p-6 grid grid-cols-1 md:grid-cols-4 gap-6">
                <input type="hidden" name="action" value="update_config">
                <div>
                    <label class="block text-sm font-medium text-gray-700">单抽积分消耗</label>
                    <input type="number" name="cost_per_draw" value="<?php echo $config['cost_per_draw']; ?>"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border p-2">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">珍贵(紫)保底</label>
                    <input type="number" name="pity_threshold_precious"
                        value="<?php echo $config['pity_threshold_precious']; ?>"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border p-2">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">稀珍(金)保底</label>
                    <input type="number" name="pity_threshold_rare"
                        value="<?php echo $config['pity_threshold_rare']; ?>"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border p-2">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">限定(橙)保底</label>
                    <input type="number" name="pity_threshold_limited"
                        value="<?php echo $config['pity_threshold_limited']; ?>"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border p-2">
                </div>
                <div class="md:col-span-4 flex justify-end">
                    <button type="submit"
                        class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700">保存全局配置</button>
                </div>
            </form>
        </section>

        <!-- Prize Management -->
        <section id="prizes" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-1 bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h2 class="text-lg font-bold mb-6">新增/编辑奖品</h2>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_prize">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">奖品名称</label>
                        <input type="text" name="name" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">品质</label>
                            <select name="quality"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
                                <option value="normal">普通 (蓝色)</option>
                                <option value="precious">珍贵 (紫色)</option>
                                <option value="rare">稀珍 (金色)</option>
                                <option value="limited">限定 (金橙)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">爆率 (%)</label>
                            <input type="number" step="0.01" name="rate" required
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">上架时间</label>
                        <input type="datetime-local" name="start_time" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">下架时间</label>
                        <input type="datetime-local" name="end_time" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 text-sm">
                    </div>
                    <div class="flex items-center space-x-6 py-2">
                        <label class="flex items-center space-x-2">
                            <input type="checkbox" name="is_active" checked
                                class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm text-gray-700">启用</span>
                        </label>
                        <label class="flex items-center space-x-2">
                            <input type="checkbox" name="use_card_code" class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm text-gray-700">使用卡密发放</span>
                        </label>
                    </div>
                    <button type="submit"
                        class="w-full bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700">保存奖品</button>
                </form>

                <div class="mt-12 pt-8 border-t border-gray-100">
                    <h2 class="text-lg font-bold mb-4">批量导入卡密</h2>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="batch_cards">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">所属奖品</label>
                            <select name="prize_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
                                <?php foreach ($prizes as $p):
                                    if ($p['use_card_code']): ?>
                                        <option value="<?php echo $p['id']; ?>">
                                            <?php echo htmlspecialchars($p['name']); ?>
                                        </option>
                                    <?php endif; endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">卡密数据 (格式: 卡号,密码 一行一个)</label>
                            <textarea name="cards_data" rows="5"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 font-mono text-sm"
                                placeholder="GIFT-001,PWD-123"></textarea>
                        </div>
                        <button type="submit"
                            class="w-full bg-gray-800 text-white px-4 py-2 rounded-md hover:bg-gray-900">开始导入</button>
                    </form>
                </div>
            </div>

            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-bold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3 text-left">名称</th>
                            <th class="px-6 py-3 text-left">品质</th>
                            <th class="px-6 py-3 text-left">爆率 / 有效期限</th>
                            <th class="px-6 py-3 text-left">模式</th>
                            <th class="px-6 py-3 text-left">状态</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        <?php foreach ($prizes as $p): ?>
                            <tr>
                                <td class="px-6 py-4 font-bold">
                                    <?php echo htmlspecialchars($p['name']); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($p['quality'] == 'limited'): ?>
                                        <span
                                            class="px-2 py-1 rounded bg-orange-100 text-orange-800 text-xs font-bold">限定</span>
                                    <?php elseif ($p['quality'] == 'rare'): ?>
                                        <span
                                            class="px-2 py-1 rounded bg-yellow-100 text-yellow-800 text-xs font-bold">稀珍</span>
                                    <?php elseif ($p['quality'] == 'precious'): ?>
                                        <span
                                            class="px-2 py-1 rounded bg-purple-100 text-purple-800 text-xs font-bold">珍贵</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 rounded bg-blue-100 text-blue-800 text-xs font-bold">普通</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-indigo-600"><?php echo $p['rate']; ?>%</div>
                                    <div class="text-[10px] text-gray-400 mt-1">
                                        <?php if ($p['start_time'] || $p['end_time']): ?>
                                            <div>起: <?php echo $p['start_time'] ?: '不限'; ?></div>
                                            <div>止: <?php echo $p['end_time'] ?: '不限'; ?></div>
                                        <?php else: ?>
                                            永久在架
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-500">
                                    <?php echo $p['use_card_code'] ? '卡密' : '直发放'; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="<?php echo $p['is_active'] ? 'text-green-600' : 'text-red-600'; ?> font-bold">
                                        <?php echo $p['is_active'] ? '● 在架' : '○ 下架'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Lottery Logs -->
        <section id="logs" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h2 class="text-lg font-bold">抽奖历史记录 (全服)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs font-bold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3 text-left">时间</th>
                            <th class="px-6 py-3 text-left">用户</th>
                            <th class="px-6 py-3 text-left">所获奖励</th>
                            <th class="px-6 py-3 text-left">品质</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        <?php foreach ($allLogs as $log): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500">
                                    <?php echo $log['created_at']; ?>
                                </td>
                                <td class="px-6 py-4 font-medium text-indigo-700">
                                    <?php echo htmlspecialchars($log['user_login']); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php echo htmlspecialchars($log['prize_name']); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php
                                    $q = $log['prize_quality'];
                                    $colors = ['limited' => 'bg-orange-100 text-orange-800', 'rare' => 'bg-yellow-100 text-yellow-800', 'precious' => 'bg-purple-100 text-purple-800', 'normal' => 'bg-blue-100 text-blue-800'];
                                    echo "<span class='px-2 py-1 rounded text-xs font-bold " . ($colors[$q] ?? '') . "'>$q</span>";
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</body>

</html>