<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT * FROM settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$logo_path = $settings['logo_path'] ?? 'assets/logo.png';
$hero_title = $settings['hero_title'] ?? "Discover Knowledge.\nEmpower Your Future.";
$hero_subtitle = $settings['hero_subtitle'] ?? "Search millions of books, journals, articles, and digital resources available at your fingertips.";

$lib_hours_primary = $settings['lib_hours_primary'] ?? '08:00 AM - 10:00 PM';
$lib_hours_note = $settings['lib_hours_note'] ?? 'Main Building';
$lib_hours_ref = $settings['lib_hours_ref'] ?? '09:00 AM - 05:00 PM';
$lib_hours_study = $settings['lib_hours_study'] ?? 'All Day';
$lib_hours_it = $settings['lib_hours_it'] ?? 'All Day';
$lib_hours_weekly = nl2br(htmlspecialchars($settings['lib_hours_weekly'] ?? "Monday - Friday: 8:00 AM - 10:00 PM\nSaturday: 9:00 AM - 5:00 PM\nSunday: Closed"));

$contact_address = nl2br(htmlspecialchars($settings['contact_address'] ?? "123 University Avenue,\nAcademic Block A,\nCityville, State 12345"));
$contact_phone = htmlspecialchars($settings['contact_phone'] ?? '(555) 123-4567');
$contact_email = htmlspecialchars($settings['contact_email'] ?? 'library@college.edu');

$social_fb = htmlspecialchars($settings['social_fb'] ?? '#');
$social_tw = htmlspecialchars($settings['social_tw'] ?? '#');
$social_ig = htmlspecialchars($settings['social_ig'] ?? '#');
$social_yt = htmlspecialchars($settings['social_yt'] ?? '#');

// Hero Backgrounds
$hero_bgs = [];
for ($i = 1; $i <= 5; $i++) {
    if (!empty($settings['hero_bg_' . $i])) {
        $hero_bgs[] = htmlspecialchars($settings['hero_bg_' . $i]);
    }
}
if (empty($hero_bgs)) {
    $hero_bgs[] = 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80';
}

// Fetch Stats
$total_books = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$total_categories = $pdo->query("SELECT COUNT(DISTINCT category) FROM books WHERE category IS NOT NULL AND category != ''")->fetchColumn();
$avg_review = $pdo->query("SELECT AVG(rating) FROM reviews")->fetchColumn();
$avg_review_display = $avg_review ? number_format($avg_review, 1) . '/5' : '4.8/5';

// Fetch New Arrivals or Featured Books
$featured_books_str = $settings['featured_books'] ?? '';
$new_arrivals = [];

if (!empty(trim($featured_books_str))) {
    // Admin has specifically chosen books to feature
    $ids = explode(',', $featured_books_str);
    $ids = array_map('trim', $ids);
    $ids = array_slice($ids, 0, 20); // enforce max 20

    if (count($ids) > 0) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        // We use FIELD() to maintain the exact order the admin specified them in
        $new_arrivals_stmt = $pdo->prepare("SELECT * FROM books WHERE book_id IN ($placeholders) ORDER BY FIELD(book_id, $placeholders)");
        $params = array_merge($ids, $ids);
        $new_arrivals_stmt->execute($params);
        $new_arrivals = $new_arrivals_stmt->fetchAll();
    }
}

