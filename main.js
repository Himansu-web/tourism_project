// TravelMate Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Search form submission
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Get form values
            const destination = document.getElementById('destination').value;
            const checkIn = document.getElementById('checkIn').value;
            const checkOut = document.getElementById('checkOut').value;
            const guests = document.getElementById('guests').value;
            const tripType = document.getElementById('tripType').value;
            
            // Show loading animation
            const searchButton = this.querySelector('.search-button');
            const originalText = searchButton.textContent;
            searchButton.textContent = 'Searching...';
            searchButton.disabled = true;
            
            // Simulate API call
            setTimeout(() => {
                alert(`Searching for ${tripType} trips to ${destination} for ${guests} guests from ${checkIn} to ${checkOut}`);
                searchButton.textContent = originalText;
                searchButton.disabled = false;
            }, 1500);
        });
    }
    
    // Booking functionality
    const bookButtons = document.querySelectorAll('.book-button');
    bookButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!localStorage.getItem('userLoggedIn')) {
                e.preventDefault();
                const confirmLogin = confirm('You need to login to book. Would you like to login now?');
                if (confirmLogin) {
                    window.location.href = 'login.php';
                }
            }
        });
    });
    
    // Date validation for forms
    const checkInInputs = document.querySelectorAll('input[type="date"]');
    checkInInputs.forEach(input => {
        // Set min date to today
        const today = new Date().toISOString().split('T')[0];
        input.min = today;
        
        // For check-out dates, set min to check-in date
        if (input.id === 'checkOut') {
            const checkInInput = document.getElementById('checkIn');
            if (checkInInput) {
                checkInInput.addEventListener('change', function() {
                    if (this.value) {
                        input.min = this.value;
                        if (input.value && input.value < this.value) {
                            input.value = this.value;
                        }
                    }
                });
            }
        }
    });
    
    // Hotel rating stars
    const ratingElements = document.querySelectorAll('.rating');
    ratingElements.forEach(ratingEl => {
        const rating = parseFloat(ratingEl.textContent);
        const stars = Math.round(rating);
        let starsHtml = '';
        
        for (let i = 1; i <= 5; i++) {
            if (i <= stars) {
                starsHtml += '<span style="color: #ffd700;">★</span>';
            } else {
                starsHtml += '<span style="color: #ddd;">★</span>';
            }
        }
        
        ratingEl.innerHTML = starsHtml + ' ' + rating;
    });
    
    // User dashboard interactions
    const dashboardLinks = document.querySelectorAll('.dashboard-sidebar a');
    dashboardLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (this.getAttribute('href') === '#') {
                e.preventDefault();
                alert('This section is under development!');
            }
        });
    });
    
    // Form validation for login/register
    const authForms = document.querySelectorAll('.auth-form form');
    authForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const email = this.querySelector('input[type="email"]');
            const password = this.querySelector('input[type="password"]');
            let isValid = true;
            
            if (email && !validateEmail(email.value)) {
                alert('Please enter a valid email address');
                email.focus();
                isValid = false;
            }
            
            if (password && password.value.length < 6) {
                alert('Password must be at least 6 characters long');
                password.focus();
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
    
    // Helper function to validate email
    function validateEmail(email) {
        const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
        return re.test(String(email).toLowerCase());
    }
    
    // Simulate user login state (for demo purposes)
    if (window.location.pathname.includes('dashboard.php')) {
        localStorage.setItem('userLoggedIn', 'true');
    }
});