<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Hicret</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
        body { 
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .poppins-font {
            font-family: 'Poppins', sans-serif;
        }
        .hicret-gradient {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 25%, #bbf7d0 50%, #86efac 100%);
        }
        .intro-section {
            position: relative;
            overflow: hidden;
            background: #15813d;
            backdrop-filter: blur(10px);
        }
        .intro-section::before,
        .intro-section::after {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }
        .intro-section::before {
            background:
                radial-gradient(circle at 15% 25%, rgba(240, 253, 244, 0.45), transparent 40%),
                radial-gradient(circle at 80% 10%, rgba(187, 247, 208, 0.25), transparent 55%),
                radial-gradient(circle at 65% 70%, rgba(16, 185, 129, 0.35), transparent 45%);
            opacity: 0.7;
        }
        .intro-section::after {
            background-image:
                radial-gradient(1.6px 1.6px at 20% 30%, rgba(255,255,255,0.9), transparent 55%),
                radial-gradient(1.2px 1.2px at 40% 80%, rgba(226, 252, 237, 0.8), transparent 55%),
                radial-gradient(1.4px 1.4px at 65% 35%, rgba(255,255,255,0.7), transparent 60%),
                radial-gradient(1.1px 1.1px at 85% 60%, rgba(255,255,255,0.85), transparent 60%);
            background-size: 400px 400px, 520px 520px, 360px 360px, 600px 600px;
            animation: starDrift 38s linear infinite, starBlink 7s ease-in-out infinite;
            opacity: 0.6;
        }
        @keyframes starDrift {
            0% {
                background-position: 0px 0px, 0px 0px, 0px 0px, 0px 0px;
            }
            100% {
                background-position: 200px -200px, -180px 180px, 160px -120px, -220px 220px;
            }
        }
        @keyframes starBlink {
            0%, 100% { opacity: 0.65; }
            40% { opacity: 0.85; }
            70% { opacity: 0.5; }
        }
        .intro-section > * {
            position: relative;
            z-index: 1;
        }
        .hero-slider {
            overflow: hidden;
        }
        .animate-hero-text {
            display: inline-block;
            transform: translateX(-110%);
            animation: slideIn 1.2s cubic-bezier(0.65, 0, 0.35, 1) forwards;
        }
        @keyframes slideIn {
            0% { transform: translateX(-110%); opacity: 0; }
            60% { transform: translateX(4%); opacity: 1; }
            100% { transform: translateX(0); opacity: 1; }
        }
        .login-section {
            background: #ffffff;
        }
        .input-icon { 
            transition: all 0.2s ease; 
        }
        .input-group:hover .input-icon { 
            color: #22c55e;
            transform: translateX(-1px);
        }
        input:focus + .input-icon {
            color: #16a34a;
        }
        .feature-item {
            transition: all 0.3s ease;
        }
        .feature-item:hover {
            transform: translateX(10px);
        }
    </style>
</head>
<body class="hicret-gradient min-h-screen">
    <div class="min-h-screen flex overflow-hidden">
        <!-- Sol Taraf - Tanıtım Bölümü -->
        <div class="hidden lg:flex lg:w-1/2 intro-section items-center justify-center p-12 rounded-tr-3xl rounded-br-3xl">
            <div class="max-w-md text-white">
                <div class="mb-12">
                    <div class="hero-slider mb-8">
                        <h1 class="text-5xl font-bold text-white poppins-font tracking-tight">
                            <span class="animate-hero-text">Hicret Kuruyemiş</span>
                        </h1>
                    </div>
                    <p class="text-xl text-green-100 poppins-font font-light">Doğal lezzetin adresi</p>
                </div>

                <div class="space-y-6">
                    <div class="feature-item flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-seedling text-white"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="font-semibold text-lg text-white poppins-font">%100 Doğal</h3>
                            <p class="text-green-100 poppins-font text-sm">Hiçbir katkı maddesi içermeyen, doğal kuruyemişler</p>
                        </div>
                    </div>

                    <div class="feature-item flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-award text-white"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="font-semibold text-lg text-white poppins-font">Premium Kalite</h3>
                            <p class="text-green-100 poppins-font text-sm">En kaliteli hammaddelerden üretilen lezzetli ürünler</p>
                        </div>
                    </div>

                    <div class="feature-item flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-shipping-fast text-white"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="font-semibold text-lg text-white poppins-font">Hızlı Teslimat</h3>
                            <p class="text-green-100 poppins-font text-sm">Türkiye geneline güvenli ve hızlı kargo</p>
                        </div>
                    </div>

                    <div class="feature-item flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-heart text-white"></i>
                            </div>
                        </div>
                        <div>
                            <h3 class="font-semibold text-lg text-white poppins-font">Sağlıklı Yaşam</h3>
                            <p class="text-green-100 poppins-font text-sm">Besleyici değeri yüksek, sağlıklı atıştırmalıklar</p>
                        </div>
                    </div>
                </div>

                <div class="mt-8 pt-8 border-t border-white border-opacity-20">
                    <p class="text-green-100 text-sm">
                        <i class="fas fa-quote-left mr-2"></i>
                        "Doğanın en güzel lezzetlerini sofralarınıza taşıyoruz"
                    </p>
                </div>
            </div>
        </div>

        <!-- Sağ Taraf - Login Formu -->
        <div class="w-full lg:w-1/2 login-section flex items-center justify-center p-6 lg:p-12 rounded-tr-3xl rounded-br-3xl">
            <div class="max-w-md w-full">
                <!-- LOGO (Mobile) -->
                <div class="lg:hidden flex items-center justify-center mb-10">
                    <img src="frontend/images/logo.png" alt="Hicret Logo" class="h-20 w-auto">
                </div>

                <!-- Başlık -->
                <div class="mb-10">
                    <h2 class="text-3xl lg:text-4xl font-bold text-slate-900 mb-3 poppins-font">Hoş Geldiniz</h2>
                    <p class="text-slate-500 text-base">Hesabınıza giriş yapın ve verilerinize anında erişin</p>
                </div>

                <!-- HATA -->
                <?php if (isset($error)): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6 flex items-start">
                        <i class="fas fa-exclamation-circle w-5 h-5 mr-2 flex-shrink-0 mt-0.5"></i>
                        <span class="text-sm"><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <!-- FORM START -->
                <form method="POST" action="index.php?action=login" class="space-y-6">
                    <!-- TELEFON NUMARASI -->
                    <div class="input-group">
                        <label class="block text-sm font-semibold text-slate-700 mb-2.5">
                            Telefon Numarası
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-phone w-5 h-5 text-slate-400 input-icon"></i>
                            </div>
                            <input 
                                type="text" 
                                name="email" 
                                required
                                autofocus
                                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                class="w-full pl-12 pr-4 py-3.5 text-base border-2 border-slate-200 rounded-xl bg-white text-slate-900 placeholder-slate-400 focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-500/10 hover:border-slate-300 transition-all"
                                placeholder="05551234567"
                            >
                        </div>
                    </div>

                    <!-- ŞİFRE -->
                    <div class="input-group">
                        <label class="block text-sm font-semibold text-slate-700 mb-2.5">
                            Şifre
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-lock w-5 h-5 text-slate-400 input-icon"></i>
                            </div>
                            <input 
                                type="password" 
                                name="password" 
                                id="password"
                                required
                                class="w-full pl-12 pr-12 py-3.5 text-base border-2 border-slate-200 rounded-xl bg-white text-slate-900 placeholder-slate-400 focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-500/10 hover:border-slate-300 transition-all"
                                placeholder="••••••••"
                            >
                            <button 
                                type="button" 
                                onclick="togglePassword()"
                                class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-green-600 transition-colors"
                            >
                                <i id="eye-icon" class="fas fa-eye w-5 h-5"></i>
                            </button>
                        </div>
                    </div>

                    <!-- BENİ HATIRLA VE ŞİFREMİ UNUTTUM -->
                    <div class="flex items-center justify-between">
                        <label class="flex items-center cursor-pointer group">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-green-600 focus:ring-green-500 focus:ring-2 focus:ring-offset-0 transition-all cursor-pointer">
                            <span class="ml-2.5 text-sm text-slate-600 group-hover:text-slate-900 transition-colors font-medium select-none">Beni hatırla</span>
                        </label>
                        <a href="#" class="text-sm text-green-600 hover:text-green-700 font-semibold hover:underline transition-colors">Şifremi unuttum?</a>
                    </div>

                    <!-- BUTON -->
                    <button 
                        type="submit" 
                        class="w-full mt-2 bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white py-4 rounded-xl font-semibold text-base shadow-lg shadow-green-500/30 hover:shadow-xl hover:shadow-green-500/50 transition-all duration-200 flex items-center justify-center space-x-2"
                    >
                        <span>Giriş Yap</span>
                        <i class="fas fa-arrow-right w-5 h-5"></i>
                    </button>
                </form>
                <!-- FORM END -->

                <!-- FOOTER -->
                <div class="mt-10">
                    <!-- SSL Badge -->
                    <div class="flex items-center justify-center space-x-2 text-xs text-slate-400">
                        <i class="fas fa-shield-alt w-4 h-4 text-green-500"></i>
                        <span>Güvenli bağlantı - SSL şifrelemeli</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