if (empty($new_arrivals)) {
    // Fallback: Just get the 20 newest books
    $new_arrivals_stmt = $pdo->query("SELECT * FROM books ORDER BY created_at DESC LIMIT 20");
    $new_arrivals = $new_arrivals_stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="google-site-verification" content="gtgZb2Q2HBU-UKhVYdSXVRLHhYFf-wMXQ6-Fk_y462c" />
    <meta name="description" content="Welcome to the IHSA Library. Discover millions of books, journals, articles, and digital resources available at your fingertips.">
    <meta name="keywords" content="IHSA Library, library catalog, books, journals">
    <title>IHSA Library - Official Home</title>
    <!-- Favicon (Dynamically set from logo path) -->
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($logo_path); ?>">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Custom Fonts: General Sans -->
    <link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['General Sans', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#F4F7FC',  // Lighter Pale Azure
                            100: '#D2DAE8', // Pale Azure
                            200: '#BDCBDF', // Slightly darker Pale Azure
                            300: '#9AB3D5', // Light Azure
                            400: '#5A86D6', // Soft Azure tint
                            500: '#2C64C5', // Soft Azure (Main)
                            600: '#1D4EB0', // Indigo tint
                            700: '#131A59', // Deep Indigo
                            800: '#0E1643', // Darker Indigo
                            900: '#0B1C47', // Deep Azure (Darkest)
                        },
                        secondary: {
                            DEFAULT: '#AEB3E7', // Pale Indigo
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Custom styles for smooth scrolling and utilities */
        .hero-pattern {
            position: relative;
            z-index: 10;
        }

        .hero-bg-layer {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 2s ease-in-out;
            z-index: -1;
        }

        .hero-bg-layer.active {
            opacity: 1;
        }

        /* New Arrivals Slider */
        .slider-wrapper {
            overflow: hidden;
            width: 100%;
            position: relative;
        }

        .slider-track {
            display: flex;
            gap: 1.5rem;
            /* Matches gap-6 */
            transition: transform 1s ease-in-out;
        }

        .slider-item {
            flex: 0 0 calc(50% - 0.75rem);
            /* Default: 2 items per view */
        }

        @media (min-width: 768px) {
            .slider-item {
                flex: 0 0 calc(25% - 1.125rem);
                /* md/lg: 4 items per view */
            }
        }

        .book-shadow {
            box-shadow: -5px 0 10px rgba(0, 0, 0, 0.1), 5px 5px 15px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>

<body class="font-sans text-gray-800 bg-gray-50 antialiased flex flex-col min-h-screen">

    <!-- Navigation -->
    <nav class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20">
                <div class="flex items-center">
                    <img src="<?php echo htmlspecialchars($logo_path); ?>" alt="Library Logo"
                        class="h-8 w-auto mr-3 object-contain">
                    <span class="font-bold text-xl md:text-2xl text-primary-900 tracking-tight">IHSA LIBRARY</span>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="#" class="text-primary-700 font-medium border-b-2 border-primary-700 px-1 py-2">Home</a>
                    <a href="catalog.php" target="_blank"
                        class="text-gray-500 hover:text-primary-600 transition-colors px-1 py-2 font-medium">Catalog</a>
                    <a href="#services"
                        class="text-gray-500 hover:text-primary-600 transition-colors px-1 py-2 font-medium">Services</a>
                    <a href="#about"
                        class="text-gray-500 hover:text-primary-600 transition-colors px-1 py-2 font-medium">About</a>
                    <div class="border-l border-gray-200 h-6 mx-2"></div>
                    <div class="flex items-center space-x-3">
                        <button onclick="openAdminModal()"
                            class="text-gray-500 hover:text-primary-600 flex items-center gap-1.5 font-medium px-2 py-2 transition-colors text-sm">
                            <i data-lucide="shield-check" class="h-4 w-4"></i>
                            Admin Login
                        </button>
                        <button onclick="openMemberModal()"
                            class="bg-primary-600 hover:bg-primary-700 text-white flex items-center gap-1.5 font-medium px-4 py-2 rounded-lg transition-colors text-sm shadow-sm">
                            <i data-lucide="user" class="h-4 w-4"></i>
                            Member Login
                        </button>
                    </div>
                </div>

                <!-- Book Details Modal -->
                <div id="book-details-modal"
                    class="fixed inset-0 bg-black bg-opacity-50 hidden z-[60] flex items-center justify-center p-4 backdrop-blur-sm transition-opacity">
                    <div
                        class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden relative transform transition-transform">
                        <!-- Header -->
                        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                            <h3 class="text-xl font-bold text-gray-900" id="bd-title">Book Details</h3>
                            <button onclick="closeBookDetails()"
                                class="text-gray-400 hover:text-gray-600 transition-colors bg-white rounded-full p-1 hover:bg-gray-100">
                                <i data-lucide="x" class="h-6 w-6"></i>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="p-6 overflow-y-auto flex flex-col md:flex-row gap-8">
                            <div class="w-full md:w-1/3 flex-shrink-0">
                                <div class="aspect-[2/3] rounded-lg overflow-hidden book-shadow">
                                    <img id="bd-cover" src="" alt="Book Cover" class="w-full h-full object-cover">
                                </div>
                            </div>
                            <div class="w-full md:w-2/3 flex flex-col gap-4">
                                <div>
                                    <p class="text-sm text-primary-600 font-semibold mb-1" id="bd-category">Category</p>
                                    <h4 class="text-2xl font-bold text-gray-900 leading-tight mb-2" id="bd-title-main">
                                        Book Title</h4>
                                    <p class="text-lg text-gray-600 flex items-center gap-2">
                                        <i data-lucide="user" class="h-5 w-5 text-gray-400"></i>
                                        <span id="bd-author">Author Name</span>
                                    </p>
                                </div>

                                <div class="bg-gray-50 rounded-xl p-4 mt-2">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <p class="text-sm text-gray-500">ISBN</p>
                                            <p class="font-medium text-gray-900" id="bd-isbn">N/A</p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500">Status</p>
                                            <p class="font-medium text-green-600 flex items-center gap-1">
                                                <i data-lucide="check-circle" class="h-4 w-4"></i> Available
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="p-6 border-t border-gray-100 bg-gray-50/50 flex justify-end">
                            <button onclick="closeBookDetails()"
                                class="px-6 py-2.5 bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium rounded-lg transition-colors">
                                Close
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Modals (Modals should have higher z-index than navigation) -->
                <!-- Mobile menu button -->
                <div class="flex items-center md:hidden">
                    <button id="mobile-menu-btn" class="text-gray-500 hover:text-gray-700 focus:outline-none p-2">
                        <i data-lucide="menu" class="h-6 w-6"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="md:hidden hidden bg-white border-t border-gray-100 absolute w-full shadow-lg">
            <div class="px-4 pt-2 pb-4 space-y-1">
                <a href="#"
                    class="block px-3 py-3 rounded-md text-base font-medium text-primary-700 bg-primary-50">Home</a>
                <a href="catalog.php" target="_blank"
                    class="block px-3 py-3 rounded-md text-base font-medium text-gray-700 hover:text-primary-600 hover:bg-gray-50">Catalog</a>
                <a href="#services"
                    class="block px-3 py-3 rounded-md text-base font-medium text-gray-700 hover:text-primary-600 hover:bg-gray-50">Services</a>
                <a href="#about"
                    class="block px-3 py-3 rounded-md text-base font-medium text-gray-700 hover:text-primary-600 hover:bg-gray-50">About</a>
                <div class="border-t border-gray-200 my-2 pt-4 space-y-3">
                    <button onclick="openMemberModal()"
                        class="w-full text-left px-4 py-3 rounded-lg text-base font-medium text-white bg-primary-600 hover:bg-primary-700 flex items-center justify-center gap-2 shadow-sm">
                        <i data-lucide="user" class="h-5 w-5"></i>
                        Member Login
                    </button>
                    <button onclick="openAdminModal()"
                        class="w-full text-left px-4 py-3 rounded-lg text-base font-medium text-gray-700 bg-gray-50 hover:bg-gray-100 border border-gray-200 flex items-center justify-center gap-2 transition-colors">
                        <i data-lucide="shield-check" class="h-5 w-5"></i>
                        Admin Login
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Search Section -->
    <header class="hero-pattern py-20 lg:py-32 relative text-white">
        <div id="hero-bg-1" class="hero-bg-layer active"></div>
        <div id="hero-bg-2" class="hero-bg-layer"></div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold mb-6 leading-tight">
                <?php echo nl2br(htmlspecialchars($hero_title)); ?>
            </h1>
            <p class="text-lg md:text-xl text-blue-100 mb-10 max-w-2xl mx-auto">
                <?php echo htmlspecialchars($hero_subtitle); ?>
            </p>

            <!-- Search Bar -->
            <div
                class="bg-white p-2 md:p-3 rounded-xl md:rounded-full shadow-2xl flex flex-col md:flex-row items-center gap-2 max-w-3xl mx-auto">
                <div class="flex-grow w-full md:w-auto flex items-center px-4 py-2">
                    <i data-lucide="search" class="text-gray-400 h-6 w-6 mr-3"></i>
                    <input type="text" id="check_book_id" placeholder="Search for books, authors, ISBN, or keywords..."
                        class="w-full bg-transparent text-gray-800 text-lg focus:outline-none placeholder-gray-400"
                        onkeydown="if(event.key === 'Enter') checkBookStatus()">
                </div>
                <div class="w-full md:w-auto flex gap-2">
                    <button type="button"
                        class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-3 rounded-lg md:rounded-full transition-colors flex-none border border-gray-200"
                        onclick="startScanner('check_book_id')" title="Scan Barcode">
                        <i data-lucide="camera" class="h-5 w-5"></i>
                    </button>
                    <button onclick="checkBookStatus()"
                        class="bg-primary-600 hover:bg-primary-700 text-white px-8 py-3 rounded-lg md:rounded-full font-semibold transition-colors flex-1 md:flex-none whitespace-nowrap">
                        Search
                    </button>
                </div>
            </div>

            <!-- Search Results Container -->
            <div id="public-check-result"
                class="max-w-3xl mx-auto mt-4 bg-white rounded-xl shadow-xl border border-gray-100 p-4 text-left text-gray-800 hidden"
                style="max-height: 350px; overflow-y: auto;">
            </div>

            <div class="mt-6 text-sm text-blue-200 flex justify-center gap-4 flex-wrap">
                <a href="#" class="hover:text-white transition-colors underline underline-offset-4">Advanced Search</a>
                <span class="hidden sm:inline">•</span>
                <a href="#" class="hover:text-white transition-colors underline underline-offset-4">Browse
                    E-Journals</a>
                <span class="hidden sm:inline">•</span>
                <a href="#" class="hover:text-white transition-colors underline underline-offset-4">Course Reserves</a>
            </div>
        </div>
    </header>

    <!-- Statistics Grid -->
    <section id="services"
        class="py-12 bg-white -mt-8 relative z-20 mx-4 sm:mx-8 lg:mx-auto max-w-7xl rounded-2xl shadow-sm border border-gray-100">
        <div class="grid grid-cols-2 md:grid-cols-4 divide-y md:divide-y-0 md:divide-x divide-gray-100">
            <div
                class="p-6 text-center group hover:bg-primary-50 transition-colors rounded-tl-2xl rounded-tr-2xl md:rounded-tr-none md:rounded-l-2xl cursor-default">
                <div
                    class="bg-primary-100 text-primary-600 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition-transform">
                    <i data-lucide="library" class="h-6 w-6"></i>
                </div>
                <h3 class="font-bold text-2xl text-gray-900 mb-1">
                    <?php echo number_format($total_books); ?>
                </h3>
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Total Books</p>
            </div>
            <div class="p-6 text-center group hover:bg-primary-50 transition-colors cursor-default">
                <div
                    class="bg-primary-100 text-primary-600 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition-transform">
                    <i data-lucide="users" class="h-6 w-6"></i>
                </div>
                <h3 class="font-bold text-2xl text-gray-900 mb-1">
                    <?php echo number_format($total_members); ?>
                </h3>
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Total Members</p>
            </div>
            <div class="p-6 text-center group hover:bg-primary-50 transition-colors cursor-default">
                <div
                    class="bg-primary-100 text-primary-600 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition-transform">
                    <i data-lucide="layout-grid" class="h-6 w-6"></i>
                </div>
                <h3 class="font-bold text-2xl text-gray-900 mb-1">
                    <?php echo number_format($total_categories); ?>
                </h3>
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Total Category</p>
            </div>
            <div
                class="p-6 text-center group hover:bg-primary-50 transition-colors rounded-bl-2xl rounded-br-2xl md:rounded-bl-none md:rounded-r-2xl cursor-default">
                <div
                    class="bg-primary-100 text-primary-600 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition-transform">
                    <i data-lucide="star" class="h-6 w-6"></i>
                </div>
                <h3 class="font-bold text-2xl text-gray-900 mb-1">
                    <?php echo htmlspecialchars($avg_review_display); ?>
                </h3>
                <p class="text-sm font-semibold text-gray-500 uppercase tracking-wide">Reviews</p>
            </div>
        </div>
    </section>

    <!-- Main Content Area -->
    <main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 w-full">

        <div class="grid lg:grid-cols-3 gap-10">

            <!-- Left Column: New Arrivals & News (Takes up 2 cols on lg screens) -->
            <div class="lg:col-span-2 space-y-16">

                <!-- New Arrivals Section -->
                <section id="catalog">
                    <div class="flex justify-between items-end mb-8 border-b border-gray-200 pb-4 relative">
                        <h2 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                            <i data-lucide="sparkles" class="text-primary-500"></i>
                            New Arrivals
                        </h2>

                        <div class="flex items-center gap-4">
                            <div class="flex gap-2">
                                <button onclick="slidePrev()"
                                    class="p-2 rounded-full hover:bg-gray-100 text-gray-500 hover:text-primary-600 transition-colors focus:outline-none">
                                    <i data-lucide="chevron-left" class="h-5 w-5"></i>
                                </button>
                                <button onclick="slideNextManual()"
                                    class="p-2 rounded-full hover:bg-gray-100 text-gray-500 hover:text-primary-600 transition-colors focus:outline-none">
                                    <i data-lucide="chevron-right" class="h-5 w-5"></i>
                                </button>
                            </div>
                            <a href="catalog.php" target="_blank"
                                class="text-primary-600 hover:text-primary-800 font-medium text-sm flex items-center gap-1 ml-4 border-l pl-4 border-gray-200">
                                View all <i data-lucide="arrow-right" class="h-4 w-4"></i>
                            </a>
                        </div>
                    </div>

                    <div class="slider-wrapper" id="new-arrivals-wrapper">
                        <div class="slider-track" id="new-arrivals-track">
                            <?php
                            // Some placeholders if no photo
                            $placeholders = [
                                "https://images.unsplash.com/photo-1618666012174-83b441c0bc76?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                                "https://images.unsplash.com/photo-1589829085413-56de8ae18c73?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                                "https://images.unsplash.com/photo-1544947950-fa07a98d237f?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                                "https://images.unsplash.com/photo-1532012197267-da84d127e765?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80"
                            ];
                            foreach ($new_arrivals as $index => $book) {
                                $img = !empty($book['photo']) ? $book['photo'] : $placeholders[$index % count($placeholders)];
                                ?>
                                <div class="slider-item group cursor-pointer"
                                    onclick="openBookDetails('<?php echo htmlspecialchars(addslashes($book['title'])); ?>', '<?php echo htmlspecialchars(addslashes($book['author'])); ?>', '<?php echo htmlspecialchars(addslashes($book['category'])); ?>', '<?php echo htmlspecialchars(addslashes($img)); ?>', '<?php echo htmlspecialchars(addslashes($book['isbn'])); ?>')">
                                    <div
                                        class="relative mb-4 overflow-hidden rounded-md book-shadow aspect-[2/3] bg-gray-200">
                                        <img src="<?php echo htmlspecialchars($img); ?>" alt="Book Cover"
                                            class="object-cover w-full h-full group-hover:scale-105 transition-transform duration-300">
                                        <div
                                            class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition-all flex items-center justify-center">
                                            <button
                                                class="opacity-0 group-hover:opacity-100 bg-white text-gray-900 font-semibold py-2 px-4 rounded-full text-sm transform translate-y-4 group-hover:translate-y-0 transition-all">Details</button>
                                        </div>
                                    </div>
                                    <h3 class="font-semibold text-gray-900 text-sm line-clamp-2 mb-1">
                                        <?php echo htmlspecialchars($book['title']); ?>
                                    </h3>
                                    <p class="text-gray-500 text-xs">
                                        <?php echo htmlspecialchars($book['author'] ?: 'Unknown Author'); ?>
                                    </p>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </section>

            </div>

            <!-- Right Column: Sidebar (Announcements, Hours) -->
            <div class="space-y-8">

                <!-- Library Hours Widget -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="bg-primary-900 px-6 py-4 text-white flex items-center justify-between">
                        <h3 class="font-bold flex items-center gap-2">
                            <i data-lucide="clock" class="h-5 w-5"></i> Today's Hours
                        </h3>
                        <span class="bg-green-500 text-xs font-bold px-2 py-1 rounded text-white">OPEN</span>
                    </div>
                    <div class="p-6">
                        <div class="text-center mb-6">
                            <p class="text-3xl font-light text-gray-900">
                                <?php echo htmlspecialchars($lib_hours_primary); ?>
                            </p>
                            <p class="text-sm text-gray-500 mt-1">
                                <?php echo htmlspecialchars($lib_hours_note); ?>
                            </p>
                        </div>
                        <ul class="space-y-3 text-sm">
                            <li class="flex justify-between border-b border-gray-100 pb-2">
                                <span class="text-gray-600">Library Time</span>
                                <span class="font-medium text-gray-900">
                                    <?php echo htmlspecialchars($lib_hours_ref); ?>
                                </span>
                            </li>
                            <li class="flex justify-between border-b border-gray-100 pb-2">
                                <span class="text-gray-600">Reading Room</span>
                                <span class="font-medium text-gray-900">
                                    <?php echo htmlspecialchars($lib_hours_study); ?>
                                </span>
                            </li>
                            <li class="flex justify-between pb-1">
                                <span class="text-gray-600">IT Lab</span>
                                <span class="font-medium text-gray-900">
                                    <?php echo htmlspecialchars($lib_hours_it); ?>
                                </span>
                            </li>
                        </ul>
                        <button onclick="openScheduleModal()"
                            class="mt-6 w-full block text-center text-primary-600 font-medium text-sm hover:underline focus:outline-none">View
                            full weekly schedule</button>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-300 py-12 lg:py-16 border-t border-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12">

                <!-- Brand Info -->
                <div>
                    <div class="flex items-center mb-4">
                        <img src="<?php echo htmlspecialchars($logo_path); ?>" alt="Library Logo"
                            class="h-8 w-auto mr-3 object-contain" style="filter: brightness(0) invert(1);">
                        <span class="font-bold text-xl text-white tracking-tight">IHSA LIBRARY</span>
                    </div>
                    <p class="text-sm text-gray-400 mb-6 leading-relaxed">
                        Empowering the academic community with access to world-class resources, inspiring spaces, and
                        expert guidance.
                    </p>
                    <div class="flex space-x-4">
                        <a href="<?php echo $social_fb; ?>" class="text-gray-400 hover:text-white transition-colors"><i
                                data-lucide="facebook" class="h-5 w-5"></i></a>

                        <a href="<?php echo $social_ig; ?>" class="text-gray-400 hover:text-white transition-colors"><i
                                data-lucide="instagram" class="h-5 w-5"></i></a>
                        <a href="<?php echo $social_yt; ?>" class="text-gray-400 hover:text-white transition-colors"><i
                                data-lucide="youtube" class="h-5 w-5"></i></a>
                    </div>
                </div>

                <!-- Links 1 -->
                <div>
                    <h4 class="text-white font-semibold mb-4 uppercase text-sm tracking-wider">Quick Links</h4>
                    <ul class="space-y-3 text-blue-100">
                        <li><a href="catalog.php" target="_blank"
                                class="hover:text-primary-400 transition-colors">Library Catalog</a></li>
                        <li><a href="#" class="hover:text-primary-400 transition-colors">A-Z Databases</a></li>
                        <li><a href="#" class="hover:text-primary-400 transition-colors">Course Reserves</a></li>
                        <li><a href="#" class="hover:text-primary-400 transition-colors">Interlibrary Loan</a></li>
                        <li><a href="#" class="hover:text-primary-400 transition-colors">Renew Books</a></li>
                    </ul>
                </div>

                <!-- Links 2 -->
                <div>
                    <h4 class="text-white font-semibold mb-4 uppercase text-sm tracking-wider">Help & Support</h4>
                    <ul class="space-y-3 text-sm">
                        <li><a href="#" class="hover:text-primary-400 transition-colors">Ask a Librarian</a></li>
                        <li><a href="#" class="hover:text-primary-400 transition-colors">Research Guides</a></li>
                        <li><a href="#" class="hover:text-primary-400 transition-colors">Writing Center</a></li>
                        <li><a href="#" class="hover:text-primary-400 transition-colors">FAQ</a></li>
                        <li><a href="#" class="hover:text-primary-400 transition-colors">Accessibility Options</a></li>
                    </ul>
                </div>

                <!-- Contact -->
                <div>
                    <h4 class="text-white font-semibold mb-4 uppercase text-sm tracking-wider">Contact Us</h4>
                    <ul class="space-y-4 text-sm">
                        <li class="flex items-start">
                            <i data-lucide="map-pin" class="h-5 w-5 text-gray-500 mr-3 mt-0.5 flex-shrink-0"></i>
                            <span>
                                <?php echo $contact_address; ?>
                            </span>
                        </li>
                        <li class="flex items-center">
                            <i data-lucide="phone" class="h-5 w-5 text-gray-500 mr-3 flex-shrink-0"></i>
                            <span>
                                <?php echo $contact_phone; ?>
                            </span>
                        </li>
                        <li class="flex items-center">
                            <i data-lucide="mail" class="h-5 w-5 text-gray-500 mr-3 flex-shrink-0"></i>
                            <a href="mailto:<?php echo $contact_email; ?>"
                                class="hover:text-primary-400 transition-colors">
                                <?php echo $contact_email; ?>
                            </a>
                        </li>
                    </ul>
                </div>

            </div>

            <div
                class="border-t border-gray-800 mt-12 pt-8 flex flex-col md:flex-row justify-between items-center text-sm text-gray-500">
                <p>&copy;
                    <?php echo date('Y'); ?> IHSA COMMITTEE. All rights reserved.
                </p>
                <div class="mt-4 md:mt-0 space-x-4">
                    <a href="#" class="hover:text-white transition-colors">Privacy Policy</a>
                    <a href="#" class="hover:text-white transition-colors">Terms of Use</a>
                </div>
            </div>
        </div>
    </footer>


    <!-- Admin Login Modal -->
    <div id="admin-modal"
        class="hidden fixed inset-0 bg-black bg-opacity-50 z-[100] flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-900 text-lg">Admin Login</h3>
                <button onclick="closeAdminModal()" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <form id="admin-login-form" class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" name="username"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none"
                        required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" name="password"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none"
                        required>
                </div>
                <button type="submit"
                    class="w-full bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 rounded-lg transition-colors">
                    Login
                </button>
            </form>
        </div>
    </div>

    <!-- Member Login Modal -->
    <div id="member-modal"
        class="hidden fixed inset-0 bg-black bg-opacity-50 z-[100] flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-900 text-lg">Member Login</h3>
                <button onclick="closeMemberModal()" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <form id="member-login-form" class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Member ID</label>
                    <div class="flex gap-2">
                        <input type="text" id="member_login_id" name="member_id"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none"
                            placeholder="Enter Member ID" required>
                        <button type="button"
                            class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg transition-colors border border-gray-300 focus:outline-none"
                            onclick="startScanner('member_login_id')" title="Scan ID Card">
                            <i data-lucide="camera" class="h-5 w-5"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" id="member_login_password" name="password"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none"
                        placeholder="First 3 letters of your name" required>
                </div>
                <button type="submit"
                    class="w-full bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 rounded-lg transition-colors">
                    Enter Dashboard
                </button>
            </form>
        </div>
    </div>

    <!-- Schedule Modal -->
    <div id="schedule-modal"
        class="hidden fixed inset-0 bg-black bg-opacity-50 z-[100] flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-900 text-lg flex items-center gap-2"><i data-lucide="calendar"
                        class="h-5 w-5 text-primary-500"></i> Weekly Schedule</h3>
                <button onclick="closeScheduleModal()" class="text-gray-400 hover:text-gray-600 focus:outline-none">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="p-6 text-gray-700 leading-relaxed text-center">
                <?php echo $lib_hours_weekly; ?>
            </div>
        </div>
    </div>

    <!-- Scanner Modal -->
    <div id="scanner-modal"
        class="hidden fixed inset-0 bg-black bg-opacity-50 z-[200] flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden p-6 relative">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-gray-900 text-lg">Scan Barcode</h3>
                <button onclick="stopScanner()" class="text-red-500 hover:text-red-700 focus:outline-none">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div id="reader" style="width: 100%;"></div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="assets/js/script.js"></script>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        // Mobile Menu Toggle Logic
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');

        btn.addEventListener('click', () => {
            menu.classList.toggle('hidden');
        });

        // Modals Logic
        function openAdminModal() {
            document.getElementById('admin-modal').classList.remove('hidden');
        }

        function closeAdminModal() {
            document.getElementById('admin-modal').classList.add('hidden');
        }

        function openMemberModal() {
            document.getElementById('member-modal').classList.remove('hidden');
        }

        function closeMemberModal() {
            document.getElementById('member-modal').classList.add('hidden');
        }

        function openScheduleModal() {
            document.getElementById('schedule-modal').classList.remove('hidden');
        }

        function closeScheduleModal() {
            document.getElementById('schedule-modal').classList.add('hidden');
        }

        function openBookDetails(title, author, category, img, isbn) {
            document.getElementById('bd-title-main').textContent = title || 'Unknown Title';
            document.getElementById('bd-author').textContent = author || 'Unknown Author';
            document.getElementById('bd-category').textContent = category || 'Uncategorized';
            document.getElementById('bd-cover').src = img || '../assets/default.png';
            document.getElementById('bd-isbn').textContent = isbn || 'N/A';

            document.getElementById('book-details-modal').classList.remove('hidden');
        }

        function closeBookDetails() {
            document.getElementById('book-details-modal').classList.add('hidden');
        }

        // New Arrivals Slider JS
        const track = document.getElementById('new-arrivals-track');
        const totalItems = <?php echo count($new_arrivals); ?>;
        let currentSlide = 0;
        let slideInterval;

        function getItemsPerView() {
            return window.innerWidth >= 768 ? 4 : 2; // Matches media query sizes
        }

        function updateSliderPosition() {
            const itemsPerView = getItemsPerView();
            const itemWidth = track.children[0].getBoundingClientRect().width;
            const gap = parseFloat(window.getComputedStyle(track).gap) || 0;
            const moveAmount = currentSlide * (itemWidth + gap);
            track.style.transform = `translateX(-${moveAmount}px)`;
        }

        function slideNext() {
            const itemsPerView = getItemsPerView();
            const maxSlide = Math.max(0, totalItems - itemsPerView);

            if (totalItems <= itemsPerView) return; // No need to slide

            currentSlide++;
            if (currentSlide > maxSlide) {
                currentSlide = 0; // Loop back to start
            }
            updateSliderPosition();
        }

        function slidePrev() {
            const itemsPerView = getItemsPerView();
            const maxSlide = Math.max(0, totalItems - itemsPerView);

            if (totalItems <= itemsPerView) return; // No need to slide

            currentSlide--;
            if (currentSlide < 0) {
                currentSlide = maxSlide; // Loop to end
            }

            // Reset interval when manually interacting
            resetInterval();
            updateSliderPosition();
        }

        function slideNextManual() {
            slideNext();
            resetInterval(); // Reset interval when manually interacting
        }

        function resetInterval() {
            if (totalItems > getItemsPerView()) {
                clearInterval(slideInterval);
                slideInterval = setInterval(slideNext, 3000); // Resume rotating every 3 seconds
            }
        }

        if (totalItems > getItemsPerView()) {
            slideInterval = setInterval(slideNext, 3000); // Rotate every 3 seconds
        }

        // Handle window resize dynamically to correct track bounds
        window.addEventListener('resize', () => {
            currentSlide = 0;
            updateSliderPosition();
        });

        // Hero Background Slider
        const heroBgs = <?php echo json_encode($hero_bgs); ?>;
        let currentBgIndex = 0;

        const layer1 = document.getElementById('hero-bg-1');
        const layer2 = document.getElementById('hero-bg-2');
        let activeLayer = 1;

        function setHeroBackground() {
            if (heroBgs.length === 0) return;

            const nextBgUrl = heroBgs[currentBgIndex];
            const nextGradient = `linear-gradient(#131a59cc, #0b1c47e6), url('${nextBgUrl}')`;

            if (activeLayer === 1) {
                layer2.style.backgroundImage = nextGradient;
                layer2.classList.add('active');
                layer1.classList.remove('active');
                activeLayer = 2;
            } else {
                layer1.style.backgroundImage = nextGradient;
                layer1.classList.add('active');
                layer2.classList.remove('active');
                activeLayer = 1;
            }

            currentBgIndex = (currentBgIndex + 1) % heroBgs.length;
        }

        // Initialize hero background
        if (heroBgs.length > 0) {
            layer1.style.backgroundImage = `linear-gradient(#131a59cc, #0b1c47e6), url('${heroBgs[0]}')`;
            currentBgIndex = 1 % heroBgs.length;
        }

        // Start interval
        if (heroBgs.length > 1) {
            setInterval(setHeroBackground, 5000); // Change image every 5 seconds
        }

        // Scanner Logic
        let html5QrcodeScanner = null;
        let scanTargetInputId = 'check_book_id'; // Default

        function startScanner(targetId = 'check_book_id') {
            scanTargetInputId = targetId;
            const modal = document.getElementById('scanner-modal');
            modal.classList.remove('hidden');

            if (html5QrcodeScanner) {
                // Already running
                return;
            }

            // Use verbose=false
            html5QrcodeScanner = new Html5Qrcode("reader");

            const config = {
                fps: 15, // Higher FPS for faster scanning
                qrbox: { width: 300, height: 150 }, // Wider for barcodes
                aspectRatio: 1.0,
                formatsToSupport: [
                    Html5QrcodeSupportedFormats.CODE_128,
                    Html5QrcodeSupportedFormats.EAN_13,
                    Html5QrcodeSupportedFormats.CODE_39,
                    Html5QrcodeSupportedFormats.UPC_A,
                    Html5QrcodeSupportedFormats.QR_CODE
                ]
            };

            html5QrcodeScanner.start(
                { facingMode: "environment" },
                config,
                onScanSuccess
            ).catch(err => {
                console.error("Error starting scanner", err);
                alert("Could not start camera. Please check permissions.");
                modal.classList.add('hidden');
            });
        }

        function onScanSuccess(decodedText, decodedResult) {
            // Stop scanner
            stopScanner();

            // Populate target
            const targetInput = document.getElementById(scanTargetInputId);
            if (targetInput) {
                targetInput.value = decodedText;

                // If checking book, trigger search
                if (scanTargetInputId === 'check_book_id') {
                    checkBookStatus();
                }

                // If member login, auto-submit form
                if (scanTargetInputId === 'member_login_id') {
                    // Use requestSubmit to trigger the event listener
                    const form = document.getElementById('member-login-form');
                    if (form) form.requestSubmit();
                }
            }
        }

        function stopScanner() {
            const modal = document.getElementById('scanner-modal');
            modal.classList.add('hidden');

            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    html5QrcodeScanner.clear();
                    html5QrcodeScanner = null;
                }).catch(err => {
                    console.error("Failed to stop scanner", err);
                });
            }
        }

        document.getElementById('admin-login-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);

            const result = await apiRequest('auth.php?action=admin_login', 'POST', data);
            if (result.success) {
                window.location.href = result.redirect;
            } else {
                if (typeof showToast === 'function') {
                    showToast(result.message, 'error');
                } else {
                    alert(result.message);
                }
            }
        });

        document.getElementById('member-login-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);

            const result = await apiRequest('auth.php?action=member_login', 'POST', data);
            if (result.success) {
                window.location.href = result.redirect;
            } else {
                if (typeof showToast === 'function') {
                    showToast(result.message, 'error');
                } else {
                    alert(result.message);
                }
            }
        });

        async function checkBookStatus() {
            const input = document.getElementById('check_book_id');
            const resultDiv = document.getElementById('public-check-result');
            const query = input ? input.value.trim() : '';

            if (!query) {
                if (input) input.focus();
                return;
            }

            resultDiv.style.display = 'block';
            resultDiv.classList.remove('hidden');
            resultDiv.innerHTML = '<div class="text-center text-gray-500 animate-pulse">Checking...</div>';

            const result = await apiRequest(`circulation.php?action=public_search&query=${encodeURIComponent(query)}`);

            if (result.success) {
                if (result.data.length === 0) {
                    resultDiv.innerHTML = '<div class="text-center text-red-500 py-3">No books found.</div>';
                    return;
                }

                resultDiv.innerHTML = result.data.map(book => {
                    let colorClass = book.status === 'Available' ? 'text-green-600' : 'text-red-500';
                    let iconColor = book.status === 'Available' ? 'text-green-500' : 'text-red-500';
                    let iconName = book.status === 'Available' ? 'check-circle' : 'x-circle';

                    let details = '';
                    if (book.status === 'Issued' && book.transaction) {
                        const txn = book.transaction;
                        details = `
                            <div class="mt-2 pl-3 border-l-2 border-gray-200 text-sm text-gray-500">
                                <div>Borrowed By: <strong class="text-gray-700">${txn.member_name}</strong></div>
                                <div>Return Due: <strong class="text-gray-700">${txn.due_date}</strong></div>
                            </div>
                         `;
                    }

                    return `
                        <div class="mb-3 pb-3 border-b border-gray-100 last:border-0 last:mb-0 last:pb-0">
                            <strong class="text-gray-900">${book.title}</strong> <span class="text-gray-500 text-xs">(${book.book_id})</span><br>
                            <span class="${colorClass} font-semibold flex items-center gap-1 mt-1 text-sm">
                                <i data-lucide="${iconName}" class="h-4 w-4 ${iconColor}"></i> ${book.status}
                            </span>
                            ${details}
                        </div>
                    `;
                }).join('');

                // Re-initialize icons for newly injected HTML
                lucide.createIcons();

            } else {
                resultDiv.innerHTML = `<div class="text-center text-red-500 py-3 flex items-center justify-center gap-2"><i data-lucide="alert-triangle" class="h-5 w-5"></i> ${result.message}</div>`;
                lucide.createIcons();
            }
        }
    </script>
</body>

</html>