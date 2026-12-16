<?php

function property_check_form_shortcode()
{

    ob_start();

?>
    <form id="property-check-form" method="post" enctype="multipart/form-data">
        <?php wp_nonce_field('property_check_form', 'property_check_nonce'); ?>

        <input type="hidden" name="property_address" id="property-address">
        <input type="hidden" name="zoning_code" id="zoning-code">
        <input type="hidden" name="zoning_name" id="zoning-name">
        <input type="hidden" name="min_lot_size" id="min-lot-size">
        <input type="hidden" name="actual_lot_size" id="actual-lot-size">
        <input type="hidden" name="lga" id="property-lga">
        <input type="hidden" name="latitude" id="property-latitude">
        <input type="hidden" name="longitude" id="property-longitude">
        <input type="hidden" name="bushfire" id="property-bushfire">
        <input type="hidden" name="flood" id="property-flood">
        <input type="hidden" name="state_heritage" id="property-state-heritage">
        <input type="hidden" name="epi_heritage" id="property-epi-heritage">

        <input type="hidden" id="property-priority" name="priority" value="Medium" readonly>
        <input type="hidden" id="property-priority-score" name="priority_score" value="0" readonly>
        <input type="hidden" name="property_lot_geometry" id="property-lot-geometry">
        <input type="hidden" name="property_lot_image" id="property-lot-image">
        <input type="hidden" name="property_lot_slope_data" id="property-lot-slope-data">
        <input type="hidden" name="property_lot_setback_path" id="property-lot-setback-path">
        <input type="hidden" name="property_lot_frontage_path" id="property-lot-frontage-path">
        <input type="hidden" name="property_data_status" id="property-data-status">

        <input type="hidden" name="title_type" id="title-type">
        <input type="hidden" name="plan_label" id="plan-label">
        <input type="hidden" name="lot_type" id="lot-type">
        <input type="hidden" name="frontage_m" id="frontage-m">
        <input type="hidden" name="battleaxe_body_ok" id="battleaxe-body-ok">
        <input type="hidden" name="laneway_width" id="laneway-width">
        <input type="hidden" name="fall_meters" id="fall-meters">
        <input type="hidden" name="fall_direction" id="fall-direction">
        <input type="hidden" name="heritage_type" id="heritage-type">
        <input type="hidden" name="acid_sulfate" id="acid-sulfate">
        <input type="hidden" name="acid_sulfate_class" id="acid-sulfate-class">
        <input type="hidden" name="environmental" id="environmental">
        <input type="hidden" name="environmental_detail" id="environmental-detail">

        <div class="gfx-wrap">
            <div class="gfx-grid">
                <section class="gfx-panel-form">
                    <div class="gfx-bars" id="gfx-bars" aria-hidden="true">
                        <div class="bar-wrapper">
                            <label class="gfx-label on">1</label>
                            <div class="gfx-bar"></div>
                            <label class="gfx-label">2</label>
                            <div class="gfx-bar"></div>
                            <label class="gfx-label">3</label>
                            <div class="gfx-bar"></div>
                            <label class="gfx-label">4</label>
                        </div>
                    </div>

                    <div class="gfx-stp active" id="s0">

                        <div class="gfx-label">
                            <label for="suburbInput">
                                Your property address
                            </label>
                        </div>

                        <div class="input-icon-wrapper">
                            <i class="fas fa-map-marker-alt input-icon"></i>
                            <input
                                type="text"
                                id="suburbInput"
                                placeholder="2 Ganton Way, Luddenham NSW"
                                autocomplete="street-address" />
                        </div>

                        <p class="gfx-err" id="e0">
                            Please enter a property address.
                        </p>
                        <button
                            type="button"
                            class="gfx-btn gfx-btn-gold"
                            id="go1">
                            Check my property
                        </button>
                        <p class="gfx-fine">
                            Free &middot; No obligation
                        </p>
                    </div>

                    <div class="gfx-stp" id="s1">
                        <div class="gfx-label" id="lbl-own">
                            Who owns it?
                        </div>
                        <div class="gfx-chips" id="own" role="group" aria-labelledby="lbl-own"></div>
                        <div class="gfx-label" id="lbl-tim">
                            When would you start?
                        </div>

                        <div class="gfx-chips" id="tim" role="group" aria-labelledby="lbl-tim"></div>
                        <p class="gfx-err" id="e1">
                            Pick one from each
                        </p>

                        <div class="gfx-row">
                            <button type="button" class="gfx-btn gfx-btn-ghost" id="back0">
                                Back
                            </button>
                            <button type="button" class="gfx-btn gfx-btn-gold" id="run">
                                Run the check
                            </button>
                        </div>
                    </div>

                    <div class="gfx-stp" id="s2">
                        <div class="gfx-label">
                            Checking council records
                        </div>

                        <div id="propertyCheckStatus" aria-live="polite"></div>

                        <p id="suburbOutput" class="gfx-err"></p>

                        <div id="retryRow" style="display:none;">
                            <button type="button" id="retryBtn">Try again</button>
                        </div>

                        <div class="gfx-row" id="retryContent" style="display:none;">
                            <button type="button" class="gfx-btn gfx-btn-ghost" id="backToStart">
                                Start Over
                            </button>
                        </div>
                    </div>

                    <div class="gfx-stp" id="s3">
                        <div class="gfx-result" id="res-block" style="display:none;">
                            <div id="property-lot-preview" class="property-lot-preview" hidden>
                                <div class="property-lot-preview-header">
                                    <h6>Property Aerial View</h6>
                                </div>

                                <div
                                    id="property-lot-map"
                                    class="property-lot-map"
                                    role="img"
                                    aria-label="Satellite aerial view showing the selected property boundary"></div>

                                <div class="gfx-source">
                                    <span>Source: NSW Planning Portal</span>

                                </div>
                            </div>

                            <div class="gfx-facts">
                                <div>
                                    <div class="gfx-fact-label"> Zoning</div>
                                    <div class="gfx-fact-value" id="res-zoning"> - </div>
                                </div>

                                <div>
                                    <div class="gfx-fact-label"> Lot size </div>
                                    <div class="gfx-fact-value" id="res-lotsize"> - </div>
                                </div>
                                <div>
                                    <div class="gfx-fact-label">Bushfire</div>
                                    <div class="gfx-fact-value" id="res-bushfire"> - </div>
                                </div>
                            </div>

                            <div class="gfx-note" id="gfx-note">
                                <p id="res-note" aria-live="polite">Checking your property result…</p>
                            </div>

                        </div>

                        <div class="gfx-label">
                            Where do we send the full report?
                        </div>

                        <div class="gfx-field">
                            <input type="text" id="nm" name="name" placeholder="Full name" autocomplete="name">
                        </div>

                        <div class="gfx-field">
                            <input type="tel" id="ph" name="phone" placeholder="Mobile" autocomplete="tel">
                        </div>

                        <div class="gfx-field">
                            <input type="email" id="em" name="email" placeholder="Email" autocomplete="email">
                        </div>
                        <div class="gfx-field mt-3">
                            <div class="gfx-label">
                                Files for a detailed report (optional)
                            </div>
                            <input
                                type="file"
                                id="property-file"
                                name="property_file"
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        </div>

                        <p class="gfx-err" id="e3">
                            Fill in all three fields
                        </p>
                        <div class="gfx-row">
                            <button type="button" class="gfx-btn gfx-btn-ghost" id="back2">
                                Back
                            </button>
                            <button type="submit" class="gfx-btn gfx-btn-blue" id="send">
                                Send my report
                            </button>
                        </div>
                        <p class="gfx-email-note">
                            Full details will be sent to your email, covering site conditions,
                            potential impacts on your build and what we'll confirm during your site inspection.
                        </p>
                    </div>

                    <div class="gfx-stp" id="s4">
                        <div class="gfx-done-wrap">
                            <div class="gfx-done-icon">
                                <i class="fa-regular fa-circle-check ti-circle-check"></i>
                            </div>
                            <div class="gfx-done-title">
                                Report on its way
                            </div>
                            <p class="gfx-done-body">
                                We'll get in touch with you.<br>
                                <a href="tel:1300950764"><strong>1300 950 764</strong></a>
                            </p>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </form>

    <script>
        window.propertyCheckAjaxUrl = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
        window.propertyCheckResultTexts = <?php echo wp_json_encode(gxf_result_texts()); ?>;
    </script>
<?php

    return ob_get_clean();
}

add_shortcode(
    'property_check_form',
    'property_check_form_shortcode'
);

add_action('wp_mail_failed', function ($error) {
    error_log('GXF EMAIL ERROR: ' . $error->get_error_message());

    $error_data = $error->get_error_data();

    if (!empty($error_data)) {
        error_log('GXF EMAIL ERROR DATA: ' . print_r($error_data, true));
    }
});

