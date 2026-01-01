// Header Navigation Functionality
document.addEventListener('DOMContentLoaded', function() {
    const header = document.getElementById('mainHeader');
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const headerNav = document.getElementById('headerNav');
    const navLinks = document.querySelectorAll('.nav-link');

    // Scroll effect for sticky header
    let lastScrollTop = 0;
    
    window.addEventListener('scroll', function() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        if (scrollTop > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
        
        lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
    });

    // Mobile menu toggle
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function() {
            mobileMenuToggle.classList.toggle('active');
            headerNav.classList.toggle('active');
            
            // Prevent body scroll when menu is open
            if (headerNav.classList.contains('active')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        });
    }

    // Close mobile menu when clicking on a link or CTA
    const mobileCta = document.querySelector('.btn-cta-mobile');
    const allMobileLinks = [...navLinks];
    if (mobileCta) {
        allMobileLinks.push(mobileCta);
    }
    
    allMobileLinks.forEach(function(link) {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 968) {
                mobileMenuToggle.classList.remove('active');
                headerNav.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });

    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
        const isClickInsideNav = headerNav.contains(event.target);
        const isClickOnToggle = mobileMenuToggle.contains(event.target);
        
        if (!isClickInsideNav && !isClickOnToggle && headerNav.classList.contains('active')) {
            mobileMenuToggle.classList.remove('active');
            headerNav.classList.remove('active');
            document.body.style.overflow = '';
        }
    });

    // Close mobile menu on window resize (if expanded beyond mobile breakpoint)
    window.addEventListener('resize', function() {
        if (window.innerWidth > 968 && headerNav.classList.contains('active')) {
            mobileMenuToggle.classList.remove('active');
            headerNav.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
});

