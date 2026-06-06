class AdminStats {
  final int totalBooks;
  final int totalMembers;
  final int activeCheckouts;
  final int returnedBooks;
  final double averageRating;

  AdminStats({
    required this.totalBooks,
    required this.totalMembers,
    required this.activeCheckouts,
    required this.returnedBooks,
    required this.averageRating,
  });

  factory AdminStats.fromJson(Map<String, dynamic> json) {
    return AdminStats(
      totalBooks: json['total_books'] ?? 0,
      totalMembers: json['total_members'] ?? 0,
      activeCheckouts: json['active_checkouts'] ?? 0,
      returnedBooks: json['returned_books'] ?? 0,
      averageRating: (json['average_rating'] ?? 0.0).toDouble(),
    );
  }
}
