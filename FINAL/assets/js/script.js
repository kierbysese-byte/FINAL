// Bookease - Executive Glassflow Design System JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize the application
    initializeApp();
    
    // Initialize mobile menu
    initializeMobileMenu();
});

function initializeApp() {
    // Initialize form validations
    initializeFormValidations();
    
    // Initialize date pickers
    initializeDatePickers();
    
    // Initialize time slot selection
    initializeTimeSlots();
    
    // Initialize modals
    initializeModals();
}

function initializeMobileMenu() {
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (mobileMenuToggle && navMenu) {
        mobileMenuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            mobileMenuToggle.setAttribute('aria-expanded', 
                navMenu.classList.contains('active'));
        });

        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!navMenu.contains(e.target) && 
                !mobileMenuToggle.contains(e.target) && 
                navMenu.classList.contains('active')) {
                navMenu.classList.remove('active');
                mobileMenuToggle.setAttribute('aria-expanded', 'false');
            }
        });
        
        // Handle escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && navMenu.classList.contains('active')) {
                navMenu.classList.remove('active');
                mobileMenuToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
    
    // Initialize alerts
    initializeAlerts();
}

// Form validation
function initializeFormValidations() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
        
        // Add service selection handler
        const serviceSelect = form.querySelector('#service_id');
        const dateInput = form.querySelector('#appointment_date');
        
        if (serviceSelect && dateInput) {
            serviceSelect.addEventListener('change', function() {
                if (dateInput.value) {
                    loadAvailableTimeSlots(dateInput.value);
                }
            });
            
            // Set minimum date to today
            const today = new Date().toISOString().split('T')[0];
            dateInput.min = today;
        }
    });
}

function validateForm(form) {
    let isValid = true;
    const requiredFields = form.querySelectorAll('[required]');
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required');
            isValid = false;
        } else {
            clearFieldError(field);
        }
        
        // Email validation
        if (field.type === 'email' && field.value) {
            if (!isValidEmail(field.value)) {
                showFieldError(field, 'Please enter a valid email address');
                isValid = false;
            }
        }
        
        // Phone validation
        if (field.type === 'tel' && field.value) {
            if (!isValidPhone(field.value)) {
                showFieldError(field, 'Please enter a valid phone number');
                isValid = false;
            }
        }
    });
    
    return isValid;
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function isValidPhone(phone) {
    const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
    return phoneRegex.test(phone.replace(/\s/g, ''));
}

function showFieldError(field, message) {
    clearFieldError(field);
    
    field.classList.add('error');
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.textContent = message;
    errorDiv.style.color = '#dc3545';
    errorDiv.style.fontSize = '0.875rem';
    errorDiv.style.marginTop = '0.25rem';
    
    field.parentNode.appendChild(errorDiv);
}

function clearFieldError(field) {
    field.classList.remove('error');
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
}

// Date picker functionality
function initializeDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    
    dateInputs.forEach(input => {
        // Set minimum date to today
        const today = new Date().toISOString().split('T')[0];
        input.setAttribute('min', today);
        
        // Set maximum date to 3 months from now
        const maxDate = new Date();
        maxDate.setMonth(maxDate.getMonth() + 3);
        input.setAttribute('max', maxDate.toISOString().split('T')[0]);
        
        // Add change event listener
        input.addEventListener('change', function() {
            if (this.value) {
                loadAvailableTimeSlots(this.value);
            }
        });
    });
}

// Time slot functionality
function initializeTimeSlots() {
    const dateInput = document.querySelector('input[type="date"]');
    const timeSelect = document.getElementById('time_slot');
    const availabilityMessage = document.getElementById('availability-message');
    const form = document.querySelector('form[data-validate]');
    
    if (dateInput && timeSelect && form) {
        // Set minimum date to today
        const today = new Date().toISOString().split('T')[0];
        dateInput.min = today;

        // Add event listeners for both date and time slot changes
        [dateInput, timeSelect].forEach(input => {
            input.addEventListener('change', function() {
                validateDateTime();
            });
        });

        // Add form submission handler
        form.addEventListener('submit', function(e) {
            if (!validateDateTime()) {
                e.preventDefault();
                showAvailabilityMessage('Please select both a date and a time slot to continue.', 'warning');
                return false;
            }
            
            // Check if selected date and time are in the future
            const selectedDateTime = new Date(dateInput.value + 'T' + timeSelect.value);
            const now = new Date();
            
            if (selectedDateTime <= now) {
                e.preventDefault();
                showAvailabilityMessage('Please select a future date and time.', 'error');
                return false;
            }
        });
    }
}

