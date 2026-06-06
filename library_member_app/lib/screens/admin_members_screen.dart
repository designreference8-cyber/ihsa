import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../models/member.dart';

class AdminMembersScreen extends StatefulWidget {
  const AdminMembersScreen({super.key});

  @override
  State<AdminMembersScreen> createState() => _AdminMembersScreenState();
}

class _AdminMembersScreenState extends State<AdminMembersScreen> {
  final _apiService = ApiService();
  final _searchController = TextEditingController();
  List<Member> _members = [];
  List<Member> _filteredMembers = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadMembers();
  }

  Future<void> _loadMembers() async {
    setState(() => _isLoading = true);
    final list = await _apiService.getMembersList();
    if (mounted) {
      setState(() {
        _members = list;
        _filterMembers();
        _isLoading = false;
      });
    }
  }

  void _filterMembers() {
    final query = _searchController.text.trim().toLowerCase();
    if (query.isEmpty) {
      _filteredMembers = _members;
    } else {
      _filteredMembers = _members.where((m) {
        return m.name.toLowerCase().contains(query) ||
            m.memberId.toLowerCase().contains(query) ||
            m.batch.toLowerCase().contains(query);
      }).toList();
    }
  }

  Future<void> _showAddMemberDialog() async {
    final formKey = GlobalKey<FormState>();
    final memberIdController = TextEditingController();
    final nameController = TextEditingController();
    final batchController = TextEditingController();
    bool isSaving = false;

    await showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              title: const Text('Add New Member'),
              content: Form(
                key: formKey,
                child: SingleChildScrollView(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      TextFormField(
                        controller: memberIdController,
                        decoration: const InputDecoration(
                          labelText: 'Member ID (Unique)',
                          prefixIcon: Icon(Icons.badge_outlined),
                        ),
                        validator: (value) => value == null || value.trim().isEmpty ? 'Enter unique Member ID' : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: nameController,
                        decoration: const InputDecoration(
                          labelText: 'Name',
                          prefixIcon: Icon(Icons.person_outline),
                        ),
                        validator: (value) => value == null || value.trim().isEmpty ? 'Enter full name' : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: batchController,
                        decoration: const InputDecoration(
                          labelText: 'Batch',
                          prefixIcon: Icon(Icons.school_outlined),
                        ),
                        validator: (value) => value == null || value.trim().isEmpty ? 'Enter batch (e.g. 2026)' : null,
                      ),
                    ],
                  ),
                ),
              ),
              actions: [
                TextButton(
                  onPressed: isSaving ? null : () => Navigator.pop(context),
                  child: const Text('Cancel'),
                ),
                ElevatedButton(
                  onPressed: isSaving
                      ? null
                      : () async {
                          if (formKey.currentState!.validate()) {
                            setDialogState(() => isSaving = true);
                            final navigator = Navigator.of(context);
                            final messenger = ScaffoldMessenger.of(context);
                            final success = await _apiService.addMember(
                              memberId: memberIdController.text.trim(),
                              name: nameController.text.trim(),
                              batch: batchController.text.trim(),
                            );
                            navigator.pop();
                            
                            messenger.showSnackBar(
                              SnackBar(
                                content: Text(success ? 'Member added successfully!' : 'Failed to add member. ID might exist.'),
                                backgroundColor: success ? Colors.green : Colors.red,
                              ),
                            );
                            _loadMembers();
                          }
                        },
                  child: isSaving
                      ? const SizedBox(
                          height: 16,
                          width: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Add Member'),
                ),
              ],
            );
          },
        );
      },
    );
  }

  Future<void> _handleDeleteMember(Member member) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Delete Member'),
        content: Text('Are you sure you want to delete member "${member.name}" (ID: ${member.memberId})?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              foregroundColor: Colors.white,
            ),
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Delete'),
          ),
        ],
      ),
    );

    if (confirm == true) {
      final messenger = ScaffoldMessenger.of(context);
      final success = await _apiService.deleteMember(member.memberId);
      if (!mounted) return;

      messenger.showSnackBar(
        SnackBar(
          content: Text(success ? 'Member deleted successfully!' : 'Failed to delete member.'),
          backgroundColor: success ? Colors.green : Colors.red,
        ),
      );
      _loadMembers();
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Member Registry', style: TextStyle(fontWeight: FontWeight.bold)),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16.0),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                labelText: 'Search members...',
                prefixIcon: const Icon(Icons.search_rounded),
                suffixIcon: IconButton(
                  icon: const Icon(Icons.clear_rounded),
                  onPressed: () {
                    _searchController.clear();
                    setState(() => _filteredMembers = _members);
                  },
                ),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                ),
              ),
              onChanged: (_) {
                setState(() => _filterMembers());
              },
            ),
          ),
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _filteredMembers.isEmpty
                    ? Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.people_outline_rounded, size: 64, color: theme.colorScheme.onSurfaceVariant.withValues(alpha: 0.5)),
                            const SizedBox(height: 16),
                            Text(
                              'No members found',
                              style: theme.textTheme.titleMedium?.copyWith(
                                color: theme.colorScheme.onSurfaceVariant,
                              ),
                            ),
                          ],
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadMembers,
                        child: ListView.builder(
                          padding: const EdgeInsets.symmetric(horizontal: 16.0),
                          itemCount: _filteredMembers.length,
                          itemBuilder: (context, index) {
                            final member = _filteredMembers[index];

                            return Card(
                              elevation: 0,
                              margin: const EdgeInsets.only(bottom: 12),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                                side: BorderSide(
                                  color: theme.colorScheme.outlineVariant.withValues(alpha: 0.4),
                                ),
                              ),
                              child: ListTile(
                                leading: Container(
                                  padding: const EdgeInsets.all(8),
                                  decoration: BoxDecoration(
                                    color: theme.colorScheme.secondaryContainer.withValues(alpha: 0.5),
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Icon(Icons.person_rounded, color: theme.colorScheme.secondary),
                                ),
                                title: Text(
                                  member.name,
                                  style: const TextStyle(fontWeight: FontWeight.bold),
                                ),
                                subtitle: Text('ID: ${member.memberId} • Batch: ${member.batch}'),
                                trailing: IconButton(
                                  icon: const Icon(Icons.delete_outline_rounded, color: Colors.red),
                                  onPressed: () => _handleDeleteMember(member),
                                ),
                              ),
                            );
                          },
                        ),
                      ),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: _showAddMemberDialog,
        child: const Icon(Icons.person_add_rounded),
      ),
    );
  }
}
