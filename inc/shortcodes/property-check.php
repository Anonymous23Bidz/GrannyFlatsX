<?php

function property_check_form_shortcode()
{

    ob_start();

?>
    <form id="property-check-form" method="post" enctype="multipart/form-data">
        <?php wp_nonce_field('property_check_form', 'property_check_nonce'); ?>

        <!-- Hidden property data -->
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
        <input type="hidden" name="property_data_status" id="property-data-status">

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

                    <!-- Step 0: Address -->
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

                    <!-- Step 1: Options -->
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

                    <!-- Step 2: Live API Execution -->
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

                    <!-- Step 3: API Results & Form -->
                    <div class="gfx-stp" id="s3">
                        <div class="gfx-result" id="res-block" style="display:none;">
                            <div id="property-lot-preview" class="property-lot-preview" hidden>
                                <div class="property-lot-preview-header">
                                    <h6>Property Aerial View</h6>
                                    <!-- <div class="gfx-result-head">
                                        <i class="fa-regular fa-circle-check" aria-hidden="true"></i>
                                        Your property may suit a granny flat
                                    </div> -->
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
                    </div>

                    <!-- Step 4: Final Confirmation -->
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
        'returnGeometry' => ($geometry_type === 'esriGeometryPoint' || $resource === 'elevation') ? 'true' : 'false',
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
        ($b[1] - $a[1]) * 111320 * cos(deg2rad($lat0)), // east
        ($b[0] - $a[0]) * 111132,                       // north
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

function gxf_overlay_slope_marks($png, $marks, $centroid, $center_lat, $center_lng, $zoom, $scale, $image_px)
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
    $gold  = imagecolorallocate($img, 212, 163, 56);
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

        // Circle: white ring with gold centre (same look as the on-page map)
        imagefilledellipse($img, (int) $x, (int) $y, 30, 30, $white);
        imagefilledellipse($img, (int) $x, (int) $y, 20, 20, $gold);

        // Label: white pill, no border, 24px radius (capped at half the height), navy text.
        // The pill is drawn 4x larger and scaled back down so its edges are smooth.
        $text = $mark['label'];
        $ss   = 4;  // supersampling factor
        $pad  = 16; // horizontal padding inside the pill (px)

        if ($use_ttf) {
            // DM Sans. $font_px is the height of the text line in the final image.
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
            // Built-in GD font, enlarged
            $font       = 5;   // GD built-in font 1 (smallest) to 5 (largest)
            $text_scale = 1.5; // size multiplier
            $tw         = imagefontwidth($font) * strlen($text) + 8;
            $th         = imagefontheight($font) + 6;

            $lw = (int) ceil($tw * $text_scale + $pad * 2);
            $lh = (int) ceil($th * $text_scale);
        }

        $radius = min(24, $lh / 2);

        // Push the label away from the lot centre, like the on-page map
        $dx  = $x - $c[0];
        $dy  = $y - $c[1];
        $len = hypot($dx, $dy) ?: 1;

        $lx = $x + ($dx / $len) * ($lw / 2 + 26) - $lw / 2;
        $ly = $y + ($dy / $len) * ($lh / 2 + 26) - $lh / 2;

        $lx = (int) max(6, min($w - $lw - 6, $lx));
        $ly = (int) max(6, min($h - $lh - 6, $ly));

        // Copy the map area under the label, enlarge it, draw the pill + text, shrink it back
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

function gxf_property_check_generate_lot_image($geometry_json, $setback_json = '', $slope_json = '')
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

    $scale    = 2;
    $size     = 640;
    $image_px = $size * $scale;

    // ---- Lot polygon ------------------------------------------------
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

    // Average of the lot's corners (used to push the High/Low labels away from the lot)
    $centroid = [$lat_total / $count, $lng_total / $count];

    $paths       = [];
    $slope_marks = [];

    // White outline + translucent fill (same as the on-page map)
    $paths[] = 'color:0xffffffff|weight:3|fillcolor:0xffffff40|' . implode('|', $coordinates);

    // ---- Setback (dashed blue) --------------------------------------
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

    // ---- Slope arrow (green); circles + labels are drawn after download ----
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

                // Inset the arrow, same logic as insetSlopeLine() in JS
                $padding = min(5, $dist * 0.2);

                $start = gxf_offset_latlng($from[0], $from[1], $ux * $padding, $uy * $padding);
                $tip   = gxf_offset_latlng($to[0], $to[1], -$ux * $padding, -$uy * $padding);

                // Arrowhead: ~3 m long, base set back from the tip
                $head_len  = min(3, $dist * 0.25);
                $head_half = $head_len / 2;
                $px = -$uy; // perpendicular
                $py = $ux;

                $base  = gxf_offset_latlng($tip[0], $tip[1], -$ux * $head_len, -$uy * $head_len);
                $left  = gxf_offset_latlng($base[0], $base[1], $px * $head_half, $py * $head_half);
                $right = gxf_offset_latlng($base[0], $base[1], -$px * $head_half, -$py * $head_half);

                $fmt = function ($p) {
                    return round($p[0], 7) . ',' . round($p[1], 7);
                };

                // Shaft
                $paths[] = 'color:0x43d729ff|weight:3|' . $fmt($start) . '|' . $fmt($base);

                // Filled arrowhead (closed triangle)
                $paths[] = 'color:0x43d729ff|weight:1|fillcolor:0x43d729ff|'
                    . $fmt($tip) . '|' . $fmt($left) . '|' . $fmt($right) . '|' . $fmt($tip);

                // High / Low points for the GD overlay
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

    // ---- Fit the map to the lot so it isn't zoomed out too far ------
    foreach ($slope_marks as $m) {
        $min_lat = min($min_lat, $m['lat']);
        $max_lat = max($max_lat, $m['lat']);
        $min_lng = min($min_lng, $m['lng']);
        $max_lng = max($max_lng, $m['lng']);
    }

    $center_lat = ($min_lat + $max_lat) / 2;
    $center_lng = ($min_lng + $max_lng) / 2;
    $center     = $center_lat . ',' . $center_lng;

    $fill     = 0.6; // the lot may fill up to 60% of the image, leaving room for the labels
    $min_zoom = 16;
    $max_zoom = 20;  // closer than this often has no satellite imagery
    $zoom     = $min_zoom;

    for ($z = $max_zoom; $z >= $min_zoom; $z--) {
        $nw = gxf_latlng_to_pixel($max_lat, $min_lng, $center_lat, $center_lng, $z, 1, 0);
        $se = gxf_latlng_to_pixel($min_lat, $max_lng, $center_lat, $center_lng, $z, 1, 0);

        if (abs($se[0] - $nw[0]) <= $size * $fill && abs($se[1] - $nw[1]) <= $size * $fill) {
            $zoom = $z;
            break;
        }
    }

    // ---- Build URL (multiple path= params, so no add_query_arg) -----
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

    // Static Maps URL limit is 16,384 chars. If dashes push us over, fall back to polygon only.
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

    // Draw the High/Low circles and elevation labels on top of the map
    if (!empty($slope_marks)) {
        $body = gxf_overlay_slope_marks(
            $body,
            $slope_marks,
            $centroid,
            $center_lat,
            $center_lng,
            $zoom,
            $scale,
            $image_px
        );
    }

    if (strlen($body) > 5 * 1024 * 1024) {
        error_log('GXF lot image exceeds the 5MB limit.');
        return '';
    }

    return 'data:image/png;base64,' . base64_encode($body);
}

