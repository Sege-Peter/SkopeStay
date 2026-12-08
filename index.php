<?php
require_once 'includes/config.php';

/** Short caption for a venue card, based on what the venue is (not its position on the page). */
function venue_caption(array $hall): string
{
    $name = strtolower((string)($hall['name'] ?? ''));
    if (preg_match('/garden|lawn|ground|terrace|outdoor|beach|pool/', $name)) return 'Outdoor Elegance';
    if (preg_match('/board|meeting|executive|summit/', $name) || (int)($hall['capacity'] ?? 0) <= 40) return 'Executive Meetings';
    return 'Signature Venue';
}

// Fetch Live Real-Time Statistics
$total_rooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn() ?: 0;
$occupied_rooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'Occupied'")->fetchColumn() ?: 0;
$available_rooms = max(0, $total_rooms - $occupied_rooms);

$total_halls = $pdo->query("SELECT COUNT(*) FROM halls")->fetchColumn() ?: 0;
$booked_halls = $pdo->query("SELECT COUNT(DISTINCT hall_id) FROM hall_bookings WHERE event_date = CURDATE() AND status != 'Cancelled'")->fetchColumn() ?: 0;
$available_halls = max(0, $total_halls - $booked_halls);

$pool_capacity = 100;
$pool_visitors_today = $pdo->query("SELECT COALESCE(SUM(number_of_guests),0) FROM pool_passes WHERE visit_date = CURDATE()")->fetchColumn() ?: 0;
$available_pool_slots = max(0, $pool_capacity - $pool_visitors_today);

$total_tables = 20;
$occupied_tables = $pdo->query("SELECT COUNT(*) FROM restaurant_orders WHERE DATE(created_at) = CURDATE() AND status NOT IN ('Served','Paid','Completed','Cancelled')")->fetchColumn() ?: 0;
$available_tables = max(0, $total_tables - $occupied_tables);

