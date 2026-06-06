import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../services/ai_chatbot_service.dart';

class ChatMessage {
  final String text;
  final bool isUser;
  final DateTime timestamp;

  ChatMessage({
    required this.text,
    required this.isUser,
    required this.timestamp,
  });
}

class AIChatbotScreen extends StatefulWidget {
  const AIChatbotScreen({super.key});

  @override
  State<AIChatbotScreen> createState() => _AIChatbotScreenState();
}

class _AIChatbotScreenState extends State<AIChatbotScreen> {
  final _chatbotService = AIChatbotService();
  final _textController = TextEditingController();
  final _scrollController = ScrollController();
  
  final List<ChatMessage> _messages = [];
  bool _isTyping = false;
  String _internalMemberId = '';
  ChatLanguage _selectedLanguage = ChatLanguage.english;

  @override
  void initState() {
    super.initState();
    _loadMemberId();
    // Welcome message
    _messages.add(
      ChatMessage(
        text: '👋 Hello! I am your **IHSA Library AI Assistant**.\n\n'
            'I can help you with:\n'
            '• Finding the Malayalam meaning of any word (try: *"meaning book"* or simply *"book"*)\n'
            '• Searching our catalog (try: *"search Python"*)\n'
            '• Checking library hours (try: *"hours"*)\n'
            '• Understanding borrowing rules (try: *"policies"*)\n'
            '• Checking your borrowed books (try: *"my status"*)\n'
            '• Searching Google for details on any book (try: *"google Harry Potter"*)\n\n'
            'Select one of the suggestion chips below or type a query to get started.',
        isUser: false,
        timestamp: DateTime.now(),
      ),
    );
  }

