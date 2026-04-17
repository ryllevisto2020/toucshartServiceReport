<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="Touchstar Medical Enterprise Inc. - Setting the standard in laboratory excellence" />
    <meta name="author" content="Touchstar Medical Enterprise Inc." />
    <title>Touchstar Medical Enterprise Inc.</title>
        <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('images/logo.png') }}" />
    
    <!-- Font Awesome -->
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    

    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css/animations.css') }}" />
    
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            light: '#1976D2',
                            DEFAULT: '#1565C0',
                            dark: '#0D47A1'
                        }
                    },
                    fontFamily: {
                        'sans': ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        /* Enhanced Color Palette System */
        :root {
            /* Light Mode */
            --bg-light: #F8FAFC;
            --surface-light: #FFFFFF;
            --text-light: #1E293B;
            --text-muted-light: #64748B;
            --border-light: #E2E8F0;
            
            /* Dark Mode */
            --bg-dark: #0F172A;
            --surface-dark: #1E293B;
            --text-dark: #F1F5F9;
            --text-muted-dark: #94A3B8;
            --border-dark: #334155;
            
            /* Primary Colors */
            --primary: #1565C0;
            --primary-light: #1976D2;
            --primary-dark: #0D47A1;
        }

        /* Apply color scheme based on mode */
        .dark {
            --bg-color: var(--bg-dark);
            --surface-color: var(--surface-dark);
            --text-color: var(--text-dark);
            --text-muted: var(--text-muted-dark);
            --border-color: var(--border-dark);
            color-scheme: dark;
        }

        :root:not(.dark) {
            --bg-color: var(--bg-light);
            --surface-color: var(--surface-light);
            --text-color: var(--text-light);
            --text-muted: var(--text-muted-light);
            --border-color: var(--border-light);
        }

        /* Base Styles */
        html {
            scroll-behavior: smooth;
            scroll-padding-top: 4.5rem;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Navigation Styles */
        .navbar {
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            background-color: transparent;
            transition: background-color 0.35s ease, box-shadow 0.35s ease, padding 0.2s ease;
        }

        .navbar.navbar-shrink {
            background-color: var(--primary);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
            padding-top: 0.75rem;
            padding-bottom: 0.75rem;
        }

        /* Ensure nav text is visible on scrolled state */
        .navbar.navbar-shrink a,
        .navbar.navbar-shrink .text-lg,
        .navbar.navbar-shrink button {
         color: white !important;
        }
        .navbar.navbar-shrink #navbarToggle i {
            color: white !important;
        }
                

        .dark .navbar {
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        }

        .dark .navbar.navbar-shrink {
            background-color: var(--primary);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.28);
        }

        /* Logo Styles */
        .logo-img {
            transition: transform 0.3s ease;
        }

        .logo-img:hover {
            transform: scale(1.05);
        }

        /* Nav Links */
        .nav-link {
            position: relative;
            color: var(--text-color);
            transition: color 0.3s ease;
        }

        .navbar:not(.navbar-shrink) .nav-link {
            color: #ffffff;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -4px;
            left: 50%;
            background-color: var(--primary-light);
            transition: width 0.3s ease, left 0.3s ease;
        }

        .navbar-shrink .nav-link::after {
            background-color: #ffffff;
        }

        .nav-link:hover::after {
            width: 100%;
            left: 0;
        }

        /* Theme Toggle Switch */
        .switch {
            font-size: 17px;
            position: relative;
            display: inline-block;
            width: 4em;
            height: 2.2em;
            border-radius: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #374151 0%, #4b5563 100%);
            transition: 0.4s;
            border-radius: 30px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 1.4em;
            width: 1.4em;
            border-radius: 20px;
            left: 0.4em;
            bottom: 0.4em;
            transition: 0.4s;
            transition-timing-function: cubic-bezier(0.81, -0.04, 0.38, 1.5);
            background: #fbbf24;
            box-shadow: 0 2px 8px rgba(251, 191, 36, 0.4);
        }

        .switch input:checked + .slider {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
        }

        .switch input:checked + .slider:before {
            transform: translateX(1.8em);
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(255, 255, 255, 0.4);
        }

        .star {
            background-color: #ffffff;
            border-radius: 50%;
            position: absolute;
            width: 4px;
            height: 4px;
            transition: all 0.4s;
            box-shadow: 0 0 4px #ffffff;
        }

        .star_1 { left: 2.5em; top: 0.6em; }
        .star_2 { left: 2.2em; top: 1.3em; }
        .star_3 { left: 3em; top: 1em; }

        .switch input:checked ~ .slider .star {
            opacity: 0;
            transform: scale(0);
        }

        .cloud {
            width: 3.5em;
            position: absolute;
            bottom: -1.4em;
            left: -1.1em;
            opacity: 0;
            transition: all 0.4s;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }

        .switch input:checked ~ .slider .cloud {
            opacity: 1;
        }

        /* Mobile Menu Styles */
        .mobile-menu-panel {
            background-color: var(--surface-color);
            border-left: 1px solid var(--border-color);
            box-shadow: -4px 0 20px rgba(0, 0, 0, 0.1);
        }

        .dark .mobile-menu-panel {
            box-shadow: -4px 0 20px rgba(0, 0, 0, 0.3);
        }

        .menu-backdrop {
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }

        /* Mobile Menu Animations */
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .menu-panel.open {
            animation: slideInRight 0.3s ease-out;
        }

        /* Button Styles */
        .btn-social {
            width: 2.5rem;
            height: 2.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .btn-social:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-light);
        }

        /* Mobile Optimizations */
        @media (max-width: 768px) {
            .navbar {
                padding-top: 1rem;
                padding-bottom: 1rem;
            }

            .navbar.navbar-shrink {
                padding-top: 0.75rem;
                padding-bottom: 0.75rem;
            }

            .logo-img {
                height: 2.5rem;
                width: 2.5rem;
            }

            .navbar .text-lg {
                font-size: 0.875rem;
                line-height: 1.25rem;
            }
        }

        /* Prevent horizontal scroll on mobile */
        body {
            overflow-x: hidden;
        }

        /* Smooth transitions for all interactive elements */
        a, button, input, select, textarea {
            transition: all 0.3s ease;
        }
        footer {
        position: relative;
        z-index: 2;
        }
    </style>

    @stack('styles')