function property_check_fetch_spatial_data()
{
    if (
        !isset($_POST['property_check_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['property_check_nonce'])),
            'property_check_form'
        )
    ) {
        wp_send_json_error(['message' => 'Security check failed. Please refresh the page and try again.'], 403);
    }

    $resource = isset($_POST['resource'])
        ? sanitize_key(wp_unslash($_POST['resource']))
        : '';
    $layer = isset($_POST['layer']) ? absint($_POST['layer']) : 0;

    $services = [
        'parcel' => [
            'base_url' => 'https://portal.spatial.nsw.gov.au/server/rest/services/NSW_Land_Parcel_Property_Theme_multiCRS/FeatureServer',
            'layers'   => [8],
            'ttl'      => 30 * DAY_IN_SECONDS,
        ],
        'planning' => [
            'base_url' => 'https://mapprod3.environment.nsw.gov.au/arcgis/rest/services/ePlanning/Planning_Portal_Principal_Planning/MapServer',
            'layers'   => [16, 19, 22, 221],
            'ttl'      => DAY_IN_SECONDS,
        ],
        'hazard' => [
            'base_url' => 'https://mapprod3.environment.nsw.gov.au/arcgis/rest/services/ePlanning/Planning_Portal_Hazard/MapServer',
            'layers'   => [229, 230],
            'ttl'      => 6 * HOUR_IN_SECONDS,
        ],
        'protection' => [
            'base_url' => 'https://mapprod3.environment.nsw.gov.au/arcgis/rest/services/ePlanning/Planning_Portal_Protection/MapServer',
            'layers'   => [234, 243, 244, 245],
            'ttl'      => DAY_IN_SECONDS,
        ],
        'elevation' => [
            'base_url' => 'https://portal.spatial.nsw.gov.au/server/rest/services/NSW_Elevation_and_Depth_Theme_multiCRS/FeatureServer',
            'layers'   => [0],
            'ttl'      => 30 * DAY_IN_SECONDS,
        ],
    ];

    if (!isset($services[$resource]) || !in_array($layer, $services[$resource]['layers'], true)) {
        wp_send_json_error(['message' => 'Unsupported property-data request.'], 400);
    }

    $geometry_type = isset($_POST['geometry_type'])
        ? sanitize_text_field(wp_unslash($_POST['geometry_type']))
        : '';
    $geometry = isset($_POST['geometry']) ? wp_unslash($_POST['geometry']) : '';
    $input_sr = isset($_POST['in_sr']) ? absint($_POST['in_sr']) : 4326;

    if (!in_array($input_sr, [4326, 7844], true)) {
        wp_send_json_error(['message' => 'Unsupported spatial reference.'], 400);
    }

    if ($geometry_type === 'esriGeometryPoint') {
        $coordinates = array_map('trim', explode(',', $geometry));

        if (
            count($coordinates) !== 2 ||
            !is_numeric($coordinates[0]) ||
            !is_numeric($coordinates[1]) ||
            (float) $coordinates[0] < -180 || (float) $coordinates[0] > 180 ||
            (float) $coordinates[1] < -90 || (float) $coordinates[1] > 90
        ) {
            wp_send_json_error(['message' => 'Invalid property location.'], 400);
        }

        $geometry = (float) $coordinates[0] . ',' . (float) $coordinates[1];
    } elseif ($geometry_type === 'esriGeometryPolygon') {
        $polygon = json_decode($geometry, true);

        if (
            !is_array($polygon) ||
            empty($polygon['rings']) ||
            !is_array($polygon['rings']) ||
            strlen($geometry) > 50000
        ) {
            wp_send_json_error(['message' => 'Invalid property boundary.'], 400);
        }

        foreach ($polygon['rings'] as $ring) {
            if (!is_array($ring) || count($ring) < 4) {
                wp_send_json_error(['message' => 'Invalid property boundary.'], 400);
            }

            foreach ($ring as $point) {
                if (
                    !is_array($point) || count($point) < 2 ||
                    !is_numeric($point[0]) || !is_numeric($point[1]) ||
                    (float) $point[0] < -180 || (float) $point[0] > 180 ||
                    (float) $point[1] < -90 || (float) $point[1] > 90
                ) {
                    wp_send_json_error(['message' => 'Invalid property boundary.'], 400);
                }
            }
        }

        $geometry = wp_json_encode(['rings' => $polygon['rings']]);
    } else {
        wp_send_json_error(['message' => 'Unsupported property geometry.'], 400);
    }

    $params = [
        'geometry'     => $geometry,
        'geometryType' => $geometry_type,
        'inSR'         => $input_sr,
        'spatialRel'   => 'esriSpatialRelIntersects',
        'outFields'    => '*',
        'returnGeometry' => ($geometry_type === 'esriGeometryPoint' || in_array($resource, ['elevation', 'parcel'], true)) ? 'true' : 'false',
        'outSR'        => 7844,
        'f'            => 'json',
    ];
    $cache_key = 'property_check_spatial_' . md5($resource . $layer . wp_json_encode($params));
    $cached = get_transient($cache_key);

    if (is_array($cached)) {
        wp_send_json_success($cached);
    }

    $url = add_query_arg($params, $services[$resource]['base_url'] . '/' . $layer . '/query');
    $response = null;

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $response = wp_remote_get($url, [
            'timeout'     => 15,
            'redirection' => 2,
            'headers'     => ['Accept' => 'application/json'],
        ]);

        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) >= 200 && wp_remote_retrieve_response_code($response) < 300) {
            break;
        }

        if ($attempt < 2) {
            usleep(300000 * ($attempt + 1));
        }
    }

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) < 200 || wp_remote_retrieve_response_code($response) >= 300) {
        error_log('Property Check NSW API failure: ' . $resource . '/' . $layer);
        wp_send_json_error([
            'message' => 'NSW property records are temporarily unavailable. Please try again shortly.',
        ], 502);
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);

    if (!is_array($data) || !empty($data['error'])) {
        wp_send_json_error(['message' => 'NSW property records returned an invalid response.'], 502);
    }

    set_transient($cache_key, $data, $services[$resource]['ttl']);
    wp_send_json_success($data);
}

add_action('wp_ajax_property_check_spatial_data', 'property_check_fetch_spatial_data');
add_action('wp_ajax_nopriv_property_check_spatial_data', 'property_check_fetch_spatial_data');

function gxf_offset_latlng($lat, $lng, $east, $north)
{
    return [
        $lat + ($north / 111132),
        $lng + ($east / (111320 * cos(deg2rad($lat)))),
    ];
}

function gxf_delta_meters($a, $b)
{
    $lat0 = ($a[0] + $b[0]) / 2;
    return [
        ($b[1] - $a[1]) * 111320 * cos(deg2rad($lat0)),
        ($b[0] - $a[0]) * 111132,
    ];
}

function gxf_dashed_paths($points, $style, $dash = 2.0, $gap = 1.5)
{
    $paths = [];

    for ($i = 0; $i < count($points) - 1; $i++) {
        $a = $points[$i];
        $b = $points[$i + 1];

        list($dx, $dy) = gxf_delta_meters($a, $b);
        $len = hypot($dx, $dy);
        if ($len < 0.1) {
            continue;
        }

        $ux = $dx / $len;
        $uy = $dy / $len;

        for ($t = 0; $t < $len; $t += $dash + $gap) {
            $t_end = min($t + $dash, $len);

            $p1 = gxf_offset_latlng($a[0], $a[1], $ux * $t, $uy * $t);
            $p2 = gxf_offset_latlng($a[0], $a[1], $ux * $t_end, $uy * $t_end);

            $paths[] = $style . '|' . round($p1[0], 7) . ',' . round($p1[1], 7)
                . '|' . round($p2[0], 7) . ',' . round($p2[1], 7);
        }
    }

    return $paths;
}

function gxf_latlng_to_pixel($lat, $lng, $center_lat, $center_lng, $zoom, $scale, $image_px)
{
    $world = 256 * pow(2, $zoom);

    $project = function ($lat, $lng) use ($world) {
        $sin = sin(deg2rad($lat));
        return [
            ($lng + 180) / 360 * $world,
            (0.5 - log((1 + $sin) / (1 - $sin)) / (4 * M_PI)) * $world,
        ];
    };

    $p = $project($lat, $lng);
    $c = $project($center_lat, $center_lng);

    return [
        ($p[0] - $c[0]) * $scale + $image_px / 2,
        ($p[1] - $c[1]) * $scale + $image_px / 2,
    ];
}

function gxf_find_label_font()
{
    if (defined('GXF_LABEL_FONT_FILE') && is_readable(GXF_LABEL_FONT_FILE)) {
        return GXF_LABEL_FONT_FILE;
    }

    $upload = wp_upload_dir();
    $dir    = trailingslashit($upload['basedir']) . 'gxf-fonts';
    $file   = $dir . '/DMSans-SemiBold.ttf';

    if (is_readable($file) && filesize($file) > 10000) {
        return $file;
    }

    if (get_transient('gxf_font_download_failed')) {
        return '';
    }

    $fail = function ($reason) {
        error_log('GXF Static Maps: Google Font download failed - ' . $reason);
        set_transient('gxf_font_download_failed', 1, HOUR_IN_SECONDS);
        return '';
    };

    $css_response = wp_remote_get('https://fonts.googleapis.com/css2?family=DM+Sans:wght@600', [
        'timeout'    => 10,
        'user-agent' => 'Mozilla/5.0 (Linux; U; Android 2.2; en-us; Nexus One Build/FRF91) AppleWebKit/533.1 (KHTML, like Gecko) Version/4.0 Mobile Safari/533.1',
    ]);

    if (is_wp_error($css_response) || wp_remote_retrieve_response_code($css_response) !== 200) {
        return $fail('could not fetch the font CSS');
    }

    if (!preg_match('/url\((https:\/\/fonts\.gstatic\.com[^)]+\.ttf)\)/', wp_remote_retrieve_body($css_response), $m)) {
        return $fail('no .ttf link found in the font CSS');
    }

    $font_response = wp_remote_get($m[1], ['timeout' => 20]);

    if (is_wp_error($font_response) || wp_remote_retrieve_response_code($font_response) !== 200) {
        return $fail('could not download the font file');
    }

    $font_data = wp_remote_retrieve_body($font_response);

    if (strlen($font_data) < 10000 || !in_array(substr($font_data, 0, 4), ["\x00\x01\x00\x00", 'OTTO', 'true'], true)) {
        return $fail('downloaded file is not a valid font');
    }

    if (!wp_mkdir_p($dir) || file_put_contents($file, $font_data) === false) {
        return $fail('could not save the font to ' . $dir);
    }

    error_log('GXF Static Maps: DM Sans downloaded to ' . $file);
    return $file;
}

