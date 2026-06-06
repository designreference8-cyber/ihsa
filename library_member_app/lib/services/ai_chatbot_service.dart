import 'dart:convert';
import 'package:http/http.dart' as http;
import '../services/api_service.dart';
import '../models/book.dart';

enum ChatLanguage { english, malayalam, arabic, hindi }

class AIChatbotService {
  final ApiService _apiService = ApiService();

  // Static Localizations
  static const Map<ChatLanguage, String> _hoursResponse = {
    ChatLanguage.malayalam: '🕒 **IHSA ലൈബ്രറി സമയം:**\n• **തിങ്കൾ - വെള്ളി:** 9:00 AM - 6:00 PM\n• **ശനി:** 10:00 AM - 4:00 PM\n• **ഞായർ:** അവധി\n\nഅഡ്മിൻ ഡെസ്കുകളും പഠന മേഖലകളും ഈ സമയങ്ങളിൽ പൂർണ്ണമായും തുറന്നിരിക്കും!',
    ChatLanguage.arabic: '🕒 **أوقات عمل مكتبة IHSA:**\n• **من الاثنين إلى الجمعة:** 9:00 صباحاً - 6:00 مساءً\n• **السبت:** 10:00 صباحاً - 4:00 مساءً\n• **الأحد:** مغلق\n\nتكون مكاتب الإدارة ومناطق الدراسة مفتوحة بالكامل خلال هذه الأوقات!',
    ChatLanguage.hindi: '🕒 **IHSA लाइब्रेरी का समय:**\n• **सोमवार - शुक्रवार:** सुबह 9:00 बजे - शाम 6:00 बजे\n• **शनिवार:** सुबह 10:00 बजे - दोपहर 4:00 बजे\n• **रविवार:** बंद\n\nइस समय के दौरान प्रशासनिक डेस्क और अध्ययन क्षेत्र पूरी तरह से खुले हैं!',
    ChatLanguage.english: '🕒 **IHSA Library Hours:**\n• **Monday - Friday:** 9:00 AM - 6:00 PM\n• **Saturday:** 10:00 AM - 4:00 PM\n• **Sunday:** Closed\n\nAdmin desks and study areas are fully open during these hours!',
  };

  static const Map<ChatLanguage, String> _policyResponse = {
    ChatLanguage.malayalam: '📖 **വായ്പ നയങ്ങളും നിയമങ്ങളും:**\n• **വായ്പ കാലയളവ്:** നിങ്ങൾക്ക് 25 ദിവസത്തേക്ക് പുസ്തകങ്ങൾ കടം വാങ്ങാം.\n• **പുതുക്കൽ:** പുസ്തകം തിരികെ നൽകേണ്ട തീയതിക്ക് മുമ്പ് **History** ടാബിൽ നിന്ന് പുതുക്കാൻ അഭ്യർത്ഥിക്കാം.\n• **അംഗീകാരം:** പുതുക്കൽ അഭ്യർത്ഥനകൾ അഡ്മിൻ പാനലിലേക്ക് അയയ്ക്കുകയും അവർ അത് പരിശോധിച്ച് അംഗീകരിക്കുകയും ചെയ്യും.\n• **വൈകിയുള്ള റിട്ടേണുകൾ:** 25 ദിവസത്തിൽ കൂടുതൽ വൈകിയാൽ മുന്നറിയിപ്പുകൾ നൽകും. ദയവായി പുസ്തകങ്ങൾ സമയത്തിന് തിരികെ നൽകുക!',
    ChatLanguage.arabic: '📖 **سياسة وشروط الاستعارة:**\n• **فترة الاستعارة:** يمكنك استعارة الكتب لمدة تصل إلى **25 يوماً**.\n• **التجديد:** يمكنك طلب تجديد الاستعارة مباشرة من سجل الاستعارة (History).\n• **الموافقة:** يتم مراجعة طلبات التجديد والموافقة عليها من قبل الإدارة.\n• **التأخير:** المرتجعات المتأخرة لأكثر من 25 يوماً ستؤدي إلى تحذيرات. يرجى إرجاع الكتب في الوقت المحدد!',
    ChatLanguage.hindi: '📖 **उधार नीति और नियम:**\n• **उधार अवधि:** आप 25 दिनों तक पुस्तकें उधार ले सकते हैं।\n• **नवीनीकरण:** आप अपने इतिहास (History) टैब से सीधे नवीनीकरण का अनुरोध कर सकते हैं।\n• **स्वीकृति:** नवीनीकरण अनुरोधों की समीक्षा प्रशासकों द्वारा की जाती है।\n• **देरी सूचना:** 25 दिनों से अधिक की देरी पर चेतावनी जारी की जाएगी। कृपया समय पर पुस्तकें लौटाएं!',
    ChatLanguage.english: '📖 **Borrowing Policy & Rules:**\n• **Loan Period:** You can borrow books for up to **25 days**.\n• **Renewals:** You can request a renewal directly from your **History** tab.\n• **Approval:** Renewal requests are reviewed and approved by administrators.\n• **Overdue Notices:** Returns outstanding longer than 25 days will trigger warnings. Please return books on time!',
  };

