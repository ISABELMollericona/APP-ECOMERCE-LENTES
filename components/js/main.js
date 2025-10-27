(function ($) {
    "use strict";
    
    // Dropdown on mouse hover
    $(document).ready(function () {
        function toggleNavbarMethod() {
            if ($(window).width() > 992) {
                $('.navbar .dropdown').on('mouseover', function () {
                    $('.dropdown-toggle', this).trigger('click');
                }).on('mouseout', function () {
                    $('.dropdown-toggle', this).trigger('click').blur();
                });
            } else {
                $('.navbar .dropdown').off('mouseover').off('mouseout');
            }
        }
        toggleNavbarMethod();
        $(window).resize(toggleNavbarMethod);
    });
    
    
    // Back to top button
    $(window).scroll(function () {
        if ($(this).scrollTop() > 100) {
            $('.back-to-top').fadeIn('slow');
        } else {
            $('.back-to-top').fadeOut('slow');
        }
    });
    $('.back-to-top').click(function () {
        $('html, body').animate({scrollTop: 0}, 1500, 'easeInOutExpo');
        return false;
    });


    // Vendor carousel
    $('.vendor-carousel').owlCarousel({
        loop: true,
        margin: 29,
        nav: false,
        autoplay: true,
        smartSpeed: 1000,
        responsive: {
            0:{
                items:2
            },
            576:{
                items:3
            },
            768:{
                items:4
            },
            992:{
                items:5
            },
            1200:{
                items:6
            }
        }
    });


    // Related carousel
    $('.related-carousel').owlCarousel({
        loop: true,
        margin: 29,
        nav: false,
        autoplay: true,
        smartSpeed: 1000,
        responsive: {
            0:{
                items:1
            },
            576:{
                items:2
            },
            768:{
                items:3
            },
            992:{
                items:4
            }
        }
    });


    // Product Quantity
    $('.quantity button').on('click', function () {
        var button = $(this);
        var oldValue = button.parent().parent().find('input').val();
        if (button.hasClass('btn-plus')) {
            var newVal = parseFloat(oldValue) + 1;
        } else {
            if (oldValue > 0) {
                var newVal = parseFloat(oldValue) - 1;
            } else {
                newVal = 0;
            }
        }
        button.parent().parent().find('input').val(newVal);
    });
    
    // AJAX handlers para botones +/- que apunten a cart.php?change_qty=ID&delta=±1
    $(document).on('click', 'a[href*="change_qty="]', function (e) {
        var link = $(this);
        // Sólo aplicar dentro de la tabla del carrito
        if (link.closest('table').length === 0) return; 
        e.preventDefault();
        var url = link.attr('href');
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (!json || !json.success) return;
                // actualizar badge (si existe)
                var badge = $('.badge.text-secondary.border');
                if (badge.length) {
                    badge.text(json.item_count);
                }
                // actualizar fila: buscar input[name="qty[ID]"]
                var id = json.changed_id;
                var newQty = json.qty;
                var input = $('input[name="qty[' + id + ']"]');
                if (input.length) {
                    input.val(newQty);
                    // actualizar total de la línea (asumiendo estructura: td precio, td cantidad, td total)
                    var row = input.closest('tr');
                    var priceText = row.find('td').eq(1).text().trim();
                    var price = parseFloat(priceText.replace(/[^0-9.,]/g, '').replace(',', '.')) || 0;
                    var lineTotal = (price * newQty).toFixed(2);
                    row.find('td').eq(3).text(lineTotal + ' Bs');
                    // actualizar subtotal/total en el resumen
                    $('.bg-light p-30, .bg-light.p-30'); // noop selector to avoid lint
                    // buscar los elementos donde aparece el subtotal/total
                    $('h6:contains("Subtotal")').next().text();
                    // Actualizar valores directos si existen
                    $('h6').filter(function(){ return $(this).text().indexOf('Subtotal')===0; }).next().text(json.subtotal.toFixed(2) + ' Bs');
                    $('h6').filter(function(){ return $(this).text().indexOf('Envío')===0; }).next().text((json.subtotal>0?10.00:0.00).toFixed(2) + ' Bs');
                    $('h5').filter(function(){ return $(this).text().indexOf('Total')===0; }).next().text(json.total.toFixed(2) + ' Bs');
                }
                // Si qty es 0, eliminamos la fila del DOM
                if (newQty === 0) {
                    $('input[name="qty[' + id + ']"]').closest('tr').remove();
                }
            }).catch(function(err){ console.error('Error actualizando carrito', err); });
    });
    
    // Add to cart (links with .add-to-cart) - AJAX add and update badge + simple toast
    document.querySelectorAll('.add-to-cart').forEach(function(btn){
        btn.addEventListener('click', function(e){
            e.preventDefault();
            var id = this.getAttribute('data-id');
            var url = 'agregar_carrito.php?id=' + encodeURIComponent(id);
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(res){ return res.json(); })
                .then(function(json){
                    if (!json || !json.success) return;
                    // update any badge showing cart count
                    var badge = document.querySelector('.badge.text-secondary.border');
                    if (badge) badge.textContent = json.item_count;
                    // show a small toast-like message
                    var t = document.createElement('div');
                    t.textContent = 'Agregado al carrito';
                    t.style.position = 'fixed';
                    t.style.right = '16px';
                    t.style.bottom = '16px';
                    t.style.background = '#111827';
                    t.style.color = '#fff';
                    t.style.padding = '8px 12px';
                    t.style.borderRadius = '6px';
                    t.style.boxShadow = '0 4px 12px rgba(0,0,0,0.2)';
                    t.style.zIndex = 9999;
                    document.body.appendChild(t);
                    setTimeout(function(){ t.style.opacity = '0'; setTimeout(function(){ t.remove(); },400); }, 1500);
                }).catch(function(err){ console.error('Error al agregar al carrito', err); });
        });
    });
    
})(jQuery);