function gxf_overlay_slope_marks($png, $marks, $centroid, $center_lat, $center_lng, $zoom, $scale, $image_px, $crop = 1)
{
    if (empty($marks) || !function_exists('imagecreatefromstring') || !function_exists('imagepng')) {
        return $png;
    }

    $img = @imagecreatefromstring($png);
    if (!$img) {
        return $png;
    }

    imagealphablending($img, true);

    $w = imagesx($img);
    $h = imagesy($img);

    $white = imagecolorallocate($img, 255, 255, 255);
    $gold  = imagecolorallocate($img, 219, 170, 46);
    $navy  = imagecolorallocate($img, 36, 51, 87);

    $c = gxf_latlng_to_pixel($centroid[0], $centroid[1], $center_lat, $center_lng, $zoom, $scale, $image_px);

    $font_file    = gxf_find_label_font();
    $gd_info      = function_exists('gd_info') ? gd_info() : [];
    $has_freetype = !empty($gd_info['FreeType Support']);

    $use_ttf = $font_file !== ''
        && $has_freetype
        && function_exists('imagettftext')
        && function_exists('imagettfbbox');

    if ($use_ttf) {
        error_log('GXF Static Maps: using font ' . $font_file);
    } elseif (!$has_freetype) {
        error_log('GXF Static Maps: GD has no FreeType support, so DM Sans cannot be used. Ask your host to enable it.');
    } else {
        error_log('GXF Static Maps: DM Sans could not be loaded, using the built-in font. See the earlier "Google Font download failed" log line.');
    }

    foreach ($marks as $mark) {
        list($x, $y) = gxf_latlng_to_pixel($mark['lat'], $mark['lng'], $center_lat, $center_lng, $zoom, $scale, $image_px);

        imagefilledellipse($img, (int) $x, (int) $y, 30, 30, $white);
        imagefilledellipse($img, (int) $x, (int) $y, 20, 20, $gold);

        $text = $mark['label'];
        $ss   = 4;
        $pad  = 16;

        if ($use_ttf) {
            $font_px  = 24;
            $ref      = imagettfbbox(100, 0, $font_file, 'Hg');
            $ref_h    = max(1, $ref[1] - $ref[7]);
            $size_big = 100 * ($font_px * $ss) / $ref_h;
            $ratio    = $size_big / 100;
            $asc      = -$ref[7] * $ratio;
            $desc     = $ref[1] * $ratio;
            $tb       = imagettfbbox($size_big, 0, $font_file, $text);

            $lw = (int) ceil(($tb[2] - $tb[0]) / $ss + $pad * 2);
            $lh = (int) ceil($font_px + 20);
        } else {
            $font       = 5;
            $text_scale = 1.5;
            $tw         = imagefontwidth($font) * strlen($text) + 8;
            $th         = imagefontheight($font) + 6;

            $lw = (int) ceil($tw * $text_scale + $pad * 2);
            $lh = (int) ceil($th * $text_scale);
        }

        $radius = min(24, $lh / 2);

        $dx  = $x - $c[0];
        $dy  = $y - $c[1];
        $len = hypot($dx, $dy) ?: 1;

        $lx = $x + ($dx / $len) * ($lw / 2 + 26) - $lw / 2;
        $ly = $y + ($dy / $len) * ($lh / 2 + 26) - $lh / 2;

        $mx = (int) round($w * (1 - $crop) / 2);
        $my = (int) round($h * (1 - $crop) / 2);

        $lx = (int) max($mx + 6, min($w - $mx - $lw - 6, $lx));
        $ly = (int) max($my + 6, min($h - $my - $lh - 6, $ly));

        $region = imagecreatetruecolor($lw, $lh);
        imagecopy($region, $img, 0, 0, $lx, $ly, $lw, $lh);

        $bw  = $lw * $ss;
        $bh  = $lh * $ss;
        $big = imagecreatetruecolor($bw, $bh);
        imagecopyresampled($big, $region, 0, 0, 0, 0, $bw, $bh, $lw, $lh);

        $big_white = imagecolorallocate($big, 255, 255, 255);
        $r  = (int) round($radius * $ss);
        $d  = $r * 2;

        imagefilledrectangle($big, $r, 0, $bw - $r - 1, $bh - 1, $big_white);
        imagefilledrectangle($big, 0, $r, $bw - 1, $bh - $r - 1, $big_white);
        imagefilledellipse($big, $r, $r, $d, $d, $big_white);
        imagefilledellipse($big, $bw - $r - 1, $r, $d, $d, $big_white);
        imagefilledellipse($big, $r, $bh - $r - 1, $d, $d, $big_white);
        imagefilledellipse($big, $bw - $r - 1, $bh - $r - 1, $d, $d, $big_white);

        if ($use_ttf) {
            $big_navy = imagecolorallocate($big, 36, 51, 87);
            $baseline = (int) round($bh / 2 + ($asc - $desc) / 2);

            imagettftext($big, $size_big, 0, (int) round($pad * $ss - $tb[0]), $baseline, $big_navy, $font_file, $text);
        } else {
            $tmp = imagecreatetruecolor($tw, $th);
            imagefill($tmp, 0, 0, imagecolorallocate($tmp, 255, 255, 255));
            imagestring($tmp, $font, 4, 3, $text, imagecolorallocate($tmp, 36, 51, 87));
            imagecopyresized($big, $tmp, $pad * $ss, 0, 0, 0, (int) round($tw * $text_scale * $ss), (int) round($th * $text_scale * $ss), $tw, $th);
            imagedestroy($tmp);
        }

        imagecopyresampled($region, $big, 0, 0, 0, 0, $lw, $lh, $bw, $bh);
        imagecopy($img, $region, $lx, $ly, 0, 0, $lw, $lh);

        imagedestroy($big);
        imagedestroy($region);
    }

    ob_start();
    imagepng($img);
    $out = ob_get_clean();
    imagedestroy($img);

    return $out ?: $png;
}

function gxf_crop_zoom($png, $factor)
{
    if ($factor >= 1 || !function_exists('imagecreatefromstring') || !function_exists('imagecrop')) {
        return $png;
    }

    $img = @imagecreatefromstring($png);
    if (!$img) {
        return $png;
    }

    $w  = imagesx($img);
    $h  = imagesy($img);
    $cw = (int) round($w * $factor);
    $ch = (int) round($h * $factor);

    $crop = imagecrop($img, [
        'x'      => (int) (($w - $cw) / 2),
        'y'      => (int) (($h - $ch) / 2),
        'width'  => $cw,
        'height' => $ch,
    ]);
    imagedestroy($img);

    if (!$crop) {
        return $png;
    }

    ob_start();
    imagepng($crop);
    $out = ob_get_clean();
    imagedestroy($crop);

    return $out ?: $png;
}

function gxf_property_check_generate_lot_image($geometry_json, $setback_json = '', $slope_json = '', $frontage_json = '')
{
    if (!defined('GOOGLE_MAPS_API_KEY') || empty(GOOGLE_MAPS_API_KEY)) {
        error_log('GXF Static Maps: Google Maps API key is missing.');
        return '';
    }

    if (empty($geometry_json)) {
        error_log('GXF Static Maps: Geometry is empty.');
        return '';
    }

    $geometry = json_decode($geometry_json, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('GXF Static Maps: Invalid geometry JSON - ' . json_last_error_msg());
        return '';
    }

    if (empty($geometry['rings'][0]) || !is_array($geometry['rings'][0])) {
        error_log('GXF Static Maps: No polygon rings found.');
        return '';
    }

    $scale       = 2;
    $size        = 640;
    $image_px    = $size * $scale;

    $coordinates = [];
    $lat_total = 0;
    $lng_total = 0;
    $count = 0;
    $min_lat = $min_lng = INF;
    $max_lat = $max_lng = -INF;

    foreach ($geometry['rings'][0] as $point) {
        if (!is_array($point) || !isset($point[0], $point[1]) || !is_numeric($point[0]) || !is_numeric($point[1])) {
            continue;
        }

        $lng = (float) $point[0];
        $lat = (float) $point[1];

        if ($lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
            continue;
        }

        $coordinates[] = round($lat, 7) . ',' . round($lng, 7);
        $lat_total += $lat;
        $lng_total += $lng;
        $count++;

        $min_lat = min($min_lat, $lat);
        $max_lat = max($max_lat, $lat);
        $min_lng = min($min_lng, $lng);
        $max_lng = max($max_lng, $lng);
    }

    if ($count < 3) {
        error_log('GXF Static Maps: Not enough valid polygon coordinates. Count: ' . $count);
        return '';
    }

    $centroid = [$lat_total / $count, $lng_total / $count];

    $paths       = [];
    $slope_marks = [];

    $paths[] = 'color:0xffffffff|weight:3|fillcolor:0xffffff40|' . implode('|', $coordinates);

    if (!empty($setback_json)) {
        $setback = json_decode($setback_json, true);

        if (is_array($setback) && count($setback) >= 3) {
            $setback_points = [];

            foreach ($setback as $p) {
                if (isset($p['lat'], $p['lng']) && is_numeric($p['lat']) && is_numeric($p['lng'])) {
                    $setback_points[] = [(float) $p['lat'], (float) $p['lng']];
                }
            }

            if (count($setback_points) >= 3) {
                $paths = array_merge(
                    $paths,
                    gxf_dashed_paths($setback_points, 'color:0x29a3ffff|weight:2')
                );
            }
        }
    }

    if (!empty($slope_json)) {
        $slope = json_decode($slope_json, true);

        if (
            is_array($slope) &&
            isset($slope['highest']['lat'], $slope['highest']['lng'], $slope['lowest']['lat'], $slope['lowest']['lng'])
        ) {
            $from = [(float) $slope['highest']['lat'], (float) $slope['highest']['lng']];
            $to   = [(float) $slope['lowest']['lat'],  (float) $slope['lowest']['lng']];

            list($dx, $dy) = gxf_delta_meters($from, $to);
            $dist = hypot($dx, $dy);

            if ($dist > 1) {
                $ux = $dx / $dist;
                $uy = $dy / $dist;

                $padding = min(5, $dist * 0.2);

                $start = gxf_offset_latlng($from[0], $from[1], $ux * $padding, $uy * $padding);
                $tip   = gxf_offset_latlng($to[0], $to[1], -$ux * $padding, -$uy * $padding);

                $head_len  = min(3, $dist * 0.25);
                $head_half = $head_len / 2;
                $px = -$uy;
                $py = $ux;

                $base  = gxf_offset_latlng($tip[0], $tip[1], -$ux * $head_len, -$uy * $head_len);
                $left  = gxf_offset_latlng($base[0], $base[1], $px * $head_half, $py * $head_half);
                $right = gxf_offset_latlng($base[0], $base[1], -$px * $head_half, -$py * $head_half);

                $fmt = function ($p) {
                    return round($p[0], 7) . ',' . round($p[1], 7);
                };

                $paths[] = 'color:0x43d729ff|weight:3|' . $fmt($start) . '|' . $fmt($base);

                $paths[] = 'color:0x43d729ff|weight:1|fillcolor:0x43d729ff|'
                    . $fmt($tip) . '|' . $fmt($left) . '|' . $fmt($right) . '|' . $fmt($tip);

                $high_elev = isset($slope['highest']['elevation']) ? (float) $slope['highest']['elevation'] : null;
                $low_elev  = isset($slope['lowest']['elevation']) ? (float) $slope['lowest']['elevation'] : null;

                $slope_marks[] = [
                    'lat'   => $from[0],
                    'lng'   => $from[1],
                    'label' => 'High' . ($high_elev !== null ? ' ' . number_format($high_elev, 2) . ' m' : ''),
                ];
                $slope_marks[] = [
                    'lat'   => $to[0],
                    'lng'   => $to[1],
                    'label' => 'Low' . ($low_elev !== null ? ' ' . number_format($low_elev, 2) . ' m' : ''),
                ];
            }
        }
    }

    foreach ($slope_marks as $m) {
        $min_lat = min($min_lat, $m['lat']);
        $max_lat = max($max_lat, $m['lat']);
        $min_lng = min($min_lng, $m['lng']);
        $max_lng = max($max_lng, $m['lng']);
    }

    $center_lat = ($min_lat + $max_lat) / 2;
    $center_lng = ($min_lng + $max_lng) / 2;
    $center     = $center_lat . ',' . $center_lng;

    $fill     = 0.78;
    $min_zoom = 16;
    $max_zoom = 20;
    $zoom     = $min_zoom;

    for ($z = $max_zoom; $z >= $min_zoom; $z--) {
        $nw = gxf_latlng_to_pixel($max_lat, $min_lng, $center_lat, $center_lng, $z, 1, 0);
        $se = gxf_latlng_to_pixel($min_lat, $max_lng, $center_lat, $center_lng, $z, 1, 0);

        if (abs($se[0] - $nw[0]) <= $size * $fill && abs($se[1] - $nw[1]) <= $size * $fill) {
            $zoom = $z;
            break;
        }
    }

    $nw = gxf_latlng_to_pixel($max_lat, $min_lng, $center_lat, $center_lng, $zoom, 1, 0);
    $se = gxf_latlng_to_pixel($min_lat, $max_lng, $center_lat, $center_lng, $zoom, 1, 0);

    $bbox_frac   = max(abs($se[0] - $nw[0]), abs($se[1] - $nw[1])) / $size;
    $crop_factor = min(0.95, max(0.5, $bbox_frac + 0.06 + (!empty($slope_marks) ? 0.12 : 0)));

    $query = http_build_query([
        'center'  => $center,
        'zoom'    => $zoom,
        'size'    => $size . 'x' . $size,
        'scale'   => $scale,
        'maptype' => 'satellite',
        'key'     => GOOGLE_MAPS_API_KEY,
    ]);

    foreach ($paths as $p) {
        $query .= '&path=' . rawurlencode($p);
    }

    $url = 'https://maps.googleapis.com/maps/api/staticmap?' . $query;

    if (strlen($url) > 16000) {
        error_log('GXF Static Maps: URL too long (' . strlen($url) . '), dropping overlays.');
        $url = add_query_arg([
            'center'  => $center,
            'zoom'    => $zoom,
            'size'    => $size . 'x' . $size,
            'scale'   => $scale,
            'maptype' => 'satellite',
            'path'    => $paths[0],
            'key'     => GOOGLE_MAPS_API_KEY,
        ], 'https://maps.googleapis.com/maps/api/staticmap');
    }

    $response = wp_remote_get($url, ['timeout' => 25]);

    if (is_wp_error($response)) {
        error_log('GXF lot image error: ' . $response->get_error_message());
        return '';
    }

    $status       = wp_remote_retrieve_response_code($response);
    $body         = wp_remote_retrieve_body($response);
    $content_type = wp_remote_retrieve_header($response, 'content-type');

    if ($status !== 200 || empty($body) || strpos((string) $content_type, 'image/') !== 0) {
        error_log('GXF Static Maps HTTP Status: ' . $status);
        error_log('GXF Static Maps Content-Type: ' . $content_type);
        error_log('GXF Static Maps Response: ' . substr($body, 0, 1000));
        return '';
    }

    if (!empty($slope_marks)) {
        $body = gxf_overlay_slope_marks(
            $body,
            $slope_marks,
            $centroid,
            $center_lat,
            $center_lng,
            $zoom,
            $scale,
            $image_px,
            $crop_factor
        );
    }

    $body = gxf_crop_zoom($body, $crop_factor);

    if (strlen($body) > 5 * 1024 * 1024) {
        error_log('GXF lot image exceeds the 5MB limit.');
        return '';
    }

    return 'data:image/png;base64,' . base64_encode($body);
}

