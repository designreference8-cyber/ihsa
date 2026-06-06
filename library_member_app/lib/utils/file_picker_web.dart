import 'dart:async';
import 'dart:html' as html;

class FilePickerHelper {
  static Future<PickedFile?> pickFile() async {
    final completer = Completer<PickedFile?>();
    final uploadInput = html.FileUploadInputElement();
    uploadInput.accept = 'image/*';
    uploadInput.click();

    uploadInput.onChange.listen((e) {
      final files = uploadInput.files;
      if (files != null && files.isNotEmpty) {
        final file = files[0];
        final reader = html.FileReader();
        reader.readAsArrayBuffer(file);
        reader.onLoadEnd.listen((e) {
          completer.complete(PickedFile(
            file.name,
            reader.result as List<int>,
          ));
        });
      } else {
        completer.complete(null);
      }
    });

    return completer.future;
  }
}

class PickedFile {
  final String name;
  final List<int> bytes;
  PickedFile(this.name, this.bytes);
}
