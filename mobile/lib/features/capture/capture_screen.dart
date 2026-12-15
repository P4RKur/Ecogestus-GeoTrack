import 'dart:convert';
import 'dart:io';

import 'package:camera/camera.dart';
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:latlong2/latlong.dart';
import 'package:uuid/uuid.dart';

import '../../app/providers.dart';
import '../../core/db/app_database.dart';
import '../../core/db/records_repository.dart';
import '../../core/forms/form_schema.dart';
import '../../core/location/gps_service.dart';
import '../../core/media/photo_storage.dart';
import '../../shared/widgets/geo_map.dart';
import '../forms/dynamic_form.dart';
import 'gps_quality.dart';

/// Fluxo de novo registo: Fotografar → Confirmar localização → Preencher → Guardar.
/// Tudo local; nunca depende de Internet.
class CaptureScreen extends ConsumerStatefulWidget {
  const CaptureScreen({super.key, required this.projectUuid});

  final String projectUuid;

  @override
  ConsumerState<CaptureScreen> createState() => _CaptureScreenState();
}

class _CaptureScreenState extends ConsumerState<CaptureScreen> {
  final _recordUuid = const Uuid().v7();
  late final _gps = GpsService(ref.read(locationHubProvider));
  final _photos = <DraftPhoto>[];

  int _step = 0;
  GpsFix? _fix;
  Project? _project;
  FormSchema? _schema;
  FormVersion? _form;
  Map<String, dynamic> _settings = const {};
  Map<String, dynamic> _data = {};

  /// Valores por omissão das obrigatórias (FormDefaults): um registo só com eles conta como "por preencher".
  Map<String, dynamic> _defaults = const {};
  Map<String, String> _errors = {};
  bool _saving = false;
  GpsAvailability? _gpsAvailability;

  double get _good => (_settings['gps_good_accuracy_m'] as num?)?.toDouble() ?? 10;
  double get _max => (_settings['gps_max_accuracy_m'] as num?)?.toDouble() ?? 25;
  int get _maxPhotos => (_settings['max_photos'] as num?)?.toInt() ?? 10;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final db = ref.read(databaseProvider);
    final project = await (db.select(db.projects)..where((p) => p.uuid.equals(widget.projectUuid))).getSingle();
    final form = await db.currentForm(widget.projectUuid);
    final availability = await _gps.ensurePermission();
    if (availability == GpsAvailability.ok) _gps.start();

