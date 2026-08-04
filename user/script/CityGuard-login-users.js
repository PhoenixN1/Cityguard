const field = document.getElementById('particles');
const COUNT = 26;
for (let i = 0; i < COUNT; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    const left = Math.random() * 100;
    const dur = 6 + Math.random() * 10;
    const delay = Math.random() * 10;
    const dx = (Math.random() * 60 - 30) + 'px';
    p.style.left = left + 'vw';
    p.style.top = (40 + Math.random() * 60) + 'vh';
    p.style.setProperty('--dx', dx);
    p.style.animationDuration = dur + 's';
    p.style.animationDelay = delay + 's';
    field.appendChild(p);
}

const tabLogin = document.getElementById('tab-login');
const tabSignup = document.getElementById('tab-signup');
const formLogin = document.getElementById('form-login');
const formSignup = document.getElementById('form-signup');
const showSignupLink = document.getElementById('show-signup');
const showLoginLink = document.getElementById('show-login');

function showLogin() {
    tabLogin.classList.add('active');
    tabSignup.classList.remove('active');
    formLogin.classList.remove('hidden');
    formSignup.classList.add('hidden');
}
function showSignup() {
    tabSignup.classList.add('active');
    tabLogin.classList.remove('active');
    formSignup.classList.remove('hidden');
    formLogin.classList.add('hidden');
}

tabLogin.addEventListener('click', showLogin);
tabSignup.addEventListener('click', showSignup);
showSignupLink.addEventListener('click', showSignup);
showLoginLink.addEventListener('click', showLogin);