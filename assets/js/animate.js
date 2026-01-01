// Fade-in on scroll effect using Intersection Observer
document.addEventListener('DOMContentLoaded', function() {
    // Select all elements with the 'fade-in' class
    const fadeElements = document.querySelectorAll('.fade-in');
    
    // Create Intersection Observer
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                // Add 'visible' class when element is in viewport
                entry.target.classList.add('visible');
                // Stop observing once animation has been triggered
                observer.unobserve(entry.target);
            }
        });
    }, {
        // Trigger when element is 10% visible
        threshold: 0.1,
        // Start animation slightly before element enters viewport
        rootMargin: '0px 0px -50px 0px'
    });
    
    // Observe all fade-in elements
    fadeElements.forEach(element => {
        observer.observe(element);
    });
});

