<?php

if (! defined('ABSPATH')) {
    exit;
}

define('TM_DIR', __DIR__);
define('TM_URL', str_replace(wp_normalize_path(get_stylesheet_directory()), get_stylesheet_directory_uri(), wp_normalize_path(__DIR__)));
define('TM_TAXONOMY', 'broader_lga');


add_action('wp_enqueue_scripts', function () {
    $css = TM_DIR . '/assets/css/testimonials.css';

    wp_register_style(
        'tm-testimonials',
        TM_URL . '/assets/css/testimonials.css',
        array(),
        file_exists($css) ? filemtime($css) : null
    );
});


function tm_video_meta_query()
{
    return array(
        'relation' => 'AND',
        array('key' => 'video_review', 'compare' => 'EXISTS'),
        array('key' => 'video_review', 'value' => '', 'compare' => '!='),
    );
}

function tm_get_lga_choices($require_video = true)
{
    $args = array(
        'post_type'      => 'completed-projects',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    );
    if ($require_video) {
        $args['meta_query'] = tm_video_meta_query();
    }

    $post_ids = get_posts($args);

    // An empty object_ids would return ALL terms, so stop here.
    if (! $post_ids) {
        return array();
    }

    $terms = get_terms(array(
        'taxonomy'   => TM_TAXONOMY,
        'object_ids' => $post_ids,
        'orderby'    => 'name',
    ));

    if (is_wp_error($terms)) {
        return array();
    }

    return wp_list_pluck($terms, 'name', 'slug');
}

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
 * @param string $lga          broader_lga term slug, '' for all.
 * @param int    $paged
 * @param int    $per_page
 * @param bool   $require_video
 */
function tm_build_results($lga, $paged, $per_page, $require_video = true)
{
    $args = array(
        'post_type'      => 'completed-projects', // hyphen
        'post_status'    => 'publish',
        'posts_per_page' => $per_page,
        'paged'          => $paged,
    );

    if ($require_video) {
        $args['meta_query'] = tm_video_meta_query();
    }

    if ($lga !== '') {
        $args['tax_query'] = array(
            array(
                'taxonomy' => TM_TAXONOMY,
                'field'    => 'slug',
                'terms'    => $lga,
            ),
        );
    }

    $query = new WP_Query($args);

    ob_start();

    if ($query->have_posts()) {
        echo '<div class="cp-grid">';
        while ($query->have_posts()) {
            $query->the_post();

            $post_id = get_the_ID();
            $lgas    = get_the_terms($post_id, TM_TAXONOMY);

            $testimonial = wp_trim_words(
                wp_strip_all_tags((string) get_field('customer_testimonial_text', $post_id, false)),
                30,
                '…'
            );

            $video = get_field('video_review', $post_id);
            if ($video) {
                $video = str_replace('<iframe', '<iframe loading="lazy"', $video);
            }

            $thumb = (! $video && has_post_thumbnail()) ? get_the_post_thumbnail_url($post_id, 'large') : '';

            $location = ($lgas && ! is_wp_error($lgas)) ? implode(', ', wp_list_pluck($lgas, 'name')) : '';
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
                    <?php if ($location) : ?>
                        <div class="cp-card__meta">
                            <span><?php echo esc_html($location); ?></span>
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

    $lga      = isset($_POST[TM_TAXONOMY]) ? sanitize_title(wp_unslash($_POST[TM_TAXONOMY])) : '';
    $paged    = isset($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
    $per_page = isset($_POST['per_page']) ? max(1, absint($_POST['per_page'])) : 6;
    $require  = isset($_POST['require_video']) && $_POST['require_video'] === 'yes';

    wp_send_json_success(array(
        'html' => tm_build_results($lga, $paged, $per_page, $require),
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

    // "All" pill first, then one pill per LGA.
    $choices = array('' => 'All locations') + tm_get_lga_choices($require);

    ob_start();
    ?>
    <div class="cp-wrap"
        data-per-page="<?php echo esc_attr($per_page); ?>"
        data-require-video="<?php echo $require ? 'yes' : 'no'; ?>"
        data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
        data-nonce="<?php echo esc_attr(wp_create_nonce('tm_nonce')); ?>">

        <div class="cp-filters">
            <?php foreach ($choices as $value => $label) : ?>
                <button
                    type="button"
                    class="cp-pill<?php echo (string) $value === '' ? ' is-active' : ''; ?>"
                    data-filter="<?php echo esc_attr(TM_TAXONOMY); ?>"
                    data-value="<?php echo esc_attr($value); ?>">
                    <?php echo esc_html($label); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="cp-results">
            <?php echo tm_build_results('', 1, $per_page, $require); ?>
        </div>
    </div>
<?php
    return ob_get_clean();
});