function gxf_zone_result($code)
{
    $zone = strtoupper(trim((string) $code));

    $groups = [
        ['group' => 'CDC zones',    'result' => 'Can go to the CDC checks', 'reason' => 'ZONE_CDC',        'zones' => ['R1', 'R2', 'R3', 'R4']],
        ['group' => 'DA zones',     'result' => 'DA PATHWAY',               'reason' => 'ZONE_DA',         'zones' => ['R5', 'RU1', 'RU2', 'RU4', 'RU5', 'C4']],
        ['group' => 'Not suitable', 'result' => 'NOT SUITABLE',             'reason' => 'ZONE_PROHIBITED', 'zones' => ['C1', 'C2', 'C3', 'E2', 'E3', 'E4', 'E5', 'IN1', 'IN2', 'IN3', 'RE1', 'RE2', 'SP1', 'SP2', 'SP3', 'SP4', 'SP5', 'W1', 'W2', 'W3', 'W4']],
    ];

    if ($zone === '') {
        return ['group' => 'Not covered', 'result' => 'SITE VISIT NEEDED', 'reason' => 'MISSING_zone'];
    }

    foreach ($groups as $g) {
        if (in_array($zone, $g['zones'], true)) {
            return ['group' => $g['group'], 'result' => $g['result'], 'reason' => $g['reason']];
        }
    }

    return ['group' => 'Not covered', 'result' => 'SITE VISIT NEEDED', 'reason' => 'ZONE_NOT_COVERED'];
}

function gxf_decision(array $i)
{
    $reasons = [];
    $add = function ($step, $result, $code) use (&$reasons) {
        $reasons[] = ['step' => $step, 'result' => $result, 'code' => $code];
    };
    $num = function ($v) {
        return ($v === null || $v === '' || !is_numeric($v)) ? null : (float) $v;
    };

    $lot_size = $num($i['lot_size']) === null ? null : (int) round($num($i['lot_size']));
    $frontage = $num($i['frontage']) === null ? null : round($num($i['frontage']), 1);
    $laneway  = $num($i['laneway_width']) === null ? null : round($num($i['laneway_width']), 1);
    $fall     = $num($i['fall']) === null ? null : round($num($i['fall']), 2);

    $zone      = strtoupper(trim((string) $i['zone']));
    $zone_info = gxf_zone_result($zone);
    $lot_type  = (string) $i['lot_type'];

    if (empty($i['has_boundary'])) {
        $add(1, 'SITE VISIT NEEDED', 'MISSING_lot_boundary');
    }
    if ($lot_size === null) {
        $add(1, 'SITE VISIT NEEDED', 'MISSING_lot_size');
    }
    if ($zone === '') {
        $add(1, 'SITE VISIT NEEDED', 'MISSING_zone');
    }

    if ($zone_info['group'] === 'Not suitable') {
        $add(2, 'NOT SUITABLE', 'ZONE_PROHIBITED');
    }
    if ($i['title_type'] === 'Strata' || $i['title_type'] === 'Community') {
        $add(3, 'NOT SUITABLE', 'TITLE_STRATA');
    }
    if ($lot_size !== null && $lot_size < 300) {
        $add(4, 'NOT SUITABLE', 'LOT_UNDER_300');
    }
    if ($zone !== '' && $zone_info['group'] === 'Not covered') {
        $add(5, 'SITE VISIT NEEDED', 'ZONE_NOT_COVERED');
    }

    if ($zone_info['group'] === 'DA zones') {
        $add(6, 'DA PATHWAY', 'ZONE_DA');
    }
    if ($lot_size !== null && $lot_size < 450) {
        $add(7, 'DA PATHWAY', 'LOT_UNDER_450');
    }
    if ($lot_type !== 'Battle-axe' && $frontage !== null && $frontage < 12) {
        $add(8, 'DA PATHWAY', 'FRONTAGE_UNDER_12');
    }
    if ($lot_type === 'Battle-axe' && ($i['battleaxe_ok'] === 'No' || ($laneway !== null && $laneway < 3))) {
        $add(9, 'DA PATHWAY', 'BATTLEAXE_FAIL');
    }
    if ($i['heritage'] === 'Item' || $i['heritage'] === 'Conservation area') {
        $add(10, 'DA PATHWAY', 'HERITAGE');
    }
    if ($i['environmental'] === 'Flagged') {
        $add(11, 'DA PATHWAY', 'ENV_SENSITIVE');
    }

    if ($i['flood'] === 'Flagged') {
        $add(12, 'CDC WITH CHECKS', 'FLOOD_CHECK');
    }
    if ($i['bushfire'] === 'Flagged') {
        $add(13, 'CDC WITH CHECKS', 'BAL_CERT_NEEDED');
    }
    if ($i['acid_sulfate'] === 'Flagged') {
        $add(14, 'CDC WITH CHECKS', 'ASS_CHECK');
    }

    if (empty($reasons)) {
        $add(15, 'CDC PATHWAY', 'CDC_OK');
    }

    $result = $reasons[0]['result'];

    $flags = [];
    $notes = [];
    if ($result !== 'NOT SUITABLE') {
        if ($fall !== null && $fall > 1.0) {
            $flags[] = 'SLOPE';
            $notes[] = 'The rear build area falls ' . number_format($fall, 1) . ' m. This may need extra footings.';
        }
        if (in_array($i['fall_direction'], ['To rear', 'To side', 'Flat'], true)) {
            $flags[] = 'DRAINAGE_RISK';
            $notes[] = 'The land ' . ($i['fall_direction'] === 'Flat' ? 'is flat' : 'falls ' . strtolower($i['fall_direction']))
                . ', so drainage work (an easement, pump or absorption trench) may be needed.';
        }
        if ($i['bushfire'] === 'Flagged') {
            $flags[] = 'BUSHFIRE_BUILD';
            $notes[] = 'The property is in a bushfire prone area, so bushfire (BAL) construction costs may apply.';
        }
    }

    if ($result === 'CDC PATHWAY') {
        $priority = empty($flags) ? 'P1' : 'P2';
    } elseif ($result === 'CDC WITH CHECKS') {
        $priority = 'P2';
    } elseif ($result === 'DA PATHWAY') {
        $priority = 'P3';
    } elseif ($result === 'SITE VISIT NEEDED') {
        $priority = 'P4';
    } else {
        $priority = 'X';
    }

    $unknown = function ($v) {
        return $v === '' || $v === null || $v === 'Unknown';
    };
    $confirm = [];
    if ($i['title_type'] === '') {
        $confirm[] = 'Title type';
    }
    if ($lot_type === '') {
        $confirm[] = 'Lot type (treated as Standard)';
    }
    if ($frontage === null) {
        $confirm[] = 'Frontage';
    }
    if ($lot_type === 'Battle-axe') {
        if ($i['battleaxe_ok'] === '') {
            $confirm[] = 'Battle-axe body size (12 m x 12 m)';
        }
        if ($laneway === null) {
            $confirm[] = 'Laneway width';
        }
    }
    if ($fall === null) {
        $confirm[] = 'Fall in the rear build area';
    }
    if ($i['fall_direction'] === '') {
        $confirm[] = 'Fall direction';
    }
    if ($unknown($i['bushfire'])) {
        $confirm[] = 'Bushfire overlay';
    }
    if ($unknown($i['flood'])) {
        $confirm[] = 'Flood overlay';
    }
    if ($unknown($i['heritage'])) {
        $confirm[] = 'Heritage overlay';
    }
    if ($unknown($i['acid_sulfate'])) {
        $confirm[] = 'Acid sulfate soils overlay';
    }
    if ($unknown($i['environmental'])) {
        $confirm[] = 'Environmental overlay';
    }
    $confirm[] = 'Access width';
    $confirm[] = 'Existing secondary dwelling';
    $confirm[] = 'Drainage easement';
    if ($i['bushfire'] === 'Flagged') {
        $confirm[] = 'BAL rating (needs a BAL certificate)';
    }

    $matched_steps = array_column($reasons, 'step');

    $missing = [];
    if (empty($i['has_boundary'])) {
        $missing[] = 'lot_boundary';
    }
    if ($lot_size === null) {
        $missing[] = 'lot_size';
    }
    if ($zone === '') {
        $missing[] = 'zone';
    }

    $shown = function ($v, $suffix = '') {
        return ($v === null || $v === '') ? 'not fetched' : $v . $suffix;
    };
    $zone_text = $zone === '' ? 'Zone not fetched' : 'Zone ' . $zone . ' is in the ' . $zone_info['group'] . ' group';
    $type_text = $lot_type === '' ? 'Standard' : $lot_type;

    $rows = [
        [1, 'SITE VISIT NEEDED', $missing ? 'Not fetched: ' . str_replace('_', ' ', implode(', ', $missing)) : 'Boundary, lot size and zone fetched', $missing ? implode(', ', array_map(function ($m) {
            return 'MISSING_' . $m;
        }, $missing)) : '-'],
        [2, 'NOT SUITABLE', $zone_text, 'ZONE_PROHIBITED'],
        [3, 'NOT SUITABLE', 'Title type: ' . $shown($i['title_type']), 'TITLE_STRATA'],
        [4, 'NOT SUITABLE', 'Lot size ' . $shown($lot_size, ' m2') . ' (limit: under 300)', 'LOT_UNDER_300'],
        [5, 'SITE VISIT NEEDED', $zone_text, 'ZONE_NOT_COVERED'],
        [6, 'DA PATHWAY', $zone_text, 'ZONE_DA'],
        [7, 'DA PATHWAY', 'Lot size ' . $shown($lot_size, ' m2') . ' (limit: under 450)', 'LOT_UNDER_450'],
        [8, 'DA PATHWAY', $lot_type === 'Battle-axe' ? 'Battle-axe lot (frontage rule skipped)' : 'Frontage ' . $shown($frontage, ' m') . ' (limit: under 12)', 'FRONTAGE_UNDER_12'],
        [9, 'DA PATHWAY', $lot_type === 'Battle-axe' ? 'Battle-axe: body 12x12 ' . $shown($i['battleaxe_ok']) . ', laneway ' . $shown($laneway, ' m') . ' (limit: 3)' : 'Not battle-axe (lot type: ' . $type_text . ')', 'BATTLEAXE_FAIL'],
        [10, 'DA PATHWAY', 'Heritage: ' . $shown($i['heritage']), 'HERITAGE'],
        [11, 'DA PATHWAY', 'Environmental: ' . $shown($i['environmental']), 'ENV_SENSITIVE'],
        [12, 'CDC WITH CHECKS', 'Flood: ' . $shown($i['flood']), 'FLOOD_CHECK'],
        [13, 'CDC WITH CHECKS', 'Bushfire: ' . $shown($i['bushfire']), 'BAL_CERT_NEEDED'],
        [14, 'CDC WITH CHECKS', 'Acid sulfate soils: ' . $shown($i['acid_sulfate']), 'ASS_CHECK'],
        [15, 'CDC PATHWAY', in_array(15, $matched_steps, true) ? 'No earlier step matched' : 'Not reached (an earlier step matched)', 'CDC_OK'],
    ];

    $pass_labels = [
        1  => 'DATA COMPLETE',
        2  => 'SUITABLE',
        3  => 'SUITABLE',
        4  => 'SUITABLE',
        5  => 'ZONE COVERED',
        6  => 'NO DA TRIGGER',
        7  => 'NO DA TRIGGER',
        8  => 'NO DA TRIGGER',
        9  => 'NO DA TRIGGER',
        10 => 'NO DA TRIGGER',
        11 => 'NO DA TRIGGER',
        12 => 'NO CHECK NEEDED',
        13 => 'NO CHECK NEEDED',
        14 => 'NO CHECK NEEDED',
        15 => 'NOT REACHED',
    ];

    $evaluation = [];
    foreach ($rows as $r) {
        $hit = in_array($r[0], $matched_steps, true);
        $evaluation[] = [
            'step'    => $r[0],
            'result'  => $hit ? $r[1] : $pass_labels[$r[0]],
            'trigger' => $r[2],
            'code'    => $hit ? $r[3] : '-',
            'matched' => $hit,
        ];
    }

    $wording = [
        'CDC PATHWAY'       => 'Good news. Your property may suit a fast-track approval.',
        'CDC WITH CHECKS'   => 'Your property may suit a fast-track approval. We will confirm one or more items at your free site visit.',
        'DA PATHWAY'        => 'Your property may suit a granny flat through a council application.',
        'SITE VISIT NEEDED' => 'Some information about your property was not available online, so we could not complete the check. A member of our sales team will contact you about your site and arrange a free visit.',
        'NOT SUITABLE'      => 'A standard granny flat may not suit this property. Call us to talk through other options.',
    ];

    return [
        'result'        => $result,
        'customer_text' => $wording[$result],
        'reasons'       => array_column($reasons, 'code'),
        'steps'         => array_column($reasons, 'step'),
        'evaluation'    => $evaluation,
        'flags'         => $flags,
        'notes'         => $notes,
        'priority'      => $priority,
        'confirm'       => $confirm,
        'lot_size'      => $lot_size,
    ];
}

