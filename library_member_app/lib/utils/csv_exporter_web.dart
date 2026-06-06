import 'dart:convert';
import 'dart:js' as js;

void saveCsvWeb(String csvContent) {
  try {
    js.context.callMethod('eval', ["""
      var blob = new Blob([${jsonEncode(csvContent)}], {type: 'text/csv;charset=utf-8;'});
      var link = document.createElement("a");
      var url = URL.createObjectURL(blob);
      link.setAttribute("href", url);
      link.setAttribute("download", "transactions_export.csv");
      link.style.visibility = 'hidden';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    """]);
  } catch (_) {
    // Silent catch
  }
}