  static const Map<ChatLanguage, String> _notLoggedInResponse = {
    ChatLanguage.malayalam: 'നിങ്ങളുടെ വായ്പ വിവരങ്ങൾ പരിശോധിക്കാൻ ലോഗിൻ ചെയ്യേണ്ടതുണ്ട്. ദയവായി നിങ്ങളുടെ അക്കൗണ്ട് പ്രൊഫൈൽ പരിശോധിക്കുക!',
    ChatLanguage.arabic: 'يجب تسجيل الدخول للتحقق من تفاصيل الاستعارة. يرجى التأكد من تسجيل الدخول إلى حسابك أولاً!',
    ChatLanguage.hindi: 'उधार विवरण की जांच करने के लिए आपको लॉग इन करना होगा। कृपया सुनिश्चित करें कि आप अपने खाते में लॉग इन हैं!',
    ChatLanguage.english: 'I need you to be logged in to check your account details. Please ensure you are logged in to your account profile!',
  };

  static const Map<ChatLanguage, String> _noLoansResponse = {
    ChatLanguage.malayalam: '📚 **നിങ്ങളുടെ വായ്പ വിവരങ്ങൾ:**\nനിലവിൽ നിങ്ങൾ പുസ്തകങ്ങളൊന്നും കടമെടുത്തിട്ടില്ല. പുതിയ പുസ്തകങ്ങൾ കാണാൻ ഞങ്ങളുടെ **കാറ്റലോഗ്** സന്ദർശിക്കുക!',
    ChatLanguage.arabic: '📚 **حالة استعاراتك:**\nليس لديك أي كتب مستعارة حالياً. تصفح **الفهرس** للعثور على كتاب لاستعارته!',
    ChatLanguage.hindi: '📚 **आपके उधार की स्थिति:**\nवर्तमान में आपके पास कोई उधार ली गई पुस्तक नहीं है। कोई पुस्तक खोजने के लिए हमारी **कैटलॉग** देखें!',
    ChatLanguage.english: '📚 **Your Loans Status:**\nYou currently do not have any borrowed books. Browse our **Catalog** to find a book to checkout!',
  };

  static const Map<ChatLanguage, String> _loansHeaderResponse = {
    ChatLanguage.malayalam: '📚 **നിലവിൽ നിങ്ങൾ കടമെടുത്തിട്ടുള്ള പുസ്തകങ്ങൾ:**\n\n',
    ChatLanguage.arabic: '📚 **الكتب المستعارة حالياً في حسابك:**\n\n',
    ChatLanguage.hindi: '📚 **आपकी वर्तमान में उधार ली गई पुस्तकें:**\n\n',
    ChatLanguage.english: '📚 **Your Currently Borrowed Books:**\n\n',
  };

  static const Map<ChatLanguage, String> _borrowedOnPrefix = {
    ChatLanguage.malayalam: 'കടമെടുത്ത തീയതി',
    ChatLanguage.arabic: 'تاريخ الاستعارة',
    ChatLanguage.hindi: 'उधार लेने की तिथि',
    ChatLanguage.english: 'Borrowed on',
  };

  static const Map<ChatLanguage, String> _returnNoticeResponse = {
    ChatLanguage.malayalam: '\n25 ദിവസത്തെ പരിധിക്ക് മുൻപ് തിരികെ നൽകാൻ ഓർമ്മിക്കുക.',
    ChatLanguage.arabic: '\nيرجى تذكر إرجاع الكتب أو تجديدها قبل مرور 25 يوماً.',
    ChatLanguage.hindi: '\nकृपया ध्यान रखें कि 25 दिनों की अवधि समाप्त होने से पहले पुस्तकें लौटाएं या नवीनीकरण करें।',
    ChatLanguage.english: '\nRemember to return or request renewal before 25 days expire.',
  };

  static const Map<ChatLanguage, String> _authorLabel = {
    ChatLanguage.malayalam: 'രചയിതാവ്',
    ChatLanguage.arabic: 'المؤلف',
    ChatLanguage.hindi: 'लेखक',
    ChatLanguage.english: 'Author',
  };

  static const Map<ChatLanguage, String> _categoryLabel = {
    ChatLanguage.malayalam: 'വിഭാഗം',
    ChatLanguage.arabic: 'التصنيف',
    ChatLanguage.hindi: 'श्रेणी',
    ChatLanguage.english: 'Category',
  };

  static const Map<ChatLanguage, String> _statusLabel = {
    ChatLanguage.malayalam: 'നില',
    ChatLanguage.arabic: 'الحالة',
    ChatLanguage.hindi: 'स्थिति',
    ChatLanguage.english: 'Status',
  };

  static const Map<ChatLanguage, String> _availableStatus = {
    ChatLanguage.malayalam: '🟢 ലഭ്യമാണ്',
    ChatLanguage.arabic: '🟢 متوفر',
    ChatLanguage.hindi: '🟢 उपलब्ध',
    ChatLanguage.english: '🟢 Available',
  };

  static const Map<ChatLanguage, String> _checkedOutStatus = {
    ChatLanguage.malayalam: '🔴 കടം നൽകിയിരിക്കുന്നു',
    ChatLanguage.arabic: '🔴 مستعار',
    ChatLanguage.hindi: '🔴 उधार जारी',
    ChatLanguage.english: '🔴 Checked Out',
  };

  static const Map<ChatLanguage, String> _moreMatchesLabel = {
    ChatLanguage.malayalam: '*കൂടുതൽ വിവരങ്ങൾക്ക് കാറ്റലോഗ് കാണുക...*',
    ChatLanguage.arabic: '*والمزيد... اذهب إلى صفحة الفهرس لمشاهدة التفاصيل!*',
    ChatLanguage.hindi: '*और अधिक... पूरी सूची देखने के लिए कैटलॉग टैब पर जाएं!*',
    ChatLanguage.english: '*Go to the Catalog tab to see all matches!*',
  };

