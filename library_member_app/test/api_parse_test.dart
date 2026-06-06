import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:library_member_app/models/book.dart';

void main() {
  test('Fetch and Parse Books API Test', () async {
    final response = await http.get(Uri.parse('http://localhost:8000/api/books.php?action=list'));
    expect(response.statusCode, 200);
    
    final data = jsonDecode(response.body);
    expect(data['success'], true);
    expect(data['data'], isNotNull);
    
    final List dynamicList = data['data'];
    print('Total books returned: ${dynamicList.length}');
    
    try {
      final List<Book> books = dynamicList.map((m) => Book.fromJson(m)).toList();
      print('Parsed successfully! Total parsed: ${books.length}');
      if (books.isNotEmpty) {
        print('First book ID: ${books[0].bookId}, Title: ${books[0].title}, CoverImage: ${books[0].coverImage}');
      }
    } catch (e, stack) {
      print('Parsing failed: $e\n$stack');
      fail('Parsing failed: $e');
    }
  });
}
