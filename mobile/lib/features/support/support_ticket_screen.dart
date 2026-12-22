import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class SupportTicketScreen extends ConsumerStatefulWidget {
  const SupportTicketScreen({super.key, required this.ticketId});

  final int ticketId;

  @override
  ConsumerState<SupportTicketScreen> createState() => _SupportTicketScreenState();
}

class _SupportTicketScreenState extends ConsumerState<SupportTicketScreen> {
  SupportTicketDetail? _ticket;
  String? _error;
  bool _loading = true;
  bool _sending = false;
  final _message = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _message.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _ticket == null;
      _error = null;
    });
    try {
      final ticket = await ref.read(apiServiceProvider).fetchTicket(widget.ticketId);
      if (!mounted) return;
      setState(() {
        _ticket = ticket;
        _loading = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.message;
        _loading = false;
      });
    }
  }

  Future<void> _send() async {
    if (_message.text.trim().isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      await ref.read(apiServiceProvider).replyTicket(widget.ticketId, _message.text.trim());
      _message.clear();
      await _load();
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final ticket = _ticket;
    return Scaffold(
      appBar: AppBar(title: Text(ticket?.subject ?? t('support_tickets'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700))),
      body: _loading
          ? const LoadingView()
          : ticket == null
              ? AppErrorView(message: _error ?? '', retryLabel: t('retry'), onRetry: _load)
              : Column(
                  children: [
                    Expanded(
                      child: ListView.builder(
                        padding: const EdgeInsets.all(16),
                        itemCount: ticket.messages.length,
                        itemBuilder: (context, index) {
                          final message = ticket.messages[index];
                          final alignEnd = !message.isSupport;
                          return Align(
                            alignment: alignEnd ? Alignment.centerRight : Alignment.centerLeft,
                            child: Container(
                              margin: const EdgeInsets.only(bottom: 10),
                              constraints: BoxConstraints(maxWidth: MediaQuery.of(context).size.width * 0.78),
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: alignEnd ? Theme.of(context).colorScheme.primary.withValues(alpha: 0.22) : const Color(0xFF191925),
                                borderRadius: BorderRadius.circular(14),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(message.body, style: const TextStyle(fontSize: 13.5, height: 1.4)),
                                  const SizedBox(height: 4),
                                  Text(formatRelative(message.createdAt), style: const TextStyle(fontSize: 10.5, color: Color(0xFF9A9AAB))),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
                    if (ticket.status == 'open')
                      SafeArea(
                        top: false,
                        child: Padding(
                          padding: const EdgeInsets.fromLTRB(12, 6, 12, 10),
                          child: Row(
                            children: [
                              Expanded(
                                child: TextField(
                                  controller: _message,
                                  minLines: 1,
                                  maxLines: 4,
                                  decoration: InputDecoration(hintText: t('type_message'), contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12)),
                                ),
                              ),
                              const SizedBox(width: 8),
                              IconButton.filled(onPressed: _sending ? null : _send, icon: const Icon(Icons.send_rounded)),
                            ],
                          ),
                        ),
                      )
                    else
                      Padding(
                        padding: const EdgeInsets.all(14),
                        child: Text(t('ticket_closed'), style: const TextStyle(color: Color(0xFF9A9AAB))),
                      ),
                  ],
                ),
    );
  }
}