    setState(() {
      _project = project;
      _settings = decodeJson(project.settingsJson);
      _form = form;
      _schema = form == null ? null : FormSchema.fromJson(decodeJson(form.schemaJson));
      if (_schema != null) {
        _defaults = FormDefaults.forNewRecord(_schema!);
        _data = Map.of(_defaults);
      }
      _gpsAvailability = availability;
    });
  }

  @override
  void dispose() {
    _gps.dispose();
    super.dispose();
  }

  // ---------------------------------------------------------------- fotos

  Future<void> _onPhoto(XFile shot) async {
    final photoUuid = const Uuid().v7();
    final firstPhoto = _photos.isEmpty;

    // A localização do registo fica fixada na primeira foto.
    if (firstPhoto && _fix == null && _gpsAvailability == GpsAvailability.ok) {
      _fix = await _gps.bestFix(goodAccuracy: _good, maxWait: const Duration(seconds: 8));
    }

    final stored = await PhotoStorage.saveCapture(
      sourcePath: shot.path,
      recordUuid: _recordUuid,
      photoUuid: photoUuid,
    );
    if (!mounted) return;
    setState(() => _photos.add(DraftPhoto(uuid: photoUuid, stored: stored, capturedAt: DateTime.now(), fix: _gps.best)));
  }

  Future<void> _removePhoto(DraftPhoto p) async {
    setState(() => _photos.remove(p));
    try {
      await File(p.stored.path).delete();
    } catch (_) {}
  }

  // ---------------------------------------------------------------- guardar

  Future<void> _save({required bool complete}) async {
    final schema = _schema!;
    const validator = FormValidator();
    final errors = validator.validate(schema, _data, requireComplete: complete);
    if (errors.isNotEmpty) {
      setState(() => _errors = errors);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Faltam ${errors.length} campo(s) obrigatório(s).')),
      );
      return;
    }

    if (!await _confirmNotDuplicate()) return;

    setState(() => _saving = true);
    final session = ref.read(authProvider).value!;
    try {
      await ref.read(recordsRepositoryProvider).createRecord(
            uuid: _recordUuid,
            project: _project!,
            formVersion: _form!.version,
            userUuid: session.user.uuid,
            userName: session.user.name,
            userInitials: session.user.initials,
            fix: _fix,
            formData: validator.normalize(schema, _data),
            complete: complete,
            photos: _photos,
          );
    } catch (_) {
      // ex.: telemóvel sem espaço. Nada se perde: as fotos e as respostas ficam no ecrã para tentar de novo.
      if (!mounted) return;
      setState(() => _saving = false);
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('Não foi possível guardar o registo. Verifique o espaço livre no telemóvel e tente de novo.'),
        duration: Duration(seconds: 6),
      ));
      return;
    }

    // Envia assim que houver rede; se não houver, fica na fila.
    ref.read(syncProvider.notifier).syncNow();

    if (!mounted) return;
    final router = GoRouter.of(context);
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(
        content: Text(complete ? 'Registo guardado.' : 'Rascunho guardado.'),
        action: SnackBarAction(label: 'NOVO REGISTO', onPressed: () => router.push('/capture/${widget.projectUuid}')),
        // Com ação, o Flutter mantém a mensagem por omissão até ser tocada; aqui é só uma confirmação breve.
        persist: false,
        duration: const Duration(seconds: 4),
        behavior: SnackBarBehavior.floating,
      ));
    router.pop();
  }

  /// Aviso de possível duplicado: já há um registo do projeto a menos de settings.duplicate_radius_m (10 m por
  /// omissão; 0 = desligado). Nunca impede: o técnico confirma que é outro ponto, ou volta atrás.
  Future<bool> _confirmNotDuplicate() async {
    final fix = _fix;
    final radius = (_settings['duplicate_radius_m'] as num?)?.toDouble() ?? 10;
    if (fix == null || radius <= 0) return true;

    final near = await ref.read(recordsRepositoryProvider).nearestWithin(
          projectUuid: widget.projectUuid,
          latitude: fix.latitude,
          longitude: fix.longitude,
          radiusM: radius,
          excludeUuid: _recordUuid,
        );
    if (near == null || !mounted) return true;

    final r = near.record;
    final code = r.code ?? r.localCode ?? 'sem código';
    final when = r.clientCreatedAt.toLocal();
    final date = '${when.day.toString().padLeft(2, '0')}/${when.month.toString().padLeft(2, '0')}/${when.year}';
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        icon: const Icon(Icons.copy_all_outlined),
        title: const Text('Este ponto já pode estar registado'),
        content: Text(
          'O registo $code (${r.userName}, $date) está a ${near.distance.round()} m daqui.\n\n'
          'Se é outro ponto, pode guardar na mesma.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Voltar')),
          FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Guardar na mesma')),
        ],
      ),
    );
    return ok == true;
  }

  Future<bool> _confirmDiscard() async {
    if (_photos.isEmpty && jsonEncode(_data) == jsonEncode(_defaults)) return true;
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('Descartar este registo?'),
        content: const Text('As fotografias e os dados preenchidos serão apagados.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Continuar a editar')),
          TextButton(onPressed: () => Navigator.pop(c, true), child: const Text('Descartar')),
        ],
      ),
    );
    if (ok == true) await PhotoStorage.deleteRecordFolder(_recordUuid);
    return ok == true;
  }

  // ---------------------------------------------------------------- UI

  @override
  Widget build(BuildContext context) {
    final project = _project;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        if (_step > 0) return setState(() => _step--);
        if (await _confirmDiscard() && context.mounted) context.pop();
      },
      child: Scaffold(
        appBar: AppBar(
          titleSpacing: 0,
          title: Row(children: [
            Container(width: 5, height: 36, color: Theme.of(context).colorScheme.primary),
            const SizedBox(width: 10),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('Novo registo · passo ${_step + 1} de 3', style: Theme.of(context).textTheme.labelSmall),
                Text(project?.name ?? '…',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 17)),
              ]),
            ),
          ]),
        ),
        body: project == null
            ? const Center(child: CircularProgressIndicator())
            : _schema == null
                ? const Center(child: Text('Formulário ainda não descarregado. Sincronize com Internet.'))
                : switch (_step) {
                    0 => _CameraStep(
                        photos: _photos,
                        maxPhotos: _maxPhotos,
                        gps: _gps,
                        gpsAvailability: _gpsAvailability,
                        good: _good,
                        max: _max,
                        onShot: _onPhoto,
                        onRemove: _removePhoto,
                        onContinue: () async {
                          _fix ??= _gps.best;
                          setState(() => _step = 1);
                        },
                      ),
                    1 => _LocationStep(
                        fix: _fix,
                        gps: _gps,
                        good: _good,
                        max: _max,
                        onChanged: (f) => setState(() => _fix = f),
                        onConfirm: () => setState(() => _step = 2),
                      ),
                    _ => _FormStep(
                        schema: _schema!,
                        data: _data,
                        errors: _errors,
                        saving: _saving,
                        onChanged: (d) => setState(() {
                          _data = d;
                          // Depois de uma tentativa falhada, os erros atualizam-se à medida que se corrige.
                          if (_errors.isNotEmpty) _errors = const FormValidator().validate(_schema!, d);
                        }),
                        onSave: () => _save(complete: true),
                        onSaveDraft: () => _save(complete: false),
                      ),
                  },
      ),
    );
  }
}

