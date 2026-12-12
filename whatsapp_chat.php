<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/countries.php';

function whatsapp_chat_config(): array
{
    return [
        'name' => 'Whatsapp Chat',
        'description' => 'Adds a customizable floating WhatsApp pre-chat widget to your WHMCS Client Area with automatic client and domain detection.',
        'version' => '1.0.0',
        'author' => '<a href="https://hostingbarn.africa" target="_blank" rel="noopener">HostingBarn</a>',
        'language' => 'english',
        'fields' => [],
    ];
}

function whatsapp_chat_activate(): array
{
    $defaults = [
        'enabled' => '1',
        'country_code' => '27',
        'country_name' => 'South Africa',
        'phone_number' => '',
        'bubble_color' => '#25D366',
        'popup_color' => '#25D366',
        'popup_bg_color' => '#EFEAE2',
        'position' => 'bottom-right',
        'header_title' => 'HostingBarn Live Support',
        'header_subtitle' => 'Typically replies within a few minutes',
        'welcome_message' => 'Hi there! Need help with hosting, domains, or billing? Fill in your details below to start a WhatsApp chat with our team.',
        'minimized_label' => 'Live Support',
    ];

    foreach ($defaults as $setting => $value) {
        $exists = Capsule::table('tbladdonmodules')
            ->where('module', 'whatsapp_chat')
            ->where('setting', $setting)
            ->exists();

        if (!$exists) {
            Capsule::table('tbladdonmodules')->insert([
                'module' => 'whatsapp_chat',
                'setting' => $setting,
                'value' => $value,
            ]);
        }
    }

    return [
        'status' => 'success',
        'description' => 'Whatsapp Chat by HostingBarn has been activated. Configure your phone number and bubble style below.',
    ];
}

function whatsapp_chat_deactivate(): array
{
    return [
        'status' => 'success',
        'description' => 'Whatsapp Chat has been deactivated.',
    ];
}

function whatsapp_chat_get_settings(): array
{
    $rows = Capsule::table('tbladdonmodules')
        ->where('module', 'whatsapp_chat')
        ->pluck('value', 'setting')
        ->toArray();

    return array_merge([
        'enabled' => '1',
        'country_code' => '27',
        'country_name' => 'South Africa',
        'phone_number' => '',
        'bubble_color' => '#25D366',
        'popup_color' => '#25D366',
        'popup_bg_color' => '#EFEAE2',
        'position' => 'bottom-right',
        'header_title' => 'HostingBarn Live Support',
        'header_subtitle' => 'Typically replies within a few minutes',
        'welcome_message' => 'Hi there! Need help with hosting, domains, or billing? Fill in your details below to start a WhatsApp chat with our team.',
        'minimized_label' => 'Live Support',
    ], $rows);
}

function whatsapp_chat_sanitize_hex(string $input, string $fallback): string
{
    $hex = strtoupper(trim($input));
    if ($hex !== '' && $hex[0] !== '#') {
        $hex = '#' . $hex;
    }
    return preg_match('/^#[0-9A-F]{6}$/', $hex) ? $hex : $fallback;
}

