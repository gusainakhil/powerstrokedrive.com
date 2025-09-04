/*
* PowerStroke Drive - Main JavaScript
* For: Used Engines & Transmissions Website
* Author: GitHub Copilot
* Date: August 2025
*/

document.addEventListener('DOMContentLoaded', function() {
    // ---------- CALL BUTTON POPUP ----------
    // Create call popup elements
    function createCallPopup() {
        console.log("Creating call popup"); // Debug log
        const popupContainer = document.createElement('div');
        popupContainer.className = 'call-popup';
        popupContainer.innerHTML = `
            <div class="call-popup-content">
                <div class="call-popup-header">
                    <h3>Need Help? Call Us Now!</h3>
                    <button class="call-popup-close">&times;</button>
                </div>
                <div class="call-popup-body">
                    <p>Speak with our engine experts for immediate assistance</p>
                    <a href="tel:7830773698" class="btn call-btn">
                        <i class="fas fa-phone"></i> (783) 077-3698
                    </a>
                </div>
            </div>
        `;
        
        document.body.appendChild(popupContainer);
        console.log("Popup appended to body"); // Debug log
        
        // Add event listener to close button
        const closeButton = popupContainer.querySelector('.call-popup-close');
        closeButton.addEventListener('click', function() {
            popupContainer.classList.remove('active');
            // Set cookie to remember user closed the popup
            setCookie('callPopupClosed', 'true', 1); // 1 day expiration
            console.log("Popup closed"); // Debug log
        });
        
        return popupContainer;
    }
    
    // Helper function to set cookies
    function setCookie(name, value, days) {
        let expires = '';
        if (days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = '; expires=' + date.toUTCString();
        }
        document.cookie = name + '=' + (value || '') + expires + '; path=/';
    }
    
    // Helper function to get cookies
    function getCookie(name) {
        const nameEQ = name + '=';
        const ca = document.cookie.split(';');
        for (let i = 0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) === ' ') c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
        }
        return null;
    }
    
    // Show popup immediately if not previously closed
    console.log("Checking if popup should be shown");
    try {
        if (getCookie('callPopupClosed') !== 'true') {
            console.log("Cookie check passed, creating popup");
            const callPopup = createCallPopup();
            // Small timeout to ensure DOM is ready
            setTimeout(() => {
                console.log("Adding active class to popup");
                callPopup.classList.add('active');
            }, 100);
        } else {
            console.log("Popup was previously closed");
        }
    } catch (error) {
        console.error("Error showing popup:", error);
    }

    // ---------- MOBILE NAVIGATION TOGGLE ----------
    const mobileToggle = document.querySelector('.mobile-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            navMenu.classList.toggle('show');
        });
    }

    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        if (!event.target.closest('.nav-container')) {
            if (navMenu.classList.contains('show')) {
                navMenu.classList.remove('show');
            }
        }
    });

    // ---------- SMOOTH SCROLLING ----------
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Close mobile menu if open
                if (navMenu.classList.contains('show')) {
                    navMenu.classList.remove('show');
                }
            }
        });
    });

    // ---------- FORM VALIDATION ----------
    /*
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            let isValid = true;
            
            // Required fields validation
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    showError(field, 'This field is required');
                } else {
                    clearError(field);
                }
            });
            
            // Email validation
            const emailFields = form.querySelectorAll('input[type="email"]');
            emailFields.forEach(field => {
                if (field.value.trim() && !isValidEmail(field.value)) {
                    isValid = false;
                    showError(field, 'Please enter a valid email address');
                }
            });
            
            // Phone validation
            const phoneFields = form.querySelectorAll('input[name="phone"]');
            phoneFields.forEach(field => {
                if (field.value.trim() && !isValidPhone(field.value)) {
                    isValid = false;
                    showError(field, 'Please enter a valid phone number');
                }
            });
            
            if (!isValid) {
                event.preventDefault();
            } else {
                // Here you would typically send the form data via AJAX
                // For now, we're just preventing the default behavior and showing a success message
                event.preventDefault();
                form.innerHTML = '<div class="form-success"><i class="fas fa-check-circle"></i><h3>Thank you!</h3><p>Your message has been sent successfully. We will get back to you shortly.</p></div>';
                
                // In a real implementation, you would send the form data to a server
                // sendFormData(form);
            }
        });
    });
    */
    
    function showError(field, message) {
        // Clear any existing error
        clearError(field);
        
        // Add error class to field
        field.classList.add('error-input');
        
        // Create and append error message
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.textContent = message;
        
        const parent = field.parentElement;
        parent.appendChild(errorDiv);
    }
    
    function clearError(field) {
        // Remove error class
        field.classList.remove('error-input');
        
        // Remove error message if exists
        const parent = field.parentElement;
        const errorDiv = parent.querySelector('.error-message');
        if (errorDiv) {
            parent.removeChild(errorDiv);
        }
    }
    
    function isValidEmail(email) {
        const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
        return re.test(String(email).toLowerCase());
    }
    
    function isValidPhone(phone) {
        const re = /^[\+]?[(]?[0-9]{3}[)]?[-\s\.]?[0-9]{3}[-\s\.]?[0-9]{4,6}$/;
        return re.test(String(phone));
    }

    // ---------- FILTER FUNCTIONALITY ----------
    const filterSelects = document.querySelectorAll('.filter-select');
    const partItems = document.querySelectorAll('.part-card');
    
    filterSelects.forEach(select => {
        select.addEventListener('change', applyFilters);
    });
    
    function applyFilters() {
        let make = document.querySelector('#filter-make')?.value || 'all';
        let model = document.querySelector('#filter-model')?.value || 'all';
        let year = document.querySelector('#filter-year')?.value || 'all';
        
        partItems.forEach(item => {
            let itemMake = item.dataset.make;
            let itemModel = item.dataset.model;
            let itemYear = item.dataset.year;
            
            let makeMatch = make === 'all' || itemMake === make;
            let modelMatch = model === 'all' || itemModel === model;
            let yearMatch = year === 'all' || itemYear === year;
            
            if (makeMatch && modelMatch && yearMatch) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }

    // ---------- TESTIMONIALS CAROUSEL ----------
    const testimonialItems = document.querySelectorAll('.testimonial-item');
    let currentTestimonial = 0;
    
    // Only initialize if there are testimonials on the page
    if (testimonialItems.length > 1) {
        // Hide all except the first
        for (let i = 1; i < testimonialItems.length; i++) {
            testimonialItems[i].style.display = 'none';
        }
        
        // Auto rotate every 5 seconds
        setInterval(() => {
            testimonialItems[currentTestimonial].style.display = 'none';
            currentTestimonial = (currentTestimonial + 1) % testimonialItems.length;
            testimonialItems[currentTestimonial].style.display = 'block';
        }, 5000);
    }

    // ---------- ANIMATIONS ----------
    // Animate elements when they come into view
    const animateElements = document.querySelectorAll('.animate-on-scroll');
    
    function checkIfInView() {
        animateElements.forEach(element => {
            const elementTop = element.getBoundingClientRect().top;
            const elementVisible = 150;
            
            if (elementTop < window.innerHeight - elementVisible) {
                element.classList.add('visible');
            }
        });
    }
    
    // Initial check
    checkIfInView();
    
    // Check on scroll
    window.addEventListener('scroll', checkIfInView);
    
    // ---------- LAZY LOADING IMAGES ----------
    if ('IntersectionObserver' in window) {
        const lazyImages = document.querySelectorAll('.lazy-img');
        
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy-img');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        lazyImages.forEach(img => {
            imageObserver.observe(img);
        });
    }
});
