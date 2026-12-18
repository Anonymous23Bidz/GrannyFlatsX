<?php

if (! defined('ABSPATH')) {
    exit;
}

define('TM_DIR', __DIR__);
define('TM_URL', str_replace(wp_normalize_path(get_stylesheet_directory()), get_stylesheet_directory_uri(), wp_normalize_path(__DIR__)));

/**
 * Filterable ACF fields.
 *   suffix: added to numeric labels ("2" => "2 Bedroom")
 *   all:    label of the "show everything" pill. Leave empty for NO "all" pill
 *           (clicking the active pill again clears that filter).
 */
function tm_filter_fields()
{
    return array(
        'bedrooms'  => array('suffix' => 'Bedroom',  'all' => 'All stories'),
        'bathrooms' => array('suffix' => 'Bathroom', 'all' => ''),
    );
}

/**
 * Register the stylesheet (only enqueued when the shortcode is on the page).
 */
add_action('wp_enqueue_scripts', function () {
    $css = TM_DIR . '/assets/css/testimonials.css';

    wp_register_style(
        'tm-testimonials',
        TM_URL . '/assets/css/testimonials.css',
        array(),
        file_exists($css) ? filemtime($css) : null
    );
});

/**
 * Get the choices of an ACF select field as value => label.
 */
function tm_get_acf_choices($field_name, $suffix = '')
{
    $field = function_exists('acf_get_field') ? acf_get_field($field_name) : false;

    if (! $field || empty($field['choices'])) {
        return array();
    }

    $choices = array();
    foreach ($field['choices'] as $value => $label) {
        $choices[$value] = (is_numeric($label) && $suffix) ? $label . ' ' . $suffix : $label;
    }

    return $choices;
}

/**
 * Is this ACF field stored as a serialized array (checkbox / multi-select)?
 */
function tm_is_multi_value_field($field_name)
{
    $field = function_exists('acf_get_field') ? acf_get_field($field_name) : false;

    return $field && ($field['type'] === 'checkbox' || ! empty($field['multiple']));
}

/**
 * Bed / bath icon images from the child theme.
 */
function tm_icon($name)
{
    $icons = array(
        'bed'  => array('file' => 'bed-icon.svg',  'alt' => 'Bedroom Icon'),
        'bath' => array('file' => 'bath-icon.svg', 'alt' => 'Bathroom Icon'),
    );

    if (! isset($icons[$name])) {
        return '';
    }

    return sprintf(
        '<img decoding="async" class="icons" src="%s" alt="%s" width="18" height="18">',
        esc_url(get_stylesheet_directory_uri() . '/assets/images/' . $icons[$name]['file']),
        esc_attr($icons[$name]['alt'])
    );
}

/**
 * Build one "icon + number" stat.
 */
function tm_stat($icon, $value, $title)
{
    $value = is_array($value) ? implode(', ', $value) : $value;

    return '<span class="cp-stat" title="' . esc_attr($value . ' ' . $title) . '">'
        . '<span class="cp-stat__icon">' . tm_icon($icon) . '</span>'
        . '<span class="cp-stat__value">' . esc_html($value) . '</span>'
        . '</span>';
}

/**
 * Query + markup builder (used by the shortcode AND the AJAX handler).
 *
 * @param array $filters       e.g. array('bedrooms' => '2', 'bathrooms' => '')
 * @param int   $paged
 * @param int   $per_page
 * @param bool  $require_video
 */
