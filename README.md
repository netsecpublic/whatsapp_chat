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
```

---

## Installation & Setup in WHMCS

### Step 1: Upload and Extract `whatsapp_chat.zip`

1. Download **`whatsapp_chat.zip`** from this repository.
2. Open your hosting control panel (**cPanel File Manager**, **Plesk**, or **FTP/SFTP**) and navigate to your WHMCS addon modules folder:
   ```text
   /path/to/whmcs/modules/addons/
   ```
3. Upload **`whatsapp_chat.zip`** into `/modules/addons/` and extract it.
4. Verify that the extracted files sit directly inside `/modules/addons/whatsapp_chat/` (and not nested inside an extra subfolder):
   ```text
   /path/to/whmcs/modules/addons/whatsapp_chat/whatsapp_chat.php
   /path/to/whmcs/modules/addons/whatsapp_chat/hooks.php
   /path/to/whmcs/modules/addons/whatsapp_chat/countries.php
   ```
   *(Optional: Delete `whatsapp_chat.zip` after extracting.)*

### Step 2: Activate the Addon in WHMCS Admin

1. Log in to your **WHMCS Admin Area**.
2. Click the **Wrench icon (System Settings)** in the top-right navigation bar (or **Setup** on older admin themes) and select **Addon Modules**.
3. Scroll down to find **Whatsapp Chat** in the list of available addon modules.
4. Click the green **Activate** button next to **Whatsapp Chat**.
5. Once activated, click **Configure** next to **Whatsapp Chat**.
6. Under **Access Control**, tick the **Admin Role Groups** (e.g., `Full Administrator`) permitted to view and edit the addon settings, then click **Save Changes**.

### Step 3: Configure Your WhatsApp Number & Widget Style

1. In the **WHMCS Admin Area**, open the top navigation menu and go to **Addons** → **Whatsapp Chat**.
2. Fill in your settings:
   - **Enable Chat Widget:** Tick the checkbox to display the widget across all Client Area pages.
   - **Country Dialing Code:** Select your country code from the dropdown (e.g., `South Africa (+27)`).
   - **WhatsApp Phone Number:** Enter your local WhatsApp number without the country code (any leading `0` is stripped automatically).
   - **Chat Bubble Color:** Pick or paste a hex code for the floating circular button and minimized bar (default: `#25D366`).
   - **Popup Header & Button Color:** Pick or paste a hex code for the popup header and **Start WhatsApp Chat** button, or click **Match Bubble**.
   -