// ======================================================================= passo 1

class _CameraStep extends StatefulWidget {
  const _CameraStep({
    required this.photos,
    required this.maxPhotos,
    required this.gps,
    required this.gpsAvailability,
    required this.good,
    required this.max,
    required this.onShot,
    required this.onRemove,
    required this.onContinue,
  });

  final List<DraftPhoto> photos;
  final int maxPhotos;
  final GpsService gps;
  final GpsAvailability? gpsAvailability;
  final double good;
  final double max;
  final Future<void> Function(XFile) onShot;
  final ValueChanged<DraftPhoto> onRemove;
  final VoidCallback onContinue;

  @override
  State<_CameraStep> createState() => _CameraStepState();
}

class _CameraStepState extends State<_CameraStep> with WidgetsBindingObserver {
  CameraController? _camera;
  String? _cameraError;
  bool _busy = false;
  FlashMode _flash = FlashMode.off;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _initCamera();
  }

  Future<void> _initCamera() async {
    try {
      final cams = await availableCameras();
      final back = cams.firstWhere((c) => c.lensDirection == CameraLensDirection.back, orElse: () => cams.first);
      final ctrl = CameraController(back, ResolutionPreset.veryHigh, enableAudio: false);
      await ctrl.initialize();
      await ctrl.setFlashMode(_flash);
      if (!mounted) {
        await ctrl.dispose();
        return;
      }
      setState(() => _camera = ctrl);
    } on CameraException catch (e) {
      setState(() => _cameraError = e.code == 'CameraAccessDenied'
          ? 'Sem permissão para usar a câmara. Autorize nas definições do telemóvel.'
          : 'Não foi possível abrir a câmara.');
    }
  }

  // A câmara tem de ser libertada quando a app vai para segundo plano.
  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    final cam = _camera;
    if (state == AppLifecycleState.inactive && cam != null) {
      _camera = null;
      cam.dispose();
    } else if (state == AppLifecycleState.resumed && _camera == null) {
      _initCamera();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _camera?.dispose();
    super.dispose();
  }

  Future<void> _shoot() async {
    final cam = _camera;
    if (cam == null || _busy || cam.value.isTakingPicture) return;
    setState(() => _busy = true);
    try {
      await widget.onShot(await cam.takePicture());
    } on CameraException {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Falhou a fotografia. Tente de novo.')));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final cam = _camera;
    final full = widget.photos.length >= widget.maxPhotos;
    final waitingFirstFix = _busy && widget.photos.isEmpty;

    return Column(children: [
      Expanded(
        child: Stack(fit: StackFit.expand, children: [
          Container(color: Colors.black),
          if (cam != null && cam.value.isInitialized)
            Center(child: AspectRatio(aspectRatio: 1 / cam.value.aspectRatio, child: CameraPreview(cam)))
          else
            Center(
              child: Text(_cameraError ?? 'A abrir a câmara…',
                  textAlign: TextAlign.center, style: const TextStyle(color: Colors.white)),
            ),
          Positioned(
            top: 12,
            left: 12,
            child: StreamBuilder<GpsFix>(
              stream: widget.gps.updates,
              builder: (_, _) => GpsChip(
                accuracy: widget.gps.best?.accuracy,
                good: widget.good,
                max: widget.max,
                searching: widget.gpsAvailability == GpsAvailability.ok,
              ),
            ),
          ),
          if (widget.gpsAvailability != null && widget.gpsAvailability != GpsAvailability.ok)
            Positioned(
              top: 56,
              left: 12,
              right: 12,
              child: Material(
                color: Colors.black54,
                borderRadius: BorderRadius.circular(8),
                child: Padding(
                  padding: const EdgeInsets.all(8),
                  child: Text(
                    widget.gpsAvailability == GpsAvailability.serviceDisabled
                        ? 'A localização do telemóvel está desligada. Ligue-a para obter coordenadas.'
                        : 'Sem permissão de localização. Autorize nas definições do telemóvel.',
                    style: const TextStyle(color: Colors.white),
                  ),
                ),
              ),
            ),
          Positioned(
            top: 4,
            right: 4,
            child: IconButton(
              color: Colors.white,
              icon: Icon(_flash == FlashMode.off ? Icons.flash_off : Icons.flash_on),
              onPressed: cam == null
                  ? null
                  : () async {
                      final next = _flash == FlashMode.off ? FlashMode.always : FlashMode.off;
                      await cam.setFlashMode(next);
                      setState(() => _flash = next);
                    },
            ),
          ),
          if (waitingFirstFix)
            Container(
              color: Colors.black45,
              alignment: Alignment.center,
              child: const Column(mainAxisSize: MainAxisSize.min, children: [
                CircularProgressIndicator(color: Colors.white),
                SizedBox(height: 12),
                Text('A fixar a localização…', style: TextStyle(color: Colors.white, fontSize: 16)),
              ]),
            ),
          Positioned(
            bottom: 16,
            left: 0,
            right: 0,
            child: Center(
              child: GestureDetector(
                onTap: full ? null : _shoot,
                child: Container(
                  width: 78,
                  height: 78,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(color: Colors.white, width: 5),
                    color: full ? Colors.white24 : (_busy ? Colors.white54 : Colors.white.withValues(alpha: 0.2)),
                  ),
                  child: _busy ? const Padding(padding: EdgeInsets.all(22), child: CircularProgressIndicator()) : null,
                ),
              ),
            ),
          ),
        ]),
      ),
      SizedBox(
        height: 92,
        child: widget.photos.isEmpty
            ? const Center(child: Text('Fotografe o local. A localização é fixada na 1.ª foto.'))
            : ListView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.all(8),
                children: [
                  for (final p in widget.photos)
                    Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: Stack(children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: Image.file(File(p.stored.path), width: 76, height: 76, fit: BoxFit.cover, cacheWidth: 200),
                        ),
                        Positioned(
                          top: -6,
                          right: -6,
                          child: IconButton(
                            visualDensity: VisualDensity.compact,
                            icon: const CircleAvatar(radius: 11, child: Icon(Icons.close, size: 14)),
                            onPressed: () => widget.onRemove(p),
                          ),
                        ),
                      ]),
                    ),
                ],
              ),
      ),
      SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
          child: FilledButton.icon(
            onPressed: widget.photos.isEmpty || _busy ? null : widget.onContinue,
            icon: const Icon(Icons.arrow_forward),
            label: Text('CONTINUAR (${widget.photos.length} foto${widget.photos.length == 1 ? '' : 's'})'),
          ),
        ),
      ),
    ]);
  }
}

