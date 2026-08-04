
function toggleMenu() {
    document.getElementById('sidebar').classList.toggle('active');
}

function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(inputId + '-icon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

document.getElementById('new_password').addEventListener('input', function () {
    const password = this.value;
    const strengthBar = document.getElementById('strengthBar');

    const hasLength = password.length >= 8;
    const hasUppercase = /[A-Z]/.test(password);
    const hasLowercase = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);

    updateRequirement('req-length', hasLength);
    updateRequirement('req-uppercase', hasUppercase);
    updateRequirement('req-lowercase', hasLowercase);
    updateRequirement('req-number', hasNumber);

    let strength = 0;
    if (hasLength) strength++;
    if (hasUppercase) strength++;
    if (hasLowercase) strength++;
    if (hasNumber) strength++;

    strengthBar.className = 'password-strength-bar';
    if (strength <= 2) {
        strengthBar.classList.add('strength-weak');
    } else if (strength === 3) {
        strengthBar.classList.add('strength-medium');
    } else if (strength === 4) {
        strengthBar.classList.add('strength-strong');
    }
});

function updateRequirement(id, isMet) {
    const element = document.getElementById(id);
    const icon = element.querySelector('i');
    if (isMet) {
        element.classList.remove('requirement-unmet');
        element.classList.add('requirement-met');
        icon.classList.remove('fa-times-circle');
        icon.classList.add('fa-check-circle');
    } else {
        element.classList.remove('requirement-met');
        element.classList.add('requirement-unmet');
        icon.classList.remove('fa-check-circle');
        icon.classList.add('fa-times-circle');
    }
}

document.getElementById('confirm_password').addEventListener('input', function () {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    const matchMessage = document.getElementById('match-message');

    if (confirmPassword === '') {
        matchMessage.innerHTML = '';
    } else if (newPassword === confirmPassword) {
        matchMessage.style.color = 'var(--ok)';
        matchMessage.innerHTML = '<i class="fas fa-check-circle"></i> Les mots de passe correspondent';
    } else {
        matchMessage.style.color = 'var(--pink)';
        matchMessage.innerHTML = '<i class="fas fa-times-circle"></i> Les mots de passe ne correspondent pas';
    }
});

document.addEventListener('click', function (event) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.querySelector('.menu-btn');
    if (window.innerWidth <= 900 && sidebar.classList.contains('active')) {
        if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
            sidebar.classList.remove('active');
        }
    }
});
