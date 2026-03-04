<!DOCTYPE html>

<html class="light" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Clínica General - Tu salud es nuestra prioridad</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#001f3d",
                        "background-light": "#f5f7f8",
                        "background-dark": "#0f1923",
                    },
                    fontFamily: {
                        "display": ["Inter", "sans-serif"]
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                },
            },
        }
    </script>
<style>
        body, html {
            height: 100%;
            margin: 0;
            overflow: hidden;
        }
        .split-height {
            height: 100vh;
        }
    </style>
</head>
<body class="font-display bg-background-light dark:bg-background-dark text-slate-900 dark:text-slate-100">
<main class="flex split-height w-full flex-col lg:flex-row">
<!-- Left Side: Visual Anchor -->
<section class="relative hidden lg:flex lg:w-1/2 h-full items-center justify-center overflow-hidden">
<div class="absolute inset-0 z-0">
<img alt="Interior de clínica moderna" class="h-full w-full object-cover" data-alt="Modern high-end hospital hallway with clean lighting" src="https://lh3.googleusercontent.com/aida-public/AB6AXuDqKfR1txVw4tnOJd40tsd5bsg6XTJmVnPxzlMQwj-NT-PiPjQG4Hg0z1-_lNiXWLCkQBUcUdXNa7ZAE_VkuW8UoGpQNdGWx8YAfPcu_s2Jghf1VDJpGKUEYijQ_3RBi8cMwyCCgMofAKTjc-wDNtgqkDrJr2TAj7QSDq7qgfQh2baVaglgfR8z8vMYjENZQhl8vWZKXWWBdpY7v71Pm40nlTxUDZc5f_ZUuECUIYaPUHF1w9cBKapzcxG6-mLKCtRrxArzUQOL9Y0"/>
<!-- Subtle Navy Blue Overlay -->
<div class="absolute inset-0 bg-primary/70 backdrop-blur-[2px]"></div>
</div>
<div class="relative z-10 flex flex-col items-center text-center px-12">
<div class="mb-8 text-white">
<span class="material-symbols-outlined !text-7xl">medical_services</span>
</div>
<h2 class="text-white text-3xl font-light tracking-[0.2em] uppercase mb-4">
                    Excelencia Médica
                </h2>
<div class="h-1 w-24 bg-white/30 rounded-full"></div>
</div>
</section>
<!-- Right Side: Content Area -->
<section class="flex flex-1 flex-col justify-between bg-white dark:bg-background-dark p-8 lg:p-16 xl:p-24 h-full">
<!-- Brand Lockup -->
<div class="flex items-center gap-3">
<div class="bg-primary p-2 rounded-lg flex items-center justify-center">
<span class="material-symbols-outlined text-white text-2xl">emergency</span>
</div>
<h1 class="text-primary dark:text-slate-100 text-xl font-bold tracking-tight uppercase">
                    Clínica General
                </h1>
</div>
<!-- Hero Text & CTA -->
<div class="max-w-xl">
<div class="mb-6 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 dark:bg-primary/30 text-primary dark:text-slate-100 text-xs font-bold uppercase tracking-wider">
<span class="relative flex h-2 w-2">
<span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
<span class="relative inline-flex rounded-full h-2 w-2 bg-primary"></span>
</span>
                    Estamos atendiendo
                </div>
<h2 class="text-slate-900 dark:text-white text-5xl lg:text-6xl font-black leading-tight tracking-tight mb-6">
                    Tu salud es <br/>
<span class="text-primary">nuestra prioridad</span>
</h2>
<p class="text-slate-600 dark:text-slate-400 text-lg leading-relaxed mb-10">
                    Atención médica de vanguardia con un trato humano y profesional. Accede a tu portal de paciente para gestionar citas y resultados.
                </p>
<div class="flex flex-col sm:flex-row gap-4">
<a href="login.php" class="flex-1 lg:flex-none min-w-[180px] bg-primary hover:bg-primary/90 text-white font-bold py-4 px-8 rounded-lg transition-colors shadow-lg shadow-primary/20 flex items-center justify-center gap-2">
    <span class="material-symbols-outlined text-xl">login</span>
    Iniciar Sesión
</a>

<a href="registro.php" class="flex-1 lg:flex-none min-w-[180px] border-2 border-primary text-primary hover:bg-primary/5 font-bold py-4 px-8 rounded-lg transition-colors flex items-center justify-center gap-2">
    <span class="material-symbols-outlined text-xl">person_add</span>
    Registrarse
</a>
</div>
</div>
<!-- Footer -->

</section>
</main>
</body></html>