  static const Map<ChatLanguage, String> _fallbackWelcome = {
    ChatLanguage.malayalam: '👋 ഹലോ! ഞാൻ നിങ്ങളുടെ **IHSA ലൈബ്രറി AI അസിസ്റ്റന്റാണ്**.\n\n'
        'എനിക്ക് നിങ്ങളെ സഹായിക്കാനാകും:\n'
        '• ലൈബ്രറി സമയം അറിയാൻ (*"സമയം"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
        '• ലൈബ്രറി നിയമങ്ങൾ അറിയാൻ (*"നിയമങ്ങൾ"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
        '• നിങ്ങളുടെ അക്കൗണ്ട് അറിയാൻ (*"എന്റെ വിവരങ്ങൾ"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
        '• വാക്കുകളുടെ മലയാളം അർത്ഥം കണ്ടെത്താൻ (*"അർത്ഥം book"* അല്ലെങ്കിൽ *"book"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
        '• കാറ്റലോഗ് പരിശോധിക്കാൻ (*"തിരയുക Python"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
        '• ഗൂഗിളിൽ നിന്ന് പുസ്തക വിവരങ്ങൾ തിരയാൻ (*"ഗൂഗിൾ Harry Potter"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n\n'
        'എങ്ങനെയാണ് ഞാൻ നിങ്ങളെ സഹായിക്കേണ്ടത്?',
    ChatLanguage.arabic: '👋 مرحباً! أنا **مساعد الذكاء الاصطناعي لمكتبة IHSA**.\n\n'
        'يمكنني مساعدتك في:\n'
        '• التحقق من أوقات عمل المكتبة (اكتب: *"الوقت"*)\n'
        '• فهم قواعد الاستعارة (اكتب: *"القوانين"*)\n'
        '• معرفة كتبك المستعارة (اكتب: *"حسابي"*)\n'
        '• ترجمة الكلمات إلى الماليالامية (اكتب: *"meaning book"*)\n'
        '• البحث في الفهرس (اكتب: *"بحث Python"*)\n'
        '• البحث في Google عن تفاصيل أي كتاب (اكتب: *"جوجل Harry Potter"*)\n\n'
        'كيف يمكنني مساعدتك اليوم؟',
    ChatLanguage.hindi: '👋 नमस्ते! मैं आपका **IHSA लाइब्रेरी AI सहायक** हूँ।\n\n'
        'मैं आपकी सहायता कर सकता हूँ:\n'
        '• लाइब्रेरी समय जानने के लिए (लिखें: *"समय"*)\n'
        '• उधार नियमों को समझने के लिए (लिखें: *"नियम"*)\n'
        '• अपनी उधार ली गई पुस्तकों की जांच (लिखें: *"स्थिति"*)\n'
        '• शब्दों का मलयालम अर्थ जानने के लिए (लिखें: *"meaning book"*)\n'
        '• हमारी कैटलॉग में खोज (लिखें: *"खोज Python"*)\n'
        '• किसी भी पुस्तक के लिए Google खोजें (लिखें: *"गूगल Harry Potter"*)\n\n'
        'मैं आज आपकी क्या सहायता कर सकता हूँ?',
    ChatLanguage.english: '👋 Hello! I am your **IHSA Library AI Assistant**.\n\n'
        'I can help you with:\n'
        '• Checking library hours (try: *"hours"*)\n'
        '• Understanding borrowing rules (try: *"policies"*)\n'
        '• Checking your borrowed books (try: *"my status"*)\n'
        '• Finding the Malayalam meaning of any word (try: *"meaning book"* or simply *"book"*)\n'
        '• Searching our catalog (try: *"search Python"*)\n'
        '• Searching Google for details on any book (try: *"google Harry Potter"*)\n\n'
        'How can I help you today?',
  };

  static const Map<ChatLanguage, String> _noResultsText = {
    ChatLanguage.malayalam: 'തന്നിരിക്കുന്ന പുസ്തകം കണ്ടെത്താനായില്ല.',
    ChatLanguage.arabic: 'عذراً، لم أتمكن من العثور على أي نتائج.',
    ChatLanguage.hindi: 'क्षमा करें, कोई परिणाम नहीं मिला।',
    ChatLanguage.english: 'No Google search results found.',
  };

  static const Map<ChatLanguage, String> _libraryStatusLabel = {
    ChatLanguage.malayalam: 'ലൈബ്രറി ലഭ്യത',
    ChatLanguage.arabic: 'حالة المكتبة',
    ChatLanguage.hindi: 'लाइब्रेरी स्थिति',
    ChatLanguage.english: 'Library Status',
  };

  static const Map<ChatLanguage, String> _googleDetailsHeader = {
    ChatLanguage.malayalam: '🌐 **ഗൂഗിൾ തിരച്ചിൽ ഫലങ്ങളും ലൈബ്രറി ലഭ്യതയും:**\n\n',
    ChatLanguage.arabic: '🌐 **نتائج بحث Google وتوفرها في المكتبة:**\n\n',
    ChatLanguage.hindi: '🌐 **Google खोज परिणाम और लाइब्रेरी उपलब्धता:**\n\n',
    ChatLanguage.english: '🌐 **Google Search Results & Library Availability:**\n\n',
  };

  static const Map<ChatLanguage, String> _localOnlyHeader = {
    ChatLanguage.malayalam: '📚 **ഞങ്ങളുടെ ലൈബ്രറിയിൽ നിന്നും കണ്ടെത്തിയ മറ്റ് പുസ്തകങ്ങൾ:**\n\n',
    ChatLanguage.arabic: '📚 **الكتب الأخرى المتوفرة في مكتبتنا:**\n\n',
    ChatLanguage.hindi: '📚 **हमारी लाइब्रेरी में उपलब्ध अन्य पुस्तकें:**\n\n',
    ChatLanguage.english: '📚 **Other books found in our Library catalog:**\n\n',
  };

