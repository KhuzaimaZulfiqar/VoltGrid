<?php
/**
 * =============================================================================
 * VoltGrid — Shared Multi-Page Layout (Clean Left Sidebar + Theme Switcher)
 * File: /includes/layout.php
 * =============================================================================
 * Included by index.php, appliances.php, schedules.php, simulator.php,
 * analytics.php, and settings.php so navigation, active site switcher,
 * Light/Dark theme toggle, and user account state stay 100% consistent.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/api/security.php';

init_secure_session();

/**
 * Renders the HTML head, responsive sidebar navigation, and opening <main>.
 */
function render_page_start(string $pageTitle, string $activeNav, string $pageSubtitle = ''): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    $user = $_SESSION['voltgrid_user'] ?? null;
    $userName  = is_array($user) ? (string) ($user['full_name'] ?? 'Demo Homeowner') : 'Guest Mode';
    $userEmail = is_array($user) ? (string) ($user['email'] ?? '') : 'Click to sign in';
    $isSignedIn = is_array($user);
    $initials = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $userName) ?: 'VG', 0, 2));

    $navItems = [
        [
            'key'   => 'home',
            'href'  => 'index.php',
            'label' => 'Home Overview',
            'icon'  => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6h-5v6H4a1 1 0 0 1-1-1v-9.5z"/>',
        ],
        [
            'key'   => 'appliances',
            'href'  => 'appliances.php',
            'label' => 'My Appliances',
            'icon'  => '<rect x="3" y="4" width="18" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="18" x2="12" y2="21"/>',
        ],
        [
            'key'   => 'schedules',
            'href'  => 'schedules.php',
            'label' => 'Smart Rules',
            'icon'  => '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/>',
        ],
        [
            'key'   => 'simulator',
            'href'  => 'simulator.php',
            'label' => 'Outage Simulator',
            'icon'  => '<polyline points="13 2 4 14 12 14 11 22 20 10 12 10 13 2"/>',
        ],
        [
            'key'   => 'analytics',
            'href'  => 'analytics.php',
            'label' => 'Bills & Analytics',
            'icon'  => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        ],
        [
            'key'   => 'settings',
            'href'  => 'settings.php',
            'label' => 'Settings',
            'icon'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        ],
    ];
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> — VoltGrid</title>
    <script>
        // Apply saved theme immediately before first paint to prevent flash
        (function () {
            try {
                var saved = localStorage.getItem('voltgrid_theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-page="<?php echo htmlspecialchars($activeNav, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Mobile Header (visible below 960px) -->
    <div class="mobile-topbar no-print">
        <button type="button" id="mobileMenuBtn" class="icon-btn" aria-label="Open navigation menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <a href="index.php" class="mobile-brand">
            <span class="brand-badge">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="13 2 4 14 12 14 11 22 20 10 12 10 13 2"></polyline>
                </svg>
            </span>
            <span>VoltGrid</span>
        </a>
        <a href="login.php" class="btn btn-ghost btn-sm"><?php echo $isSignedIn ? htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') : 'Sign In'; ?></a>
    </div>

    <div id="sidebarBackdrop" class="sidebar-backdrop no-print"></div>

    <div class="app-shell">
        <!-- CLEAN LEFT SIDEBAR NAVIGATION -->
        <aside id="appSidebar" class="app-sidebar no-print" aria-label="Primary Navigation">
            <div class="sidebar-top">
                <a href="index.php" class="sidebar-brand">
                    <span class="brand-badge" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="13 2 4 14 12 14 11 22 20 10 12 10 13 2"></polyline>
                        </svg>
                    </span>
                    <div>
                        <div class="brand-name">VoltGrid</div>
                        <div class="brand-sub">Smart Solar Home</div>
                    </div>
                </a>

                <!-- Active Site Quick Selector -->
                <div class="sidebar-site-picker">
                    <label for="globalSiteSelect">Active Location</label>
                    <select id="globalSiteSelect" class="form-select form-select-sm" aria-label="Select active solar site">
                        <option value="1">Residential Solar Home</option>
                        <option value="2">University Computer Lab</option>
                        <option value="3">Small Medical Clinic</option>
                    </select>
                </div>

                <!-- Navigation Menu -->
                <nav class="sidebar-nav">
                    <?php foreach ($navItems as $item): ?>
                        <?php $isActive = ($activeNav === $item['key']); ?>
                        <a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="nav-link<?php echo $isActive ? ' active' : ''; ?>"
                           <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <?php echo $item['icon']; ?>
                            </svg>
                            <span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <div class="sidebar-footer">
                <!-- Clean Light / Dark Theme Toggle -->
                <button type="button" id="themeToggleBtn" class="theme-toggle-btn" aria-label="Switch between Light and Dark theme">
                    <span class="theme-toggle-label">
                        <svg id="themeIconSun" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <circle cx="12" cy="12" r="4"></circle>
                            <line x1="12" y1="2" x2="12" y2="4"></line>
                            <line x1="12" y1="20" x2="12" y2="22"></line>
                            <line x1="4.93" y1="4.93" x2="6.34" y2="6.34"></line>
                            <line x1="17.66" y1="17.66" x2="19.07" y2="19.07"></line>
                            <line x1="2" y1="12" x2="4" y2="12"></line>
                            <line x1="20" y1="12" x2="22" y2="12"></line>
                            <line x1="4.93" y1="19.07" x2="6.34" y2="17.66"></line>
                            <line x1="17.66" y1="6.34" x2="19.07" y2="4.93"></line>
                        </svg>
                        <span id="themeToggleText">Light Mode</span>
                    </span>
                    <span class="theme-pill-indicator" id="themePillTrack">
                        <span class="theme-pill-thumb"></span>
                    </span>
                </button>

                <!-- User Account Card -->
                <div class="sidebar-account">
                    <div class="account-avatar"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="account-meta">
                        <div class="account-name"><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="account-sub"><?php echo htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <?php if ($isSignedIn): ?>
                        <button type="button" id="sidebarLogoutBtn" class="icon-btn icon-btn-sm" title="Sign out" aria-label="Sign out">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                        </button>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-soft btn-xs">Sign In</a>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

        <!-- MAIN CONTENT AREA -->
        <main class="app-main">
            <div class="page-container">
                <header class="page-header">
                    <div>
                        <h1 class="page-title"><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                        <?php if ($pageSubtitle !== ''): ?>
                            <p class="page-subtitle"><?php echo htmlspecialchars($pageSubtitle, ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                    </div>
                    <div id="pageHeaderActions" class="page-header-actions"></div>
                </header>

                <!-- Non-fatal setup / notification toast banner -->
                <div id="globalNotice" class="notice-banner hidden" role="alert">
                    <div>
                        <strong id="globalNoticeTitle">Notice</strong>
                        <p id="globalNoticeMsg"></p>
                    </div>
                    <button type="button" id="globalNoticeClose" class="btn btn-ghost btn-xs">Dismiss</button>
                </div>
    <?php
}

/**
 * Closes <main>, loads jQuery + shared VoltGrid core & assistant scripts.
 *
 * @param array<int, string> $extraScripts
 */
function render_page_end(array $extraScripts = []): void
{
    ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
            integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
            crossorigin="anonymous"></script>
    <script src="assets/js/bg_motion.js"></script>
    <script src="assets/js/canvas_grid.js"></script>
    <script src="assets/js/app.js"></script>
    <script src="assets/js/assistant.js"></script>
    <?php foreach ($extraScripts as $src): ?>
        <script src="<?php echo htmlspecialchars($src, ENT_QUOTES, 'UTF-8'); ?>"></script>
    <?php endforeach; ?>
</body>
</html>
    <?php
}

