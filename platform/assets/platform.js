(function () {
    'use strict';
    // Suggest the web address from the hotel name until the visitor edits it themselves
    var src = document.querySelector('[data-slug-source]');
    var slug = document.querySelector('[data-slug]');
    if (src && slug) {
        var touched = slug.value !== '';
        var make = function (s) {
            return s.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40);
        };
        var prev = document.querySelector('[data-slug-preview]');
        var show = function () { if (prev) prev.textContent = prev.getAttribute('data-base') + (slug.value || 'your-hotel'); };
        src.addEventListener('input', function () { if (!touched) slug.value = make(src.value); show(); });
        slug.addEventListener('input', function () { setTimeout(show, 0); });
        slug.addEventListener('input', function () { touched = true; slug.value = slug.value.toLowerCase().replace(/[^a-z0-9-]/g, '').slice(0, 40); });
    }
    // Avoid double submits
    document.querySelectorAll('form').forEach(function (f) {
        f.addEventListener('submit', function () {
            var b = f.querySelector('button[type=submit]');
            if (b && f.checkValidity()) { setTimeout(function () { b.disabled = true; b.textContent = 'Please wait…'; }, 0); }
        });
    });
})();