  static const Map<ChatLanguage, String> _catalogOnlyHeader = {
    ChatLanguage.malayalam: '🔍 **ഞങ്ങളുടെ ലൈബ്രറിയിൽ നിന്നും കണ്ടെത്തിയ പുസ്തകങ്ങൾ:**\n\n',
    ChatLanguage.arabic: '🔍 **الكتب المطابقة في مكتبتنا:**\n\n',
    ChatLanguage.hindi: '🔍 **हमारी लाइब्रेरी में उपलब्ध पुस्तकें:**\n\n',
    ChatLanguage.english: '🔍 **Books found in our Library catalog:**\n\n',
  };

  static const Map<ChatLanguage, String> _notInLibraryStatus = {
    ChatLanguage.malayalam: '❌ ഞങ്ങളുടെ ലൈബ്രറിയിൽ ലഭ്യമല്ല',
    ChatLanguage.arabic: '❌ غير متوفر في مكتبتنا',
    ChatLanguage.hindi: '❌ हमारी लाइब्रेरी में उपलब्ध नहीं है',
    ChatLanguage.english: '❌ Not available in our library',
  };

  Future<String> getBotResponse(String query, String internalMemberId, ChatLanguage lang) async {
    final lowerQuery = query.toLowerCase().trim();

    // 1. Explicit Google Books Search
    final isGoogleExplicit = lowerQuery.startsWith('google search ') || 
                             lowerQuery.startsWith('google ') ||
                             lowerQuery.startsWith('ഗൂഗിൾ ') ||
                             lowerQuery.startsWith('بحث جوجل ') ||
                             lowerQuery.startsWith('गूगल ');

    if (isGoogleExplicit) {
      String searchObj = '';
      if (lowerQuery.startsWith('google search ')) {
        searchObj = query.substring('google search '.length).trim();
      } else if (lowerQuery.startsWith('google ')) {
        searchObj = query.substring('google '.length).trim();
      } else if (lowerQuery.startsWith('ഗൂഗിൾ ')) {
        searchObj = query.substring('ഗൂഗിൾ '.length).trim();
      } else if (lowerQuery.startsWith('بحث جوجل ')) {
        searchObj = query.substring('بحث جوجل '.length).trim();
      } else if (lowerQuery.startsWith('गूगल ')) {
        searchObj = query.substring('गूगल '.length).trim();
      }
      if (searchObj.isNotEmpty) {
        return await _searchGoogleAndLocal(searchObj, lang);
      }
    }

    // 2. Checking Library Hours
    final matchesHours = lowerQuery.contains('hour') ||
                         lowerQuery.contains('time') ||
                         lowerQuery.contains('open') ||
                         lowerQuery.contains('close') ||
                         lowerQuery.contains('when') ||
                         lowerQuery.contains('സമയം') ||
                         lowerQuery.contains('തുറക്കു') ||
                         lowerQuery.contains('അടയ്ക്കു') ||
                         lowerQuery.contains('ساعة') ||
                         lowerQuery.contains('وقت') ||
                         lowerQuery.contains('مفتوح') ||
                         lowerQuery.contains('مغلق') ||
                         lowerQuery.contains('متى') ||
                         lowerQuery.contains('समय') ||
                         lowerQuery.contains('कब') ||
                         lowerQuery.contains('खुल') ||
                         lowerQuery.contains('बंद');

    if (matchesHours) {
      return _hoursResponse[lang] ?? _hoursResponse[ChatLanguage.english]!;
    }

    // 3. Checking Borrowing Policy
    final matchesPolicy = lowerQuery.contains('policy') ||
                          lowerQuery.contains('how long') ||
                          lowerQuery.contains('limit') ||
                          lowerQuery.contains('renew') ||
                          lowerQuery.contains('rule') ||
                          lowerQuery.contains('fine') ||
                          lowerQuery.contains('day') ||
                          lowerQuery.contains('നിയമം') ||
                          lowerQuery.contains('നയം') ||
                          lowerQuery.contains('ദിവസം') ||
                          lowerQuery.contains('പുതുക്കു') ||
                          lowerQuery.contains('പിഴ') ||
                          lowerQuery.contains('قانون') ||
                          lowerQuery.contains('سياسة') ||
                          lowerQuery.contains('يوم') ||
                          lowerQuery.contains('تجديد') ||
                          lowerQuery.contains('غرامة') ||
                          lowerQuery.contains('नियम') ||
                          lowerQuery.contains('नीति') ||
                          lowerQuery.contains('दिन') ||
                          lowerQuery.contains('नवीनीकरण') ||
                          lowerQuery.contains('जुर्माना');

    if (matchesPolicy) {
      return _policyResponse[lang] ?? _policyResponse[ChatLanguage.english]!;
    }

    // 4. Current Loans / Overdue Status
    final matchesLoans = lowerQuery.contains('my book') ||
                         lowerQuery.contains('my loan') ||
                         lowerQuery.contains('overdue') ||
                         lowerQuery.contains('status') ||
                         lowerQuery.contains('checked out') ||
                         lowerQuery.contains('borrowed') ||
                         lowerQuery.contains('my account') ||
                         lowerQuery.contains('എന്റെ പുസ്തകം') ||
                         lowerQuery.contains('വായ്പ വിവരങ്ങൾ') ||
                         lowerQuery.contains('അക്കൗണ്ട്') ||
                         lowerQuery.contains('كتبي') ||
                         lowerQuery.contains('استعارة') ||
                         lowerQuery.contains('حسابي') ||
                         lowerQuery.contains('تأخير') ||
                         lowerQuery.contains('मेरी किताब') ||
                         lowerQuery.contains('उधार') ||
                         lowerQuery.contains('खाता');

    if (matchesLoans) {
      if (internalMemberId.isEmpty) {
        return _notLoggedInResponse[lang] ?? _notLoggedInResponse[ChatLanguage.english]!;
      }

      try {
        final currentLoans = await _apiService.getCurrentlyReading(internalMemberId);
        if (currentLoans.isEmpty) {
          return _noLoansResponse[lang] ?? _noLoansResponse[ChatLanguage.english]!;
        }

        final buffer = StringBuffer();
        buffer.write(_loansHeaderResponse[lang] ?? _loansHeaderResponse[ChatLanguage.english]!);

        for (var i = 0; i < currentLoans.length; i++) {
          final Book book = currentLoans[i];
          buffer.write('${i + 1}. **${book.title}** - ${book.author}\n');
          buffer.write('   • ID: `${book.bookId}`\n');
          if (book.issueDate != null) {
            final prefix = _borrowedOnPrefix[lang] ?? _borrowedOnPrefix[ChatLanguage.english]!;
            buffer.write('   • $prefix: ${book.issueDate}\n');
          }
        }
        
        buffer.write(_returnNoticeResponse[lang] ?? _returnNoticeResponse[ChatLanguage.english]!);
        return buffer.toString();
      } catch (e) {
        return 'Error: $e';
      }
    }

    // 4.5. Translation / Meaning Query Detection
    final translationTarget = _extractTranslationTarget(query);
    if (translationTarget != null) {
      final isExplicit = _hasExplicitTranslationTrigger(query);
      if (isExplicit) {
        return await _translateToMalayalam(translationTarget, lang);
      } else {
        // Single word query: check local catalog for strong matches first
        try {
          final localMatches = await _apiService.searchBooks(translationTarget);
          final strongMatches = localMatches.where((book) {
            final target = translationTarget.toLowerCase();
            final title = book.title.toLowerCase();
            final author = book.author.toLowerCase();
            final bookId = book.bookId.toLowerCase();
            
            // Check exact substring containment
            if (title.contains(target) || author.contains(target) || bookId.contains(target)) {
              return true;
            }
            
            // Check high similarity
            final sim = calculateStringSimilarity(title, target);
            return sim >= 0.75;
          }).toList();
          
          if (strongMatches.isNotEmpty) {
            return await _searchGoogleAndLocal(translationTarget, lang);
          }
        } catch (_) {}
        return await _translateToMalayalam(translationTarget, lang);
      }
    }

    // 5. Book Search / Catalog matching
    String? searchKeyword;
    if (lowerQuery.startsWith('search ') || lowerQuery.startsWith('find ')) {
      final parts = lowerQuery.split(' ');
      if (parts.length > 1) {
        searchKeyword = parts.sublist(1).join(' ');
      }
    } else if (lowerQuery.startsWith('തിരയുക ') || lowerQuery.startsWith('കാണിക്കുക ')) {
      final parts = lowerQuery.split(' ');
      if (parts.length > 1) {
        searchKeyword = parts.sublist(1).join(' ');
      }
    } else if (lowerQuery.startsWith('ابحث عن ') || lowerQuery.startsWith('البحث ')) {
      final parts = lowerQuery.split(' ');
      if (parts.length > 2) {
        searchKeyword = parts.sublist(2).join(' ');
      }
    } else if (lowerQuery.startsWith('खोजें ') || lowerQuery.startsWith('खोज ')) {
      final parts = lowerQuery.split(' ');
      if (parts.length > 1) {
        searchKeyword = parts.sublist(1).join(' ');
      }
    } else if (lowerQuery.contains('books on ') || lowerQuery.contains('book on ')) {
      final index = lowerQuery.indexOf('book');
      final substring = lowerQuery.substring(index);
      final parts = substring.split(' ');
      if (parts.length > 2) {
        searchKeyword = parts.sublist(2).join(' ');
      }
    } else if (lowerQuery.contains('recommend') || lowerQuery.contains('suggest')) {
      searchKeyword = '';
    }

    if (searchKeyword != null || lowerQuery.length > 2) {
      final term = searchKeyword ?? lowerQuery;
      return await _searchGoogleAndLocal(term, lang);
    }

    // 6. Default Fallback
    return _fallbackWelcome[lang] ?? _fallbackWelcome[ChatLanguage.english]!;
  }

