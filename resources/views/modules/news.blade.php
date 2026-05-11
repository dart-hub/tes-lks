<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NewsMobile - Breaking News</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { max-width: 480px; margin: 0 auto; background: #f8fafc; font-family: 'Inter', sans-serif; }
        .dark { background: #0f172a; color: white; }
        .hide-scroll::-webkit-scrollbar { display: none; }
        .bottom-nav { position: fixed; bottom: 0; width: 100%; max-width: 480px; background: white; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-around; padding: 12px 0; z-index: 50; }
        .dark .bottom-nav { background: #1e293b; border-color: #334155; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body x-data="newsApp()" :class="{ 'dark': theme === 'dark' }" x-init="init()">

    <!-- Header -->
    <header class="sticky top-0 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md z-40 px-4 py-4 flex justify-between items-center border-b dark:border-slate-800">
        <h1 class="text-xl font-black text-sky-500">NEWS<span class="text-slate-800 dark:text-white">HUB</span></h1>
        <button @click="toggleTheme()" class="p-2 rounded-full bg-slate-100 dark:bg-slate-800">
            <template x-if="theme === 'light'">🌙</template>
            <template x-if="theme === 'dark'">☀️</template>
        </button>
    </header>

    <!-- Main Content -->
    <main class="pb-24">
        
        <!-- Search -->
        <div class="px-4 mt-4">
            <div class="relative">
                <input type="text" x-model="searchQuery" @input.debounce.500ms="searchNews()" placeholder="Search latest news..." 
                    class="w-full pl-10 pr-4 py-3 rounded-2xl bg-white dark:bg-slate-800 border-none shadow-sm focus:ring-2 focus:ring-sky-500 outline-none">
                <span class="absolute left-4 top-3.5">🔍</span>
            </div>
        </div>

        <!-- Breaking News (Horizontal) -->
        <div class="mt-6" x-show="!searchQuery">
            <div class="px-4 flex justify-between items-end mb-3">
                <h2 class="font-bold text-lg">Breaking News</h2>
                <a href="#" class="text-sky-500 text-sm">View all</a>
            </div>
            <div class="flex overflow-x-auto gap-4 px-4 hide-scroll">
                <template x-for="item in breakingNews" :key="item.id">
                    <div class="flex-shrink-0 w-72 h-48 relative rounded-3xl overflow-hidden shadow-lg group">
                        <img :src="item.image" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent flex flex-col justify-end p-4">
                            <span class="bg-sky-500 text-[10px] uppercase font-bold px-2 py-1 rounded w-fit mb-2" x-text="item.category"></span>
                            <h3 class="text-white font-bold leading-tight" x-text="item.title"></h3>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Categories -->
        <div class="mt-6 px-4">
            <div class="flex gap-2 overflow-x-auto hide-scroll">
                <template x-for="cat in categories" :key="cat">
                    <button @click="activeCategory = cat; fetchNews()" 
                        :class="activeCategory === cat ? 'bg-sky-500 text-white' : 'bg-white dark:bg-slate-800 text-slate-500'"
                        class="px-5 py-2 rounded-full text-sm font-semibold transition whitespace-nowrap shadow-sm" x-text="cat"></button>
                </template>
            </div>
        </div>

        <!-- News Feed -->
        <div class="mt-6 px-4 space-y-4">
            <template x-for="post in posts" :key="post.id">
                <div @click="openDetail(post)" class="bg-white dark:bg-slate-800 rounded-3xl p-3 flex gap-4 shadow-sm active:scale-95 transition">
                    <img :src="post.image" class="w-24 h-24 rounded-2xl object-cover">
                    <div class="flex flex-col justify-between py-1">
                        <div>
                            <span class="text-[10px] text-sky-500 font-bold uppercase" x-text="post.category"></span>
                            <h3 class="font-bold text-sm leading-snug mt-1" x-text="post.title"></h3>
                        </div>
                        <div class="flex justify-between items-center text-[10px] text-slate-400">
                            <span x-text="post.author + ' • ' + post.date"></span>
                            <button @click.stop="toggleBookmark(post)" :class="isBookmarked(post.id) ? 'text-sky-500' : ''">
                                <span x-show="!isBookmarked(post.id)">🔖</span>
                                <span x-show="isBookmarked(post.id)">📌</span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
            
            <!-- Infinite Scroll Loader -->
            <div x-intersect="loadMore()" class="py-4 text-center text-slate-400 text-xs">
                <span x-show="loading">Loading more...</span>
            </div>
        </div>
    </main>

    <!-- Bottom Nav -->
    <nav class="bottom-nav">
        <button @click="view = 'home'" :class="view === 'home' ? 'text-sky-500' : 'text-slate-400'">🏠</button>
        <button @click="view = 'discover'" :class="view === 'discover' ? 'text-sky-500' : 'text-slate-400'">🔍</button>
        <button @click="view = 'bookmarks'" :class="view === 'bookmarks' ? 'text-sky-500' : 'text-slate-400'">🔖</button>
        <button @click="view = 'settings'" :class="view === 'settings' ? 'text-sky-500' : 'text-slate-400'">⚙️</button>
    </nav>

    <!-- Detail Modal -->
    <div x-show="selectedPost" x-cloak class="fixed inset-0 z-[60] bg-white dark:bg-slate-900 overflow-y-auto" x-transition:enter="transition ease-out duration-300 transform" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0">
        <div class="relative h-80">
            <img :src="selectedPost?.image" class="w-full h-full object-cover">
            <button @click="selectedPost = null" class="absolute top-6 left-4 bg-black/20 backdrop-blur-md p-3 rounded-full text-white">⬅️</button>
        </div>
        <div class="p-6 -mt-10 bg-white dark:bg-slate-900 rounded-t-[40px] relative">
            <span class="bg-sky-500 text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase" x-text="selectedPost?.category"></span>
            <h1 class="text-2xl font-black mt-4 leading-tight" x-text="selectedPost?.title"></h1>
            <div class="flex items-center gap-3 mt-4 text-sm text-slate-500 border-b pb-6 dark:border-slate-800">
                <div class="w-8 h-8 bg-sky-100 rounded-full flex items-center justify-center">👤</div>
                <div>
                    <p class="font-bold text-slate-800 dark:text-white" x-text="selectedPost?.author"></p>
                    <p class="text-[10px]" x-text="selectedPost?.date"></p>
                </div>
            </div>
            <div class="mt-6 text-slate-600 dark:text-slate-300 leading-relaxed space-y-4">
                <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>
                <p>Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.</p>
            </div>
        </div>
    </div>

    <!-- Offline Indicator -->
    <div id="offline-toast" class="fixed top-20 left-1/2 -translate-x-1/2 bg-red-500 text-white px-6 py-2 rounded-full text-sm font-bold shadow-xl z-[100] hidden">
        You are offline. Playing game.html...
    </div>

    <script>
        function newsApp() {
            return {
                theme: localStorage.getItem('theme') || 'light',
                view: 'home',
                searchQuery: '',
                activeCategory: 'All',
                categories: ['All', 'Technology', 'Politics', 'Sports', 'Entertainment', 'Health'],
                posts: [],
                breakingNews: [],
                bookmarks: JSON.parse(localStorage.getItem('bookmarks')) || [],
                selectedPost: null,
                loading: false,

                init() {
                    this.fetchNews();
                    this.breakingNews = [
                        { id: 101, title: 'AI Revolutionizes Medical Science in 2026', image: 'https://picsum.photos/seed/ai/800/600', category: 'Technology' },
                        { id: 102, title: 'World Cup Qualifiers: Unexpected Turn of Events', image: 'https://picsum.photos/seed/sport/800/600', category: 'Sports' },
                        { id: 103, title: 'New Space Colony Successfully Launched', image: 'https://picsum.photos/seed/space/800/600', category: 'Science' }
                    ];

                    // Offline detection
                    window.addEventListener('offline', () => {
                        document.getElementById('offline-toast').classList.remove('hidden');
                        setTimeout(() => window.location.href = '/game.html', 3000);
                    });

                    // Register Service Worker
                    if ('serviceWorker' in navigator) {
                        navigator.serviceWorker.register('/sw.js');
                    }
                },

                toggleTheme() {
                    this.theme = this.theme === 'light' ? 'dark' : 'light';
                    localStorage.setItem('theme', this.theme);
                },

                fetchNews() {
                    this.loading = true;
                    // Mocking API call
                    setTimeout(() => {
                        const allPosts = [
                            { id: 1, title: 'LKS Competition: Students Show Exceptional Skills', author: 'Budi Santoso', date: 'Oct 24, 2026', category: 'Technology', image: 'https://picsum.photos/seed/news1/400/400' },
                            { id: 2, title: 'Modern Web Development with Tailwind 4', author: 'Jane Doe', date: 'Oct 23, 2026', category: 'Technology', image: 'https://picsum.photos/seed/news2/400/400' },
                            { id: 3, title: 'Economic Growth Projected to Hit 7% This Year', author: 'John Smith', date: 'Oct 22, 2026', category: 'Politics', image: 'https://picsum.photos/seed/news3/400/400' },
                            { id: 4, title: 'Healthy Living: 10 Tips for a Better Lifestyle', author: 'Sara Wilson', date: 'Oct 21, 2026', category: 'Health', image: 'https://picsum.photos/seed/news4/400/400' },
                            { id: 5, title: 'New Movie Release Breaks Box Office Records', author: 'Mike Ross', date: 'Oct 20, 2026', category: 'Entertainment', image: 'https://picsum.photos/seed/news5/400/400' }
                        ];
                        
                        this.posts = this.activeCategory === 'All' 
                            ? allPosts 
                            : allPosts.filter(p => p.category === this.activeCategory);
                        
                        this.loading = false;
                    }, 800);
                },

                searchNews() {
                    if(!this.searchQuery) return this.fetchNews();
                    this.posts = this.posts.filter(p => p.title.toLowerCase().includes(this.searchQuery.toLowerCase()));
                },

                loadMore() {
                    if(this.loading) return;
                    this.fetchNews(); // Simulate loading more
                },

                toggleBookmark(post) {
                    const idx = this.bookmarks.findIndex(b => b.id === post.id);
                    if(idx > -1) this.bookmarks.splice(idx, 1);
                    else this.bookmarks.push(post);
                    localStorage.setItem('bookmarks', JSON.stringify(this.bookmarks));
                },

                isBookmarked(id) {
                    return this.bookmarks.some(b => b.id === id);
                },

                openDetail(post) {
                    this.selectedPost = post;
                }
            }
        }
    </script>
</body>
</html>
