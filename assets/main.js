// Main JavaScript functionality
document.addEventListener('DOMContentLoaded', function() {
    // Load events on homepage
    if (document.getElementById('events-container')) {
        loadEvents();
    }
    
    // Modal functionality
    setupModals();
    
    // Search functionality
    setupSearch();
    
    // Update total price in booking form if it exists
    setupBookingForm();
});

// Load events from API
async function loadEvents() {
    try {
        const response = await fetch('api/fetch_events.php');
        const data = await response.json();
        
        if (data.success) {
            displayEvents(data.events);
        } else {
            console.error('Error loading events:', data.message);
            displayError('Error loading events. Please try again later.');
        }
    } catch (error) {
        console.error('Error loading events:', error);
        displayError('Network error. Please check your connection.');
    }
}

// Display error message
function displayError(message) {
    const container = document.getElementById('events-container');
    container.innerHTML = `
        <div class="alert alert-error" style="grid-column: 1/-1; text-align: center;">
            <i class="fas fa-exclamation-triangle"></i> ${message}
        </div>
    `;
}

// Display events in the grid
function displayEvents(events) {
    const container = document.getElementById('events-container');
    
    if (!container) return;
    
    if (!events || events.length === 0) {
        container.innerHTML = '<p class="text-center" style="grid-column: 1/-1;">No events found.</p>';
        return;
    }
    
    container.innerHTML = events.map(event => `
        <div class="event-card">
            <div class="event-image">
                <i class="fas fa-${getEventIcon(event.category)}"></i>
            </div>
            <div class="event-content">
                <h3>${escapeHtml(event.title)}</h3>
                <p>${escapeHtml(event.description ? event.description.substring(0, 100) + '...' : 'No description available')}</p>
                <div class="event-meta">
                    <span><i class="fas fa-calendar"></i> ${formatDate(event.date)}</span>
                    <span><i class="fas fa-map-marker-alt"></i> ${escapeHtml(event.venue || 'TBA')}</span>
                </div>
                <div class="event-meta">
                    <span><i class="fas fa-user"></i> ${escapeHtml(event.organizer_name || 'Organizer')}</span>
                    <span><i class="fas fa-ticket-alt"></i> ${event.available_tickets || 0} available</span>
                </div>
                <div class="event-price">$${parseFloat(event.price || 0).toFixed(2)}</div>
                <button class="btn btn-primary btn-block" onclick="openBookingModal(${event.id})">Book Tickets</button>
            </div>
        </div>
    `).join('');
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Get appropriate icon for event category
function getEventIcon(category) {
    const icons = {
        'concert': 'music',
        'conference': 'users',
        'workshop': 'lightbulb',
        'sports': 'running',
        'festival': 'glass-cheers',
        'other': 'calendar'
    };
    return icons[category] || 'calendar';
}

// Format date for display
function formatDate(dateString) {
    try {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) {
            return 'Date TBA';
        }
        return date.toLocaleDateString('en-US', { 
            weekday: 'short', 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch (error) {
        return 'Date TBA';
    }
}

// Modal functionality
function setupModals() {
    // Close modal when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeModal(e.target);
        }
    });
    
    // Close modal with escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModal = document.querySelector('.modal[style*="display: flex"]');
            if (openModal) closeModal(openModal);
        }
    });
}

