const field = document.getElementById('particles');
const COUNT = 36;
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

function go(id, cls) {
    const el = document.getElementById(id);
    if (el) el.classList.add(cls);
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('energyDraw').style.opacity = 1;
    document.getElementById('fillPink').classList.add('build');
    document.getElementById('cyanOuter').classList.add('build');
    document.getElementById('cyanInner').classList.add('build');
    go('glass', 'sweep');
    go('core', 'show');
    go('ring1', 'show'); go('ring2', 'show'); go('ring3', 'show');
    go('aura', 'pulse');
    go('shockwave', 'go');

    const letters = document.querySelectorAll('.wordmark span');
    letters.forEach((el, i) => {
        setTimeout(() => el.classList.add('go'), 4250 + i * 70);
    });

    setTimeout(() => go('tagline', 'go'), 5050);

    setTimeout(() => {
        go('intro', 'hide');
        go('brand', 'show');
        go('portal', 'reveal');
    }, 6100);
});

const rig = document.getElementById('rig');
document.addEventListener('mousemove', (e) => {
    const x = (e.clientX / window.innerWidth) * 100;
    const y = (e.clientY / window.innerHeight) * 100;
    rig.parentElement.style.setProperty('--mx', x + '%');
    rig.parentElement.style.setProperty('--my', y + '%');
});