// Fetch Accommodations (Suites & Rooms)
$featured_rooms = $pdo->query("SELECT * FROM rooms ORDER BY price DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Halls & Venues
$halls = $pdo->query("SELECT * FROM halls LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Dining Items
try {
    $restaurant_items = $pdo->query("SELECT * FROM restaurant_items WHERE status = 'Available' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $restaurant_items = [];
}

// High-Resolution Fallback Imagery for 5-Star Luxury Feel
$room_imagery = [
    'Presidential Suite' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=1200&auto=format&fit=crop',
    'Executive Suite'    => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=1200&auto=format&fit=crop',
    'Honeymoon Suite'    => 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?q=80&w=1200&auto=format&fit=crop',
    'Family Suite'       => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?q=80&w=1200&auto=format&fit=crop',
    'Deluxe King'        => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?q=80&w=1200&auto=format&fit=crop',
    'Single Standard'    => 'https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?q=80&w=1200&auto=format&fit=crop'
];

$hall_imagery = [
    'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?q=80&w=1600&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=1200&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1556761223-4c4282c73f77?q=80&w=1200&auto=format&fit=crop'
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth overflow-x-hidden w-full">
<head>
    <title><?= e(brand('hotel_name')) ?> | Luxury Resort, Suites & Smart Bookings</title>
<?php
$seo = [
    'title' => brand('hotel_name') . ' | Luxury Resort, Suites & Smart Bookings',
    'path' => '',
    'image' => 'home',
    'image_alt' => brand('hotel_name') . ' – resort exterior and poolside loungers',
    'jsonld' => [
        seo_hotel_jsonld(),
        ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => brand('hotel_name'), 'url' => seo_url(), 'publisher' => ['@id' => seo_url('#hotel')]],
    ],
];
include 'includes/public_head.php'; ?>
    <link rel="stylesheet" href="<?= asset_url('assets/css/booking.css') ?>?v=1">
</head>
<body class="text-navy relative flex flex-col min-h-screen">
<?php include 'includes/public_header.php'; ?>

    <!-- =========================================================================
         1. CINEMATIC HERO SECTION
         ========================================================================= -->
    <section class="hero-v2 relative min-h-[88vh] lg:min-h-[92vh] w-full overflow-hidden flex items-center bg-navy pt-28 pb-40 lg:pt-32 lg:pb-48">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=2070&auto=format&fit=crop"
                 class="w-full h-full object-cover animate-slow-zoom" alt="<?= e(brand('hotel_name')) ?> exterior">
            <div class="absolute inset-0 hero-v2-shade"></div>
        </div>

        <div class="relative z-10 w-full max-w-7xl mx-auto px-5 sm:px-8 text-center lg:text-left" data-aos="fade-up" data-aos-duration="1000">
            <div class="max-w-3xl mx-auto lg:mx-0">
                <p class="font-script text-gold text-2xl sm:text-3xl mb-3 flex items-center gap-3 justify-center lg:justify-start">
                    Time to unwind <span class="material-symbols-outlined text-white/80 text-3xl -rotate-12">flight</span>
                </p>
                <h1 class="hero-v2-title text-white text-4xl sm:text-6xl xl:text-7xl leading-[1.05] mb-6">
                    Where Timeless Elegance<br>
                    Meets <span class="font-script text-gold font-normal hero-v2-script">Smart Comfort</span>
                </h1>
                <p class="text-white/85 text-base sm:text-lg max-w-xl mx-auto lg:mx-0 mb-9 leading-relaxed">
                    Bespoke suites, signature dining, events and poolside leisure at <?= e(brand('hotel_name')) ?>, with instant online booking.
                </p>
                <div class="flex flex-col sm:flex-row gap-5 justify-center lg:justify-start items-center">
                    <button onclick="openBookingWizard('Room')" class="hero-v2-cta w-full sm:w-auto px-7 py-4 rounded-xl font-ui font-bold text-base flex items-center justify-center gap-2.5">
                        <span>Reserve your stay</span>
                        <span class="material-symbols-outlined text-xl">calendar_month</span>
                    </button>
                    <a href="#rooms" class="group flex items-center gap-3 text-white font-ui font-semibold text-sm text-left">
                        <span class="w-12 h-12 rounded-full border-2 border-white/80 flex items-center justify-center group-hover:bg-white group-hover:text-navy transition-colors">
                            <span class="material-symbols-outlined">arrow_downward</span>
                        </span>
                        <span>Explore suites<small class="block font-normal text-white/70"><?= (int)$available_rooms ?> available today</small></span>
                    </a>
                </div>
            </div>
        </div>

    </section>

    <!-- =========================================================================
         2. QUICK SEARCH CARD
         ========================================================================= -->
    <div class="relative z-30 max-w-6xl mx-auto -mt-28 sm:-mt-32 px-4 sm:px-6 w-full" data-aos="fade-up" data-aos-delay="100">
        <div class="bg-white rounded-3xl shadow-2xl p-4 sm:p-6 font-ui text-navy">
            <div class="flex gap-1 sm:gap-2 overflow-x-auto pb-4 -mx-1 px-1" role="tablist" aria-label="What to book">
                <?php foreach ([['Room', 'king_bed', 'Rooms'], ['Hall', 'event_seat', 'Venues'], ['Restaurant', 'restaurant', 'Dining'], ['Pool', 'pool', 'Pool pass']] as $i => [$val, $ic, $lbl]): ?>
                <button type="button" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" data-quick-service="<?= $val ?>" class="quick-tab shrink-0 flex items-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors">
                    <span class="material-symbols-outlined text-[20px]"><?= $ic ?></span><?= $lbl ?>
                </button>
                <?php endforeach; ?>
            </div>
            <form onsubmit="event.preventDefault(); triggerQuickSearch();" class="grid grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] gap-3 items-stretch">
                <input type="hidden" id="quick-service" value="Room">
                <label class="quick-field">
                    <small>Check-in</small>
                    <span class="flex items-center justify-between gap-2"><input type="date" id="quick-check-in" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>"><span class="material-symbols-outlined">calendar_today</span></span>
                </label>
                <label class="quick-field">
                    <small>Check-out</small>
                    <span class="flex items-center justify-between gap-2"><input type="date" id="quick-check-out" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>"><span class="material-symbols-outlined">event</span></span>
                </label>
                <label class="quick-field col-span-2 lg:col-span-1">
                    <small>Guests</small>
                    <span class="flex items-center justify-between gap-2">
                        <select id="quick-guests">
                            <option value="1">1 guest</option>
                            <option value="2" selected>2 guests</option>
                            <option value="3">3 guests</option>
                            <option value="4">4 guests</option>
                            <option value="6">5 or more</option>
                        </select>
                        <span class="material-symbols-outlined">person</span>
                    </span>
                </label>
                <button type="submit" class="col-span-2 lg:col-span-1 bg-navy text-white font-bold rounded-2xl px-7 py-4 flex items-center justify-center gap-2 hover:opacity-90 transition-opacity">
                    Search now <span class="material-symbols-outlined">search</span>
                </button>
            </form>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6 mt-8 px-1 font-ui">
            <?php foreach ([['verified_user', 'Best direct rate', 'Book here for our lowest price'], ['support_agent', '24/7 front desk', 'We are here whenever you need us'], ['hotel', 'Handpicked rooms', 'Clean, comfortable and ready'], ['lock', 'Secure booking', 'Nothing to pay until you arrive']] as [$ic, $t, $d]): ?>
            <div class="flex items-start gap-3">
                <span class="w-12 h-12 shrink-0 rounded-full border border-gray-200 bg-white flex items-center justify-center text-navy"><span class="material-symbols-outlined"><?= $ic ?></span></span>
                <span><b class="block text-sm text-navy"><?= $t ?></b><span class="text-xs text-gray-500 leading-snug"><?= $d ?></span></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Main Body Container -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-14 sm:py-20 space-y-24">
        
        <!-- =====================================================================
             3. LIVE REAL-TIME PROPERTY METRICS
             ===================================================================== -->
        <section data-aos="fade-up" class="w-full">
            <div class="text-center mb-10">
                <span class="font-brand text-gold tracking-[0.2em] text-xs font-bold uppercase block mb-2">Live Availability Metrics</span>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-navy">Real-Time Facility Status</h2>
                <div class="w-16 h-1 bg-gold mx-auto mt-3 rounded-full"></div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <!-- Rooms Free -->
                <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-luxury hover-lift text-center border border-gray-100 flex flex-col items-center">
                    <div class="w-14 h-14 rounded-2xl bg-navy/5 text-navy flex items-center justify-center mb-3">
                        <span class="material-symbols-outlined text-3xl">king_bed</span>
                    </div>
                    <span class="text-3xl sm:text-4xl font-display font-bold text-navy counter mb-1" data-target="<?= $available_rooms ?>">0</span>
                    <span class="text-xs font-brand uppercase tracking-wider text-gray-400 font-bold">Suites Available</span>
                    <span class="text-[11px] text-emerald-600 font-medium mt-1">Ready for check-in</span>
                </div>

                <!-- Halls Open -->
                <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-luxury hover-lift text-center border border-gray-100 flex flex-col items-center">
                    <div class="w-14 h-14 rounded-2xl bg-gold/15 text-gold-dark flex items-center justify-center mb-3">
                        <span class="material-symbols-outlined text-3xl">event_seat</span>
                    </div>
                    <span class="text-3xl sm:text-4xl font-display font-bold text-gold-dark counter mb-1" data-target="<?= $available_halls ?>">0</span>
                    <span class="text-xs font-brand uppercase tracking-wider text-gray-400 font-bold">Venues Available</span>
                    <span class="text-[11px] text-gray-500 font-medium mt-1">Corporate & Banquets</span>
                </div>

                <!-- Pool Slots -->
                <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-luxury hover-lift text-center border border-gray-100 flex flex-col items-center">
                    <div class="w-14 h-14 rounded-2xl bg-blue-500/10 text-blue-600 flex items-center justify-center mb-3">
                        <span class="material-symbols-outlined text-3xl">pool</span>
                    </div>
                    <span class="text-3xl sm:text-4xl font-display font-bold text-blue-600 counter mb-1" data-target="<?= $available_pool_slots ?>">0</span>
                    <span class="text-xs font-brand uppercase tracking-wider text-gray-400 font-bold">Pool Day Slots</span>
                    <span class="text-[11px] text-blue-500 font-medium mt-1">Heated Infinity Pool</span>
                </div>

                <!-- Dining Tables -->
                <div class="bg-white rounded-3xl p-5 sm:p-7 shadow-luxury hover-lift text-center border border-gray-100 flex flex-col items-center">
                    <div class="w-14 h-14 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center mb-3">
                        <span class="material-symbols-outlined text-3xl">table_restaurant</span>
                    </div>
                    <span class="text-3xl sm:text-4xl font-display font-bold text-amber-600 counter mb-1" data-target="<?= $available_tables ?>">0</span>
                    <span class="text-xs font-brand uppercase tracking-wider text-gray-400 font-bold">Tables Open</span>
                    <span class="text-[11px] text-amber-600 font-medium mt-1">Chef Tasting Tonight</span>
                </div>
            </div>
        </section>

        <!-- =====================================================================
             4. LUXURY ACCOMMODATIONS (SUITES & ROOMS)
             ========================================================================= -->
        <section id="rooms" class="scroll-mt-28">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-12 gap-4" data-aos="fade-right">
                <div>
                    <span class="font-brand text-gold tracking-[0.2em] text-xs font-bold uppercase block mb-2">Rest & Rejuvenate</span>
                    <h2 class="font-display text-3xl sm:text-5xl font-bold text-navy">Signature Suites & Sanctuaries</h2>
                    <p class="text-gray-500 text-sm sm:text-base mt-2 max-w-xl">Each accommodation is crafted with bespoke furnishings, marble bathrooms, and panoramic vistas.</p>
                </div>
                <div class="hidden md:flex items-center gap-3">
                    <button onclick="openBookingWizard('Room')" class="bg-navy hover:bg-gold text-white hover:text-navy px-6 py-3 rounded-xl font-ui font-semibold text-xs tracking-wider transition-colors shadow-md flex items-center gap-2">
                        <span>Check All Availability</span>
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </button>
                </div>
            </div>

            <!-- Suites Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($featured_rooms as $index => $room): 
                    $roomType = $room['type'];
                    $imagePath = $room_imagery[$roomType] ?? 'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=1200&auto=format&fit=crop';
                    $occupancy = $room['max_occupancy'] ?? 2;
                    $featuresList = !empty($room['features']) ? explode(',', $room['features']) : ['King Bed', 'Rainforest Shower', 'Smart TV', 'Free Wi-Fi'];
                ?>
                <div class="bg-white rounded-[2rem] overflow-hidden shadow-luxury hover-lift border border-gray-100 flex flex-col group transition-all duration-300" data-aos="fade-up" data-aos-delay="<?= ($index % 3) * 150 ?>">
                    <!-- Suite Image Container -->
                    <div class="relative h-64 sm:h-72 img-zoom-container">
                        <img src="<?= htmlspecialchars($imagePath) ?>" 
                             class="w-full h-full object-cover" 
                             loading="lazy" 
                             alt="<?= htmlspecialchars($roomType) ?>">
                        
                        <!-- Rating Badge -->
                        <div class="absolute top-4 right-4 bg-white/90 backdrop-blur-md px-3 py-1 rounded-full text-xs font-ui font-bold text-navy shadow-md flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs text-gold">star</span>
                            <span>4.96</span>
                        </div>

                        <!-- Badge for Top Suite -->
                        <?php if($index === 0): ?>
                        <div class="absolute top-4 left-4 gold-gradient-bg text-navy px-3.5 py-1 rounded-full text-[10px] font-brand font-bold uppercase tracking-wider shadow-md">
                            Flagship Suite
                        </div>
                        <?php endif; ?>

                        <!-- Availability Indicator -->
                        <div class="absolute bottom-3 left-4 bg-navy/80 backdrop-blur-md px-3 py-1 rounded-lg text-[11px] font-ui text-emerald-400 font-semibold border border-white/10">
                            Room <?= htmlspecialchars($room['room_number']) ?> • <?= htmlspecialchars($room['status']) ?>
                        </div>
                    </div>

                    <!-- Suite Details Content -->
                    <div class="p-6 sm:p-7 flex flex-col flex-1">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="text-xl sm:text-2xl font-display font-bold text-navy group-hover:text-gold transition-colors">
                                <?= htmlspecialchars($roomType) ?>
                            </h3>
                        </div>

                        <p class="text-gray-500 text-xs sm:text-sm line-clamp-2 mb-4 leading-relaxed">
                            <?= htmlspecialchars($room['description'] ?? 'Luxurious suite offering bespoke decor, panoramic views, and premium hotel amenities.') ?>
                        </p>

                        <!-- Key Spec Chips -->
                        <div class="flex items-center gap-3 text-xs text-gray-500 font-ui mb-5">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px] text-gold">person</span> 
                                <?= $occupancy ?> Guests
                            </span>
                            <span class="w-1 h-1 bg-gray-300 rounded-full"></span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px] text-gold">king_bed</span> 
                                Floor <?= htmlspecialchars($room['floor'] ?? '1') ?>
                            </span>
                            <span class="w-1 h-1 bg-gray-300 rounded-full"></span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px] text-gold">wifi</span> 
                                Fiber Wi-Fi
                            </span>
                        </div>

                        <!-- Amenities List -->
                        <div class="border-t border-gray-100 pt-4 mb-6">
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach(array_slice($featuresList, 0, 3) as $feat): ?>
                                <span class="text-[11px] font-ui bg-gray-50 border border-gray-100 text-gray-600 px-2.5 py-1 rounded-md">
                                    <?= htmlspecialchars(trim($feat)) ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Price & Booking CTA -->
                        <div class="mt-auto border-t border-gray-100 pt-5 flex justify-between items-center">
                            <div>
                                <span class="text-[11px] text-gray-400 font-brand uppercase tracking-wider block">Nightly Rate</span>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-xl sm:text-2xl font-display font-bold text-navy">KSh <?= number_format($room['price'], 0) ?></span>
                                    <span class="text-[11px] text-gray-400">/ night</span>
                                </div>
                            </div>
                            <button onclick="openBookingWizard('Room', this.dataset.roomType)" data-room-type="<?= e($roomType) ?>"
                                    class="px-5 py-2.5 rounded-xl bg-navy text-white hover:bg-gold hover:text-navy transition-all duration-300 font-ui font-semibold text-xs shadow-md flex items-center gap-1.5 group-hover:scale-105">
                                <span>Reserve</span>
                                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Mobile View All CTA -->
            <div class="md:hidden mt-8 text-center">
                <button onclick="openBookingWizard('Room')" class="w-full bg-navy text-white py-3.5 rounded-xl font-ui font-bold text-sm shadow-md">
                    Explore All Available Suites
                </button>
            </div>
        </section>

        <!-- =====================================================================
             5. BENTO GRID: WORLD-CLASS VENUES & EVENTS
             ===================================================================== -->
        <section id="halls" class="scroll-mt-28">
            <div class="text-center mb-12" data-aos="fade-up">
                <span class="font-brand text-gold tracking-[0.2em] text-xs font-bold uppercase block mb-2">Conferences & Celebrations</span>
                <h2 class="font-display text-3xl sm:text-5xl font-bold text-navy">Grand Venues & Event Spaces</h2>
                <div class="w-16 h-1 bg-gold mx-auto mt-3 rounded-full"></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Flagship Main Venue (8 Cols) -->
                <?php if(isset($halls[0])): ?>
                <div class="lg:col-span-8 rounded-[2.5rem] overflow-hidden relative group min-h-[420px] sm:min-h-[500px] hover-lift shadow-luxury" data-aos="fade-right">
                    <img src="<?= $hall_imagery[0] ?>" class="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-105" loading="lazy" alt="<?= htmlspecialchars($halls[0]['name']) ?>">
                    <div class="absolute inset-0 bg-gradient-to-t from-navy via-navy/50 to-transparent"></div>
                    
                    <div class="absolute bottom-0 left-0 p-6 sm:p-10 md:p-12 w-full text-white">
                        <div class="gold-gradient-bg text-navy px-3.5 py-1 rounded-full text-[10px] font-brand tracking-widest uppercase font-bold inline-block mb-3 shadow">
                            Flagship Venue
                        </div>
                        <h3 class="text-3xl sm:text-4xl md:text-5xl font-display font-bold text-white mb-3">
                            <?= htmlspecialchars($halls[0]['name']) ?>
                        </h3>
                        <p class="text-gray-200 text-sm sm:text-base mb-6 max-w-xl font-light line-clamp-2 sm:line-clamp-3">
                            <?= htmlspecialchars($halls[0]['description'] ?? 'Host prestigious international summits, gala weddings, and executive keynotes with state-of-the-art audiovisual fidelity.') ?>
                        </p>
                        
                        <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-white/20">
                            <div class="flex items-center gap-6">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-gold">groups</span>
                                    <span class="font-bold text-base sm:text-lg"><?= htmlspecialchars($halls[0]['capacity']) ?> Guests</span>
                                </div>
                                <div class="w-px h-5 bg-white/30 hidden sm:block"></div>
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-gold">payments</span>
                                    <span class="font-bold text-base sm:text-lg">KSh <?= number_format($halls[0]['daily_rate'], 0) ?>/day</span>
                                </div>
                            </div>
                            <button onclick="openBookingWizard('Hall')" class="bg-white text-navy hover:bg-gold hover:text-navy px-6 py-3 rounded-xl font-ui font-bold text-xs tracking-wider transition-all duration-300 shadow-lg">
                                Reserve Hall
                            </button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Secondary Venues (4 Cols) -->
                <div class="lg:col-span-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-6">
                    <!-- Venue 2 -->
                    <?php if(isset($halls[1])): ?>
                    <div class="bg-navy rounded-[2.5rem] p-7 text-white relative overflow-hidden group hover-lift shadow-luxury flex flex-col justify-between" data-aos="fade-left" data-aos-delay="100">
                        <div class="absolute -right-8 -top-8 w-32 h-32 bg-gold/20 rounded-full blur-2xl"></div>
                        <div>
                            <span class="text-gold font-brand text-[10px] tracking-widest font-bold uppercase block mb-2"><?= htmlspecialchars(venue_caption($halls[1])) ?></span>
                            <h3 class="text-2xl font-display font-bold mb-2"><?= htmlspecialchars($halls[1]['name']) ?></h3>
                            <p class="text-gray-300 text-xs sm:text-sm line-clamp-2 leading-relaxed mb-4">
                                <?= htmlspecialchars($halls[1]['description'] ?? 'Intimate setting equipped with 4K teleconferencing and soundproofing.') ?>
                            </p>
                        </div>
                        <div class="flex justify-between items-center pt-4 border-t border-white/10">
                            <div>
                                <span class="text-[10px] text-gray-400 uppercase font-brand block">Capacity <?= htmlspecialchars($halls[1]['capacity']) ?></span>
                                <span class="font-display font-bold text-lg text-gold">KSh <?= number_format($halls[1]['daily_rate'], 0) ?></span>
                            </div>
                            <button onclick="openBookingWizard('Hall')" class="w-10 h-10 rounded-full border border-white/20 flex items-center justify-center hover:bg-gold hover:text-navy hover:border-transparent transition-all">
                                <span class="material-symbols-outlined text-lg">arrow_forward</span>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Venue 3 -->
                    <?php if(isset($halls[2])): ?>
                    <div class="rounded-[2.5rem] overflow-hidden relative group hover-lift shadow-luxury min-h-[220px]" data-aos="fade-left" data-aos-delay="200">
                        <img src="<?= $hall_imagery[1] ?>" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" loading="lazy" alt="<?= htmlspecialchars($halls[2]['name']) ?>">
                        <div class="absolute inset-0 bg-navy/60 backdrop-blur-[2px] flex flex-col justify-end p-6 text-white transition-all group-hover:bg-navy/70">
                            <span class="text-gold text-[10px] uppercase font-brand font-bold"><?= htmlspecialchars(venue_caption($halls[2])) ?></span>
                            <h3 class="text-xl font-display font-bold mb-1"><?= htmlspecialchars($halls[2]['name']) ?></h3>
                            <div class="flex justify-between items-center mt-3">
                                <span class="text-xs text-gray-200">Up to <?= htmlspecialchars($halls[2]['capacity']) ?> Attendees</span>
                                <button onclick="openBookingWizard('Hall')" class="glass-luxury text-navy px-4 py-1.5 rounded-full font-ui font-semibold text-xs hover:bg-gold transition-colors">
                                    Book Venue
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    </main>

    <!-- =========================================================================
         6. THE INFINITY ESCAPE (POOL & WELLNESS SPA PARALLAX)
         ========================================================================= -->
    <section id="pool" class="relative py-20 lg:py-28 overflow-hidden bg-navy my-10">
        <!-- Parallax Backdrop Image -->
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1576013551627-0cc20b96c2a7?q=80&w=2070&auto=format&fit=crop" 
                 class="w-full h-full object-cover opacity-50" 
                 loading="lazy" 
                 alt="<?= e(brand_short_name()) ?> Heated Infinity Pool">
            <div class="absolute inset-0 pool-overlay"></div>
            <!-- Ripple element -->
            <div class="absolute top-1/2 left-1/3 w-[600px] h-[600px] -mt-[300px] -ml-[300px] rounded-full border border-white/10 animate-ripple pointer-events-none"></div>
        </div>
        
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <!-- Left Narrative -->
            <div class="lg:col-span-7" data-aos="fade-right">
                <span class="font-brand text-gold tracking-[0.2em] text-xs font-bold uppercase block mb-3">Hydrotherapy & Skyline Leisure</span>
                <h2 class="font-display text-4xl sm:text-5xl md:text-6xl font-bold text-white mb-6 leading-tight">
                    The Horizon Infinity Escape
                </h2>
                <p class="text-gray-300 text-base sm:text-lg mb-8 max-w-xl font-light leading-relaxed">
                    Float above the world in our temperature-controlled 50-meter infinity pool. Featuring poolside cabanas, artisanal tropical mixology, and hydrotherapy jets for ultimate serenity.
                </p>
                
                <div class="flex flex-col sm:flex-row gap-4">
                    <button onclick="openBookingWizard('Pool')" 
                            class="gold-gradient-bg text-navy px-8 py-4 rounded-xl font-ui font-bold shadow-gold-sm hover:scale-105 active:scale-95 transition-all flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-xl">water</span>
                        <span>Get Daily Pool Pass</span>
                    </button>
                    <div class="glass-dark-luxury text-white px-6 py-4 rounded-xl flex items-center gap-3.5 border border-white/15">
                        <div class="w-10 h-10 rounded-xl bg-gold/15 text-gold flex items-center justify-center">
                            <span class="material-symbols-outlined text-xl">schedule</span>
                        </div>
                        <div>
                            <span class="block text-[10px] uppercase font-brand tracking-wider text-gray-400">Open Daily</span>
                            <span class="font-ui font-bold text-sm text-white">06:00 AM — 10:00 PM</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Capacity Gauge Card -->
            <div class="lg:col-span-5 lg:justify-self-end w-full max-w-md" data-aos="fade-left">
                <div class="glass-dark-luxury p-8 rounded-3xl border border-white/20 shadow-2xl relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-gold via-yellow-300 to-gold"></div>
                    
                    <div class="flex justify-between items-center mb-6">
                        <h4 class="text-white font-display font-bold text-xl">Live Pool Capacity</h4>
                        <div class="flex h-3.5 w-3.5 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-emerald-500"></span>
                        </div>
                    </div>

                    <?php 
                        $pool_percent = min(100, round((($pool_capacity - $available_pool_slots) / $pool_capacity) * 100));
                    ?>
                    <div class="flex items-baseline gap-3 mb-2">
                        <div class="text-5xl sm:text-6xl font-display font-bold text-white"><?= $pool_percent ?>%</div>
                        <span class="text-xs text-emerald-400 font-semibold bg-emerald-900/40 px-2.5 py-1 rounded-full border border-emerald-500/20">Optimal Conditions</span>
                    </div>

                    <!-- Visual Capacity Meter -->
                    <div class="w-full bg-white/10 rounded-full h-2.5 mb-6 overflow-hidden">
                        <div class="bg-gradient-to-r from-blue-400 to-gold h-full rounded-full transition-all duration-1000" style="width: <?= max(5, $pool_percent) ?>%"></div>
                    </div>

                    <p class="text-gray-300 text-xs sm:text-sm mb-6 leading-relaxed">
                        <?= $available_pool_slots ?> visitor passes remaining today. Sun loungers and towel service provided with every pass.
                    </p>
                    
                    <!-- Pricing Details -->
                    <div class="space-y-3 pt-4 border-t border-white/10">
                        <div class="flex justify-between items-center text-sm text-white">
                            <span class="text-gray-300">Adult Day Access Pass</span>
                            <span class="font-ui font-bold text-gold text-base">KSh 1,000</span>
                        </div>
                        <div class="flex justify-between items-center text-sm text-white">
                            <span class="text-gray-300">Junior Day Access (Under 12)</span>
                            <span class="font-ui font-bold text-gold text-base">KSh 500</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         7. SIGNATURE FINE DINING & GASTRONOMY
         ========================================================================= -->
    <section id="restaurant" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 scroll-mt-28">
        <div class="text-center mb-14" data-aos="fade-up">
            <span class="font-brand text-gold tracking-[0.2em] text-xs font-bold uppercase block mb-2">Artisanal Gastronomy</span>
            <h2 class="font-display text-3xl sm:text-5xl font-bold text-navy">Signature Culinary Offerings</h2>
            <p class="text-gray-500 text-sm sm:text-base mt-2 max-w-xl mx-auto">From sunrise continental pastries to flame-seared dry-aged steaks and coastal delicacies.</p>
            <div class="w-16 h-1 bg-gold mx-auto mt-4 rounded-full"></div>

            <!-- Dynamic Category Filter Tabs -->
            <div class="flex flex-wrap justify-center gap-2 sm:gap-3 mt-8">
                <button onclick="filterMenu('all', this)" class="menu-tab-btn px-5 py-2 rounded-full bg-navy text-white font-ui font-semibold text-xs shadow-md transition-all">All Delicacies</button>
                <button onclick="filterMenu('Breakfast', this)" class="menu-tab-btn px-5 py-2 rounded-full bg-white text-navy border border-gray-200 hover:border-gold font-ui font-semibold text-xs transition-all">Breakfast</button>
                <button onclick="filterMenu('Main Course', this)" class="menu-tab-btn px-5 py-2 rounded-full bg-white text-navy border border-gray-200 hover:border-gold font-ui font-semibold text-xs transition-all">Main Course</button>
                <button onclick="filterMenu('Desserts', this)" class="menu-tab-btn px-5 py-2 rounded-full bg-white text-navy border border-gray-200 hover:border-gold font-ui font-semibold text-xs transition-all">Desserts</button>
                <button onclick="filterMenu('Beverages', this)" class="menu-tab-btn px-5 py-2 rounded-full bg-white text-navy border border-gray-200 hover:border-gold font-ui font-semibold text-xs transition-all">Beverages</button>
            </div>
        </div>

        <!-- Menu Cards Grid -->
        <div id="restaurant-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8">
            <?php foreach ($restaurant_items as $index => $item): 
                $categorySlug = htmlspecialchars($item['category']);
            ?>
            <div class="menu-item-card bg-white rounded-3xl p-4 shadow-luxury hover-lift group border border-gray-100 flex flex-col transition-all duration-300" 
                 data-category="<?= $categorySlug ?>"
                 data-aos="fade-up" 
                 data-aos-delay="<?= ($index % 4) * 100 ?>">
                
                <div class="relative h-48 rounded-2xl overflow-hidden mb-4 bg-gray-100 img-zoom-container">
                    <?php if(!empty($item['image_url'])): ?>
                        <img src="<?= htmlspecialchars($item['image_url']) ?>" 
                             class="w-full h-full object-cover" 
                             loading="lazy" 
                             alt="<?= htmlspecialchars($item['name']) ?>">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center bg-navy/5 text-4xl">🍽️</div>
                    <?php endif; ?>
                    
                    <div class="absolute top-2.5 right-2.5 bg-navy/80 backdrop-blur-md px-2.5 py-1 rounded-lg text-[10px] font-brand uppercase tracking-wider text-gold font-bold">
                        <?= htmlspecialchars($item['category']) ?>
                    </div>
                </div>

                <div class="px-2 flex flex-col flex-1">
                    <h4 class="font-display font-bold text-lg text-navy mb-1 group-hover:text-gold transition-colors leading-snug">
                        <?= htmlspecialchars($item['name']) ?>
                    </h4>
                    <p class="text-xs text-gray-500 mb-4 line-clamp-2 leading-relaxed">
                        <?= htmlspecialchars($item['description'] ?? 'Carefully prepared by our executive culinary masters.') ?>
                    </p>
                    
                    <div class="mt-auto pt-3 border-t border-gray-100 flex justify-between items-center">
                        <span class="font-ui font-bold text-gold text-lg">KSh <?= number_format($item['price'], 0) ?></span>
                        <button onclick="openBookingWizard('Restaurant')" class="w-9 h-9 rounded-full bg-navy/5 text-navy group-hover:bg-gold group-hover:text-navy transition-colors flex items-center justify-center" title="Order / Reserve Table">
                            <span class="material-symbols-outlined text-[18px]">add</span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Dining Reservation Action -->
        <div class="mt-14 flex flex-col sm:flex-row justify-center items-center gap-4 text-center">
            <button onclick="openBookingWizard('Restaurant')" class="bg-navy hover:bg-gold text-white hover:text-navy px-8 py-4 rounded-xl font-ui font-bold text-sm tracking-wide transition-all duration-300 shadow-luxury flex items-center gap-2">
                <span class="material-symbols-outlined text-lg">table_restaurant</span>
                <span>Reserve a Dining Table</span>
            </button>
            <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', get_setting($pdo, 'contact_phone', '+254742380183'))) ?>" class="px-6 py-4 rounded-xl border border-gray-300 hover:border-gold text-navy font-ui font-semibold text-sm transition-colors flex items-center gap-2">
                <span class="material-symbols-outlined text-gold text-lg">call</span>
                <span>Chef Tasting Inquiries: <?= e(get_setting($pdo, 'contact_phone', '+254 742 380 183')) ?></span>
            </a>
        </div>
    </section>

    <!-- =========================================================================
         8. RESORT AMENITIES & WHY CHOOSE US
         ========================================================================= -->
    <section id="amenities" class="bg-navy text-white py-20 relative overflow-hidden">
        <div class="absolute -top-20 -left-20 w-80 h-80 bg-gold/10 rounded-full blur-[90px] pointer-events-none"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10">
            <div class="text-center mb-16" data-aos="fade-up">
                <span class="font-brand text-gold tracking-[0.2em] text-xs font-bold uppercase block mb-2">Excellence in Hospitality</span>
                <h2 class="font-display text-3xl sm:text-5xl font-bold">Unrivaled Resort Privileges</h2>
                <div class="w-16 h-1 bg-gold mx-auto mt-3 rounded-full"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Amenity 1 -->
                <div class="glass-dark-luxury p-8 rounded-3xl border border-white/10 hover-lift flex gap-5 items-start">
                    <div class="w-12 h-12 rounded-2xl bg-gold/15 text-gold flex items-center justify-center shrink-0 border border-gold/30">
                        <span class="material-symbols-outlined text-2xl">concierge</span>
                    </div>
                    <div>
                        <h4 class="font-display font-bold text-xl text-white mb-2">24/7 Private Butler</h4>
                        <p class="text-gray-400 text-sm leading-relaxed">Dedicated concierge personnel on standby around the clock for bespoke guest itineraries.</p>
                    </div>
                </div>

                <!-- Amenity 2 -->
                <div class="glass-dark-luxury p-8 rounded-3xl border border-white/10 hover-lift flex gap-5 items-start">
                    <div class="w-12 h-12 rounded-2xl bg-gold/15 text-gold flex items-center justify-center shrink-0 border border-gold/30">
                        <span class="material-symbols-outlined text-2xl">wifi</span>
                    </div>
                    <div>
                        <h4 class="font-display font-bold text-xl text-white mb-2">High-Speed Fiber</h4>
                        <p class="text-gray-400 text-sm leading-relaxed">Gigabit wireless connectivity across every suite, boardroom, and poolside cabana.</p>
                    </div>
                </div>

                <!-- Amenity 3 -->
                <div class="glass-dark-luxury p-8 rounded-3xl border border-white/10 hover-lift flex gap-5 items-start">
                    <div class="w-12 h-12 rounded-2xl bg-gold/15 text-gold flex items-center justify-center shrink-0 border border-gold/30">
                        <span class="material-symbols-outlined text-2xl">spa</span>
                    </div>
                    <div>
                        <h4 class="font-display font-bold text-xl text-white mb-2">Hydro & Wellness Spa</h4>
                        <p class="text-gray-400 text-sm leading-relaxed">Rejuvenate with custom aromatherapy treatments, deep-tissue massage, and sauna chambers.</p>
                    </div>
                </div>

                <!-- Amenity 4 -->
                <div class="glass-dark-luxury p-8 rounded-3xl border border-white/10 hover-lift flex gap-5 items-start">
                    <div class="w-12 h-12 rounded-2xl bg-gold/15 text-gold flex items-center justify-center shrink-0 border border-gold/30">
                        <span class="material-symbols-outlined text-2xl">local_taxi</span>
                    </div>
                    <div>
                        <h4 class="font-display font-bold text-xl text-white mb-2">Airport Chauffeur</h4>
                        <p class="text-gray-400 text-sm leading-relaxed">Seamless luxury transfers to and from international terminals in private executive vehicles.</p>
                    </div>
                </div>

                <!-- Amenity 5 -->
                <div class="glass-dark-luxury p-8 rounded-3xl border border-white/10 hover-lift flex gap-5 items-start">
                    <div class="w-12 h-12 rounded-2xl bg-gold/15 text-gold flex items-center justify-center shrink-0 border border-gold/30">
                        <span class="material-symbols-outlined text-2xl">shield</span>
                    </div>
                    <div>
                        <h4 class="font-display font-bold text-xl text-white mb-2">Precision Security</h4>
                        <p class="text-gray-400 text-sm leading-relaxed">Gated estate with biometric room access and around-the-clock trained security officers.</p>
                    </div>
                </div>

                <!-- Amenity 6 -->
                <div class="glass-dark-luxury p-8 rounded-3xl border border-white/10 hover-lift flex gap-5 items-start">
                    <div class="w-12 h-12 rounded-2xl bg-gold/15 text-gold flex items-center justify-center shrink-0 border border-gold/30">
                        <span class="material-symbols-outlined text-2xl">smart_toy</span>
                    </div>
                    <div>
                        <h4 class="font-display font-bold text-xl text-white mb-2">AI Guest Concierge</h4>
                        <p class="text-gray-400 text-sm leading-relaxed">Automated instant check-in, digital keycards, and one-tap room service via your mobile device.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         9. GUEST REVIEWS & TESTIMONIALS
         ========================================================================= -->
    <section class="py-20 bg-lightgray">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-14" data-aos="fade-right">
                <div>
                    <span class="font-brand text-gold tracking-[0.2em] text-xs font-bold uppercase block mb-2">Distinguished Guests</span>
                    <h2 class="font-display text-3xl sm:text-5xl font-bold text-navy">Words from Our Visitors</h2>
                </div>
                <div class="flex gap-3 mt-4 md:mt-0" data-aos="fade-left">
                    <button class="swiper-btn-prev w-11 h-11 rounded-full border border-gray-300 flex items-center justify-center hover:bg-gold hover:border-gold hover:text-navy transition-all" aria-label="Previous Review">
                        <span class="material-symbols-outlined text-lg">arrow_back</span>
                    </button>
                    <button class="swiper-btn-next w-11 h-11 rounded-full border border-gray-300 flex items-center justify-center hover:bg-gold hover:border-gold hover:text-navy transition-all" aria-label="Next Review">
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </button>
                </div>
            </div>

            <!-- Swiper Carousel -->
            <div class="swiper testimonial-swiper" data-aos="fade-up">
                <div class="swiper-wrapper">
                    <!-- Review 1 -->
                    <div class="swiper-slide">
                        <div class="bg-white p-8 sm:p-10 rounded-[2.5rem] shadow-luxury border border-gray-100 h-full flex flex-col justify-between">
                            <div>
                                <div class="flex text-gold mb-5">
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                </div>
                                <p class="text-gray-700 text-base sm:text-lg italic leading-relaxed mb-6 font-light">
                                    "The presidential suite was simply extraordinary. Instant booking, exquisite dinner by the ocean breeze, and impeccable room service. We will return every summer."
                                </p>
                            </div>
                            <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                                <div class="w-12 h-12 rounded-full bg-navy text-gold flex items-center justify-center font-display font-bold text-lg">PO</div>
                                <div>
                                    <h5 class="font-ui font-bold text-navy text-sm">Peter Ogutu</h5>
                                    <span class="text-xs text-gray-400">Regional Technology Director</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Review 2 -->
                    <div class="swiper-slide">
                        <div class="bg-white p-8 sm:p-10 rounded-[2.5rem] shadow-luxury border border-gray-100 h-full flex flex-col justify-between">
                            <div>
                                <div class="flex text-gold mb-5">
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                </div>
                                <p class="text-gray-700 text-base sm:text-lg italic leading-relaxed mb-6 font-light">
                                    "We held our annual corporate conference in The Grand Ballroom. Audiovisual setup, catering, and guest accommodation were executed with flawless military precision."
                                </p>
                            </div>
                            <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                                <div class="w-12 h-12 rounded-full bg-gold text-navy flex items-center justify-center font-display font-bold text-lg">SW</div>
                                <div>
                                    <h5 class="font-ui font-bold text-navy text-sm">Sarah Wanjiku</h5>
                                    <span class="text-xs text-gray-400">Chief Executive Officer</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Review 3 -->
                    <div class="swiper-slide">
                        <div class="bg-white p-8 sm:p-10 rounded-[2.5rem] shadow-luxury border border-gray-100 h-full flex flex-col justify-between">
                            <div>
                                <div class="flex text-gold mb-5">
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                    <span class="material-symbols-outlined text-xl">star</span>
                                </div>
                                <p class="text-gray-700 text-base sm:text-lg italic leading-relaxed mb-6 font-light">
                                    "The heated infinity pool offers one of the best views in the country. Our kids had an unforgettable weekend. The food is 10/10."
                                </p>
                            </div>
                            <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                                <div class="w-12 h-12 rounded-full bg-navy text-white flex items-center justify-center font-display font-bold text-lg">DK</div>
                                <div>
                                    <h5 class="font-ui font-bold text-navy text-sm">David Kibet</h5>
                                    <span class="text-xs text-gray-400">Architect & Traveler</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         10. DIRECT CONCIERGE INQUIRY & CONTACT SECTION
         ========================================================================= -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
        <div class="bg-navy rounded-[2.5rem] p-8 sm:p-12 md:p-16 text-white border border-white/10 shadow-2xl relative overflow-hidden" data-aos="fade-up">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 space-y-5">
                    <span class="font-brand text-gold tracking-[0.2em] text-xs font-bold uppercase block">Bespoke Concierge</span>
                    <h2 class="font-display text-3xl sm:text-4xl md:text-5xl font-bold leading-tight">
                        Planning an Event or Private Stay?
                    </h2>
                    <p class="text-gray-300 text-sm sm:text-base font-light leading-relaxed">
                        Our guest relation specialists are available to customize your suite package, schedule private tasting menus, or coordinate banquet facilities.
                    </p>
                    
                    <div class="space-y-3 pt-2 text-sm text-gray-300 font-ui">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-gold">location_on</span>
                            <span><?= e(brand('hotel_name')) ?>, Kenya</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-gold">call</span>
                            <span>Direct Line: <?= e(get_setting($pdo, 'contact_phone', '+254 742 380 183')) ?></span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-gold">mail</span>
                            <span><?= e(get_setting($pdo, 'contact_email', 'admin@skopestay.com')) ?></span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6 bg-white rounded-3xl p-6 sm:p-8 text-navy shadow-xl">
                    <form onsubmit="handleDirectInquiry(event)" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-brand font-bold uppercase tracking-wider text-gray-500 mb-1">Your Name *</label>
                                <input type="text" id="inq-name" required placeholder="e.g. Jane Doe" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm font-ui focus:outline-none focus:border-gold">
                            </div>
                            <div>
                                <label class="block text-xs font-brand font-bold uppercase tracking-wider text-gray-500 mb-1">Phone Number *</label>
                                <input type="tel" id="inq-phone" required placeholder="0712 345 678" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm font-ui focus:outline-none focus:border-gold">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-brand font-bold uppercase tracking-wider text-gray-500 mb-1">Email Address *</label>
                                <input type="email" id="inq-email" required placeholder="jane@example.com" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm font-ui focus:outline-none focus:border-gold">
                            </div>
                            <div>
                                <label class="block text-xs font-brand font-bold uppercase tracking-wider text-gray-500 mb-1">Inquiry Type</label>
                                <select id="inq-type" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm font-ui focus:outline-none focus:border-gold">
                                    <option value="Suite Booking">Suite Reservation</option>
                                    <option value="Hall & Event">Banquet or Wedding</option>
                                    <option value="Corporate Meeting">Corporate Boardroom</option>
                                    <option value="Dining Reservation">Dining & Chef Tasting</option>
                                    <option value="Other">General Inquiry</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-brand font-bold uppercase tracking-wider text-gray-500 mb-1">Message or Special Requests</label>
                            <textarea id="inq-msg" rows="3" placeholder="Tell us how we can make your visit memorable..." class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-2.5 text-sm font-ui focus:outline-none focus:border-gold"></textarea>
                        </div>

                        <button type="submit" id="inq-btn" class="w-full gold-gradient-bg text-navy font-ui font-bold py-3.5 rounded-xl shadow-md hover:scale-[1.01] active:scale-[0.99] transition-all flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-lg">send</span>
                            <span>Transmit Inquiry to Concierge</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         11. BOOKING SHEET (assets/js/booking-wizard.js, styles in assets/css/booking.css)
         ========================================================================= -->
    <?php
    $svc_on = [
        'Room' => get_setting($pdo, 'enable_online_booking', '1') === '1',
        'Hall' => get_setting($pdo, 'enable_hall_booking', '1') === '1',
        'Restaurant' => get_setting($pdo, 'enable_restaurant_pos', '1') === '1',
        'Pool' => get_setting($pdo, 'enable_pool_passes', '1') === '1',
    ];
    $svc_first = array_search(true, $svc_on, true) ?: 'Room';
    $svc_tiles = [
        'Room' => ['king_bed', 'Rooms & suites', 'Overnight stays'],
        'Hall' => ['event_seat', 'Events & venues', 'Meetings, weddings, parties'],
        'Restaurant' => ['restaurant', 'Dining table', 'Reserve a table'],
        'Pool' => ['pool', 'Pool day pass', 'Swim and lounge'],
    ];
    ?>
    <div id="booking-modal" class="bk-sheet-wrap" hidden>
        <div class="bk-backdrop" data-wiz-close></div>
        <div class="bk-sheet" role="dialog" aria-modal="true" aria-labelledby="wizard-title">
            <div class="bk-handle" aria-hidden="true"></div>
            <div class="bk-head">
                <button type="button" id="wiz-btn-back" class="bk-icon-btn" aria-label="Back" hidden><span class="material-symbols-outlined">arrow_back</span></button>
                <div>
                    <h3 id="wizard-title" tabindex="-1">Book your stay</h3>
                    <p id="wizard-subtitle">What would you like to book?</p>
                </div>
                <button type="button" class="bk-icon-btn" data-wiz-close aria-label="Close"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="bk-steps" id="wizard-steps" aria-hidden="true"><span class="on"></span><span></span><span></span><span></span><span></span></div>

            <div class="bk-body" id="wiz-body">
                <p id="wiz-flash" class="bk-error" role="alert" hidden></p>

                <!-- 1. Experience -->
                <div id="step-1" class="wizard-step">
                    <div class="bk-tiles" role="radiogroup" aria-label="What would you like to book?">
                        <?php foreach ($svc_tiles as $key => [$ic, $title, $sub]): ?>
                        <label class="bk-tile">
                            <input type="radio" name="service" value="<?= $key ?>" <?= $key === $svc_first ? 'checked' : '' ?> <?= $svc_on[$key] ? '' : 'disabled' ?>>
                            <span class="bk-tile-in">
                                <span class="ic"><span class="material-symbols-outlined"><?= $ic ?></span></span>
                                <b><?= $title ?></b>
                                <small><?= $svc_on[$key] ? $sub : 'Not available online' ?></small>
                            </span>
                            <span class="material-symbols-outlined bk-tile-tick">check</span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <a href="my-booking" class="flex items-center justify-between mt-4 px-4 py-3 rounded-2xl border border-gray-100 hover:border-navy/30 transition-colors text-sm">
                        <span class="flex items-center gap-3"><span class="material-symbols-outlined text-gold">confirmation_number</span><span><b class="block text-navy">Already booked?</b><span class="text-xs text-gray-400">View or cancel your booking</span></span></span>
                        <span class="material-symbols-outlined text-gray-400">chevron_right</span>
                    </a>
                </div>

                <!-- 2. Dates & guests -->
                <div id="step-2" class="wizard-step" hidden>
                    <input type="hidden" id="wiz-check-in" value="<?= date('Y-m-d') ?>">
                    <input type="hidden" id="wiz-check-out" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                    <input type="hidden" id="wiz-guests" value="2">
                    <div class="bk-cal">
                        <div class="bk-cal-head">
                            <button type="button" id="wiz-cal-prev" class="bk-icon-btn" aria-label="Previous month"><span class="material-symbols-outlined">chevron_left</span></button>
                            <b id="wiz-cal-month" aria-live="polite"></b>
                            <button type="button" id="wiz-cal-next" class="bk-icon-btn" aria-label="Next month"><span class="material-symbols-outlined">chevron_right</span></button>
                        </div>
                        <div class="bk-cal-grid" id="wiz-cal-grid"></div>
                    </div>
                    <div class="bk-dates" id="wiz-dates">
                        <button type="button" class="bk-date-box" id="wiz-in-box"><small id="wiz-in-label">Check-in</small><b id="wiz-in-val"></b></button>
                        <button type="button" class="bk-date-box" id="wiz-out-box"><small id="wiz-out-label">Check-out</small><b id="wiz-out-val"></b></button>
                    </div>
                    <div class="bk-stepper-row">
                        <div><b>Guests</b><span class="bk-muted" id="wiz-guest-hint">Adults and children</span></div>
                        <div class="bk-stepper">
                            <button type="button" class="bk-round" id="wiz-guest-minus" aria-label="Fewer guests"><span class="material-symbols-outlined">remove</span></button>
                            <output id="wiz-guest-out" aria-live="polite">2</output>
                            <button type="button" class="bk-round" id="wiz-guest-plus" aria-label="More guests"><span class="material-symbols-outlined">add</span></button>
                        </div>
                    </div>
                </div>

                <!-- 3. Options -->
                <div id="step-3" class="wizard-step" hidden>
                    <div id="step3-options" class="bk-options" role="radiogroup" aria-label="Available options" aria-live="polite"></div>
                </div>

                <!-- 4. Guest details -->
                <div id="step-4" class="wizard-step" hidden>
                    <p id="wiz-detail-error" class="bk-error" role="alert" hidden></p>
                    <div class="bk-row2">
                        <div><label class="bk-label" for="wiz-first-name">First name</label>
                            <div class="bk-field"><span class="material-symbols-outlined">person</span><input id="wiz-first-name" class="bk-input" type="text" autocomplete="given-name" maxlength="50" placeholder="Jane"></div></div>
                        <div><label class="bk-label" for="wiz-last-name">Last name</label>
                            <div class="bk-field"><input id="wiz-last-name" class="bk-input no-ic" type="text" autocomplete="family-name" maxlength="50" placeholder="Achieng"></div></div>
                    </div>
                    <label class="bk-label" for="wiz-email">Email address</label>
                    <div class="bk-field"><span class="material-symbols-outlined">mail</span><input id="wiz-email" class="bk-input" type="email" autocomplete="email" maxlength="100" placeholder="jane@example.com"></div>
                    <label class="bk-label" for="wiz-phone">Phone or WhatsApp</label>
                    <div class="bk-field"><span class="material-symbols-outlined">call</span><input id="wiz-phone" class="bk-input" type="tel" autocomplete="tel" maxlength="20" placeholder="0712 345 678"></div>
                    <p class="bk-muted">We use these details only to confirm your booking. You'll need the email to view or cancel it later.</p>
                </div>

                <!-- 5. Review -->
                <div id="step-5" class="wizard-step" hidden><div id="wiz-review"></div></div>

                <!-- 6. Success + ticket -->
                <div id="step-6" class="wizard-step" hidden>
                    <div class="bk-success">
                        <div class="bk-success-ic"><span class="material-symbols-outlined">check</span></div>
                        <h4>Thank you, <span id="wiz-success-name"></span></h4>
                        <p class="bk-muted">We've received your booking. Our front desk will confirm it shortly.</p>
                        <div id="wiz-ticket"></div>
                        <p class="bk-muted mt-3" id="wiz-success-cancel"></p>
                        <div class="bk-actions">
                            <button type="button" class="bk-btn ghost" id="wiz-print"><span class="material-symbols-outlined">print</span> Save ticket</button>
                            <a href="my-booking" class="bk-btn"><span class="material-symbols-outlined">confirmation_number</span> My booking</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bk-foot" id="wiz-foot">
                <div class="bk-foot-total" id="wiz-foot-total" aria-live="polite"></div>
                <button type="button" id="wiz-btn-next" class="bk-btn">Continue</button>
            </div>
        </div>
    </div>

