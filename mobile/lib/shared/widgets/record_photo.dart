import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../app/providers.dart';
import '../../core/db/app_database.dart';
import '../../core/media/photo_storage.dart';

/// Endereço temporário de uma foto no servidor (pedido uma vez por foto e tamanho, enquanto o ecrã estiver aberto).
final _photoUrlProvider = FutureProvider.autoDispose.family<String, (String, bool)>(
    (ref, key) => ref.watch(apiClientProvider).photoUrl(key.$1, thumb: key.$2));

/// Mostra o original guardado no telemóvel; se já não existir (foto de um colega, ou enviada há mais de 30 dias),
/// mostra a do servidor quando houver rede.
class RecordPhoto extends ConsumerWidget {
  const RecordPhoto({super.key, required this.photo, this.thumb = false, this.fit = BoxFit.cover, this.cacheWidth});

  final Photo photo;
  final bool thumb;
  final BoxFit fit;
  final int? cacheWidth;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final local = photo.localPath == null ? null : PhotoStorage.file(photo.localPath!);
    if (local != null && local.existsSync()) {
      return Image.file(local, fit: fit, cacheWidth: cacheWidth);
    }

    final placeholder = Container(
      color: Theme.of(context).colorScheme.surfaceContainerHighest,
      alignment: Alignment.center,
      padding: const EdgeInsets.all(12),
      child: Text(photo.uploaded ? 'Fotografia no servidor\n(sem rede)' : 'Fotografia ainda não enviada',
          textAlign: TextAlign.center),
    );
    if (!photo.uploaded) return placeholder;

    return ref.watch(_photoUrlProvider((photo.uuid, thumb))).when(
          data: (url) => Image.network(url, fit: fit, cacheWidth: cacheWidth, errorBuilder: (_, _, _) => placeholder),
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (_, _) => placeholder,
        );
  }
}