  @override
  void dispose() {
    _textController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _loadMemberId() async {
    final prefs = await SharedPreferences.getInstance();
    if (mounted) {
      setState(() {
        _internalMemberId = prefs.getString('member_internal_id') ?? '';
      });
    }
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollController.hasClients) {
        _scrollController.animateTo(
          _scrollController.position.maxScrollExtent,
          duration: const Duration(milliseconds: 300),
          curve: Curves.easeOut,
        );
      }
    });
  }

  void _changeLanguage(ChatLanguage lang) {
    if (_selectedLanguage == lang) return;
    setState(() {
      _selectedLanguage = lang;
      _messages.clear();
      String welcomeText = '';
      switch (lang) {
        case ChatLanguage.malayalam:
          welcomeText = '👋 ഹലോ! ഞാൻ നിങ്ങളുടെ **IHSA ലൈബ്രറി AI അസിസ്റ്റന്റാണ്**.\n\n'
              'എനിക്ക് നിങ്ങളെ സഹായിക്കാനാകും:\n'
              '• വാക്കുകളുടെ മലയാളം അർത്ഥം കണ്ടെത്താൻ (*"അർത്ഥം book"* അല്ലെങ്കിൽ *"book"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
              '• കാറ്റലോഗ് പരിശോധിക്കാൻ (*"തിരയുക Python"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
              '• ലൈബ്രറി സമയം അറിയാൻ (*"സമയം"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
              '• ലൈബ്രറി നിയമങ്ങൾ അറിയാൻ (*"നിയമങ്ങൾ"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
              '• നിങ്ങളുടെ അക്കൗണ്ട് അറിയാൻ (*"എന്റെ വിവരങ്ങൾ"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n'
              '• ഗൂഗിളിൽ നിന്ന് പുസ്തക വിവരങ്ങൾ തിരയാൻ (*"ഗൂഗിൾ Harry Potter"* എന്ന് ടൈപ്പ് ചെയ്യുക)\n\n'
              'ആരംഭിക്കുന്നതിനായി താഴെയുള്ള നിർദ്ദേശങ്ങൾ തിരഞ്ഞെടുക്കുക അല്ലെങ്കിൽ ടൈപ്പ് ചെയ്യുക.';
          break;
        case ChatLanguage.arabic:
          welcomeText = '👋 مرحباً! أنا **مساعد الذكاء الاصطناعي لمكتبة IHSA**.\n\n'
              'يمكنني مساعدتك في:\n'
              '• ترجمة الكلمات إلى الماليالامية (اكتب: *"meaning book"*)\n'
              '• البحث في الفهرس (اكتب: *"بحث Python"*)\n'
              '• التحقق من أوقات عمل المكتبة (اكتب: *"الوقت"*)\n'
              '• فهم قواعد الاستعارة (اكتب: *"القوانين"*)\n'
              '• معرفة كتبك المستعارة (اكتب: *"حسابي"*)\n'
              '• البحث في Google عن تفاصيل أي كتاب (اكتب: *"جوجل Harry Potter"*)\n\n'
              'اختر أحد الاقتراحات أدناه أو اكتب سؤالك للبدء.';
          break;
        case ChatLanguage.hindi:
          welcomeText = '👋 नमस्ते! मैं आपका **IHSA लाइब्रेरी AI सहायक** हूँ।\n\n'
              'मैं आपकी सहायता कर सकता हूँ:\n'
              '• शब्दों का मलयालम अर्थ जानने के लिए (लिखें: *"meaning book"*)\n'
              '• हमारी कैटलॉग में खोज (लिखें: *"खोज Python"*)\n'
              '• लाइब्रेरी समय जानने के लिए (लिखें: *"समय"*)\n'
              '• उधार नियमों को समझने के लिए (लिखें: *"नियम"*)\n'
              '• अपनी उधार ली गई पुस्तकों की जांच (लिखें: *"स्थिति"*)\n'
              '• किसी भी पुस्तक के लिए Google खोजें (लिखें: *"गूगल Harry Potter"*)\n\n'
              'शुरू करने के लिए नीचे दिए गए सुझावों में से किसी एक को चुनें या टाइप करें।';
          break;
        case ChatLanguage.english:
          welcomeText = '👋 Hello! I am your **IHSA Library AI Assistant**.\n\n'
              'I can help you with:\n'
              '• Finding the Malayalam meaning of any word (try: *"meaning book"* or simply *"book"*)\n'
              '• Searching our catalog (try: *"search Python"*)\n'
              '• Checking library hours (try: *"hours"*)\n'
              '• Understanding borrowing rules (try: *"policies"*)\n'
              '• Checking your borrowed books (try: *"my status"*)\n'
              '• Searching Google for details on any book (try: *"google Harry Potter"*)\n\n'
              'Select one of the suggestion chips below or type a query to get started.';
      }
      _messages.add(
        ChatMessage(
          text: welcomeText,
          isUser: false,
          timestamp: DateTime.now(),
        ),
      );
    });
  }

  Future<void> _handleSubmitted(String text) async {
    if (text.trim().isEmpty) return;
    _textController.clear();

    final userMessage = ChatMessage(
      text: text,
      isUser: true,
      timestamp: DateTime.now(),
    );

    setState(() {
      _messages.add(userMessage);
      _isTyping = true;
    });
    _scrollToBottom();

    // Simulate small latency for premium feels
    await Future.delayed(const Duration(milliseconds: 800));

    try {
      final responseText = await _chatbotService.getBotResponse(text, _internalMemberId, _selectedLanguage);
      final botMessage = ChatMessage(
        text: responseText,
        isUser: false,
        timestamp: DateTime.now(),
      );

      if (mounted) {
        setState(() {
          _messages.add(botMessage);
          _isTyping = false;
        });
        _scrollToBottom();
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _messages.add(
            ChatMessage(
              text: 'Sorry, I ran into an error processing that: $e',
              isUser: false,
              timestamp: DateTime.now(),
            ),
          );
          _isTyping = false;
        });
        _scrollToBottom();
      }
    }
  }

  Widget _buildMessageBubble(ChatMessage msg, ThemeData theme) {
    final isDark = theme.brightness == Brightness.dark;
    
    return Align(
      alignment: msg.isUser ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.symmetric(vertical: 6.0),
        padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 12.0),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.of(context).size.width * 0.75,
        ),
        decoration: BoxDecoration(
          color: msg.isUser
              ? theme.colorScheme.primary
              : (isDark ? Colors.grey[850] : Colors.grey[100]),
          borderRadius: BorderRadius.only(
            topLeft: const Radius.circular(16),
            topRight: const Radius.circular(16),
            bottomLeft: msg.isUser ? const Radius.circular(16) : Radius.zero,
            bottomRight: msg.isUser ? Radius.zero : const Radius.circular(16),
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.05),
              blurRadius: 4,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              msg.text,
              style: TextStyle(
                color: msg.isUser
                    ? theme.colorScheme.onPrimary
                    : (isDark ? Colors.white : Colors.black87),
                fontSize: 14,
                height: 1.4,
              ),
            ),
            const SizedBox(height: 4),
            Align(
              alignment: Alignment.bottomRight,
              child: Text(
                '${msg.timestamp.hour.toString().padLeft(2, '0')}:${msg.timestamp.minute.toString().padLeft(2, '0')}',
                style: TextStyle(
                  color: msg.isUser
                      ? theme.colorScheme.onPrimary.withValues(alpha: 0.6)
                      : Colors.grey,
                  fontSize: 10,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildLangChip(ChatLanguage lang, String label) {
    final isSelected = _selectedLanguage == lang;
    return Padding(
      padding: const EdgeInsets.only(right: 6.0),
      child: ChoiceChip(
        label: Text(label, style: const TextStyle(fontSize: 12)),
        selected: isSelected,
        onSelected: (val) {
          if (val) _changeLanguage(lang);
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    
    List<String> presetSuggestions;
    switch (_selectedLanguage) {
      case ChatLanguage.malayalam:
        presetSuggestions = [
          'സമയം?',
          'നിയമങ്ങൾ?',
          'എന്റെ പുസ്തകങ്ങൾ?',
          'തിരയുക Python',
        ];
        break;
      case ChatLanguage.arabic:
        presetSuggestions = [
          'أوقات العمل؟',
          'كتبي المستعارة؟',
          'قواعد الاستعارة؟',
          'بحث Python',
        ];
        break;
      case ChatLanguage.hindi:
        presetSuggestions = [
          'समय?',
          'नियम?',
          'मेरी किताबें?',
          'खोज Python',
        ];
        break;
      case ChatLanguage.english:
        presetSuggestions = [
          'What are the library hours?',
          'Do I have any books checked out?',
          'What is the borrowing limit?',
          'Search Python books',
        ];
    }

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            CircleAvatar(
              radius: 18,
              backgroundColor: theme.colorScheme.primaryContainer,
              child: Icon(Icons.smart_toy_rounded, color: theme.colorScheme.primary, size: 20),
            ),
            const SizedBox(width: 10),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Library Assistant', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                Row(
                  children: [
                    Container(
                      width: 8,
                      height: 8,
                      decoration: const BoxDecoration(
                        color: Colors.green,
                        shape: BoxShape.circle,
                      ),
                    ),
                    const SizedBox(width: 4),
                    const Text('Online', style: TextStyle(fontSize: 11, color: Colors.green, fontWeight: FontWeight.bold)),
                  ],
                ),
              ],
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.delete_sweep_rounded),
            tooltip: 'Clear Chat',
            onPressed: () {
              setState(() {
                _messages.clear();
                String clearMsg = '';
                switch (_selectedLanguage) {
                  case ChatLanguage.malayalam:
                    clearMsg = 'ചരിത്രം മായ്‌ച്ചു. എങ്ങനെ സഹായിക്കണം?';
                    break;
                  case ChatLanguage.arabic:
                    clearMsg = 'تم مسح السجل. كيف يمكنني مساعدتك؟';
                    break;
                  case ChatLanguage.hindi:
                    clearMsg = 'इतिहास साफ़ कर दिया गया है। मैं कैसे मदद करूँ?';
                    break;
                  case ChatLanguage.english:
                    clearMsg = 'Chat history cleared. How can I help you now?';
                }
                _messages.add(
                  ChatMessage(
                    text: clearMsg,
                    isUser: false,
                    timestamp: DateTime.now(),
                  ),
                );
              });
            },
          ),
        ],
      ),
      body: SafeArea(
        child: Column(
          children: [
            // Language selector bar
            Container(
              padding: const EdgeInsets.symmetric(vertical: 8.0, horizontal: 16.0),
              color: theme.colorScheme.surfaceContainerLow,
              child: Row(
                children: [
                  const Icon(Icons.translate_rounded, size: 18),
                  const SizedBox(width: 8),
                  Text('Language:', style: theme.textTheme.bodyMedium?.copyWith(fontWeight: FontWeight.bold)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: SingleChildScrollView(
                      scrollDirection: Axis.horizontal,
                      child: Row(
                        children: [
                          _buildLangChip(ChatLanguage.english, 'English 🇬🇧'),
                          _buildLangChip(ChatLanguage.malayalam, 'മലയാളം 🇮🇳'),
                          _buildLangChip(ChatLanguage.arabic, 'العربية 🇦🇪'),
                          _buildLangChip(ChatLanguage.hindi, 'हिंदी 🇮🇳'),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),

            // Chat message list
            Expanded(
              child: ListView.builder(
                controller: _scrollController,
                padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 10.0),
                itemCount: _messages.length,
                itemBuilder: (context, index) {
                  return _buildMessageBubble(_messages[index], theme);
                },
              ),
            ),

            // Typing Indicator
            if (_isTyping)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
                child: Align(
                  alignment: Alignment.centerLeft,
                  child: Row(
                    children: [
                      CircleAvatar(
                        radius: 12,
                        backgroundColor: theme.colorScheme.primaryContainer,
                        child: Icon(Icons.smart_toy_rounded, color: theme.colorScheme.primary, size: 14),
                      ),
                      const SizedBox(width: 8),
                      const TypingIndicator(),
                    ],
                  ),
                ),
              ),

            // Suggestion chips
            if (!_isTyping)
              Container(
                height: 48,
                padding: const EdgeInsets.symmetric(vertical: 4.0),
                child: ListView.builder(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.symmetric(horizontal: 16.0),
                  itemCount: presetSuggestions.length,
                  itemBuilder: (context, idx) {
                    final suggestion = presetSuggestions[idx];
                    return Padding(
                      padding: const EdgeInsets.only(right: 8.0),
                      child: ActionChip(
                        label: Text(suggestion),
                        onPressed: () => _handleSubmitted(suggestion),
                        backgroundColor: theme.colorScheme.surfaceContainerHighest,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(20),
                        ),
                      ),
                    );
                  },
                ),
              ),

            // Input Bar
            Padding(
              padding: const EdgeInsets.all(12.0),
              child: Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _textController,
                      decoration: InputDecoration(
                        hintText: _selectedLanguage == ChatLanguage.malayalam
                            ? 'ചോദിക്കുക: സമയം, നിയമങ്ങൾ, പുസ്തകം തിരയുക...'
                            : _selectedLanguage == ChatLanguage.arabic
                                ? 'اسأل عن الأوقات، القوانين، أو ابحث...'
                                : _selectedLanguage == ChatLanguage.hindi
                                    ? 'समय, नियम या पुस्तक खोज के बारे में पूछें...'
                                    : 'Ask about hours, policies, or search books...',
                        hintStyle: const TextStyle(fontSize: 14),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(24),
                          borderSide: BorderSide(color: theme.colorScheme.outlineVariant),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(24),
                          borderSide: BorderSide(color: theme.colorScheme.primary, width: 1.5),
                        ),
                      ),
                      textInputAction: TextInputAction.send,
                      onSubmitted: _handleSubmitted,
                    ),
                  ),
                  const SizedBox(width: 8),
                  IconButton.filled(
                    onPressed: () => _handleSubmitted(_textController.text),
                    icon: const Icon(Icons.send_rounded),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// Bouncing Dot Typing Indicator
class TypingIndicator extends StatefulWidget {
  const TypingIndicator({super.key});

  @override
  State<TypingIndicator> createState() => _TypingIndicatorState();
}

class _TypingIndicatorState extends State<TypingIndicator> with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Widget _buildDot(int index) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        final delay = index * 0.2;
        final value = (_controller.value - delay).clamp(0.0, 1.0);
        double dy = 0.0;
        if (value > 0.0 && value < 0.5) {
          dy = -4.0 * (value / 0.5);
        } else if (value >= 0.5 && value < 1.0) {
          dy = -4.0 * (1.0 - (value - 0.5) / 0.5);
        }

        return Transform.translate(
          offset: Offset(0, dy),
          child: Container(
            margin: const EdgeInsets.symmetric(horizontal: 2.0),
            width: 6,
            height: 6,
            decoration: BoxDecoration(
              color: Theme.of(context).colorScheme.primary,
              shape: BoxShape.circle,
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        _buildDot(0),
        _buildDot(1),
        _buildDot(2),
      ],
    );
  }
}
