<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

add_hook('ClientAreaFooterOutput', 1, function ($vars) {
    $settings = Capsule::table('tbladdonmodules')
        ->where('module', 'whatsapp_chat')
        ->pluck('value', 'setting')
        ->toArray();

    if (($settings['enabled'] ?? '0') !== '1') {
        return '';
    }

    $countryCode = preg_replace('/\D/', '', $settings['country_code'] ?? '27');
    $localPhone = ltrim(preg_replace('/\D/', '', $settings['phone_number'] ?? ''), '0');
    $fullPhone = $countryCode . $localPhone;

    if (empty($fullPhone)) {
        return '';
    }

    $bubbleColor = strtoupper(trim($settings['bubble_color'] ?? '#25D366'));
    if (!preg_match('/^#[0-9A-F]{6}$/', $bubbleColor)) {
        $bubbleColor = '#25D366';
    }

    $popupColor = strtoupper(trim($settings['popup_color'] ?? $bubbleColor));
    if (!preg_match('/^#[0-9A-F]{6}$/', $popupColor)) {
        $popupColor = $bubbleColor;
    }

    $popupBgColor = strtoupper(trim($settings['popup_bg_color'] ?? '#EFEAE2'));
    if (!preg_match('/^#[0-9A-F]{6}$/', $popupBgColor)) {
        $popupBgColor = '#EFEAE2';
    }

    $position = $settings['position'] ?? 'bottom-right';
    $headerTitle = $settings['header_title'] ?? 'HostingBarn Live Support';
    $headerSubtitle = $settings['header_subtitle'] ?? 'Typically replies within a few minutes';
    $welcomeMessage = $settings['welcome_message'] ?? 'Hi there! How can we help you today?';
    $minimizedLabel = $settings['minimized_label'] ?? 'Live Support';

    $isLoggedIn = false;
    $clientName = '';
    $clientEmail = '';
    $firstDomain = '';

    $clientId = isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : 0;
    if ($clientId > 0) {
        $client = Capsule::table('tblclients')
            ->select('firstname', 'lastname', 'email')
            ->where('id', $clientId)
            ->first();

        if ($client) {
            $isLoggedIn = true;
            $clientName = trim($client->firstname . ' ' . $client->lastname);
            $clientEmail = trim($client->email);

            $hostingDomain = Capsule::table('tblhosting')
                ->where('userid', $clientId)
                ->where('domain', '!=', '')
                ->orderByRaw("FIELD(domainstatus, 'Active', 'Pending', 'Suspended', 'Completed', 'Terminated', 'Cancelled')")
                ->orderBy('id', 'asc')
                ->value('domain');

            if (!empty($hostingDomain)) {
                $firstDomain = trim($hostingDomain);
            } else {
                $registeredDomain = Capsule::table('tbldomains')
                    ->where('userid', $clientId)
                    ->where('domain', '!=', '')
                    ->orderByRaw("FIELD(status, 'Active', 'Pending', 'Pending Transfer', 'Grace', 'Redemption', 'Expired', 'Cancelled')")
                    ->orderBy('id', 'asc')
                    ->value('domain');

                if (!empty($registeredDomain)) {
                    $firstDomain = trim($registeredDomain);
                }
            }
        }
    }

    $configJson = json_encode([
        'phone' => $fullPhone,
        'isLoggedIn' => $isLoggedIn,
        'clientName' => $clientName,
        'clientEmail' => $clientEmail,
        'firstDomain' => $firstDomain,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    $escColor = htmlspecialchars($bubbleColor, ENT_QUOTES, 'UTF-8');
    $escPopupColor = htmlspecialchars($popupColor, ENT_QUOTES, 'UTF-8');
    $escPopupBgColor = htmlspecialchars($popupBgColor, ENT_QUOTES, 'UTF-8');
    $escPos = htmlspecialchars($position, ENT_QUOTES, 'UTF-8');
    $escTitle = htmlspecialchars($headerTitle, ENT_QUOTES, 'UTF-8');
    $escSubtitle = htmlspecialchars($headerSubtitle, ENT_QUOTES, 'UTF-8');
    $escWelcome = nl2br(htmlspecialchars($welcomeMessage, ENT_QUOTES, 'UTF-8'));
    $escMinLabel = htmlspecialchars($minimizedLabel, ENT_QUOTES, 'UTF-8');
    $escClientName = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
    $escClientEmail = htmlspecialchars($clientEmail, ENT_QUOTES, 'UTF-8');
    $escFirstDomain = htmlspecialchars($firstDomain, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!-- HostingBarn Whatsapp Chat Widget -->
<style>
    :root {
        --hb-wc-color: {$escColor};
        --hb-wc-popup-color: {$escPopupColor};
        --hb-wc-popup-bg: {$escPopupBgColor};
    }

    #hb-wc-container {
        position: fixed;
        z-index: 2147483647;
        pointer-events: auto;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        display: flex;
        flex-direction: column;
    }

    #hb-wc-container.pos-bottom-right { bottom: 20px; right: 20px; align-items: flex-end; }
    #hb-wc-container.pos-bottom-left  { bottom: 20px; left: 20px; align-items: flex-start; }
    #hb-wc-container.pos-bottom-center { bottom: 20px; left: 50%; transform: translateX(-50%); align-items: center; }
    #hb-wc-container.pos-top-right    { top: 20px; right: 20px; align-items: flex-end; }
    #hb-wc-container.pos-top-left     { top: 20px; left: 20px; align-items: flex-start; }
    #hb-wc-container.pos-top-center   { top: 20px; left: 50%; transform: translateX(-50%); align-items: center; }

    #hb-wc-container.pos-top-right .hb-wc-window,
    #hb-wc-container.pos-top-left .hb-wc-window,
    #hb-wc-container.pos-top-center .hb-wc-window {
        order: 2;
        margin-top: 12px;
        margin-bottom: 0;
    }

    .hb-wc-bubble-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .hb-wc-bubble {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background-color: var(--hb-wc-color);
        color: #ffffff;
        border: none;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        padding: 0;
    }

    .hb-wc-bubble:hover {
        transform: scale(1.06);
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.3);
    }

    .hb-wc-bubble-minimize {
        position: absolute;
        top: -4px;
        right: -4px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #222;
        color: #fff;
        border: 2px solid #fff;
        font-size: 13px;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 2px 5px rgba(0,0,0,0.25);
        padding: 0;
        z-index: 2;
        transition: background 0.15s ease;
    }

    .hb-wc-bubble-minimize:hover {
        background: #d93025;
    }

    .hb-wc-min-bar {
        display: none;
        align-items: center;
        gap: 8px;
        background-color: var(--hb-wc-color);
        color: #ffffff;
        border: none;
        border-radius: 999px;
        padding: 8px 16px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
        transition: transform 0.15s ease, opacity 0.15s ease;
    }

    .hb-wc-min-bar:hover {
        transform: translateY(-2px);
    }

    #hb-wc-container.is-minimized .hb-wc-bubble-wrap,
    #hb-wc-container.is-minimized .hb-wc-window {
        display: none !important;
    }

    #hb-wc-container.is-minimized .hb-wc-min-bar {
        display: inline-flex;
    }

    .hb-wc-window {
        display: none;
        width: 340px;
        max-width: calc(100vw - 32px);
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.22);
        overflow: hidden;
        margin-bottom: 14px;
        border: 1px solid rgba(0,0,0,0.08);
        animation: hbWcFadeIn 0.2s ease-out;
    }

    .hb-wc-window.is-open {
        display: block;
    }

    @keyframes hbWcFadeIn {
        from { opacity: 0; transform: translateY(8px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .hb-wc-win-header {
        background-color: var(--hb-wc-popup-color);
        color: #ffffff;
        padding: 15px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .hb-wc-win-header-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .hb-wc-win-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(255,255,255,0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .hb-wc-win-title {
        font-size: 15px;
        font-weight: 700;
        margin: 0;
        line-height: 1.2;
        color: #fff;
    }

    .hb-wc-win-sub {
        font-size: 11px;
        opacity: 0.92;
        margin-top: 2px;
    }

    .hb-wc-win-close {
        background: transparent;
        border: none;
        color: #ffffff;
        font-size: 22px;
        line-height: 1;
        cursor: pointer;
        padding: 0 4px;
        opacity: 0.85;
    }

    .hb-wc-win-close:hover {
        opacity: 1;
    }

    .hb-wc-win-body {
        background-color: var(--hb-wc-popup-bg);
        padding: 14px;
    }

    .hb-wc-greeting {
        background: #ffffff;
        color: #1f2937;
        padding: 10px 12px;
        border-radius: 0 10px 10px 10px;
        font-size: 13px;
        line-height: 1.45;
        box-shadow: 0 1px 2px rgba(0,0,0,0.08);
        margin-bottom: 12px;
    }

    .hb-wc-client-badge {
        background: #e7f6ec;
        border: 1px solid #b7e4c7;
        color: #1b4332;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 12px;
        margin-bottom: 10px;
        line-height: 1.4;
    }

    .hb-wc-field {
        margin-bottom: 9px;
    }

    .hb-wc-field label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 3px;
    }

    .hb-wc-input,
    .hb-wc-textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 13px;
        color: #111827;
        background: #ffffff;
        outline: none;
        transition: border-color 0.15s ease;
    }

    .hb-wc-input:focus,
    .hb-wc-textarea:focus {
        border-color: var(--hb-wc-popup-color);
    }

    .hb-wc-textarea {
        resize: vertical;
        min-height: 72px;
    }

    .hb-wc-error {
        color: #dc2626;
        font-size: 12px;
        margin-bottom: 8px;
        display: none;
    }

    .hb-wc-submit {
        width: 100%;
        background-color: var(--hb-wc-popup-color);
        color: #ffffff;
        border: none;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        transition: filter 0.15s ease;
    }

    .hb-wc-submit:hover {
        filter: brightness(0.94);
    }
</style>

<div id="hb-wc-container" class="pos-{$escPos}">
    <div id="hb-wc-window" class="hb-wc-window" role="dialog" aria-label="{$escTitle}">
        <div class="hb-wc-win-header">
            <div class="hb-wc-win-header-info">
                <div class="hb-wc-win-avatar">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/></svg>
                </div>
                <div>
                    <div class="hb-wc-win-title">{$escTitle}</div>
                    <div class="hb-wc-win-sub">{$escSubtitle}</div>
                </div>
            </div>
            <button type="button" id="hb-wc-win-close" class="hb-wc-win-close" title="Close chat window">&times;</button>
        </div>

        <div class="hb-wc-win-body">
            <div class="hb-wc-greeting">{$escWelcome}</div>

            <form id="hb-wc-form" novalidate>
                <div id="hb-wc-guest-fields">
                    <div class="hb-wc-field">
                        <label for="hb-wc-name">Your Name *</label>
                        <input type="text" id="hb-wc-name" class="hb-wc-input" placeholder="e.g. John Doe" value="{$escClientName}" required>
                    </div>
                    <div class="hb-wc-field">
                        <label for="hb-wc-email">Email Address *</label>
                        <input type="email" id="hb-wc-email" class="hb-wc-input" placeholder="e.g. john@example.com" value="{$escClientEmail}" required>
                    </div>
                </div>

                <div id="hb-wc-logged-in-summary" class="hb-wc-client-badge" style="display:none;">
                    <strong>Chatting as:</strong> {$escClientName} ({$escClientEmail})
                    <span id="hb-wc-domain-line" style="display:none;"><br><strong>Primary Domain:</strong> {$escFirstDomain}</span>
                </div>

                <div class="hb-wc-field">
                    <label for="hb-wc-question">How can we help you? *</label>
                    <textarea id="hb-wc-question" class="hb-wc-textarea" placeholder="Type your question here..." required></textarea>
                </div>

                <div id="hb-wc-error" class="hb-wc-error"></div>

                <button type="submit" class="hb-wc-submit">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                    Start WhatsApp Chat
                </button>
            </form>
        </div>
    </div>

    <div class="hb-wc-bubble-wrap">
        <button type="button" id="hb-wc-bubble" class="hb-wc-bubble" aria-label="Open WhatsApp Chat" title="Chat with us on WhatsApp">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="currentColor"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12s5.373 12 12 12 12-5.373 12-12-5.373-12-12-12zm.029 18.88c-1.161 0-2.305-.292-3.318-.844l-3.677.964.984-3.595c-.607-1.052-.927-2.246-.926-3.468.001-3.825 3.113-6.937 6.937-6.937 1.856.001 3.598.723 4.907 2.034 1.31 1.311 2.031 3.054 2.03 4.908-.001 3.825-3.113 6.938-6.937 6.938z"/></svg>
        </button>
        <button type="button" id="hb-wc-minimize-btn" class="hb-wc-bubble-minimize" title="Minimize to bar" aria-label="Minimize chat bubble">&times;</button>
    </div>

    <button type="button" id="hb-wc-min-bar" class="hb-wc-min-bar" title="Open Live Support">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/></svg>
        <span>{$escMinLabel}</span>
    </button>
</div>

<script>
(function() {
    var cfg = {$configJson};
    var STORAGE_KEY = 'hb_wc_minimized';

    function setupLoggedInState() {
        if (cfg.isLoggedIn && cfg.clientName && cfg.clientEmail) {
            var guestFields = document.getElementById('hb-wc-guest-fields');
            var summaryBadge = document.getElementById('hb-wc-logged-in-summary');
            var domainLine = document.getElementById('hb-wc-domain-line');
            if (guestFields) guestFields.style.display = 'none';
            if (summaryBadge) summaryBadge.style.display = 'block';
            if (domainLine && cfg.firstDomain) domainLine.style.display = 'inline';
        }
        try {
            var container = document.getElementById('hb-wc-container');
            if (container && localStorage.getItem(STORAGE_KEY) === '1') {
                container.classList.add('is-minimized');
            }
        } catch (e) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupLoggedInState);
    } else {
        setupLoggedInState();
    }

    document.addEventListener('click', function(e) {
        var target = e.target;
        if (!target) return;

        var container = document.getElementById('hb-wc-container');
        var chatWindow = document.getElementById('hb-wc-window');
        if (!container || !chatWindow) return;

        if (target.closest('#hb-wc-minimize-btn')) {
            e.preventDefault();
            e.stopPropagation();
            chatWindow.classList.remove('is-open');
            container.classList.add('is-minimized');
            try { localStorage.setItem(STORAGE_KEY, '1'); } catch (err) {}
            return;
        }

        if (target.closest('#hb-wc-min-bar')) {
            e.preventDefault();
            e.stopPropagation();
            container.classList.remove('is-minimized');
            chatWindow.classList.add('is-open');
            try { localStorage.removeItem(STORAGE_KEY); } catch (err) {}
            return;
        }

        if (target.closest('#hb-wc-win-close')) {
            e.preventDefault();
            e.stopPropagation();
            chatWindow.classList.remove('is-open');
            return;
        }

        if (target.closest('#hb-wc-bubble')) {
            e.preventDefault();
            e.stopPropagation();
            var isOpen = chatWindow.classList.toggle('is-open');
            if (isOpen) {
                var qInput = document.getElementById('hb-wc-question');
                var nInput = document.getElementById('hb-wc-name');
                if (cfg.isLoggedIn && qInput) {
                    qInput.focus();
                } else if (nInput) {
                    nInput.focus();
                }
            }
        }
    }, true);

    document.addEventListener('submit', function(e) {
        var form = e.target;
        if (!form || form.id !== 'hb-wc-form') return;
        e.preventDefault();

        var errorBox = document.getElementById('hb-wc-error');
        var nameInput = document.getElementById('hb-wc-name');
        var emailInput = document.getElementById('hb-wc-email');
        var questionInput = document.getElementById('hb-wc-question');

        if (errorBox) errorBox.style.display = 'none';

        var name = cfg.isLoggedIn ? cfg.clientName : (nameInput ? nameInput.value.trim() : '');
        var email = cfg.isLoggedIn ? cfg.clientEmail : (emailInput ? emailInput.value.trim() : '');
        var question = questionInput ? questionInput.value.trim() : '';

        if (!name) {
            showError('Please enter your name.');
            if (nameInput) nameInput.focus();
            return;
        }
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showError('Please enter a valid email address.');
            if (emailInput) emailInput.focus();
            return;
        }
        if (!question) {
            showError('Please enter your question.');
            if (questionInput) questionInput.focus();
            return;
        }

        var lines = [
            '*New Support Inquiry*',
            '*Name:* ' + name,
            '*Email:* ' + email,
            cfg.isLoggedIn
                ? '*Account Status:* Registered Client' + (cfg.firstDomain ? '\\n*Primary Domain:* ' + cfg.firstDomain : '')
                : '*Account Status:* Guest Visitor',
            '',
            '*Question:*',
            question
        ];

        var waUrl = 'https://wa.me/' + cfg.phone + '?text=' + encodeURIComponent(lines.join('\\n'));
        window.open(waUrl, '_blank', 'noopener,noreferrer');

        function showError(msg) {
            if (!errorBox) return;
            errorBox.textContent = msg;
            errorBox.style.display = 'block';
        }
    }, true);
})();
</script>
HTML;
});