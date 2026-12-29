// Linku i adminit ka çelësin pas shenjës #. Kjo pjesë nuk dërgohet te serveri si adresë,
// prandaj nuk mbetet në regjistrat e tij; formulari e dërgon vetëm te hyrja.
(function () {
    var field = document.getElementById('admin-key');
    if (field) {
        var fill = function () {
            var key = '';
            try { key = decodeURIComponent(location.hash.slice(1)); } catch (error) { key = ''; }
            if (key) {
                field.value = key;
                document.getElementById('admin-key-row').hidden = true;
            }
        };
        fill();
        window.addEventListener('hashchange', fill);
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
