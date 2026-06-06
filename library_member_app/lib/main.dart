import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'screens/main_shell.dart';
import 'screens/landing_screen.dart';
import 'screens/admin_shell.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final prefs = await SharedPreferences.getInstance();
  final isLoggedIn = prefs.getString('member_internal_id') != null;
  final isAdmin = prefs.getBool('is_admin') == true;

  runApp(LibraryMemberApp(isLoggedIn: isLoggedIn, isAdmin: isAdmin));
}

class LibraryMemberApp extends StatelessWidget {
  final bool isLoggedIn;
  final bool isAdmin;

  const LibraryMemberApp({
    super.key,
    required this.isLoggedIn,
    required this.isAdmin,
  });

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'IHSA Library App',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF2563EB),
          brightness: Brightness.light,
        ),
        textTheme: GoogleFonts.interTextTheme(Theme.of(context).textTheme),
        scaffoldBackgroundColor: const Color(0xFFF8FAFC),
      ),
      darkTheme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF3B82F6),
          brightness: Brightness.dark,
        ),
        textTheme: GoogleFonts.interTextTheme(ThemeData.dark().textTheme),
        scaffoldBackgroundColor: const Color(0xFF0F172A),
      ),
      themeMode: ThemeMode.system,
      home: isAdmin
          ? const AdminShell()
          : (isLoggedIn ? const MainShell() : const LandingScreen()),
    );
  }
}