function tm_build_results($filters, $paged, $per_page, $require_video = true)
{
    $meta_query = array('relation' => 'AND');

    if ($require_video) {
        $meta_query[] = array('key' => 'video_review', 'compare' => 'EXISTS');
        $meta_query[] = array('key' => 'video_review', 'value' => '', 'compare' => '!=');
    }

    foreach (array_keys(tm_filter_fields()) as $key) {
        if (! isset($filters[$key]) || $filters[$key] === '') {
            continue;
        }

        if (tm_is_multi_value_field($key)) {
            // Checkbox / multi-select values are saved as a serialized array.
            $meta_query[] = array(
                'key'     => $key,
                'value'   => '"' . $filters[$key] . '"',
                'compare' => 'LIKE',
            );
        } else {
            $meta_query[] = array(
                'key'     => $key,
                'value'   => $filters[$key],
                'compare' => '=',
            );
        }
    }

    $args = array(
        'post_type'      => 'completed-projects', // hyphen
        'post_status'    => 'publish',
        'posts_per_page' => $per_page,
        'paged'          => $paged,
    );
    if (count($meta_query) > 1) {
        $args['meta_query'] = $meta_query;
    }

    $query = new WP_Query($args);

    ob_start();

    if ($query->have_posts()) {
        echo '<div class="cp-grid">';
        while ($query->have_posts()) {
            $query->the_post();

            $post_id = get_the_ID();
            $beds    = get_field('bedrooms', $post_id);
            $baths   = get_field('bathrooms', $post_id);
            $lgas    = get_the_terms($post_id, 'broader_lga');

            $testimonial = wp_trim_words(
                wp_strip_all_tags((string) get_field('customer_testimonial_text', $post_id, false)),
                30,
                '…'
            );

            // oEmbed field: the formatted value is the ready-made <iframe>.
            $video = get_field('video_review', $post_id);
            if ($video) {
                $video = str_replace('<iframe', '<iframe loading="lazy"', $video);
            }

            // Fallback image only when a project has no video.
            $thumb = (! $video && has_post_thumbnail()) ? get_the_post_thumbnail_url($post_id, 'large') : '';

            // Meta line: location as text, beds / baths as icon + number.
            // $stats is reset for every card.
            $location = ($lgas && ! is_wp_error($lgas)) ? implode(', ', wp_list_pluck($lgas, 'name')) : '';
            $stats    = array();

            // if ($beds !== '' && $beds !== null && $beds !== false) {
            //     $stats[] = tm_stat('bed', $beds, 'Bed');
            // }
            // if ($baths !== '' && $baths !== null && $baths !== false) {
            //     $stats[] = tm_stat('bath', $baths, 'Bath');
            // }
?>
            <article class="cp-card">
                <div class="cp-card__thumb">
                    <?php if ($video) : ?>
                        <?php echo $video; // ACF oEmbed iframe 
                        ?>
                    <?php elseif ($thumb) : ?>
                        <a href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
                            <img src="<?php echo esc_url($thumb); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy">
                        </a>
                    <?php endif; ?>
                </div>
                <div class="cp-card__body">
                    <?php if ($location || $stats) : ?>
                        <div class="cp-card__meta">
                            <?php if ($location) : ?>
                                <span><?php echo esc_html($location); ?></span>
                            <?php endif; ?>
                            <?php if ($location && $stats) : ?>
                                <span>•</span>
                            <?php endif; ?>
                            <?php echo implode('', $stats); // escaped in tm_stat() 
                            ?>
                        </div>
                    <?php endif; ?>
                    <h3 class="cp-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                    <?php if ($testimonial) : ?>
                        <p class="cp-card__excerpt"><?php echo esc_html($testimonial); ?></p>
                    <?php endif; ?>
                    <a class="cp-card__link" href="<?php the_permalink(); ?>">View Project <span aria-hidden="true">&rarr;</span></a>
                </div>
            </article>
    <?php
        }
        echo '</div>';

        // Pagination.
        $total = (int) $query->max_num_pages;
        if ($total > 1) {
            echo '<nav class="cp-pagination"><ul>';
            if ($paged > 1) {
                echo '<li><button class="pagination-previous" type="button" data-page="' . ($paged - 1) . '" aria-label="Previous"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button></li>';
            }

            for ($i = 1; $i <= $total; $i++) {
                if ($i == 1 || $i == $total || abs($i - $paged) <= 1) {
                    $cls = ($i === $paged) ? ' class="current"' : '';
                    echo '<li><button type="button"' . $cls . ' data-page="' . $i . '">' . $i . '</button></li>';
                } elseif (abs($i - $paged) == 2) {
                    echo '<li><span>…</span></li>';
                }
            }

            if ($paged < $total) {
                echo '<li><button class="pagination-next" type="button" data-page="' . ($paged + 1) . '" aria-label="Next"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button></li>';
            }
            echo '</ul></nav>';
        }
    } else {
        echo '<p class="cp-none">No projects found.</p>';
    }

    wp_reset_postdata();
    return ob_get_clean();
}

/**
 * AJAX handler.
 */
function tm_ajax_filter()
{
    check_ajax_referer('tm_nonce', 'nonce');

    $filters = array();
    foreach (array_keys(tm_filter_fields()) as $key) {
        $filters[$key] = isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    }

    $paged    = isset($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
    $per_page = isset($_POST['per_page']) ? max(1, absint($_POST['per_page'])) : 6;
    $require  = isset($_POST['require_video']) && $_POST['require_video'] === 'yes';

    wp_send_json_success(array(
        'html' => tm_build_results($filters, $paged, $per_page, $require),
    ));
}
add_action('wp_ajax_tm_filter', 'tm_ajax_filter');
add_action('wp_ajax_nopriv_tm_filter', 'tm_ajax_filter');

/**
 * Shortcode.
 */
add_shortcode('testimonials', function ($atts) {

    $atts = shortcode_atts(array(
        'per_page'      => 6,
        'require_video' => 'yes',
    ), $atts, 'testimonials');

    wp_enqueue_style('tm-testimonials');

    $per_page = absint($atts['per_page']);
    $require  = ($atts['require_video'] === 'yes');

    // One row of pills per ACF field, built from the field's choices.
    $groups  = array();
    $initial = array();
    foreach (tm_filter_fields() as $name => $config) {
        $choices = tm_get_acf_choices($name, $config['suffix']);

        // Optional "all" pill (bathrooms has none).
        $groups[$name]  = $config['all'] !== '' ? array('' => $config['all']) + $choices : $choices;
        $initial[$name] = '';
    }

    ob_start();
    ?>
    <div class="cp-wrap"
        data-per-page="<?php echo esc_attr($per_page); ?>"
        data-require-video="<?php echo $require ? 'yes' : 'no'; ?>"
        data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
        data-nonce="<?php echo esc_attr(wp_create_nonce('tm_nonce')); ?>">

        <div class="cp-filters">
            <?php foreach ($groups as $name => $choices) : ?>
                <?php foreach ($choices as $value => $label) : ?>
                    <button
                        type="button"
                        class="cp-pill<?php echo (string) $value === '' ? ' is-active' : ''; ?>"
                        data-filter="<?php echo esc_attr($name); ?>"
                        data-value="<?php echo esc_attr($value); ?>">
                        <?php echo esc_html($label); ?>
                    </button>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>

        <div class="cp-results">
            <?php echo tm_build_results($initial, 1, $per_page, $require); ?>
        </div>
    </div>
<?php
    return ob_get_clean();
});
