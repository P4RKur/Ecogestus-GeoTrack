import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../app/providers.dart';
import '../../core/api/api_client.dart';

/// Obrigatório depois de um administrador criar a conta ou mudar a palavra-passe
/// (users.must_change_password). Os dados do telemóvel continuam a sincronizar entretanto.
class ChangePasswordScreen extends ConsumerStatefulWidget {
  const ChangePasswordScreen({super.key});

  @override
  ConsumerState<ChangePasswordScreen> createState() => _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends ConsumerState<ChangePasswordScreen> {
  final _form = GlobalKey<FormState>();
  final _current = TextEditingController();
  final _new = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;
  bool _obscure = true;
  String? _error;

  @override
  void dispose() {
    _current.dispose();
    _new.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authProvider.notifier).changePassword(current: _current.text, password: _new.text);
    } on OfflineFailure {
      setState(() => _error = 'Sem ligação. É preciso Internet para mudar a palavra-passe.');
    } on ApiFailure catch (e) {
      setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _logout() async {
    final ok = await ref.read(authProvider.notifier).logout();
    if (!ok && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Há dados por sincronizar: defina a palavra-passe ou sincronize primeiro.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final name = ref.watch(authProvider).value?.user.name ?? '';

    InputDecoration field(String label) => InputDecoration(
          labelText: label,
          prefixIcon: const Icon(Icons.lock_outline),
          suffixIcon: IconButton(
            icon: Icon(_obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined),
            onPressed: () => setState(() => _obscure = !_obscure),
          ),
        );

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Form(
                key: _form,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Image.asset('assets/branding/mark.png', height: 56, semanticLabel: 'EcoGestus GeoTrack'),
                    const SizedBox(height: 16),
                    Text('Defina a sua palavra-passe',
                        textAlign: TextAlign.center, style: t.headlineSmall?.copyWith(fontWeight: FontWeight.w700)),
                    const SizedBox(height: 8),
                    Text(
                      'Olá $name. A palavra-passe que recebeu foi definida pelo administrador. '
                      'Por segurança, escolha uma só sua antes de continuar.',
                      textAlign: TextAlign.center,
                      style: t.bodyMedium,
                    ),
                    const SizedBox(height: 28),
                    TextFormField(
                      controller: _current,
                      obscureText: _obscure,
                      autofillHints: const [AutofillHints.password],
                      textInputAction: TextInputAction.next,
                      decoration: field('Palavra-passe que recebeu'),
                      validator: (v) => (v == null || v.isEmpty) ? 'Indique a palavra-passe atual' : null,
                    ),
                    const SizedBox(height: 16),
                    TextFormField(
                      controller: _new,
                      obscureText: _obscure,
                      autofillHints: const [AutofillHints.newPassword],
                      textInputAction: TextInputAction.next,
                      decoration: field('Nova palavra-passe').copyWith(helperText: 'Mínimo 8 caracteres'),
                      validator: (v) {
                        if (v == null || v.length < 8) return 'Mínimo 8 caracteres';
                        if (v == _current.text) return 'Tem de ser diferente da atual';
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),
                    TextFormField(
                      controller: _confirm,
                      obscureText: _obscure,
                      onFieldSubmitted: (_) => _submit(),
                      decoration: field('Confirmar nova palavra-passe'),
                      validator: (v) => v != _new.text ? 'Não coincide com a nova palavra-passe' : null,
                    ),
                    if (_error != null) ...[
                      const SizedBox(height: 16),
                      Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                    ],
                    const SizedBox(height: 28),
                    FilledButton(
                      onPressed: _busy ? null : _submit,
                      child: _busy
                          ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2.5))
                          : const Text('GUARDAR E CONTINUAR'),
                    ),
                    const SizedBox(height: 8),
                    TextButton(onPressed: _busy ? null : _logout, child: const Text('Sair')),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
