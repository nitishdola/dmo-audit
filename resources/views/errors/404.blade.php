<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased flex items-center justify-center p-6">

    <div class="max-w-2xl w-full text-center">
        <!-- Visual Badge -->
        <div class="inline-flex items-center justify-center w-20 h-20 bg-emerald-100 text-emerald-600 rounded-full mb-6 shadow-sm">
            <i class="fa-solid fa-compass-drafting text-3xl"></i>
        </div>

        <h1 class="text-6xl font-extrabold text-slate-900 tracking-tight mb-2">404</h1>
        <h2 class="text-2xl font-semibold text-slate-700 mb-3">Page not found</h2>
        <p class="text-slate-500 max-w-md mx-auto mb-8">
            Sorry, we couldn't find the page you're looking for. It might have been moved or doesn't exist.
        </p>

        <!-- Quick Links Container -->
        <div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm p-6 text-left mb-8">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">
                Where would you like to go?
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Login Link (Using your registered auth.login route) -->
                <a href="{{ route('auth.login') }}" 
                   class="group flex flex-col items-center justify-center p-4 rounded-xl border border-slate-100 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 transition text-center">
                    <div class="w-10 h-10 rounded-lg bg-white group-hover:bg-emerald-600 text-slate-600 group-hover:text-white flex items-center justify-center mb-2 shadow-xs transition">
                        <i class="fa-solid fa-right-to-bracket text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-700 group-hover:text-emerald-700">Login</span>
                    <span class="text-xs text-slate-400 group-hover:text-emerald-600/70 mt-0.5">Login</span>
                </a>

                <!-- DMO Dashboard Link -->
                <a href="{{ route('dmo.dashboard') }}" 
                   class="group flex flex-col items-center justify-center p-4 rounded-xl border border-slate-100 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 transition text-center">
                    <div class="w-10 h-10 rounded-lg bg-white group-hover:bg-emerald-600 text-slate-600 group-hover:text-white flex items-center justify-center mb-2 shadow-xs transition">
                        <i class="fa-solid fa-chart-line text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-700 group-hover:text-emerald-700">DMO Dashboard</span>
                    <span class="text-xs text-slate-400 group-hover:text-emerald-600/70 mt-0.5">District Officer</span>
                </a>

                <!-- Admin Dashboard Link -->
                <a href="{{ route('admin.dashboard') }}" 
                   class="group flex flex-col items-center justify-center p-4 rounded-xl border border-slate-100 bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 transition text-center">
                    <div class="w-10 h-10 rounded-lg bg-white group-hover:bg-emerald-600 text-slate-600 group-hover:text-white flex items-center justify-center mb-2 shadow-xs transition">
                        <i class="fa-solid fa-user-shield text-sm"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-700 group-hover:text-emerald-700">Admin Dashboard</span>
                    <span class="text-xs text-slate-400 group-hover:text-emerald-600/70 mt-0.5">System Admin</span>
                </a>
            </div>
        </div>

        <!-- Back Button -->
        <div>
            <a href="javascript:history.back()" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-slate-800 font-medium transition">
                <i class="fa-solid fa-arrow-left text-xs"></i> Go back to previous page
            </a>
        </div>
    </div>

</body>
</html>