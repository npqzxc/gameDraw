<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/LotteryService.php';

use Core\LotteryService;

/**
 * [WordPress 集成说明] 
 * 1. 将本项目文件夹放入 WordPress 根目录
 * 2. 取消下方 require_once 和 get_current_user_id() 的注释
 * 3. 此时系统将自动识别 WP 登录状态
 */
// if (file_exists(__DIR__ . '/../wp-load.php')) {
//     require_once __DIR__ . '/../wp-load.php';
// }

$service = new LotteryService();

// 获取当前用户 ID
$userId = 1; // 默认演示 ID
// if (function_exists('get_current_user_id')) {
//    $wpUserId = get_current_user_id();
//    if ($wpUserId > 0) $userId = $wpUserId;
// }
$points = $service->getUserPoints($userId);
$logs = $service->getLogs($userId);
$cost = $service->getConfig('cost_per_draw', 100);

$message = '';
$drawResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'draw') {
    try {
        $drawResult = $service->draw($userId);
        $points = $drawResult['remaining_points'];
        $logs = $service->getLogs($userId);
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>庄园秘宝 - 《第五人格》风抽奖系统</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Ma+Shan+Zheng&family=Noto+Serif+SC:wght@400;700&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --color-gold: #c5a059;
            --color-orange: #ff8c00;
            --color-purple: #a333ff;
            --color-blue: #3377ff;
            --bg-dark: #0f0f12;
            --card-bg: #1a1a20;
        }

        body {
            background-color: var(--bg-dark);
            color: #d1d1d1;
            font-family: 'Noto Serif SC', serif;
            background-image: radial-gradient(circle at center, #1e1e26 0%, #0f0f12 100%);
        }

        .title-font {
            font-family: 'Ma Shan Zheng', cursive;
        }

        .quality-limited {
            color: var(--color-orange);
            text-shadow: 0 0 10px rgba(255, 140, 0, 0.5);
        }

        .quality-rare {
            color: var(--color-gold);
            text-shadow: 0 0 10px rgba(197, 160, 89, 0.5);
        }

        .quality-precious {
            color: var(--color-purple);
            text-shadow: 0 0 10px rgba(163, 51, 255, 0.5);
        }

        .quality-normal {
            color: var(--color-blue);
            text-shadow: 0 0 10px rgba(51, 119, 255, 0.5);
        }

        .draw-box {
            background: url('https://images.unsplash.com/photo-1614850523296-d8c1af93d400?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') center/cover;
            border: 2px solid #3a3a45;
            box-shadow: inset 0 0 100px rgba(0, 0, 0, 0.8);
        }

        .btn-draw {
            background: linear-gradient(135deg, #4a4a58 0%, #2a2a35 100%);
            border: 1px solid #5a5a68;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-draw:hover {
            transform: scale(1.05);
            border-color: var(--color-gold);
            box-shadow: 0 0 20px rgba(197, 160, 89, 0.3);
        }

        .glass-panel {
            background: rgba(26, 26, 32, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
    </style>
</head>

<body class="min-h-screen py-10 px-4">
    <div class="max-w-4xl mx-auto">
        <header class="text-center mb-12">
            <h1 class="text-5xl title-font quality-limited mb-4">庄园秘宝</h1>
            <p class="text-gray-400">调查隐藏在庄园深处的珍宝</p>
        </header>

        <main class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Left Panel: User Info & Actions -->
            <div class="md:col-span-2 space-y-8">
                <div class="glass-panel p-8 rounded-2xl text-center relative overflow-hidden">
                    <div
                        class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-transparent via-gold-500 to-transparent opacity-50">
                    </div>
                    <div class="mb-6">
                        <span class="text-sm uppercase tracking-widest text-gray-500">当前持有积分</span>
                        <div class="text-4xl font-bold text-white mt-2">
                            <?php echo number_format($points); ?>
                        </div>
                    </div>

                    <form method="POST" class="mt-8">
                        <input type="hidden" name="action" value="draw">
                        <button type="submit"
                            class="btn-draw w-full py-6 rounded-xl text-xl font-bold text-white mb-2 <?php echo $points < $cost ? 'opacity-50 cursor-not-allowed' : ''; ?>"
                            <?php echo $points < $cost ? 'disabled' : ''; ?>>
                            开启秘宝 (消耗
                            <?php echo $cost; ?> 积分)
                        </button>
                        <p class="text-xs text-gray-500 italic">开启秘宝可能获得限定物品</p>
                    </form>

                    <?php if ($message): ?>
                        <div class="mt-4 p-3 bg-red-900/30 border border-red-800 text-red-400 rounded-lg text-sm">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Result Display -->
                <?php if ($drawResult): ?>
                    <div
                        class="glass-panel p-8 rounded-2xl border-2 border-gold-500/30 animate-in fade-in zoom-in duration-500">
                        <h3 class="text-lg text-gray-400 mb-6 text-center">调查结果：</h3>
                        <div class="flex flex-col items-center">
                            <div
                                class="w-24 h-24 rounded-full bg-gray-800 flex items-center justify-center mb-4 border-2 quality-<?php echo $drawResult['prize']['quality']; ?>">
                                <svg class="w-12 h-12" fill="currentColor" viewBox="0 0 24 24">
                                    <path
                                        d="M12 2L1 21h22L12 2zm0 3.45l8.15 14.1H3.85L12 5.45zM11 11v4h2v-4h-2zm0 6v2h2v-2h-2z" />
                                </svg>
                            </div>
                            <div class="text-2xl font-bold quality-<?php echo $drawResult['prize']['quality']; ?>">
                                <?php echo htmlspecialchars($drawResult['prize']['name']); ?>
                            </div>
                            <div class="text-sm mt-1 uppercase tracking-widest opacity-70">
                                【
                                <?php
                                $q = $drawResult['prize']['quality'];
                                if ($q == 'limited')
                                    echo '限定 (金橙)';
                                elseif ($q == 'rare')
                                    echo '稀珍 (金色)';
                                elseif ($q == 'precious')
                                    echo '珍贵 (紫色)';
                                else
                                    echo '普通 (蓝色)';
                                ?>】
                            </div>

                            <?php if ($drawResult['card']): ?>
                                <div class="mt-6 p-4 bg-black/40 rounded-lg border border-gray-700 w-full text-center">
                                    <div class="text-xs text-gray-500 mb-2">兑换卡密</div>
                                    <div class="font-mono text-white text-lg">
                                        <?php echo htmlspecialchars($drawResult['card']['card_number']); ?>
                                    </div>
                                    <div class="font-mono text-gold-500 text-sm">
                                        <?php echo htmlspecialchars($drawResult['card']['card_password']); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Panel: History -->
            <div class="glass-panel p-6 rounded-2xl h-[600px] flex flex-col">
                <h3 class="text-xl title-font mb-6 border-b border-gray-800 pb-4">调查记录</h3>
                <div class="flex-1 overflow-y-auto space-y-4 pr-2">
                    <?php if (empty($logs)): ?>
                        <p class="text-center text-gray-600 mt-10">暂无历史记录</p>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <div
                                class="p-3 bg-white/5 rounded-lg border border-white/5 flex justify-between items-center text-sm">
                                <div>
                                    <div class="quality-<?php echo $log['prize_quality']; ?> font-bold">
                                        <?php echo htmlspecialchars($log['prize_name']); ?>
                                    </div>
                                    <div class="text-[10px] text-gray-600 mt-1">
                                        <?php echo $log['created_at']; ?>
                                    </div>
                                </div>
                                <?php if ($log['card_number']): ?>
                                    <button
                                        onclick="alert('卡号: <?php echo $log['card_number']; ?>\n密码: <?php echo $log['card_password']; ?>')"
                                        class="text-[10px] bg-gray-800 px-2 py-1 rounded hover:bg-gray-700">查看卡密</button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <footer class="mt-20 text-center text-gray-600 text-sm">
            <p>&copy; 2026 庄园抽奖系统. 复用 WordPress 数据库链接.</p>
            <div class="mt-4">
                <a href="/admin/index.php" class="underline hover:text-gray-400">进入管理后台</a>
            </div>
        </footer>
    </div>
</body>

</html>