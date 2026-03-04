<?php include 'db.php'; ?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Registro - Clínica General</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        body { font-family: 'Inter', sans-serif; }
        input[type="password"] { font-family: Arial, sans-serif; letter-spacing: normal; }
        .input-password { padding-right: 3.5rem !important; }
    </style>
</head>
<body class="bg-slate-50">
    <div class="flex min-h-screen w-full flex-col lg:flex-row">
        <div class="relative hidden lg:flex lg:w-1/2 flex-col justify-between bg-[#001f3d] p-16 text-white overflow-hidden">
            <div class="absolute inset-0 z-0 opacity-40">
                <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&q=80&w=1000" class="h-full w-full object-cover" alt="Background">
            </div>
            <div class="relative z-20 flex flex-col h-full justify-between">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-5xl">local_hospital</span>
                    <span class="text-3xl font-bold tracking-tight">Clínica General</span>
                </div>
                <div>
                    <h1 class="text-6xl font-black leading-tight mb-6">Únase a nuestra <br>red de salud.</h1>
                    <p class="text-white/80 text-xl max-w-lg leading-relaxed">Cree su cuenta para gestionar turnos, consultar especialistas y acceder a sus servicios médicos de forma inmediata.</p>
                </div>
                <div class="flex items-center gap-2 text-base text-white/60">
                    <span class="material-symbols-outlined">verified_user</span>
                    <span>Portal Seguro de Pacientes Protegido</span>
                </div>
            </div>
        </div>

        <div class="flex flex-1 flex-col justify-center bg-white px-8 py-12 lg:px-32">
            <div class="mx-auto w-full max-w-md"> 
                <h2 class="text-4xl font-black text-slate-900 mb-3 tracking-tight">Crear Cuenta</h2>
                <p class="text-slate-500 mb-10 text-lg">Complete el formulario para empezar su registro.</p>
                
                <?php if (isset($_GET['error'])): ?>
                    <div class="flex items-start gap-3 p-5 bg-red-50 border border-red-200 rounded-2xl text-red-700 mb-8 shadow-sm animate-pulse">
                        <span class="material-symbols-outlined text-md mt-0.5">error</span>
                        <div class="text-sm leading-snug">
                            <p class="font-black uppercase mb-1">Atención</p>
                            <p class="font-medium">
                                <?php 
                                    if($_GET['error'] == 'password') echo "Las contraseñas no coinciden.";
                                    elseif($_GET['error'] == 'db') echo "Hubo un error en el registro. Intente de nuevo.";
                                    elseif($_GET['error'] == 'pass_debil') echo "La contraseña debe tener al menos 8 caracteres, una mayúscula y un número.";
                                    elseif($_GET['error'] == 'correo_duplicado') echo "Este correo ya está registrado. Intente con otro.";
                                    elseif($_GET['error'] == 'telefono_duplicado') echo "Este número de teléfono ya está en uso. Intente con otro.";
                                ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <form id="registroForm" action="auth_registro.php" method="POST" class="space-y-6"> 
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-4 text-slate-400">person</span>
                        <input id="reg_nombre" name="nombre_completo" required 
                               class="block w-full rounded-xl border-slate-200 pl-12 py-4 focus:ring-2 focus:ring-[#001f3d] outline-none text-base" 
                               placeholder="Nombre Completo" type="text"/>
                    </div>

                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-4 text-slate-400">mail</span>
                        <input id="reg_correo" name="correo" required 
                               class="block w-full rounded-xl border-slate-200 pl-12 py-4 focus:ring-2 focus:ring-[#001f3d] outline-none text-base" 
                               placeholder="Correo Electrónico" type="email"/>
                    </div>

                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-4 text-slate-400">call</span>
                        <input id="reg_telefono" name="telefono" required 
                               class="block w-full rounded-xl border-slate-200 pl-12 py-4 focus:ring-2 focus:ring-[#001f3d] outline-none text-base" 
                               placeholder="Número de Teléfono" type="tel"/>
                    </div>

                    <div class="relative text-slate-400">
                        <span class="material-symbols-outlined absolute left-4 top-4">lock</span>
                        <input id="password" name="password" required 
                               pattern="(?=.*\d)(?=.*[A-Z]).{8,}"
                               title="Mínimo 8 caracteres, una mayúscula y un número"
                               class="input-password block w-full rounded-xl border-slate-200 pl-12 py-4 text-slate-700 focus:ring-2 focus:ring-[#001f3d] outline-none text-base" 
                               placeholder="Contraseña" type="password"/>
                        <button type="button" onclick="togglePass('password', 'eye_1')" class="absolute right-5 top-4 hover:text-[#001f3d] transition-colors">
                            <span id="eye_1" class="material-symbols-outlined">visibility</span>
                        </button>
                    </div>

                    <div class="relative text-slate-400">
                        <span class="material-symbols-outlined absolute left-4 top-4">lock_reset</span>
                        <input id="confirm_password" name="confirm_password" required 
                               class="input-password block w-full rounded-xl border-slate-200 pl-12 py-4 text-slate-700 focus:ring-2 focus:ring-[#001f3d] outline-none text-base" 
                               placeholder="Confirmar Contraseña" type="password"/>
                        <button type="button" onclick="togglePass('confirm_password', 'eye_2')" class="absolute right-5 top-4 hover:text-[#001f3d] transition-colors">
                            <span id="eye_2" class="material-symbols-outlined">visibility</span>
                        </button>
                    </div>
                    
                    <button class="w-full rounded-xl bg-[#001f3d] py-5 text-base font-bold text-white shadow-xl hover:bg-slate-800 transition-all active:scale-[0.98] flex items-center justify-center gap-3 mt-4" type="submit">
                        Registrarse Ahora <span class="material-symbols-outlined text-lg">how_to_reg</span>
                    </button>
                </form>

                <p class="mt-12 text-center text-base text-slate-500 font-medium">
                    ¿Ya tiene cuenta? <a href="login.php" class="font-bold text-[#001f3d] hover:underline underline-offset-4">Iniciar Sesión</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // --- FUNCIÓN MOSTRAR/OCULTAR CONTRASEÑA ---
        function togglePass(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.innerText = 'visibility_off';
            } else {
                input.type = 'password';
                icon.innerText = 'visibility';
            }
        }

        // --- LÓGICA DE PERSISTENCIA (LocalStorage) ---
        const campos = ['reg_nombre', 'reg_correo', 'reg_telefono'];

        // Cargar datos al iniciar la página
        window.addEventListener('load', () => {
            campos.forEach(id => {
                const savedValue = localStorage.getItem(id);
                if (savedValue) {
                    document.getElementById(id).value = savedValue;
                }
            });
        });

        // Guardar datos mientras se escribe
        campos.forEach(id => {
            const input = document.getElementById(id);
            input.addEventListener('input', () => {
                localStorage.setItem(id, input.value);
            });
        });

        // Limpiar datos solo si el registro es exitoso (se detecta en login.php)
    </script>
</body>
</html>