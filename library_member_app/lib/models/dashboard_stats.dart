class DashboardStats {
  final int currentlyReading;
  final int totalRead;

  DashboardStats({
    required this.currentlyReading,
    required this.totalRead,
  });

  factory DashboardStats.fromJson(Map<String, dynamic> json) {
    return DashboardStats(
      currentlyReading: json['currently_reading'] ?? 0,
      totalRead: json['total_read'] ?? 0,
    );
  }
}