function gxf_pdf_text($s)
{
    // FPDF uses Windows-1252, so convert from UTF-8 (keeps characters like ² working)
    $out = @iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $s);
    return $out !== false ? $out : (string) $s;
}

function gxf_generate_property_pdf(array $d, $map_path = '')
{
    $fpdf = get_stylesheet_directory() . '/lib/fpdf/fpdf.php';
    if (!file_exists($fpdf)) {
        error_log('GXF PDF: fpdf.php not found at ' . $fpdf);
        return '';
    }
    require_once $fpdf;

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false); // force a single page
    $pdf->AddPage();

    // Brand colours
    $blue = [42, 50, 75];    // #2A324B
    $gold = [217, 169, 22];  // #D9A916

    // Header band (blue) with gold accent stripe
    $pdf->SetFillColor($blue[0], $blue[1], $blue[2]);
    $pdf->Rect(0, 0, 210, 28, 'F');
    $pdf->SetFillColor($gold[0], $gold[1], $gold[2]);
    $pdf->Rect(0, 28, 210, 1.5, 'F');

    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Helvetica', 'B', 20);
    $pdf->SetXY(15, 8);
    $pdf->Cell(0, 8, gxf_pdf_text('Property Check Report'), 0, 1);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->SetX(15);
    $pdf->Cell(0, 6, gxf_pdf_text('Prepared by Granny Flats X  |  ' . date('j F Y')), 0, 1);

    $pdf->SetLeftMargin(15);
    $pdf->SetY(37);

    $section = function ($title, array $rows) use ($pdf, $blue, $gold) {
        $pdf->SetX(15);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor($gold[0], $gold[1], $gold[2]);
        $pdf->Cell(0, 7, gxf_pdf_text(strtoupper($title)), 0, 1);
        $pdf->SetDrawColor($gold[0], $gold[1], $gold[2]);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(1.5);

        foreach ($rows as $label => $value) {
            $pdf->SetX(15);
            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->SetTextColor($blue[0], $blue[1], $blue[2]);
            $pdf->Cell(45, 6, gxf_pdf_text($label), 0, 0);
            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetTextColor(60, 60, 60);
            $pdf->MultiCell(0, 6, gxf_pdf_text($value !== '' ? $value : 'N/A'), 0, 'L');
        }
        $pdf->Ln(3);
    };

    $section('Customer details', [
        'Full name'  => $d['name'],
        'Phone'      => $d['phone'],
        'Email'      => $d['email'],
        'Ownership'  => $d['owner'],
        'Start time' => $d['timing'],
    ]);

    $section('Property & planning', [
        'Address'     => $d['address'],
        'LGA'         => $d['lga'],
        'Zoning code' => $d['zoning_code'],
        'Lot size'    => $d['lot_size'],
    ]);

    $section('Hazards & heritage', [
        'Bushfire'       => $d['bushfire'],
        'Flood'          => $d['flood'],
        'State heritage' => $d['state_heritage'],
        'EPI heritage'   => $d['epi_heritage'],
    ]);

    // Disclaimer sits at a fixed position at the bottom of the page
    $disclaimer_y = 268;

    // Aerial map: sized to whatever space is left above the disclaimer
    if ($map_path && is_readable($map_path)) {
        $space    = $disclaimer_y - 4 - ($pdf->GetY() + 8);
        $map_size = min(100, $space);

        if ($map_size >= 40) {
            $pdf->SetX(15);
            $pdf->SetFont('Helvetica', 'B', 11);
            $pdf->SetTextColor($gold[0], $gold[1], $gold[2]);
            $pdf->Cell(0, 7, 'AERIAL VIEW', 0, 1);
            $pdf->Image($map_path, 15, $pdf->GetY() + 1, $map_size, $map_size, 'PNG');
        }
    }

    // Disclaimer
    $pdf->SetDrawColor($gold[0], $gold[1], $gold[2]);
    $pdf->Line(15, $disclaimer_y - 2, 195, $disclaimer_y - 2);
    $pdf->SetXY(15, $disclaimer_y);
    $pdf->SetFont('Helvetica', '', 8);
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