function gxf_result_texts()
{
    return [
        'CDC PATHWAY'       => 'Your property appears to meet the main rules for fast-track approval (a Complying Development Certificate, or CDC). A private certifier approves it against fixed rules, with no council application. This usually means a faster approval and lower approval costs.',
        'CDC WITH CHECKS'   => 'Your property appears to meet the main rules for fast-track approval (CDC). One or more items need a closer look, as explained below. These do not usually stop a granny flat, but they may add a report or some building cost.',
        'DA PATHWAY'        => 'Your property does not meet all the fast-track rules, but a granny flat may still be approved through a council application (DA). A DA usually takes longer and costs more in council fees and reports. We manage the DA for you.',
        'SITE VISIT NEEDED' => 'This does not mean your property is unsuitable. Some key information was not available online, so we could not finish the check. Our team will contact you to arrange a free site visit.',
        'NOT SUITABLE'      => 'Based on public information, a standard granny flat may not suit this property. Call us to talk through other options.',
    ];
}

/**
 * Builds the customer-facing wording for the PDF, following the
 * "Eligibility check report wording library".
 *
 * Returns:
 *   result      string  - section 1 (one only)
 *   why         array   - section 2 (every row that is true)
 *   site_notes  array   - section 3 (skipped for NOT SUITABLE)
 *   site_visit  array   - section 4 (always-lines + any missing field)
 */
function gxf_report_wording(array $i, array $decision)
{
    // The library says "show every one that is true". That can print
    // "a council application is needed" on a NOT SUITABLE report (e.g. a 250 m2 lot).
    // Set to true to only show reasons from the same tier as the final result.
    $top_tier_only = false;

    $codes  = $decision['reasons'];
    $result = $decision['result'];
    $has    = function ($c) use ($codes) {
        return in_array($c, $codes, true);
    };

    $zone     = strtoupper(trim((string) $i['zone']));
    $lot_size = $decision['lot_size'] !== null ? number_format($decision['lot_size']) : '';
    $frontage = is_numeric($i['frontage']) ? round((float) $i['frontage'], 1) : null;
    $fall     = is_numeric($i['fall']) ? round((float) $i['fall'], 2) : null;

    /* 1. Result */
    $results = gxf_result_texts();

    /* 2. Why (library order) */
    $why = [];
    $add = function ($text, $tier) use (&$why) {
        $why[] = ['text' => $text, 'tier' => $tier];
    };

    if ($has('ZONE_PROHIBITED')) {
        $add('Your property is zoned ' . $zone . '. Granny flats are not allowed in this zone.', 'NOT SUITABLE');
    }
    if ($has('TITLE_STRATA')) {
        $add('Your property is on a strata or community title. Land is shared with other owners, so a standard granny flat is usually not possible.', 'NOT SUITABLE');
    }
    if ($has('LOT_UNDER_300')) {
        $add('Your lot is about ' . $lot_size . ' m². This is too small to fit a standard granny flat with the required space around it.', 'NOT SUITABLE');
    }
    if ($has('ZONE_NOT_COVERED')) {
        $add('Your property is zoned ' . $zone . '. Granny flats in this zone depend on council\'s local rules, so our team will check them for you.', 'SITE VISIT NEEDED');
    }
    foreach (['lot_boundary' => 'lot boundary', 'lot_size' => 'lot size', 'zone' => 'zone'] as $key => $label) {
        if ($has('MISSING_' . $key)) {
            $add('We could not find your ' . $label . ' online. We will confirm it at your free site visit.', 'SITE VISIT NEEDED');
        }
    }
    if ($has('ZONE_DA')) {
        $add('Your property is zoned ' . $zone . '. Fast-track approval does not cover this zone, so a council application is needed.', 'DA PATHWAY');
    }
    if ($has('LOT_UNDER_450')) {
        $add('Your lot is about ' . $lot_size . ' m². Fast-track approval needs at least 450 m², so a council application is needed.', 'DA PATHWAY');
    }
    if ($has('FRONTAGE_UNDER_12')) {
        $add('Your lot is about ' . $frontage . ' m wide at the street. Fast-track approval needs at least 12 m, so a council application is needed.', 'DA PATHWAY');
    }
    if ($has('BATTLEAXE_FAIL')) {
        $add('Your battle-axe lot is too small or its driveway strip is under 3 m wide, so a council application is needed. A narrow driveway may also add build cost.', 'DA PATHWAY');
    }
    if ($has('HERITAGE')) {
        $add('Your property has a heritage listing. A council application is needed, and council may set rules on the design and materials.', 'DA PATHWAY');
    }
    if ($has('ENV_SENSITIVE')) {
        $add('Your property is in an environmentally sensitive area. A council application is needed, and an environmental report may be required.', 'DA PATHWAY');
    }

    if ($top_tier_only) {
        $why = array_values(array_filter($why, function ($w) use ($result) {
            return $w['tier'] === $result;
        }));
    }

    /* 3. Site notes (skipped for NOT SUITABLE) */
    $notes = [];
    if ($result !== 'NOT SUITABLE') {
        if ($i['flood'] === 'Flagged') {
            $notes[] = 'Part of your property is mapped as flood-prone. The floor may need to sit higher than usual, which can add cost for a raised slab or piers.';
        }
        if ($i['acid_sulfate'] === 'Flagged') {
            $notes[] = 'Your property may have acid sulfate soils. A soil test may be needed before digging, which can add some cost to the footings.';
        }
        if ($i['bushfire'] === 'Flagged') {
            $notes[] = 'Your property is in a bushfire-prone area. A bushfire assessment sets the building standard. Higher ratings need ember screens, toughened glass and fire-resistant materials, which add cost.';
        }
        if ($fall !== null && $fall > 1.0) {
            $notes[] = 'The rear yard falls about ' . number_format($fall, 1) . ' m. This may need extra footings, a retaining wall or some cut and fill, which can add cost.';
        }
        if (in_array($i['fall_direction'], ['To rear', 'To side'], true)) {
            $notes[] = 'Your land falls away from the street, so roof water may not drain to the street by gravity. A pump, absorption trench or drainage easement may be needed, which can add cost and time.';
        }
        if ($i['fall_direction'] === 'Flat') {
            $notes[] = 'Your land is very flat, so roof water may not drain by gravity. A pump or absorption trench may be needed, which can add some cost.';
        }
        if (!$notes) {
            $notes[] = 'We found no slope, drainage or bushfire issues in the online data. Your site looks straightforward to build on.';
        }
    }

    /* 4. We confirm at your site visit */
    $visit = [
        'Side access: we check machinery and materials can reach the back yard.',
        'Existing buildings: we check for an existing granny flat, as only one is allowed.',
        'Easements: we check for drainage or sewer easements, as we cannot build over them.',
    ];

    $always = ['Access width', 'Existing secondary dwelling', 'Drainage easement'];
    foreach ($decision['confirm'] as $item) {
        if (in_array($item, $always, true) || strpos($item, 'BAL rating') === 0) {
            continue;
        }
        $field   = preg_replace('/\s*\(.*\)$/', '', $item);
        $visit[] = $field . ': this was not available online, so we will check it on site.';
    }

    return [
        'result'     => $results[$result],
        'why'        => array_column($why, 'text'),
        'site_notes' => $notes,
        'site_visit' => $visit,
    ];
}

