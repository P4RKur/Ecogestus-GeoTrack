import 'dart:io';

import 'package:crypto/crypto.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

class StoredPhoto {
  const StoredPhoto({required this.path, required this.sha256, this.width, this.height});

  final String path;
  final String sha256;
  final int? width;
  final int? height;
}

/// Guarda fotografias na pasta de documentos da app (o sistema não a limpa,
/// ao contrário da cache). O ficheiro só é apagado depois de o servidor confirmar o upload.
class PhotoStorage {
  static Future<Directory> _root() async {
    final dir = Directory(p.join((await getApplicationDocumentsDirectory()).path, 'photos'));
    return dir.create(recursive: true);
  }

  /// Comprime a captura da câmara (~1440 px no lado menor, JPEG 80 ≈ 300–500 KB) e grava-a.
  static Future<StoredPhoto> saveCapture({
    required String sourcePath,
    required String recordUuid,
    required String photoUuid,
  }) async {
    final dir = await Directory(p.join((await _root()).path, recordUuid)).create(recursive: true);
    final target = p.join(dir.path, '$photoUuid.jpg');

    final out = await FlutterImageCompress.compressAndGetFile(
      sourcePath,
      target,
      minWidth: 1440,
      minHeight: 1440,
      quality: 80,
      keepExif: true,
    );

    final file = out != null ? File(out.path) : await File(sourcePath).copy(target);
    final bytes = await file.readAsBytes();
    final size = _jpegSize(bytes);

    try {
      if (sourcePath != target) await File(sourcePath).delete();
    } catch (_) {}

    return StoredPhoto(path: file.path, sha256: sha256.convert(bytes).toString(), width: size?.$1, height: size?.$2);
  }

  static Future<void> deleteRecordFolder(String recordUuid) async {
    final dir = Directory(p.join((await _root()).path, recordUuid));
    if (await dir.exists()) await dir.delete(recursive: true);
  }

  /// Lê largura/altura do cabeçalho JPEG (SOF0/SOF2) sem descodificar a imagem.
  static (int, int)? _jpegSize(List<int> b) {
    var i = 2;
    while (i + 9 < b.length) {
      if (b[i] != 0xFF) return null;
      final marker = b[i + 1];
      final len = (b[i + 2] << 8) + b[i + 3];
      if (marker == 0xC0 || marker == 0xC2) {
        final h = (b[i + 5] << 8) + b[i + 6];
        final w = (b[i + 7] << 8) + b[i + 8];
        return (w, h);
      }
      i += 2 + len;
    }
    return null;
  }
}
