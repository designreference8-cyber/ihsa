import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'package:encrypt/encrypt.dart';
import 'package:convert/convert.dart';
import '../utils/constants.dart';
import '../models/member.dart';
import '../models/book.dart';
import '../models/dashboard_stats.dart';
import '../models/admin_stats.dart';

class ApiService {
  static String? _testCookie;
  static const String _userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

  Future<void> _bypassChallenge() async {
    try {
      final baseUri = Uri.parse(Constants.apiBaseUrl).replace(path: '/');
      final response = await http.get(
        baseUri,
        headers: {
          'User-Agent': _userAgent,
        },
      );

      if (response.statusCode == 200) {
        final html = response.body;
        final matchA = RegExp(r'a\s*=\s*toNumbers\(\s*"([a-fA-F0-9]+)"\s*\)').firstMatch(html);
        final matchB = RegExp(r'b\s*=\s*toNumbers\(\s*"([a-fA-F0-9]+)"\s*\)').firstMatch(html);
        final matchC = RegExp(r'c\s*=\s*toNumbers\(\s*"([a-fA-F0-9]+)"\s*\)').firstMatch(html);

        if (matchA != null && matchB != null && matchC != null) {
          final aHex = matchA.group(1)!;
          final bHex = matchB.group(1)!;
          final cHex = matchC.group(1)!;

          final keyBytes = Uint8List.fromList(hex.decode(aHex));
          final ivBytes = Uint8List.fromList(hex.decode(bHex));
          final ciphertextBytes = Uint8List.fromList(hex.decode(cHex));

          final key = Key(keyBytes);
          final iv = IV(ivBytes);

          final encrypter = Encrypter(AES(key, mode: AESMode.cbc, padding: null));
          final decryptedBytes = encrypter.decryptBytes(Encrypted(ciphertextBytes), iv: iv);
          _testCookie = hex.encode(decryptedBytes);
        }
      }
    } catch (_) {}
  }

  bool _isChallengeResponse(http.Response response) {
    return response.body.contains('slowAES.decrypt') || response.body.contains('aes.js');
  }

  Future<http.Response> _get(Uri url, {Map<String, String>? headers}) async {
    final finalHeaders = headers != null ? Map<String, String>.from(headers) : <String, String>{};
    finalHeaders['User-Agent'] = _userAgent;
    if (_testCookie != null) {
      finalHeaders['Cookie'] = '__test=$_testCookie';
    }

    var response = await http.get(url, headers: finalHeaders);
    if (_isChallengeResponse(response)) {
      await _bypassChallenge();
      if (_testCookie != null) {
        finalHeaders['Cookie'] = '__test=$_testCookie';
        response = await http.get(url, headers: finalHeaders);
      }
    }
    return response;
  }

  Future<http.Response> _post(Uri url, {Map<String, String>? headers, Object? body}) async {
    final finalHeaders = headers != null ? Map<String, String>.from(headers) : <String, String>{};
    finalHeaders['User-Agent'] = _userAgent;
    if (_testCookie != null) {
      finalHeaders['Cookie'] = '__test=$_testCookie';
    }

    var response = await http.post(url, headers: finalHeaders, body: body);
    if (_isChallengeResponse(response)) {
      await _bypassChallenge();
      if (_testCookie != null) {
        finalHeaders['Cookie'] = '__test=$_testCookie';
        response = await http.post(url, headers: finalHeaders, body: body);
      }
    }
    return response;
  }

