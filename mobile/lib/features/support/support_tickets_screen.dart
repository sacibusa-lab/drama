import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../core/models.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class SupportTicketsScreen extends ConsumerStatefulWidget {
  const SupportTicketsScreen({super.key});

  @override
  ConsumerState<SupportTicketsScreen> createState() => _SupportTicketsScreenState();
}

class _SupportTicketsScreenState extends ConsumerState<SupportTicketsScreen> {
  List<SupportTicket> _tickets = const [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final page = await ref.read(apiServiceProvider).fetchTickets();
      if (!mounted) return;
      setState(() {
        _tickets = page.items;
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

  Future<void> _create(String Function(String, {Map<String, String>? args}) t) async {
    final subject = TextEditingController();
    final message = TextEditingController();
    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (sheetContext) => Padding(
        padding: EdgeInsets.fromLTRB(20, 0, 20, MediaQuery.of(sheetContext).viewInsets.bottom + 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(t('new_ticket'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
            const SizedBox(height: 14),
            TextField(controller: subject, decoration: InputDecoration(labelText: t('subject'))),
            const SizedBox(height: 12),
            TextField(controller: message, maxLines: 4, decoration: InputDecoration(labelText: t('message'))),
            const SizedBox(height: 16),
            FilledButton(
              onPressed: () async {
                if (subject.text.trim().isEmpty || message.text.trim().isEmpty) return;
                try {
                  await ref.read(apiServiceProvider).createTicket(subject: subject.text.trim(), message: message.text.trim());
                  if (!mounted) return;
                  Navigator.of(context).pop(true);
                } on ApiException catch (error) {
                  if (mounted) AppSnack.show(context, error.message);
                }
              },
              child: Text(t('send')),
            ),
          ],
        ),
      ),
    );
    if (created == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    return Scaffold(
      appBar: AppBar(
        title: Text(t('support_tickets'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
        actions: [IconButton(icon: const Icon(Icons.add_rounded), onPressed: () => _create(t))],
      ),
      body: _loading
          ? const LoadingView()
          : _error != null
              ? AppErrorView(message: _error!, retryLabel: t('retry'), onRetry: _load)
              : _tickets.isEmpty
                  ? EmptyState(icon: Icons.support_agent_rounded, title: t('no_tickets'), subtitle: t('no_tickets_desc'))
                  : RefreshIndicator(
                      onRefresh: _load,
                      child: ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: _tickets.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          final ticket = _tickets[index];
                          return InkWell(
                            borderRadius: BorderRadius.circular(14),
                            onTap: () async {
                              await context.push('/support/${ticket.id}');
                              _load();
                            },
                            child: Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(color: const Color(0xFF15151F), borderRadius: BorderRadius.circular(14)),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Expanded(child: Text(ticket.subject, style: const TextStyle(fontWeight: FontWeight.w600))),
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                        decoration: BoxDecoration(
                                          color: ticket.status == 'open' ? const Color(0xFF14361F) : const Color(0xFF22222E),
                                          borderRadius: BorderRadius.circular(10),
                                        ),
                                        child: Text(
                                          ticket.status == 'open' ? t('ticket_open') : t('ticket_closed'),
                                          style: TextStyle(fontSize: 11, color: ticket.status == 'open' ? const Color(0xFF4ADE80) : const Color(0xFF9A9AAB)),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 6),
                                  Text(ticket.lastMessage, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: Color(0xFF9A9AAB))),
                                  const SizedBox(height: 6),
                                  Text('#${ticket.id} · ${formatRelative(ticket.lastMessageAt ?? ticket.createdAt)}', style: const TextStyle(fontSize: 11.5, color: Color(0xFF6E6E80))),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
      floatingActionButton: FloatingActionButton(
        onPressed: () => _create(t),
        child: const Icon(Icons.add_rounded),
      ),
    );
  }
}
