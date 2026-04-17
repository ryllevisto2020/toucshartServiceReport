// Enhanced Intersection Observer configuration
const observerOptions = {
    root: null,
    rootMargin: '0px',
    threshold: 0.1
};

// Enhanced scroll animation initialization
function initScrollAnimations() {
    // Hero section animations
    document.querySelectorAll('.masthead h2, .masthead p, .masthead a').forEach((el, index) => {
        el.classList.add('animate-on-scroll', 'fade-up-scroll');
        el.style.setProperty('--child-index', index);
        el.style.transitionDelay = `${index * 0.2}s`;
    });

    // About section animations
    document.querySelectorAll('#about .glass-card').forEach((card, index) => {
        card.classList.add('animate-on-scroll', 'scale-up-scroll');
        card.style.setProperty('--child-index', index);
    });

    // Portfolio animations
    document.querySelectorAll('.portfolio-item').forEach((item, index) => {
        item.classList.add('animate-on-scroll', 'slide-up-scroll');
        item.style.setProperty('--child-index', index);
    });

    // Contact section animations
    document.querySelectorAll('#contact .glass-card').forEach((card, index) => {
        card.classList.add('animate-on-scroll', index % 2 === 0 ? 'slide-left-scroll' : 'slide-right-scroll');
        card.style.setProperty('--child-index', index);
    });

    // Headings animation
    document.querySelectorAll('h2, h3').forEach((heading, index) => {
        heading.classList.add('animate-on-scroll', 'blur-in-scroll');
        heading.style.setProperty('--child-index', index);
    });

    // Add gradient borders to specific elements
    document.querySelectorAll('.masthead .glass-card').forEach(card => {
        card.classList.add('gradient-border');
    });

    // Initialize stagger effects
    document.querySelectorAll('.grid').forEach(grid => {
        grid.classList.add('stagger-children');
    });

    // Initialize parallax elements
    document.querySelectorAll('.parallax-scroll').forEach(element => {
        element.setAttribute('data-parallax-speed', '0.3');
    });
}

// Enhanced Intersection Observer
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            
            // Add additional effects based on element type
            if (entry.target.classList.contains('stat-number')) {
                animateCounter(entry.target);
            }
            
            if (entry.target.classList.contains('gradient-border')) {
                entry.target.style.animationDelay = '0.5s';
            }
        }
    });
}, observerOptions);

// Enhanced counter animation
function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-value'));
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;
    
    const timer = setInterval(() => {
        current += step;
        if (current >= target) {
            element.textContent = target + (element.getAttribute('data-suffix') || '');
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current) + (element.getAttribute('data-suffix') || '');
        }
    }, 16);
}

// Enhanced parallax scroll effect
function handleParallaxScroll() {
    requestAnimationFrame(() => {
        const scrolled = window.pageYOffset;
        const rate = scrolled * -0.3;
        
        document.querySelectorAll('.parallax-scroll').forEach(element => {
            const speed = parseFloat(element.getAttribute('data-parallax-speed')) || 0.3;
            element.style.transform = `translateY(${rate * speed}px)`;
        });
    });
}

// Scroll progress indicator
function initScrollProgress() {
    const progressBar = document.createElement('div');
    progressBar.className = 'scroll-progress';
    document.body.appendChild(progressBar);

    window.addEventListener('scroll', () => {
        const winHeight = window.innerHeight;
        const docHeight = document.documentElement.scrollHeight;
        const scrollTop = window.pageYOffset;
        const progress = (scrollTop / (docHeight - winHeight)) * 100;
        progressBar.style.width = `${progress}%`;
    });
}

// Back to top button
function initBackToTop() {
    const backToTop = document.createElement('button');
    backToTop.className = 'back-to-top';
    backToTop.innerHTML = '↑';
    backToTop.setAttribute('aria-label', 'Back to top');
    document.body.appendChild(backToTop);

    backToTop.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });

    // Show/hide back to top button
    window.addEventListener('scroll', () => {
        if (window.pageYOffset > 300) {
            backToTop.classList.add('visible');
        } else {
            backToTop.classList.remove('visible');
        }
    });
}

// Enhanced smooth scroll to anchor
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                const targetPosition = target.offsetTop - 80;
                
                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });
}

// Mouse move parallax effect
function initMouseMoveParallax() {
    document.addEventListener('mousemove', (e) => {
        const moveX = (e.clientX - window.innerWidth / 2) * 0.01;
        const moveY = (e.clientY - window.innerHeight / 2) * 0.01;
        
        document.querySelectorAll('.mouse-parallax').forEach(element => {
            const depth = element.getAttribute('data-depth') || 1;
            element.style.transform = `translate(${moveX * depth}px, ${moveY * depth}px)`;
        });
    });
}

// Initialize all animations
window.addEventListener('load', () => {
    initScrollAnimations();
    initScrollProgress();
    initBackToTop();
    initSmoothScroll();
    initMouseMoveParallax();
    
    // Observe all animated elements
    document.querySelectorAll('.animate-on-scroll').forEach(element => {
        observer.observe(element);
    });

    // Initialize enhanced parallax
    window.addEventListener('scroll', handleParallaxScroll, { passive: true });
    
    // Add loading animation
    document.body.classList.add('loaded');
});

// Enhanced resize handler
window.addEventListener('resize', () => {
    // Re-initialize animations on resize
    setTimeout(initScrollAnimations, 100);
});

// Enhanced DOM content loaded
document.addEventListener('DOMContentLoaded', () => {
    if (document.readyState === 'complete') {
        initScrollAnimations();
    }
});

// Enhanced error handling
window.addEventListener('error', (e) => {
    console.error('Animation error:', e.error);
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        initScrollAnimations,
        initScrollProgress,
        initBackToTop
    };
}