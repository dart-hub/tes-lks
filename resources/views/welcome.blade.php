<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LKS 2026 - Master Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: #0f172a; color: white; font-family: 'Plus Jakarta Sans', sans-serif; }
        .card-glass { background: rgba(30, 41, 59, 0.7); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.1); transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .card-glass:hover { transform: translateY(-10px); border-color: rgba(56, 189, 248, 0.5); box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
        .glow { position: absolute; width: 300px; height: 300px; background: radial-gradient(circle, rgba(56, 189, 248, 0.15) 0%, transparent 70%); z-index: -1; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-6 relative overflow-hidden">
    
    <div class="glow top-0 left-0"></div>
    <div class="glow bottom-0 right-0"></div>

    <div class="text-center mb-16">
        <h1 class="text-5xl font-black mb-4 tracking-tighter">LKS <span class="text-sky-400">PROJECT</span> 2026</h1>
        <p class="text-slate-400 max-w-md mx-auto">Three advanced modules built for professional competence standards. Explore each implementation below.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 w-full max-w-6xl">
        
        <!-- Module 1 -->
        <a href="/map" class="card-glass p-8 rounded-[2.5rem] group relative overflow-hidden">
            <div class="text-4xl mb-6">🗺️</div>
            <h2 class="text-2xl font-bold mb-3 text-sky-400">Interactive Map</h2>
            <p class="text-sm text-slate-400 leading-relaxed">Advanced map system with SVG manipulation and Dijkstra's shortest path algorithm.</p>
            <div class="mt-8 flex items-center gap-2 text-sky-400 font-bold text-sm">
                Explore Module <span>→</span>
            </div>
            <div class="absolute -right-10 -bottom-10 text-8xl opacity-5 group-hover:opacity-10 transition">🗺️</div>
        </a>

        <!-- Module 2 -->
        <a href="/news" class="card-glass p-8 rounded-[2.5rem] group relative overflow-hidden">
            <div class="text-4xl mb-6">📱</div>
            <h2 class="text-2xl font-bold mb-3 text-indigo-400">Mobile News App</h2>
            <p class="text-sm text-slate-400 leading-relaxed">Mobile-first news experience with offline support, search debouncing, and infinite scroll.</p>
            <div class="mt-8 flex items-center gap-2 text-indigo-400 font-bold text-sm">
                Explore Module <span>→</span>
            </div>
            <div class="absolute -right-10 -bottom-10 text-8xl opacity-5 group-hover:opacity-10 transition">📱</div>
        </a>

        <!-- Module 3 -->
        <a href="/finance" class="card-glass p-8 rounded-[2.5rem] group relative overflow-hidden">
            <div class="text-4xl mb-6">💰</div>
            <h2 class="text-2xl font-bold mb-3 text-emerald-400">PintarMenabung</h2>
            <p class="text-sm text-slate-400 leading-relaxed">Full-stack financial dashboard. Secure wallet management, transactions, and reporting.</p>
            <div class="mt-8 flex items-center gap-2 text-emerald-400 font-bold text-sm">
                Explore Module <span>→</span>
            </div>
            <div class="absolute -right-10 -bottom-10 text-8xl opacity-5 group-hover:opacity-10 transition">💰</div>
        </a>

    </div>

    <footer class="mt-20 text-slate-600 text-xs font-medium uppercase tracking-widest">
        Built with Laravel 13 & Alpine.js • Optimized for LKS 2026
    </footer>

</body>
</html>