// ======================================================================= passo 2

class _LocationStep extends StatefulWidget {
  const _LocationStep({
    required this.fix,
    required this.gps,
    required this.good,
    required this.max,
    required this.onChanged,
    required this.onConfirm,
  });

  final GpsFix? fix;
  final GpsService gps;
  final double good;
  final double max;
  final ValueChanged<GpsFix> onChanged;
  final VoidCallback onConfirm;

  @override
  State<_LocationStep> createState() => _LocationStepState();
}

class _LocationStepState extends State<_LocationStep> {
  final _map = MapController();
  bool _adjusting = false;
  bool _refreshing = false;

  Future<void> _refresh() async {
    setState(() => _refreshing = true);
    final f = await widget.gps.bestFix(goodAccuracy: widget.good);
    if (!mounted) return;
    setState(() => _refreshing = false);
    if (f != null) {
      widget.onChanged(f);
      _map.move(LatLng(f.latitude, f.longitude), _map.camera.zoom);
    }
  }

  @override
  Widget build(BuildContext context) {
    final fix = widget.fix;
    final t = Theme.of(context).textTheme;

    if (fix == null) {
      return Padding(
        padding: const EdgeInsets.all(24),
        child: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          const Icon(Icons.gps_off, size: 64),
          const SizedBox(height: 12),
          const Text('Ainda não há localização GPS.', textAlign: TextAlign.center, style: TextStyle(fontSize: 18)),
          const SizedBox(height: 8),
          const Text('Vá para céu aberto e tente de novo. Pode também continuar sem coordenadas.',
              textAlign: TextAlign.center),
          const SizedBox(height: 24),
          FilledButton.icon(
            onPressed: _refreshing ? null : _refresh,
            icon: _refreshing
                ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2))
                : const Icon(Icons.gps_fixed),
            label: const Text('OBTER LOCALIZAÇÃO'),
          ),
          const SizedBox(height: 12),
          OutlinedButton(onPressed: widget.onConfirm, child: const Text('Continuar sem localização')),
        ]),
      );
    }

    final point = LatLng(fix.latitude, fix.longitude);
    final q = gpsQuality(fix.accuracy, good: widget.good, max: widget.max);

    return Column(children: [
      Expanded(
        child: Stack(children: [
          GeoMap(
            controller: _map,
            center: point,
            onTap: _adjusting ? (p) => widget.onChanged(fix.movedTo(p.latitude, p.longitude)) : null,
            children: [
              if (!fix.manual)
                CircleLayer(circles: [
                  CircleMarker(
                    point: point,
                    radius: fix.accuracy,
                    useRadiusInMeter: true,
                    color: q.color.withValues(alpha: 0.15),
                    borderColor: q.color,
                    borderStrokeWidth: 2,
                  ),
                ]),
              MarkerLayer(markers: [
                Marker(point: point, width: 44, height: 44, alignment: Alignment.topCenter, child: const PinMarker()),
              ]),
            ],
          ),
          if (_adjusting)
            Positioned(
              top: 12,
              left: 12,
              right: 12,
              child: Material(
                color: Colors.black87,
                borderRadius: BorderRadius.circular(10),
                child: const Padding(
                  padding: EdgeInsets.all(10),
                  child: Text('Toque no mapa no local exato do ponto.', style: TextStyle(color: Colors.white)),
                ),
              ),
            ),
        ]),
      ),
      SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text('${fix.latitude.toStringAsFixed(6)}, ${fix.longitude.toStringAsFixed(6)}',
                style: t.titleMedium?.copyWith(fontWeight: FontWeight.w700)),
            const SizedBox(height: 4),
            Row(children: [
              Icon(fix.manual ? Icons.touch_app : Icons.gps_fixed, size: 18, color: fix.manual ? null : q.color),
              const SizedBox(width: 6),
              Text(fix.manual ? 'Ajustada manualmente' : 'Precisão: ${q.label}'),
              if (fix.altitude != null) Text('  ·  Altitude ${fix.altitude!.toStringAsFixed(0)} m'),
            ]),
            const SizedBox(height: 12),
            Row(children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => setState(() => _adjusting = !_adjusting),
                  icon: Icon(_adjusting ? Icons.check : Icons.edit_location_alt_outlined),
                  label: Text(_adjusting ? 'Concluir ajuste' : 'Ajustar no mapa'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _refreshing ? null : _refresh,
                  icon: const Icon(Icons.gps_fixed),
                  label: const Text('Atualizar GPS'),
                ),
              ),
            ]),
            const SizedBox(height: 12),
            FilledButton.icon(
              onPressed: widget.onConfirm,
              icon: const Icon(Icons.check),
              label: const Text('CONFIRMAR LOCALIZAÇÃO'),
            ),
          ]),
        ),
      ),
    ]);
  }
}

