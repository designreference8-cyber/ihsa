import 'dart:typed_data';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../utils/file_helper.dart';
import '../utils/constants.dart';
import '../models/book.dart';

class AdminSettingsScreen extends StatefulWidget {
  final bool isStandalone;
  const AdminSettingsScreen({super.key, this.isStandalone = false});

  @override
  State<AdminSettingsScreen> createState() => _AdminSettingsScreenState();
}

class _AdminSettingsScreenState extends State<AdminSettingsScreen> with SingleTickerProviderStateMixin {
  final _formKey = GlobalKey<FormState>();
  final _apiService = ApiService();

  late TabController _tabController;
  bool _isLoading = true;
  bool _isSaving = false;

  // Settings Controllers
  final _heroTitleController = TextEditingController();
  final _heroSubtitleController = TextEditingController();

  final _hoursPrimaryController = TextEditingController();
  final _hoursNoteController = TextEditingController();
  final _hoursRefController = TextEditingController();
  final _hoursStudyController = TextEditingController();
  final _hoursItController = TextEditingController();
  final _hoursWeeklyController = TextEditingController();

  final _contactAddressController = TextEditingController();
  final _contactPhoneController = TextEditingController();
  final _contactEmailController = TextEditingController();

  final _socialFbController = TextEditingController();
  final _socialTwController = TextEditingController();
  final _socialIgController = TextEditingController();
  final _socialYtController = TextEditingController();

  // Logo & backgrounds upload
  PickedFile? _pickedLogo;
  final Map<int, PickedFile> _pickedBgs = {};
  Map<String, dynamic> _settings = {};

