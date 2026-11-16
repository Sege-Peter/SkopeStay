<?php
require_once __DIR__ . '/../includes/config.php';

// If already authenticated, redirect straight to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: ../modules/dashboard");
    exit;
}
$page_title = "Sign In | " . brand('hotel_name');
$pal = brand_palette();
// Only allow same-site relative redirects after sign-in
$next = $_GET['next'] ?? '';
if (!preg_match('#^/[A-Za-z0-9_\-./?=&%]*$#', $next) || strpos($next, '//') !== false) $next = '';
$reason = $_GET['reason'] ?? '';
$show_demo = get_setting($pdo, 'show_demo_login', '1') === '1';
$allow_signup = get_setting($pdo, 'allow_public_signup', '0') === '1';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?= e($page_title) ?></title>
    <meta name="robots" content="noindex, follow">
    <?= brand_favicon_tags() ?>

    <!-- Google Fonts: Playfair Display, Montserrat, Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Material Symbols Outlined -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Tailwind CSS with Luxury Theme Tokens -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '<?= $pal['primary'] ?>',
                            dark: '<?= $pal['primary_dark'] ?>',
                            light: '<?= $pal['primary_light'] ?>',
                            subtle: '<?= $pal['primary_subtle'] ?>'
                        },
                        gold: {
                            DEFAULT: '<?= $pal['secondary'] ?>',
                            light: '<?= $pal['secondary_light'] ?>',
                            dark: '<?= $pal['secondary_dark'] ?>',
                            accent: '#F59E0B'
                        },
                        cream: '#FDFBF7'
                    },
                    fontFamily: {
                        display: ['Playfair Display', 'serif'],
                        brand: ['Montserrat', 'sans-serif'],
                        ui: ['Poppins', 'sans-serif'],
                        sans: ['Inter', 'sans-serif']
                    },
                    boxShadow: {
                        'luxury': '0 20px 40px -15px rgba(11, 19, 43, 0.25)',
                        'gold-glow': '0 0 25px rgba(212, 175, 55, 0.35)',
                        'gold-sm': '0 4px 14px rgba(var(--theme-secondary-rgb), 0.25)'
                    },
                    animation: {
                        'slow-zoom': 'slowZoom 28s ease-in-out infinite alternate',
                        'pulse-glow': 'pulseGlow 2.5s ease-in-out infinite'
                    },
                    keyframes: {
                        slowZoom: {
                            '0%': { transform: 'scale(1)' },
                            '100%': { transform: 'scale(1.08)' }
                        },
                        pulseGlow: {
                            '0%, 100%': { opacity: '0.4', transform: 'scale(1)' },
                            '50%': { opacity: '0.8', transform: 'scale(1.03)' }
                        }
                    }
                }
            }
        }
    </script>

    <style>
        <?= brand_css_vars() ?>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            background-color: var(--theme-primary);
        }
        @media (min-width: 1024px) {
            html, body {
                overflow: hidden !important;
            }
        }
        .font-luxury {
            font-family: 'Playfair Display', serif;
        }
        .gold-gradient-text {
            background: linear-gradient(135deg, var(--theme-secondary-light) 0%, var(--theme-secondary) 50%, var(--theme-secondary-dark) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .gold-gradient-bg {
            background: linear-gradient(135deg, var(--theme-secondary-light) 0%, var(--theme-secondary) 60%, var(--theme-secondary-dark) 100%);
        }
        .gold-gradient-btn {
            background: linear-gradient(135deg, var(--theme-secondary) 0%, var(--theme-secondary-dark) 100%);
            color: var(--theme-on-secondary) !important;
            transition: all 0.3s ease;
        }
        .gold-gradient-btn:hover {
            background: linear-gradient(135deg, var(--theme-secondary-light) 0%, var(--theme-secondary) 70%, var(--theme-secondary-dark) 100%);
            box-shadow: 0 8px 20px -4px rgba(var(--theme-secondary-rgb), 0.4);
        }
        .glass-dark-badge {
            background: rgba(var(--theme-primary-rgb), 0.75);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(var(--theme-secondary-rgb), 0.25);
        }
    </style>
</head>
<body class="h-full w-full flex antialiased text-gray-800 selection:bg-gold/30 selection:text-navy">

    <!-- Main Viewport Wrapper: Exactly 100vh on Desktop, scrollable on mobile if needed -->
    <div class="w-full h-full min-h-screen lg:min-h-0 lg:h-screen flex flex-col lg:flex-row overflow-y-auto lg:overflow-hidden">

        <!-- =========================================================================
             LEFT PANEL: CINEMATIC RESORT SHOWCASE (Desktop & Large Screens)
             ========================================================================= -->
        <div class="hidden lg:flex lg:w-7/12 h-full relative flex-col justify-between p-8 xl:p-12 overflow-hidden bg-navy select-none">
            
            <!-- High-Res Luxury Background Imagery -->
            <div class="absolute inset-0 z-0">
                <img src="<?= e(get_setting($pdo, 'login_background', '') ? asset_url(get_setting($pdo, 'login_background', '')) : 'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=2070&auto=format&fit=crop') ?>" 
                     alt="<?= e(brand('hotel_name')) ?> exterior" 
                     class="w-full h-full object-cover animate-slow-zoom opacity-55">
                <!-- Multi-layer cinematic vignette -->
                <div class="absolute inset-0 bg-gradient-to-t from-navy via-navy/60 to-navy/40"></div>
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_bottom_left,rgba(var(--theme-secondary-rgb),0.15),transparent_70%)]"></div>
            </div>

            <!-- Top Left: Brand Header with Logo -->
            <div class="relative z-10 flex items-center justify-between">
                <a href="../" class="inline-flex items-center gap-3 group">
                    <div class="w-10 h-10 xl:w-11 xl:h-11 rounded-xl bg-white/95 p-1 shadow-lg border border-gold/40 flex items-center justify-center group-hover:scale-105 transition-transform duration-300">
                        <img src="<?= e(brand_logo_url()) ?>" alt="<?= e(brand('hotel_name')) ?> logo" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <div class="font-display font-bold text-xl xl:text-2xl text-white tracking-tight leading-none">
                            <?= brand_wordmark() ?>
                        </div>
                        <div class="text-[9px] xl:text-[10px] font-brand font-semibold text-gray-300 tracking-[0.25em] uppercase mt-0.5">
                            <?= e(brand('erp_subtitle')) ?>
                        </div>
                    </div>
                </a>

                <div class="glass-dark-badge px-3.5 py-1 rounded-full flex items-center gap-2 border border-gold/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span class="text-[11px] font-brand tracking-wider uppercase text-gold font-bold">5-Star Verified</span>
                </div>
            </div>

            <!-- Middle Left: Editorial Luxury Quote & Vision -->
            <div class="relative z-10 max-w-lg xl:max-w-xl my-auto py-4">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-gold text-[11px] font-brand font-semibold tracking-widest uppercase mb-4 shadow-sm">
                    <span class="material-symbols-outlined text-[15px]">stars</span>
                    Forbes Hospitality Standards
                </div>
                
                <h2 class="text-3xl xl:text-4xl font-luxury font-bold text-white leading-snug mb-3">
                    <?php
                    // Second half of the tagline gets the accent treatment
                    $tw = preg_split('/\s+/', trim(get_setting($pdo, 'hotel_tagline', 'Where Pure Luxury Meets Intelligent Operations')));
                    $split = max(1, (int)ceil(count($tw) / 2));
                    echo e(implode(' ', array_slice($tw, 0, $split)));
                    if (count($tw) > $split) echo ' <span class="gold-gradient-text italic font-normal">' . e(implode(' ', array_slice($tw, $split))) . '</span>';
                    ?>
                </h2>
                
                <p class="text-gray-300 text-xs xl:text-sm font-light leading-relaxed mb-6">
                    Seamlessly orchestrate guest reservations, banquets, housekeeping turnover, procurement lifecycles, and double-entry financial ledgers through one unified enterprise ecosystem.
                </p>

                <!-- Value Highlights Grid -->
                <div class="grid grid-cols-3 gap-3 pt-3 border-t border-white/15">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gold/15 text-gold flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">room_service</span>
                        </div>
                        <div>
                            <div class="text-white font-bold text-xs">Real-time</div>
                            <div class="text-gray-400 text-[10px]">Guest Folios</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gold/15 text-gold flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">cleaning_services</span>
                        </div>
                        <div>
                            <div class="text-white font-bold text-xs">Smart CMMS</div>
                            <div class="text-gray-400 text-[10px]">Auto Turnover</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-gold/15 text-gold flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">account_balance</span>
                        </div>
                        <div>
                            <div class="text-white font-bold text-xs">Audited GL</div>
                            <div class="text-gray-400 text-[10px]">P&L Analytics</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Left: Security Assurance Footer -->
            <div class="relative z-10 flex items-center justify-between text-[11px] text-gray-400 pt-3 border-t border-white/10 font-sans">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-emerald-400">lock</span>
                    <span>256-Bit TLS Encryption & Role-Based RBAC Protection</span>
                </div>
                <span><?= e(brand_short_name()) ?> Core v2.6.0</span>
            </div>
        </div>

        <!-- =========================================================================
             RIGHT PANEL: MODERN LUXURY LOGIN CARD (Strictly Viewport Fitted)
             ========================================================================= -->
        <div class="w-full lg:w-5/12 h-full flex flex-col justify-between p-5 sm:p-7 xl:p-9 bg-[#FDFBF7] relative overflow-y-auto lg:overflow-hidden">
            
            <!-- Top Controls (Back Link & Brand Pill) -->
            <div class="flex items-center justify-between shrink-0 mb-2">
                <a href="../" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-navy transition-all duration-200 group">
                    <div class="w-7 h-7 rounded-lg bg-gray-100 flex items-center justify-center group-hover:bg-navy group-hover:text-gold transition-colors shadow-sm">
                        <span class="material-symbols-outlined text-[16px] group-hover:-translate-x-0.5 transition-transform">arrow_back</span>
                    </div>
                    <span>Back to Website</span>
                </a>

                <div class="flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>System Active</span>
                </div>
            </div>

            <!-- Main Authentication Card Form Container (Centered, proportional) -->
            <div class="max-w-sm w-full mx-auto my-auto shrink-0 py-1">

                <!-- Logo & Heading Section -->
                <div class="text-center mb-3 xl:mb-4">
                    <!-- Brand Logo Showcase with Luxury Halo -->
                    <div class="relative inline-block mb-2">
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white shadow-luxury p-2 border border-amber-200/60 flex items-center justify-center mx-auto transition-transform duration-300 hover:scale-105">
                            <img src="<?= e(brand_logo_url()) ?>"
                                 alt="<?= e(brand('hotel_name')) ?> logo"
                                 class="w-full h-full object-contain filter drop-shadow-sm">
                        </div>
                        <div class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-navy text-gold flex items-center justify-center shadow-md ring-2 ring-white">
                            <span class="material-symbols-outlined text-[12px]">verified</span>
                        </div>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-luxury font-bold text-navy tracking-tight leading-tight">
                        Welcome to <span class="text-navy"><?= brand_wordmark() ?></span>
                    </h1>
                    <p class="text-xs text-gray-500 mt-1 font-sans font-normal">
                        Sign in to access your administrative suite & guest portal
                    </p>
                </div>

                <?php if ($reason === 'timeout'): ?>
                <div class="mb-3 px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">schedule</span> You were signed out after a period of inactivity.
                </div>
                <?php elseif (isset($_GET['welcome'])): ?>
                <div class="mb-3 px-3 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[12px] font-semibold flex items-start gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">celebration</span>
                    <span>Your hotel is ready! Sign in with the username and password you just chose<?= function_exists('tenant') && tenant() && tenant()['state'] === 'trial' ? '. Your free trial runs for ' . (int)tenant()['days_left'] . ' days' : '' ?>. Bookmark this page: it is your staff sign-in.</span>
                </div>
                <?php elseif ($reason === 'disabled'): ?>
                <div class="mb-3 px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-semibold flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">block</span> This account has been deactivated. Contact your administrator.
                </div>
                <?php endif; ?>

                <?php if ($show_demo): ?>
                <!-- Quick Demo 1-Click Autofill Pill -->
                <div class="mb-3">
                    <button type="button" 
                            id="demoAdminBtn" 
                            class="w-full py-1.5 px-3 rounded-lg bg-amber-50/80 hover:bg-amber-100 border border-amber-200/80 text-amber-900 text-[11px] font-semibold flex items-center justify-between transition-all duration-200 shadow-sm group">
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[15px] text-amber-600 group-hover:scale-110 transition-transform">key</span>
                            <span>Demo: <strong class="text-navy">admin</strong> / <strong class="text-navy">admin123</strong></span>
                        </div>
                        <span class="text-[10px] uppercase tracking-wider text-amber-700 bg-white px-1.5 py-0.5 rounded border border-amber-200 group-hover:bg-amber-600 group-hover:text-white transition-colors">
                            Autofill
                        </span>
                    </button>
                </div>
                <?php endif; ?>

                <!-- Login Form -->
                <form id="loginForm" class="space-y-3" autocomplete="on">
                    
                    <!-- Username or Email Field -->
                    <div>
                        <label for="username" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1">
                            Username or Email
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 group-focus-within:text-gold transition-colors">
                                <span class="material-symbols-outlined text-[18px]">person</span>
                            </div>
                            <input type="text" 
                                   id="username" 
                                   value="<?= e(preg_replace('/[^a-z0-9._]/', '', strtolower((string)($_GET['u'] ?? '')))) ?>"
                                   name="username" 
                                   required 
                                   autocomplete="username"
                                   placeholder="Username or email address" 
                                   class="w-full pl-9 pr-3 py-2 bg-white border border-gray-200 rounded-lg text-xs font-medium text-navy placeholder-gray-400 focus:outline-none focus:border-gold focus:ring-2 focus:ring-gold/20 transition-all shadow-sm">
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-gray-700">
                                Password
                            </label>
                            <a href="#" id="forgotPassBtn" class="text-[11px] font-medium text-gold hover:text-gold-dark hover:underline transition-colors">
                                Forgot?
                            </a>
                        </div>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 group-focus-within:text-gold transition-colors">
                                <span class="material-symbols-outlined text-[18px]">lock</span>
                            </div>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   required 
                                   autocomplete="current-password"
                                   placeholder="••••••••••••" 
                                   class="w-full pl-9 pr-10 py-2 bg-white border border-gray-200 rounded-lg text-xs font-medium text-navy placeholder-gray-400 focus:outline-none focus:border-gold focus:ring-2 focus:ring-gold/20 transition-all shadow-sm">
                            
                            <!-- Toggle Password Visibility -->
                            <button type="button" 
                                    id="togglePassword" 
                                    aria-label="Toggle password visibility"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-navy transition-colors focus:outline-none">
                                <span class="material-symbols-outlined text-[18px]">visibility</span>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me Option -->
                    <div class="flex items-center justify-between pt-0.5">
                        <label class="flex items-center gap-1.5 cursor-pointer select-none">
                            <input type="checkbox" 
                                   id="remember" 
                                   name="remember" 
                                   class="w-3.5 h-3.5 rounded text-navy border-gray-300 focus:ring-gold/40 focus:ring-offset-0 cursor-pointer">
                            <span class="text-xs text-gray-600 font-medium">Keep me signed in</span>
                        </label>
                    </div>

                    <!-- Submit CTA Button -->
                    <button type="submit" 
                            id="submitBtn" 
                            class="w-full py-2.5 px-4 rounded-lg gold-gradient-btn text-navy font-bold text-xs tracking-wide shadow-gold-sm hover:scale-[1.01] active:scale-[0.99] flex items-center justify-center gap-1.5 mt-4 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">login</span>
                        <span>Sign In to Portal</span>
                    </button>
                </form>

                <?php if ($allow_signup): ?>
                <!-- Create Account Link -->
                <div class="text-center pt-3 mt-3 border-t border-gray-200/80">
                    <p class="text-[11px] text-gray-500 font-medium">
                        Don't have an enterprise account? 
                        <a href="signup" class="text-navy font-bold hover:text-gold transition-colors inline-flex items-center gap-0.5">
                            <span>Create an Account</span>
                            <span class="material-symbols-outlined text-[13px]">arrow_forward</span>
                        </a>
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Footer / Copyright (Compact, strictly anchored) -->
            <div class="text-center pt-2 shrink-0 text-[11px] text-gray-400 font-sans">
                <p>&copy; <?= date('Y') ?> <?= e(brand('hotel_name')) ?>.</p>
                <div class="flex justify-center items-center gap-3 mt-1 text-gray-400 text-[10px]">
                    <a href="../terms" class="hover:text-gray-600 transition-colors">Terms</a>
                    <span>•</span>
                    <a href="mailto:<?= e(get_setting($pdo, 'support_email', 'support@skopestay.com')) ?>" class="hover:text-gray-600 transition-colors">IT Support</a>
                    <span>•</span>
                    <a href="../" class="hover:text-gray-600 transition-colors">Guest Portal</a>
                </div>
            </div>
        </div>

    </div>

    <!-- Client-Side Authentication Handler -->
    <script>
        // Password Visibility Toggle
        const toggleBtn = document.getElementById('togglePassword');
        const passInput = document.getElementById('password');
        
        toggleBtn.addEventListener('click', () => {
            const isPassword = passInput.getAttribute('type') === 'password';
            passInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleBtn.querySelector('span').textContent = isPassword ? 'visibility_off' : 'visibility';
        });

        // Demo Admin 1-Click Autofill
        const demoBtn = document.getElementById('demoAdminBtn');
        if (demoBtn) demoBtn.addEventListener('click', () => {
            const userInput = document.getElementById('username');
            userInput.value = 'admin';
            passInput.value = <?= $show_demo ? "'admin123'" : "''" ?>;
            
            // Visual feedback
            userInput.classList.add('ring-2', 'ring-amber-400', 'bg-amber-50/50');
            passInput.classList.add('ring-2', 'ring-amber-400', 'bg-amber-50/50');
            setTimeout(() => {
                userInput.classList.remove('ring-2', 'ring-amber-400', 'bg-amber-50/50');
                passInput.classList.remove('ring-2', 'ring-amber-400', 'bg-amber-50/50');
            }, 1000);

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1800,
                timerProgressBar: true
            });
            Toast.fire({
                icon: 'info',
                title: 'Demo admin credentials loaded'
            });
        });

        // Forgot Password Modal
        document.getElementById('forgotPassBtn').addEventListener('click', (e) => {
            e.preventDefault();
            Swal.fire({
                icon: 'info',
                title: 'Password Recovery',
                html: `
                    <div class="text-left text-sm space-y-2 text-gray-600 mt-2">
                        <p>For security reasons, enterprise passwords must be reset via your Property Administrator or IT Operations.</p>
                        <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 font-mono text-xs text-gray-800">
                            <strong>IT Desk:</strong> <?= e(get_setting($pdo, 'support_email', 'support@skopestay.com')) ?><br>
                            <strong>Phone:</strong> <?= e(get_setting($pdo, 'contact_phone', '')) ?>
                        </div>
                    </div>
                `,
                confirmButtonText: 'Understood',
                confirmButtonColor: '<?= $pal['primary'] ?>'
            });
        });

        // Form Submission with Feedback
        document.getElementById('loginForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            const originalHTML = btn.innerHTML;

            // Loading state
            btn.innerHTML = `
                <span class="material-symbols-outlined animate-spin text-[18px]">sync</span>
                <span>Authenticating...</span>
            `;
            btn.classList.add('opacity-80', 'cursor-wait');
            btn.disabled = true;

            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());

            try {
                const res = await fetch('../api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                const json = await res.json();

                if (json.success) {
                    btn.innerHTML = `
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        <span>Authorized! Redirecting...</span>
                    `;
                    btn.classList.remove('gold-gradient-btn', 'text-navy');
                    btn.classList.add('bg-emerald-600', 'text-white');

                    Swal.fire({
                        icon: 'success',
                        title: 'Welcome Back!',
                        text: 'Authentication successful. Preparing your workspace...',
                        showConfirmButton: false,
                        timer: 1200,
                        timerProgressBar: true
                    }).then(() => {
                        window.location.href = <?= json_encode($next ?: '../modules/dashboard') ?>;
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Authentication Failed',
                        text: json.message || 'Invalid username or password.',
                        confirmButtonText: 'Try Again',
                        confirmButtonColor: '<?= $pal['primary'] ?>'
                    });
                    btn.innerHTML = originalHTML;
                    btn.classList.remove('opacity-80', 'cursor-wait');
                    btn.disabled = false;
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Connection Error',
                    text: 'Unable to reach the authentication server. Please check your connection.',
                    confirmButtonText: 'Retry',
                    confirmButtonColor: '<?= $pal['primary'] ?>'
                });
                btn.innerHTML = originalHTML;
                btn.classList.remove('opacity-80', 'cursor-wait');
                btn.disabled = false;
            }
        });
    </script>
</body>
</html>