// ======================================================================= passo 3

class _FormStep extends StatelessWidget {
  const _FormStep({
    required this.schema,
    required this.data,
    required this.errors,
    required this.saving,
    required this.onChanged,
    required this.onSave,
    required this.onSaveDraft,
  });

  final FormSchema schema;
  final Map<String, dynamic> data;
  final Map<String, String> errors;
  final bool saving;
  final ValueChanged<Map<String, dynamic>> onChanged;
  final VoidCallback onSave;
  final VoidCallback onSaveDraft;

  @override
  Widget build(BuildContext context) {
    return Column(children: [
      Expanded(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
          child: DynamicForm(schema: schema, data: data, errors: errors, onChanged: onChanged),
        ),
      ),
      SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: Row(children: [
            // 2:3 e margens curtas: com 1:2 e as margens do tema (24) a palavra "Rascunho" partia-se.
            // FittedBox: com letra grande nas definições do telemóvel encolhe em vez de cortar.
            Expanded(
              flex: 2,
              child: OutlinedButton(
                onPressed: saving ? null : onSaveDraft,
                style: OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(horizontal: 12)),
                child: const FittedBox(fit: BoxFit.scaleDown, child: Text('Rascunho', maxLines: 1, softWrap: false)),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              flex: 3,
              child: FilledButton.icon(
                onPressed: saving ? null : onSave,
                icon: const Icon(Icons.check),
                label: const Text('GUARDAR'),
              ),
            ),
          ]),
        ),
      ),
    ]);
  }
}