  String cleanSearchQuery(String query) {
    String clean = query.trim();
    String lower = clean.toLowerCase();
    
    final endings = [
      ' search on google',
      ' google search',
      ' on google',
      ' in google',
      ' search google',
      ' search',
      ' google',
      ' ഗൂഗിളിൽ തിരയുക',
      ' ഗൂഗിൾ സെർച്ച്',
      ' ഗൂഗിളിൽ',
      ' ഗൂഗിൾ',
      ' സെർച്ച് ചെയ്യുക',
      ' സെർച്ച്',
      ' തിരയുക',
      ' കാണിക്കുക',
      ' بحث جوجل',
      ' في جوجل',
      ' गूगल सर्च',
      ' गूगल पर खोजें',
      ' गूगल',
      ' खोजें',
    ];
    
    final beginnings = [
      'google search ',
      'google ',
      'search ',
      'find ',
      'ഗൂഗിൾ സെർച്ച് ',
      'ഗൂഗിളിൽ തിരയുക ',
      'ഗൂഗിൾ ',
      'ഗൂഗിളിൽ ',
      'തിരയുക ',
      'കാണിക്കുക ',
      'بحث جوجل ',
      'ابحث عن ',
      'البحث ',
      'गूगल सर्च ',
      'गूगल ',
      'खोजें ',
      'खोज ',
    ];
    
    bool changed = true;
    while (changed) {
      changed = false;
      lower = clean.toLowerCase();
      
      for (final end in endings) {
        if (lower.endsWith(end)) {
          clean = clean.substring(0, clean.length - end.length).trim();
          changed = true;
          break;
        }
      }
      
      if (!changed) {
        lower = clean.toLowerCase();
        for (final start in beginnings) {
          if (lower.startsWith(start)) {
            clean = clean.substring(start.length).trim();
            changed = true;
            break;
          }
        }
      }
    }
    return clean;
  }

