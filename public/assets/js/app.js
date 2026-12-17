/* AgroLocal – interacțiuni client */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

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
