<?php include 'db.php'; ?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Recuperar Contraseña - Clínica General</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { "primary": "#001f3d", "background-light": "#f5f7f8", "background-dark": "#0f1923" },
                    fontFamily: { "display": ["Inter", "sans-serif"] }
                }
            }
        }
    </script>
</head>
<body class="bg-background-light dark:bg-background-dark font-display">
    <div class="flex min-h-screen w-full flex-col lg:flex-row">
        <div class="relative hidden lg:flex lg:w-1/2 flex-col justify-between bg-primary p-12 text-white overflow-hidden">
            <div class="absolute inset-0 z-0 opacity-50">
                <img src="https://images.unsplash.com/photo-1512678080530-7760d81faba6?auto=format&fit=crop&q=80&w=1000" class="h-full w-full object-cover">
            </div>
            <div class="relative z-20 flex flex-col h-full justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-4xl">local_hospital</span>
                    <span class="text-2xl font-bold tracking-tight">Clínica General</span>
                </div>
                <div class="max-w-md">
                    <h1 class="text-4xl font-black leading-tight mb-4">Cuidando de ti y de los tuyos.</h1>
                    <p class="text-lg text-white/80">Estamos aquí para ofrecerte la mejor atención médica con tecnología de vanguardia.</p>
                </div>
                <div class="flex items-center gap-2 text-sm text-white/60">
                    <span class="material-symbols-outlined text-sm">verified_user</span>
                    <span>Portal Seguro de Pacientes</span>
                </div>
            </div>
        </div>

        <div class="flex flex-1 flex-col justify-center bg-white dark:bg-background-dark px-6 py-12 lg:px-24">
            <div class="mx-auto w-full max-w-sm">
                <h2 class="text-3xl font-black text-slate-900 dark:text-slate-100 mb-4 tracking-tight">Recuperar Contraseña</h2>
                <p class="text-slate-500 dark:text-slate-400 mb-8 text-sm">Introduce tu correo electrónico registrado para recibir las instrucciones de recuperación.</p>
                
                <?php if (isset($_GET['error'])): ?>
                    <div class="flex items-center gap-3 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 mb-6">
                        <span class="material-symbols-outlined text-sm text-red-600">error</span>
                        <p class="text-xs font-bold">
                            <?php 
                                if($_GET['error'] == 'no_existe') echo "Este correo no está registrado en nuestro sistema.";
                                if($_GET['error'] == 'sesion_expirada') echo "La sesión ha expirado, intenta de nuevo.";
                                if($_GET['error'] == 'mail_fail') echo "Hubo un error al enviar el correo. Inténtalo más tarde.";
                            ?>
                        </p>
                    </div>
                <?php endif; ?>

                <form action="auth_recuperar.php" method="POST" class="space-y-6">
                    <div>
                        <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100 mb-2">Correo Electrónico</label>
                        <input name="email" required class="block w-full rounded-lg border-slate-200 dark:bg-slate-900 px-4 py-4 dark:text-white shadow-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all" placeholder="ejemplo@clinica.com" type="email"/>
                    </div>
                    
                    <button class="w-full flex items-center justify-center gap-2 rounded-lg bg-primary py-4 text-sm font-bold text-white shadow-lg hover:bg-slate-800 transition-all active:scale-[0.98]" type="submit">
                        Enviar Instrucciones
                        <span class="material-symbols-outlined text-sm">send</span>
                    </button>
                </form>

                <div class="mt-10 text-center">
                    <a href="login.php" class="inline-flex items-center text-sm font-semibold text-primary dark:text-blue-400 hover:underline gap-2">
                        <span class="material-symbols-outlined text-base">arrow_back</span>
                        Volver al Inicio de Sesión
                    </a>
                </div>
            </div>
            
            <div class="mt-auto pt-10 text-center lg:text-left">
                <p class="text-xs text-slate-400">© 2026 Clínica General. Todos los derechos reservados.</p>
            </div>
        </div>
    </div>
</body>
</html>