  // Book Selection Auto-complete
  List<Book> _allBooks = [];
  Map<String, Book> _allBooksMap = {};
  List<String> _featuredBookIds = [];
  final _bookSearchController = TextEditingController();
  List<Book> _bookSearchResults = [];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 5, vsync: this);
    _loadSettingsAndBooks();
  }

  @override
  void dispose() {
    _tabController.dispose();
    _heroTitleController.dispose();
    _heroSubtitleController.dispose();
    _hoursPrimaryController.dispose();
    _hoursNoteController.dispose();
    _hoursRefController.dispose();
    _hoursStudyController.dispose();
    _hoursItController.dispose();
    _hoursWeeklyController.dispose();
    _contactAddressController.dispose();
    _contactPhoneController.dispose();
    _contactEmailController.dispose();
    _socialFbController.dispose();
    _socialTwController.dispose();
    _socialIgController.dispose();
    _socialYtController.dispose();
    _bookSearchController.dispose();
    super.dispose();
  }

  Future<void> _loadSettingsAndBooks() async {
    setState(() => _isLoading = true);
    try {
      final settings = await _apiService.getSettings();
      final books = await _apiService.searchBooks('');

      if (mounted) {
        setState(() {
          _allBooks = books;
          _allBooksMap = {for (var b in books) b.bookId: b};

          if (settings != null) {
            _settings = settings;

            _heroTitleController.text = settings['hero_title'] ?? '';
            _heroSubtitleController.text = settings['hero_subtitle'] ?? '';

            _hoursPrimaryController.text = settings['lib_hours_primary'] ?? '';
            _hoursNoteController.text = settings['lib_hours_note'] ?? '';
            _hoursRefController.text = settings['lib_hours_ref'] ?? '';
            _hoursStudyController.text = settings['lib_hours_study'] ?? '';
            _hoursItController.text = settings['lib_hours_it'] ?? '';
            _hoursWeeklyController.text = settings['lib_hours_weekly'] ?? '';

            _contactAddressController.text = settings['contact_address'] ?? '';
            _contactPhoneController.text = settings['contact_phone'] ?? '';
            _contactEmailController.text = settings['contact_email'] ?? '';

            _socialFbController.text = settings['social_fb'] ?? '';
            _socialTwController.text = settings['social_tw'] ?? '';
            _socialIgController.text = settings['social_ig'] ?? '';
            _socialYtController.text = settings['social_yt'] ?? '';

            final featuredStr = settings['featured_books'] ?? '';
            _featuredBookIds = featuredStr
                .split(',')
                .map((e) => e.trim())
                .where((e) => e.isNotEmpty)
                .toList();
          }
          _isLoading = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  void _searchBooks(String query) {
    if (query.trim().isEmpty) {
      setState(() => _bookSearchResults = []);
      return;
    }
    final lower = query.toLowerCase();
    setState(() {
      _bookSearchResults = _allBooks.where((b) {
        return b.title.toLowerCase().contains(lower) ||
            b.bookId.toLowerCase().contains(lower) ||
            b.author.toLowerCase().contains(lower);
      }).take(5).toList();
    });
  }

  Future<void> _pickLogo() async {
    final file = await FilePickerHelper.pickFile();
    if (file != null) {
      setState(() {
        _pickedLogo = file;
      });
    }
  }

  Future<void> _pickBg(int slot) async {
    final file = await FilePickerHelper.pickFile();
    if (file != null) {
      setState(() {
        _pickedBgs[slot] = file;
      });
    }
  }

  Future<void> _saveSettings() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSaving = true);

    final fields = {
      'hero_title': _heroTitleController.text,
      'hero_subtitle': _heroSubtitleController.text,
      'lib_hours_primary': _hoursPrimaryController.text,
      'lib_hours_note': _hoursNoteController.text,
      'lib_hours_ref': _hoursRefController.text,
      'lib_hours_study': _hoursStudyController.text,
      'lib_hours_it': _hoursItController.text,
      'lib_hours_weekly': _hoursWeeklyController.text,
      'contact_address': _contactAddressController.text,
      'contact_phone': _contactPhoneController.text,
      'contact_email': _contactEmailController.text,
      'social_fb': _socialFbController.text,
      'social_tw': _socialTwController.text,
      'social_ig': _socialIgController.text,
      'social_yt': _socialYtController.text,
      'featured_books': _featuredBookIds.join(','),
    };

    try {
      final success = await _apiService.updateSettings(
        fields,
        logoBytes: _pickedLogo?.bytes,
        logoFileName: _pickedLogo?.name,
        bgBytes: _pickedBgs.map((k, v) => MapEntry(k, v.bytes)),
        bgFileNames: _pickedBgs.map((k, v) => MapEntry(k, v.name)),
      );

      if (mounted) {
        if (success) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Settings saved successfully!'), backgroundColor: Colors.green),
          );
          _loadSettingsAndBooks();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Failed to update settings. please login again.'), backgroundColor: Colors.red),
          );
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Error: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _isSaving = false);
      }
    }
  }

  Widget _buildTextField(String label, TextEditingController controller, {IconData? icon, int maxLines = 1}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16.0),
      child: TextFormField(
        controller: controller,
        maxLines: maxLines,
        decoration: InputDecoration(
          labelText: label,
          prefixIcon: icon != null ? Icon(icon) : null,
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    Widget heroTab = SingleChildScrollView(
      padding: const EdgeInsets.all(20.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text('Hero Branding Section', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
          const SizedBox(height: 16),
          _buildTextField('Hero Title Text', _heroTitleController, icon: Icons.title_rounded, maxLines: 2),
          _buildTextField('Hero Subtitle Text', _heroSubtitleController, icon: Icons.subtitles_rounded, maxLines: 3),
          const SizedBox(height: 8),
          const Divider(),
          const SizedBox(height: 8),
          const Text('Upload Branding Assets', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
          const SizedBox(height: 16),
          Card(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12), side: BorderSide(color: Colors.grey[200]!)),
            child: Padding(
              padding: const EdgeInsets.all(16.0),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 30,
                    backgroundColor: Colors.grey[100],
                    backgroundImage: _pickedLogo != null
                        ? MemoryImage(Uint8List.fromList(_pickedLogo!.bytes))
                        : (_settings['logo_path'] != null
                            ? NetworkImage('${Constants.imageBaseUrl}${_settings['logo_path']}') as ImageProvider
                            : null),
                    child: (_pickedLogo == null && _settings['logo_path'] == null)
                        ? const Icon(Icons.broken_image_outlined, color: Colors.grey)
                        : null,
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Library Logo Symbol', style: TextStyle(fontWeight: FontWeight.bold)),
                        Text(_pickedLogo != null ? _pickedLogo!.name : 'No logo file picked', style: const TextStyle(fontSize: 12, color: Colors.grey)),
                      ],
                    ),
                  ),
                  ElevatedButton.icon(
                    onPressed: _pickLogo,
                    icon: const Icon(Icons.upload_rounded, size: 18),
                    label: const Text('Pick Image'),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );

    Widget hoursTab = SingleChildScrollView(
      padding: const EdgeInsets.all(20.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text('Library Operating Schedules', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
          const SizedBox(height: 16),
          _buildTextField('Primary Schedule (e.g. Mon-Fri)', _hoursPrimaryController, icon: Icons.schedule_rounded),
          _buildTextField('Schedule Sub-Note', _hoursNoteController, icon: Icons.notes_rounded),
          _buildTextField('Reference Section Hours', _hoursRefController, icon: Icons.menu_book_outlined),
          _buildTextField('Study Room Hours', _hoursStudyController, icon: Icons.meeting_room_rounded),
          _buildTextField('IT Computing Lab Hours', _hoursItController, icon: Icons.computer_rounded),
          _buildTextField('Full Weekly Calendar Schedule', _hoursWeeklyController, icon: Icons.calendar_month_rounded, maxLines: 5),
        ],
      ),
    );

    Widget contactTab = SingleChildScrollView(
      padding: const EdgeInsets.all(20.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text('Footer Contact Configuration', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
          const SizedBox(height: 16),
          _buildTextField('Headquarters Address', _contactAddressController, icon: Icons.location_on_rounded, maxLines: 3),
          _buildTextField('Customer Support Line', _contactPhoneController, icon: Icons.phone_rounded),
          _buildTextField('Administrative Email', _contactEmailController, icon: Icons.email_rounded),
          const SizedBox(height: 8),
          const Divider(),
          const SizedBox(height: 8),
          const Text('Social Network URL Links', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
          const SizedBox(height: 16),
          _buildTextField('Facebook Profile', _socialFbController, icon: Icons.facebook_rounded),
          _buildTextField('Twitter Profile Link', _socialTwController, icon: Icons.link_rounded),
          _buildTextField('Instagram Handle URL', _socialIgController, icon: Icons.camera_alt_rounded),
          _buildTextField('YouTube channel URL', _socialYtController, icon: Icons.play_arrow_rounded),
        ],
      ),
    );

    Widget featuredTab = SingleChildScrollView(
      padding: const EdgeInsets.all(20.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text('Featured Books (New Arrivals)', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
          const SizedBox(height: 8),
          const Text('These books will display in the carousel section of the public homepage.', style: TextStyle(color: Colors.grey, fontSize: 13)),
          const SizedBox(height: 16),
          const Text('Selected Books:', style: TextStyle(fontWeight: FontWeight.bold)),
          const SizedBox(height: 8),
          if (_featuredBookIds.isEmpty)
            const Text('No featured books selected. Search below to add.', style: TextStyle(color: Colors.grey, fontStyle: FontStyle.italic))
          else
            Wrap(
              spacing: 8.0,
              runSpacing: 8.0,
              children: _featuredBookIds.map((id) {
                final book = _allBooksMap[id];
                return Chip(
                  avatar: const Icon(Icons.book_rounded, size: 14, color: Colors.blue),
                  label: Text(book?.title ?? id),
                  onDeleted: () {
                    setState(() {
                      _featuredBookIds.remove(id);
                    });
                  },
                );
              }).toList(),
            ),
          const Divider(height: 32),
          TextField(
            controller: _bookSearchController,
            decoration: InputDecoration(
              labelText: 'Search Books to Add...',
              prefixIcon: const Icon(Icons.search_rounded),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
              suffixIcon: _bookSearchController.text.isNotEmpty
                  ? IconButton(
                      icon: const Icon(Icons.clear_rounded),
                      onPressed: () {
                        _bookSearchController.clear();
                        _searchBooks('');
                      },
                    )
                  : null,
            ),
            onChanged: _searchBooks,
          ),
          if (_bookSearchResults.isNotEmpty) ...[
            const SizedBox(height: 12),
            Container(
              decoration: BoxDecoration(border: Border.all(color: Colors.grey[300]!), borderRadius: BorderRadius.circular(10)),
              child: ListView.separated(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: _bookSearchResults.length,
                separatorBuilder: (_, __) => const Divider(height: 1),
                itemBuilder: (context, idx) {
                  final b = _bookSearchResults[idx];
                  final isFeatured = _featuredBookIds.contains(b.bookId);

                  return ListTile(
                    title: Text(b.title),
                    subtitle: Text(b.author),
                    trailing: isFeatured
                        ? const Icon(Icons.check_circle_rounded, color: Colors.green)
                        : IconButton(
                            icon: const Icon(Icons.add_circle_outline_rounded, color: Colors.blue),
                            onPressed: () {
                              setState(() {
                                _featuredBookIds.add(b.bookId);
                                _bookSearchController.clear();
                                _bookSearchResults = [];
                              });
                            },
                          ),
                  );
                },
              ),
            ),
          ],
        ],
      ),
    );

    Widget bgTab = SingleChildScrollView(
      padding: const EdgeInsets.all(20.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text('Landing Page Slides Backgrounds', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
          const SizedBox(height: 8),
          const Text('Upload up to 5 background slides for the landing screen hero component.', style: TextStyle(color: Colors.grey, fontSize: 13)),
          const SizedBox(height: 16),
          for (int i = 1; i <= 5; i++) ...[
            Card(
              margin: const EdgeInsets.only(bottom: 12.0),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12), side: BorderSide(color: Colors.grey[200]!)),
              child: Padding(
                padding: const EdgeInsets.all(12.0),
                child: Row(
                  children: [
                    Container(
                      width: 70,
                      height: 50,
                      decoration: BoxDecoration(
                        color: Colors.grey[100],
                        borderRadius: BorderRadius.circular(6),
                        image: _pickedBgs[i] != null
                            ? DecorationImage(
                                image: MemoryImage(Uint8List.fromList(_pickedBgs[i]!.bytes)),
                                fit: BoxFit.cover,
                              )
                            : (_settings['hero_bg_$i'] != null && _settings['hero_bg_$i'].isNotEmpty
                                ? DecorationImage(
                                    image: NetworkImage('${Constants.imageBaseUrl}${_settings['hero_bg_$i']}'),
                                    fit: BoxFit.cover,
                                  )
                                : null),
                      ),
                      child: (_pickedBgs[i] == null && (_settings['hero_bg_$i'] == null || _settings['hero_bg_$i'].isEmpty))
                          ? const Icon(Icons.image_outlined, color: Colors.grey)
                          : null,
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('Background Slide Slot $i', style: const TextStyle(fontWeight: FontWeight.bold)),
                          Text(
                            _pickedBgs[i] != null
                                ? _pickedBgs[i]!.name
                                : (_settings['hero_bg_$i'] != null && _settings['hero_bg_$i'].isNotEmpty
                                    ? 'Using server background image'
                                    : 'Default background template'),
                            style: const TextStyle(fontSize: 11, color: Colors.grey),
                          ),
                        ],
                      ),
                    ),
                    ElevatedButton.icon(
                      onPressed: () => _pickBg(i),
                      icon: const Icon(Icons.photo_size_select_actual_rounded, size: 16),
                      label: const Text('Pick'),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );

    Widget scaffoldContent = Scaffold(
      appBar: AppBar(
        title: const Text('Page Content Configurations'),
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          tabs: const [
            Tab(icon: Icon(Icons.branding_watermark_rounded), text: 'Branding'),
            Tab(icon: Icon(Icons.schedule_rounded), text: 'Hours'),
            Tab(icon: Icon(Icons.contacts_rounded), text: 'Contacts'),
            Tab(icon: Icon(Icons.star_rounded), text: 'Featured Books'),
            Tab(icon: Icon(Icons.image_rounded), text: 'Hero Slides'),
          ],
        ),
      ),
      body: Form(
        key: _formKey,
        child: TabBarView(
          controller: _tabController,
          children: [
            heroTab,
            hoursTab,
            contactTab,
            featuredTab,
            bgTab,
          ],
        ),
      ),
      bottomNavigationBar: Container(
        padding: const EdgeInsets.all(16.0),
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10, offset: const Offset(0, -2))],
        ),
        child: ElevatedButton.icon(
          style: ElevatedButton.styleFrom(
            backgroundColor: Colors.blue,
            foregroundColor: Colors.white,
            padding: const EdgeInsets.symmetric(vertical: 16),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          ),
          onPressed: _isSaving ? null : _saveSettings,
          icon: _isSaving
              ? const SizedBox(
                  width: 20,
                  height: 20,
                  child: CircularProgressIndicator(strokeWidth: 2, valueColor: AlwaysStoppedAnimation<Color>(Colors.white)),
                )
              : const Icon(Icons.save_rounded),
          label: Text(
            _isSaving ? 'Saving Configurations...' : 'Save Settings',
            style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
        ),
      ),
    );

    if (widget.isStandalone) {
      return scaffoldContent;
    }
    return SizedBox(
      height: MediaQuery.of(context).size.height - 80, // Allow space for Appbar/Tabs
      child: scaffoldContent,
    );
  }
}
