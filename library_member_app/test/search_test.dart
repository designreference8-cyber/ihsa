import 'package:flutter_test/flutter_test.dart';
import 'package:library_member_app/services/ai_chatbot_service.dart';

void main() {
  group('AIChatbotService Fuzzy Similarity Tests', () {
    final service = AIChatbotService();

    test('Exact match similarity is 1.0', () {
      final sim = service.calculateStringSimilarity(
        'Umra Anuragiyude Theerthadana Vazhikal',
        'Umra Anuragiyude Theerthadana Vazhikal',
      );
      expect(sim, 1.0);
    });

    test('Transliteration and spelling typo matches with high score', () {
      // User query: "Umra anuragiyude theerthdana vazhikal" (missing 'a' in theerthadana)
      // Catalog title: "Umra Anuragiyude Theerthadana Vazhikal"
      final sim = service.calculateStringSimilarity(
        'Umra anuragiyude theerthdana vazhikal',
        'Umra Anuragiyude Theerthadana Vazhikal',
      );
      // It should score very high, close to 1.0
      expect(sim, greaterThanOrEqualTo(0.85));
    });

    test('Substring and case mismatch scoring', () {
      final sim = service.calculateStringSimilarity('python', 'Learning Python Programming');
      expect(sim, 1.0);
    });

    test('Levenshtein distance calculation', () {
      final dist = service.levenshtein('theerthdana', 'theerthadana');
      expect(dist, 1);
      
      final dist2 = service.levenshtein('python', 'pythn');
      expect(dist2, 1);
    });

    test('Query cleaning helper cleans suffixes and prefixes', () {
      expect(
        service.cleanSearchQuery('Umra anuragiyude theerthdana vazhikal search on google'),
        'Umra anuragiyude theerthdana vazhikal',
      );
      expect(
        service.cleanSearchQuery('google search Harry Potter'),
        'Harry Potter',
      );
      expect(
        service.cleanSearchQuery('ഗൂഗിളിൽ Python സെർച്ച്'),
        'Python',
      );
    });

    test('Short/Single-character tokens do not produce false-positive high scores', () {
      // Query "Umra" against spaced out book "T i t l e"
      final sim = service.calculateStringSimilarity('Umra', 'T i t l e');
      expect(sim, 0.0);
    });

    test('Malayalam translation trigger and output testing', () async {
      // Test explicit prefix trigger
      final response1 = await service.getBotResponse('meaning apple', '', ChatLanguage.english);
      expect(response1, contains('ആപ്പിൾ'));
      
      // Test explicit suffix trigger in Malayalam
      final response2 = await service.getBotResponse('apple അർത്ഥം', '', ChatLanguage.malayalam);
      expect(response2, contains('ആപ്പിൾ'));

      // Test single word translation (which doesn't exist in catalog)
      final response3 = await service.getBotResponse('elephant', '', ChatLanguage.english);
      expect(response3, contains('ആന'));
    });
  });
}
