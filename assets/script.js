jQuery(document).ready(function ($) {
    console.log("Certificados Plugin: Init v1.3");

    // 1. Inicializar Modal
    var $modalOverlay = $('#dcw-modal-overlay');
    var $modalImage = $('#dcw-modal-image');
    var $closeButton = $('.dcw-modal-close');

    // Función para abrir modal
    $('.dcw-cert-image-preview').on('click', function () {
        var fullImageSrc = $(this).data('full-image');
        if (fullImageSrc) {
            $modalImage.attr('src', fullImageSrc);
            $modalOverlay.addClass('active');
        }
    });

    // Función para cerrar modal
    $closeButton.on('click', function () {
        $modalOverlay.removeClass('active');
    });

    // Cerrar al hacer clic fuera de la imagen
    $modalOverlay.on('click', function (e) {
        if (e.target === this) {
            $modalOverlay.removeClass('active');
        }
    });

    // 2. Forzar visibilidad de widgets (Fallback de seguridad)
    // Esto asegura que si CSS falla por alguna razón, JS intente mostrarlos
    function ensureVisibility() {
        $('.dcw-widget').each(function () {
            var $this = $(this);
            // Solo aplicar si no están ocultos intencionalmente por media query móvil (display: none)
            // Pero como JS se ejecuta al cargar, verificamos si es desktop
            if ($(window).width() > 768) {
                $this.css({
                    'opacity': '1',
                    'visibility': 'visible'
                });
                // No forzamos display: block aquí para no romper la lógica responsive de CSS
                // pero si tiene display none y es desktop, lo mostramos
                if ($this.css('display') === 'none') {
                    $this.css('display', 'block');
                }
            }
        });

        // Fix específico para URCDP si existe
        var $urcdp = $('#dcw-urcdp-widget');
        if ($urcdp.length) {
            console.log("DCW: URCDP widget found.");
            if ($(window).width() > 768) {
                $urcdp.css('display', 'block');
            }
        } else {
            console.warn("DCW: URCDP widget NOT found in DOM.");
        }

        // Fix específico para AGESIC si existe
        var $agesic = $('#dcw-agesic-widget');
        if ($agesic.length) {
            console.log("DCW: AGESIC widget found.");
            if ($(window).width() > 768) {
                $agesic.css('display', 'block');
            }
        }

        // Fix para CEIBAL
        var $ceibal = $('#dcw-ceibal-widget');
        if ($ceibal.length) {
            if ($(window).width() > 768) {
                $ceibal.css('display', 'block');
            }
        }

        // Fix para UTU
        var $utu = $('#dcw-utu-widget');
        if ($utu.length) {
            if ($(window).width() > 768) {
                $utu.css('display', 'block');
            }
        }
    }

    // Ejecutar al inicio y tras un breve delay por si hay renderizado diferido
    ensureVisibility();
    setTimeout(ensureVisibility, 1000);
    setTimeout(ensureVisibility, 3000);

    // 3. Manejar redimensionamiento
    $(window).on('resize', function () {
        // Restaurar visibilidad si pasamos de mobile a desktop
        if ($(window).width() > 768) {
            ensureVisibility();
        }
    });
});
