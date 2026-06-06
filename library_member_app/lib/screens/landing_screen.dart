import 'dart:async';
import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../models/book.dart';
import '../utils/constants.dart';
import 'login_screen.dart';
import 'guest_catalog_screen.dart';
import 'barcode_scanner_screen.dart';

class LandingScreen extends StatefulWidget {
  const LandingScreen({super.key});

  @override
  State<LandingScreen> createState() => _LandingScreenState();
}

class _LandingScreenState extends State<LandingScreen> {
  final ApiService _apiService = ApiService();
  final TextEditingController _searchController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  final ScrollController _carouselController = ScrollController();
  
  final GlobalKey _hoursKey = GlobalKey();
  final GlobalKey _aboutKey = GlobalKey();

  Timer? _carouselTimer;
  Timer? _bgTimer;
  List<String> _heroBgs = ['https://images.unsplash.com/photo-1541339907198-e08756dedf3f?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80'];
  int _currentBgIndex = 0;
  bool _isLoadingNewArrivals = true;

  Map<String, dynamic> _settings = {};
  Map<String, dynamic> _stats = {};
  List<Book> _newArrivals = [];
  int _totalCategoriesCount = 0;

  bool _isSearching = false;
  List<Map<String, dynamic>> _searchResults = [];
  String _searchError = '';

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  @override
  void dispose() {
    _bgTimer?.cancel();
    _carouselTimer?.cancel();
    _searchController.dispose();
    _scrollController.dispose();
    _carouselController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    await _fetchSettings();
    _fetchStats();
    _fetchNewArrivals();
  }

  Future<void> _fetchSettings() async {
    if (!mounted) return;
    final settings = await _apiService.getSettings();
    if (mounted) {
      setState(() {
        if (settings != null) {
          _settings = settings;
          
          final List<String> loadedBgs = [];
          for (int i = 1; i <= 5; i++) {
            final bg = settings['hero_bg_$i']?.toString() ?? '';
            if (bg.trim().isNotEmpty) {
              if (bg.startsWith('http')) {
                loadedBgs.add(bg);
              } else {
                loadedBgs.add('${Constants.imageBaseUrl}$bg');
              }
            }
          }
          if (loadedBgs.isNotEmpty) {
            _heroBgs = loadedBgs;
          } else {
            _heroBgs = ['https://images.unsplash.com/photo-1541339907198-e08756dedf3f?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80'];
          }
          _currentBgIndex = 0;
          _startBgTimer();
        }
      });
    }
  }

  void _startBgTimer() {
    _bgTimer?.cancel();
    if (_heroBgs.length <= 1) return;
    _bgTimer = Timer.periodic(const Duration(seconds: 5), (timer) {
      if (mounted) {
        setState(() {
          _currentBgIndex = (_currentBgIndex + 1) % _heroBgs.length;
        });
      }
    });
  }

  Future<void> _fetchStats() async {
    if (!mounted) return;
    final stats = await _apiService.getBackendDashboardStats();
    if (mounted) {
      setState(() {
        if (stats != null) {
          _stats = stats;
        }
      });
    }
  }

  Future<void> _fetchNewArrivals() async {
    if (!mounted) return;
    setState(() => _isLoadingNewArrivals = true);
    try {
      final books = await _apiService.searchBooks('');
      
      // Calculate total categories dynamically
      final uniqueCategories = books
          .map((b) => b.category.trim())
          .where((c) => c.isNotEmpty)
          .toSet();
      _totalCategoriesCount = uniqueCategories.length;

      // Filter featured books from settings
      final featuredBooksStr = _settings['featured_books']?.toString() ?? '';
      List<Book> arrivals = [];
      if (featuredBooksStr.trim().isNotEmpty) {
        final ids = featuredBooksStr
            .split(',')
            .map((s) => s.trim().toLowerCase())
            .toList();
        for (final id in ids) {
          try {
            final book = books.firstWhere(
              (b) => b.bookId.toLowerCase() == id,
            );
            arrivals.add(book);
          } catch (_) {
            // Not found in catalog, skip
          }
        }
      }

      if (arrivals.length < 3) {
        arrivals = books.take(20).toList();
      }

      if (mounted) {
        setState(() {
          _newArrivals = arrivals;
          _isLoadingNewArrivals = false;
        });
        _startCarouselTimer();
      }
    } catch (_) {
      if (mounted) {
        setState(() => _isLoadingNewArrivals = false);
      }
    }
  }

  void _startCarouselTimer() {
    _carouselTimer?.cancel();
    if (_newArrivals.isEmpty) return;
    _carouselTimer = Timer.periodic(const Duration(seconds: 3), (timer) {
      if (!_carouselController.hasClients) return;
      final maxScroll = _carouselController.position.maxScrollExtent;
      final currentScroll = _carouselController.offset;
      final double itemWidth = 160.0 + 16.0; // card width + gap
      double nextScroll = currentScroll + itemWidth;
      
      if (nextScroll >= maxScroll + 10) {
        nextScroll = 0; // wrap around
      }
      
      _carouselController.animateTo(
        nextScroll,
        duration: const Duration(milliseconds: 1000),
        curve: Curves.easeInOutCubic,
      );
    });
  }

