<?php 
include 'db.php'; 
// Asegúrate de que db.php tenga session_start(), de lo contrario ponlo aquí.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Iniciar Sesión - Clínica General</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
</head>
<body class="bg-white font-['Inter']">
    <div class="flex min-h-screen">
        <div class="relative hidden lg:flex lg:w-1/2 bg-[#001f3d] overflow-hidden">
            <img src="https://images.unsplash.com/photo-1512678080530-7760d81faba6?auto=format&fit=crop&q=80&w=1000" 
                 class="absolute inset-0 w-full h-full object-cover opacity-60" alt="Clínica">
            <div class="relative z-10 flex flex-col justify-between p-12 text-white w-full">
                <div class="flex items-center gap-2 bg-white/10 w-fit px-4 py-2 rounded-lg backdrop-blur-md">
                    <span class="material-symbols-outlined text-white">local_hospital</span>
                    <span class="font-bold tracking-tight text-white">Clínica General</span>
                </div>
                <div class="max-w-xl">
                    <h1 class="text-5xl font-black leading-tight mb-6 text-white">Gestión integral de turnos y salud.</h1>
                    <p class="text-xl text-white/90 leading-relaxed">Acceda de forma segura a nuestro portal unificado para pacientes, operadores y administradores.</p>
                </div>
            </div>
        </div>

        <div class="w-full lg:w-1/2 flex items-center justify-center p-8 lg:p-24">
            <div class="w-full max-w-md">
                <h2 class="text-4xl font-black text-[#001f3d] mb-2">Iniciar Sesión</h2>
                <p class="text-slate-500 mb-8">Bienvenido de nuevo. Ingrese sus credenciales para continuar.</p>

                <?php if (isset($_GET['registro']) && $_GET['registro'] == 'exitoso'): ?>
                    <div class="flex items-center gap-3 p-4 bg-emerald-50 border border-emerald-100 rounded-xl text-emerald-700 mb-6 shadow-sm">
                        <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                        <p class="text-sm font-semibold">¡Cuenta creada con éxito! Ya puedes iniciar sesión.</p>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="flex items-start gap-3 p-4 bg-red-50 border border-red-100 rounded-xl text-red-700 mb-6 shadow-sm">
                        <span class="material-symbols-outlined mt-0.5">report</span>
                        <div>
                            <p class="text-sm font-bold">No se pudo iniciar sesión</p>
                            <p class="text-xs">
                                <?php 
                                    if($_GET['error'] == 'password_incorrecto') echo "La contraseña ingresada es incorrecta.";
                                    elseif($_GET['error'] == 'usuario_no_encontrado') echo "No existe una cuenta con esos datos.";
                                    else echo "Los datos ingresados no coinciden con nuestros registros.";
                                ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <form action="auth_login.php" method="POST" class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Correo Electrónico</label>
                        <div class="relative text-slate-400">
                            <span class="material-symbols-outlined absolute left-4 top-3.5">mail</span>
                            <input name="email" type="email" required placeholder="ejemplo@clinica.com"
                                   class="w-full pl-12 pr-4 py-3.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#001f3d] outline-none text-slate-700 transition-all">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Número de Teléfono</label>
                        <div class="relative text-slate-400">
                            <span class="material-symbols-outlined absolute left-4 top-3.5">call</span>
                            <input name="telefono" type="text" required placeholder="Ingresa tu teléfono"
                                   class="w-full pl-12 pr-4 py-3.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#001f3d] outline-none text-slate-700 transition-all">
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between mb-2">
                            <label class="text-sm font-bold text-slate-700">Contraseña</label>
                            <a href="recuperar.php" class="text-sm font-bold text-slate-600 hover:text-[#001f3d] underline decoration-slate-300">¿Olvidaste tu contraseña?</a>
                        </div>
                        <div class="relative text-slate-400">
                            <span class="material-symbols-outlined absolute left-4 top-3.5">lock</span>
                            <input id="password" name="password" type="password" required placeholder="*********"
                                   class="w-full pl-12 pr-12 py-3.5 border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#001f3d] outline-none text-slate-700 transition-all">
                            <button type="button" onclick="togglePassword()" class="absolute right-4 top-3.5 hover:text-[#001f3d] transition-colors">
                                <span id="eye_icon" class="material-symbols-outlined">visibility</span>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-4 bg-[#001f3d] text-white font-black rounded-xl shadow-lg hover:bg-slate-800 transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                        Ingresar <span class="material-symbols-outlined text-sm">login</span>
                    </button>
                </form>

                <p class="mt-10 text-center text-slate-500 font-medium">
                    ¿No tiene una cuenta? <a href="registro.php" class="text-[#001f3d] font-black hover:underline underline-offset-4">Registrarse ahora</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye_icon');
            if (passInput.type === 'password') {
                passInput.type = 'text';
                eyeIcon.innerText = 'visibility_off';
            } else {
                passInput.type = 'password';
                eyeIcon.innerText = 'visibility';
            }
        }
    </script>
</body>
</html>