(function () {
    var si = document.getElementById('searchRapportsInput'), cb = document.getElementById('clearSearchBtn'), sb = document.getElementById('searchBtn'), rc = document.getElementById('searchResultCount'), nr = document.getElementById('noResultsMessage'), st = document.getElementById('searchTermDisplay'), cards = document.querySelectorAll('.rapport-card');
    function nt(t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '') }
    function getData(c) { var t = c.querySelector('.rapport-title')?.textContent.trim() || '', d = c.querySelector('.rapport-description')?.textContent.trim() || '', cat = c.querySelector('.rapport-info-item:first-child span')?.textContent.replace('Categorie:', '').trim() || '', p = c.querySelector('.rapport-info-item:nth-child(2) span')?.textContent.replace('Priorite:', '').trim() || '', all = c.textContent || ''; return { t: t, d: d, cat: cat, p: p, all: all } }
    function search(t) { t = nt(t.trim()); if (t.length < 2) { cards.forEach(function (c) { c.classList.remove('hidden', 'highlight'); c.style.display = '' }); rc.textContent = cards.length; nr.classList.remove('active'); return } var v = 0; cards.forEach(function (c) { var data = getData(c), searchable = nt([data.t, data.d, data.cat, data.p, data.all].join(' ')); if (searchable.includes(t)) { c.classList.remove('hidden'); c.classList.add('highlight'); c.style.display = ''; v++; setTimeout(function () { c.classList.remove('highlight') }, 500) } else { c.classList.add('hidden'); c.style.display = 'none' } }); rc.textContent = v; if (v === 0) { st.textContent = si.value; nr.classList.add('active') } else { nr.classList.remove('active') } }
    si.addEventListener('input', function () { if (this.value.trim().length > 0) { cb.classList.add('active') } else { cb.classList.remove('active') } });
    sb.addEventListener('click', function () { var t = si.value.trim(); if (t.length >= 2) search(t); else if (t.length === 0) search(''); else { si.style.borderColor = '#ff6b6b'; setTimeout(function () { si.style.borderColor = 'rgba(0,188,212,0.3)' }, 1000) } });
    cb.addEventListener('click', function () { si.value = ''; cb.classList.remove('active'); search(''); si.focus() });
    si.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var t = this.value.trim(); if (t.length >= 2) search(t); else if (t.length === 0) search('') } else if (e.key === 'Escape') { this.value = ''; cb.classList.remove('active'); search('') } });
    rc.textContent = cards.length;
})();
function toggleMenu() { document.getElementById("sidebar").classList.toggle("active") }
document.addEventListener('click', function (e) {
    var s = document.getElementById('sidebar'), b = document.querySelector('.menu-btn');
    if (window.innerWidth <= 900 && s.classList.contains('active')) { if (!s.contains(e.target) && !b.contains(e.target)) s.classList.remove('active') }
});
function tickClock() {
    var n = new Date(), h = String(n.getHours()).padStart(2, '0'), m = String(n.getMinutes()).padStart(2, '0'), s = String(n.getSeconds()).padStart(2, '0');
    document.getElementById('clock').textContent = h + ':' + m + ':' + s;
}
tickClock(); setInterval(tickClock, 1000);