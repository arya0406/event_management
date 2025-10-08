// Custom JavaScript for Event Management System

document.addEventListener('DOMContentLoaded', function() {
    
    // Enable Bootstrap tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Bootstrap validation
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    // Event booking date validation
    const bookingDateInput = document.getElementById('booking_date');
    if (bookingDateInput) {
        bookingDateInput.addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const today = new Date();
            
            // Reset date to today
            today.setHours(0, 0, 0, 0);
            
            // Check if selected date is in the past
            if (selectedDate < today) {
                this.setCustomValidity('Please select a future date');
                document.getElementById('date-feedback').textContent = 'Please select a future date';
                document.getElementById('date-feedback').style.display = 'block';
            } else {
                this.setCustomValidity('');
                document.getElementById('date-feedback').style.display = 'none';
                
                // Check availability (AJAX call)
                checkDateAvailability(this.value);
            }
        });
    }
    
    // Function to check date availability
    function checkDateAvailability(date) {
        const eventId = document.getElementById('event_id').value;
        const dateAvailabilityDiv = document.getElementById('date-availability');
        const submitBtn = document.getElementById('booking-submit');
        
        // Show loading indicator
        dateAvailabilityDiv.innerHTML = '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div> Checking availability...';
        dateAvailabilityDiv.style.display = 'block';
        
        // Create and send AJAX request
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'check_availability.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onload = function() {
            if (this.status === 200) {
                const response = JSON.parse(this.responseText);
                
                if (response.available) {
                    dateAvailabilityDiv.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> This date is available!</span>';
                    submitBtn.disabled = false;
                } else {
                    dateAvailabilityDiv.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Sorry, this date is already booked.</span>';
                    submitBtn.disabled = true;
                }
            } else {
                dateAvailabilityDiv.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle"></i> Error checking availability. Please try again.</span>';
                submitBtn.disabled = true;
            }
        };
        
        xhr.onerror = function() {
            dateAvailabilityDiv.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle"></i> Network error. Please try again.</span>';
            submitBtn.disabled = true;
        };
        
        xhr.send('date=' + date + '&event_id=' + eventId);
    }
    
    // Package selection
    const packageCards = document.querySelectorAll('.package-select');
    if (packageCards.length > 0) {
        packageCards.forEach(card => {
            card.addEventListener('click', function() {
                // Remove selected class from all cards
                packageCards.forEach(c => c.classList.remove('border-primary', 'selected-package'));
                
                // Add selected class to clicked card
                this.classList.add('border-primary', 'selected-package');
                
                // Set the hidden input value
                document.getElementById('selected_package_id').value = this.dataset.packageId;
                
                // Update package details
                document.getElementById('selected-package-name').textContent = this.dataset.packageName;
                document.getElementById('selected-package-price').textContent = this.dataset.packagePrice;
                
                // Enable continue button
                document.getElementById('continue-btn').disabled = false;
            });
        });
    }
    
    // Admin - Event status change
    const statusSelect = document.getElementById('event-status');
    if (statusSelect) {
        statusSelect.addEventListener('change', function() {
            document.getElementById('update-status-form').submit();
        });
    }
});