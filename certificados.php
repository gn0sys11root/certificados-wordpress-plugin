<?php
/**
 * Plugin Name: Certificados
 * Description: Widget dinámico que cambia según la sección de certificados que esté viendo el usuario
 * Version: 1.2.0
 * Author: Nahuel Rodriguez
 */

// Evitar acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes para el plugin
define('DCW_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DCW_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DCW_ASSETS_URL', DCW_PLUGIN_URL . 'assets/');
define('DCW_CONFIG_FILE', DCW_PLUGIN_DIR . 'data/config.json');

class DynamicCertificateWidget
{

    public function __construct()
    {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_footer', array($this, 'inject_widget'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_footer', array($this, 'add_modal_container'));
    }

    public function enqueue_assets()
    {
        if ($this->is_certificates_page()) {
            wp_enqueue_style(
                'certificados-style',
                DCW_ASSETS_URL . 'style.css',
                array(),
                '1.2.0'
            );

            wp_enqueue_script(
                'certificados-script',
                DCW_ASSETS_URL . 'script.js',
                array('jquery'),
                '1.2.0',
                true
            );

            // Verificar que los archivos de imágenes existen
            $logos = $this->verify_logo_files();

            // Pasar datos de configuración a JavaScript
            wp_localize_script('certificados-script', 'certificados_config', array(
                'organizations' => $this->get_organizations_data(),
                'pluginAssetBase' => DCW_ASSETS_URL,
                'logoFiles' => $logos,
                'ajaxurl' => admin_url('admin-ajax.php')
            ));
        }
    }

    public function inject_widget()
    {
        if ($this->is_certificates_page()) {
            // Obtener un logo por defecto para el fallback
            $default_org = $this->get_default_organization();
            $all_orgs = $this->get_organizations_data();
            $thm_org = isset($all_orgs['tryhackme-section']) ? $all_orgs['tryhackme-section'] : null;
            ?>
            <div id="dcw-dynamic-widget" class="dcw-widget dcw-widget-left">
                <div id="dcw-content">
                    <div class="dcw-loading">Cargando...</div>
                </div>
            </div>

            <!-- SEGUNDO WIDGET (DERECHA) -->
            <div id="dcw-dynamic-widget-right" class="dcw-widget dcw-widget-right">
                <div id="dcw-content-right">
                    <img src="<?php echo esc_url($default_org['logo']); ?>" alt="<?php echo esc_attr($default_org['name']); ?> Logo"
                        class="dcw-org-logo" onerror="this.style.display='none'" />
                    <h3 class="dcw-org-name"><?php echo esc_html($default_org['name']); ?></h3>
                    <p class="dcw-org-description"><?php echo esc_html($default_org['description']); ?></p>
                    <?php if (!empty($default_org['certificate_image3'])): ?>
                        <div class="dcw-cert-image-container">
                            <img src="<?php echo esc_url($default_org['certificate_image3']); ?>"
                                alt="Certificado 3 de <?php echo esc_attr($default_org['name']); ?>" class="dcw-cert-image-preview"
                                data-full-image="<?php echo esc_url($default_org['certificate_image3']); ?>" />
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($default_org['certificate_image4'])): ?>
                        <div class="dcw-cert-image-container">
                            <img src="<?php echo esc_url($default_org['certificate_image4']); ?>"
                                alt="Certificado 4 de <?php echo esc_attr($default_org['name']); ?>" class="dcw-cert-image-preview"
                                data-full-image="<?php echo esc_url($default_org['certificate_image4']); ?>" />
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TERCER WIDGET (TRYHACKME - ABAJO IZQUIERDA) -->
            <?php if ($thm_org): ?>
                <div id="dcw-tryhackme-widget" class="dcw-widget dcw-widget-left dcw-widget-secondary">
                    <div id="dcw-content-thm">
                        <img src="<?php echo esc_url($thm_org['logo']); ?>" alt="<?php echo esc_attr($thm_org['name']); ?> Logo"
                            class="dcw-org-logo" onerror="this.style.display='none'" />
                        <h3 class="dcw-org-name"><?php echo esc_html($thm_org['name']); ?></h3>
                        <p class="dcw-org-description"><?php echo esc_html($thm_org['description']); ?></p>
                        <?php if (!empty($thm_org['certificate_image'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($thm_org['certificate_image']); ?>"
                                    alt="Certificado de <?php echo esc_attr($thm_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($thm_org['certificate_image']); ?>" />
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($thm_org['certificate_image2'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($thm_org['certificate_image2']); ?>"
                                    alt="Certificado 2 de <?php echo esc_attr($thm_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($thm_org['certificate_image2']); ?>" />
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- CUARTO WIDGET (ISC2 - MÁS ABAJO) -->
            <?php
            $isc2_org = isset($all_orgs['isc2-section']) ? $all_orgs['isc2-section'] : null;
            if ($isc2_org):
                ?>
                <div id="dcw-isc2-widget" class="dcw-widget dcw-widget-left dcw-widget-tertiary">
                    <div id="dcw-content-isc2">
                        <img src="<?php echo esc_url($isc2_org['logo']); ?>" alt="<?php echo esc_attr($isc2_org['name']); ?> Logo"
                            class="dcw-org-logo" onerror="this.style.display='none'" />
                        <h3 class="dcw-org-name"><?php echo esc_html($isc2_org['name']); ?></h3>
                        <p class="dcw-org-description"><?php echo esc_html($isc2_org['description']); ?></p>
                        <?php if (!empty($isc2_org['certificate_image'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($isc2_org['certificate_image']); ?>"
                                    alt="Certificado de <?php echo esc_attr($isc2_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($isc2_org['certificate_image']); ?>" />
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($isc2_org['certificate_image2'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($isc2_org['certificate_image2']); ?>"
                                    alt="Certificado 2 de <?php echo esc_attr($isc2_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($isc2_org['certificate_image2']); ?>" />
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- QUINTO WIDGET (URCDP - AÚN MÁS ABAJO) -->
            <?php
            $urcdp_org = isset($all_orgs['urcdp-section']) ? $all_orgs['urcdp-section'] : null;
            if ($urcdp_org):
                ?>
                <div id="dcw-urcdp-widget" class="dcw-widget dcw-widget-left dcw-widget-quaternary">
                    <div id="dcw-content-urcdp">
                        <img src="<?php echo esc_url($urcdp_org['logo']); ?>" alt="<?php echo esc_attr($urcdp_org['name']); ?> Logo"
                            class="dcw-org-logo" onerror="this.style.display='none'" />
                        <h3 class="dcw-org-name"><?php echo esc_html($urcdp_org['name']); ?></h3>
                        <p class="dcw-org-description"><?php echo esc_html($urcdp_org['description']); ?></p>
                        <?php if (!empty($urcdp_org['certificate_image'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($urcdp_org['certificate_image']); ?>"
                                    alt="Certificado de <?php echo esc_attr($urcdp_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($urcdp_org['certificate_image']); ?>" />
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($urcdp_org['certificate_image2'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($urcdp_org['certificate_image2']); ?>"
                                    alt="Certificado 2 de <?php echo esc_attr($urcdp_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($urcdp_org['certificate_image2']); ?>" />
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SEXTO WIDGET (AGESIC - ÚLTIMO) -->
            <?php
            $agesic_org = isset($all_orgs['agesic-section']) ? $all_orgs['agesic-section'] : null;
            if ($agesic_org):
                ?>
                <div id="dcw-agesic-widget" class="dcw-widget dcw-widget-left dcw-widget-quinary">
                    <div id="dcw-content-agesic">
                        <img src="<?php echo esc_url($agesic_org['logo']); ?>" alt="<?php echo esc_attr($agesic_org['name']); ?> Logo"
                            class="dcw-org-logo" onerror="this.style.display='none'" />
                        <h3 class="dcw-org-name"><?php echo esc_html($agesic_org['name']); ?></h3>
                        <p class="dcw-org-description"><?php echo esc_html($agesic_org['description']); ?></p>
                        <?php if (!empty($agesic_org['certificate_image'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($agesic_org['certificate_image']); ?>"
                                    alt="Certificado de <?php echo esc_attr($agesic_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($agesic_org['certificate_image']); ?>" />
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($agesic_org['certificate_image2'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($agesic_org['certificate_image2']); ?>"
                                    alt="Certificado 2 de <?php echo esc_attr($agesic_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($agesic_org['certificate_image2']); ?>" />
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>



            <!-- SEPTIMO WIDGET (AGESIC DERECHA - Imágenes 3 y 4) -->
            <?php
            if ($agesic_org && (!empty($agesic_org['certificate_image3']) || !empty($agesic_org['certificate_image4']))):
                ?>
                <div id="dcw-agesic-widget-right" class="dcw-widget dcw-widget-right dcw-widget-quinary-right">
                    <div id="dcw-content-agesic-right">
                        <img src="<?php echo esc_url($agesic_org['logo']); ?>" alt="<?php echo esc_attr($agesic_org['name']); ?> Logo"
                            class="dcw-org-logo" onerror="this.style.display='none'" />
                        <h3 class="dcw-org-name"><?php echo esc_html($agesic_org['name']); ?></h3>
                        <p class="dcw-org-description"><?php echo esc_html($agesic_org['description']); ?></p>
                        <?php if (!empty($agesic_org['certificate_image3'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($agesic_org['certificate_image3']); ?>"
                                    alt="Certificado 3 de <?php echo esc_attr($agesic_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($agesic_org['certificate_image3']); ?>" />
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($agesic_org['certificate_image4'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($agesic_org['certificate_image4']); ?>"
                                    alt="Certificado 4 de <?php echo esc_attr($agesic_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($agesic_org['certificate_image4']); ?>" />
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- OCTAVO WIDGET (CEIBAL) -->
            <?php
            $ceibal_org = isset($all_orgs['ceibal-section']) ? $all_orgs['ceibal-section'] : null;
            if ($ceibal_org):
                ?>
                <div id="dcw-ceibal-widget" class="dcw-widget dcw-widget-left dcw-widget-senary">
                    <div id="dcw-content-ceibal">
                        <img src="<?php echo esc_url($ceibal_org['logo']); ?>" alt="<?php echo esc_attr($ceibal_org['name']); ?> Logo"
                            class="dcw-org-logo" onerror="this.style.display='none'" />
                        <h3 class="dcw-org-name"><?php echo esc_html($ceibal_org['name']); ?></h3>
                        <p class="dcw-org-description"><?php echo esc_html($ceibal_org['description']); ?></p>
                        <?php if (!empty($ceibal_org['certificate_image'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($ceibal_org['certificate_image']); ?>"
                                    alt="Certificado de <?php echo esc_attr($ceibal_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($ceibal_org['certificate_image']); ?>" />
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- NOVENO WIDGET (UTU) -->
            <?php
            $utu_org = isset($all_orgs['utu-section']) ? $all_orgs['utu-section'] : null;
            if ($utu_org):
                ?>
                <div id="dcw-utu-widget" class="dcw-widget dcw-widget-left dcw-widget-septenary">
                    <div id="dcw-content-utu">
                        <img src="<?php echo esc_url($utu_org['logo']); ?>" alt="<?php echo esc_attr($utu_org['name']); ?> Logo"
                            class="dcw-org-logo" onerror="this.style.display='none'" />
                        <h3 class="dcw-org-name"><?php echo esc_html($utu_org['name']); ?></h3>
                        <p class="dcw-org-description"><?php echo esc_html($utu_org['description']); ?></p>
                        <?php if (!empty($utu_org['certificate_image'])): ?>
                            <div class="dcw-cert-image-container">
                                <img src="<?php echo esc_url($utu_org['certificate_image']); ?>"
                                    alt="Certificado de <?php echo esc_attr($utu_org['name']); ?>" class="dcw-cert-image-preview"
                                    data-full-image="<?php echo esc_url($utu_org['certificate_image']); ?>" />
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <script type="text/template" id="dcw-fallback-template" style="display:none;">
                                                                                                                                                                                                                                                                                                                                        <img src="<?php echo esc_url($default_org['logo']); ?>" 
                                                                                                                                                                                                                                                                                                                                             alt="<?php echo esc_attr($default_org['name']); ?> Logo" class="dcw-org-logo" 
                                                                                                                                                                                                                                                                                                                                             onerror="this.style.display='none'" />
                                                                                                                                                                                                                                                                                                                                        <h3 class="dcw-org-name"><?php echo esc_html($default_org['name']); ?></h3>
                                                                                                                                                                                                                                                                                                                                        <p class="dcw-org-description"><?php echo esc_html($default_org['description']); ?></p>
                                                                                                                                                                                                                                                                                                                            <?php if (!empty($default_org['certificate_image'])): ?>
                                                                                                                                                                                                                                                                                                                                                                                                                                                <div class="dcw-cert-image-container">
                                                                                                                                                                                                                                                                                                                                                                                                                                                    <img src="<?php echo esc_url($default_org['certificate_image']); ?>" 
                                                                                                                                                                                                                                                                                                                                                                                                                                                         alt="Certificado de <?php echo esc_attr($default_org['name']); ?>" 
                                                                                                                                                                                                                                                                                                                                                                                                                                                         class="dcw-cert-image-preview" 
                                                                                                                                                                                                                                                                                                                                                                                                                                                         data-full-image="<?php echo esc_url($default_org['certificate_image']); ?>" />
                                                                                                                                                                                                                                                                                                                                                                                                                                                </div>
                                                                                                                                                                                                                                                                                                                            <?php endif; ?>
                                                                                                                                                                                                                                                                                                                            <?php if (!empty($default_org['certificate_image2'])): ?>
                                                                                                                                                                                                                                                                                                                                                                                                                                                <div class="dcw-cert-image-container">
                                                                                                                                                                                                                                                                                                                                                                                                                                                    <img src="<?php echo esc_url($default_org['certificate_image2']); ?>" 
                                                                                                                                                                                                                                                                                                                                                                                                                                                         alt="Certificado 2 de <?php echo esc_attr($default_org['name']); ?>" 
                                                                                                                                                                                                                                                                                                                                                                                                                                                         class="dcw-cert-image-preview" 
                                                                                                                                                                                                                                                                                                                                                                                                                                                         data-full-image="<?php echo esc_url($default_org['certificate_image2']); ?>" />
                                                                                                                                                                                                                                                                                                                                                                                                                                                </div>
                                                                                                                                                                                                                                                                                                                            <?php endif; ?>
                                                                                                                                                                                                                                                                                                                                    </script>
            <script>
                // Script de emergencia mejorado que se ejecuta inmediatamente
                (function () {
                    // Asegurarse que el widget sea visible
                    var widget = document.getElementById('dcw-dynamic-widget');
                    if (widget) {
                        widget.style.opacity = '1';
                        widget.style.display = 'block';
                        widget.style.visibility = 'visible';

                        // Mostrar contenido de fallback inmediatamente
                        var content = document.getElementById('dcw-content');
                        var template = document.getElementById('dcw-fallback-template');
                        if (content && template && content.querySelector('.dcw-loading')) {
                            content.innerHTML = template.innerHTML;
                            console.log('DCW: Contenido aplicado por script de emergencia');
                        }
                    } else {
                        console.error('DCW: Widget no encontrado en el DOM');
                    }
                })();

                // Reintento secundario por si acaso
                setTimeout(function () {
                    var content = document.getElementById('dcw-content');
                    if (content && content.querySelector('.dcw-loading')) {
                        var template = document.getElementById('dcw-fallback-template');
                        if (template) content.innerHTML = template.innerHTML;
                        console.log('DCW: Contenido aplicado por timeout');
                    }
                }, 1000);
            </script>
            <?php
        }
    }

    public function add_modal_container()
    {
        if ($this->is_certificates_page()) {
            ?>
            <div class="dcw-modal-overlay" id="dcw-modal-overlay">
                <div class="dcw-modal-content">
                    <button class="dcw-modal-close">&times;</button>
                    <img src="" id="dcw-modal-image" alt="Certificado en tamaño completo">
                </div>
            </div>
            <?php
        }
    }

    private function is_certificates_page()
    {
        // Mejorado para detectar cualquier página de certificados en diferentes idiomas
        $title = strtolower(get_the_title());
        $slug = strtolower(get_post_field('post_name', get_queried_object_id()));

        return is_page('certificados') || is_page('certificates') ||
            (is_page() && (strpos($title, 'certificad') !== false ||
                strpos($title, 'certifica') !== false ||
                strpos($title, 'certific') !== false ||
                strpos($slug, 'certifi') !== false));
    }

    private function get_organizations_data()
    {
        // Intentar leer desde archivo JSON
        if (file_exists(DCW_CONFIG_FILE)) {
            $json_content = file_get_contents(DCW_CONFIG_FILE);
            $options = json_decode($json_content, true);
            if (is_array($options)) {
                return $options;
            }
        }

        // Datos por defecto si no hay configuración
        return array(
            'ibm-section' => array(
                'name' => 'IBM Skills Network',
                'logo' => DCW_ASSETS_URL . 'ibm-1.png',
                'description' => 'Certificaciones en ciberseguridad, análisis de datos y tecnologías IBM.',
                'certificate_image' => DCW_ASSETS_URL . 'sample-certificate.jpg',
                'certificate_image2' => '',
                'certificate_image3' => '',
                'certificate_image4' => ''
            ),
            'tryhackme-section' => array(
                'name' => 'TryHackMe',
                'logo' => DCW_ASSETS_URL . 'THMlogo-gray_scale_824x.webp',
                'description' => 'Fundamentos de ciberseguridad en competición y aprendizaje práctico.',
                'certificate_image' => '',
                'certificate_image2' => ''
            ),
            'isc2-section' => array(
                'name' => 'ISC2',
                'logo' => DCW_ASSETS_URL . 'isc2.jpg',
                'description' => 'Certificaciones oficiales en seguridad de la información.',
                'certificate_image' => '',
                'certificate_image2' => ''
            ),
            'urcdp-section' => array(
                'name' => 'URCDP',
                'logo' => DCW_ASSETS_URL . 'logo20URCDP20color-768x124.png',
                'description' => 'Unidad Reguladora y de Control de Datos Personales.',
                'certificate_image' => '',
                'certificate_image2' => ''
            ),
            'agesic-section' => array(
                'name' => 'AGESIC',
                'logo' => DCW_ASSETS_URL . 'agesic_icon-removebg-preview-1.png',
                'description' => 'Certificados de cumplimiento de cursos.',
                'certificate_image' => '',
                'certificate_image2' => ''
            )
        );
    }

    public function add_admin_menu()
    {
        add_options_page(
            'Certificados',
            'Certificados',
            'manage_options',
            'certificados-settings',
            array($this, 'admin_page')
        );
    }

    public function admin_page()
    {
        if (isset($_POST['submit'])) {
            $organizations = array();
            if (isset($_POST['organizations'])) {
                foreach ($_POST['organizations'] as $key => $org) {
                    // Guardar todas las secciones, incluyendo URCDP
                    $organizations[$key] = array(
                        'name' => sanitize_text_field($org['name']),
                        'logo' => esc_url($org['logo']),
                        'description' => sanitize_textarea_field($org['description']),
                        'certificate_image' => esc_url($org['certificate_image']),
                        'certificate_image2' => esc_url($org['certificate_image2']),
                        'certificate_image3' => esc_url($org['certificate_image3']),
                        'certificate_image4' => esc_url($org['certificate_image4'])
                    );
                }
            }

            // Guardar en archivo JSON
            $json_data = json_encode($organizations, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            // Asegurar que el directorio existe
            if (!file_exists(dirname(DCW_CONFIG_FILE))) {
                mkdir(dirname(DCW_CONFIG_FILE), 0755, true);
            }

            if (file_put_contents(DCW_CONFIG_FILE, $json_data)) {
                echo '<div class="notice notice-success"><p>Configuración guardada en archivo JSON!</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>Error al guardar en archivo JSON. Verifique permisos.</p></div>';
            }
        }

        $organizations = $this->get_organizations_data();

        // Ya no filtramos URCDP

        ?>
        <div class="wrap">
            <h1>Configuración de Certificados</h1>
            <form method="post">
                <table class="form-table">
                    <?php foreach ($organizations as $key => $org): ?>
                        <tr>
                            <th scope="row"><?php echo ucfirst(str_replace('-section', '', $key)); ?></th>
                            <td>
                                <p><strong>Nombre:</strong></p>
                                <input type="text" name="organizations[<?php echo $key; ?>][name]"
                                    value="<?php echo esc_attr($org['name']); ?>" class="regular-text" />

                                <p><strong>Logo URL:</strong></p>
                                <input type="url" name="organizations[<?php echo $key; ?>][logo]"
                                    value="<?php echo esc_attr($org['logo']); ?>" class="regular-text" />

                                <p><strong>Descripción:</strong></p>
                                <textarea name="organizations[<?php echo $key; ?>][description]" rows="3"
                                    class="large-text"><?php echo esc_textarea($org['description']); ?></textarea>

                                <p><strong>Imagen del Certificado (URL):</strong></p>
                                <input type="url" name="organizations[<?php echo $key; ?>][certificate_image]"
                                    value="<?php echo isset($org['certificate_image']) ? esc_attr($org['certificate_image']) : ''; ?>"
                                    class="large-text" />
                                <p class="description">URL de la imagen del certificado para mostrar. Deje vacío si no desea mostrar
                                    una imagen.</p>

                                <?php if (isset($org['certificate_image']) && !empty($org['certificate_image'])): ?>
                                    <div style="margin-top: 10px;">
                                        <p><strong>Vista previa:</strong></p>
                                        <img src="<?php echo esc_url($org['certificate_image']); ?>"
                                            style="max-width: 300px; height: auto;">
                                    </div>
                                <?php endif; ?>

                                <p><strong>Imagen del Certificado 2 (URL):</strong></p>
                                <input type="url" name="organizations[<?php echo $key; ?>][certificate_image2]"
                                    value="<?php echo isset($org['certificate_image2']) ? esc_attr($org['certificate_image2']) : ''; ?>"
                                    class="large-text" />
                                <p class="description">URL de la segunda imagen del certificado. Deje vacío si no desea mostrar una
                                    segunda imagen.</p>

                                <?php if (isset($org['certificate_image2']) && !empty($org['certificate_image2'])): ?>
                                    <div style="margin-top: 10px;">
                                        <p><strong>Vista previa:</strong></p>
                                        <img src="<?php echo esc_url($org['certificate_image2']); ?>"
                                            style="max-width: 300px; height: auto;">
                                    </div>
                                <?php endif; ?>

                                <p><strong>Imagen del Certificado 3 (URL) - Widget Derecho:</strong></p>
                                <input type="url" name="organizations[<?php echo $key; ?>][certificate_image3]"
                                    value="<?php echo isset($org['certificate_image3']) ? esc_attr($org['certificate_image3']) : ''; ?>"
                                    class="large-text" />
                                <p class="description">URL de la tercera imagen del certificado (para el widget derecho).</p>

                                <?php if (isset($org['certificate_image3']) && !empty($org['certificate_image3'])): ?>
                                    <div style="margin-top: 10px;">
                                        <p><strong>Vista previa:</strong></p>
                                        <img src="<?php echo esc_url($org['certificate_image3']); ?>"
                                            style="max-width: 300px; height: auto;">
                                    </div>
                                <?php endif; ?>

                                <p><strong>Imagen del Certificado 4 (URL) - Widget Derecho:</strong></p>
                                <input type="url" name="organizations[<?php echo $key; ?>][certificate_image4]"
                                    value="<?php echo isset($org['certificate_image4']) ? esc_attr($org['certificate_image4']) : ''; ?>"
                                    class="large-text" />
                                <p class="description">URL de la cuarta imagen del certificado (para el widget derecho).</p>

                                <?php if (isset($org['certificate_image4']) && !empty($org['certificate_image4'])): ?>
                                    <div style="margin-top: 10px;">
                                        <p><strong>Vista previa:</strong></p>
                                        <img src="<?php echo esc_url($org['certificate_image4']); ?>"
                                            style="max-width: 300px; height: auto;">
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Obtiene una organización por defecto para mostrar cuando hay problemas
     */
    private function get_default_organization()
    {
        $options = $this->get_organizations_data();
        if (!empty($options)) {
            $first_key = array_key_first($options);
            return $options[$first_key];
        }

        // Fallback absoluto si todo lo demás falla
        return array(
            'name' => 'IBM Skills Network',
            'logo' => DCW_ASSETS_URL . 'ibm-1.png',
            'description' => 'Certificaciones en ciberseguridad, análisis de datos y tecnologías IBM.',
            'certificate_image' => DCW_ASSETS_URL . 'sample-certificate.jpg',
            'certificate_image2' => '',
            'certificate_image3' => '',
            'certificate_image4' => ''
        );
    }

    /**
     * Verifica que los archivos de logos existen físicamente
     */
    private function verify_logo_files()
    {
        $result = array();
        $default_logos = array(
            'ibm' => 'ibm-1.png',
            'tryhackme' => 'THMlogo-gray_scale_824x.webp',
            'isc2' => 'isc2.jpg'
        );

        foreach ($default_logos as $key => $file) {
            $physical_path = DCW_PLUGIN_DIR . 'assets/' . $file;
            $result[$key] = array(
                'exists' => file_exists($physical_path),
                'url' => DCW_ASSETS_URL . $file,
                'path' => $physical_path
            );
        }

        return $result;
    }
}

// Activar el plugin
$dcw = new DynamicCertificateWidget();
