import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../utils/csv_exporter.dart';

class AdminTransactionsScreen extends StatefulWidget {
  final bool isStandalone;
  const AdminTransactionsScreen({super.key, this.isStandalone = false});

  @override
  State<AdminTransactionsScreen> createState() => _AdminTransactionsScreenState();
}

class _AdminTransactionsScreenState extends State<AdminTransactionsScreen> {
  final _apiService = ApiService();
  final _searchController = TextEditingController();
  
  bool _isLoading = true;
  List<Map<String, dynamic>> _transactions = [];
  String _selectedFilter = 'All';
  DateTimeRange? _selectedDateRange;

  @override
  void initState() {
    super.initState();
    _loadTransactions();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadTransactions() async {
    setState(() => _isLoading = true);

    String startDate = '';
    String endDate = '';

    if (_selectedDateRange != null) {
      startDate = _selectedDateRange!.start.toIso8601String().substring(0, 10);
      endDate = _selectedDateRange!.end.toIso8601String().substring(0, 10);
    }

    try {
      final list = await _apiService.getTransactions(
        filter: _selectedFilter,
        search: _searchController.text.trim(),
        startDate: startDate,
        endDate: endDate,
      );

      if (mounted) {
        setState(() {
          _transactions = list;
          _isLoading = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  void _exportToCSV() {
    if (_transactions.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No transactions to export')),
      );
      return;
    }

    // Generate CSV String
    final headers = ['Transaction ID', 'Book ID', 'Book Title', 'Member ID', 'Member Name', 'Issue Date', 'Return Date', 'Status'];
    final rows = _transactions.map((t) {
      return [
        t['id']?.toString() ?? '',
        t['book_id']?.toString() ?? '',
        '"${(t['book_title'] ?? '').replaceAll('"', '""')}"',
        t['member_id']?.toString() ?? '',
        '"${(t['member_name'] ?? '').replaceAll('"', '""')}"',
        t['issue_date']?.toString() ?? '',
        t['return_date']?.toString() ?? '',
        t['status']?.toString() ?? '',
      ];
    });

    final csvContent = [headers.join(','), ...rows.map((r) => r.join(','))].join('\n');

    if (kIsWeb) {
      try {
        saveCsvWeb(csvContent);
      } catch (e) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Export failed: $e')),
        );
      }
    } else {
      // Non-web platforms fallback
      showDialog(
        context: context,
        builder: (context) {
          return AlertDialog(
            title: const Text('Exported CSV Content'),
            content: SingleChildScrollView(
              child: SelectableText(csvContent),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: const Text('Close'),
              ),
            ],
          );
        },
      );
    }
  }

  Future<void> _selectDateRange() async {
    final picked = await showDateRangePicker(
      context: context,
      initialDateRange: _selectedDateRange,
      firstDate: DateTime(2020),
      lastDate: DateTime.now().add(const Duration(days: 365)),
    );

    if (picked != null) {
      setState(() {
        _selectedDateRange = picked;
      });
      _loadTransactions();
    }
  }

  void _clearDateRange() {
    setState(() {
      _selectedDateRange = null;
    });
    _loadTransactions();
  }

  @override
  Widget build(BuildContext context) {
    Widget filterHeader = Card(
      margin: const EdgeInsets.only(bottom: 16.0),
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _searchController,
                    decoration: InputDecoration(
                      hintText: 'Search book/member details...',
                      prefixIcon: const Icon(Icons.search_rounded),
                      suffixIcon: _searchController.text.isNotEmpty
                          ? IconButton(
                              icon: const Icon(Icons.clear_rounded),
                              onPressed: () {
                                _searchController.clear();
                                _loadTransactions();
                              },
                            )
                          : null,
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                      contentPadding: const EdgeInsets.symmetric(vertical: 0, horizontal: 16),
                    ),
                    onSubmitted: (_) => _loadTransactions(),
                  ),
                ),
                const SizedBox(width: 12),
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.blue,
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: _loadTransactions,
                  icon: const Icon(Icons.filter_list_rounded),
                  label: const Text('Filter'),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8.0,
              runSpacing: 8.0,
              alignment: WrapAlignment.spaceBetween,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Text('Status: ', style: TextStyle(fontWeight: FontWeight.bold)),
                    const SizedBox(width: 8),
                    DropdownButton<String>(
                      value: _selectedFilter,
                      items: const [
                        DropdownMenuItem(value: 'All', child: Text('All')),
                        DropdownMenuItem(value: 'Issued', child: Text('Issued')),
                        DropdownMenuItem(value: 'Returned', child: Text('Returned')),
                      ],
                      onChanged: (val) {
                        if (val != null) {
                          setState(() => _selectedFilter = val);
                          _loadTransactions();
                        }
                      },
                    ),
                  ],
                ),
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    TextButton.icon(
                      onPressed: _selectDateRange,
                      icon: const Icon(Icons.calendar_month_rounded, size: 20),
                      label: Text(
                        _selectedDateRange == null
                            ? 'Select Dates'
                            : '${_selectedDateRange!.start.toIso8601String().substring(0, 10)} - ${_selectedDateRange!.end.toIso8601String().substring(0, 10)}',
                      ),
                    ),
                    if (_selectedDateRange != null)
                      IconButton(
                        icon: const Icon(Icons.cancel_rounded, size: 18, color: Colors.red),
                        onPressed: _clearDateRange,
                      ),
                  ],
                ),
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.green,
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                  onPressed: _exportToCSV,
                  icon: const Icon(Icons.download_rounded, size: 18),
                  label: const Text('Export CSV'),
                ),
              ],
            ),
          ],
        ),
      ),
    );

    Widget listBody = _isLoading
        ? const Center(child: CircularProgressIndicator())
        : _transactions.isEmpty
            ? ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [
                  SizedBox(height: MediaQuery.of(context).size.height * 0.2),
                  const Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.history_toggle_off_rounded, size: 72, color: Colors.grey),
                        SizedBox(height: 16),
                        Text(
                          'No transactions found',
                          style: TextStyle(fontSize: 18, color: Colors.grey, fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  ),
                ],
              )
            : Scrollbar(
                child: ListView.builder(
                  physics: const AlwaysScrollableScrollPhysics(),
                  itemCount: _transactions.length,
                  itemBuilder: (context, index) {
                    final t = _transactions[index];
                    final bookTitle = t['book_title'] ?? 'Unknown Book';
                    final memberName = t['member_name'] ?? 'Unknown Member';
                    final bookId = t['book_id'] ?? '';
                    final memberId = t['member_id'] ?? '';
                    final issueDate = t['issue_date'] ?? '';
                    final returnDate = t['return_date'] ?? '';
                    final status = t['status'] ?? 'Issued';
                    final isReturned = status == 'Returned';

                    return Card(
                      margin: const EdgeInsets.only(bottom: 12.0),
                      elevation: 1,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: BorderSide(color: Colors.grey[100]!),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(16.0),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Text(
                                    bookTitle,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                                  ),
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                  decoration: BoxDecoration(
                                    color: isReturned ? Colors.green.withOpacity(0.1) : Colors.orange.withOpacity(0.1),
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Text(
                                    status,
                                    style: TextStyle(
                                      color: isReturned ? Colors.green[800] : Colors.orange[800],
                                      fontWeight: FontWeight.bold,
                                      fontSize: 12,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text('Book ID: $bookId', style: const TextStyle(color: Colors.grey, fontSize: 13)),
                            const Divider(height: 20),
                            Row(
                              children: [
                                const Icon(Icons.person_rounded, size: 16, color: Colors.blue),
                                const SizedBox(width: 6),
                                Expanded(
                                  child: Text(
                                    '$memberName ($memberId)',
                                    style: const TextStyle(fontWeight: FontWeight.w500, fontSize: 14),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      const Text('Issued On', style: TextStyle(color: Colors.grey, fontSize: 12)),
                                      const SizedBox(height: 2),
                                      Text(issueDate, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                                    ],
                                  ),
                                ),
                                if (isReturned)
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        const Text('Returned On', style: TextStyle(color: Colors.grey, fontSize: 12)),
                                        const SizedBox(height: 2),
                                        Text(returnDate, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                                      ],
                                    ),
                                  )
                                else
                                  const Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text('Status', style: TextStyle(color: Colors.grey, fontSize: 12)),
                                        SizedBox(height: 2),
                                        Text('Active Outward', style: TextStyle(fontWeight: FontWeight.w600, color: Colors.orange, fontSize: 13)),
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
                ),
              );

    Widget mainLayout = Padding(
      padding: const EdgeInsets.all(16.0),
      child: Column(
        children: [
          filterHeader,
          Expanded(child: listBody),
        ],
      ),
    );

    if (widget.isStandalone) {
      return Scaffold(
        appBar: AppBar(
          title: const Text('Transactions Ledger'),
          actions: [
            IconButton(
              icon: const Icon(Icons.refresh_rounded),
              onPressed: _loadTransactions,
            ),
          ],
        ),
        body: mainLayout,
      );
    }
    return mainLayout;
  }
}
