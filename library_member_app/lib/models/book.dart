class Book {
  final String id;
  final String bookId;
  final String title;
  final String author;
  final String category;
  final String status;
  final String coverImage;
  final String description;

  // Circulation specific fields
  final String? issueDate;
  final String? dueDate;
  final String? returnDate;
  final String? renewalStatus;
  final int? renewalCount;
  final bool? canRenew;
  final int? transactionId;

  Book({
    required this.id,
    required this.bookId,
    required this.title,
    required this.author,
    required this.category,
    required this.status,
    required this.coverImage,
    required this.description,
    this.issueDate,
    this.dueDate,
    this.returnDate,
    this.renewalStatus,
    this.renewalCount,
    this.canRenew,
    this.transactionId,
  });

  factory Book.fromJson(Map<String, dynamic> json) {
    return Book(
      id: json['id']?.toString() ?? '',
      bookId: json['book_id']?.toString() ?? '',
      title: json['title']?.toString() ?? json['book_title']?.toString() ?? '',
      author: json['author']?.toString() ?? '',
      category: json['category']?.toString() ?? '',
      status: json['status']?.toString() ?? '',
      coverImage: json['cover_image']?.toString() ?? json['photo']?.toString() ?? '',
      description: json['description']?.toString() ?? '',
      issueDate: json['issue_date']?.toString(),
      dueDate: json['due_date']?.toString(),
      returnDate: json['return_date']?.toString(),
      renewalStatus: json['renewal_status']?.toString(),
      renewalCount: json['renewal_count'] != null ? int.tryParse(json['renewal_count'].toString()) : null,
      canRenew: json['can_renew'] == true || json['can_renew'] == 1 || json['can_renew'] == '1' || json['can_renew']?.toString() == 'true',
      transactionId: json['issue_date'] != null ? int.tryParse(json['id']?.toString() ?? '') : null,
    );
  }
}
