// Featured Products Carousel
document.addEventListener('DOMContentLoaded', function() {
    const track = document.getElementById('carouselTrack');
    const prevButton = document.querySelector('.carousel-nav-prev');
    const nextButton = document.querySelector('.carousel-nav-next');
    const container = document.querySelector('.carousel-container');
    
    if (!track || !prevButton || !nextButton || !container) {
        return;
    }

    const cards = track.querySelectorAll('.product-card-carousel');
    if (cards.length === 0) {
        return;
    }

    // Calculate card width including gap
    let cardWidth = cards[0].offsetWidth;
    let gap = parseInt(getComputedStyle(track).gap) || 24;
    let cardWidthWithGap = cardWidth + gap;

    // Clone cards for infinite loop
    const totalCards = cards.length;
    const clonesBefore = Array.from(cards).slice(-3).map(card => card.cloneNode(true));
    const clonesAfter = Array.from(cards).slice(0, 3).map(card => card.cloneNode(true));

    // Add clones to track
    clonesBefore.forEach(clone => track.insertBefore(clone, cards[0]));
    clonesAfter.forEach(clone => track.appendChild(clone));

    // Update card references after cloning
    const allCards = track.querySelectorAll('.product-card-carousel');
    let currentIndex = clonesBefore.length;
    let isTransitioning = false;
    let continuousOffset = 0; // For continuous scrolling

    // Set initial position
    function setPosition(index, smooth = true) {
        const offset = -index * cardWidthWithGap;
        track.style.transition = smooth ? 'transform 0.5s cubic-bezier(0.4, 0, 0.2, 1)' : 'none';
        track.style.transform = `translateX(${offset}px)`;
    }

    // Initialize position
    setPosition(currentIndex, false);

    // Handle infinite loop
    function handleInfiniteLoop() {
        if (currentIndex < clonesBefore.length) {
            // Jump to end (real cards)
            currentIndex = clonesBefore.length + totalCards - 1;
            setPosition(currentIndex, false);
            requestAnimationFrame(() => {
                currentIndex--;
                setPosition(currentIndex, true);
            });
        } else if (currentIndex >= clonesBefore.length + totalCards) {
            // Jump to beginning (real cards)
            currentIndex = clonesBefore.length;
            setPosition(currentIndex, false);
            requestAnimationFrame(() => {
                currentIndex++;
                setPosition(currentIndex, true);
            });
        }
    }

    // Navigation functions
    function goToPrev(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (isTransitioning || isDragging) return;
        isTransitioning = true;
        continuousOffset = 0; // Reset continuous offset
        currentIndex--;
        setPosition(currentIndex, true);
        
        setTimeout(() => {
            handleInfiniteLoop();
            isTransitioning = false;
        }, 500);
    }

    function goToNext(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (isTransitioning || isDragging) return;
        isTransitioning = true;
        continuousOffset = 0; // Reset continuous offset
        currentIndex++;
        setPosition(currentIndex, true);
        
        setTimeout(() => {
            handleInfiniteLoop();
            isTransitioning = false;
        }, 500);
    }

    // Button event listeners
    prevButton.addEventListener('click', goToPrev);
    nextButton.addEventListener('click', goToNext);
    
    // Prevent card clicks when clicking arrows
    prevButton.addEventListener('mousedown', (e) => e.stopPropagation());
    nextButton.addEventListener('mousedown', (e) => e.stopPropagation());

    // Drag functionality
    let isDragging = false;
    let startX = 0;
    let currentX = 0;
    let initialTranslate = 0;
    let currentTranslate = 0;
    let dragThreshold = 50;

    function getTranslateX() {
        const transform = getComputedStyle(track).transform;
        if (transform === 'none') return 0;
        const matrix = transform.match(/matrix\((.+)\)/);
        return matrix ? parseFloat(matrix[1].split(', ')[4]) : 0;
    }

    function startDrag(e) {
        // Don't start drag if clicking on navigation buttons
        if (e.target.closest('.carousel-nav')) {
            return;
        }
        
        if (isTransitioning) return;
        
        // Reset continuous offset when starting drag
        continuousOffset = 0;
        
        isDragging = true;
        startX = e.type === 'mousedown' ? e.clientX : e.touches[0].clientX;
        initialTranslate = getTranslateX();
        track.style.transition = 'none';
        track.style.cursor = 'grabbing';
        
        // Prevent text selection
        e.preventDefault();
    }

    function drag(e) {
        if (!isDragging) return;
        
        currentX = e.type === 'mousemove' ? e.clientX : e.touches[0].clientX;
        currentTranslate = initialTranslate + (currentX - startX);
        track.style.transform = `translateX(${currentTranslate}px)`;
    }

    function endDrag() {
        if (!isDragging) return;
        
        isDragging = false;
        track.style.cursor = 'grab';
        
        const moved = currentTranslate - initialTranslate;
        
        // Reset continuous offset when dragging ends
        continuousOffset = 0;
        
        if (Math.abs(moved) > dragThreshold) {
            if (moved > 0) {
                goToPrev();
            } else {
                goToNext();
            }
        } else {
            // Snap back to current position
            setPosition(currentIndex, true);
        }
    }

    // Mouse events
    track.addEventListener('mousedown', startDrag);
    document.addEventListener('mousemove', drag);
    document.addEventListener('mouseup', endDrag);

    // Touch events
    track.addEventListener('touchstart', startDrag, { passive: false });
    track.addEventListener('touchmove', drag, { passive: false });
    track.addEventListener('touchend', endDrag);

    // Prevent default drag behavior on images
    track.querySelectorAll('img').forEach(img => {
        img.addEventListener('dragstart', (e) => e.preventDefault());
    });

    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            cardWidth = cards[0].offsetWidth;
            gap = parseInt(getComputedStyle(track).gap) || 24;
            cardWidthWithGap = cardWidth + gap;
            
            // Recalculate position
            const offset = -currentIndex * cardWidthWithGap;
            track.style.transition = 'none';
            track.style.transform = `translateX(${offset}px)`;
            
            requestAnimationFrame(() => {
                track.style.transition = 'transform 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
            });
        }, 250);
    });

    // Continuous auto-scroll
    let autoScrollAnimationId = null;
    let isPaused = false;
    let isHovering = false;
    let lastTimestamp = 0;
    const scrollSpeed = 0.5; // pixels per frame (higher = faster, 0.5 is smooth and slightly faster)
    
    function startAutoScroll() {
        // Don't start if already running, hovering, or dragging
        if (autoScrollAnimationId || isHovering || isDragging) {
            return;
        }
        
        isPaused = false;
        lastTimestamp = performance.now();
        
        function animate(currentTimestamp) {
            if (isPaused || isHovering || isDragging || isTransitioning) {
                autoScrollAnimationId = null;
                return;
            }
            
            const deltaTime = currentTimestamp - lastTimestamp;
            lastTimestamp = currentTimestamp;
            
            // Calculate scroll amount based on time (smooth continuous movement)
            const scrollAmount = (scrollSpeed * deltaTime) / 16.67; // Normalize to 60fps
            
            // Update continuous offset
            continuousOffset += scrollAmount;
            
            // Check if we've scrolled past one card width
            if (Math.abs(continuousOffset) >= cardWidthWithGap) {
                // Move to next card index
                const cardsScrolled = Math.floor(Math.abs(continuousOffset) / cardWidthWithGap);
                currentIndex += cardsScrolled;
                continuousOffset = continuousOffset % cardWidthWithGap;
                
                // Handle infinite loop
                handleInfiniteLoop();
                
                // Reset to card-aligned position
                const baseOffset = -currentIndex * cardWidthWithGap;
                track.style.transition = 'none';
                track.style.transform = `translateX(${baseOffset + continuousOffset}px)`;
            } else {
                // Smooth continuous scroll from current position
                const baseOffset = -currentIndex * cardWidthWithGap;
                track.style.transition = 'none';
                track.style.transform = `translateX(${baseOffset + continuousOffset}px)`;
            }
            
            autoScrollAnimationId = requestAnimationFrame(animate);
        }
        
        autoScrollAnimationId = requestAnimationFrame(animate);
    }

    function stopAutoScroll() {
        isPaused = true;
        if (autoScrollAnimationId) {
            cancelAnimationFrame(autoScrollAnimationId);
            autoScrollAnimationId = null;
        }
        // Snap to current card position when stopping
        if (!isDragging && !isTransitioning) {
            continuousOffset = 0;
            setPosition(currentIndex, true);
        }
    }

    // Track hover state
    container.addEventListener('mouseenter', () => {
        isHovering = true;
        stopAutoScroll();
    });
    
    container.addEventListener('mouseleave', () => {
        isHovering = false;
        // Resume auto-scroll after leaving
        setTimeout(() => {
            if (!isDragging) {
                startAutoScroll();
            }
        }, 200);
    });
    
    // Pause when user starts dragging
    track.addEventListener('mousedown', () => {
        stopAutoScroll();
    });
    
    track.addEventListener('touchstart', () => {
        stopAutoScroll();
    });
    
    // Resume after drag ends
    document.addEventListener('mouseup', () => {
        if (!isDragging && !isHovering) {
            setTimeout(() => {
                if (!isDragging) {
                    startAutoScroll();
                }
            }, 200);
        }
    });
    
    track.addEventListener('touchend', () => {
        if (!isDragging && !isHovering) {
            setTimeout(() => {
                if (!isDragging) {
                    startAutoScroll();
                }
            }, 200);
        }
    });
    
    // Pause when using navigation buttons, then resume
    prevButton.addEventListener('click', () => {
        stopAutoScroll();
        setTimeout(() => {
            if (!isHovering) {
                startAutoScroll();
            }
        }, 500);
    });
    
    nextButton.addEventListener('click', () => {
        stopAutoScroll();
        setTimeout(() => {
            if (!isHovering) {
                startAutoScroll();
            }
        }, 500);
    });
    
    // Start auto-scroll after initialization
    setTimeout(() => {
        startAutoScroll();
    }, 1000);
});

