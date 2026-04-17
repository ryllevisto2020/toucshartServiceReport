<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcement Modal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">

<style>
    @keyframes modalFadeIn {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .modal-animate {
        animation: modalFadeIn 0.3s ease-out;
    }
</style>

<!-- Announcement Modal Trigger Button -->
<div class="flex justify-center my-16">
    <button id="openAnnouncementModal" class="px-8 py-4 bg-blue-600 text-white font-semibold rounded-xl shadow-lg hover:shadow-xl hover:bg-blue-700 transition-all flex items-center gap-3">
        <i class="fas fa-bullhorn"></i>
        View Important Announcements
    </button>
</div>

<!-- Announcement Modal -->
<div id="announcementModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-50 hidden">
    <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden modal-animate border border-gray-200">
        <!-- Modal header -->
        <div class="flex justify-between items-center p-6 border-b border-gray-200">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Latest Announcements</h2>
                <p class="text-gray-600 mt-1">Stay updated with our latest news and promotions</p>
            </div>
            <button id="closeAnnouncementModal" class="p-2 hover:bg-gray-100 rounded-full transition">
                <i class="fas fa-times text-xl text-gray-500"></i>
            </button>
        </div>
        
        <!-- Modal content -->
        <div class="flex flex-col md:flex-row">
            <!-- Image slideshow section (left) -->
            <div class="md:w-1/2 p-6 border-r border-gray-200">
                <div class="relative h-64 md:h-80 rounded-xl overflow-hidden bg-gray-100">
                    <!-- Slideshow images -->
                    <div id="announcementSlide1" class="absolute inset-0 flex items-center justify-center bg-gradient-to-r from-blue-500 to-blue-700">
                        <div class="text-center p-4">
                            <div class="w-48 h-48 mx-auto rounded-full bg-blue-600 flex items-center justify-center mb-6">
                                <i class="fas fa-chart-line text-white text-6xl"></i>
                            </div>
                            <p class="text-gray-600">New analytics dashboard coming soon</p>
                        </div>
                    </div>
                    
                    <div id="announcementSlide2" class="absolute inset-0 flex items-center justify-center bg-gradient-to-r from-green-500 to-green-700 hidden">
                        <div class="text-center p-4">
                            <div class="w-48 h-48 mx-auto rounded-full bg-green-600 flex items-center justify-center mb-6">
                                <i class="fas fa-users text-white text-6xl"></i>
                            </div>
                            <p class="text-gray-600">Expanded team collaboration features</p>
                        </div>
                    </div>
                    
                    <div id="announcementSlide3" class="absolute inset-0 flex items-center justify-center bg-gradient-to-r from-purple-500 to-purple-700 hidden">
                        <div class="text-center p-4">
                            <div class="w-48 h-48 mx-auto rounded-full bg-purple-600 flex items-center justify-center mb-6">
                                <i class="fas fa-shield-alt text-white text-6xl"></i>
                            </div>
                            <p class="text-gray-600">Enhanced security protocols implemented</p>
                        </div>
                    </div>
                    
                    <!-- Slideshow indicators -->
                    <div class="absolute bottom-4 left-0 right-0 flex justify-center space-x-2">
                        <button class="announcement-slide-indicator w-3 h-3 rounded-full bg-blue-600" data-slide="0"></button>
                        <button class="announcement-slide-indicator w-3 h-3 rounded-full bg-gray-300" data-slide="1"></button>
                        <button class="announcement-slide-indicator w-3 h-3 rounded-full bg-gray-300" data-slide="2"></button>
                    </div>
                    
                    <!-- Slideshow navigation buttons -->
                    <button id="announcementPrevSlide" class="absolute left-4 top-1/2 transform -translate-y-1/2 p-2 rounded-full bg-white border border-gray-300 shadow-md hover:shadow-lg transition">
                        <i class="fas fa-chevron-left text-blue-600"></i>
                    </button>
                    <button id="announcementNextSlide" class="absolute right-4 top-1/2 transform -translate-y-1/2 p-2 rounded-full bg-white border border-gray-300 shadow-md hover:shadow-lg transition">
                        <i class="fas fa-chevron-right text-blue-600"></i>
                    </button>
                </div>
                
                <!-- Slideshow progress bar -->
                <div class="mt-4">
                    <div class="h-1 w-full bg-gray-200 rounded-full overflow-hidden">
                        <div id="announcementProgressBar" class="h-full bg-blue-600 rounded-full transition-all duration-500" style="width: 33.33%"></div>
                    </div>
                </div>
            </div>
            
            <!-- Announcement details (right) -->
            <div class="md:w-1/2 p-6">
                <div class="h-full flex flex-col">
                    <!-- Announcement content 1 -->
                    <div id="announcementContent1" class="announcement-content">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-medium">New Feature</span>
                            <span class="text-sm text-gray-600">July 15, 2023</span>
                        </div>
                        <h3 class="text-xl font-bold mb-3 text-gray-900">Enhanced Analytics Dashboard</h3>
                        <p class="text-gray-600 mb-4">We're excited to announce our new analytics dashboard with real-time data visualization, custom reporting, and predictive insights to help you make better business decisions.</p>
                        <ul class="space-y-2 mb-6">
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">Real-time data updates</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">Customizable report templates</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">Predictive trend analysis</span>
                            </li>
                        </ul>
                    </div>
                    
                    <!-- Announcement content 2 -->
                    <div id="announcementContent2" class="announcement-content hidden">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium">Collaboration</span>
                            <span class="text-sm text-gray-600">July 10, 2023</span>
                        </div>
                        <h3 class="text-xl font-bold mb-3 text-gray-900">Team Workspace Upgrade</h3>
                        <p class="text-gray-600 mb-4">Our team collaboration tools have been upgraded with new features including shared whiteboards, task dependencies, and integrated video conferencing.</p>
                        <ul class="space-y-2 mb-6">
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">Integrated video meetings</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">Real-time collaborative editing</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">Advanced permission controls</span>
                            </li>
                        </ul>
                    </div>
                    
                    <!-- Announcement content 3 -->
                    <div id="announcementContent3" class="announcement-content hidden">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-sm font-medium">Security</span>
                            <span class="text-sm text-gray-600">July 5, 2023</span>
                        </div>
                        <h3 class="text-xl font-bold mb-3 text-gray-900">Advanced Security Features</h3>
                        <p class="text-gray-600 mb-4">We've implemented advanced security protocols including end-to-end encryption, biometric authentication, and automated threat detection to ensure your data is always protected.</p>
                        <ul class="space-y-2 mb-6">
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">End-to-end encryption</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">Biometric authentication</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check text-green-500 mt-1"></i>
                                <span class="text-gray-900">Automated threat detection</span>
                            </li>
                        </ul>
                    </div>
                    
                    <!-- CTA buttons -->
                    <div class="mt-auto pt-6 border-t border-gray-200">
                        <div class="flex flex-col sm:flex-row gap-3">
                            <button class="px-5 py-3 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition flex-1 flex items-center justify-center gap-2">
                                <i class="fas fa-rocket"></i>
                                Learn More
                            </button>
                            <button class="px-5 py-3 border border-gray-300 font-medium rounded-lg hover:bg-gray-50 transition flex-1">
                                Remind Me Later
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // DOM Elements
    const modal = document.getElementById('announcementModal');
    const openModalBtn = document.getElementById('openAnnouncementModal');
    const closeModalBtn = document.getElementById('closeAnnouncementModal');
    const prevSlideBtn = document.getElementById('announcementPrevSlide');
    const nextSlideBtn = document.getElementById('announcementNextSlide');
    const slideIndicators = document.querySelectorAll('.announcement-slide-indicator');
    const slides = ['announcementSlide1', 'announcementSlide2', 'announcementSlide3'];
    const announcements = ['announcementContent1', 'announcementContent2', 'announcementContent3'];
    const progressBar = document.getElementById('announcementProgressBar');
    
    let currentSlide = 0;
    let autoSlideInterval;
    
    // Check if modal was shown today
    function hasShownToday() {
        const lastShown = localStorage.getItem('announcementShownToday');
        const today = new Date().toDateString();
        return lastShown === today;
    }
    
    function markAsShownToday() {
        const today = new Date().toDateString();
        localStorage.setItem('announcementShownToday', today);
    }
    
    // Auto-open modal on page load (but only once per day)
    window.addEventListener('load', function() {
        if (!hasShownToday()) {
            // Show after 2 seconds for better UX
            setTimeout(function() {
                modal.classList.remove('hidden');
                startAutoSlide();
                markAsShownToday();
            }, 2000);
        }
    });
    
    // Manual open
    if (openModalBtn) {
        openModalBtn.addEventListener('click', () => {
            modal.classList.remove('hidden');
            startAutoSlide();
            markAsShownToday();
        });
    }
    
    // Close modal
    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', () => {
            modal.classList.add('hidden');
            stopAutoSlide();
        });
    }
    
    // Close modal when clicking outside
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.add('hidden');
            stopAutoSlide();
        }
    });
    
    // Close modal with Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            modal.classList.add('hidden');
            stopAutoSlide();
        }
    });
    
    // Show slide function
    function showSlide(index) {
        if (index < 0) index = slides.length - 1;
        if (index >= slides.length) index = 0;
        
        // Hide all slides
        slides.forEach(slide => {
            const slideEl = document.getElementById(slide);
            if (slideEl) slideEl.classList.add('hidden');
        });
        
        // Hide all announcements
        announcements.forEach(announcement => {
            const announcementEl = document.getElementById(announcement);
            if (announcementEl) announcementEl.classList.add('hidden');
        });
        
        // Update indicators
        slideIndicators.forEach((indicator, i) => {
            if (i === index) {
                indicator.classList.remove('bg-gray-300');
                indicator.classList.add('bg-blue-600');
            } else {
                indicator.classList.remove('bg-blue-600');
                indicator.classList.add('bg-gray-300');
            }
        });
        
        // Show current slide and announcement
        const currentSlideEl = document.getElementById(slides[index]);
        const currentAnnouncementEl = document.getElementById(announcements[index]);
        
        if (currentSlideEl) currentSlideEl.classList.remove('hidden');
        if (currentAnnouncementEl) currentAnnouncementEl.classList.remove('hidden');
        
        // Update progress bar
        if (progressBar) {
            progressBar.style.width = `${(index + 1) * 33.33}%`;
        }
        
        currentSlide = index;
    }
    
    // Navigation functions
    function nextSlide() {
        showSlide(currentSlide + 1);
    }
    
    function prevSlide() {
        showSlide(currentSlide - 1);
    }
    
    // Event listeners
    if (prevSlideBtn) prevSlideBtn.addEventListener('click', prevSlide);
    if (nextSlideBtn) nextSlideBtn.addEventListener('click', nextSlide);
    
    slideIndicators.forEach(indicator => {
        indicator.addEventListener('click', () => {
            const slideIndex = parseInt(indicator.getAttribute('data-slide'));
            showSlide(slideIndex);
            resetAutoSlide();
        });
    });
    
    // Auto-slide functions
    function startAutoSlide() {
        autoSlideInterval = setInterval(nextSlide, 5000);
    }
    
    function stopAutoSlide() {
        clearInterval(autoSlideInterval);
    }
    
    function resetAutoSlide() {
        stopAutoSlide();
        startAutoSlide();
    }
    
    // Initialize
    showSlide(0);
});
</script>

</body>
</html>