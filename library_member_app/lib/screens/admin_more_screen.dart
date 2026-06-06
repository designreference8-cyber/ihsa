import 'package:flutter/material.dart';
import '../services/api_service.dart';
import 'landing_screen.dart';
import 'admin_transactions_screen.dart';
import 'admin_reviews_screen.dart';
import 'admin_settings_screen.dart';
import 'admin_member_status_screen.dart';
import 'admin_change_password_screen.dart';

class AdminMoreScreen extends StatefulWidget {
  const AdminMoreScreen({super.key});

  @override
  State<AdminMoreScreen> createState() => _AdminMoreScreenState();
}

class _AdminMoreScreenState extends State<AdminMoreScreen> {
  final _apiService = ApiService();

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

  Widget _buildMenuCard({
    required IconData icon,
    required Color color,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
  }) {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(20.0),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: color.withOpacity(0.1),
                  shape: BoxShape.circle,
                ),
                child: Icon(icon, color: color, size: 28),
              ),
              const SizedBox(height: 12),
              Text(
                title,
                textAlign: TextAlign.center,
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
              ),
              const SizedBox(height: 4),
              Text(
                subtitle,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(color: Colors.grey, fontSize: 11),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.of(context).size.width;
    final crossAxisCount = width > 600 ? 3 : 2;

    return Scaffold(
      appBar: AppBar(
        title: const Text('More Administration Options', style: TextStyle(fontWeight: FontWeight.bold)),
      ),
      body: Scrollbar(
        child: GridView.count(
          crossAxisCount: crossAxisCount,
          padding: const EdgeInsets.all(20.0),
          crossAxisSpacing: 16,
          mainAxisSpacing: 16,
          childAspectRatio: 1.1,
          children: [
            _buildMenuCard(
              icon: Icons.admin_panel_settings_rounded,
              color: Colors.indigo,
              title: 'Member Status',
              subtitle: 'Check history & outstanding overdues',
              onTap: () => Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const AdminMemberStatusScreen(isStandalone: true)),
              ),
            ),
            _buildMenuCard(
              icon: Icons.history_edu_rounded,
              color: Colors.teal,
              title: 'Transactions',
              subtitle: 'All borrow & return history ledgers',
              onTap: () => Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const AdminTransactionsScreen(isStandalone: true)),
              ),
            ),
            _buildMenuCard(
              icon: Icons.rate_review_rounded,
              color: Colors.amber[800]!,
              title: 'Reviews',
              subtitle: 'Manage reader feedback and ratings',
              onTap: () => Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const AdminReviewsScreen(isStandalone: true)),
              ),
            ),
            _buildMenuCard(
              icon: Icons.settings_applications_rounded,
              color: Colors.blue,
              title: 'Page Settings',
              subtitle: 'Customize hours, books, and templates',
              onTap: () => Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const AdminSettingsScreen(isStandalone: true)),
              ),
            ),
            _buildMenuCard(
              icon: Icons.key_rounded,
              color: Colors.purple,
              title: 'Change Password',
              subtitle: 'Update admin account credentials',
              onTap: () => Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const AdminChangePasswordScreen(isStandalone: true)),
              ),
            ),
            _buildMenuCard(
              icon: Icons.logout_rounded,
              color: Colors.red,
              title: 'Log Out',
              subtitle: 'Safely sign out of admin controls',
              onTap: _handleLogout,
            ),
          ],
        ),
      ),
    );
  }
}
