import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../models/book.dart';
import 'barcode_scanner_screen.dart';

class AdminCirculationScreen extends StatefulWidget {
  const AdminCirculationScreen({super.key});

  @override
  State<AdminCirculationScreen> createState() => _AdminCirculationScreenState();
}

class _AdminCirculationScreenState extends State<AdminCirculationScreen> with SingleTickerProviderStateMixin {
  final _apiService = ApiService();
  late TabController _tabController;

  // Issue fields
  final _issueFormKey = GlobalKey<FormState>();
  final _issueBookIdController = TextEditingController();
  final _issueMemberIdController = TextEditingController();
  bool _isIssuing = false;

  // Return fields
  final _returnFormKey = GlobalKey<FormState>();
  final _returnBookIdController = TextEditingController();
  bool _isReturning = false;

  // Renewal Requests lists
  List<Book> _pendingRenewals = [];
  bool _isRenewalsLoading = true;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _loadPendingRenewals();
  }

  @override
  void dispose() {
    _tabController.dispose();
    _issueBookIdController.dispose();
    _issueMemberIdController.dispose();
    _returnBookIdController.dispose();
    super.dispose();
  }

  Future<void> _loadPendingRenewals() async {
    setState(() => _isRenewalsLoading = true);
    final list = await _apiService.getPendingRenewals();
    if (mounted) {
      setState(() {
        _pendingRenewals = list;
        _isRenewalsLoading = false;
      });
    }
  }

  Future<void> _handleIssueBook() async {
    if (!_issueFormKey.currentState!.validate()) return;

    setState(() => _isIssuing = true);
    final success = await _apiService.issueBook(
      bookId: _issueBookIdController.text.trim(),
      memberId: _issueMemberIdController.text.trim(),
    );

    if (mounted) {
      setState(() => _isIssuing = false);
      if (success) {
        _issueBookIdController.clear();
        _issueMemberIdController.clear();
      }
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(success ? 'Book issued successfully!' : 'Failed to issue book. Check Book Availability & Member ID.'),
          backgroundColor: success ? Colors.green : Colors.red,
        ),
      );
    }
  }

  Future<void> _handleReturnBook() async {
    if (!_returnFormKey.currentState!.validate()) return;

    setState(() => _isReturning = true);
    final success = await _apiService.returnBook(
      _returnBookIdController.text.trim(),
    );

    if (mounted) {
      setState(() => _isReturning = false);
      if (success) {
        _returnBookIdController.clear();
      }
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(success ? 'Book returned successfully!' : 'Failed to return book. Is this book currently checked out?'),
          backgroundColor: success ? Colors.green : Colors.red,
        ),
      );
    }
  }

  Future<void> _handleApproveRenewal(Book book) async {
    final txnId = book.transactionId;
    if (txnId == null) return;

    final success = await _apiService.approveRenewal(txnId);
    if (!mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(success ? 'Renewal approved successfully!' : 'Failed to approve renewal.'),
        backgroundColor: success ? Colors.green : Colors.red,
      ),
    );
    _loadPendingRenewals();
  }

  void _scanAndSetText(TextEditingController controller) {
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
                    controller.text = result;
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
                subtitle: const Text('Type or paste ID directly'),
                onTap: () {
                  Navigator.pop(context);
                  _simulateScanner(controller);
                },
              ),
              const SizedBox(height: 12),
            ],
          ),
        );
      },
    );
  }

  void _simulateScanner(TextEditingController textController) {
    final scanController = TextEditingController(text: textController.text);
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
              const Text('Scan barcode or type ID directly:'),
              const SizedBox(height: 12),
              TextField(
                controller: scanController,
                autofocus: true,
                decoration: InputDecoration(
                  labelText: 'ID Value',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
                onSubmitted: (val) {
                  Navigator.pop(context);
                  textController.text = val;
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
                textController.text = val;
              },
              child: const Text('Set ID'),
            ),
          ],
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Circulation Desk', style: TextStyle(fontWeight: FontWeight.bold)),
        bottom: TabBar(
          controller: _tabController,
          tabs: const [
            Tab(icon: Icon(Icons.swap_horiz_rounded), text: 'Issue / Return'),
            Tab(icon: Icon(Icons.lock_reset_rounded), text: 'Renewals'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          // ISSUE / RETURN TAB
          SingleChildScrollView(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              children: [
                // Issue Book Form Card
                Card(
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(16),
                    side: BorderSide(color: theme.colorScheme.outlineVariant.withValues(alpha: 0.4)),
                  ),
                  child: Padding(
                    padding: const EdgeInsets.all(20.0),
                    child: Form(
                      key: _issueFormKey,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Icon(Icons.arrow_outward_rounded, color: theme.colorScheme.primary),
                              const SizedBox(width: 8),
                              Text('Issue / Checkout Book', style: theme.textTheme.titleLarge?.copyWith(fontWeight: FontWeight.bold)),
                            ],
                          ),
                          const Divider(height: 24),
                          TextFormField(
                            controller: _issueBookIdController,
                            decoration: InputDecoration(
                              labelText: 'Book ID',
                              prefixIcon: const Icon(Icons.bookmark_outline),
                              suffixIcon: IconButton(
                                icon: const Icon(Icons.qr_code_scanner_rounded),
                                onPressed: () => _scanAndSetText(_issueBookIdController),
                              ),
                            ),
                            validator: (v) => v == null || v.trim().isEmpty ? 'Enter Book ID' : null,
                          ),
                          const SizedBox(height: 16),
                          TextFormField(
                            controller: _issueMemberIdController,
                            decoration: InputDecoration(
                              labelText: 'Member ID',
                              prefixIcon: const Icon(Icons.badge_outlined),
                              suffixIcon: IconButton(
                                icon: const Icon(Icons.qr_code_scanner_rounded),
                                onPressed: () => _scanAndSetText(_issueMemberIdController),
                              ),
                            ),
                            validator: (v) => v == null || v.trim().isEmpty ? 'Enter Member ID' : null,
                          ),
                          const SizedBox(height: 20),
                          SizedBox(
                            width: double.infinity,
                            height: 48,
                            child: ElevatedButton(
                              onPressed: _isIssuing ? null : _handleIssueBook,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: theme.colorScheme.primary,
                                foregroundColor: theme.colorScheme.onPrimary,
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              ),
                              child: _isIssuing
                                  ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                  : const Text('Issue Book', style: TextStyle(fontWeight: FontWeight.bold)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 20),
                // Return Book Form Card
                Card(
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(16),
                    side: BorderSide(color: theme.colorScheme.outlineVariant.withValues(alpha: 0.4)),
                  ),
                  child: Padding(
                    padding: const EdgeInsets.all(20.0),
                    child: Form(
                      key: _returnFormKey,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Icon(Icons.call_received_rounded, color: Colors.green),
                              const SizedBox(width: 8),
                              Text('Return Book', style: theme.textTheme.titleLarge?.copyWith(fontWeight: FontWeight.bold)),
                            ],
                          ),
                          const Divider(height: 24),
                          TextFormField(
                            controller: _returnBookIdController,
                            decoration: InputDecoration(
                              labelText: 'Book ID',
                              prefixIcon: const Icon(Icons.bookmark_outline),
                              suffixIcon: IconButton(
                                icon: const Icon(Icons.qr_code_scanner_rounded),
                                onPressed: () => _scanAndSetText(_returnBookIdController),
                              ),
                            ),
                            validator: (v) => v == null || v.trim().isEmpty ? 'Enter Book ID' : null,
                          ),
                          const SizedBox(height: 20),
                          SizedBox(
                            width: double.infinity,
                            height: 48,
                            child: ElevatedButton(
                              onPressed: _isReturning ? null : _handleReturnBook,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: Colors.green,
                                foregroundColor: Colors.white,
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              ),
                              child: _isReturning
                                  ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                  : const Text('Return Book', style: TextStyle(fontWeight: FontWeight.bold)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          // RENEWALS TAB
          RefreshIndicator(
            onRefresh: _loadPendingRenewals,
            child: _isRenewalsLoading
                ? const Center(child: CircularProgressIndicator())
                : _pendingRenewals.isEmpty
                    ? Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.autorenew_rounded, size: 64, color: theme.colorScheme.onSurfaceVariant.withValues(alpha: 0.5)),
                            const SizedBox(height: 16),
                            Text(
                              'No pending renewal requests',
                              style: theme.textTheme.titleMedium?.copyWith(
                                color: theme.colorScheme.onSurfaceVariant,
                              ),
                            ),
                          ],
                        ),
                      )
                    : ListView.builder(
                        padding: const EdgeInsets.all(16.0),
                        itemCount: _pendingRenewals.length,
                        itemBuilder: (context, index) {
                          final book = _pendingRenewals[index];

                          return Card(
                            elevation: 0,
                            margin: const EdgeInsets.only(bottom: 12),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                              side: BorderSide(
                                color: theme.colorScheme.outlineVariant.withValues(alpha: 0.4),
                              ),
                            ),
                            child: Padding(
                              padding: const EdgeInsets.all(12.0),
                              child: Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(10),
                                    decoration: BoxDecoration(
                                      color: theme.colorScheme.primaryContainer.withValues(alpha: 0.5),
                                      shape: BoxShape.circle,
                                    ),
                                    child: Icon(Icons.history_edu_rounded, color: theme.colorScheme.primary),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          book.title,
                                          style: const TextStyle(fontWeight: FontWeight.bold),
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                        const SizedBox(height: 4),
                                        Text('Member: ${book.id}'), // Book.fromJson loads member ID/name in some fields
                                        const SizedBox(height: 2),
                                        Text(
                                          'Issue Date: ${book.issueDate ?? ''}',
                                          style: theme.textTheme.bodySmall,
                                        ),
                                      ],
                                    ),
                                  ),
                                  ElevatedButton.icon(
                                    onPressed: () => _handleApproveRenewal(book),
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: theme.colorScheme.primary,
                                      foregroundColor: theme.colorScheme.onPrimary,
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                    ),
                                    icon: const Icon(Icons.check_rounded, size: 16),
                                    label: const Text('Approve', style: TextStyle(fontSize: 12)),
                                  ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }
}
