import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import 'package:encrypt/encrypt.dart';
import 'package:convert/convert.dart';

void main() async {
  final userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
  String? testCookie;

  print("Fetching cookie from home page...");
  try {
    final response = await http.get(
      Uri.parse('https://ihsalibrary.page.gd/'),
      headers: {'User-Agent': userAgent},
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
        testCookie = hex.encode(decryptedBytes);
        print("Success fetching cookie: $testCookie");
      }
    }
  } catch (e) {
    print("Error getting cookie: $e");
    return;
  }

  if (testCookie == null) {
    print("Failed to solve cookie challenge.");
    return;
  }

  final headers = {
    'User-Agent': userAgent,
    'Cookie': '__test=$testCookie',
  };

  final endpoints = [
    '/api/books.php?action=list',
    '/api/get_members.php?api_key=IHSA_API_KEY_Desktop_App',
    '/api/members.php?action=list',
    '/api/auth.php',
    '/api/get_books.php',
  ];

  for (final endpoint in endpoints) {
    try {
      final uri = Uri.parse('https://ihsalibrary.page.gd$endpoint');
      final res = await http.get(uri, headers: headers);
      print("Endpoint: $endpoint -> Status: ${res.statusCode}");
      if (res.statusCode == 200) {
        print("Response (first 100 chars): ${res.body.substring(0, res.body.length > 100 ? 100 : res.body.length)}");
      }
    } catch (e) {
      print("Endpoint: $endpoint -> Error: $e");
    }
  }
}