  Future<Member?> login(String memberId, String password) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/auth.php?action=member_login'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({
          'member_id': memberId,
          'password': password,
        }),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true) {
          final membersResponse = await _get(
             Uri.parse('${Constants.apiBaseUrl}/members.php?action=list')
          );
          
          if (membersResponse.statusCode == 200) {
              final Map<String, dynamic> responseData = jsonDecode(membersResponse.body);
              if (responseData['success'] == true && responseData['data'] != null) {
                  final List<dynamic> allMembers = responseData['data'];
                  final memberData = allMembers.firstWhere(
                      (m) => m['member_id'].toString().toLowerCase() == memberId.toLowerCase(), 
                      orElse: () => null
                  );
                  
                  if (memberData != null) {
                      final member = Member.fromJson(memberData as Map<String, dynamic>);
                      final prefs = await SharedPreferences.getInstance();
                      await prefs.setString('member_internal_id', member.id);
                      await prefs.setString('member_id', member.memberId);
                      await prefs.setString('member_name', member.name);
                      await prefs.setString('member_photo', member.photo);
                      await prefs.setString('member_batch', member.batch);
                      return member;
                  } else {
                      throw Exception('Member details not found in database');
                  }
              } else {
                  throw Exception(responseData['message'] ?? 'Failed to retrieve members list');
              }
          } else {
              throw Exception('Server error loading members: ${membersResponse.statusCode}');
          }
        } else {
             throw Exception(data['message'] ?? 'Login failed');
        }
      } else {
         throw Exception('Server error: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('$e');
    }
  }

  Future<void> logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.clear();
  }

  Future<DashboardStats> getDashboardStats(String internalMemberId) async {
      final currentBooks = await getCurrentlyReading(internalMemberId);
      final historyBooks = await getReadingHistory(internalMemberId);
      
      return DashboardStats(
          currentlyReading: currentBooks.length,
          totalRead: historyBooks.length,
      );
  }

  Future<List<Book>> getCurrentlyReading(String internalMemberId) async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=get_member_books&member_id=$internalMemberId'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          final List dynamicList = data['data'];
          return dynamicList.map((m) => Book.fromJson(m)).toList();
        }
      }
    } catch (_) {
      // Silent catch to suppress raw printing
    }
    return [];
  }

  Future<List<Book>> getReadingHistory(String internalMemberId) async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=get_member_books&member_id=$internalMemberId&filter=History'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          final List dynamicList = data['data'];
          return dynamicList.map((m) => Book.fromJson(m)).toList();
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }

  int _levenshtein(String s1, String s2) {
    if (s1 == s2) return 0;
    if (s1.isEmpty) return s2.length;
    if (s2.isEmpty) return s1.length;
    
    List<int> v0 = List<int>.generate(s2.length + 1, (i) => i);
    List<int> v1 = List<int>.filled(s2.length + 1, 0);
    
    for (int i = 0; i < s1.length; i++) {
      v1[0] = i + 1;
      for (int j = 0; j < s2.length; j++) {
        int cost = (s1[i] == s2[j]) ? 0 : 1;
        v1[j + 1] = [v1[j] + 1, v0[j + 1] + 1, v0[j] + cost].reduce((a, b) => a < b ? a : b);
      }
      for (int j = 0; j < v0.length; j++) {
        v0[j] = v1[j];
      }
    }
    return v0[s2.length];
  }

  double _calculateBookMatchScore(Book book, String query) {
    String cleanText(String text) {
      return text.toLowerCase()
          .replaceAll(RegExp(r'[^\p{L}\p{N}\s]', unicode: true), ' ')
          .replaceAll(RegExp(r'\s+'), ' ')
          .trim();
    }

    final cleanQuery = cleanText(query);
    if (cleanQuery.isEmpty) return 0.0;

    final queryTokens = cleanQuery.split(' ');
    final titleTokens = cleanText(book.title).split(' ');
    final authorTokens = cleanText(book.author).split(' ');
    final bookIdTokens = cleanText(book.bookId).split(' ');
    final categoryTokens = cleanText(book.category).split(' ');
    
    final allBookTokens = [...titleTokens, ...authorTokens, ...bookIdTokens, ...categoryTokens]
        .where((t) => t.isNotEmpty)
        .toList();
        
    if (allBookTokens.isEmpty) return 0.0;
    
    double totalScore = 0.0;
    for (final qToken in queryTokens) {
      if (qToken.isEmpty) continue;
      double maxTokenScore = 0.0;
      for (final bToken in allBookTokens) {
        if (bToken == qToken) {
          maxTokenScore = 1.0;
          break;
        } else if (qToken.length >= 3 && bToken.length >= 3 && 
                   (bToken.contains(qToken) || qToken.contains(bToken))) {
          double ratio = qToken.length < bToken.length 
              ? qToken.length / bToken.length 
              : bToken.length / qToken.length;
          double score = 0.8 + (ratio * 0.15);
          if (score > maxTokenScore) maxTokenScore = score;
        } else if (qToken.length >= 3 && bToken.length >= 3) {
          int dist = _levenshtein(qToken, bToken);
          int maxLen = qToken.length > bToken.length ? qToken.length : bToken.length;
          if (maxLen > 0) {
            double sim = 1.0 - (dist / maxLen);
            if (sim > maxTokenScore) maxTokenScore = sim;
          }
        }
      }
      totalScore += maxTokenScore;
    }
    
    return totalScore / queryTokens.length;
  }

  Future<List<Book>> searchBooks(String query) async {
      try {
        final response = await _get(
           Uri.parse('${Constants.apiBaseUrl}/books.php?action=list'),
        );
        if (response.statusCode == 200) {
            final data = jsonDecode(response.body);
            if (data['success'] == true && data['data'] != null) {
               final List dynamicList = data['data'];
               List<Book> allBooks = dynamicList.map((m) => Book.fromJson(m)).toList();
               
               if (query.isEmpty) return allBooks;
               
               String lowerQuery = query.toLowerCase().trim();
               List<Book> exactMatches = allBooks.where((b) => 
                   b.title.toLowerCase().contains(lowerQuery) || 
                   b.bookId.toLowerCase().contains(lowerQuery) ||
                   b.author.toLowerCase().contains(lowerQuery)
               ).toList();
               
               if (exactMatches.isNotEmpty) {
                 return exactMatches;
               }
               
               List<MapEntry<Book, double>> scoredBooks = [];
               for (var book in allBooks) {
                 double score = _calculateBookMatchScore(book, lowerQuery);
                 if (score >= 0.45) {
                   scoredBooks.add(MapEntry(book, score));
                 }
               }
               
               scoredBooks.sort((a, b) => b.value.compareTo(a.value));
               return scoredBooks.map((entry) => entry.key).toList();
            }
        } else {
          print('searchBooks response error: ${response.statusCode}');
        }
      } catch (e, stack) {
          print('searchBooks exception: $e\n$stack');
      }
      return [];
  }

  Future<bool> requestRenewal(int transactionId) async {
      try {
         final response = await _post(
             Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=request_renewal'),
             headers: {'Content-Type': 'application/json'},
             body: jsonEncode({'txn_id': transactionId}),
         );
         if (response.statusCode == 200) {
              final data = jsonDecode(response.body);
              return data['success'] == true;
         }
      } catch (_) {
          // Silent catch
      }
      return false;
  }
  
  Future<bool> submitReview(String memberId, String bookId, int rating, String comment) async {
       try {
           final formData = {
               'member_id': memberId,
               'book_id': bookId,
               'rating': rating.toString(),
               'comment': comment
           };
           
           final response = await _post(
               Uri.parse('${Constants.apiBaseUrl}/reviews.php?action=add'),
               headers: {'Content-Type': 'application/json'},
               body: jsonEncode(formData),
           );
           
           if (response.statusCode == 200) {
              final data = jsonDecode(response.body);
              return data['success'] == true;
           }
       } catch (_) {
           // Silent catch
       }
       return false;
  }

  // --- ADMIN API ENDPOINTS ---

  Future<bool> adminLogin(String username, String password) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/auth.php?action=admin_login'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({
          'username': username,
          'password': password,
        }),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true) {
          final prefs = await SharedPreferences.getInstance();
          await prefs.setBool('is_admin', true);
          await prefs.setString('admin_username', username);
          return true;
        }
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  Future<AdminStats?> getAdminStats() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/dashboard_stats.php?api_key=IHSA_API_KEY_Desktop_App'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return AdminStats.fromJson(data['data']);
        }
      }
    } catch (_) {
      // Silent catch
    }
    return null;
  }

  Future<List<Map<String, dynamic>>> getRecentTransactions() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=recent_transactions'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return List<Map<String, dynamic>>.from(data['data']);
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }

  Future<List<Member>> getMembersList() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/members.php?action=list'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          final List list = data['data'];
          return list.map((m) => Member.fromJson(m)).toList();
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }

  Future<Member?> getMemberDetails(String memberId) async {
    try {
      final response = await _get(
         Uri.parse('${Constants.apiBaseUrl}/members.php?action=list')
      );
      if (response.statusCode == 200) {
        final Map<String, dynamic> responseData = jsonDecode(response.body);
        if (responseData['success'] == true && responseData['data'] != null) {
          final List<dynamic> allMembers = responseData['data'];
          final memberData = allMembers.firstWhere(
              (m) => m['member_id'].toString().toLowerCase() == memberId.toLowerCase(), 
              orElse: () => null
          );
          if (memberData != null) {
            final member = Member.fromJson(memberData as Map<String, dynamic>);
            // Update preferences dynamically on sync
            final prefs = await SharedPreferences.getInstance();
            await prefs.setString('member_name', member.name);
            await prefs.setString('member_photo', member.photo);
            await prefs.setString('member_batch', member.batch);
            return member;
          }
        }
      }
    } catch (_) {
      // Silent catch
    }
    return null;
  }

  Future<bool> addBook({
    required String bookId,
    required String title,
    required String author,
    required String isbn,
    required String category,
  }) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/books.php?action=add'),
        body: {
          'book_id': bookId,
          'title': title,
          'author': author,
          'isbn': isbn,
          'category': category,
        },
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  Future<bool> deleteBook(String bookId) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/books.php?action=delete'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({'book_id': bookId}),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  Future<bool> addMember({
    required String memberId,
    required String name,
    required String batch,
  }) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/members.php?action=add'),
        body: {
          'member_id': memberId,
          'name': name,
          'batch': batch,
        },
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  Future<bool> deleteMember(String memberId) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/members.php?action=delete'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({'member_id': memberId}),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  Future<bool> issueBook({
    required String bookId,
    required String memberId,
  }) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=issue'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({
          'book_id': bookId,
          'member_id': memberId,
        }),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  Future<bool> returnBook(String bookId) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=return'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({'book_id': bookId}),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  Future<List<Book>> getPendingRenewals() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=list_requests'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          final List list = data['data'];
          return list.map((m) => Book.fromJson(m)).toList();
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }

  Future<bool> approveRenewal(int txnId) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=approve_renewal'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({'txn_id': txnId}),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  // --- NEW WEBSITE OPTION API ENDPOINTS ---

  Future<List<Map<String, dynamic>>> getTransactions({
    String filter = 'All',
    String search = '',
    String startDate = '',
    String endDate = '',
  }) async {
    try {
      final response = await _get(
        Uri.parse(
          '${Constants.apiBaseUrl}/circulation.php?action=get_transactions'
          '&filter=$filter'
          '&search=${Uri.encodeComponent(search)}'
          '&start_date=$startDate'
          '&end_date=$endDate'
          '&api_key=IHSA_API_KEY_Desktop_App',
        ),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return List<Map<String, dynamic>>.from(data['data']);
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }

  Future<List<Map<String, dynamic>>> getReviews() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/reviews.php?action=recent&api_key=IHSA_API_KEY_Desktop_App'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return List<Map<String, dynamic>>.from(data['data']);
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }

  Future<Map<String, dynamic>?> getSettings() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/settings.php?action=get_settings&api_key=IHSA_API_KEY_Desktop_App'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return Map<String, dynamic>.from(data['data']);
        }
      } else {
        print('getSettings response error: ${response.statusCode}');
      }
    } catch (e, stack) {
      print('getSettings exception: $e\n$stack');
    }
    return null;
  }

  Future<bool> updateSettings(
    Map<String, String> fields, {
    List<int>? logoBytes,
    String? logoFileName,
    Map<int, List<int>>? bgBytes,
    Map<int, String>? bgFileNames,
  }) async {
    if (_testCookie == null) {
      await _bypassChallenge();
    }

    for (int retry = 0; retry < 2; retry++) {
      try {
        final uri = Uri.parse('${Constants.apiBaseUrl}/settings.php?action=update_settings');
        final request = http.MultipartRequest('POST', uri);
        request.headers['User-Agent'] = _userAgent;
        if (_testCookie != null) {
          request.headers['Cookie'] = '__test=$_testCookie';
        }

        // Add text fields
        fields.forEach((key, value) {
          request.fields[key] = value;
        });

        // Add API key authentication fallback
        request.fields['api_key'] = 'IHSA_API_KEY_Desktop_App';

        // Add logo file if exists
        if (logoBytes != null && logoFileName != null) {
          request.files.add(http.MultipartFile.fromBytes(
            'logo',
            logoBytes,
            filename: logoFileName,
          ));
        }

        // Add background images if exists
        if (bgBytes != null && bgFileNames != null) {
          bgBytes.forEach((index, bytes) {
            final fileName = bgFileNames[index];
            if (fileName != null) {
              request.files.add(http.MultipartFile.fromBytes(
                'hero_bg_$index',
                bytes,
                filename: fileName,
              ));
            }
          });
        }

        final streamedResponse = await request.send();
        final response = await http.Response.fromStream(streamedResponse);

        if (_isChallengeResponse(response)) {
          await _bypassChallenge();
          continue;
        }

        if (response.statusCode == 200) {
          final data = jsonDecode(response.body);
          return data['success'] == true;
        }
      } catch (_) {
        // Silent catch
      }
    }
    return false;
  }

  Future<List<Map<String, dynamic>>> getTopReaders() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/members.php?action=get_top_readers&api_key=IHSA_API_KEY_Desktop_App'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return List<Map<String, dynamic>>.from(data['data']);
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }

  Future<List<Map<String, dynamic>>> getOverdueMembers() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/members.php?action=get_overdue&api_key=IHSA_API_KEY_Desktop_App'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return List<Map<String, dynamic>>.from(data['data']);
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }

  Future<Map<String, dynamic>?> getMemberStatusDetails(String query) async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/members.php?action=get_member_status&query=${Uri.encodeComponent(query)}&api_key=IHSA_API_KEY_Desktop_App'),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true) {
          return Map<String, dynamic>.from(data);
        }
      }
    } catch (_) {
      // Silent catch
    }
    return null;
  }

  Future<bool> changeAdminPassword(String currentPassword, String newPassword) async {
    try {
      final response = await _post(
        Uri.parse('${Constants.apiBaseUrl}/auth.php?action=change_password'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({
          'api_key': 'IHSA_API_KEY_Desktop_App',
          'current_password': currentPassword,
          'new_password': newPassword,
        }),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
    } catch (_) {
      // Silent catch
    }
    return false;
  }

  Future<Map<String, dynamic>?> getBackendDashboardStats() async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/dashboard_stats.php?api_key=IHSA_API_KEY_Desktop_App'),
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return Map<String, dynamic>.from(data['data']);
        }
      } else {
        print('getBackendDashboardStats response error: ${response.statusCode}');
      }
    } catch (e, stack) {
      print('getBackendDashboardStats exception: $e\n$stack');
    }
    return null;
  }

  Future<List<Map<String, dynamic>>> publicSearch(String query) async {
    try {
      final response = await _get(
        Uri.parse('${Constants.apiBaseUrl}/circulation.php?action=public_search&query=${Uri.encodeComponent(query)}'),
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return List<Map<String, dynamic>>.from(data['data']);
        }
      }
    } catch (_) {
      // Silent catch
    }
    return [];
  }
}

