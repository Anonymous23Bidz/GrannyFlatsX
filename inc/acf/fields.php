<?php

add_shortcode('get_acf', function ($atts) {

    $atts = shortcode_atts([
        'field'   => '',
        'post_id' => null,
    ], $atts, 'get_acf');

    if (empty($atts['field'])) {
        return '';
    }

    $keys = explode('.', $atts['field']);

    // Fetch top-level field from ACF
    $top_key = array_shift($keys);
    $data    = get_field($top_key, $atts['post_id']);

    foreach ($keys as $key) {

        if (is_array($data) && isset($data[$key])) {

            $data = $data[$key];
        } elseif (is_array($data) && is_numeric($key) && isset($data[(int) $key])) {

            $data = $data[(int) $key];
        } else {

            return '';
        }
    }

    if (is_array($data) || is_object($data)) {
        return esc_html(wp_json_encode($data));
    }

    if ($data === null || $data === '') {
        return '';
    }

    if (is_string($data) && $data !== strip_tags($data)) {
        return wp_kses_post($data);
    }

    // Normal text fields
    return esc_html($data);
});

add_shortcode('acf_dimensions', function ($atts) {
    $atts = shortcode_atts([
        'width'   => '',
        'length'  => '',
        'suffix'  => ' mm',
        'default' => 'N/A',
        'post_id' => null,
    ], $atts, 'acf_dimensions');

    $post_id = !empty($atts['post_id']) ? $atts['post_id'] : null;

    $get_value = function ($path) use ($post_id) {
        if (empty($path)) {
            return '';
        }

        $keys  = explode('.', $path);
        $value = get_field(array_shift($keys), $post_id);

        foreach ($keys as $key) {
            if (is_array($value) && array_key_exists($key, $value)) {
                $value = $value[$key];
            } else {
                return '';
            }
        }

        return is_scalar($value) ? trim((string) $value) : '';
    };

    $w = $get_value($atts['width']);
    $l = $get_value($atts['length']);

    // If either one is missing, show N/A
    if ($w === '' || $l === '') {
        return esc_html($atts['default']);
    }

    return esc_html($w . $atts['suffix'] . ' x ' . $l . $atts['suffix']);
});

add_shortcode('acf_split', function ($atts) {

    $atts = shortcode_atts([
        'field'   => '',
        'part'    => 'number',
        'post_id' => get_the_ID(),
    ], $atts, 'acf_split');

    if (empty($atts['field'])) {
        return '';
    }

    $value = get_field($atts['field'], $atts['post_id']);

    if (empty($value) || !is_scalar($value)) {
        return '';
    }

    $value = trim((string) $value);

    // Extract number and remaining text
    if (!preg_match('/^(\d+(?:\.\d+)?)\s*(.*)$/u', $value, $matches)) {
        return '';
    }

    if ($atts['part'] === 'string') {
        return esc_html(trim($matches[2]));
    }

    return esc_html($matches[1]);
});


add_shortcode('acf_calculate', function ($atts) {
    $atts = shortcode_atts([
        'width'     => '',
        'length'    => '',
        'operation' => 'multiply',
        'divisor'   => '1',
        'decimals'  => '2',
        'suffix'    => '',
        'post_id'   => get_the_ID(),
    ], $atts, 'acf_calculate');

    if (!$atts['width'] || !$atts['length']) {
        return '';
    }

    $get_value = function ($path) use ($atts) {
        $keys = explode('.', $path);
        $value = get_field(array_shift($keys), $atts['post_id']);

        foreach ($keys as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }

            $value = $value[$key];
        }

        return is_numeric($value) ? (float) $value : null;
    };

    $a = $get_value($atts['width']);
    $b = $get_value($atts['length']);
    $divisor = is_numeric($atts['divisor']) ? (float) $atts['divisor'] : 1;

    if ($a === null || $b === null || $divisor == 0) {
        return '';
    }

    switch ($atts['operation']) {
        case 'add':
            $result = $a + $b;
            break;
        case 'subtract':
            $result = $a - $b;
            break;
        case 'divide':
            if ($b == 0) {
                return '';
            }
            $result = $a / $b;
            break;
        case 'multiply':
        default:
            $result = $a * $b;
            break;
    }

    $result /= $divisor;

    return esc_html(number_format(
        $result,
        max(0, min(6, (int) $atts['decimals']))
    ) . $atts['suffix']);
});


add_shortcode('render_kuula_iframe', function () {
    $url = get_field('kuula_link');

    if (empty($url) || !is_string($url)) {
        return '';
    }

    $url = trim($url);

    if (!wp_http_validate_url($url)) {
        return '';
    }

    $host = wp_parse_url($url, PHP_URL_HOST);

    if (!in_array(strtolower($host ?? ''), ['kuula.co', 'www.kuula.co'], true)) {
        return '';
    }

    $path = wp_parse_url($url, PHP_URL_PATH);

    if (!is_string($path) || !preg_match('#^/share/(?:collection/)?[a-zA-Z0-9]+/?$#', $path)) {
        return '';
    }

    return sprintf(
        '<iframe width="100%%" height="640" frameborder="0" allow="xr-spatial-tracking; gyroscope; accelerometer" allowfullscreen scrolling="no" src="%s"></iframe>',
        esc_url($url)
    );
});

function gxf_project_heading_shortcode()
{
    $post_title = get_the_title();
    $client_name = get_field('client_name');

    $output = esc_html($post_title);

    if (!empty($client_name)) {
        $output .= ' (' . esc_html($client_name) . ')';
    }

    return $output;
}
add_shortcode('project_heading', 'gxf_project_heading_shortcode');


add_shortcode('acf_datetime', function ($atts) {

    $atts = shortcode_atts([
        'field'   => '',
        'format'  => 'F j, Y',
        'post_id' => get_the_ID(),
    ], $atts, 'acf_datetime');

    if (empty($atts['field'])) {
        return '';
    }

    $value = get_field($atts['field'], $atts['post_id'], false);

    if (empty($value)) {
        return '';
    }

    $date = false;

    $formats = [
        '!Y-m-d H:i:s',
        '!Y-m-d H:i',
        '!Ymd',
        '!Y-m-d',
    ];

    foreach ($formats as $format) {
        $date = DateTime::createFromFormat($format, $value, wp_timezone());

        if ($date !== false) {
            break;
        }
    }

    // Fallback for values such as Nov 11 at 9:00 AM.
    if (!$date) {
        try {
            $date = new DateTime($value, wp_timezone());
        } catch (Exception $e) {
            return '';
        }
    }

    return esc_html($date->format($atts['format']));
});

add_action('elementor/query/has_video_review', function ($query) {
    $meta_query = $query->get('meta_query');

    if (! is_array($meta_query)) {
        $meta_query = [];
    }

    $meta_query[] = [
        'relation' => 'AND',
        [
            'key'     => 'video_review',
            'compare' => 'EXISTS',
        ],
        [
            'key'     => 'video_review',
            'value'   => '',
            'compare' => '!=',
        ],
    ];

    $query->set('meta_query', $meta_query);
});
