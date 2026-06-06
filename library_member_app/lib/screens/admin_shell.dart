import 'package:flutter/material.dart';
import '../services/api_service.dart';
import 'landing_screen.dart';
import 'admin_dashboard_screen.dart';
import 'admin_books_screen.dart';
import 'admin_members_screen.dart';
import 'admin_circulation_screen.dart';
import 'admin_more_screen.dart';
import 'admin_member_status_screen.dart';
import 'admin_transactions_screen.dart';
import 'admin_reviews_screen.dart';
import 'admin_settings_screen.dart';
import 'admin_change_password_screen.dart';

class AdminShell extends StatefulWidget {
  const AdminShell({super.key});

  @override
  State<AdminShell> createState() => _AdminShellState();
}

class _AdminShellState extends State<AdminShell> {
  final _apiService = ApiService();
  int _currentIndex = 0;

  // The screens for wide layout (Desktop/Web)
  final List<Widget> _desktopScreens = [
    const AdminDashboardScreen(),
    const AdminBooksScreen(),
    const AdminMembersScreen(),
    const AdminCirculationScreen(),
    const AdminMemberStatusScreen(),
    const AdminTransactionsScreen(),
    const AdminReviewsScreen(),
    const AdminSettingsScreen(),
    const AdminChangePasswordScreen(),
  ];

  // The screens for narrow layout (Mobile/Tablet)
  final List<Widget> _mobileScreens = [
    const AdminDashboardScreen(),
    const AdminBooksScreen(),
    const AdminMembersScreen(),
    const AdminCirculationScreen(),
    const AdminMoreScreen(),
  ];

  Future<void> _handleLogout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: const Text('Log Out'),
          content: const Text('Are you sure you want to log out of the admin panel?'),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Log Out'),
            ),
          ],
        );
      },
    );

    if (confirm == true) {
      await _apiService.logout();
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const LandingScreen()),
        (route) => false,
      );
    }
  }

  Widget _buildSidebarItem({
    required int index,
    required IconData icon,
    required String label,
  }) {
    final isSelected = _currentIndex == index;
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 12.0, vertical: 4.0),
      child: ListTile(
        selected: isSelected,
        selectedTileColor: Colors.blue.withOpacity(0.1),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        leading: Icon(
          icon,
          color: isSelected ? Colors.blue : Colors.grey[700],
        ),
        title: Text(
          label,
          style: TextStyle(
            color: isSelected ? Colors.blue : Colors.grey[850],
            fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
          ),
        ),
        onTap: () {
          setState(() {
            _currentIndex = index;
          });
        },
      ),
    );
  }

  Widget _buildDesktopLayout() {
    // If the index is out of bounds for the desktop list (e.g. index 9, though not possible here), reset to 0
    if (_currentIndex >= _desktopScreens.length) {
      _currentIndex = 0;
    }

    return Scaffold(
      body: Row(
        children: [
          // Sidebar
          Container(
            width: 260,
            decoration: BoxDecoration(
              color: Colors.white,
              border: Border(right: BorderSide(color: Colors.grey[200]!)),
            ),
            child: Column(
              children: [
                const SizedBox(height: 24),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(6),
                      child: Image.asset(
                        'assets/images/logo.png',
                        width: 28,
                        height: 28,
                        fit: BoxFit.cover,
                      ),
                    ),
                    const SizedBox(width: 8),
                    const Text(
                      'IHSA ADMIN',
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        letterSpacing: 1.2,
                        color: Colors.blue,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 24),
                const Divider(height: 1),
                const SizedBox(height: 16),
                Expanded(
                  child: SingleChildScrollView(
                    child: Column(
                      children: [
                        _buildSidebarItem(index: 0, icon: Icons.dashboard_rounded, label: 'Dashboard'),
                        _buildSidebarItem(index: 1, icon: Icons.menu_book_rounded, label: 'Books & Barcodes'),
                        _buildSidebarItem(index: 2, icon: Icons.people_alt_rounded, label: 'Members & IDs'),
                        _buildSidebarItem(index: 3, icon: Icons.swap_horiz_rounded, label: 'Circulation Control'),
                        _buildSidebarItem(index: 4, icon: Icons.admin_panel_settings_rounded, label: 'Member Status'),
                        _buildSidebarItem(index: 5, icon: Icons.history_edu_rounded, label: 'Transactions Ledger'),
                        _buildSidebarItem(index: 6, icon: Icons.rate_review_rounded, label: 'Reviews Feed'),
                        _buildSidebarItem(index: 7, icon: Icons.settings_applications_rounded, label: 'Page Settings'),
                        _buildSidebarItem(index: 8, icon: Icons.key_rounded, label: 'Change Password'),
                      ],
                    ),
                  ),
                ),
                const Divider(height: 1),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 12.0, vertical: 16.0),
                  child: ListTile(
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    leading: const Icon(Icons.logout_rounded, color: Colors.red),
                    title: const Text('Log Out', style: TextStyle(color: Colors.red, fontWeight: FontWeight.w600)),
                    onTap: _handleLogout,
                  ),
                ),
              ],
            ),
          ),
          // Main content
          Expanded(
            child: IndexedStack(
              index: _currentIndex,
              children: _desktopScreens,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMobileLayout() {
    // If current index is out of bounds for mobile screens (e.g. index 5-8 when switching from desktop), cap it to More (index 4)
    if (_currentIndex >= _mobileScreens.length) {
      _currentIndex = 4;
    }

    return Scaffold(
      body: IndexedStack(
        index: _currentIndex,
        children: _mobileScreens,
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _currentIndex,
        onDestinationSelected: (index) => setState(() => _currentIndex = index),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.dashboard_rounded),
            selectedIcon: Icon(Icons.dashboard_rounded, color: Colors.blue),
            label: 'Dashboard',
          ),
          NavigationDestination(
            icon: Icon(Icons.menu_book_rounded),
            selectedIcon: Icon(Icons.menu_book_rounded, color: Colors.blue),
            label: 'Books',
          ),
          NavigationDestination(
            icon: Icon(Icons.people_alt_rounded),
            selectedIcon: Icon(Icons.people_alt_rounded, color: Colors.blue),
            label: 'Members',
          ),
          NavigationDestination(
            icon: Icon(Icons.swap_horiz_rounded),
            selectedIcon: Icon(Icons.swap_horiz_rounded, color: Colors.blue),
            label: 'Circulation',
          ),
          NavigationDestination(
            icon: Icon(Icons.more_horiz_rounded),
            selectedIcon: Icon(Icons.more_horiz_rounded, color: Colors.blue),
            label: 'More',
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.of(context).size.width;
    if (width >= 800) {
      return _buildDesktopLayout();
    } else {
      return _buildMobileLayout();
    }
  }
}