</head>
<body id="page-top" class="relative">

    <!-- Navigation -->
    <nav class="navbar fixed top-0 left-0 right-0 z-50 py-4 transition-all duration-300" id="mainNav">
        <div class="container max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center">
                <!-- Logo & Brand -->
                <a class="flex items-center space-x-2 sm:space-x-3" href="#page-top">
                    <img 
                        src="{{ asset('images/logo12.png') }}" 
                        alt="Touchstar Logo" 
                        class="logo-img h-10 w-10 sm:h-12 sm:w-12 object-contain"
                    >
                    <span class="text-white sm:text-lg font-semibold whitespace-nowrap">
                        <span class="hidden sm:inline">Touchstar Medical Enterprises Inc.</span>
                        <span class="sm:hidden">Touchstar Medical</span>
                    </span>
                </a>

                <!-- Mobile Menu Toggle -->
               <button 
                    id="navbarToggle" 
                    class="md:hidden p-3 rounded-md bg-white text-black shadow-lg 
                           hover:bg-primary-light active:scale-95 transition-all"
                    aria-label="Open menu" aria-controls="mobileMenu" aria-expanded="false"
                >
                    <i class="fas fa-bars text-2xl text-white"></i>
                </button>



                <!-- Desktop Navigation -->
                <div class="hidden md:flex items-center space-x-1" id="navbarResponsive">
                    <a class="nav-link px-4 py-2 text-sm font-medium rounded-lg" href="{{route('landing')}}">Home</a>
                    <a class="nav-link px-4 py-2 text-sm font-medium rounded-lg" href="{{route('services')}}">Services</a>
                    <a class="nav-link px-4 py-2 text-sm font-medium rounded-lg" href="{{route('about')}}">About</a>
                    <a class="nav-link px-4 py-2 text-sm font-medium rounded-lg" href="{{ route('about') }}#team">Team</a>
                    <a class="nav-link px-4 py-2 text-sm font-medium rounded-lg" href="{{ route('landing') }}#contact">Contact</a>
                </div>

                <!-- Desktop Dark Mode Toggle -->
                <div class="hidden md:flex items-center ml-4">
                    <label class="switch" aria-label="Toggle dark mode">
                        <input type="checkbox" id="darkModeToggle" />
                        <span class="slider">
                            <div class="star star_1"></div>
                            <div class="star star_2"></div>
                            <div class="star star_3"></div>
                            <svg viewBox="0 0 16 16" class="cloud_1 cloud">
                                <path transform="matrix(.77976 0 0 .78395-299.99-418.63)" fill="#fff" d="m391.84 540.91c-.421-.329-.949-.524-1.523-.524-1.351 0-2.451 1.084-2.485 2.435-1.395.526-2.388 1.88-2.388 3.466 0 1.874 1.385 3.423 3.182 3.667v.034h12.73v-.006c1.775-.104 3.182-1.584 3.182-3.395 0-1.747-1.309-3.186-2.994-3.379.007-.106.011-.214.011-.322 0-2.707-2.271-4.901-5.072-4.901-2.073 0-3.856 1.202-4.643 2.925"></path>
                            </svg>
                        </span>
                    </label>
                </div>
            </div>
        </div>
    </nav>
  @include('partials.chatbox')

    <!-- Mobile Menu -->
   
