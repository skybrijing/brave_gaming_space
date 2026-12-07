<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin | Brave Gaming Space</title>
    
    <!-- ✅ Menggunakan Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: {
                dark: '#14171d',
                surface: '#1a1a2e',
                accent: '#ff8a24'
              }
            }
          }
        }
      }
    </script>
    <style>
        /* Mencegah autofill background kuning bawaan browser */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active{
            -webkit-box-shadow: 0 0 0 30px #1a1a2e inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
</head>
<body class="bg-brand-dark text-white font-sans antialiased min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

    <!-- Ornamen Latar Belakang (Glow Effect) -->
    <div class="absolute top-[-10%] left-[-10%] w-96 h-96 bg-brand-accent rounded-full mix-blend-screen filter blur-[120px] opacity-20"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-96 h-96 bg-blue-600 rounded-full mix-blend-screen filter blur-[120px] opacity-10"></div>

    <!-- Card Login -->
    <main class="w-full max-w-[420px] bg-brand-surface/90 backdrop-blur-md border border-white/10 rounded-2xl shadow-2xl p-8 relative z-10">
        
        <!-- Header / Logo -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-black tracking-widest text-white mb-1">ADMIN<span class="text-brand-accent">.</span></h1>
            <p class="text-sm text-gray-400">Masuk untuk mengelola sistem billing & perangkat.</p>
        </div>

        <!-- Alert Error (Jika ada) -->
        <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 flex items-start gap-3">
                <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-sm text-red-400 font-medium leading-relaxed"><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>

        <!-- Form Login -->
        <form action="proses_login.php" method="POST" class="space-y-5">
            
            <!-- Input Username -->
            <div>
                <label for="username" class="block text-sm font-semibold text-gray-300 mb-1.5">Username</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <input id="username" name="username" type="text" required maxlength="50" autocomplete="username"
                           class="w-full pl-10 pr-4 py-3 bg-[#111318] border border-gray-700 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:border-brand-accent focus:ring-1 focus:ring-brand-accent transition-all"
                           placeholder="Masukkan username">
                </div>
            </div>

            <!-- Input Password -->
            <div>
                <label for="password" class="block text-sm font-semibold text-gray-300 mb-1.5">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full pl-10 pr-4 py-3 bg-[#111318] border border-gray-700 rounded-xl text-white placeholder-gray-500 focus:outline-none focus:border-brand-accent focus:ring-1 focus:ring-brand-accent transition-all"
                           placeholder="••••••••">
                </div>
            </div>

            <!-- Tombol Submit -->
            <button type="submit" 
                    class="w-full mt-2 bg-gradient-to-r from-[#f59e0b] to-[#f97316] hover:from-[#fbbf24] hover:to-[#ea580c] text-black font-extrabold text-base py-3.5 rounded-xl shadow-lg shadow-brand-accent/20 active:scale-[0.98] transition-all flex justify-center items-center gap-2">
                <span>Masuk Dashboard</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                </svg>
            </button>
        </form>

        <!-- Garis Pembatas -->
        <div class="mt-8 pt-6 border-t border-white/10 text-center">
            <a href="../index.php" class="inline-flex items-center gap-2 text-sm text-gray-400 hover:text-white transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Kembali ke Website
            </a>
        </div>

    </main>

</body>
</html>