function whatsapp_chat_output(array $vars): void
{
    $moduleLink = $vars['modulelink'];
    $savedMessage = '';
    $errorMessage = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wc_save_settings'])) {
        check_token('WHMCS.admin.default');

        $enabled = isset($_POST['enabled']) ? '1' : '0';
        $countryRaw = trim($_POST['country_select'] ?? '27|South Africa');
        $countryParts = explode('|', $countryRaw, 2);
        $countryCode = preg_replace('/\D/', '', $countryParts[0] ?? '27');
        $countryName = trim($countryParts[1] ?? 'South Africa');

        $phoneNumber = preg_replace('/\D/', '', $_POST['phone_number'] ?? '');

        $bubbleColor = whatsapp_chat_sanitize_hex($_POST['bubble_color_hex'] ?? '#25D366', '#25D366');
        $popupColor = whatsapp_chat_sanitize_hex($_POST['popup_color_hex'] ?? $bubbleColor, $bubbleColor);
        $popupBgColor = whatsapp_chat_sanitize_hex($_POST['popup_bg_color_hex'] ?? '#EFEAE2', '#EFEAE2');

        $allowedPositions = [
            'bottom-right',
            'bottom-left',
            'bottom-center',
            'top-right',
            'top-left',
            'top-center',
        ];
        $position = in_array($_POST['position'] ?? '', $allowedPositions, true)
            ? $_POST['position']
            : 'bottom-right';

        $headerTitle = trim($_POST['header_title'] ?? 'HostingBarn Live Support');
        $headerSubtitle = trim($_POST['header_subtitle'] ?? 'Typically replies within a few minutes');
        $welcomeMessage = trim($_POST['welcome_message'] ?? '');
        $minimizedLabel = trim($_POST['minimized_label'] ?? 'Live Support');

        $updates = [
            'enabled' => $enabled,
            'country_code' => $countryCode,
            'country_name' => $countryName,
            'phone_number' => $phoneNumber,
            'bubble_color' => $bubbleColor,
            'popup_color' => $popupColor,
            'popup_bg_color' => $popupBgColor,
            'position' => $position,
            'header_title' => $headerTitle,
            'header_subtitle' => $headerSubtitle,
            'welcome_message' => $welcomeMessage,
            'minimized_label' => $minimizedLabel !== '' ? $minimizedLabel : 'Live Support',
        ];

        foreach ($updates as $key => $val) {
            Capsule::table('tbladdonmodules')->updateOrInsert(
                ['module' => 'whatsapp_chat', 'setting' => $key],
                ['value' => $val]
            );
        }

        $savedMessage = 'Settings saved successfully!';
    }

    $settings = whatsapp_chat_get_settings();
    $countries = whatsapp_chat_get_countries();

    $positions = [
        'bottom-right'  => 'Bottom Right',
        'bottom-left'   => 'Bottom Left',
        'bottom-center' => 'Bottom Center',
        'top-right'     => 'Top Right',
        'top-left'      => 'Top Left',
        'top-center'    => 'Top Center',
    ];
    ?>
    <style>
        .hb-wc-admin-wrap {
            max-width: 820px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 25px;
            margin-top: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .hb-wc-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .hb-wc-header h2 {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
        }
        .hb-wc-badge {
            background: #f0f4f8;
            color: #334e68;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .hb-wc-color-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .hb-wc-color-picker {
            width: 48px;
            height: 36px;
            padding: 2px;
            border: 1px solid #ccc;
            border-radius: 4px;
            cursor: pointer;
            background: #fff;
        }
        .hb-wc-hex-input {
            width: 120px !important;
            font-family: monospace;
            text-transform: uppercase;
        }
        .hb-wc-preview-dot {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        }
        .hb-wc-preview-box {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            display: inline-block;
            border: 1px solid rgba(0,0,0,0.18);
            box-shadow: 0 2px 6px rgba(0,0,0,0.12);
        }
    </style>

    <div class="hb-wc-admin-wrap">
        <div class="hb-wc-header">
            <div>
                <h2>Whatsapp Chat Configuration</h2>
                <small class="text-muted">Developed by <strong>HostingBarn</strong> &mdash; Client Area Floating WhatsApp Support Widget</small>
            </div>
            <span class="hb-wc-badge">v1.0.0</span>
        </div>

        <?php if ($savedMessage): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($savedMessage); ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?php echo htmlspecialchars($moduleLink); ?>" autocomplete="off">
            <?php echo generate_token('form'); ?>
            <input type="hidden" name="wc_save_settings" value="1">

            <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
                <tr>
                    <td class="fieldlabel" width="28%">Enable Chat Widget</td>
                    <td class="fieldarea">
                        <label class="checkbox-inline">
                            <input type="checkbox" name="enabled" value="1" <?php echo ($settings['enabled'] === '1') ? 'checked' : ''; ?>>
                            Show floating WhatsApp chat widget on all Client Area pages
                        </label>
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Country Dialing Code</td>
                    <td class="fieldarea">
                        <select name="country_select" class="form-control select-inline" style="min-width: 300px; font-size: 14px;">
                            <?php foreach ($countries as $country): ?>
                                <?php
                                    $optionVal = $country['code'] . '|' . $country['name'];
                                    $isSelected = ($settings['country_code'] === $country['code'] && $settings['country_name'] === $country['name'])
                                        || ($settings['country_code'] === $country['code'] && empty($settings['country_name']));
                                ?>
                                <option value="<?php echo htmlspecialchars($optionVal); ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($country['name']) . ' (+' . htmlspecialchars($country['code']) . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">WhatsApp Phone Number</td>
                    <td class="fieldarea">
                        <input type="text" name="phone_number" autocomplete="off" data-lpignore="true" class="form-control input-300" placeholder="e.g. 821234567" value="<?php echo htmlspecialchars($settings['phone_number']); ?>" required>
                        <span class="help-block" style="margin-bottom:0;">Enter your local number without the country code (any leading zero will be stripped automatically).</span>
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Chat Bubble Color</td>
                    <td class="fieldarea">
                        <div class="hb-wc-color-row">
                            <input type="color" id="hb_wc_bubble_picker" class="hb-wc-color-picker" value="<?php echo htmlspecialchars($settings['bubble_color']); ?>">
                            <input type="text" id="hb_wc_bubble_hex" name="bubble_color_hex" autocomplete="off" class="form-control hb-wc-hex-input" maxlength="7" value="<?php echo htmlspecialchars($settings['bubble_color']); ?>" placeholder="#25D366">
                            <button type="button" id="hb_wc_reset_bubble" class="btn btn-default btn-sm">Reset (#25D366)</button>
                            <span id="hb_wc_bubble_preview" class="hb-wc-preview-dot" style="background-color: <?php echo htmlspecialchars($settings['bubble_color']); ?>;" title="Bubble Color Preview"></span>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Popup Header &amp; Button Color</td>
                    <td class="fieldarea">
                        <div class="hb-wc-color-row">
                            <input type="color" id="hb_wc_popup_picker" class="hb-wc-color-picker" value="<?php echo htmlspecialchars($settings['popup_color']); ?>">
                            <input type="text" id="hb_wc_popup_hex" name="popup_color_hex" autocomplete="off" class="form-control hb-wc-hex-input" maxlength="7" value="<?php echo htmlspecialchars($settings['popup_color']); ?>" placeholder="#25D366">
                            <button type="button" id="hb_wc_match_bubble" class="btn btn-default btn-sm">Match Bubble</button>
                            <button type="button" id="hb_wc_reset_popup" class="btn btn-default btn-sm">Reset (#25D366)</button>
                            <span id="hb_wc_popup_preview" class="hb-wc-preview-box" style="background-color: <?php echo htmlspecialchars($settings['popup_color']); ?>;" title="Popup Accent Preview"></span>
                        </div>
                        <span class="help-block" style="margin-bottom:0;">Controls the top banner and "Start WhatsApp Chat" button on the popup box.</span>
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Popup Window Body Color</td>
                    <td class="fieldarea">
                        <div class="hb-wc-color-row">
                            <input type="color" id="hb_wc_bg_picker" class="hb-wc-color-picker" value="<?php echo htmlspecialchars($settings['popup_bg_color']); ?>">
                            <input type="text" id="hb_wc_bg_hex" name="popup_bg_color_hex" autocomplete="off" class="form-control hb-wc-hex-input" maxlength="7" value="<?php echo htmlspecialchars($settings['popup_bg_color']); ?>" placeholder="#EFEAE2">
                            <button type="button" id="hb_wc_reset_bg" class="btn btn-default btn-sm">Reset (#EFEAE2)</button>
                            <span id="hb_wc_bg_preview" class="hb-wc-preview-box" style="background-color: <?php echo htmlspecialchars($settings['popup_bg_color']); ?>;" title="Popup Body Preview"></span>
                        </div>
                        <span class="help-block" style="margin-bottom:0;">Controls the background inside the popup window where the greeting and form sit.</span>
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Screen Position</td>
                    <td class="fieldarea">
                        <select name="position" class="form-control select-inline" style="min-width: 220px;">
                            <?php foreach ($positions as $posKey => $posLabel): ?>
                                <option value="<?php echo $posKey; ?>" <?php echo ($settings['position'] === $posKey) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($posLabel); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Chat Window Title</td>
                    <td class="fieldarea">
                        <input type="text" name="header_title" class="form-control input-400" value="<?php echo htmlspecialchars($settings['header_title']); ?>">
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Chat Window Subtitle</td>
                    <td class="fieldarea">
                        <input type="text" name="header_subtitle" class="form-control input-400" value="<?php echo htmlspecialchars($settings['header_subtitle']); ?>">
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Welcome Greeting</td>
                    <td class="fieldarea">
                        <textarea name="welcome_message" rows="3" class="form-control" style="max-width: 500px;"><?php echo htmlspecialchars($settings['welcome_message']); ?></textarea>
                    </td>
                </tr>

                <tr>
                    <td class="fieldlabel">Minimized Bar Text</td>
                    <td class="fieldarea">
                        <input type="text" name="minimized_label" class="form-control input-300" value="<?php echo htmlspecialchars($settings['minimized_label']); ?>" placeholder="Live Support">
                        <span class="help-block" style="margin-bottom:0;">Text shown on the compact bar when a visitor clicks the close/minimize button on the bubble.</span>
                    </td>
                </tr>
            </table>

            <div class="btn-container" style="margin-top: 20px;">
                <input type="submit" value="Save Changes" class="btn btn-primary">
            </div>
        </form>
    </div>

    <script>
        (function() {
            function bindColorPair(pickerId, hexId, previewId) {
                var picker = document.getElementById(pickerId);
                var hexInput = document.getElementById(hexId);
                var preview = document.getElementById(previewId);

                function setVal(val) {
                    if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
                        var upper = val.toUpperCase();
                        if (picker) picker.value = upper;
                        if (hexInput) hexInput.value = upper;
                        if (preview) preview.style.backgroundColor = upper;
                    }
                }

                if (picker) {
                    picker.addEventListener('input', function() {
                        setVal(picker.value);
                    });
                }

                if (hexInput) {
                    hexInput.addEventListener('input', function() {
                        var val = hexInput.value.trim();
                        if (val && val.charAt(0) !== '#') {
                            val = '#' + val;
                        }
                        setVal(val);
                    });
                }

                return setVal;
            }

            var setBubble = bindColorPair('hb_wc_bubble_picker', 'hb_wc_bubble_hex', 'hb_wc_bubble_preview');
            var setPopup = bindColorPair('hb_wc_popup_picker', 'hb_wc_popup_hex', 'hb_wc_popup_preview');
            var setBg = bindColorPair('hb_wc_bg_picker', 'hb_wc_bg_hex', 'hb_wc_bg_preview');

            var resetBubble = document.getElementById('hb_wc_reset_bubble');
            var matchPopup = document.getElementById('hb_wc_match_bubble');
            var resetPopup = document.getElementById('hb_wc_reset_popup');
            var resetBg = document.getElementById('hb_wc_reset_bg');
            var bubbleHex = document.getElementById('hb_wc_bubble_hex');

            if (resetBubble) {
                resetBubble.addEventListener('click', function() { setBubble('#25D366'); });
            }
            if (matchPopup) {
                matchPopup.addEventListener('click', function() {
                    if (bubbleHex) setPopup(bubbleHex.value);
                });
            }
            if (resetPopup) {
                resetPopup.addEventListener('click', function() { setPopup('#25D366'); });
            }
            if (resetBg) {
                resetBg.addEventListener('click', function() { setBg('#EFEAE2'); });
            }
        })();
    </script>
    <?php
}