<?php include 'includes/public_footer.php'; ?>

    <!-- Interactive Scripts & Logic -->
    <script>
        // Escape any text before it is placed into innerHTML / SweetAlert html
        function escHtml(s) { return String(s ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c])); }
        // Swiper Testimonials Slider
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swiper !== 'undefined') {
                new Swiper('.testimonial-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 24,
                    loop: true,
                    autoplay: {
                        delay: 6000,
                        disableOnInteraction: false,
                    },
                    breakpoints: {
                        768: { slidesPerView: 2, spaceBetween: 30 }
                    },
                    navigation: {
                        nextEl: '.swiper-btn-next',
                        prevEl: '.swiper-btn-prev',
                    }
                });
            }
        });

        // Animated Metric Counters
        const counters = document.querySelectorAll('.counter');
        const counterObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const counter = entry.target;
                    const target = +counter.getAttribute('data-target');
                    let count = 0;
                    const inc = Math.max(1, Math.ceil(target / 40));
                    const update = () => {
                        count += inc;
                        if (count < target) {
                            counter.innerText = count;
                            requestAnimationFrame(update);
                        } else {
                            counter.innerText = target;
                        }
                    };
                    update();
                    counterObserver.unobserve(counter);
                }
            });
        }, { threshold: 0.5 });
        counters.forEach(c => counterObserver.observe(c));

        // Restaurant Dynamic Category Filter
        function filterMenu(category, btn) {
            document.querySelectorAll('.menu-tab-btn').forEach(b => {
                b.classList.remove('bg-navy', 'text-white');
                b.classList.add('bg-white', 'text-navy');
            });
            btn.classList.add('bg-navy', 'text-white');
            btn.classList.remove('bg-white', 'text-navy');

            const cards = document.querySelectorAll('.menu-item-card');
            cards.forEach(card => {
                const cardCat = card.getAttribute('data-category');
                if (category === 'all' || cardCat.toLowerCase() === category.toLowerCase()) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Quick search tabs choose what the search books
        document.querySelectorAll('[data-quick-service]').forEach(btn => btn.addEventListener('click', () => {
            document.querySelectorAll('[data-quick-service]').forEach(b => b.setAttribute('aria-selected', String(b === btn)));
            document.getElementById('quick-service').value = btn.dataset.quickService;
        }));

        // Quick Search Bar Bridge
        function triggerQuickSearch() {
            const checkIn = document.getElementById('quick-check-in')?.value;
            const checkOut = document.getElementById('quick-check-out')?.value;
            const guests = document.getElementById('quick-guests')?.value;
            const service = document.getElementById('quick-service')?.value;

            if (document.getElementById('wiz-check-in')) document.getElementById('wiz-check-in').value = checkIn;
            if (document.getElementById('wiz-check-out')) document.getElementById('wiz-check-out').value = checkOut;
            if (document.getElementById('wiz-guests')) document.getElementById('wiz-guests').value = guests;

            openBookingWizard(service);
            showStep(2); // Jump straight to confirmation of dates
        }

        // Direct Concierge Inquiry Handler
        function handleDirectInquiry(e) {
            e.preventDefault();
            const name = document.getElementById('inq-name').value.trim();
            const phone = document.getElementById('inq-phone').value.trim();
            const email = document.getElementById('inq-email').value.trim();
            const type = document.getElementById('inq-type').value;
            const msg = document.getElementById('inq-msg').value.trim();

            const btn = document.getElementById('inq-btn');
            btn.disabled = true;
            btn.innerHTML = '<span class="material-symbols-outlined animate-spin text-lg">sync</span> Transmitting...';

            fetch('api/public.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'contact',
                    full_name: name,
                    phone: phone,
                    email: email,
                    inquiry_type: type,
                    message: msg
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Inquiry Received',
                        text: 'Thank you, ' + name + '! Our head concierge will contact you shortly.',
                        confirmButtonColor: window.BRAND.primary
                    });
                    document.getElementById('inq-name').value = '';
                    document.getElementById('inq-phone').value = '';
                    document.getElementById('inq-email').value = '';
                    document.getElementById('inq-msg').value = '';
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: data.message, confirmButtonColor: window.BRAND.primary });
                }
            })
            .catch(() => {
                Swal.fire({ icon: 'error', title: 'Transmission Error', text: 'Could not send message. Please reach us via WhatsApp directly.', confirmButtonColor: window.BRAND.primary });
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<span class="material-symbols-outlined text-lg">send</span> Transmit Inquiry to Concierge';
            });
        }

    </script>
    <script>window.SS_ROOM_IMAGES = <?= json_encode($room_imagery, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
    <script src="<?= asset_url('assets/js/booking-common.js') ?>?v=1" defer></script>
    <script src="<?= asset_url('assets/js/booking-wizard.js') ?>?v=1" defer></script>
</body>
</html>