function validateDateTime() {
    const dateInput = document.querySelector('input[type="date"]');
    const timeSelect = document.getElementById('time_slot');
    const serviceSelect = document.getElementById('service_id');
    
    if (!dateInput || !timeSelect || !serviceSelect) return false;
    
    const date = dateInput.value;
    const time = timeSelect.value;
    const service = serviceSelect.value;
    
    if (!service) {
        showAvailabilityMessage('Please select a service first.', 'warning');
        return false;
    }
    
    if (!date || !time) {
        showAvailabilityMessage('Please select both a date and a time slot to continue.', 'warning');
        return false;
    }
    
    // Validate that the selected date and time are in the future
    const selectedDateTime = new Date(date + 'T' + time);
    const now = new Date();
    
    if (selectedDateTime <= now) {
        showAvailabilityMessage('Please select a future date and time.', 'error');
        return false;
    }
    
    // Clear any warning messages if both fields are filled
    hideAvailabilityMessage();
    return true;
}

function showAvailabilityMessage(message, type) {
    const messageDiv = document.getElementById('availability-message');
    if (messageDiv) {
        messageDiv.textContent = message;
        messageDiv.className = `availability-message ${type}`;
        messageDiv.style.display = 'block';
    }
}

function hideAvailabilityMessage() {
    const messageDiv = document.getElementById('availability-message');
    if (messageDiv) {
        messageDiv.style.display = 'none';
    }
}

function loadAvailableTimeSlots(date) {
    const serviceId = document.getElementById('service_id')?.value;
    const timeSlotContainer = document.getElementById('time-slots');
    
    if (!timeSlotContainer) {
        console.error('Time slot container not found');
        return;
    }
    
    if (!date) {
        timeSlotContainer.innerHTML = '<p class="text-info">Please select a date to see available time slots.</p>';
        return;
    }
    
    // Show loading state
    timeSlotContainer.innerHTML = '<div class="loading-spinner">Loading available time slots...</div>';
    
    // Show loading state
    timeSlotContainer.innerHTML = '<div class="loading"></div> Loading available time slots...';
    
    // Log request parameters
    console.log('Fetching time slots for:', { date, serviceId });
    
    // Make AJAX request to get available time slots
    fetch(`api/get-time-slots.php?date=${date}&service_id=${serviceId || ''}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Time slots response:', data);
            if (data.success) {
                // If no slots are available, trigger a refresh to get new slots
                if (!data.slots || data.slots.length === 0) {
                    console.log('No slots found, retrying...');
                    setTimeout(() => loadAvailableTimeSlots(date), 1000);
                    return;
                }
                displayTimeSlots(data.slots, data.hasAlternatives ? data.alternativeDates : null);
            } else {
                timeSlotContainer.innerHTML = `<p class="text-danger">${data.message || 'No available time slots for this date.'}</p>`;
                // Add a retry button
                timeSlotContainer.innerHTML += `
                    <button class="btn btn-primary mt-3" onclick="loadAvailableTimeSlots('${date}')">
                        Refresh Time Slots
                    </button>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading time slots:', error);
            timeSlotContainer.innerHTML = '<p class="text-danger">Error loading time slots. Please try again.</p>';
        });
}

function formatDate(dateString) {
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString(undefined, options);
}

function formatTime12Hour(time24) {
    const [hours, minutes] = time24.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const hour12 = hour % 12 || 12;
    return `${hour12}:${minutes} ${ampm}`;
}

