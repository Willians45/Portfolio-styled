<?php
/*
Plugin Name: EWED Portfolio
Description: Plugin para administrar y mostrar proyectos de portafolio con un shortcode [ewed_portfolio].
Version: 1.7
Author: Willians Alcalá
*/

// Evitar acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// 1. Enqueue Scripts and Styles
function ewed_portfolio_enqueue_scripts()
{
    $css_path = plugin_dir_path(__FILE__) . 'assets/css/ewed-portfolio.css';
    $css_ver = file_exists($css_path) ? filemtime($css_path) : '1.2';

    wp_register_style('ewed-portfolio-style', plugin_dir_url(__FILE__) . 'assets/css/ewed-portfolio.css', array(), $css_ver);
    wp_register_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0');
    wp_register_style('playfair-display', 'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;1,600&display=swap', array(), null);
}
add_action('wp_enqueue_scripts', 'ewed_portfolio_enqueue_scripts');

// 2. Custom Post Type: Portfolio
function ewed_portfolio_cpt()
{
    $labels = array(
        'name' => 'Portafolio',
        'singular_name' => 'Proyecto',
        'menu_name' => 'Portafolio',
        'name_admin_bar' => 'Proyecto',
        'add_new' => 'Añadir Nuevo',
        'add_new_item' => 'Añadir Nuevo Proyecto',
        'new_item' => 'Nuevo Proyecto',
        'edit_item' => 'Editar Proyecto',
        'view_item' => 'Ver Proyecto',
        'all_items' => 'Todos los Proyectos',
        'search_items' => 'Buscar Proyectos',
        'not_found' => 'No se encontraron proyectos.',
        'not_found_in_trash' => 'No hay proyectos en la papelera.'
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'publicly_queryable' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'portfolio'),
        'capability_type' => 'post',
        'has_archive' => false,
        'hierarchical' => false,
        'menu_position' => 20,
        'menu_icon' => 'dashicons-portfolio',
        'supports' => array('title', 'thumbnail')
    );

    register_post_type('ewed_portfolio', $args);
}
add_action('init', 'ewed_portfolio_cpt');

// 3. Custom Taxonomy: Categories
function ewed_portfolio_taxonomy()
{
    $labels = array(
        'name' => 'Categorías de Portafolio',
        'singular_name' => 'Categoría',
        'search_items' => 'Buscar Categorías',
        'all_items' => 'Todas las Categorías',
        'parent_item' => 'Categoría Padre',
        'parent_item_colon' => 'Categoría Padre:',
        'edit_item' => 'Editar Categoría',
        'update_item' => 'Actualizar Categoría',
        'add_new_item' => 'Añadir Nueva Categoría',
        'new_item_name' => 'Nombre de Nueva Categoría',
        'menu_name' => 'Categorías',
    );

    $args = array(
        'hierarchical' => true,
        'labels' => $labels,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'portfolio-category'),
    );

    register_taxonomy('ewed_portfolio_category', array('ewed_portfolio'), $args);
}
add_action('init', 'ewed_portfolio_taxonomy');