  Future<String> _searchGoogleAndLocal(String query, ChatLanguage lang) async {
    final cleanedQuery = cleanSearchQuery(query);
    if (cleanedQuery.isEmpty) {
      return _noResultsText[lang] ?? _noResultsText[ChatLanguage.english]!;
    }
    try {
      // 1. Search local library first
      List<Book> localBooks = [];
      try {
        localBooks = await _apiService.searchBooks(cleanedQuery);
      } catch (_) {
        // Suppress and continue
      }

      // 2. Search Google Books
      final encodedQuery = Uri.encodeComponent(cleanedQuery);
      final url = 'https://www.googleapis.com/books/v1/volumes?q=$encodedQuery&maxResults=3';
      final response = await http.get(Uri.parse(url));

      final buffer = StringBuffer();
      bool foundGoogleBooks = false;
      final Set<String> matchedLocalBookIds = {};

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        final items = data['items'];
        if (items != null && items is List && items.isNotEmpty) {
          foundGoogleBooks = true;
          buffer.write(_googleDetailsHeader[lang] ?? _googleDetailsHeader[ChatLanguage.english]!);

          for (var item in items) {
            final volumeInfo = item['volumeInfo'];
            if (volumeInfo != null) {
              final title = volumeInfo['title'] ?? 'Unknown Title';
              final authorsList = volumeInfo['authors'];
              final authors = authorsList is List ? authorsList.join(', ') : 'Unknown Author';
              final rawDescription = volumeInfo['description'] ?? '';
              final description = rawDescription.replaceAll(RegExp(r'<[^>]*>'), '').trim();
              final publishedDate = volumeInfo['publishedDate'] ?? 'Unknown date';
              final pageCount = volumeInfo['pageCount']?.toString() ?? 'N/A';
              final categories = volumeInfo['categories'] is List ? volumeInfo['categories'].join(', ') : 'N/A';

              buffer.write('📘 **$title**\n');
              
              switch (lang) {
                case ChatLanguage.malayalam:
                  buffer.write('   • **രചയിതാവ്:** $authors\n');
                  buffer.write('   • **പ്രസിദ്ധീകരിച്ച തീയതി:** $publishedDate\n');
                  buffer.write('   • **പേജുകൾ:** $pageCount\n');
                  buffer.write('   • **വിഭാഗം:** $categories\n');
                  if (description.isNotEmpty) {
                    buffer.write('   • **വിവരണം:** *${description.length > 180 ? '${description.substring(0, 180)}...' : description}*\n');
                  }
                  break;
                case ChatLanguage.arabic:
                  buffer.write('   • **المؤلف:** $authors\n');
                  buffer.write('   • **تاريخ النشر:** $publishedDate\n');
                  buffer.write('   • **عدد الصفحات:** $pageCount\n');
                  buffer.write('   • **التصنيف:** $categories\n');
                  if (description.isNotEmpty) {
                    buffer.write('   • **الوصف:** *${description.length > 180 ? '${description.substring(0, 180)}...' : description}*\n');
                  }
                  break;
                case ChatLanguage.hindi:
                  buffer.write('   • **लेखक:** $authors\n');
                  buffer.write('   • **प्रकाशन तिथि:** $publishedDate\n');
                  buffer.write('   • **पृष्ठ संख्या:** $pageCount\n');
                  buffer.write('   • **श्रेणी:** $categories\n');
                  if (description.isNotEmpty) {
                    buffer.write('   • **विवरण:** *${description.length > 180 ? '${description.substring(0, 180)}...' : description}*\n');
                  }
                  break;
                case ChatLanguage.english:
                  buffer.write('   • **Author(s):** $authors\n');
                  buffer.write('   • **Published Date:** $publishedDate\n');
                  buffer.write('   • **Pages:** $pageCount\n');
                  buffer.write('   • **Category:** $categories\n');
                  if (description.isNotEmpty) {
                    buffer.write('   • **Description:** *${description.length > 180 ? '${description.substring(0, 180)}...' : description}*\n');
                  }
              }

              // Match against local catalog
              final cleanGoogleTitle = title.toLowerCase().replaceAll(RegExp(r'[^\w\s]'), '').trim();
              final matchedBooks = localBooks.where((localBook) {
                final cleanLocalTitle = localBook.title.toLowerCase().replaceAll(RegExp(r'[^\w\s]'), '').trim();
                if (cleanGoogleTitle.contains(cleanLocalTitle) || cleanLocalTitle.contains(cleanGoogleTitle)) {
                  return true;
                }
                double score = calculateStringSimilarity(cleanGoogleTitle, cleanLocalTitle);
                return score >= 0.70;
              }).toList();

              final libStatusLabel = _libraryStatusLabel[lang] ?? _libraryStatusLabel[ChatLanguage.english]!;
              if (matchedBooks.isNotEmpty) {
                final statusBuffer = StringBuffer();
                for (var i = 0; i < matchedBooks.length; i++) {
                  final matchedBook = matchedBooks[i];
                  matchedLocalBookIds.add(matchedBook.bookId);
                  
                  final isAvail = matchedBook.status.toLowerCase() == "available";
                  final statusVal = isAvail
                      ? (_availableStatus[lang] ?? _availableStatus[ChatLanguage.english]!)
                      : (_checkedOutStatus[lang] ?? _checkedOutStatus[ChatLanguage.english]!);
                  statusBuffer.write('$statusVal (${matchedBook.bookId})');
                  if (i < matchedBooks.length - 1) {
                    statusBuffer.write(', ');
                  }
                }
                buffer.write('   • **$libStatusLabel:** $statusBuffer\n\n');
              } else {
                final notInLibVal = _notInLibraryStatus[lang] ?? _notInLibraryStatus[ChatLanguage.english]!;
                buffer.write('   • **$libStatusLabel:** $notInLibVal\n\n');
              }
            }
          }
        }
      }

      // Check for remaining/unmatched local books
      final unmatchedBooks = localBooks.where((b) => !matchedLocalBookIds.contains(b.bookId)).toList();
      if (unmatchedBooks.isNotEmpty) {
        if (foundGoogleBooks) {
          buffer.write(_localOnlyHeader[lang] ?? _localOnlyHeader[ChatLanguage.english]!);
        } else {
          buffer.write(_catalogOnlyHeader[lang] ?? _catalogOnlyHeader[ChatLanguage.english]!);
        }

        final showCount = unmatchedBooks.length > 5 ? 5 : unmatchedBooks.length;
        for (var i = 0; i < showCount; i++) {
          final Book book = unmatchedBooks[i];
          buffer.write('📖 **${book.title}**\n');
          
          final authorL = _authorLabel[lang] ?? _authorLabel[ChatLanguage.english]!;
          final categoryL = _categoryLabel[lang] ?? _categoryLabel[ChatLanguage.english]!;
          final statusL = _statusLabel[lang] ?? _statusLabel[ChatLanguage.english]!;
          final isAvail = book.status.toLowerCase() == "available";
          final statusVal = isAvail
              ? (_availableStatus[lang] ?? _availableStatus[ChatLanguage.english]!)
              : (_checkedOutStatus[lang] ?? _checkedOutStatus[ChatLanguage.english]!);

          buffer.write('   • $authorL: *${book.author}*\n');
          buffer.write('   • $categoryL: *${book.category}*\n');
          buffer.write('   • $statusL: $statusVal\n\n');
        }

        if (unmatchedBooks.length > 5) {
          buffer.write(_moreMatchesLabel[lang] ?? _moreMatchesLabel[ChatLanguage.english]!);
        }
      }

      if (buffer.isNotEmpty) {
        return buffer.toString();
      }
    } catch (_) {
      // Suppress and fall through
    }