function gxf_email_label($s)
{
    $s = ucwords(strtolower(str_replace('_', ' ', (string) $s)));

    return preg_replace_callback('/\b(Cdc|Da|Bal|Ass|Lga|Nsw|Epi)\b/', function ($m) {
        return strtoupper($m[1]);
    }, $s);
}

function gxf_pdf_text($s)
{
    $out = @iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $s);
    return $out !== false ? $out : (string) $s;
}

function gxf_pdf_logo_path()
{
    $dir    = get_stylesheet_directory() . '/assets/images/';
    $png    = $dir . 'GFX-logo-white.png';
    $webp   = $dir . 'GFX-logo-white.webp';

    if (is_readable($png)) {
        return $png;
    }

    if (!is_readable($webp) || !function_exists('imagecreatefromwebp')) {
        error_log('GXF PDF: logo not available (missing file or GD without WebP support).');
        return '';
    }

    $upload = wp_upload_dir();
    $cache_dir = trailingslashit($upload['basedir']) . 'gxf-cache';
    $cache = $cache_dir . '/GFX-logo-white-pdf.png';

    if (is_readable($cache) && filemtime($cache) >= filemtime($webp)) {
        return $cache;
    }

    $src = @imagecreatefromwebp($webp);
    if (!$src || !wp_mkdir_p($cache_dir)) {
        error_log('GXF PDF: could not convert the WebP logo to PNG.');
        return '';
    }

    $w = imagesx($src);
    $h = imagesy($src);

    $flat = imagecreatetruecolor($w, $h);
    imagefill($flat, 0, 0, imagecolorallocate($flat, 42, 50, 75));
    imagealphablending($flat, true);
    imagecopy($flat, $src, 0, 0, 0, 0, $w, $h);

    $saved = imagepng($flat, $cache);

    imagedestroy($src);
    imagedestroy($flat);

    return $saved ? $cache : '';
}

function gxf_generate_property_pdf(array $d, $map_path = '')
{
    $fpdf = get_stylesheet_directory() . '/lib/fpdf/fpdf.php';
    if (!file_exists($fpdf)) {
        error_log('GXF PDF: fpdf.php not found at ' . $fpdf);
        return '';
    }

    if (!defined('FPDF_FONTPATH')) {
        define('FPDF_FONTPATH', dirname($fpdf) . '/font/');
    }
    require_once $fpdf;

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(true, 12);

    $font = 'Helvetica';
    if (is_readable(FPDF_FONTPATH . 'Montserrat-Regular.php') && is_readable(FPDF_FONTPATH . 'Montserrat-Bold.php')) {
        $pdf->AddFont('Montserrat', '', 'Montserrat-Regular.php');
        $pdf->AddFont('Montserrat', 'B', 'Montserrat-Bold.php');
        $font = 'Montserrat';
    } else {
        error_log('GXF PDF: Montserrat font files not found in ' . FPDF_FONTPATH . ', using Helvetica.');
    }

    $pdf->AddPage();

    $blue = [42, 50, 75];
    $gold = [219, 170, 46];
    $ink  = [42, 50, 75];

    $pdf->SetFillColor($blue[0], $blue[1], $blue[2]);
    $pdf->Rect(0, 0, 210, 28, 'F');
    $pdf->SetFillColor($gold[0], $gold[1], $gold[2]);
    $pdf->Rect(0, 28, 210, 1.5, 'F');

    $logo_path = gxf_pdf_logo_path();
    if ($logo_path) {
        $logo_size = @getimagesize($logo_path);
        if ($logo_size && $logo_size[1] > 0) {
            $logo_h = 14;
            $logo_w = $logo_h * ($logo_size[0] / $logo_size[1]);
            if ($logo_w > 60) {
                $logo_w = 60;
                $logo_h = $logo_w * ($logo_size[1] / $logo_size[0]);
            }
            $pdf->Image($logo_path, 195 - $logo_w, (28 - $logo_h) / 2, $logo_w, $logo_h, 'PNG');
        }
    }

    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont($font, 'B', 20);
    $pdf->SetXY(15, 8);
    $pdf->Cell(0, 8, gxf_pdf_text('Property Check Report'), 0, 1);
    $pdf->SetFont($font, '', 10);
    $pdf->SetX(15);
    $pdf->Cell(0, 6, gxf_pdf_text('Prepared by Granny Flats X  |  ' . date('j F Y')), 0, 1);

    $pdf->SetLeftMargin(15);
    $pdf->SetY(35);

    $gap = 4;

    $section = function ($title, array $rows, $x = 15, $w = 180, $label_w = 45) use ($pdf, $blue, $gold, $ink, $font, $gap) {
        $pdf->SetX($x);
        $pdf->SetFont($font, 'B', 11);
        $pdf->SetTextColor($gold[0], $gold[1], $gold[2]);
        $pdf->Cell($w, 6, gxf_pdf_text(strtoupper($title)), 0, 1);
        $pdf->SetDrawColor($gold[0], $gold[1], $gold[2]);
        $pdf->SetLineWidth(0.3);
        $pdf->Line($x, $pdf->GetY(), $x + $w, $pdf->GetY());
        $pdf->Ln(1);

        foreach ($rows as $label => $value) {
            $pdf->SetX($x);
            if ($label_w > 0) {
                $pdf->SetFont($font, 'B', 9);
                $pdf->SetTextColor($ink[0], $ink[1], $ink[2]);
                $pdf->Cell($label_w, 5, gxf_pdf_text($label), 0, 0);
            }
            $pdf->SetFont($font, '', 10);
            $pdf->SetTextColor(60, 60, 60);
            $pdf->MultiCell($w - $label_w, 5, gxf_pdf_text($value !== '' ? $value : 'N/A'), 0, 'L');
        }
        $pdf->Ln($gap);
    };

    $page_limit = 285;

    $ensure_room = function ($height) use ($pdf, $page_limit) {
        if ($pdf->GetY() + $height > $page_limit) {
            $pdf->AddPage();
            $pdf->SetY(15);
        }
    };

    // Bulleted list section, used for the wording library blocks.
    $list = function ($title, array $items) use ($pdf, $gold, $font, $gap, $ensure_room) {
        if (empty($items)) {
            return;
        }

        $ensure_room(20);
        $pdf->SetX(15);
        $pdf->SetFont($font, 'B', 11);
        $pdf->SetTextColor($gold[0], $gold[1], $gold[2]);
        $pdf->Cell(180, 6, gxf_pdf_text(strtoupper($title)), 0, 1);
        $pdf->SetDrawColor($gold[0], $gold[1], $gold[2]);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(1);

        foreach ($items as $text) {
            $ensure_room(12);
            $pdf->SetX(15);
            $pdf->SetFont($font, '', 10);
            $pdf->SetTextColor(60, 60, 60);
            $pdf->Cell(5, 5, '-', 0, 0);
            $pdf->MultiCell(175, 5, gxf_pdf_text($text), 0, 'L');
            $pdf->Ln(1);
        }
        $pdf->Ln($gap);
    };

    if (empty($d['client_view'])) {
        $section('Customer details', [
            'Full name'  => $d['name'],
            'Phone'      => $d['phone'],
            'Email'      => $d['email'],
            'Ownership'  => $d['owner'],
            'Start time' => $d['timing'],
        ]);
    }

    $property_rows = [
        'Address'            => $d['address'],
        'LGA'                => $d['lga'],
        'Zoning code'        => $d['zoning_code'],
        'Lot size'           => $d['lot_size'],
        'Title type'         => $d['title_type'],
        'Lot type'           => $d['lot_type'],
        'Frontage'           => $d['frontage'],
        'Laneway width'      => $d['laneway_width'],
        'Body fits 12x12 m'  => $d['battleaxe_ok'],
        'Rear fall'          => $d['fall'],
    ];

    if (!empty($d['client_view']) && $d['lot_type'] !== 'Battle-axe') {
        unset($property_rows['Laneway width'], $property_rows['Body fits 12x12 m']);
    }

    $section('Property & planning', $property_rows);

    $ensure_room(6 + 1 + 7 * 5 + 2);
    $section('Hazards & heritage', [
        'Bushfire'       => $d['bushfire'],
        'Flood'          => $d['flood'],
        'State heritage' => $d['state_heritage'],
        'EPI heritage'   => $d['epi_heritage'],
        'Heritage type'  => $d['heritage'],
        'Acid sulfate'   => $d['acid_sulfate'],
        'Environmental'  => $d['environmental'],
    ]);

    $ensure_room(30);
    $section('Property check result', [
        '' => $d['result_text'],
    ], 15, 180, 0);

    $list('Why we reached this result', $d['why'] ?? []);
    $list('What this may mean for your build', $d['site_notes'] ?? []);
    $list('We confirm at your site visit', $d['site_visit'] ?? []);

    // Decision table (admin PDF only), straight after the site visit list.
    if (!empty($d['show_decision'])) {
        // Starts a new page only if the whole table will not fit.
        $ensure_room(130);

        $section('Decision', [
            'Result'        => $d['result_label'],
            'Lead priority' => $d['priority_site'] ?? '',
            'Reason codes'  => implode(', ', array_map('gxf_email_label', (array) ($d['decision_reasons'] ?? []))),
        ]);

        $pdf->SetX(15);
        $pdf->SetFont($font, '', 8);
        $pdf->SetTextColor(110, 110, 110);
        $pdf->Cell(180, 5, gxf_pdf_text('Decision order: run top to bottom, first match wins. Highlighted rows matched this property.'), 0, 1);
        $pdf->Ln(1);

        $cols = [10, 36, 88, 46];
        $head = ['Step', 'Result', 'Trigger (from fetched data)', 'Reason code'];

        $fit_cell = function ($w, $text, $bold, $fill) use ($pdf, $font) {
            $size = 8;
            $pdf->SetFont($font, $bold ? 'B' : '', $size);
            while ($size > 5 && $pdf->GetStringWidth(gxf_pdf_text($text)) > $w - 2) {
                $size -= 0.5;
                $pdf->SetFont($font, $bold ? 'B' : '', $size);
            }
            $pdf->Cell($w, 6, gxf_pdf_text($text), 1, 0, 'L', $fill);
        };

        $pdf->SetX(15);
        $pdf->SetFillColor($blue[0], $blue[1], $blue[2]);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetDrawColor(200, 200, 200);
        foreach ($head as $idx => $h) {
            $fit_cell($cols[$idx], $h, true, true);
        }
        $pdf->Ln();

        foreach ((array) ($d['decision_eval'] ?? []) as $ev) {
            $row = [$ev['step'], $ev['result'], $ev['trigger'], $ev['code']];
            $hit = !empty($ev['matched']);

            if ($hit) {
                $pdf->SetFillColor(250, 236, 190);
                $pdf->SetTextColor($ink[0], $ink[1], $ink[2]);
            } else {
                $pdf->SetFillColor(255, 255, 255);
                $pdf->SetTextColor(100, 100, 100);
            }

            $pdf->SetX(15);
            foreach ($row as $idx => $cell) {
                $fit_cell($cols[$idx], (string) $cell, $hit, true);
            }
            $pdf->Ln();
        }
        $pdf->Ln($gap);
    }

    // Aerial view goes under the Decision table and shrinks to fit the space left.
    $disclaimer_y = !empty($d['client_view']) ? 265 : 268;

    if ($map_path && is_readable($map_path)) {
        // 16 = title and spacing around the image, plus room above the disclaimer.
        $map_size = min(95, $disclaimer_y - 16 - $pdf->GetY());

        if ($map_size < 50) {
            $pdf->AddPage();
            $pdf->SetY(15);
            $map_size = 95;
        }

        $pdf->SetX(15);
        $pdf->SetFont($font, 'B', 11);
        $pdf->SetTextColor($gold[0], $gold[1], $gold[2]);
        $pdf->Cell(0, 7, 'AERIAL VIEW', 0, 1);
        $pdf->Image($map_path, 15, $pdf->GetY() + 1, $map_size, $map_size, 'PNG');
        $pdf->SetY($pdf->GetY() + 1 + $map_size + 2);
    }

    // Disclaimer at the bottom of the last page.
    if ($pdf->GetY() > $disclaimer_y - 6) {
        $pdf->AddPage();
        $disclaimer_y = 20;
    }

    $pdf->SetDrawColor($gold[0], $gold[1], $gold[2]);
    $pdf->Line(15, $disclaimer_y - 2, 195, $disclaimer_y - 2);
    $pdf->SetXY(15, $disclaimer_y);
    $pdf->SetFont($font, '', 8);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->MultiCell(180, 4, gxf_pdf_text(
        'Source: NSW Planning Portal. This report is indicative only and does not constitute planning approval or replace a formal planning certificate, '
            . 'site survey or detailed site assessment. Granny Flats X is a registered business name of Bluewood Homes NSW Pty Ltd. '
            . 'ABN 54 647 631 043 | Builder Licence No. 366254C | 1300 950 764'
    ), 0, 'L');

    $dir = get_temp_dir();
    if (!wp_is_writable($dir)) {
        $upload = wp_upload_dir();
        $dir    = trailingslashit($upload['basedir']);
        error_log('GXF PDF: temp dir not writable, using uploads dir.');
    }

    $path = trailingslashit($dir) . wp_unique_filename($dir, 'Property-Report-' . wp_generate_password(6, false, false) . '.pdf');
    $pdf->Output('F', $path);

    if (!file_exists($path)) {
        error_log('GXF PDF: failed to write PDF to ' . $path);
        return '';
    }

    error_log('GXF PDF: created ' . $path . ' (' . filesize($path) . ' bytes)');
    return $path;
}