// 4. Meta Box: URL and Color Class
function ewed_portfolio_add_meta_box()
{
    add_meta_box(
        'ewed_portfolio_meta_box',
        'Opciones del Proyecto',
        'ewed_portfolio_meta_box_callback',
        'ewed_portfolio',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'ewed_portfolio_add_meta_box');

function ewed_portfolio_meta_box_callback($post)
{
    wp_nonce_field('ewed_portfolio_save_meta_box_data', 'ewed_portfolio_meta_box_nonce');

    $url = get_post_meta($post->ID, '_ewed_portfolio_url', true);
    $color_class = get_post_meta($post->ID, '_ewed_portfolio_color_class', true);

    $color_options = array(
        'card-3c-v' => 'Celeste / Azul',
        'card-3c-u' => 'Rojo / Naranja',
        'card-3c-k' => 'Naranja / Amarillo',
        'card-3c-vt' => 'Verde Claro / Verde',
        'card-3c-lm' => 'Rosa Claro / Fucsia',
        'card-3c-om' => 'Azul Claro / Azul Oscuro',
        'card-3c-purple' => 'Morado Claro / Rosado Suave',
        'card-3c-mint' => 'Menta / Celeste Suave',
        'card-3c-gold' => 'Dorado / Arena',
        'card-3c-coral' => 'Coral / Rosa Claro'
    );

    echo '<label for="ewed_portfolio_url">URL del Sitio Web:</label>';
    echo '<input type="url" id="ewed_portfolio_url" name="ewed_portfolio_url" value="' . esc_attr($url) . '" style="width:100%; margin-top:5px; margin-bottom:15px;" placeholder="https://ejemplo.com" />';

    echo '<label for="ewed_portfolio_color_class">Color de la Tarjeta:</label>';
    echo '<select id="ewed_portfolio_color_class" name="ewed_portfolio_color_class" style="width:100%; margin-top:5px;">';
    foreach ($color_options as $value => $label) {
        echo '<option value="' . esc_attr($value) . '" ' . selected($color_class, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
}

function ewed_portfolio_save_meta_box_data($post_id)
{
    if (!isset($_POST['ewed_portfolio_meta_box_nonce'])) {
        return;
    }
    if (!wp_verify_nonce($_POST['ewed_portfolio_meta_box_nonce'], 'ewed_portfolio_save_meta_box_data')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['ewed_portfolio_url'])) {
        update_post_meta($post_id, '_ewed_portfolio_url', sanitize_text_field($_POST['ewed_portfolio_url']));
    }

    if (isset($_POST['ewed_portfolio_color_class'])) {
        update_post_meta($post_id, '_ewed_portfolio_color_class', sanitize_text_field($_POST['ewed_portfolio_color_class']));
    }
}
add_action('save_post', 'ewed_portfolio_save_meta_box_data');

// 5. Shortcode
function ewed_portfolio_shortcode($atts)
{
    wp_enqueue_style('ewed-portfolio-style');
    wp_enqueue_style('font-awesome');
    wp_enqueue_style('playfair-display');

    $args = array(
        'post_type' => 'ewed_portfolio',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC'
    );

    $query = new WP_Query($args);

    ob_start();

    if ($query->have_posts()):
        $filters = array();
        $cards_html = '';

        while ($query->have_posts()):
            $query->the_post();
            $post_id = get_the_ID();
            $title = get_the_title();
            $image_url = get_the_post_thumbnail_url($post_id, 'full');
            if (!$image_url) {
                // Imagen por defecto si no hay imagen destacada
                $image_url = 'https://via.placeholder.com/300';
            }
            $url = get_post_meta($post_id, '_ewed_portfolio_url', true);
            $color_class = get_post_meta($post_id, '_ewed_portfolio_color_class', true);

            // Get category
            $terms = get_the_terms($post_id, 'ewed_portfolio_category');
            $category_name = 'Sin Categoría';
            $category_slug = 'all';

            if ($terms && !is_wp_error($terms)) {
                $found_hierarchy = false;

                foreach ($terms as $term) {
                    if ($term->parent != 0) {
                        $parent_term = get_term($term->parent, 'ewed_portfolio_category');
                        if ($parent_term && !is_wp_error($parent_term)) {
                            $category_name = $parent_term->name . ' / ' . $term->name;
                            $category_slug = $parent_term->slug; // Se asigna el slug del padre para que el filtro coincida
                            $found_hierarchy = true;
                            break;
                        }
                    }
                }

                if (!$found_hierarchy) {
                    $category_name = $terms[0]->name;
                    $category_slug = $terms[0]->slug;
                }
            }

            if (empty($color_class)) {
                $color_class = 'card-3c-v'; // Default
            }

            ob_start();
            ?>
            <div class="ewed-grid-3c-card <?php echo esc_attr($color_class); ?>"
                data-category="<?php echo esc_attr($category_slug); ?>">
                <div class="ewed-grid-3c-image">
                    <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($title); ?>">
                </div>
                <h2 class="ewed-grid-3c-title"><?php echo esc_html($title); ?></h2>
                <span class="ewed-grid-3c-category"><i class="fa-solid fa-circle-check"></i>
                    <?php echo esc_html($category_name); ?></span>
                <?php if ($url): ?>
                    <a href="<?php echo esc_url($url); ?>" target="_blank" class="ewed-grid-3c-btn">
                        <i class="fab fa-wordpress"></i> Ver Sitio Web
                    </a>
                <?php endif; ?>
            </div>
            <?php
            $cards_html .= ob_get_clean();
        endwhile;
        wp_reset_postdata();

        // Mostrar solo estas 3 categorías padre específicas en el filtro
        $target_categories = array('Tienda Online', 'Servicios', 'Corporativa');
        $filters = array();
        
        foreach ($target_categories as $cat_name) {
            // Intentar obtener la categoría real de la BD para sacar su slug exacto
            $term = get_term_by('name', $cat_name, 'ewed_portfolio_category');
            if ($term && !is_wp_error($term)) {
                $filters[$term->slug] = $term->name;
            } else {
                // Fallback por si acaso el nombre varía un poco
                $fallback_slug = sanitize_title($cat_name);
                $filters[$fallback_slug] = $cat_name;
            }
        }

        if (!empty($filters)) {
            echo '<div class="ewed-portfolio-filter-container">';
            echo '<div class="ewed-select-wrapper">';

            // 1. SELECT NATIVO (Mobile)
            echo '<select id="ewed-category-select" class="ewed-portfolio-select">';
            echo '<option value="all">Todas las Categorías</option>';
            foreach ($filters as $slug => $name) {
                echo '<option value="' . esc_attr($slug) . '">' . esc_html($name) . '</option>';
            }
            echo '</select>';

            // 2. MENU CUSTOM (Desktop)
            echo '<div id="ewed-custom-category-select" class="ewed-custom-select">';
            echo '<div class="ewed-custom-select-trigger"><span>Todas las Categorías</span><i class="fa-solid fa-chevron-down ewed-select-icon"></i></div>';
            echo '<div class="ewed-custom-options">';
            echo '<div class="ewed-custom-option selected" data-value="all">Todas las Categorías</div>';
            foreach ($filters as $slug => $name) {
                echo '<div class="ewed-custom-option" data-value="' . esc_attr($slug) . '">' . esc_html($name) . '</div>';
            }
            echo '</div>'; // end .ewed-custom-options
            echo '</div>'; // end .ewed-custom-select

            // Icon for Native Select (only visible mobile)
            echo '<i class="fa-solid fa-chevron-down ewed-select-icon native-icon-only"></i>';

            echo '</div>';
            echo '</div>';
        }

        echo '<div class="ewed-grid-3c-wrapper">';
        echo $cards_html;
        echo '</div>';
        ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const nativeSelect = document.getElementById('ewed-category-select');
                const customSelect = document.getElementById('ewed-custom-category-select');
                const customTrigger = customSelect ? customSelect.querySelector('.ewed-custom-select-trigger') : null;
                const customTriggerText = customTrigger ? customTrigger.querySelector('span') : null;
                const customOptions = customSelect ? customSelect.querySelectorAll('.ewed-custom-option') : [];
                const cards = document.querySelectorAll('.ewed-grid-3c-card');

                // FUNCTION TO FILTER CARDS
                function filterCards(filterValue) {
                    cards.forEach(card => {
                        if (filterValue === 'all' || card.getAttribute('data-category') === filterValue) {
                            card.style.display = 'flex';
                            setTimeout(() => {
                                card.style.opacity = '1';
                                card.style.transform = 'translateY(0)';
                            }, 10);
                        } else {
                            card.style.opacity = '0';
                            card.style.transform = 'translateY(20px)';
                            setTimeout(() => {
                                card.style.display = 'none';
                            }, 300);
                        }
                    });
                }

                // 1. LOGIC FOR NATIVE SELECT (MOBILE)
                if (nativeSelect) {
                    nativeSelect.addEventListener('change', function () {
                        const val = this.value;
                        filterCards(val);

                        // Sync with Custom Menu just in case (e.g. resizing window)
                        if (customTriggerText) {
                            const selectedOptionData = Array.from(customOptions).find(opt => opt.getAttribute('data-value') === val);
                            if (selectedOptionData) {
                                customTriggerText.textContent = selectedOptionData.textContent;
                                customOptions.forEach(op => op.classList.remove('selected'));
                                selectedOptionData.classList.add('selected');
                            }
                        }
                    });
                }

                // 2. LOGIC FOR CUSTOM SELECT (DESKTOP)
                if (customSelect) {
                    // Toggle Open/Close
                    customTrigger.addEventListener('click', function (e) {
                        e.stopPropagation();
                        customSelect.classList.toggle('open');
                    });

                    // Options Click
                    customOptions.forEach(option => {
                        option.addEventListener('click', function (e) {
                            e.stopPropagation();
                            const val = this.getAttribute('data-value');

                            // Visual Update
                            customTriggerText.textContent = this.textContent;
                            customOptions.forEach(op => op.classList.remove('selected'));
                            this.classList.add('selected');
                            customSelect.classList.remove('open');

                            // Filter
                            filterCards(val);

                            // Sync back to native select
                            if (nativeSelect) {
                                nativeSelect.value = val;
                            }
                        });
                    });

                    // Close menu if clicking outside
                    window.addEventListener('click', function (e) {
                        if (!customSelect.contains(e.target)) {
                            customSelect.classList.remove('open');
                        }
                    });
                }
            });
        </script>
        <?php

    else:
        echo '<p>No se encontraron proyectos en el portafolio.</p>';
    endif;

    return ob_get_clean();
}
add_shortcode('ewed_portfolio', 'ewed_portfolio_shortcode');