  void _slideNext() {
    if (!_carouselController.hasClients) return;
    _carouselTimer?.cancel();
    final maxScroll = _carouselController.position.maxScrollExtent;
    final currentScroll = _carouselController.offset;
    final double itemWidth = 160.0 + 16.0;
    double nextScroll = currentScroll + itemWidth;
    if (nextScroll > maxScroll + 10) nextScroll = 0;
    
    _carouselController.animateTo(
      nextScroll,
      duration: const Duration(milliseconds: 500),
      curve: Curves.easeOut,
    );
    _startCarouselTimer();
  }

  void _slidePrev() {
    if (!_carouselController.hasClients) return;
    _carouselTimer?.cancel();
    final maxScroll = _carouselController.position.maxScrollExtent;
    final currentScroll = _carouselController.offset;
    final double itemWidth = 160.0 + 16.0;
    double nextScroll = currentScroll - itemWidth;
    if (nextScroll < 0) nextScroll = maxScroll;
    
    _carouselController.animateTo(
      nextScroll,
      duration: const Duration(milliseconds: 500),
      curve: Curves.easeOut,
    );
    _startCarouselTimer();
  }

  Future<void> _performPublicSearch(String query) async {
    final cleanQuery = query.trim();
    if (cleanQuery.isEmpty) return;
    
    setState(() {
      _isSearching = true;
      _searchResults = [];
      _searchError = '';
    });
    
    try {
      final results = await _apiService.publicSearch(cleanQuery);
      if (mounted) {
        setState(() {
          _searchResults = results;
          _isSearching = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _searchError = 'Search failed: $e';
          _isSearching = false;
        });
      }
    }
  }

