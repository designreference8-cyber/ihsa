import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../utils/constants.dart';
import 'barcode_scanner_screen.dart';

class AdminMemberStatusScreen extends StatefulWidget {
  final bool isStandalone;
  const AdminMemberStatusScreen({super.key, this.isStandalone = false});

  @override
  State<AdminMemberStatusScreen> createState() => _AdminMemberStatusScreenState();
}

class _AdminMemberStatusScreenState extends State<AdminMemberStatusScreen> {
  final _apiService = ApiService();
  final _searchController = TextEditingController();

  bool _isLoadingStatus = false;
  Map<String, dynamic>? _memberData;
  String? _errorMessage;

  List<Map<String, dynamic>> _topReaders = [];
  List<Map<String, dynamic>> _overdueMembers = [];
  bool _isLoadingLists = true;

  @override
  void initState() {
    super.initState();
    _loadOverviewLists();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadOverviewLists() async {
    setState(() => _isLoadingLists = true);
    try {
      final readers = await _apiService.getTopReaders();
      final overdue = await _apiService.getOverdueMembers();
      if (mounted) {
        setState(() {
          _topReaders = readers;
          _overdueMembers = overdue;
          _isLoadingLists = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() => _isLoadingLists = false);
      }
    }
  }

  Future<void> _searchMember(String query) async {
    if (query.trim().isEmpty) return;

    setState(() {
      _isLoadingStatus = true;
      _memberData = null;
      _errorMessage = null;
    });

    try {
      final result = await _apiService.getMemberStatusDetails(query.trim());
      if (mounted) {
        if (result != null && result['success'] == true) {
          setState(() {
            _memberData = result;
            _isLoadingStatus = false;
          });
        } else {
          setState(() {
            _errorMessage = result?['message'] ?? 'Member not found';
            _isLoadingStatus = false;
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = 'An error occurred: $e';
          _isLoadingStatus = false;
        });
      }
    }
  }

  void _showScanOptions() {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return SafeArea(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 16.0),
                child: Text(
                  'Select Scanner Mode',
                  style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
                ),
              ),
              ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.blue,
                  foregroundColor: Colors.white,
                  child: Icon(Icons.camera_alt_rounded),
                ),
                title: const Text('Use Phone Camera'),
                subtitle: const Text('Scan physical barcode or QR code'),
                onTap: () async {
                  Navigator.pop(context);
                  final result = await Navigator.push<String>(
                    context,
                    MaterialPageRoute(builder: (_) => const BarcodeScannerScreen()),
                  );
                  if (result != null && result.isNotEmpty) {
                    _searchController.text = result;
                    _searchMember(result);
                  }
                },
              ),
              ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Colors.indigo,
                  foregroundColor: Colors.white,
                  child: Icon(Icons.keyboard_rounded),
                ),
                title: const Text('Manual Simulation / Input'),
                subtitle: const Text('Type or paste Member ID directly'),
                onTap: () {
                  Navigator.pop(context);
                  _simulateScanner();
                },
              ),
              const SizedBox(height: 12),
            ],
          ),
        );
      },
    );
  }

  void _simulateScanner() {
    final scanController = TextEditingController();
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: const Row(
            children: [
              Icon(Icons.qr_code_scanner_rounded, color: Colors.blue),
              SizedBox(width: 8),
              Text('Simulated Scanner'),
            ],
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('Scan barcode or type Member ID directly:'),
              const SizedBox(height: 12),
              TextField(
                controller: scanController,
                autofocus: true,
                decoration: InputDecoration(
                  labelText: 'Member ID',
                  hintText: 'e.g., M-101',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
                onSubmitted: (val) {
                  Navigator.pop(context);
                  _searchController.text = val;
                  _searchMember(val);
                },
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              onPressed: () {
                final val = scanController.text;
                Navigator.pop(context);
                _searchController.text = val;
                _searchMember(val);
              },
              child: const Text('Scan & Find'),
            ),
          ],
        );
      },
    );
  }

  Widget _buildTopReadersSection() {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.emoji_events_rounded, color: Colors.amber),
                SizedBox(width: 8),
                Text('Top 5 Readers', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
              ],
            ),
            const Divider(height: 24),
            if (_isLoadingLists)
              const Center(child: Padding(padding: EdgeInsets.all(16.0), child: CircularProgressIndicator()))
            else if (_topReaders.isEmpty)
              const Text('No reading records available.')
            else
              ListView.separated(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: _topReaders.length,
                separatorBuilder: (_, __) => const Divider(height: 16),
                itemBuilder: (context, index) {
                  final reader = _topReaders[index];
                  final name = reader['name'] ?? 'Unknown';
                  final count = reader['books_read'] ?? 0;
                  final photo = reader['photo'] ?? '';

                  Widget leadIcon;
                  if (index == 0) {
                    leadIcon = const Icon(Icons.workspace_premium_rounded, color: Colors.amber, size: 28);
                  } else if (index == 1) {
                    leadIcon = const Icon(Icons.workspace_premium_rounded, color: Colors.grey, size: 28);
                  } else if (index == 2) {
                    leadIcon = const Icon(Icons.workspace_premium_rounded, color: Colors.brown, size: 28);
                  } else {
                    leadIcon = CircleAvatar(
                      radius: 12,
                      backgroundColor: Colors.grey[200],
                      child: Text('${index + 1}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.black)),
                    );
                  }

                  return ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        leadIcon,
                        const SizedBox(width: 8),
                        CircleAvatar(
                          radius: 18,
                          backgroundImage: photo.isNotEmpty
                              ? NetworkImage('${Constants.imageBaseUrl}$photo')
                              : null,
                          child: photo.isEmpty ? const Icon(Icons.person, size: 18) : null,
                        ),
                      ],
                    ),
                    title: Text(name, style: const TextStyle(fontWeight: FontWeight.bold)),
                    trailing: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(color: Colors.blue.withOpacity(0.1), borderRadius: BorderRadius.circular(12)),
                      child: Text('$count Books', style: const TextStyle(fontWeight: FontWeight.bold, color: Colors.blue, fontSize: 12)),
                    ),
                  );
                },
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildOverdueSection() {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.warning_amber_rounded, color: Colors.red),
                SizedBox(width: 8),
                Text('Overdue (>25 days)', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
              ],
            ),
            const Divider(height: 24),
            if (_isLoadingLists)
              const Center(child: Padding(padding: EdgeInsets.all(16.0), child: CircularProgressIndicator()))
            else if (_overdueMembers.isEmpty)
              const Text('No members have overdue books.', style: TextStyle(color: Colors.green, fontWeight: FontWeight.w500))
            else
              ListView.separated(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: _overdueMembers.length,
                separatorBuilder: (_, __) => const Divider(height: 16),
                itemBuilder: (context, index) {
                  final overdue = _overdueMembers[index];
                  final name = overdue['name'] ?? 'Unknown';
                  final title = overdue['title'] ?? 'Unknown Book';
                  final days = overdue['days_elapsed'] ?? 0;

                  return ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text('$name is Overdue', style: const TextStyle(fontWeight: FontWeight.bold)),
                    subtitle: Text('Book: $title'),
                    trailing: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text('$days Days', style: const TextStyle(color: Colors.red, fontWeight: FontWeight.bold)),
                        const Text('Elapsed', style: TextStyle(fontSize: 10, color: Colors.grey)),
                      ],
                    ),
                  );
                },
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildMemberDetailsSection() {
    if (_isLoadingStatus) {
      return const Center(child: Padding(padding: EdgeInsets.all(32.0), child: CircularProgressIndicator()));
    }

    if (_errorMessage != null) {
      return Container(
        margin: const EdgeInsets.only(bottom: 16),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(color: Colors.red.withOpacity(0.1), borderRadius: BorderRadius.circular(12)),
        child: Row(
          children: [
            const Icon(Icons.error_outline_rounded, color: Colors.red),
            const SizedBox(width: 12),
            Expanded(child: Text(_errorMessage!, style: const TextStyle(color: Colors.red, fontWeight: FontWeight.w600))),
          ],
        ),
      );
    }

    if (_memberData == null) {
      return const SizedBox.shrink();
    }

    final member = _memberData!['member'] ?? {};
    final current = List<Map<String, dynamic>>.from(_memberData!['current'] ?? []);
    final history = List<Map<String, dynamic>>.from(_memberData!['history'] ?? []);

    final photo = member['photo'] ?? '';
    final name = member['name'] ?? 'Unknown';
    final memberId = member['member_id'] ?? '';
    final batch = member['batch'] ?? '';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Member Card
        Card(
          elevation: 3,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          child: Padding(
            padding: const EdgeInsets.all(20.0),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 36,
                  backgroundImage: photo.isNotEmpty
                      ? NetworkImage('${Constants.imageBaseUrl}$photo')
                      : null,
                  child: photo.isEmpty ? const Icon(Icons.person, size: 36) : null,
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(name, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
                      const SizedBox(height: 4),
                      Text('Member ID: $memberId', style: TextStyle(color: Colors.grey[700], fontWeight: FontWeight.w500)),
                      Text('Batch: $batch', style: TextStyle(color: Colors.grey[600])),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        // Currently Reading
        Card(
          elevation: 2,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          child: Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.chrome_reader_mode_rounded, color: Colors.blue),
                    SizedBox(width: 8),
                    Text('Currently Borrowed', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                  ],
                ),
                const Divider(height: 24),
                if (current.isEmpty)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 12.0),
                    child: Text('No books currently borrowed.', style: TextStyle(fontStyle: FontStyle.italic, color: Colors.grey)),
                  )
                else
                  ListView.separated(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: current.length,
                    separatorBuilder: (_, __) => const Divider(),
                    itemBuilder: (context, idx) {
                      final item = current[idx];
                      final title = item['title'] ?? 'Unknown Book';
                      final days = int.tryParse(item['days_elapsed']?.toString() ?? '0') ?? 0;
                      final isOverdue = days > 25;

                      return ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
                        subtitle: Text('Borrowed on: ${item['issue_date'] ?? ''}'),
                        trailing: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: isOverdue ? Colors.red.withOpacity(0.1) : Colors.green.withOpacity(0.1),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            '$days Days Out',
                            style: TextStyle(
                              color: isOverdue ? Colors.red[800] : Colors.green[800],
                              fontWeight: FontWeight.bold,
                              fontSize: 12,
                            ),
                          ),
                        ),
                      );
                    },
                  ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        // Reading History
        Card(
          elevation: 2,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          child: Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Row(
                  children: [
                    Icon(Icons.history_rounded, color: Colors.purple),
                    SizedBox(width: 8),
                    Text('Reading History Logs', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                  ],
                ),
                const Divider(height: 24),
                if (history.isEmpty)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 12.0),
                    child: Text('No reading history logs.', style: TextStyle(fontStyle: FontStyle.italic, color: Colors.grey)),
                  )
                else
                  ListView.separated(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: history.length,
                    separatorBuilder: (_, __) => const Divider(),
                    itemBuilder: (context, idx) {
                      final item = history[idx];
                      final title = item['title'] ?? 'Unknown Book';
                      final taken = item['days_taken'] ?? 0;

                      return ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
                        subtitle: Text('Issued: ${item['issue_date'] ?? ''} | Returned: ${item['return_date'] ?? ''}'),
                        trailing: Text('$taken Days Taken', style: const TextStyle(fontWeight: FontWeight.w500)),
                      );
                    },
                  ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 24),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDesktop = MediaQuery.of(context).size.width >= 800;

    Widget mainContent = SingleChildScrollView(
      padding: const EdgeInsets.all(16.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Search & Scanner Header
          Card(
            elevation: 2,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            child: Padding(
              padding: const EdgeInsets.all(16.0),
              child: Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _searchController,
                      decoration: InputDecoration(
                        hintText: 'Search by Member ID or Name...',
                        prefixIcon: const Icon(Icons.person_search_rounded),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        contentPadding: const EdgeInsets.symmetric(vertical: 0, horizontal: 16),
                      ),
                      onSubmitted: _searchMember,
                    ),
                  ),
                  const SizedBox(width: 12),
                  IconButton.filled(
                    style: IconButton.styleFrom(backgroundColor: Colors.blue),
                    onPressed: () => _searchMember(_searchController.text),
                    icon: const Icon(Icons.search_rounded),
                  ),
                  const SizedBox(width: 8),
                  IconButton.filled(
                    style: IconButton.styleFrom(backgroundColor: Colors.indigo),
                    onPressed: _showScanOptions,
                    icon: const Icon(Icons.qr_code_scanner_rounded),
                    tooltip: 'Scan Code',
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          if (_memberData != null || _isLoadingStatus || _errorMessage != null) ...[
            Row(
              children: [
                const Text('Search Results', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                const Spacer(),
                TextButton.icon(
                  onPressed: () {
                    setState(() {
                      _memberData = null;
                      _errorMessage = null;
                      _searchController.clear();
                    });
                  },
                  icon: const Icon(Icons.clear_all_rounded),
                  label: const Text('Clear Search'),
                ),
              ],
            ),
            const SizedBox(height: 12),
            _buildMemberDetailsSection(),
          ],
          if (isDesktop)
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(child: _buildTopReadersSection()),
                const SizedBox(width: 16),
                Expanded(child: _buildOverdueSection()),
              ],
            )
          else ...[
            _buildTopReadersSection(),
            const SizedBox(height: 16),
            _buildOverdueSection(),
          ],
        ],
      ),
    );

    if (widget.isStandalone) {
      return Scaffold(
        appBar: AppBar(
          title: const Text('Member Status Dashboard'),
          actions: [
            IconButton(
              icon: const Icon(Icons.refresh_rounded),
              onPressed: () {
                _loadOverviewLists();
                if (_searchController.text.isNotEmpty) {
                  _searchMember(_searchController.text);
                }
              },
            ),
          ],
        ),
        body: mainContent,
      );
    }
    return mainContent;
  }
}
