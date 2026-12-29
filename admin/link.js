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
                form.submit();
            }
        };
        enter();
        window.addEventListener('hashchange', enter);
    }

    var button = document.getElementById('copy-link');
    if (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById('admin-link');
            var done = function () { button.textContent = 'U kopjua'; };
            var manual = function () { input.type = 'text'; input.select(); };
            if (navigator.clipboard) {
                navigator.clipboard.writeText(input.value).then(done, manual);
            } else {
                manual();
            }
        });
    }
})();