function displayTimeSlots(slots, alternativeDates = null) {
    const timeSlotContainer = document.getElementById('time-slots');
    
    // Check if there are any available slots
    const hasAvailableSlots = slots.some(slot => slot.available);
    
    if (!hasAvailableSlots && alternativeDates && alternativeDates.length > 0) {
        let html = `
            <div class="date-suggestions">
                <div class="date-suggestions__header">
                    <h3>No available time slots for your selected date. Here are the next available dates:</h3>
                </div>
                <div class="date-suggestions__list">
        `;
        
        alternativeDates.forEach(dateInfo => {
            const formattedDate = formatDate(dateInfo.date);
            html += `
                <div class="date-suggestion-card" data-date="${dateInfo.date}">
                    <div class="date-suggestion-card__date">${formattedDate}</div>
                    <div class="date-suggestion-card__slots">
                        ${dateInfo.slots.slice(0, 3).map(slot => 
                            `<span class="date-suggestion-card__slot">${slot}</span>`
                        ).join('')}
                        ${dateInfo.slots.length > 3 ? 
                            `<span class="date-suggestion-card__slot">+${dateInfo.slots.length - 3} more</span>` : 
                            ''}
                    </div>
                </div>
            `;
        });
        
        html += `
                </div>
            </div>
        `;
        
        timeSlotContainer.innerHTML = html;
        
        // Add click handlers for date suggestions
        document.querySelectorAll('.date-suggestion-card').forEach(card => {
            card.addEventListener('click', function() {
                const dateInput = document.querySelector('input[type="date"]');
                if (dateInput) {
                    dateInput.value = this.dataset.date;
                    loadAvailableTimeSlots(this.dataset.date);
                }
            });
        });
        
        return;
    }
    
    let html = `
        <div class="time-slots-container">
            <div class="time-slots-header">
                <h3>Available Time Slots (8:00 AM - 8:00 PM)</h3>
                <p class="time-slots-instruction">Please select your preferred appointment time:</p>
            </div>
            <div class="time-slots-grid">
    `;
    
    // Group slots by AM/PM
    const amSlots = slots.filter(slot => {
        const hour = parseInt(slot.time.split(':')[0]);
        return hour < 12;
    });
    
    const pmSlots = slots.filter(slot => {
        const hour = parseInt(slot.time.split(':')[0]);
        return hour >= 12;
    });
    
    // Display AM slots
    html += '<div class="time-slots-section"><h4>Morning</h4><div class="time-slots-group">';
    amSlots.forEach(slot => {
        const formattedTime = formatTime12Hour(slot.time);
        html += `
            <div class="time-slot-option ${slot.available ? 'available' : 'unavailable'}" 
                 title="${slot.available ? 'Available' : slot.reason}">
                <input type="radio" name="time_slot" value="${slot.time}" 
                       ${slot.available ? '' : 'disabled'} required>
                <span class="time-slot-label">${formattedTime}</span>
            </div>
        `;
    });
    html += '</div></div>';
    
    // Display PM slots
    html += '<div class="time-slots-section"><h4>Afternoon/Evening</h4><div class="time-slots-group">';
    pmSlots.forEach(slot => {
        const formattedTime = formatTime12Hour(slot.time);
        html += `
            <div class="time-slot-option ${slot.available ? 'available' : 'unavailable'}" 
                 title="${slot.available ? 'Available' : slot.reason}">
                <input type="radio" name="time_slot" value="${slot.time}" 
                       ${slot.available ? '' : 'disabled'} required>
                <span class="time-slot-label">${formattedTime}</span>
            </div>
        `;
    });
    html += '</div></div></div></div>';
    
    timeSlotContainer.innerHTML = html;
}

// Modal functionality
function initializeModals() {
    const modals = document.querySelectorAll('.modal');
    
    modals.forEach(modal => {
        const closeBtn = modal.querySelector('.modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => closeModal(modal));
        }
        
        // Close modal when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal(modal);
            }
        });
    });
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modal) {
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Alert functionality
function initializeAlerts() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
}

// Utility functions
function showAlert(message, type = 'info') {
    const alertContainer = document.getElementById('alert-container') || createAlertContainer();
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    alertContainer.appendChild(alertDiv);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        alertDiv.style.opacity = '0';
        setTimeout(() => alertDiv.remove(), 300);
    }, 5000);
}

function createAlertContainer() {
    const container = document.createElement('div');
    container.id = 'alert-container';
    container.style.position = 'fixed';
    container.style.top = '20px';
    container.style.right = '20px';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}

// AJAX helper function
function makeRequest(url, options = {}) {
    const defaultOptions = {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    const finalOptions = { ...defaultOptions, ...options };
    
    return fetch(url, finalOptions)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        });
}

// Confirmation dialogs
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Format date for display
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// Format time for display
function formatTime(timeString) {
    const [hours, minutes] = timeString.split(':');
    const date = new Date();
    date.setHours(parseInt(hours), parseInt(minutes));
    return date.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
}

// Export functions for global use
window.Bookease = {
    showAlert,
    confirmAction,
    formatDate,
    formatTime,
    openModal,
    closeModal,
    makeRequest
};
