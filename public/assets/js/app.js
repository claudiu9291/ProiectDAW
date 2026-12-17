/* AgroLocal – interacțiuni client (fără scripturi inline, compatibil cu Content-Security-Policy) */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    // 0. Verificarea fotografiei înainte de trimitere: extensie aprobată și maximum 12 MB
    //    (doar pentru confort; serverul verifică oricum tot)
    document.querySelectorAll('input[type="file"][data-max-bytes]').forEach(function (input) {
        var feedback = document.getElementById('upload-feedback');
        var preview = document.getElementById('image-preview');
        var maxBytes = parseInt(input.dataset.maxBytes, 10);
        var allowed = (input.dataset.extensions || '').split(',');

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            var message = '';
            if (file) {
                var parts = file.name.toLowerCase().split('.');
                if (parts.length !== 2 || allowed.indexOf(parts[1]) === -1) {
                    message = 'Alege o imagine .jpg, .jpeg sau .png (o singură extensie).';
                } else if (file.size > maxBytes) {
                    message = 'Fișierul are ' + (file.size / 1048576).toFixed(1) + ' MB; limita este 12 MB.';
                }
            }
            input.setCustomValidity(message);
            if (feedback) {
                feedback.textContent = message || (file ? 'Fotografie acceptată: ' + file.name : '');
                feedback.className = 'upload-feedback ' + (message ? 'is-error' : 'is-ok');
            }
            if (preview) {
                if (file && !message) {
                    preview.src = URL.createObjectURL(file);
                    preview.classList.remove('d-none');
                } else {
                    preview.classList.add('d-none');
                }
            }
            if (message) {
                input.value = '';
            }
        });
    });

    // 0b. Cod CAPTCHA nou la cerere (fără reîncărcarea paginii)
    document.querySelectorAll('[data-captcha-refresh]').forEach(function (button) {
        button.addEventListener('click', function () {
            var image = document.getElementById(button.dataset.captchaRefresh);
            if (image) {
                image.src = image.src.split('?')[0] + '?t=' + Date.now();
            }
        });
    });

    // 1. Confirmare înainte de acțiuni ireversibile (ștergere)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // 2. Previzualizare preț final (reducere 5% dacă există certificat RO-ECO)
    var priceInput = document.getElementById('base_price');
    var certInput = document.getElementById('eco_certificate');
    var pricePreview = document.getElementById('previzualizare-pret');
    function updatePrice() {
        var price = parseFloat((priceInput.value || '').replace(',', '.'));
        if (!pricePreview) { return; }
        if (!(price > 0)) {
            pricePreview.textContent = 'Introdu prețul de bază pentru a vedea prețul final.';
            return;
        }
        var isBio = /^RO-ECO-\d{3,6}$/i.test((certInput.value || '').trim());
        var finalPrice = isBio ? Math.round(price * 95) / 100 : price;
        pricePreview.textContent = (isBio ? 'Produs BIO: ' : 'Produs tradițional: ') +
            'clientul va plăti ' + finalPrice.toFixed(2).replace('.', ',') + ' RON' + (isBio ? ' (−5% ECO)' : '');
    }
    if (priceInput && certInput) {
        priceInput.addEventListener('input', updatePrice);
        certInput.addEventListener('input', updatePrice);
        updatePrice();
    }

    // 3. Câmpurile de fermier apar doar dacă este ales rolul „Fermier”
    var farmerFields = document.getElementById('campuri-fermier');
    if (farmerFields) {
        var farmName = document.getElementById('farm_name');
        document.querySelectorAll('input[name="role"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                var isFarmer = radio.value === 'farmer' && radio.checked;
                farmerFields.classList.toggle('d-none', !isFarmer);
                if (farmName) { farmName.required = isFarmer; }
            });
        });
    }

    // 4. Animație la derulare (reveal)
    var revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealItems.forEach(function (item) { observer.observe(item); });
    } else {
        revealItems.forEach(function (item) { item.classList.add('is-visible'); });
    }
})();