    return _noResultsText[lang] ?? _noResultsText[ChatLanguage.english]!;
  }

  int levenshtein(String s1, String s2) {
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

  double calculateStringSimilarity(String s1, String s2) {
    String cleanText(String text) {
      return text.toLowerCase()
          .replaceAll(RegExp(r'[^\p{L}\p{N}\s]', unicode: true), ' ')
          .replaceAll(RegExp(r'\s+'), ' ')
          .trim();
    }

    final t1 = cleanText(s1);
    final t2 = cleanText(s2);
    if (t1.isEmpty || t2.isEmpty) return 0.0;

    final tokens1 = t1.split(' ');
    final tokens2 = t2.split(' ');

    double totalScore = 0.0;
    for (final tok1 in tokens1) {
      if (tok1.isEmpty) continue;
      double maxTokenScore = 0.0;
      for (final tok2 in tokens2) {
        if (tok2 == tok1) {
          maxTokenScore = 1.0;
          break;
        } else if (tok1.length >= 3 && tok2.length >= 3 && 
                   (tok2.contains(tok1) || tok1.contains(tok2))) {
          double ratio = tok1.length < tok2.length 
              ? tok1.length / tok2.length 
              : tok2.length / tok1.length;
          double score = 0.8 + (ratio * 0.15);
          if (score > maxTokenScore) maxTokenScore = score;
        } else if (tok1.length >= 3 && tok2.length >= 3) {
          int dist = levenshtein(tok1, tok2);
          int maxLen = tok1.length > tok2.length ? tok1.length : tok2.length;
          if (maxLen > 0) {
            double sim = 1.0 - (dist / maxLen);
            if (sim > maxTokenScore) maxTokenScore = sim;
          }
        }
      }
      totalScore += maxTokenScore;
    }
    return totalScore / tokens1.length;
  }

  static const Map<ChatLanguage, String> _translationHeader = {
    ChatLanguage.malayalam: '📝 **മലയാളം അർത്ഥം:**',
    ChatLanguage.arabic: '📝 **المعنى باللغة الماليالامية:**',
    ChatLanguage.hindi: '📝 **मलयालम अर्थ:**',
    ChatLanguage.english: '📝 **Malayalam Meaning:**',
  };

  String? _extractTranslationTarget(String query) {
    final lowerQuery = query.toLowerCase().trim();
    
    final prefixTriggers = [
      'what is the meaning of ',
      'meaning of ',
      'meaning ',
      'translation of ',
      'translation ',
      'translate ',
      'what is ',
      'അർത്ഥം ',
      'മലയാളം ',
      'എന്താണ് ',
      'معنى ',
      'ترجمة ',
      'अर्थ ',
      'शब्दार्थ ',
    ];
    
    for (final prefix in prefixTriggers) {
      if (lowerQuery.startsWith(prefix)) {
        return query.substring(prefix.length).trim();
      }
    }

    final suffixTriggers = [
      ' എന്ന് വെച്ചാൽ എന്താണ്',
      ' എന്നുവെച്ചാൽ എന്താണ്',
      ' എന്ന് പറഞ്ഞാൽ എന്താണ്',
      ' എന്താണ് അർത്ഥം',
      ' എന്താണ്',
      ' meaning of',
      ' meaning',
      ' translation of',
      ' translation',
      ' translate',
      ' അർത്ഥം',
      ' മലയാളം',
      ' معنى',
      ' ترجمة',
      ' अर्थ',
      ' शब्दार्थ',
    ];
    
    for (final suffix in suffixTriggers) {
      if (lowerQuery.endsWith(suffix)) {
        return query.substring(0, query.length - suffix.length).trim();
      }
    }

    // If it's a single word (no spaces) and not a known library command
    final words = lowerQuery.split(RegExp(r'\s+'));
    if (words.length == 1 && words[0].isNotEmpty) {
      final isKeyword = _isLibraryKeyword(words[0]);
      if (!isKeyword) {
        return query.trim();
      }
    }

    return null;
  }

  bool _hasExplicitTranslationTrigger(String query) {
    final lowerQuery = query.toLowerCase().trim();
    
    final prefixTriggers = [
      'what is the meaning of ',
      'meaning of ',
      'meaning ',
      'translation of ',
      'translation ',
      'translate ',
      'what is ',
      'അർത്ഥം ',
      'മലയാളം ',
      'എന്താണ് ',
      'معنى ',
      'ترجمة ',
      'अर्थ ',
      'शब्दार्थ ',
    ];
    
    for (final prefix in prefixTriggers) {
      if (lowerQuery.startsWith(prefix)) {
        return true;
      }
    }

    final suffixTriggers = [
      ' എന്ന് വെച്ചാൽ എന്താണ്',
      ' എന്നുവെച്ചാൽ എന്താണ്',
      ' എന്ന് പറഞ്ഞാൽ എന്താണ്',
      ' എന്താണ് അർത്ഥം',
      ' എന്താണ്',
      ' meaning of',
      ' meaning',
      ' translation of',
      ' translation',
      ' translate',
      ' അർത്ഥം',
      ' മലയാളം',
      ' معنى',
      ' ترجمة',
      ' अर्थ',
      ' शब्दार्थ',
    ];
    
    for (final suffix in suffixTriggers) {
      if (lowerQuery.endsWith(suffix)) {
        return true;
      }
    }

    return false;
  }

  bool _isLibraryKeyword(String word) {
    final lower = word.toLowerCase().trim();
    final keywords = {
      'hour', 'hours', 'time', 'open', 'close', 'when', 'സമയം', 'തുറക്കു', 'അടയ്ക്കു', 'ساعة', 'وقت', 'مفتوح', 'مغلق', 'متى', 'समय', 'कब', 'खुल', 'बंद',
      'policy', 'limit', 'renew', 'rule', 'rules', 'fine', 'day', 'days', 'നിയമം', 'നയം', 'ദിവസം', 'പുതുക്കു', 'പിഴ', 'قانون', 'سياسة', 'يوم', 'تجديد', 'غرامة', 'नियम', 'नीति', 'दिन', 'नवीनीकरण', 'जुर्माना',
      'my', 'loan', 'loans', 'status', 'borrow', 'borrowed', 'overdue', 'account', 'പുസ്തകം', 'വിവരങ്ങൾ', 'അക്കൗണ്ട്', 'كتب', 'كتبي', 'استعارة', 'حسابي', 'تأخير', 'किताब', 'उधार', 'खाता',
      'search', 'find', 'google', 'ഗൂഗിൾ', 'തിരയുക', 'കാണിക്കുക', 'بحث', 'جوجل', 'गूगल', 'खोजें', 'खोज'
    };
    return keywords.contains(lower);
  }

  Future<String> _translateToMalayalam(String word, ChatLanguage lang) async {
    if (word.isEmpty) {
      return _noResultsText[lang] ?? _noResultsText[ChatLanguage.english]!;
    }
    try {
      final encodedWord = Uri.encodeComponent(word);
      final url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=auto&tl=ml&dt=t&q=$encodedWord';
      final response = await http.get(Uri.parse(url));
      
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data != null && data is List && data.isNotEmpty) {
          final firstList = data[0];
          if (firstList is List && firstList.isNotEmpty) {
            final firstElement = firstList[0];
            if (firstElement is List && firstElement.isNotEmpty) {
              final translated = firstElement[0]?.toString().trim();
              if (translated != null && translated.isNotEmpty) {
                final header = _translationHeader[lang] ?? _translationHeader[ChatLanguage.english]!;
                return '$header\n**$word** ➔ **$translated**';
              }
            }
          }
        }
      }
    } catch (_) {}
    
    switch (lang) {
      case ChatLanguage.malayalam:
        return 'ക്ഷമിക്കണം, "$word" എന്ന വാക്കിന്റെ അർത്ഥം കണ്ടെത്താൻ കഴിഞ്ഞില്ല.';
      case ChatLanguage.arabic:
        return 'عذراً، لم نتمكن من العثور على معنى الكلمة "$word".';
      case ChatLanguage.hindi:
        return 'क्षमा करें, शब्द "$word" का अर्थ नहीं मिल सका।';
      case ChatLanguage.english:
        return 'Sorry, could not find the meaning for the word "$word".';
    }
  }
}
