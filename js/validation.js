// js/validation.js
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = this.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#ff4757';
                    
                    // Remove previous error messages
                    const existingError = field.parentNode.querySelector('.error-message');
                    if (existingError) {
                        existingError.remove();
                    }
                    
                    // Add error message
                    const errorMessage = document.createElement('div');
                    errorMessage.className = 'error-message';
                    errorMessage.style.color = '#ff4757';
                    errorMessage.style.fontSize = '0.9rem';
                    errorMessage.style.marginTop = '0.5rem';
                    errorMessage.textContent = 'This field is required';
                    field.parentNode.appendChild(errorMessage);
                } else {
                    field.style.borderColor = '';
                    const errorMessage = field.parentNode.querySelector('.error-message');
                    if (errorMessage) {
                        errorMessage.remove();
                    }
                }
            });
            
            // Email validation
            const emailFields = this.querySelectorAll('input[type="email"]');
            emailFields.forEach(field => {
                if (field.value && !isValidEmail(field.value)) {
                    isValid = false;
                    field.style.borderColor = '#ff4757';
                    
                    const existingError = field.parentNode.querySelector('.error-message');
                    if (existingError) {
                        existingError.remove();
                    }
                    
                    const errorMessage = document.createElement('div');
                    errorMessage.className = 'error-message';
                    errorMessage.style.color = '#ff4757';
                    errorMessage.style.fontSize = '0.9rem';
                    errorMessage.style.marginTop = '0.5rem';
                    errorMessage.textContent = 'Please enter a valid email address';
                    field.parentNode.appendChild(errorMessage);
                }
            });
            
            // Password confirmation validation
            const passwordField = this.querySelector('input[name="password"]');
            const confirmPasswordField = this.querySelector('input[name="confirm_password"]');
            
            if (passwordField && confirmPasswordField) {
                if (passwordField.value !== confirmPasswordField.value) {
                    isValid = false;
                    confirmPasswordField.style.borderColor = '#ff4757';
                    
                    const existingError = confirmPasswordField.parentNode.querySelector('.error-message');
                    if (existingError) {
                        existingError.remove();
                    }
                    
                    const errorMessage = document.createElement('div');
                    errorMessage.className = 'error-message';
                    errorMessage.style.color = '#ff4757';
                    errorMessage.style.fontSize = '0.9rem';
                    errorMessage.style.marginTop = '0.5rem';
                    errorMessage.textContent = 'Passwords do not match';
                    confirmPasswordField.parentNode.appendChild(errorMessage);
                }
            }
            
            // Password strength validation
            if (passwordField && passwordField.value.length > 0 && passwordField.value.length < 6) {
                isValid = false;
                passwordField.style.borderColor = '#ff4757';
                
                const existingError = passwordField.parentNode.querySelector('.error-message');
                if (existingError) {
                    existingError.remove();
                }
                
                const errorMessage = document.createElement('div');
                errorMessage.className = 'error-message';
                errorMessage.style.color = '#ff4757';
                errorMessage.style.fontSize = '0.9rem';
                errorMessage.style.marginTop = '0.5rem';
                errorMessage.textContent = 'Password must be at least 6 characters long';
                passwordField.parentNode.appendChild(errorMessage);
            }
            
            if (!isValid) {
                e.preventDefault();
                // Scroll to first error
                const firstError = this.querySelector('.error-message');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
        
        // Real-time validation
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                if (this.hasAttribute('required') && this.value.trim()) {
                    this.style.borderColor = '#2ed573';
                    const errorMessage = this.parentNode.querySelector('.error-message');
                    if (errorMessage) {
                        errorMessage.remove();
                    }
                }
                
                // Email validation on input
                if (this.type === 'email' && this.value && isValidEmail(this.value)) {
                    this.style.borderColor = '#2ed573';
                    const errorMessage = this.parentNode.querySelector('.error-message');
                    if (errorMessage) {
                        errorMessage.remove();
                    }
                }
            });
        });
    });
    
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
});