function openBookingModal(eventId) {
    // Check if user is logged in (this will be handled by PHP session)
    // For now, we'll proceed and let the API handle authentication
    
    // Fetch event details and show booking modal
    fetch(`api/fetch_event.php?id=${eventId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showBookingForm(data.event);
            } else {
                showMessage('Error loading event details: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showMessage('Error loading event details. Please try again.');
        });
}

function showBookingForm(event) {
    // Check if event data is valid
    if (!event || !event.id) {
        showMessage('Invalid event data');
        return;
    }
    
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.style.display = 'flex';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Book Tickets: ${escapeHtml(event.title)}</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <p><strong>Date:</strong> ${formatDate(event.date)}</p>
                <p><strong>Venue:</strong> ${escapeHtml(event.venue || 'TBA')}</p>
                <p><strong>Available Tickets:</strong> ${event.available_tickets || 0}</p>
                <p><strong>Price per ticket:</strong> $${parseFloat(event.price || 0).toFixed(2)}</p>
                
                <form id="booking-form">
                    <div class="form-group">
                        <label for="tickets">Number of Tickets</label>
                        <input type="number" id="tickets" name="tickets" min="1" max="${event.available_tickets || 1}" value="1" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="total">Total Price</label>
                        <input type="text" id="total" value="$${parseFloat(event.price || 0).toFixed(2)}" readonly class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Confirm Booking</button>
                </form>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Update total price when tickets change
    const ticketsInput = modal.querySelector('#tickets');
    const totalInput = modal.querySelector('#total');
    const price = parseFloat(event.price || 0);
    
    function updateTotal() {
        const tickets = parseInt(ticketsInput.value) || 0;
        const total = tickets * price;
        totalInput.value = `$${total.toFixed(2)}`;
    }
    
    ticketsInput.addEventListener('input', updateTotal);
    ticketsInput.addEventListener('change', updateTotal);
    
    // Handle form submission
    const form = modal.querySelector('#booking-form');
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        submitBooking(e, event.id);
    });
    
    // Close modal
    modal.querySelector('.close-modal').addEventListener('click', function() {
        closeModal(modal);
    });
    
    // Initial total calculation
    updateTotal();
}

function closeModal(modal) {
    if (!modal) return;
    
    modal.style.display = 'none';
    setTimeout(() => {
        if (modal.parentNode) {
            modal.parentNode.removeChild(modal);
        }
    }, 300);
}

async function submitBooking(e, eventId) {
    e.preventDefault();
    
    const form = e.target;
    const ticketsInput = form.querySelector('#tickets');
    const tickets = ticketsInput.value;
    const button = form.querySelector('button[type="submit"]');
    
    if (!tickets || parseInt(tickets) < 1) {
        showMessage('Please select at least 1 ticket');
        return;
    }
    
    const originalText = button.textContent;
    
    button.textContent = 'Processing...';
    button.disabled = true;
    
    try {
        const formData = new FormData();
        formData.append('event_id', eventId);
        formData.append('tickets', tickets);
        
        const response = await fetch('api/handle_booking.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showMessage('Booking confirmed!', 'success');
            // Close modal and refresh events
            const modal = document.querySelector('.modal');
            if (modal) closeModal(modal);
            if (typeof loadEvents === 'function') loadEvents();
        } else {
            showMessage(data.message || 'Booking failed. Please try again.');
        }
    } catch (error) {
        console.error('Error:', error);
        showMessage('Error processing booking. Please check your connection.');
    } finally {
        button.textContent = originalText;
        button.disabled = false;
    }
}

// Setup booking form functionality
function setupBookingForm() {
    // This function can be used to initialize any booking forms on the page
    const bookingForms = document.querySelectorAll('form[id*="booking"]');
    bookingForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            // Handle form submission
        });
    });
}

// Search functionality
function setupSearch() {
    const searchBox = document.querySelector('.search-box');
    if (!searchBox) return;
    
    const input = searchBox.querySelector('input');
    const button = searchBox.querySelector('button');
    
    if (button) {
        button.addEventListener('click', performSearch);
    }
    
    if (input) {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') performSearch();
        });
    }
}

function performSearch() {
    const input = document.querySelector('.search-box input');
    if (!input) return;
    
    const query = input.value.trim();
    
    if (query) {
        // In a real application, you would filter events based on the search query
        // For now, we'll just show a message and reload events
        showMessage(`Searching for: ${query}`);
        
        // You could implement search functionality here by filtering the events
        // or making an API call to search events
        if (typeof loadEvents === 'function') {
            loadEvents(); // Reload events (in a real app, you'd pass search parameters)
        }
    }
}

// Show message to user
function showMessage(message, type = 'error') {
    // Remove existing messages
    const existingMessages = document.querySelectorAll('.user-message');
    existingMessages.forEach(msg => msg.remove());
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `user-message alert alert-${type}`;
    messageDiv.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        z-index: 3000;
        min-width: 300px;
        max-width: 500px;
    `;
    messageDiv.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
        ${escapeHtml(message)}
    `;
    
    document.body.appendChild(messageDiv);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.parentNode.removeChild(messageDiv);
        }
    }, 5000);
}

// Add CSS for user messages if not already in style.css
const style = document.createElement('style');
style.textContent = `
    .user-message {
        animation: slideIn 0.3s ease-out;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
        padding: 1rem;
        border-radius: 4px;
    }
`;
document.head.appendChild(style);