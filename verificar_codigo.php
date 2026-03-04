<?php include 'db.php'; ?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Verificar Código - Clínica General</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
</head>
<body class="bg-[#f5f7f8] flex items-center justify-center min-h-screen p-6">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8 lg:p-12 text-center">
        <div class="w-20 h-20 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-4xl text-[#001f3d]">shield_lock</span>
        </div>

        <h2 class="text-3xl font-black text-slate-900 mb-2">Verifica tu código</h2>
        <p class="text-slate-500 mb-8 text-sm">Ingresa el código enviado a tu correo.</p>

        <?php if (isset($_GET['error'])): ?>
            <div class="p-3 bg-red-50 border border-red-100 rounded-lg text-red-600 mb-6 text-xs font-bold">
                Código incorrecto o expirado.
            </div>
        <?php endif; ?>

        <form action="auth_verificar.php" method="POST" class="space-y-6">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($_GET['email'] ?? ''); ?>">

            <div>
                <input name="codigo" type="text" maxlength="6" required autofocus
                    class="w-full text-center text-4xl font-black tracking-[12px] py-4 border-2 border-slate-100 rounded-xl focus:border-[#001f3d] outline-none transition-all"
                    placeholder="000000">
            </div>

            <button type="submit" class="w-full bg-[#001f3d] text-white py-4 rounded-xl font-bold shadow-lg hover:bg-slate-800 transition-all flex items-center justify-center gap-2">
                Verificar Código <span class="material-symbols-outlined text-sm">verified</span>
            </button>
        </form>
    </div>
</body>
</html>