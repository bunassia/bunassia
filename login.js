/* ========================================
   Bunassia — Login Page JavaScript
   ======================================== */

document.addEventListener('DOMContentLoaded', () => {

    // ---------- Elements ----------
    const form         = document.getElementById('loginForm');
    const emailInput   = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const emailError   = document.getElementById('emailError');
    const passwordError = document.getElementById('passwordError');
    const toggleBtn    = document.getElementById('togglePassword');
    const eyeIcon      = toggleBtn.querySelector('.eye-icon');
    const eyeOffIcon   = toggleBtn.querySelector('.eye-off-icon');
    const submitBtn    = document.getElementById('signInBtn');

    // ---------- Toggle Password Visibility ----------
    toggleBtn.addEventListener('click', () => {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        eyeIcon.style.display   = isPassword ? 'none' : 'block';
        eyeOffIcon.style.display = isPassword ? 'block' : 'none';
    });

    // ---------- Real-time Validation ----------
    emailInput.addEventListener('blur', validateEmail);
    emailInput.addEventListener('input', () => {
        if (emailError.classList.contains('show')) validateEmail();
    });

    passwordInput.addEventListener('blur', validatePassword);
    passwordInput.addEventListener('input', () => {
        if (passwordError.classList.contains('show')) validatePassword();
    });

    function validateEmail() {
        const value = emailInput.value.trim();
        if (!value) {
            showError(emailInput, emailError, 'Email is required');
            return false;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            showError(emailInput, emailError, 'Please enter a valid email');
            return false;
        }
        clearError(emailInput, emailError);
        return true;
    }

    function validatePassword() {
        const value = passwordInput.value;
        if (!value) {
            showError(passwordInput, passwordError, 'Password is required');
            return false;
        }
        if (value.length < 6) {
            showError(passwordInput, passwordError, 'Password must be at least 6 characters');
            return false;
        }
        clearError(passwordInput, passwordError);
        return true;
    }

    function showError(input, errorEl, message) {
        input.closest('.input-group').classList.add('input-error');
        errorEl.textContent = message;
        errorEl.classList.add('show');
    }

    function clearError(input, errorEl) {
        input.closest('.input-group').classList.remove('input-error');
        errorEl.classList.remove('show');
    }

    // ---------- Form Submit ----------
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const isEmailValid    = validateEmail();
        const isPasswordValid = validatePassword();

        if (!isEmailValid || !isPasswordValid) return;

        // Loading state
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;

        // Simulate API call
        await new Promise(resolve => setTimeout(resolve, 1800));

        // Success — redirect or show message
        submitBtn.classList.remove('loading');
        submitBtn.disabled = false;

        // Replace button text temporarily to show success
        const originalText = submitBtn.querySelector('span').textContent;
        submitBtn.querySelector('span').textContent = '✓ Signed In!';
        submitBtn.style.background = 'linear-gradient(135deg,#2E7D32,#43a047)';

        setTimeout(() => {
            window.location.href = 'index.php';
        }, 800);
    });

    // ---------- Smooth scroll on invalid ----------
    form.querySelectorAll('input').forEach(input => {
        input.addEventListener('invalid', (e) => {
            e.preventDefault();
            input.focus();
        }, true);
    });

    // ---------- Social Button Feedback ----------
    document.querySelectorAll('.btn-social').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.style.opacity = '0.6';
            setTimeout(() => { btn.style.opacity = '1'; }, 200);
        });
    });

});
