import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:barcode_widget/barcode_widget.dart';
import '../utils/constants.dart';
import '../services/api_service.dart';
import 'login_screen.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  final _apiService = ApiService();
  String _memberName = '';
  String _memberId = '';
  String _memberPhoto = '';
  String _memberBatch = '';

  @override
  void initState() {
    super.initState();
    _loadProfile();
  }

  Future<void> _loadProfile() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() {
      _memberName = prefs.getString('member_name') ?? '';
      _memberId = prefs.getString('member_id') ?? '';
      _memberPhoto = prefs.getString('member_photo') ?? '';
      _memberBatch = prefs.getString('member_batch') ?? '';
    });
    await _syncProfile();
  }

  Future<void> _syncProfile() async {
    if (_memberId.isEmpty || _memberId == 'ID123') return;
    final member = await _apiService.getMemberDetails(_memberId);
    if (member != null && mounted) {
      setState(() {
        _memberName = member.name;
        _memberPhoto = member.photo;
        _memberBatch = member.batch;
      });
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('member_name', member.name);
      await prefs.setString('member_photo', member.photo);
      await prefs.setString('member_batch', member.batch);
    }
  }

  Widget _buildPhoto(double width, double height) {
    if (_memberPhoto.isNotEmpty && 
        !_memberPhoto.startsWith('assets/') &&
        !_memberPhoto.contains('default.png')) {
      final imageUrl = _memberPhoto.startsWith('http')
          ? _memberPhoto
          : '${Constants.imageBaseUrl}$_memberPhoto';
      return Image.network(
        imageUrl,
        fit: BoxFit.cover,
        errorBuilder: (context, error, stackTrace) => _buildPlaceholderPhoto(width, height),
      );
    }
    return _buildPlaceholderPhoto(width, height);
  }

  Widget _buildPlaceholderPhoto(double width, double height) {
    return Container(
      color: Colors.grey.shade100,
      child: Icon(
        Icons.person,
        size: height * 0.45,
        color: Colors.grey.shade400,
      ),
    );
  }

  void _handleLogout() async {
    await _apiService.logout();
    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => const LoginScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return SafeArea(
      child: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              // Virtual ID Card matching website design (85mm x 54mm landscape aspect ratio)
              Container(
                width: double.infinity,
                constraints: const BoxConstraints(maxWidth: 400),
                child: LayoutBuilder(
                  builder: (context, constraints) {
                    final cardWidth = constraints.maxWidth;
                    // Keep exact aspect ratio of 85:54
                    final cardHeight = cardWidth * 54 / 85;

                    final double mmToPx = cardWidth / 85.0;
                    final double fontScale = mmToPx / 3.7795;

                    return Container(
                      width: cardWidth,
                      height: cardHeight,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: Colors.grey.shade300, width: 1.5),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withOpacity(0.08),
                            blurRadius: 10,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      clipBehavior: Clip.antiAlias,
                      child: Stack(
                        children: [
                          // Photo (Left: 5mm, Top: 15mm, Width: 20mm, Height: 25mm)
                          Positioned(
                            left: 5 * mmToPx,
                            top: 15 * mmToPx,
                            width: 20 * mmToPx,
                            height: 25 * mmToPx,
                            child: Container(
                              decoration: BoxDecoration(
                                borderRadius: BorderRadius.circular(4),
                                border: Border.all(
                                  color: theme.colorScheme.primary,
                                  width: 1.5,
                                ),
                              ),
                              clipBehavior: Clip.antiAlias,
                              child: _buildPhoto(20 * mmToPx, 25 * mmToPx),
                            ),
                          ),
                          
                          // Header (Left: 30mm, Top: 5mm, Width: 50mm, size: 14px)
                          Positioned(
                            left: 30 * mmToPx,
                            top: 5 * mmToPx,
                            width: 50 * mmToPx,
                            child: Text(
                              'IHSA LIBRARY',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontFamily: 'Inter',
                                fontSize: 14 * fontScale,
                                fontWeight: FontWeight.bold,
                                color: theme.colorScheme.primary,
                                letterSpacing: 0.5,
                              ),
                            ),
                          ),

                          // Name (Left: 30mm, Top: 15mm, Width: 50mm, size: 12px)
                          Positioned(
                            left: 30 * mmToPx,
                            top: 15 * mmToPx,
                            width: 50 * mmToPx,
                            child: RichText(
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              text: TextSpan(
                                style: TextStyle(
                                  fontFamily: 'Inter',
                                  fontSize: 12 * fontScale,
                                  color: Colors.black,
                                ),
                                children: [
                                  const TextSpan(
                                    text: 'Name: ',
                                    style: TextStyle(fontWeight: FontWeight.bold),
                                  ),
                                  TextSpan(text: _memberName),
                                ],
                              ),
                            ),
                          ),

                          // ID (Left: 30mm, Top: 22mm, Width: 50mm, size: 12px)
                          Positioned(
                            left: 30 * mmToPx,
                            top: 22 * mmToPx,
                            width: 50 * mmToPx,
                            child: RichText(
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              text: TextSpan(
                                style: TextStyle(
                                  fontFamily: 'Inter',
                                  fontSize: 12 * fontScale,
                                  color: Colors.black,
                                ),
                                children: [
                                  const TextSpan(
                                    text: 'ID: ',
                                    style: TextStyle(fontWeight: FontWeight.bold),
                                  ),
                                  TextSpan(text: _memberId),
                                ],
                              ),
                            ),
                          ),

                          // Batch (Left: 30mm, Top: 28mm, Width: 50mm, size: 12px)
                          Positioned(
                            left: 30 * mmToPx,
                            top: 28 * mmToPx,
                            width: 50 * mmToPx,
                            child: RichText(
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              text: TextSpan(
                                style: TextStyle(
                                  fontFamily: 'Inter',
                                  fontSize: 12 * fontScale,
                                  color: Colors.black,
                                ),
                                children: [
                                  const TextSpan(
                                    text: 'Batch: ',
                                    style: TextStyle(fontWeight: FontWeight.bold),
                                  ),
                                  TextSpan(text: _memberBatch.isEmpty ? 'N/A' : _memberBatch),
                                ],
                              ),
                            ),
                          ),

                          // Barcode (Left: 38mm, Top: 36mm, Width: 42mm to leave 5mm right margin, Height: 13mm)
                          if (_memberId.isNotEmpty && _memberId != 'ID123')
                            Positioned(
                              left: 38 * mmToPx,
                              top: 36 * mmToPx,
                              width: 42 * mmToPx,
                              height: 13 * mmToPx,
                              child: BarcodeWidget(
                                barcode: Barcode.code128(),
                                data: _memberId,
                                drawText: true,
                                style: TextStyle(
                                  fontSize: 8 * fontScale,
                                  color: Colors.black,
                                  fontFamily: 'Inter',
                                ),
                                color: Colors.black,
                              ),
                            ),
                        ],
                      ),
                    );
                  },
                ),
              ),
              
              const SizedBox(height: 48),
              
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  onPressed: _handleLogout,
                  icon: const Icon(Icons.logout),
                  label: const Text('Logout'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: theme.colorScheme.errorContainer,
                    foregroundColor: theme.colorScheme.onErrorContainer,
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
