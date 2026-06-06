class Member {
  final String id;
  final String memberId;
  final String name;
  final String email;
  final String phone;
  final String address;
  final String batch;
  final String status;
  final String photo;

  Member({
    required this.id,
    required this.memberId,
    required this.name,
    required this.email,
    required this.phone,
    required this.address,
    required this.batch,
    required this.status,
    required this.photo,
  });

  factory Member.fromJson(Map<String, dynamic> json) {
    return Member(
      id: json['id']?.toString() ?? '',
      memberId: json['member_id'] ?? '',
      name: json['name'] ?? '',
      email: json['email'] ?? '',
      phone: json['phone'] ?? '',
      address: json['address'] ?? '',
      batch: json['batch'] ?? '',
      status: json['status'] ?? '',
      photo: json['photo'] ?? '',
    );
  }
}
