<?php
session_start();

// Kullanıcı giriş yapmış mı kontrol et
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hicret</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hicret-gradient {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 25%, #bbf7d0 50%, #86efac 100%);
        }
        .tropical-accent {
            background: linear-gradient(45deg, #22c55e, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        @media (max-width: 1024px) {
            nav .flex {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
                height: auto;
                padding: 0.75rem 0;
            }
            nav .flex > .flex.items-center.space-x-4 {
                width: 100%;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 0.75rem;
            }
            nav .flex > .flex.items-center.space-x-4 span {
                font-size: 0.9rem;
            }
            main {
                padding: 1.5rem 1rem !important;
            }
            .grid {
                grid-template-columns: 1fr !important;
            }
            .bg-green-50 .flex.items-center.justify-center.space-x-6 {
                flex-wrap: wrap;
            }
        }
        @media (max-width: 640px) {
            nav .flex > .flex.items-center {
                flex-direction: column;
                align-items: flex-start;
                width: 100%;
            }
            nav .flex > .flex.items-center.space-x-4 {
                align-items: stretch;
            }
            nav .flex > .flex.items-center.space-x-4 a {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body class="hicret-gradient min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <img src="images/logo.png" alt="Hicret Logo" class="h-10 w-auto mr-3 object-contain">
                        <h1 class="text-xl font-bold tropical-accent">Hicret Dashboard</h1>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-green-700 font-medium">
                        <i class="fas fa-user-circle mr-2 text-green-600"></i>
                        Hoş geldin, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                    </span>
                    <a href="logout.php" class="bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white px-4 py-2 rounded-lg transition duration-200 font-medium">
                        <i class="fas fa-sign-out-alt mr-2"></i>Çıkış Yap
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h2 class="text-2xl font-bold tropical-accent mb-4">
                        <i class="fas fa-leaf mr-2 text-green-600"></i>
                        Hicret Dashboard
                    </h2>
                    <p class="text-green-700 mb-6 font-medium">
                        Hicret ailesine hoş geldiniz! Kurumsal gıda çözümleriniz için dashboard'unuz hazır.
                    </p>
                    
                    <!-- Kullanıcı Bilgileri Kartı -->
                    <div class="bg-green-50 border-2 border-green-200 rounded-lg p-6 shadow-lg">
                        <h3 class="text-lg font-semibold text-green-800 mb-4">
                            <i class="fas fa-user-circle mr-2 text-green-600"></i>
                            Kullanıcı Bilgileri
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-green-700">Ad:</label>
                                <p class="text-green-900 font-semibold"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-green-700">E-posta:</label>
                                <p class="text-green-900 font-semibold"><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                            </div>
                        </div>
                        
                        <!-- Hicret Özellikler -->
                        <div class="mt-6 pt-4 border-t border-green-200">
                            <div class="flex items-center justify-center space-x-6 text-green-600">
                                <div class="text-center">
                                    <i class="fas fa-seedling text-2xl mb-2"></i>
                                    <p class="text-xs font-medium">Doğal</p>
                                </div>
                                <div class="text-center">
                                    <i class="fas fa-shield-alt text-2xl mb-2"></i>
                                    <p class="text-xs font-medium">Güvenilir</p>
                                </div>
                                <div class="text-center">
                                    <i class="fas fa-star text-2xl mb-2"></i>
                                    <p class="text-xs font-medium">Kaliteli</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