<div class="fixed inset-0 z-40 hidden" id="mobileMenu">
    <!-- Backdrop -->
    <div class="menu-backdrop absolute inset-0 bg-black/50" id="menuBackdrop"></div>

    <!-- Menu Panel -->
    <div class="menu-panel mobile-menu-panel absolute right-0 top-0 bottom-0 w-64 sm:w-80 p-6 transform translate-x-full transition-transform duration-300">
        
        <!-- Close Button -->
        <button 
            class="absolute top-4 right-4 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors" 
            style="color: var(--text-color)"
            id="closeMenu" 
            aria-label="Close menu"
        >
            <i class="fas fa-times text-xl"></i>
        </button>

        <!-- Navigation Links -->
        <div class="pt-16">
            <nav class="flex flex-col space-y-2">

                <a onclick="closeMobileMenu()" 
                   href="{{ route('landing') }}"
                   class="px-4 py-3 text-base font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                   style="color: var(--text-color)">Home</a>

                <a onclick="closeMobileMenu()" 
                   href="{{ route('services') }}"
                   class="px-4 py-3 text-base font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                   style="color: var(--text-color)">Services</a>

                <a onclick="closeMobileMenu()" 
                   href="{{ route('about') }}"
                   class="px-4 py-3 text-base font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                   style="color: var(--text-color)">About</a>

                <a onclick="closeMobileMenu()" 
                   href="{{ route('about') }}#team"
                   class="px-4 py-3 text-base font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                   style="color: var(--text-color)">Team</a>

                <a onclick="closeMobileMenu()" 
                   href="{{ route('landing') }}#contact"
                   class="px-4 py-3 text-base font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                   style="color: var(--text-color)">Contact</a>

            </nav>

            <!-- Mobile Dark Mode Toggle -->
            <div class="mt-8 pt-6" style="border-top: 1px solid var(--border-color)">
                <div class="flex items-center justify-center">
                    <label class="switch">
                        <input type="checkbox" id="darkModeToggleMobile" />
                        <span class="slider">
                            <div class="star star_1"></div>
                            <div class="star star_2"></div>
                            <div class="star star_3"></div>
                            <svg viewBox="0 0 16 16" class="cloud_1 cloud">
                                <path transform="matrix(.77976 0 0 .78395-299.99-418.63)" fill="#fff"
                                    d="m391.84 540.91c-.421-.329-.949-.524-1.523-.524-1.351 0-2.451 1.084-2.485 2.435-1.395.526-2.388 1.88-2.388 3.466 0 1.874 1.385 3.423 3.182 3.667v.034h12.73v-.006c1.775-.104 3.182-1.584 3.182-3.395 0-1.747-1.309-3.186-2.994-3.379.007-.106.011-.214.011-.322 0-2.707-2.271-4.901-5.072-4.901-2.073 0-3.856 1.202-4.643 2.925">
                                </path>
                            </svg>
                        </span>
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>


    <!-- Main Content -->
    @yield('content')


    <!-- Footer -->
    <footer class="footer py-12 border-t" style="background-color: var(--primary); border-color: var(--border-color)">
        <div class="container max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 mb-8">
                <!-- Company Info -->
                <div class="lg:col-span-1">
                    <a class="flex items-center space-x-3 mb-4" href="#page-top">
                        <img src="{{ asset('images/logo.png') }}" alt="TS Logo" class="h-10 w-10 sm:h-12 sm:w-12 object-contain">
                        <span class="text-base sm:text-lg font-semibold text-white">Touchstar Medical Enterprises Inc.</span>
                    </a>
                    <p class="text-sm text-white/80">
                        Equipping Laboratories for Success: We're Your Partner in Progress
                    </p>
                </div>

                <!-- Quick Links -->
                <div>
                    <h5 class="text-sm font-bold uppercase mb-4 text-white">Quick Links</h5>
                    <ul class="space-y-2">
                        <li><a href="#services" class="text-sm text-white/80 hover:text-white transition-colors">Services</a></li>
                        <li><a href="#portfolio" class="text-sm text-white/80 hover:text-white transition-colors">Portfolio</a></li>
                        <li><a href="#about" class="text-sm text-white/80 hover:text-white transition-colors">About</a></li>
                        <li><a href="#team" class="text-sm text-white/80 hover:text-white transition-colors">Team</a></li>
                    </ul>
                </div>

                <!-- Legal -->
                <div>
                    <h5 class="text-sm font-bold uppercase mb-4 text-white">Legal</h5>
                    <ul class="space-y-2">
                        <li><a href="#!" class="text-sm text-white/80 hover:text-white transition-colors">Privacy Policy</a></li>
                        <li><a href="#!" class="text-sm text-white/80 hover:text-white transition-colors">Terms of Use</a></li>
                        <li><a href="#contact" class="text-sm text-white/80 hover:text-white transition-colors">Contact Us</a></li>
                    </ul>
                </div>

                <!-- Social Media -->
                <div>
                    <h5 class="text-sm font-bold uppercase mb-4 text-white">Follow Us</h5>
                    <div class="flex space-x-3">
                        <a class="btn-social bg-white/10 hover:bg-white/20 text-white" href="#!" aria-label="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a class="btn-social bg-white/10 hover:bg-white/20 text-white" href="#!" aria-label="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a class="btn-social bg-white/10 hover:bg-white/20 text-white" href="#!" aria-label="LinkedIn">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Copyright -->
            <div class="pt-8" style="border-top: 1px solid rgba(255, 255, 255, 0.2)">
                <p class="text-center text-sm text-white/80">
                    Copyright &copy; {{ date('Y') }} Touchstar Medical Enterprise Inc. All rights reserved.
                </p>
            </div>
        </div>
    </footer>
 

    <!-- Scripts -->
    <script>
        // Mobile Menu Functions
        const navbarToggle = document.getElementById('navbarToggle');
        const mobileMenu = document.getElementById('mobileMenu');
        const menuPanel = mobileMenu?.querySelector('.menu-panel');
        const closeMenu = document.getElementById('closeMenu');
        const menuBackdrop = document.getElementById('menuBackdrop');
        const navbar = document.getElementById('mainNav');

        function toggleMobileMenu() {
            if (!mobileMenu || !menuPanel) return;
            mobileMenu.classList.toggle('hidden');
            setTimeout(() => {
                menuPanel.classList.toggle('translate-x-full');
                menuPanel.classList.toggle('open');
            }, 10);
            navbarToggle?.setAttribute('aria-expanded', String(!mobileMenu.classList.contains('hidden')));
        }

        function closeMobileMenu() {
            if (!mobileMenu || !menuPanel) return;
            menuPanel.classList.add('translate-x-full');
            menuPanel.classList.remove('open');
            setTimeout(() => mobileMenu.classList.add('hidden'), 300);
            navbarToggle?.setAttribute('aria-expanded', 'false');
        }

        navbarToggle?.addEventListener('click', toggleMobileMenu);
        closeMenu?.addEventListener('click', closeMobileMenu);
        menuBackdrop?.addEventListener('click', closeMobileMenu);

        // Dark Mode Toggle
        (function initTheme() {
            const html = document.documentElement;
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const saved = localStorage.getItem('theme');
            const darkModeToggle = document.getElementById('darkModeToggle');
            const darkModeToggleMobile = document.getElementById('darkModeToggleMobile');

            if (saved === 'dark' || (!saved && prefersDark)) {
                html.classList.add('dark');
                if (darkModeToggle) darkModeToggle.checked = true;
                if (darkModeToggleMobile) darkModeToggleMobile.checked = true;
            }

            function toggleDarkMode(checked) {
                if (checked) {
                    html.classList.add('dark');
                    localStorage.setItem('theme', 'dark');
                } else {
                    html.classList.remove('dark');
                    localStorage.setItem('theme', 'light');
                }
                if (darkModeToggle) darkModeToggle.checked = checked;
                if (darkModeToggleMobile) darkModeToggleMobile.checked = checked;
            }

            darkModeToggle?.addEventListener('change', () => toggleDarkMode(darkModeToggle.checked));
            darkModeToggleMobile?.addEventListener('change', () => toggleDarkMode(darkModeToggleMobile.checked));
        })();

        // Navbar Scroll Effect
        (function initNavbarScroll() {
            if (!navbar) return;
            const threshold = 30;
            
            function handleScroll() {
                if (window.scrollY > threshold) {
                    navbar.classList.add('navbar-shrink');
                } else {
                    navbar.classList.remove('navbar-shrink');
                }
            }
            
            handleScroll();
            window.addEventListener('scroll', handleScroll);
        })();

        // Smooth Scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', e => {
                const targetId = anchor.getAttribute('href');
                if (!targetId || targetId === '#') return;
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    e.preventDefault();
                    window.scrollTo({
                        top: targetElement.offsetTop - 70,
                        behavior: 'smooth'
                    });
                    closeMobileMenu();
                }
            });
        });

        // Load scroll animations
        const scrollAnimationsScript = document.createElement('script');
        scrollAnimationsScript.src = "{{ asset('js/scroll-animations.js') }}";
        document.body.appendChild(scrollAnimationsScript);
    </script>

    @stack('scripts')
</body>
</html>