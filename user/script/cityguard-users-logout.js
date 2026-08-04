
const form = document.getElementById('logoutForm');
const confirmBtn = document.getElementById('confirmBtn');
const cancelBtn = document.getElementById('cancelBtn');
const brandMark = document.getElementById('brandMark');
const brandIcon = document.getElementById('brandIcon');
const mainTitle = document.getElementById('mainTitle');
const mainMessage = document.getElementById('mainMessage');
const actionButtons = document.getElementById('actionButtons');
const countdownBox = document.getElementById('countdownBox');
const countdownNumber = document.getElementById('countdownNumber');

form.addEventListener('submit', function (event) {
    event.preventDefault();

    actionButtons.classList.add('fade-out');

    brandMark.classList.add('processing');

    setTimeout(function () {
        brandMark.classList.remove('processing');
        brandMark.classList.add('success');
        brandIcon.classList.remove('fa-shield-halved');
        brandIcon.classList.add('fa-check');

        mainTitle.textContent = 'Déconnexion réussie';
        mainMessage.textContent = 'Vous avez été déconnecté avec succès. Merci de votre visite !';

        countdownBox.classList.add('show');
        startCountdown(2);
    }, 900);
});

function startCountdown(seconds) {
    let timeLeft = seconds;
    countdownNumber.textContent = timeLeft;
    const interval = setInterval(function () {
        timeLeft--;
        countdownNumber.textContent = timeLeft;
        if (timeLeft <= 0) {
            clearInterval(interval);
            form.submit();
        }
    }, 1000);
}