function property_check_send_report()
{
    $attachments = [];
    $has_valid_upload = false;
    $screenshot_path = '';

    if (
        !isset($_POST['property_check_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['property_check_nonce'])),
            'property_check_form'
        )
    ) {
        wp_send_json_error([
            'message' => 'Security check failed. Please refresh the page and try again.'
        ]);
    }

    if (
        isset($_FILES['property_file']) &&
        !empty($_FILES['property_file']['name']) &&
        $_FILES['property_file']['error'] === UPLOAD_ERR_OK
    ) {
        $uploaded_file = $_FILES['property_file'];

        $allowed_types = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        $file_type = wp_check_filetype_and_ext(
            $uploaded_file['tmp_name'],
            $uploaded_file['name']
        );

        if (
            empty($file_type['type']) ||
            !in_array($file_type['type'], $allowed_types, true)
        ) {
            wp_send_json_error([
                'message' => 'Invalid file type. Please upload a PDF, JPG, PNG, DOC or DOCX file.'
            ]);
        }

        if ($uploaded_file['size'] > 10 * 1024 * 1024) {
            wp_send_json_error([
                'message' => 'The file is too large. Maximum file size is 10 MB.'
            ]);
        }

        $upload_dir = wp_upload_dir();

        $filename = wp_unique_filename(
            $upload_dir['path'],
            sanitize_file_name($uploaded_file['name'])
        );

        $destination = trailingslashit($upload_dir['path']) . $filename;

        if (!move_uploaded_file($uploaded_file['tmp_name'], $destination)) {
            wp_send_json_error([
                'message' => 'The file could not be uploaded. Please try again.'
            ]);
        }

        $attachments[] = $destination;
        $has_valid_upload = true;
    }

    $geometry_json = isset($_POST['property_lot_geometry'])
        ? wp_unslash($_POST['property_lot_geometry'])
        : '';

    $setback_json = isset($_POST['property_lot_setback_path'])
        ? wp_unslash($_POST['property_lot_setback_path'])
        : '';

    $slope_json = isset($_POST['property_lot_slope_data'])
        ? wp_unslash($_POST['property_lot_slope_data'])
        : '';

    $frontage_json = isset($_POST['property_lot_frontage_path'])
        ? wp_unslash($_POST['property_lot_frontage_path'])
        : '';

    error_log('Property geometry received: ' . (!empty($geometry_json) ? 'YES' : 'NO'));
    error_log('Setback received: ' . (!empty($setback_json) ? 'YES' : 'NO'));
    error_log('Slope received: ' . (!empty($slope_json) ? 'YES' : 'NO'));
    error_log('Frontage received: ' . (!empty($frontage_json) ? 'YES' : 'NO'));

    $lot_image = gxf_property_check_generate_lot_image(
        $geometry_json,
        $setback_json,
        $slope_json,
        $frontage_json
    );

    if (empty($lot_image) && !empty($geometry_json)) {
        $lot_image = gxf_property_check_generate_lot_image($geometry_json);
    }

    error_log('Google Static Maps image generated: ' . (!empty($lot_image) ? 'YES' : 'NO'));

    if (
        $lot_image &&
        preg_match('/^data:image\/png;base64,/', $lot_image)
    ) {
        $image_data = base64_decode(
            substr($lot_image, strpos($lot_image, ',') + 1),
            true
        );

        if (
            $image_data !== false &&
            strlen($image_data) <= 5 * 1024 * 1024 &&
            getimagesizefromstring($image_data) !== false
        ) {
            $filename = 'property-lot-map-' . wp_generate_password(8, false, false) . '.png';

            $upload_result = wp_upload_bits(
                $filename,
                null,
                $image_data
            );

            if (empty($upload_result['error']) && !empty($upload_result['file'])) {
                $screenshot_path = $upload_result['file'];

                if (file_exists($screenshot_path) && is_readable($screenshot_path)) {
                    error_log('GXF EMAIL: Map saved successfully: ' . $screenshot_path);
                } else {
                    error_log('GXF EMAIL: Saved map file is missing or unreadable.');
                    $screenshot_path = '';
                }
            } else {
                error_log('GXF EMAIL: Map upload failed: ' . ($upload_result['error'] ?? 'Unknown error'));
            }
        } else {
            error_log('GXF EMAIL: Map image data is invalid.');
        }
    }

    error_log('Property map attachment added: ' . ($screenshot_path ? 'YES' : 'NO'));

    $post = function ($key) {
        return isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    };

    $owner = $post('owner');
    $timing = $post('timing');

    $name = $post('name');
    $phone = $post('phone');

    $email = isset($_POST['email'])
        ? sanitize_email(wp_unslash($_POST['email']))
        : '';

    $property_address = $post('property_address');
    $zoning_code = $post('zoning_code');
    $min_lot_size = $post('min_lot_size');
    $lga = $post('lga');
    $bushfire = $post('bushfire');
    $flood = $post('flood');
    $state_heritage = $post('state_heritage');
    $epi_heritage = $post('epi_heritage');

    $lot_size_m2     = $post('lot_size_m2');
    $title_type      = $post('title_type');
    $lot_type        = $post('lot_type');
    $frontage_m      = $post('frontage_m');
    $battleaxe_ok    = $post('battleaxe_body_ok');
    $laneway_width   = $post('laneway_width');
    $fall_meters     = $post('fall_meters');
    $fall_direction  = $post('fall_direction');
    $heritage_type   = $post('heritage_type');
    $acid_sulfate    = $post('acid_sulfate');
    $environmental   = $post('environmental');

    $data_unavailable = $post('property_data_status') === 'unavailable';

    if ($data_unavailable) {
        $lga = $zoning_code = $min_lot_size = $bushfire = $flood = $state_heritage = $epi_heritage = '';
        $lot_size_m2 = $title_type = $lot_type = $frontage_m = $battleaxe_ok = $laneway_width = '';
        $fall_meters = $fall_direction = $heritage_type = $acid_sulfate = $environmental = '';
        $slope_json = '';
    }

    $decision_input = [
        'has_boundary'  => $geometry_json !== '',
        'zone'          => $zoning_code,
        'title_type'    => $title_type,
        'lot_size'      => $lot_size_m2,
        'lot_type'      => $lot_type,
        'frontage'      => $frontage_m,
        'battleaxe_ok'  => $battleaxe_ok,
        'laneway_width' => $laneway_width,
        'heritage'      => $heritage_type,
        'environmental' => $environmental,
        'flood'         => $flood,
        'bushfire'      => $bushfire,
        'acid_sulfate'  => $acid_sulfate,
        'fall'          => $fall_meters,
        'fall_direction' => $fall_direction,
    ];

    $decision = gxf_decision($decision_input);
    $report   = gxf_report_wording($decision_input, $decision);

    if (!$name || !$phone || !$email) {
        wp_send_json_error([
            'message' => 'Please provide your name, phone number and email.'
        ]);
    }

    if (!is_email($email)) {
        wp_send_json_error([
            'message' => 'Please enter a valid email address.'
        ]);
    }

    if (!$property_address) {
        wp_send_json_error([
            'message' => 'Property address is missing. Please run the property check again.'
        ]);
    }

    $owner_points = [
        'I own it' => 30,
        'Buying it' => 20,
        'Family owns it' => 20,
        'I rent' => 0
    ];

    $timing_points = [
        'ASAP' => 60,
        '1-3 months' => 45,
        '3-6 months' => 25,
        'Researching' => 0
    ];

    $priority_score = ($owner_points[$owner] ?? 0)
        + ($timing_points[$timing] ?? 0);

    if ($has_valid_upload) {
        $priority_score += 10;
    }

    $priority = $priority_score >= 75
        ? 'Very High'
        : ($priority_score >= 50 ? 'High' : 'Medium');

    $nsw_missing = 'Unable to retrieve from the NSW Planning Portal. Our team will check this manually.';

    $with_unit = function ($value, $unit) {
        return $value !== '' ? $value . ' ' . $unit : '';
    };
    $fall_text = ($fall_meters !== '' && is_numeric($fall_meters))
        ? number_format((float) $fall_meters, 1) . ' m' . ($fall_direction !== '' ? ' (' . $fall_direction . ')' : '')
        : '';

    $pdf_data = [
        'name'           => $name,
        'phone'          => $phone,
        'email'          => $email,
        'owner'          => $owner,
        'timing'         => $timing,
        'address'        => $property_address,
        'lga'            => $data_unavailable ? $nsw_missing : $lga,
        'zoning_code'    => $data_unavailable ? $nsw_missing : $zoning_code,
        'lot_size'       => $data_unavailable ? $nsw_missing : $min_lot_size,
        'bushfire'       => $data_unavailable ? $nsw_missing : $bushfire,
        'flood'          => $data_unavailable ? $nsw_missing : $flood,
        'state_heritage' => $data_unavailable ? $nsw_missing : $state_heritage,
        'epi_heritage'   => $data_unavailable ? $nsw_missing : $epi_heritage,
        'result_text'    => $report['result'],
        'why'            => $report['why'],
        'site_notes'     => $report['site_notes'],
        'site_visit'     => $report['site_visit'],
        'result_label'   => $decision['result'],
        'title_type'     => $title_type,
        'lot_type'       => $lot_type,
        'frontage'       => $with_unit($frontage_m, 'm'),
        'laneway_width'  => $with_unit($laneway_width, 'm'),
        'battleaxe_ok'   => $battleaxe_ok,
        'fall'           => $fall_text,
        'heritage'       => $heritage_type,
        'acid_sulfate'   => $acid_sulfate,
        'environmental'  => $environmental,
    ];

    $pdf_path = gxf_generate_property_pdf($pdf_data + [
        'show_decision'    => true,
        'decision_steps'   => $decision['steps'],
        'decision_reasons' => $decision['reasons'],
        'decision_eval'    => $decision['evaluation'],
        'priority_site'    => $decision['priority'],
    ], $screenshot_path);

    $customer_pdf_path = gxf_generate_property_pdf(array_merge($pdf_data, [
        'client_view' => true,
        'show_decision' => false,
    ]), $screenshot_path);

    if ($pdf_path) {
        $attachments[] = $pdf_path;
    }

    $to = GXF_LEAD_EMAIL;
    $subject = ($data_unavailable ? '[Manual check needed] ' : '') . 'Property Check Report - ' . $property_address;
    $nsw_missing_lead = 'Failed to fetch from NSW Planning Portal - check manually';

    $message = '';

    $message .= "Property Check Report\n\n";

    if ($data_unavailable) {
        $message .= "Note: NSW property data could not be loaded when this form was submitted.\n";
        $message .= "Zoning, lot size, hazards, heritage and the aerial map are missing. Please check this property manually.\n\n";
    }

    $na = $data_unavailable ? $nsw_missing_lead : 'N/A';

    $message .= "Customer Details\n";
    $message .= "Full Name: " . $name . "\n";
    $message .= "Phone Number: " . $phone . "\n";
    $message .= "Email Id: " . $email . "\n\n";
    $message .= "Ownership: " . ($owner ?: 'N/A') . "\n";
    $message .= "Start Timeline: " . ($timing ?: 'N/A') . "\n\n";

    $message .= "Property Details\n";
    $message .= "Address: " . $property_address . "\n";
    $message .= "LGA: " . ($lga ?: $na) . "\n\n";

    $message .= "Planning Information\n";
    $message .= "Zoning Code: " . ($zoning_code ?: $na) . "\n";
    $message .= "Lot Size: " . ($min_lot_size ?: $na) . "\n\n";

    $message .= "Hazards\n";
    $message .= "Bushfire: " . ($bushfire ?: $na) . "\n";
    $message .= "Flood: " . ($flood ?: $na) . "\n\n";

    $message .= "Heritage\n";
    $message .= "State Heritage: " . ($state_heritage ?: $na) . "\n";
    $message .= "EPI Heritage: " . ($epi_heritage ?: $na) . "\n\n";

    $message .= "Site Analysis (New)\n";
    $message .= "Title Type: " . ($title_type ?: $na) . "\n";
    $message .= "Lot Type: " . ($lot_type ?: $na) . "\n";
    $message .= "Frontage: " . ($frontage_m !== '' ? $frontage_m . ' m' : $na) . "\n";
    if ($lot_type === 'Battle-axe') {
        $message .= "Laneway Width: " . ($laneway_width !== '' ? $laneway_width . ' m' : $na) . "\n";
        $message .= "Body Fits 12x12 m: " . ($battleaxe_ok ?: $na) . "\n";
    }
    $message .= "Rear Fall: " . ($fall_text ?: $na) . "\n";
    $message .= "Heritage Type: " . ($heritage_type ?: $na) . "\n";
    $message .= "Acid Sulfate Soils: " . ($acid_sulfate ?: $na) . "\n";
    $message .= "Environmental: " . ($environmental ?: $na) . "\n\n";

    $message .= "Decision\n";
    $message .= "Result: " . gxf_email_label($decision['result']) . "\n";
    $message .= "Reason Codes: " . implode(', ', array_map('gxf_email_label', $decision['reasons'])) . "\n";
    $message .= "Cost Flags: " . (empty($decision['flags']) ? 'None' : implode(', ', array_map('gxf_email_label', $decision['flags']))) . "\n";
    $message .= "Lead Priority (Site): " . $decision['priority'] . "\n\n";
    $message .= "Confirm at Site Visit\n";
    foreach ($decision['confirm'] as $item) {
        $message .= "- " . $item . "\n";
    }
    $message .= "\n";

    $message .= "Source\n";
    $message .= "NSW Planning Portal\n\n";

    $message .= "Priority: " . $priority . "\n";

    $headers = [
        'Content-Type: text/plain; charset=UTF-8',
        'Reply-To: ' . $name . ' <' . $email . '>',
    ];

    error_log('GXF EMAIL: Recipient: ' . $to);
    error_log('GXF EMAIL: Attachment count: ' . count($attachments));

    foreach ($attachments as $attachment) {
        error_log(
            'GXF EMAIL ATTACHMENT: ' . $attachment .
                ' | Exists: ' . (file_exists($attachment) ? 'YES' : 'NO') .
                ' | Readable: ' . (is_readable($attachment) ? 'YES' : 'NO') .
                ' | Size: ' . (file_exists($attachment) ? filesize($attachment) : 0)
        );
    }

    $sent = wp_mail(
        $to,
        $subject,
        $message,
        $headers,
        $attachments
    );

    error_log('GXF EMAIL RESULT: ' . ($sent ? 'SUCCESS' : 'FAILED'));

    if (!$sent) {
        error_log('Property Check: Lead email failed for ' . $email);

        foreach ([$pdf_path, $customer_pdf_path, $screenshot_path] as $file) {
            if ($file && file_exists($file)) {
                wp_delete_file($file);
            }
        }

        wp_send_json_error([
            'message' => 'The report could not be sent. Please try again or contact us directly.'
        ]);
    }

    $customer_subject = 'Thank You for Your Enquiry - Granny Flats X';

    $pdf_note = $customer_pdf_path
        ? '<p>We’ve attached a PDF summary of your property check for your records.</p>'
        : '';

    $customer_message = '
    <!DOCTYPE html>
    <html>
    <body style="margin:0;padding:24px;font-family:Arial,sans-serif;font-size:15px;line-height:1.7;color:#333;">
    <div style="max-width:700px;margin:auto;">
    <p>Hi ' . esc_html($name) . ',</p>
    <p>Thank you for reaching out to Granny Flats X.</p>
   ' . $pdf_note . '
    <p>I’ll be your dedicated consultant for your enquiry. I’ll give you a call shortly to learn about your project and your property. Before we speak, I’d like to introduce who we are and why homeowners across NSW choose us.</p>
    <h3 style="color:#26324b;">Why choose Granny Flats X?</h3>
    <ul>
    <li><strong>Decades of experience.</strong> We’re a trusted, established granny flat builder with a proven track record.</li>
    <li><strong>Finished on time.</strong> We commit to a completion date and deliver on it.</li>
    <li><strong>Everything handled, start to finish.</strong> From CDC or DA approvals to the occupation certificate, we manage the whole process.</li>
    <li><strong>Top-tier materials, quality builds.</strong> Luxury tiles throughout, high-end taps and mixers, premium finishes, and extended warranties.</li>
    <li><strong>In-house architects.</strong> We personalise your design and layout to suit your needs and style.</li>
    <li><strong>A dedicated Customer Relationship Manager.</strong> Your single point of contact throughout the build.</li>
    <li><strong>No hidden costs.</strong> The price you lock in is the price you build for.</li>
    </ul>
    <p>We put our inclusions in writing up front and walk you through them. If something isn’t included, we’ll tell you before you commit, not after.</p>
    <h3 style="color:#26324b;">Want to go further? Our Signature Package</h3>
    <p>Our optional Signature Package bundles $28,900 worth of popular upgrades for $8,000, saving $20,900 compared with adding them individually.</p>
    <p>It includes 2.6m ceilings, a covered patio (1 to 4 m² where possible), a separate laundry cupboard with tub, a bathroom tiled floor to ceiling, a Daikin 3.5kW air conditioner, window blinds to every window, a Chromagen 205L heat pump hot water system, and more. Every upgrade is also available individually on our Standard package.</p>
    <h3 style="color:#26324b;">To help you get started</h3>
    <p><strong>2026 Inclusions Guide:</strong> Review our standard inclusions and optional upgrades.</p>
    <p><strong>Client Handbook:</strong> Learn about our process, approvals, timelines, and what to expect from start to finish.</p>
    <p><a href="https://grannyflatsx.com.au/wp-content/uploads/2026/07/GFX-Handbook-2026-Final1.pdf" style="color:#b58b25;">Read the Granny Flats X Client Handbook</a></p>
    <p>If you have any questions, simply reply to this email or call us on <a href="tel:0291917415">(02) 9191 7415</a> or <a href="tel:1300950764">1300 950 764</a>.</p>
    <p>I look forward to speaking with you soon.</p>
    <p><strong>Mark I.</strong><br>Business Development Associate (Sales &amp; Customer Service)<br>(02) 9191 7415 | 1300 950 764</p>
    <p style="color:#b58b25;font-weight:bold;">Price Beat Guarantee | Highest Quality | No Hidden Costs | Fastest Completion Time</p>
    <p>(02) 9191 7415 | <a href="https://www.grannyflatsx.com.au">www.GrannyFlatsX.com.au</a></p>
    <p style="font-size:12px;color:#777;">Granny Flats X is the legal business name of Bluewood Homes NSW Pty. Ltd.<br>ABN: 54 647 631 043 | Builder Licence #: 366254C</p>
    </div>
    </body>
    </html>';

    $customer_headers = [
        'Content-Type: text/html; charset=UTF-8',
    ];

    $customer_attachments = $customer_pdf_path ? [$customer_pdf_path] : [];

    $customer_sent = wp_mail(
        $email,
        $customer_subject,
        $customer_message,
        $customer_headers,
        $customer_attachments
    );

    foreach ([$pdf_path, $customer_pdf_path, $screenshot_path] as $file) {
        if ($file && file_exists($file)) {
            wp_delete_file($file);
        }
    }

    if (!$customer_sent) {
        error_log('Property Check: Customer welcome email failed for ' . $email);
    }

    wp_send_json_success([
        'message' => 'Your property report has been sent successfully.'
    ]);
}

add_action(
    'wp_ajax_property_check_send',
    'property_check_send_report'
);

add_action(
    'wp_ajax_nopriv_property_check_send',
    'property_check_send_report'
);
