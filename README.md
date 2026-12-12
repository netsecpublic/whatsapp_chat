# WhatsApp Chat for WHMCS

A lightweight, customizable WHMCS Client Area addon that adds a floating WhatsApp pre-chat widget with automatic logged-in client and primary domain detection.

Developed by [HostingBarn](https://hostingbarn.africa).

---

## Features

- **Automatic Client & Domain Detection:** Detects logged-in WHMCS clients (`$_SESSION['uid']`) and automatically attaches their full name, email address, and primary active hosting or registered domain to the WhatsApp inquiry.
- **Pre-Chat Guest Form:** Collects Name, Email, and Question with client-side validation from non-logged-in visitors before opening WhatsApp.
- **Full Brand Color Customization:** Configure the **Chat Bubble Color**, **Popup Header & Button Color**, and **Popup Window Body Color** via color pickers or hex codes in WHMCS Admin.
- **Flexible Screen Positioning:** Place the widget at `Bottom Right`, `Bottom Left`, `Bottom Center`, `Top Right`, `Top Left`, or `Top Center`.
- **Minimize & Restore Bar:** Visitors can minimize the floating bubble into a compact support bar (`localStorage` persisted) and reopen it with one click.
- **Smart Phone Number Formatting:** Select your country dialing code and enter your local number; leading zeros are stripped automatically to generate valid `https://wa.me/` links.
- **Zero Core File Modifications:** Injects cleanly into the Client Area via the `ClientAreaFooterOutput` hook.

---

## Requirements

- WHMCS 8.x or newer
- PHP 7.4 or newer (PHP 8.1+ recommended)

---

## Package Contents (`whatsapp_chat.zip`)

```text
whatsapp_chat.zip
└── whatsapp_chat/
    ├── whatsapp_chat.php
    ├── hooks.php
    └── countries.php