/**  Send Property Check Report */
function property_check_send_report()
{
    $attachments = [];
    $has_valid_upload = false;
    $screenshot_path = '';

    // Verify nonce before processing uploads.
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

        // Maximum 10 MB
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

    // Map overlay data from the form
    $geometry_json = isset($_POST['property_lot_geometry'])
        ? wp_unslash($_POST['property_lot_geometry'])
        : '';

    $setback_json = isset($_POST['property_lot_setback_path'])
        ? wp_unslash($_POST['property_lot_setback_path'])
        : '';

    $slope_json = isset($_POST['property_lot_slope_data'])
        ? wp_unslash($_POST['property_lot_slope_data'])
        : '';

    error_log('Property geometry received: ' . (!empty($geometry_json) ? 'YES' : 'NO'));
    error_log('Setback received: ' . (!empty($setback_json) ? 'YES' : 'NO'));
    error_log('Slope received: ' . (!empty($slope_json) ? 'YES' : 'NO'));

    // Full overlay image (polygon + setback + slope arrow)
    $lot_image = gxf_property_check_generate_lot_image(
        $geometry_json,
        $setback_json,
        $slope_json
    );

    // Fallback: polygon only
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

    // Customer options
    $owner = isset($_POST['owner'])
        ? sanitize_text_field(wp_unslash($_POST['owner']))
        : '';

    $timing = isset($_POST['timing'])
        ? sanitize_text_field(wp_unslash($_POST['timing']))
        : '';

    // Customer information
    $name = isset($_POST['name'])
        ? sanitize_text_field(wp_unslash($_POST['name']))
        : '';

    $phone = isset($_POST['phone'])
        ? sanitize_text_field(wp_unslash($_POST['phone']))
        : '';

    $email = isset($_POST['email'])
        ? sanitize_email(wp_unslash($_POST['email']))
        : '';

    // Property information
    $property_address = isset($_POST['property_address'])
        ? sanitize_text_field(wp_unslash($_POST['property_address']))
        : '';

    $zoning_code = isset($_POST['zoning_code'])
        ? sanitize_text_field(wp_unslash($_POST['zoning_code']))
        : '';

    $min_lot_size = isset($_POST['min_lot_size'])
        ? sanitize_text_field(wp_unslash($_POST['min_lot_size']))
        : '';

    $lga = isset($_POST['lga'])
        ? sanitize_text_field(wp_unslash($_POST['lga']))
        : '';

    $bushfire = isset($_POST['bushfire'])
        ? sanitize_text_field(wp_unslash($_POST['bushfire']))
        : '';

    $flood = isset($_POST['flood'])
        ? sanitize_text_field(wp_unslash($_POST['flood']))
        : '';

    $state_heritage = isset($_POST['state_heritage'])
        ? sanitize_text_field(wp_unslash($_POST['state_heritage']))
        : '';

    $epi_heritage = isset($_POST['epi_heritage'])
        ? sanitize_text_field(wp_unslash($_POST['epi_heritage']))
        : '';

    // Set by the form when the NSW lookup failed
    $data_unavailable = isset($_POST['property_data_status'])
        && sanitize_text_field(wp_unslash($_POST['property_data_status'])) === 'unavailable';

    // NSW lookup failed: every NSW-sourced value is reported as N/A
    if ($data_unavailable) {
        $lga = $zoning_code = $min_lot_size = $bushfire = $flood = $state_heritage = $epi_heritage = '';
        $slope_json = '';
    }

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

    // Same thresholds as the JavaScript calculatePriority()
    $priority = $priority_score >= 75
        ? 'Very High'
        : ($priority_score >= 50 ? 'High' : 'Medium');

    // Shown instead of N/A when the NSW lookup failed
    $nsw_missing = 'Unable to retrieve from the NSW Planning Portal. Our team will check this manually.';

    // Generate the PDF once, then attach it to both the lead and customer emails
    $pdf_path = gxf_generate_property_pdf([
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
    ], $screenshot_path);

    if ($pdf_path) {
        $attachments[] = $pdf_path; // admin gets the PDF too
    }

    $to = GXF_LEAD_EMAIL;
    $subject = ($data_unavailable ? '[Manual check needed] ' : '') . 'Property Check Report - ' . $property_address;
    $nsw_missing_lead = 'FAILED to fetch from NSW Planning Portal - check manually';
    // Build email
    $message = '';

    $message .= "PROPERTY CHECK REPORT\n\n";

    if ($data_unavailable) {
        $message .= "NOTE: NSW property data could not be loaded when this form was submitted.\n";
        $message .= "Zoning, lot size, hazards, heritage and the aerial map are missing. Please check this property manually.\n\n";
    }

    $na = $data_unavailable ? $nsw_missing_lead : 'N/A';

    $message .= "CUSTOMER DETAILS\n";
    $message .= "Full Name: " . $name . "\n";
    $message .= "Phone Number: " . $phone . "\n";
    $message .= "Email Id: " . $email . "\n\n";
    $message .= "Ownership: " . ($owner ?: 'N/A') . "\n";
    $message .= "Start Timeline: " . ($timing ?: 'N/A') . "\n\n";

    $message .= "PROPERTY DETAILS\n";
    $message .= "Address: " . $property_address . "\n";
    $message .= "LGA: " . ($lga ?: $na) . "\n\n";

    $message .= "PLANNING INFORMATION\n";
    $message .= "Zoning Code: " . ($zoning_code ?: $na) . "\n";
    $message .= "Lot Size: " . ($min_lot_size ?: $na) . "\n\n";

    $message .= "HAZARDS\n";
    $message .= "Bushfire: " . ($bushfire ?: $na) . "\n";
    $message .= "Flood: " . ($flood ?: $na) . "\n\n";

    $message .= "HERITAGE\n";
    $message .= "State Heritage: " . ($state_heritage ?: $na) . "\n";
    $message .= "EPI Heritage: " . ($epi_heritage ?: $na) . "\n\n";

    $message .= "SOURCE\n";
    $message .= "NSW Planning Portal\n\n";

    $message .= "Priority: " . strtoupper($priority) . "\n";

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

        if ($pdf_path && file_exists($pdf_path)) {
            wp_delete_file($pdf_path);
        }
        if ($screenshot_path && file_exists($screenshot_path)) {
            wp_delete_file($screenshot_path);
        }

        wp_send_json_error([
            'message' => 'The report could not be sent. Please try again or contact us directly.'
        ]);
    }

    // Separate customer welcome email
    $customer_subject = 'Thank You for Your Enquiry - Granny Flats X';

    $pdf_note = $pdf_path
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

    $customer_attachments = $pdf_path ? [$pdf_path] : [];

    $customer_sent = wp_mail(
        $email,
        $customer_subject,
        $customer_message,
        $customer_headers,
        $customer_attachments
    );

    // Clean up temp files
    if ($pdf_path && file_exists($pdf_path)) {
        wp_delete_file($pdf_path);
    }
    if ($screenshot_path && file_exists($screenshot_path)) {
        wp_delete_file($screenshot_path);
    }
    if (!$customer_sent) {
        error_log('Property Check: Customer welcome email failed for ' . $email);
    }

    wp_send_json_success([
        'message' => 'Your property report has been sent successfully.'
    ]);
}

/** Logged-in users */
add_action(
    'wp_ajax_property_check_send',
    'property_check_send_report'
);

/** Logged-out visitors */
add_action(
    'wp_ajax_nopriv_property_check_send',
    'property_check_send_report'
);
