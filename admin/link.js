// Linku i adminit ka çelësin pas shenjës #. Kjo pjesë nuk dërgohet te serveri si adresë,
// prandaj nuk mbetet në regjistrat e tij; dërgohet vetëm nga formulari i hyrjes.
(function () {
    var form = document.getElementById('admin-form');
    if (form && form.dataset.auto) {
        var enter = function () {
            var key = '';
            try { key = decodeURIComponent(location.hash.slice(1)); } catch (error) { key = ''; }
            if (key && key !== 'main') {
                document.getElementById('admin-key').value = key;
                // Hiqet nga adresa para dërgimit, që të mos mbetet në historikun e shfletuesit.
                history.replaceState(null, '', location.pathname);
                form.submit();
            }
        };
        enter();
        window.addEventListener('hashchange', enter);
    }

    var input = document.getElementById('admin-link');
    if (!input) {
        return;
    }
    // Adresa merret nga shfletuesi, që linku të jetë i saktë edhe me një domen tjetër.
    input.value = new URL('../admin_login.php', location.href).href + input.value.slice(input.value.indexOf('#'));

    var show = document.getElementById('show-link');
    var reveal = function () { input.type = 'text'; input.select(); show.hidden = true; };
    show.addEventListener('click', reveal);

    var copy = document.getElementById('copy-link');
    copy.addEventListener('click', function () {
        var done = function () { copy.textContent = 'U kopjua'; };
        if (navigator.clipboard) {
            navigator.clipboard.writeText(input.value).then(done, reveal);
        } else {
            reveal();
        }
    });
})();
