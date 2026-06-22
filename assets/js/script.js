document.addEventListener('DOMContentLoaded', () => {
    // ==========================================
    // MOBILE MENU & HEADER
    // ==========================================
    const toggle = document.querySelector('.mobile-menu-toggle');
    const nav = document.querySelector('.main-nav');
    const cta = document.querySelector('.nav-cta');
    const header = document.querySelector('.site-header');

    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', !isExpanded);
            toggle.classList.toggle('is-active');
            nav.classList.toggle('is-active');
            if (cta) cta.classList.toggle('is-active');
        });
    }

    if (header) {
        document.addEventListener('scroll', () => {
            if (window.scrollY > 10) {
                header.classList.add('is-scrolled');
            } else {
                header.classList.remove('is-scrolled');
            }
        });
    }

    // ==========================================
    // SERVICES DATA ARCHITECTURE
    // ==========================================

    // 1. Fetch
    async function fetchServices() {
        if (window.location.protocol === 'file:') {
            console.warn('⚠️ Services blocked: running via file:// protocol. Use a local HTTP server.');
            return [];
        }
        try {
            const response = await fetch('api/services.php');
            if (!response.ok) throw new Error('Failed to fetch services');
            return await response.json();
        } catch (error) {
            console.error('Error loading services:', error);
            return [];
        }
    }

    // 2. Prepare (order-preserving — JSON order is intentional)
    function prepareServices(data) {
        return [...data];
    }

    // 3. Render Cards
    function renderServices(data) {
        const grid = document.getElementById('servicesGrid');
        if (!grid || data.length === 0) return;

        grid.innerHTML = data.map(s => `
            <article class="service-card" data-service-id="${s.id}">
                <div class="service-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">${s.iconPaths}</svg>
                </div>
                <h3 class="service-title">${s.title}</h3>
                <p class="service-summary">${s.cardDescription}</p>
                <button class="service-cta" data-service-id="${s.id}">Explore Service &rarr;</button>
            </article>
        `).join('');
    }

    // 4. Open/Close Modal
    const serviceModal = document.getElementById('serviceModal');
    const svcModalTitle = document.getElementById('serviceModalTitle');
    const svcModalDesc = document.getElementById('serviceModalDescription');
    const svcModalList = document.getElementById('serviceModalList');
    const svcModalIcon = document.getElementById('serviceModalIcon');

    function openServiceModal(service) {
        if (!serviceModal) return;

        // Populate icon
        if (svcModalIcon) {
            svcModalIcon.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">${service.iconPaths}</svg>`;
        }

        // Populate title & description
        if (svcModalTitle) svcModalTitle.textContent = service.title;
        if (svcModalDesc) svcModalDesc.textContent = service.modalDescription;

        // Populate "Ideal For" audience tags
        const idealForEl = document.getElementById('serviceModalIdealFor');
        if (idealForEl) {
            if (service.idealFor && service.idealFor.length > 0) {
                idealForEl.innerHTML = `
                    <span class="service-modal-ideal-label">Ideal For</span>
                    <div class="service-modal-ideal-tags">
                        ${service.idealFor.map(tag => `<span class="service-modal-ideal-tag">${tag}</span>`).join('')}
                    </div>
                `;
                idealForEl.hidden = false;
            } else {
                idealForEl.hidden = true;
            }
        }

        // Populate capability list
        if (svcModalList) {
            svcModalList.innerHTML = service.servicesIncluded
                .map(item => `<li>${item}</li>`)
                .join('');
        }

        // CTA also closes modal on click (so page scrolls to #contact cleanly)
        const cta = document.getElementById('serviceModalCta');
        if (cta) {
            cta.onclick = () => closeServiceModal();
        }

        serviceModal.classList.add('is-open');
        serviceModal.setAttribute('aria-hidden', 'false');
        openModal();
    }

    function closeServiceModal() {
        if (!serviceModal) return;
        serviceModal.classList.remove('is-open');
        serviceModal.setAttribute('aria-hidden', 'true');
        closeModal();
    }

    // 5. Setup Events (delegated — safe to call after render)
    function setupServiceEvents(data) {
        const grid = document.getElementById('servicesGrid');
        if (!grid) return;

        // Build lookup map for O(1) access
        const serviceMap = Object.fromEntries(data.map(s => [s.id, s]));

        grid.addEventListener('click', (e) => {
            const card = e.target.closest('.service-card[data-service-id]');
            if (!card) return;
            const service = serviceMap[card.getAttribute('data-service-id')];
            if (service) openServiceModal(service);
        });

        // Click-outside closes modal
        if (serviceModal) {
            serviceModal.addEventListener('click', (e) => {
                if (e.target === serviceModal) closeServiceModal();
            });
        }
    }

    // 6. Initialize
    async function initServices() {
        const rawData = await fetchServices();
        if (rawData.length > 0) {
            const services = prepareServices(rawData);
            renderServices(services);
            setupServiceEvents(services);
        }
    }

    initServices();

    // ==========================================
    // TESTIMONIALS DATA ARCHITECTURE
    // ==========================================

    // 1. Fetch
    async function fetchTestimonials() {
        if (window.location.protocol === 'file:') {
            console.warn('⚠️ DEVELOPER WARNING: Testimonials are blocked from rendering because you opened this site via the file:// protocol. Browsers block local file fetching (CORS). Please run a local HTTP server (e.g., VS Code Live Server, python -m http.server, or a PHP environment) to view the testimonials.');
            return [];
        }

        try {
            const response = await fetch('api/testimonials.php');
            if (!response.ok) throw new Error('Failed to fetch testimonials');
            const data = await response.json();
            console.log('--- CAROUSEL DEBUG: fetchTestimonials completed successfully ---');
            return data;
        } catch (error) {
            console.error('Error loading testimonials:', error);
            return []; // Fail silently
        }
    }

    // 2. Prepare (Filtering, Sorting)
    function prepareTestimonials(data, filterFeatured = false) {
        let prepared = [...data];

        if (filterFeatured) {
            prepared = prepared.filter(t => t.featured);
        }

        // Sort by priority
        prepared.sort((a, b) => a.priority - b.priority);
        return prepared;
    }

    // 3. Render Grid (Agnostic to business logic)
    function renderTestimonials(data) {
        const track = document.getElementById('testimonialsTrack');
        if (!track) return;
        if (data.length === 0) return;

        track.innerHTML = data.map(t => `
            <div class="carousel-slide">
                <article class="testimonial-card">
                    <div class="testimonial-category">${t.category || 'CLIENT SUCCESS'}</div>
                    <div class="testimonial-icon" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--color-accent)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="opacity: 1; margin-bottom: 8px;"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1.5.5 1.5 1.5L5 21h-2z" fill="var(--color-accent)" opacity="0.6"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.5c0 2.25-.5 4-1.5 4H15v4z" fill="var(--color-accent)" opacity="0.6"/></svg>
                    </div>
                    <div class="testimonial-quote-preview">
                        <blockquote class="testimonial-quote">"${t.quote}"</blockquote>
                    </div>
                    <button class="read-more-link" data-author="${t.author}" data-title="${t.title}" data-company="${t.company || t.title}" data-quote="${t.quote.replace(/"/g, '&quot;')}">View Story &rarr;</button>
                    <hr class="testimonial-divider">
                    <div class="testimonial-author">
                        <cite class="author-name">${t.author}</cite>
                        <span class="author-title">${t.company || t.title}</span>
                    </div>
                </article>
            </div>
        `).join('');

        console.log('--- CAROUSEL DEBUG: renderTestimonials completed ---');
    }

    // Scrollbar compensation: scrollbar-gutter: stable in CSS permanently reserves
    // the scrollbar track space, so locking overflow never causes a layout shift.
    function openModal() {
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        document.body.style.overflow = '';
    }

    // 4. Setup Events
    function setupTestimonialEvents() {
        const singleModal = document.getElementById('singleTestimonialModal');
        const sQuote = document.getElementById('singleModalQuote');
        const sAuthor = document.getElementById('singleModalAuthor');
        const sTitle = document.getElementById('singleModalTitle');

        if (singleModal) {
            document.querySelectorAll('.read-more-link').forEach(btn => {
                btn.addEventListener('click', () => {
                    if (sQuote) sQuote.textContent = '"' + btn.getAttribute('data-quote') + '"';
                    if (sAuthor) sAuthor.textContent = btn.getAttribute('data-author');
                    if (sTitle) sTitle.textContent = btn.getAttribute('data-title');

                    singleModal.classList.add('is-open');
                    singleModal.setAttribute('aria-hidden', 'false');
                    openModal();
                });
            });
        }
    }

    // 5. Render Accordion
    function renderAccordion(allTestimonials) {
        const allModal = document.getElementById('allTestimonialsModal');
        const accordionContainer = document.getElementById('testimonialsAccordion');
        const viewAllBtn = document.getElementById('viewAllTestimonialsBtn');

        if (viewAllBtn && allModal && accordionContainer) {
            viewAllBtn.addEventListener('click', () => {
                if (accordionContainer.children.length === 0) {
                    const sortedData = prepareTestimonials(allTestimonials, false);
                    accordionContainer.innerHTML = sortedData.map((t, index) => `
                        <div class="accordion-item ${index === 0 ? 'is-active' : ''}">
                            <button class="accordion-header" aria-expanded="${index === 0 ? 'true' : 'false'}">
                                <div class="accordion-header-text">
                                    <span class="accordion-author">${t.author}</span>
                                    <span class="accordion-company">${t.company || t.title}</span>
                                </div>
                                <span class="accordion-chevron">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                                </span>
                            </button>
                            <div class="accordion-body" style="${index === 0 ? 'max-height: none; padding: 0 24px 20px; overflow: visible;' : 'max-height: 0; padding: 0 24px; overflow: hidden;'}">
                                <p class="accordion-quote">"${t.quote}"</p>
                            </div>
                        </div>
                    `).join('');

                    accordionContainer.querySelectorAll('.accordion-header').forEach(header => {
                        header.addEventListener('click', function () {
                            const currentItem = this.parentElement;
                            const isActive = currentItem.classList.contains('is-active');

                            accordionContainer.querySelectorAll('.accordion-item').forEach(item => {
                                item.classList.remove('is-active');
                                const body = item.querySelector('.accordion-body');
                                body.style.maxHeight = '0';
                                body.style.padding = '0 24px';
                                body.style.overflow = 'hidden';
                                item.querySelector('.accordion-header').setAttribute('aria-expanded', 'false');
                            });

                            if (!isActive) {
                                currentItem.classList.add('is-active');
                                const body = currentItem.querySelector('.accordion-body');
                                // Set padding first so scrollHeight includes it
                                body.style.padding = '0 24px 20px';
                                body.style.overflow = 'hidden';
                                // Use rAF to let browser compute layout with new padding
                                requestAnimationFrame(() => {
                                    body.style.maxHeight = body.scrollHeight + 'px';
                                });
                                this.setAttribute('aria-expanded', 'true');
                            }
                        });
                    });
                }
                allModal.classList.add('is-open');
                allModal.setAttribute('aria-hidden', 'false');
                openModal();
            });
        }
    }

    // Modal Close Logic
    document.querySelectorAll('.modal-close, .modal-overlay').forEach(el => {
        el.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-close') || e.target.classList.contains('modal-overlay')) {
                document.querySelectorAll('.modal-overlay').forEach(m => {
                    m.classList.remove('is-open');
                    m.setAttribute('aria-hidden', 'true');
                });
                closeModal();
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.is-open').forEach(m => {
                m.classList.remove('is-open');
                m.setAttribute('aria-hidden', 'true');
            });
            closeModal();
        }
    });

    // ==========================================
    // CAROUSEL INITIALIZATION
    // ==========================================
    let carouselInitCount = 0;

    function initCarousel(dataCount) {
        carouselInitCount++;
        console.log(`\n--- CAROUSEL DEBUG: initCarousel start (Init Count: ${carouselInitCount}) ---`);
        console.log('Total Testimonials passed into carousel (dataCount):', dataCount);

        const carousel = document.getElementById('testimonialsCarousel');
        const track = document.getElementById('testimonialsTrack');
        const carouselNav = document.getElementById('carouselNav');
        const prevBtn = document.querySelector('.carousel-prev');
        const nextBtn = document.querySelector('.carousel-next');

        if (!carousel || !track || dataCount === 0) {
            console.log('--- CAROUSEL DEBUG: Aborting due to missing elements or no data ---');
            return;
        }

        function getItemsPerView() {
            if (window.innerWidth < 768) return 1;
            if (window.innerWidth < 1200) return 2;
            return 3;
        }

        let itemsPerView = getItemsPerView();
        console.log('Visible card count (itemsPerView):', itemsPerView);

        if (dataCount <= 1) {
            console.log('--- CAROUSEL DEBUG: Aborting, only 1 slide exists ---');
            return;
        }

        // Activate CSS features
        console.log('--- CAROUSEL DEBUG: Carousel activation (adding .is-initialized) ---');
        carousel.classList.add('is-initialized');
        if (carouselNav) carouselNav.style.display = 'flex'; // Reveal nav only when initialized

        let currentIndex = itemsPerView; // Start at first real item
        let autoPlayTimer;
        let isTransitioning = false;

        // Clean up previous clones if re-initializing
        const existingClones = track.querySelectorAll('.clone');
        existingClones.forEach(c => c.remove());

        // 1. Clone nodes for infinite loop
        const slides = Array.from(track.children);
        console.log(`Generating ${itemsPerView * 2} clones (${itemsPerView} prepended, ${itemsPerView} appended)...`);

        // Append clones to end (clone first N)
        for (let i = 0; i < itemsPerView; i++) {
            const clone = slides[i].cloneNode(true);
            clone.classList.add('clone');
            clone.setAttribute('aria-hidden', 'true');
            track.appendChild(clone);
        }
        // Prepend clones to start (clone last N)
        for (let i = dataCount - 1; i >= dataCount - itemsPerView; i--) {
            // Need to handle cases where dataCount < itemsPerView gracefully, though we aborted if <= 1.
            // If dataCount = 2, itemsPerView = 3, we wrap around.
            // A more robust way to clone:
            const realIndex = (i % dataCount + dataCount) % dataCount;
            const clone = slides[realIndex].cloneNode(true);
            clone.classList.add('clone');
            clone.setAttribute('aria-hidden', 'true');
            track.insertBefore(clone, track.firstChild);
        }

        // We must re-bind events to clones
        setupTestimonialEvents();


        function updateCarousel(instant = false) {
            const cardWidth = 100 / itemsPerView;

            if (instant) {
                track.style.transition = 'none';
                isTransitioning = false;
            } else {
                track.style.transition = 'transform 1000ms cubic-bezier(0.22, 1, 0.36, 1)';
            }

            const translateXValue = -(currentIndex * cardWidth);
            track.style.transform = `translateX(${translateXValue}%)`;

            // Update center card focus + premium indicator
            updateCenterFocus(instant);
        }

        // Center card visual hierarchy + premium indicator
        function updateCenterFocus(instant = false) {
            const allSlides = track.querySelectorAll('.carousel-slide');
            allSlides.forEach(slide => slide.classList.remove('is-center', 'is-side'));

            if (itemsPerView === 3) {
                const centerDomIndex = currentIndex + 1;
                allSlides.forEach((slide, i) => {
                    if (i === centerDomIndex) {
                        slide.classList.add('is-center');
                    } else if (i === currentIndex || i === currentIndex + 2) {
                        slide.classList.add('is-side');
                    }
                });
            }

            // Update premium indicator — map currentIndex to real 0-based testimonial index
            let realIndex = currentIndex - itemsPerView;
            // Clamp into [0, dataCount) to handle clone positions
            realIndex = ((realIndex % dataCount) + dataCount) % dataCount;
            updateIndicator(realIndex, instant);
        }

        // Premium indicator generation
        const pill = document.getElementById('carouselIndicatorPill');
        if (pill && dataCount > 0) {
            const pillWidth = 100 / dataCount;
            pill.style.width = `${pillWidth}%`;
        }

        function updateIndicator(activeIndex, instant = false) {
            if (!pill) return;
            if (instant) {
                pill.style.transition = 'none';
            } else {
                pill.style.transition = 'transform 1000ms cubic-bezier(0.22, 1, 0.36, 1)';
            }
            const translateX = activeIndex * 100;
            pill.style.transform = `translateX(${translateX}%)`;
        }

        // 4. Infinite Loop Transition End
        track.addEventListener('transitionend', (e) => {
            // Only respond to the track's own transform transition, not child transitions
            if (e.target !== track) return;

            isTransitioning = false;

            // The real slides occupy indices [itemsPerView … itemsPerView + dataCount - 1]
            // If we slid into appended clones, teleport back to the matching real slide.
            if (currentIndex >= itemsPerView + dataCount) {
                currentIndex = currentIndex - dataCount;
                updateCarousel(true);
                // Force synchronous layout (reflow) so the instant jump commits visually
                // before any queued clicks re-enable the transition.
                track.offsetHeight;
            }
            // If we slid into prepended clones, teleport forward to the matching real slide.
            else if (currentIndex < itemsPerView) {
                currentIndex = currentIndex + dataCount;
                updateCarousel(true);
                track.offsetHeight;
            }

            // Flush queued click — execute the one pending direction if any
            if (pendingSlide === 'next') {
                requestAnimationFrame(() => slideNext());
            } else if (pendingSlide === 'prev') {
                requestAnimationFrame(() => slidePrev());
            }
        });

        // Set initial position instantly
        updateCarousel(true);

        // Click queue: captures direction clicked during a transition,
        // executes it the moment the current slide settles.
        let pendingSlide = null; // 'next' | 'prev' | null

        function slideNext() {
            if (isTransitioning) { pendingSlide = 'next'; return; }
            isTransitioning = true;
            pendingSlide = null;
            currentIndex++;
            updateCarousel();
        }

        function slidePrev() {
            if (isTransitioning) { pendingSlide = 'prev'; return; }
            isTransitioning = true;
            pendingSlide = null;
            currentIndex--;
            updateCarousel();
        }

        // 5. Controls
        if (nextBtn) nextBtn.addEventListener('click', () => { slideNext(); resetAutoPlay(); });
        if (prevBtn) prevBtn.addEventListener('click', () => { slidePrev(); resetAutoPlay(); });

        // 6. Auto-Rotation
        function startAutoPlay() {
            stopAutoPlay();
            autoPlayTimer = setInterval(() => {
                // Don't auto play if modal is open
                if (document.querySelector('.modal-overlay.is-open')) return;
                slideNext();
            }, 3000); // Testing interval
        }

        function stopAutoPlay() {
            if (autoPlayTimer) clearInterval(autoPlayTimer);
        }

        function resetAutoPlay() {
            startAutoPlay();
        }

        // Center-card-only hover pause (users read the active card, not side cards)
        const centerHoverTarget = carousel; // pause on any carousel hover for now; center-only is below
        carousel.addEventListener('mouseenter', (e) => {
            // Only pause if hovering over the center card
            const centerSlide = track.querySelector('.carousel-slide.is-center');
            if (centerSlide && (centerSlide.contains(e.target) || itemsPerView === 1)) {
                stopAutoPlay();
            }
        });
        carousel.addEventListener('mousemove', (e) => {
            const centerSlide = track.querySelector('.carousel-slide.is-center');
            if (centerSlide && centerSlide.contains(e.target)) {
                stopAutoPlay();
            } else if (itemsPerView !== 1) {
                // Hovering side card — resume if paused
                startAutoPlay();
            }
        });
        carousel.addEventListener('mouseleave', () => {
            if (!document.querySelector('.modal-overlay.is-open')) startAutoPlay();
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                stopAutoPlay();
            } else {
                startAutoPlay();
            }
        });

        startAutoPlay();

        // 7. Resize Handling
        window.addEventListener('resize', () => {
            const newItemsPerView = getItemsPerView();
            if (newItemsPerView !== itemsPerView) {
                // We could tear down and rebuild clones here, but a simpler
                // bulletproof fallback is just to refresh the page layout
                // or safely adjust itemsPerView if track structure allows.
                // To keep it perfectly clean, we just update the width logic.
                itemsPerView = newItemsPerView;
                updateCarousel(true);
            } else {
                updateCarousel(true); // just snap into exact place
            }
        });
    }

    // Initialize System
    async function initTestimonials() {
        const rawData = await fetchTestimonials();
        console.log('Total testimonials loaded from JSON:', rawData.length);

        if (rawData.length > 0) {
            // The user requested ALL testimonials in the carousel, not just featured
            const allData = prepareTestimonials(rawData, false);
            console.log('Total testimonials prepared for carousel:', allData.length);

            // Fallback guarantees: If JS completely fails before this, the CSS fallback grid is shown.
            try {
                renderTestimonials(allData);
                setupTestimonialEvents();
                renderAccordion(rawData); // using rawData for the view-all list just in case

                // Initialize the premium carousel enhancement
                initCarousel(allData.length);
            } catch (error) {
                console.error("Testimonials rendering/carousel initialization failed, defaulting to static grid.", error);
            }
        }
    }

    // ==========================================
    // SCROLL REVEAL ANIMATIONS
    // ==========================================
    const revealElements = document.querySelectorAll('.reveal-on-scroll');

    if (revealElements.length > 0) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            root: null,
            rootMargin: '0px 0px -10% 0px',
            threshold: 0.1
        });

        revealElements.forEach(el => revealObserver.observe(el));
    }

    // Counter Animation Logic
    function initCounters() {
        const counters = document.querySelectorAll('.counter');
        if (!counters.length) return;

        const animationDuration = 2000; // 2 seconds

        const animateCounter = (counter) => {
            const target = +counter.getAttribute('data-target');
            const prefix = counter.getAttribute('data-prefix') || '';
            const suffix = counter.getAttribute('data-suffix') || '';

            // Validate target
            if (isNaN(target)) return;

            let startTime = null;

            const updateCounter = (currentTime) => {
                if (!startTime) startTime = currentTime;
                const elapsedTime = currentTime - startTime;
                const progress = Math.min(elapsedTime / animationDuration, 1);

                // Ease out quad for premium feel
                const easeOut = progress * (2 - progress);
                const currentValue = Math.floor(easeOut * target);

                counter.innerText = prefix + currentValue + suffix;

                if (progress < 1) {
                    requestAnimationFrame(updateCounter);
                } else {
                    counter.innerText = prefix + target + suffix;
                }
            };

            requestAnimationFrame(updateCounter);
        };

        const observerOptions = {
            root: null,
            rootMargin: '0px',
            threshold: 0.1
        };

        const counterObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        counters.forEach(counter => counterObserver.observe(counter));
    }

    // ==========================================
    // NAVBAR ACTIVE STATE
    // ==========================================
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.nav-link');

    if (sections.length > 0 && navLinks.length > 0) {
        let isProgrammaticScroll = false;
        let scrollTimeout;

        // 1. Click Interception
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                isProgrammaticScroll = true;

                // Immediately update visual state
                navLinks.forEach(nav => nav.classList.remove('is-active'));
                link.classList.add('is-active');

                // Close mobile nav if open
                const navMenu = document.querySelector('.main-nav');
                const navToggle = document.querySelector('.mobile-menu-toggle');
                const navCta = document.querySelector('.nav-cta');

                if (navMenu && navToggle && navMenu.classList.contains('is-active')) {
                    navMenu.classList.remove('is-active');
                    navToggle.classList.remove('is-active');
                    navToggle.setAttribute('aria-expanded', 'false');
                    if (navCta) navCta.classList.remove('is-active');
                }
            });
        });

        // 2. Scroll-Completion Debounce
        window.addEventListener('scroll', () => {
            if (!isProgrammaticScroll) return;

            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(() => {
                isProgrammaticScroll = false;
            }, 100);
        }, { passive: true });

        // 3. Manual Interruption Handler
        const cancelProgrammaticScroll = () => {
            if (isProgrammaticScroll) {
                isProgrammaticScroll = false;
                clearTimeout(scrollTimeout);
            }
        };

        // Listen for user-initiated events that indicate manual scrolling
        ['wheel', 'touchstart', 'touchmove', 'keydown'].forEach(evt => {
            window.addEventListener(evt, (e) => {
                // If it's a keydown, only cancel if it's a scrolling key
                if (evt === 'keydown') {
                    const scrollKeys = ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '];
                    if (!scrollKeys.includes(e.key)) return;
                }
                cancelProgrammaticScroll();
            }, { passive: true });
        });

        // 4. Observer with Guard Clause
        const navObserver = new IntersectionObserver((entries) => {
            if (isProgrammaticScroll) return; // Guard clause

            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    navLinks.forEach(link => {
                        link.classList.remove('is-active');
                        if (link.getAttribute('href') === `#${entry.target.id}`) {
                            link.classList.add('is-active');
                        }
                    });
                }
            });
        }, {
            rootMargin: '-40% 0px -60% 0px'
        });

        sections.forEach(section => {
            navObserver.observe(section);
        });
    }

    // Metrics Initialization
    async function fetchMetricsAndUpdate() {
        try {
            const response = await fetch('api/metrics.php');
            if (response.ok) {
                const result = await response.json();
                if (result.success && result.data) {
                    const d = result.data;
                    
                    // Update Hero Counters
                    if(document.getElementById('metric-uspto')) document.getElementById('metric-uspto').setAttribute('data-target', d.uspto);
                    if(document.getElementById('metric-india-pto')) document.getElementById('metric-india-pto').setAttribute('data-target', d.india_pto);
                    
                    // Update Static Texts in Why Section
                    if(document.getElementById('metric-uspto-text')) document.getElementById('metric-uspto-text').textContent = d.uspto;
                    if(document.getElementById('metric-india-pto-text')) document.getElementById('metric-india-pto-text').textContent = d.india_pto;
                    
                    // Update Impact Counters & Texts
                    if(document.getElementById('metric-patents')) document.getElementById('metric-patents').setAttribute('data-target', d.patents);
                    if(document.getElementById('metric-projects')) document.getElementById('metric-projects').setAttribute('data-target', d.projects);
                    if(document.getElementById('metric-universities')) document.getElementById('metric-universities').setAttribute('data-target', d.universities);
                    if(document.getElementById('metric-startup-year')) document.getElementById('metric-startup-year').textContent = d.startup_year;
                }
            }
        } catch (e) {
            console.error('Failed to fetch metrics', e);
        }
        
        // Initialize animation after data is injected
        initCounters();
    }

    // Partnerships Initialization
    async function fetchPartnerships() {
        if (window.location.protocol === 'file:') {
            console.warn('⚠️ Partnerships blocked: running via file:// protocol.');
            return;
        }
        
        try {
            const response = await fetch('api/partnerships.php');
            if (response.ok) {
                const result = await response.json();
                if (result.success && result.data && result.data.length > 0) {
                    const track = document.getElementById('partnerships-track');
                    if (!track) return;
                    
                    let itemsHtml = '';
                    result.data.forEach(p => {
                        const name = p.name.replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
                        const logoUrl = p.logo_url.replace(/"/g, "&quot;");
                        
                        itemsHtml += `
                        <div class="trusted-logo">
                            <img src="${logoUrl}" alt="${name}">
                            <span class="trusted-tooltip">${name}</span>
                        </div>`;
                    });
                    
                    track.innerHTML = `
                        <!-- Original Set -->
                        <div class="trusted-marquee-group">
                            ${itemsHtml}
                        </div>
                        <!-- Duplicate Set for infinite seamless scrolling -->
                        <div class="trusted-marquee-group" aria-hidden="true">
                            ${itemsHtml}
                        </div>
                    `;
                }
            }
        } catch (e) {
            console.error('Failed to fetch partnerships', e);
        }
    }

    // Kickoff
    initTestimonials();
    fetchMetricsAndUpdate();
    fetchPartnerships();
});

