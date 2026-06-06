import 'dart:async';

class FilePickerHelper {
  static Future<PickedFile?> pickFile() async {
    // Fallback since mobile doesn't have package installed.
    return null;
  }
}

class PickedFile {
  final String name;
  final List<int> bytes;
  PickedFile(this.name, this.bytes);
}