  Future<void> _scanBarcode() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (_) => const BarcodeScannerScreen()),
    );
    if (result != null && result.isNotEmpty) {
      _searchController.text = result;
      _performPublicSearch(result);
    }
  }

  void _scrollToSection(GlobalKey key) {
    final context = key.currentContext;
    if (context != null) {
      Scrollable.ensureVisible(
        context,
        duration: const Duration(milliseconds: 600),
        curve: Curves.easeInOutCubic,
      );
    }
  }

  void _showBookDetails(Book book) {
    showDialog(
      context: context,
      builder: (context) {
        final theme = Theme.of(context);
        final size = MediaQuery.of(context).size;
        final isMobile = size.width < 600;
        final coverUrl = book.coverImage.isNotEmpty
            ? (book.coverImage.startsWith('http')
                ? book.coverImage
                : '${Constants.imageBaseUrl}${book.coverImage}')
            : null;

        return Dialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          child: Container(
            constraints: const BoxConstraints(maxWidth: 600),
            padding: const EdgeInsets.all(24.0),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'Book Details',
                      style: theme.textTheme.titleLarge?.copyWith(fontWeight: FontWeight.bold),
                    ),
                    IconButton(
                      icon: const Icon(Icons.close),
                      onPressed: () => Navigator.pop(context),
                    )
                  ],
                ),
                const Divider(height: 24),
                Flex(
                  direction: isMobile ? Axis.vertical : Axis.horizontal,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: isMobile ? double.infinity : 150,
                      height: 220,
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withOpacity(0.15),
                            blurRadius: 10,
                            offset: const Offset(0, 5),
                          )
                        ],
                      ),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: coverUrl != null
                            ? Image.network(
                                coverUrl,
                                fit: BoxFit.cover,
                                errorBuilder: (_, __, ___) => const Center(
                                  child: Icon(Icons.book_rounded, size: 50, color: Colors.grey),
                                ),
                              )
                            : Container(
                                color: Colors.grey.shade200,
                                child: const Center(
                                  child: Icon(Icons.book_rounded, size: 50, color: Colors.grey),
                                ),
                              ),
                      ),
                    ),
                    const SizedBox(width: 24, height: 20),
                    Expanded(
                      flex: isMobile ? 0 : 1,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                            decoration: BoxDecoration(
                              color: theme.colorScheme.primary.withOpacity(0.1),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Text(
                              book.category.isNotEmpty ? book.category : 'Uncategorized',
                              style: TextStyle(
                                color: theme.colorScheme.primary,
                                fontSize: 12,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),
                          Text(
                            book.title,
                            style: theme.textTheme.titleMedium?.copyWith(
                              fontWeight: FontWeight.bold,
                              fontSize: 20,
                            ),
                          ),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              Icon(Icons.person_rounded, size: 18, color: Colors.grey.shade600),
                              const SizedBox(width: 6),
                              Expanded(
                                child: Text(
                                  book.author.isNotEmpty ? book.author : 'Unknown Author',
                                  style: theme.textTheme.bodyMedium?.copyWith(
                                    color: Colors.grey.shade700,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 16),
                          Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.grey.shade50,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: Colors.grey.shade200),
                            ),
                            child: Column(
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    const Text('ISBN', style: TextStyle(color: Colors.grey, fontSize: 12)),
                                    Text(
                                      book.description.isNotEmpty ? book.description : 'N/A', // ISBN stored in desc or description
                                      style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    const Text('Status', style: TextStyle(color: Colors.grey, fontSize: 12)),
                                    Row(
                                      children: [
                                        Icon(
                                          book.status.toLowerCase() == 'available'
                                              ? Icons.check_circle_rounded
                                              : Icons.cancel_rounded,
                                          size: 16,
                                          color: book.status.toLowerCase() == 'available' ? Colors.green : Colors.red,
                                        ),
                                        const SizedBox(width: 4),
                                        Text(
                                          book.status.isNotEmpty ? book.status : 'Available',
                                          style: TextStyle(
                                            color: book.status.toLowerCase() == 'available' ? Colors.green : Colors.red,
                                            fontWeight: FontWeight.bold,
                                            fontSize: 13,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  void _showWeeklyScheduleModal() {
    showDialog(
      context: context,
      builder: (context) {
        final theme = Theme.of(context);
        final schedule = _settings['lib_hours_weekly']?.toString() ??
            "Monday - Friday: 9:00 AM - 7:00 PM\nSaturday: 10:00 AM - 4:00 PM\nSunday: Closed";

        return AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Row(
            children: [
              Icon(Icons.calendar_month_rounded, color: theme.colorScheme.primary),
              const SizedBox(width: 10),
              const Text('Weekly Schedule', style: TextStyle(fontWeight: FontWeight.bold)),
            ],
          ),
          content: Text(
            schedule,
            style: const TextStyle(height: 1.6, fontSize: 15),
            textAlign: TextAlign.center,
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Close'),
            )
          ],
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.of(context).size;
    final isDesktop = size.width > 950;

    return Scaffold(
      endDrawer: !isDesktop ? _buildMobileDrawer(context) : null,
      body: Container(
        width: double.infinity,
        height: double.infinity,
        color: Colors.grey.shade50,
        child: Column(
          children: [
            _buildNavBar(context, isDesktop),
            Expanded(
              child: SingleChildScrollView(
                controller: _scrollController,
                child: Column(
                  children: [
                    // Hero & Search Section with overlapping Stats Grid Ribbon
                    Stack(
                      clipBehavior: Clip.none,
                      children: [
                        _buildHeroSearchSection(context, isDesktop),
                        Positioned(
                          left: 0,
                          right: 0,
                          bottom: -40,
                          child: _buildStatsRibbon(context),
                        ),
                      ],
                    ),
                    const SizedBox(height: 60),

                    // Catalog Slider and Library Hours Sidebar
                    _buildMainGrid(context, isDesktop),
                    const SizedBox(height: 80),

                    // Footer
                    _buildFooter(context),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // Navbar
  Widget _buildNavBar(BuildContext context, bool isDesktop) {
    final theme = Theme.of(context);
    final logoUrl = _settings['logo_path']?.toString() ?? '';
    final fullLogoUrl = logoUrl.isNotEmpty
        ? (logoUrl.startsWith('http') ? logoUrl : '${Constants.imageBaseUrl}$logoUrl')
        : null;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 16.0),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          // Logo & Name
          Row(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: fullLogoUrl != null
                    ? Image.network(
                        fullLogoUrl,
                        width: 38,
                        height: 38,
                        fit: BoxFit.contain,
                        errorBuilder: (_, __, ___) => Image.asset(
                          'assets/images/logo.png',
                          width: 38,
                          height: 38,
                          fit: BoxFit.cover,
                        ),
                      )
                    : Image.asset(
                        'assets/images/logo.png',
                        width: 38,
                        height: 38,
                        fit: BoxFit.cover,
                      ),
              ),
              const SizedBox(width: 12),
              Text(
                'IHSA LIBRARY',
                style: theme.textTheme.titleLarge?.copyWith(
                  fontWeight: FontWeight.w900,
                  color: const Color(0xFF131A59),
                  letterSpacing: -0.5,
                ),
              ),
            ],
          ),
          // Links
          if (isDesktop)
            Row(
              children: [
                TextButton(
                  onPressed: () => _scrollController.animateTo(0, duration: const Duration(milliseconds: 500), curve: Curves.easeInOut),
                  child: const Text('Home', style: TextStyle(fontWeight: FontWeight.w600, color: Color(0xFF131A59))),
                ),
                const SizedBox(width: 8),
                TextButton(
                  onPressed: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const GuestCatalogScreen()),
                    );
                  },
                  child: const Text('Catalog', style: TextStyle(fontWeight: FontWeight.w600, color: Colors.black54)),
                ),
                const SizedBox(width: 8),
                TextButton(
                  onPressed: () => _scrollToSection(_hoursKey),
                  child: const Text('Hours & Contact', style: TextStyle(fontWeight: FontWeight.w600, color: Colors.black54)),
                ),
                const SizedBox(width: 8),
                TextButton(
                  onPressed: () => _scrollToSection(_aboutKey),
                  child: const Text('About Us', style: TextStyle(fontWeight: FontWeight.w600, color: Colors.black54)),
                ),
                const SizedBox(width: 16),
                TextButton.icon(
                  icon: const Icon(Icons.shield_outlined, size: 16, color: Colors.black54),
                  label: const Text('Admin Login', style: TextStyle(fontWeight: FontWeight.w600, color: Colors.black54)),
                  onPressed: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const LoginScreen(isAdminMode: true)),
                    );
                  },
                ),
                const SizedBox(width: 12),
                ElevatedButton.icon(
                  icon: const Icon(Icons.person_outline_rounded, size: 16),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF2C64C5),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                    elevation: 0,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  ),
                  onPressed: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const LoginScreen(isAdminMode: false)),
                    );
                  },
                  label: const Text('Member Login', style: TextStyle(fontWeight: FontWeight.bold)),
                ),
              ],
            )
          else
            Builder(
              builder: (context) => IconButton(
                icon: const Icon(Icons.menu_rounded, color: Color(0xFF131A59)),
                onPressed: () => Scaffold.of(context).openEndDrawer(),
              ),
            ),
        ],
      ),
    );
  }

  // Mobile Drawer
  Widget _buildMobileDrawer(BuildContext context) {
    return Drawer(
      child: SafeArea(
        child: Column(
          children: [
            const SizedBox(height: 24),
            ClipRRect(
              borderRadius: BorderRadius.circular(16),
              child: Image.asset(
                'assets/images/logo.png',
                width: 64,
                height: 64,
                fit: BoxFit.cover,
              ),
            ),
            const SizedBox(height: 12),
            const Text(
              'IHSA Library',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18, color: Color(0xFF131A59)),
            ),
            const Divider(height: 32),
            ListTile(
              leading: const Icon(Icons.home_rounded, color: Color(0xFF2C64C5)),
              title: const Text('Home', style: TextStyle(fontWeight: FontWeight.w600)),
              onTap: () {
                Navigator.pop(context);
                _scrollController.animateTo(0, duration: const Duration(milliseconds: 500), curve: Curves.easeInOut);
              },
            ),
            ListTile(
              leading: const Icon(Icons.explore_outlined, color: Color(0xFF2C64C5)),
              title: const Text('Catalog', style: TextStyle(fontWeight: FontWeight.w600)),
              onTap: () {
                Navigator.pop(context);
                Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const GuestCatalogScreen()),
                );
              },
            ),
            ListTile(
              leading: const Icon(Icons.access_time_rounded, color: Color(0xFF2C64C5)),
              title: const Text('Hours & Contact', style: TextStyle(fontWeight: FontWeight.w600)),
              onTap: () {
                Navigator.pop(context);
                _scrollToSection(_hoursKey);
              },
            ),
            ListTile(
              leading: const Icon(Icons.info_outline_rounded, color: Color(0xFF2C64C5)),
              title: const Text('About Us', style: TextStyle(fontWeight: FontWeight.w600)),
              onTap: () {
                Navigator.pop(context);
                _scrollToSection(_aboutKey);
              },
            ),
            const Spacer(),
            Padding(
              padding: const EdgeInsets.all(20.0),
              child: Column(
                children: [
                  ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      minimumSize: const Size(double.infinity, 50),
                      backgroundColor: const Color(0xFF2C64C5),
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: () {
                      Navigator.pop(context);
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => const LoginScreen(isAdminMode: false)),
                      );
                    },
                    icon: const Icon(Icons.person_rounded),
                    label: const Text('Member Login', style: TextStyle(fontWeight: FontWeight.bold)),
                  ),
                  const SizedBox(height: 12),
                  OutlinedButton.icon(
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(double.infinity, 50),
                      side: const BorderSide(color: Color(0xFF2C64C5), width: 1.5),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: () {
                      Navigator.pop(context);
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => const LoginScreen(isAdminMode: true)),
                      );
                    },
                    icon: const Icon(Icons.shield_outlined, color: Color(0xFF2C64C5)),
                    label: const Text('Admin Login', style: TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF2C64C5))),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // Hero & Search Section
  Widget _buildHeroSearchSection(BuildContext context, bool isDesktop) {
    final title = _settings['hero_title']?.toString() ?? "Discover Knowledge.\nEmpower Your Future.";
    final subtitle = _settings['hero_subtitle']?.toString() ??
        "Search millions of books, journals, articles, and digital resources available at your fingertips.";

    return Stack(
      children: [
        // Background slideshow layer
        Positioned.fill(
          child: AnimatedSwitcher(
            duration: const Duration(seconds: 2),
            transitionBuilder: (Widget child, Animation<double> animation) {
              return FadeTransition(opacity: animation, child: child);
            },
            child: Container(
              key: ValueKey<int>(_currentBgIndex),
              decoration: BoxDecoration(
                image: DecorationImage(
                  image: NetworkImage(
                    _heroBgs.isNotEmpty ? _heroBgs[_currentBgIndex] : 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80',
                  ),
                  fit: BoxFit.cover,
                  colorFilter: ColorFilter.mode(
                    const Color(0xFF0B1C47).withOpacity(0.82),
                    BlendMode.srcOver,
                  ),
                ),
              ),
            ),
          ),
        ),
        
        // Content layer
        Container(
          width: double.infinity,
          padding: EdgeInsets.only(
            left: isDesktop ? 64.0 : 24.0,
            right: isDesktop ? 64.0 : 24.0,
            top: isDesktop ? 80.0 : 48.0,
            bottom: isDesktop ? 120.0 : 90.0,
          ),
          child: Center(
            child: Container(
              constraints: const BoxConstraints(maxWidth: 800),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  // Badge
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                    decoration: BoxDecoration(
                      color: Colors.white.withOpacity(0.08),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.auto_awesome, size: 16, color: Color(0xFFAEB3E7)),
                        const SizedBox(width: 8),
                        Text(
                          'Official Digital & Physical Hub',
                          style: TextStyle(
                            color: Colors.blue.shade100,
                            fontWeight: FontWeight.bold,
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                  // Dynamic Title
                  Text(
                    title,
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w900,
                      fontSize: isDesktop ? 50 : 34,
                      height: 1.2,
                      letterSpacing: -0.5,
                    ),
                  ),
                  const SizedBox(height: 16),
                  // Dynamic Subtitle
                  Text(
                    subtitle,
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      color: Colors.blue.shade100,
                      fontSize: isDesktop ? 18 : 15,
                      height: 1.5,
                    ),
                  ),
                  const SizedBox(height: 36),
                  
                  // Live Public Search Bar
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(30),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withOpacity(0.2),
                          blurRadius: 15,
                          offset: const Offset(0, 5),
                        )
                      ],
                    ),
                    padding: const EdgeInsets.all(6),
                    child: Row(
                      children: [
                        const SizedBox(width: 14),
                        const Icon(Icons.search, color: Colors.grey, size: 24),
                        const SizedBox(width: 8),
                        Expanded(
                          child: TextField(
                            controller: _searchController,
                            onSubmitted: _performPublicSearch,
                            decoration: const InputDecoration(
                              hintText: 'Search for books, authors, ISBN, or barcodes...',
                              border: InputBorder.none,
                              isDense: true,
                              hintStyle: TextStyle(color: Colors.grey, fontSize: 15),
                            ),
                          ),
                        ),
                        if (_searchController.text.isNotEmpty)
                          IconButton(
                            icon: const Icon(Icons.clear, color: Colors.grey, size: 20),
                            onPressed: () {
                              setState(() {
                                _searchController.clear();
                                _searchResults = [];
                              });
                            },
                          ),
                        // Scan Barcode Trigger Button
                        IconButton(
                          icon: const Icon(Icons.camera_alt_outlined, color: Color(0xFF2C64C5)),
                          tooltip: 'Scan Book Barcode',
                          onPressed: _scanBarcode,
                        ),
                        const SizedBox(width: 4),
                        ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF2C64C5),
                            foregroundColor: Colors.white,
                            elevation: 0,
                            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(24),
                            ),
                          ),
                          onPressed: () => _performPublicSearch(_searchController.text),
                          child: const Text('Search', style: TextStyle(fontWeight: FontWeight.bold)),
                        ),
                      ],
                    ),
                  ),

                  // Search Results Container
                  if (_isSearching || _searchResults.isNotEmpty || _searchError.isNotEmpty)
                    Container(
                      margin: const EdgeInsets.only(top: 16),
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withOpacity(0.15),
                            blurRadius: 10,
                            offset: const Offset(0, 4),
                          )
                        ],
                      ),
                      constraints: const BoxConstraints(maxHeight: 320),
                      width: double.infinity,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Search Results',
                                style: TextStyle(fontWeight: FontWeight.bold, color: Colors.grey.shade800),
                              ),
                              IconButton(
                                icon: const Icon(Icons.close, size: 18),
                                onPressed: () {
                                  setState(() {
                                    _searchResults = [];
                                    _searchError = '';
                                  });
                                },
                              )
                            ],
                          ),
                          const Divider(),
                          Expanded(
                            child: _isSearching
                                ? const Center(child: CircularProgressIndicator())
                                : _searchError.isNotEmpty
                                    ? Center(child: Text(_searchError, style: const TextStyle(color: Colors.red)))
                                    : _searchResults.isEmpty
                                        ? const Center(child: Text('No books found.', style: TextStyle(color: Colors.grey)))
                                        : ListView.separated(
                                            itemCount: _searchResults.length,
                                            separatorBuilder: (_, __) => const Divider(),
                                            itemBuilder: (context, index) {
                                              final item = _searchResults[index];
                                              final String status = item['status'] ?? 'Available';
                                              final bool isAvailable = status.toLowerCase() == 'available';
                                              final txn = item['transaction'];

                                              return Padding(
                                                padding: const EdgeInsets.symmetric(vertical: 4.0),
                                                child: Column(
                                                  crossAxisAlignment: CrossAxisAlignment.start,
                                                  children: [
                                                    Row(
                                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                                      children: [
                                                        Expanded(
                                                          child: RichText(
                                                            text: TextSpan(
                                                              style: const TextStyle(color: Colors.black),
                                                              children: [
                                                                TextSpan(
                                                                  text: item['title'] ?? '',
                                                                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                                                                ),
                                                                TextSpan(
                                                                  text: ' (${item['book_id']})',
                                                                  style: TextStyle(color: Colors.grey.shade600, fontSize: 12),
                                                                ),
                                                              ],
                                                            ),
                                                          ),
                                                        ),
                                                        Container(
                                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                                          decoration: BoxDecoration(
                                                            color: isAvailable
                                                                ? Colors.green.withOpacity(0.1)
                                                                : Colors.red.withOpacity(0.1),
                                                            borderRadius: BorderRadius.circular(6),
                                                          ),
                                                          child: Text(
                                                            status,
                                                            style: TextStyle(
                                                              color: isAvailable ? Colors.green : Colors.red,
                                                              fontSize: 11,
                                                              fontWeight: FontWeight.bold,
                                                            ),
                                                          ),
                                                        )
                                                      ],
                                                    ),
                                                    Text(
                                                      item['author'] ?? 'Unknown Author',
                                                      style: TextStyle(color: Colors.grey.shade600, fontSize: 12),
                                                    ),
                                                    if (txn != null && status.toLowerCase() == 'issued')
                                                      Container(
                                                        margin: const EdgeInsets.only(top: 6),
                                                        padding: const EdgeInsets.only(left: 8),
                                                        decoration: BoxDecoration(
                                                          border: Border(left: BorderSide(color: Colors.grey.shade300, width: 2)),
                                                        ),
                                                        child: Column(
                                                          crossAxisAlignment: CrossAxisAlignment.start,
                                                          children: [
                                                            Text(
                                                              'Borrowed By: ${txn['member_name'] ?? 'N/A'}',
                                                              style: TextStyle(color: Colors.grey.shade700, fontSize: 11, fontWeight: FontWeight.bold),
                                                            ),
                                                            Text(
                                                              'Due Date: ${txn['due_date'] ?? 'N/A'}',
                                                              style: TextStyle(color: Colors.grey.shade700, fontSize: 11),
                                                            ),
                                                          ],
                                                        ),
                                                      )
                                                  ],
                                                ),
                                              );
                                            },
                                          ),
                          ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }

  // Stats Ribbon
  Widget _buildStatsRibbon(BuildContext context) {
    final totalBooks = _stats['total_books'] ?? 0;
    final totalMembers = _stats['total_members'] ?? 0;
    final avgRating = _stats['average_rating'] != null ? double.tryParse(_stats['average_rating'].toString()) ?? 4.8 : 4.8;
    final isMobile = MediaQuery.of(context).size.width < 750;

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.symmetric(horizontal: 24),
      padding: const EdgeInsets.symmetric(vertical: 24, horizontal: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(color: Colors.black.withOpacity(0.04), blurRadius: 10, offset: const Offset(0, 4)),
        ],
        border: Border.all(color: Colors.grey.shade200),
      ),
      child: Wrap(
        alignment: WrapAlignment.spaceEvenly,
        crossAxisAlignment: WrapCrossAlignment.center,
        spacing: 24,
        runSpacing: 24,
        children: [
          _buildStatGridItem(context, Icons.library_books_rounded, totalBooks > 0 ? '$totalBooks' : '15,000+', 'Total Books'),
          _buildStatDivider(isMobile),
          _buildStatGridItem(context, Icons.people_alt_rounded, totalMembers > 0 ? '$totalMembers' : '2,500+', 'Total Members'),
          _buildStatDivider(isMobile),
          _buildStatGridItem(context, Icons.category_rounded, _totalCategoriesCount > 0 ? '$_totalCategoriesCount' : '24', 'Categories'),
          _buildStatDivider(isMobile),
          _buildStatGridItem(context, Icons.star_rate_rounded, '${avgRating.toStringAsFixed(1)}/5', 'Reviews & Rating'),
        ],
      ),
    );
  }

  Widget _buildStatDivider(bool isMobile) {
    if (isMobile) return const SizedBox.shrink();
    return Container(width: 1, height: 40, color: Colors.grey.shade300);
  }

  Widget _buildStatGridItem(BuildContext context, IconData icon, String value, String label) {
    final theme = Theme.of(context);
    return Container(
      constraints: const BoxConstraints(minWidth: 140),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 48,
            height: 48,
            decoration: const BoxDecoration(
              color: Color(0xFFD2DAE8),
              shape: BoxShape.circle,
            ),
            child: Icon(icon, color: const Color(0xFF2C64C5), size: 24),
          ),
          const SizedBox(height: 12),
          Text(
            value,
            style: theme.textTheme.headlineSmall?.copyWith(
              fontWeight: FontWeight.w900,
              color: const Color(0xFF131A59),
            ),
          ),
          const SizedBox(height: 4),
          Text(
            label.toUpperCase(),
            style: const TextStyle(
              color: Colors.grey,
              fontWeight: FontWeight.bold,
              fontSize: 10,
              letterSpacing: 0.5,
            ),
          ),
        ],
      ),
    );
  }

  // Main layout grid: New arrivals and Sidebar hours
  Widget _buildMainGrid(BuildContext context, bool isDesktop) {
    final newArrivalsWidget = _buildNewArrivalsSection(context);
    final hoursWidget = _buildHoursWidget(context);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 24.0),
      child: Center(
        child: Container(
          constraints: const BoxConstraints(maxWidth: 1200),
          child: isDesktop
              ? Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(flex: 7, child: newArrivalsWidget),
                    const SizedBox(width: 40),
                    Expanded(flex: 3, child: hoursWidget),
                  ],
                )
              : Column(
                  children: [
                    newArrivalsWidget,
                    const SizedBox(height: 40),
                    hoursWidget,
                  ],
                ),
        ),
      ),
    );
  }

  // New Arrivals horizontal sliding carousel
  Widget _buildNewArrivalsSection(BuildContext context) {
    final theme = Theme.of(context);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Section Header
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                const Icon(Icons.star, color: Colors.amber, size: 24),
                const SizedBox(width: 8),
                Text(
                  'New Arrivals',
                  style: theme.textTheme.titleLarge?.copyWith(fontWeight: FontWeight.bold),
                ),
              ],
            ),
            Row(
              children: [
                IconButton(
                  onPressed: _slidePrev,
                  icon: const Icon(Icons.chevron_left_rounded, size: 28),
                ),
                IconButton(
                  onPressed: _slideNext,
                  icon: const Icon(Icons.chevron_right_rounded, size: 28),
                ),
                const SizedBox(width: 8),
                TextButton(
                  onPressed: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const GuestCatalogScreen()),
                    );
                  },
                  child: const Text('View All'),
                )
              ],
            )
          ],
        ),
        const Divider(height: 24),
        
        // Horizontal Slider list
        SizedBox(
          height: 260,
          child: _isLoadingNewArrivals
              ? const Center(child: CircularProgressIndicator())
              : _newArrivals.isEmpty
                  ? const Center(child: Text('No books available.'))
                  : ListView.builder(
                      controller: _carouselController,
                      scrollDirection: Axis.horizontal,
                      itemCount: _newArrivals.length,
                      itemBuilder: (context, index) {
                        final book = _newArrivals[index];
                        final coverUrl = book.coverImage.isNotEmpty
                            ? (book.coverImage.startsWith('http')
                                ? book.coverImage
                                : '${Constants.imageBaseUrl}${book.coverImage}')
                            : null;

                        return Container(
                          width: 160,
                          margin: const EdgeInsets.only(right: 16.0),
                          child: InkWell(
                            borderRadius: BorderRadius.circular(12),
                            onTap: () => _showBookDetails(book),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                // Book Cover Card
                                Container(
                                  height: 200,
                                  decoration: BoxDecoration(
                                    borderRadius: BorderRadius.circular(12),
                                    boxShadow: [
                                      BoxShadow(
                                        color: Colors.black.withOpacity(0.08),
                                        blurRadius: 8,
                                        offset: const Offset(0, 4),
                                      ),
                                    ],
                                  ),
                                  child: ClipRRect(
                                    borderRadius: BorderRadius.circular(12),
                                    child: coverUrl != null
                                        ? Image.network(
                                            coverUrl,
                                            fit: BoxFit.cover,
                                            width: double.infinity,
                                            errorBuilder: (_, __, ___) => Container(
                                              color: Colors.grey.shade100,
                                              child: const Center(
                                                child: Icon(Icons.book_rounded, size: 38, color: Colors.grey),
                                              ),
                                            ),
                                          )
                                        : Container(
                                            color: Colors.grey.shade100,
                                            child: const Center(
                                              child: Icon(Icons.book_rounded, size: 38, color: Colors.grey),
                                            ),
                                          ),
                                  ),
                                ),
                                const SizedBox(height: 8),
                                // Title
                                Text(
                                  book.title,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                                ),
                                // Author
                                Text(
                                  book.author.isNotEmpty ? book.author : 'Unknown Author',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(color: Colors.grey.shade600, fontSize: 11),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
        ),
      ],
    );
  }

  // Sidebar widget for operating hours
  Widget _buildHoursWidget(BuildContext context) {
    final primaryHours = _settings['lib_hours_primary']?.toString() ?? "08:00 AM - 10:00 PM";
    final note = _settings['lib_hours_note']?.toString() ?? "Main Building";
    final refHours = _settings['lib_hours_ref']?.toString() ?? "09:00 AM - 05:00 PM";
    final studyHours = _settings['lib_hours_study']?.toString() ?? "All Day";
    final itHours = _settings['lib_hours_it']?.toString() ?? "All Day";

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
        border: Border.all(color: Colors.grey.shade200),
      ),
      clipBehavior: Clip.hardEdge,
      child: Column(
        children: [
          // Header
          Container(
            color: const Color(0xFF0B1C47),
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: const [
                    Icon(Icons.access_time_rounded, color: Colors.white, size: 20),
                    SizedBox(width: 8),
                    Text(
                      'Today\'s Hours',
                      style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 15),
                    ),
                  ],
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: Colors.green,
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: const Text(
                    'OPEN',
                    style: TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold),
                  ),
                ),
              ],
            ),
          ),
          
          // Body
          Padding(
            padding: const EdgeInsets.all(20.0),
            child: Column(
              children: [
                Text(
                  primaryHours,
                  style: const TextStyle(fontWeight: FontWeight.w300, fontSize: 26, color: Colors.black),
                ),
                Text(
                  note,
                  style: TextStyle(color: Colors.grey.shade500, fontSize: 12, fontWeight: FontWeight.w500),
                ),
                const SizedBox(height: 20),
                const Divider(),
                const SizedBox(height: 12),
                _buildHoursRow('Library Time', refHours),
                _buildHoursRow('Reading Room', studyHours),
                _buildHoursRow('IT Lab', itHours),
                const SizedBox(height: 24),
                
                TextButton(
                  onPressed: _showWeeklyScheduleModal,
                  child: const Text(
                    'View full weekly schedule',
                    style: TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF2C64C5)),
                  ),
                )
              ],
            ),
          )
        ],
      ),
    );
  }

  Widget _buildHoursRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: TextStyle(color: Colors.grey.shade700, fontSize: 13)),
          Text(value, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
        ],
      ),
    );
  }

  // Footer Contact & Location / Social links
  Widget _buildFooter(BuildContext context) {
    final address = _settings['contact_address']?.toString() ??
        "123 University Avenue,\nAcademic Block A,\nCityville, State 12345";
    final phone = _settings['contact_phone']?.toString() ?? "(555) 123-4567";
    final email = _settings['contact_email']?.toString() ?? "library@college.edu";

    return Container(
      width: double.infinity,
      color: const Color(0xFF0F172A), // Dark slate
      padding: const EdgeInsets.symmetric(vertical: 60.0, horizontal: 24.0),
      child: Center(
        child: Container(
          constraints: const BoxConstraints(maxWidth: 1200),
          child: Column(
            children: [
              // Contact details key
              Container(
                key: _hoursKey,
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: const [
                    Text(
                      'CONTACT & LOCATION',
                      style: TextStyle(color: Colors.grey, fontWeight: FontWeight.bold, fontSize: 11, letterSpacing: 1.5),
                    )
                  ],
                ),
              ),
              const SizedBox(height: 24),
              
              Wrap(
                spacing: 40,
                runSpacing: 30,
                alignment: WrapAlignment.center,
                children: [
                  _buildFooterContactItem(Icons.pin_drop_rounded, 'Address', address),
                  _buildFooterContactItem(Icons.phone_rounded, 'Phone', phone),
                  _buildFooterContactItem(Icons.email_rounded, 'Email', email),
                ],
              ),
              const SizedBox(height: 48),
              
              const Divider(color: Colors.white12),
              const SizedBox(height: 36),
              
              // About Us section key
              Container(
                key: _aboutKey,
                child: Column(
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(6),
                          child: Image.asset(
                            'assets/images/logo.png',
                            width: 24,
                            height: 24,
                            fit: BoxFit.cover,
                          ),
                        ),
                        const SizedBox(width: 8),
                        const Text(
                          'IHSA LIBRARY',
                          style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 16),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Empowering the academic community with access to world-class resources,\ninspiring spaces, and expert guidance.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.grey, fontSize: 12, height: 1.6),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 40),
              
              Text(
                '© ${DateTime.now().year} IHSA Library. All Rights Reserved.',
                style: const TextStyle(fontSize: 11, color: Colors.white30),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildFooterContactItem(IconData icon, String label, String value) {
    return Container(
      width: 280,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white.withOpacity(0.02),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.white.withOpacity(0.05)),
      ),
      child: Column(
        children: [
          Icon(icon, color: const Color(0xFF2C64C5), size: 24),
          const SizedBox(height: 8),
          Text(
            label.toUpperCase(),
            style: const TextStyle(color: Colors.white60, fontSize: 10, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 8),
          Text(
            value,
            textAlign: TextAlign.center,
            style: const TextStyle(color: Colors.white, fontSize: 13, height: 1.4),
          ),
        ],
      ),
    );
  }
}
