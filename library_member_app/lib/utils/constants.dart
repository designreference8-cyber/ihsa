import 'package:flutter/foundation.dart';

class Constants {
  // Use 10.0.2.2 for Android Emulator to connect to localhost XAMPP
  // Fallback to 127.0.0.1 or localhost when running on desktop/web
  static String get apiBaseUrl {
    if (kIsWeb) {
      final uri = Uri.base;
      if (uri.host == 'localhost' || uri.host == '127.0.0.1') {
        return 'http://localhost:8000/api';
      }
      return 'https://ihsalibrary.page.gd/api';
    }
    if (kDebugMode) {
      if (defaultTargetPlatform == TargetPlatform.android) {
        return 'http://10.0.2.2:8000/api';
      }
      return 'http://localhost:8000/api';
    }
    return 'https://ihsalibrary.page.gd/api';
  }
  
  // Also provide an image base URL since images in db are relative
  static String get imageBaseUrl {
    if (kIsWeb) {
      final uri = Uri.base;
      if (uri.host == 'localhost' || uri.host == '127.0.0.1') {
        return 'http://localhost:8000/';
      }
      return 'https://ihsalibrary.page.gd/';
    }
    if (kDebugMode) {
      if (defaultTargetPlatform == TargetPlatform.android) {
        return 'http://10.0.2.2:8000/';
      }
      return 'http://localhost:8000/';
    }
    return 'https://ihsalibrary.page.gd/';
  }
}

