import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

import '../../core/api_client.dart';
import '../../core/state.dart';
import '../../widgets/ui.dart';

class AccountScreen extends ConsumerStatefulWidget {
  const AccountScreen({super.key});

  @override
  ConsumerState<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends ConsumerState<AccountScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _name;
  late final TextEditingController _email;
  late final TextEditingController _phone;
  bool _saving = false;
  bool _uploading = false;

  @override
  void initState() {
    super.initState();
    final user = ref.read(sessionProvider).user;
    _name = TextEditingController(text: user?.name ?? '');
    _email = TextEditingController(text: user?.email ?? '');
    _phone = TextEditingController(text: user?.phone ?? '');
  }

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _save(String Function(String, {Map<String, String>? args}) t) async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _saving = true);
    try {
      final user = await ref.read(apiServiceProvider).updateProfile(name: _name.text.trim(), email: _email.text.trim(), phone: _phone.text.trim());
      await ref.read(sessionProvider.notifier).setUser(user);
      if (mounted) AppSnack.show(context, t('profile_updated'));
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _pickAvatar(String Function(String, {Map<String, String>? args}) t) async {
    final picker = ImagePicker();
    final file = await picker.pickImage(source: ImageSource.gallery, maxWidth: 1024, imageQuality: 85);
    if (file == null) return;
    setState(() => _uploading = true);
    try {
      final user = await ref.read(apiServiceProvider).uploadAvatar(file.path);
      await ref.read(sessionProvider.notifier).setUser(user);
      if (mounted) AppSnack.show(context, t('avatar_updated'));
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    } finally {
      if (mounted) setState(() => _uploading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = ref.watch(l10nProvider).t;
    final user = ref.watch(sessionProvider).user;
    return Scaffold(
      appBar: AppBar(title: Text(t('account'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
      body: user == null
          ? const SizedBox.shrink()
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Center(
                  child: Stack(
                    alignment: Alignment.bottomRight,
                    children: [
                      CircleAvatar(
                        radius: 44,
                        backgroundColor: const Color(0xFF232332),
                        backgroundImage: user.avatarUrl.isNotEmpty ? NetworkImage(user.avatarUrl) : null,
                        child: const Icon(Icons.person_rounded, size: 40),
                      ),
                      if (_uploading)
                        const Positioned.fill(child: Center(child: CircularProgressIndicator(strokeWidth: 2)))
                      else
                        GestureDetector(
                          onTap: () => _pickAvatar(t),
                          child: Container(
                            padding: const EdgeInsets.all(6),
                            decoration: BoxDecoration(color: Theme.of(context).colorScheme.primary, shape: BoxShape.circle),
                            child: const Icon(Icons.camera_alt_rounded, size: 16),
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 8),
                Center(child: Text('@${user.username} · ${user.userCode}', style: const TextStyle(color: Color(0xFF9A9AAB), fontSize: 12.5))),
                const SizedBox(height: 22),
                Form(
                  key: _formKey,
                  child: Column(
                    children: [
                      TextFormField(
                        controller: _name,
                        decoration: InputDecoration(labelText: t('name')),
                        validator: (value) => (value == null || value.trim().isEmpty) ? t('field_required') : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _email,
                        keyboardType: TextInputType.emailAddress,
                        decoration: InputDecoration(labelText: t('email')),
                        validator: (value) => (value == null || !value.contains('@')) ? t('invalid_email') : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _phone,
                        keyboardType: TextInputType.phone,
                        decoration: InputDecoration(labelText: t('phone')),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 20),
                FilledButton(
                  onPressed: _saving ? null : () => _save(t),
                  child: _saving ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t('save')),
                ),
                const SizedBox(height: 26),
                OutlinedButton.icon(
                  onPressed: () => _deleteAccount(t),
                  style: OutlinedButton.styleFrom(foregroundColor: const Color(0xFFEF4444)),
                  icon: const Icon(Icons.delete_outline_rounded),
                  label: Text(t('delete_account')),
                ),
              ],
            ),
    );
  }

  Future<void> _deleteAccount(String Function(String, {Map<String, String>? args}) t) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(t('delete_account')),
        content: Text(t('delete_account_confirm')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(t('app_cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFEF4444)),
            onPressed: () => Navigator.pop(context, true),
            child: Text(t('delete_account')),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      await ref.read(apiServiceProvider).deleteAccount();
      await ref.read(sessionProvider.notifier).logout();
      if (mounted) context.go('/home');
    } on ApiException catch (error) {
      if (mounted) AppSnack.show(context, error.message);
    }
  }
}
