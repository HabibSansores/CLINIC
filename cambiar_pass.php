<?php include 'db.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Nueva Contraseña - Clínica General</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
</head>
<body class="bg-slate-50 flex items-center justify-center min-h-screen p-6">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-10">
        <h2 class="text-3xl font-black text-slate-900 mb-6 text-center">Nueva Contraseña</h2>

        <?php if (isset($_GET['error'])): ?>
            <div class="mb-6 p-4 rounded-2xl flex items-start gap-3 <?php echo ($_GET['error'] == 'igual_a_anterior') ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
                <span class="material-symbols-outlined text-sm mt-0.5">
                    <?php echo ($_GET['error'] == 'igual_a_anterior') ? 'warning' : 'error'; ?>
                </span>
                <p class="text-xs font-bold leading-snug">
                    <?php 
                        if($_GET['error'] == 'no_coinciden') echo "Las contraseñas no coinciden.";
                        elseif($_GET['error'] == 'pass_debil') echo "La contraseña debe tener al menos 8 caracteres, una mayúscula y un número.";
                        elseif($_GET['error'] == 'igual_a_anterior') echo "La nueva contraseña no puede ser igual a la actual. Por seguridad, elige una distinta.";
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <form action="update_pass.php" method="POST" class="space-y-5">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($_GET['email'] ?? ''); ?>">

            <div class="relative">
                <input id="nueva_password" name="nueva_password" required 
                       pattern="(?=.*\d)(?=.*[A-Z]).{8,}"
                       title="Mínimo 8 caracteres, una mayúscula y un número"
                       class="w-full rounded-xl border border-slate-200 pl-4 py-4 pr-12 outline-none focus:ring-2 focus:ring-[#001f3d]" 
                       placeholder="Contraseña Nueva" type="password"/>
                <button type="button" onclick="togglePass('nueva_password', 'eye_1')" class="absolute right-4 top-4 text-slate-400">
                    <span id="eye_1" class="material-symbols-outlined">visibility</span>
                </button>
            </div>

            <div class="relative">
                <input id="confirmar_password" name="confirmar_password" required 
                       class="w-full rounded-xl border border-slate-200 pl-4 py-4 pr-12 outline-none focus:ring-2 focus:ring-[#001f3d]" 
                       placeholder="Confirmar Contraseña" type="password"/>
                <button type="button" onclick="togglePass('confirmar_password', 'eye_2')" class="absolute right-4 top-4 text-slate-400">
                    <span id="eye_2" class="material-symbols-outlined">visibility</span>
                </button>
            </div>
            
            <button class="w-full rounded-xl bg-[#001f3d] py-4 text-white font-bold hover:bg-slate-800 transition-all active:scale-95" type="submit">
                Actualizar Contraseña
            </button>
        </form>
    </div>

    <script>
        function togglePass(id, eyeId) {
            const input = document.getElementById(id);
            const eye = document.getElementById(eyeId);
            if (input.type === 'password') {
                input.type = 'text';
                eye.innerText = 'visibility_off';
            } else {
                input.type = 'password';
                eye.innerText = 'visibility';
            }
        }
    </script>
</body>
</html>