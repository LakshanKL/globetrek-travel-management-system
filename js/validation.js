/* GlobeTrek Adventures - Form Validation */

document.addEventListener('DOMContentLoaded', function () {

    // ============================================================
    // Registration Form Validation
    // ============================================================
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            let valid = true;
            clearErrors();

            const fullName = document.getElementById('full_name');
            const email = document.getElementById('email');
            const phone = document.getElementById('phone');
            const password = document.getElementById('password');
            const confirmPass = document.getElementById('confirm_password');

            if (!fullName.value.trim() || fullName.value.trim().length < 3) {
                showError(fullName, 'Full name must be at least 3 characters.');
                valid = false;
            }
            if (!isValidEmail(email.value)) {
                showError(email, 'Please enter a valid email address.');
                valid = false;
            }
            if (phone.value && !isValidPhone(phone.value)) {
                showError(phone, 'Please enter a valid phone number (10 digits).');
                valid = false;
            }
            if (password.value.length < 8) {
                showError(password, 'Password must be at least 8 characters.');
                valid = false;
            }
            if (password.value !== confirmPass.value) {
                showError(confirmPass, 'Passwords do not match.');
                valid = false;
            }
            if (!valid) e.preventDefault();
        });
    }

    // ============================================================
    // Login Form Validation
    // ============================================================
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            let valid = true;
            clearErrors();

            const email = document.getElementById('email');
            const password = document.getElementById('password');

            if (!isValidEmail(email.value)) {
                showError(email, 'Please enter a valid email address.');
                valid = false;
            }
            if (!password.value) {
                showError(password, 'Please enter your password.');
                valid = false;
            }
            if (!valid) e.preventDefault();
        });
    }

    // ============================================================
    // Booking Form Validation
    // ============================================================
    const bookingForm = document.getElementById('booking-form');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function (e) {
            let valid = true;
            clearErrors();

            const travelDate = document.getElementById('travel_date');
            const returnDate = document.getElementById('return_date');
            const numPersons = document.getElementById('num_persons');
            const today = new Date(); today.setHours(0, 0, 0, 0);

            if (!travelDate.value) {
                showError(travelDate, 'Travel date is required.');
                valid = false;
            } else if (new Date(travelDate.value) <= today) {
                showError(travelDate, 'Travel date must be in the future.');
                valid = false;
            }
            if (!returnDate.value) {
                showError(returnDate, 'Return date is required.');
                valid = false;
            } else if (travelDate.value && new Date(returnDate.value) <= new Date(travelDate.value)) {
                showError(returnDate, 'Return date must be after travel date.');
                valid = false;
            }
            if (!numPersons.value || numPersons.value < 1) {
                showError(numPersons, 'Number of persons must be at least 1.');
                valid = false;
            }
            if (!valid) e.preventDefault();
        });
    }

    // ============================================================
    // Payment Form Validation
    // ============================================================
    const paymentForm = document.getElementById('payment-form');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function (e) {
            let valid = true;
            clearErrors();

            const method = document.getElementById('payment_method');
            if (!method || !method.value) {
                showError(method, 'Please select a payment method.');
                valid = false;
            }

            const cardSection = document.getElementById('card-section');
            if (cardSection && cardSection.style.display !== 'none') {
                const cardNum = document.getElementById('card_number');
                const cardName = document.getElementById('card_name');
                const expiry = document.getElementById('expiry_date');
                const cvv = document.getElementById('cvv');

                if (!cardNum.value.replace(/\s/g, '').match(/^\d{16}$/)) {
                    showError(cardNum, 'Please enter a valid 16-digit card number.');
                    valid = false;
                }
                if (!cardName.value.trim()) {
                    showError(cardName, 'Card holder name is required.');
                    valid = false;
                }
                if (!expiry.value.match(/^\d{2}\/\d{2}$/)) {
                    showError(expiry, 'Please enter expiry date in MM/YY format.');
                    valid = false;
                }
                if (!cvv.value.match(/^\d{3,4}$/)) {
                    showError(cvv, 'Please enter a valid CVV (3-4 digits).');
                    valid = false;
                }
            }
            if (!valid) e.preventDefault();
        });
    }

    // ============================================================
    // Contact Form Validation
    // ============================================================
    const contactForm = document.getElementById('contact-form');
    if (contactForm) {
        contactForm.addEventListener('submit', function (e) {
            let valid = true;
            clearErrors();

            const name = document.getElementById('name');
            const email = document.getElementById('email');
            const subject = document.getElementById('subject');
            const message = document.getElementById('message');

            if (!name.value.trim() || name.value.trim().length < 2) {
                showError(name, 'Name must be at least 2 characters.');
                valid = false;
            }
            if (!isValidEmail(email.value)) {
                showError(email, 'Please enter a valid email address.');
                valid = false;
            }
            if (!subject.value.trim()) {
                showError(subject, 'Subject is required.');
                valid = false;
            }
            if (!message.value.trim() || message.value.trim().length < 10) {
                showError(message, 'Message must be at least 10 characters.');
                valid = false;
            }
            if (!valid) e.preventDefault();
        });
    }

    // ============================================================
    // Helper Functions
    // ============================================================
    function showError(input, message) {
        input.classList.add('is-invalid');
        const errorEl = document.createElement('div');
        errorEl.className = 'error-text';
        errorEl.textContent = message;
        input.parentNode.appendChild(errorEl);
    }

    function clearErrors() {
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        document.querySelectorAll('.error-text').forEach(el => el.remove());
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function isValidPhone(phone) {
        return /^[0-9]{10}$/.test(phone.replace(/[\s\-+()]/g, ''));
    }
});

// Show/hide card details based on payment method
function togglePaymentFields() {
    const method = document.getElementById('payment_method').value;
    const cardSection = document.getElementById('card-section');
    const bankSection = document.getElementById('bank-section');
    if (cardSection) cardSection.style.display = (method === 'credit_card' || method === 'debit_card') ? 'block' : 'none';
    if (bankSection) bankSection.style.display = (method === 'bank_transfer') ? 'block' : 'none';
}
