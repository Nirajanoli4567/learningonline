function toggleMobileMenu() {
    const menu = document.getElementById('navMenu');
    menu.classList.toggle('active');
    
    const btn = document.querySelector('.mobile-menu-btn i');
    if (menu.classList.contains('active')) {
        btn.classList.remove('fa-bars');
        btn.classList.add('fa-times');
    } else {
        btn.classList.remove('fa-times');
        btn.classList.add('fa-bars');
    }
}

function closeMobileMenu() {
    const menu = document.getElementById('navMenu');
    menu.classList.remove('active');
    const btn = document.querySelector('.mobile-menu-btn i');
    btn.classList.remove('fa-times');
    btn.classList.add('fa-bars');
}

document.addEventListener('click', function(e) {
    const nav = document.querySelector('.nav-container');
    const menu = document.getElementById('navMenu');
    
    if (!nav.contains(e.target) && menu.classList.contains('active')) {
        closeMobileMenu();
    }
});

document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            closeMobileMenu();
        }
    });
});

let lastScroll = 0;
const header = document.querySelector('.header');
if (header) {
    window.addEventListener('scroll', () => {
        const currentScroll = window.pageYOffset;
        if (currentScroll > lastScroll && currentScroll > 100) {
            header.style.transform = 'translateY(-100%)';
            closeMobileMenu();
        } else {
            header.style.transform = 'translateY(0)';
        }
        lastScroll = currentScroll;
    });
}

// Enhanced form handling
const contactForm = document.getElementById('contactForm');
if (contactForm) {
    contactForm.addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('.submit-btn');
        if (submitBtn) {
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        }
    });
}

// Initialize success message handling if present
document.addEventListener('DOMContentLoaded', function() {
    const successMessage = document.querySelector('.form-message.success');
    if (successMessage) {
        setTimeout(function() {
            successMessage.style.opacity = '0';
            successMessage.style.transform = 'translateY(-10px)';
            setTimeout(() => successMessage.remove(), 300);
        }, 5000);
    }

    // Check for URL hash or message to scroll
    if (document.querySelector('.form-message')) {
        const contactSection = document.querySelector('#contact');
        if (contactSection) {
            contactSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
});
