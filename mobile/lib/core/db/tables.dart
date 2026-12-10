import 'package:drift/drift.dart';

/// Projetos atribuídos ao utilizador (cópia local do último pull).
class Projects extends Table {
  TextColumn get uuid => text()();
  TextColumn get name => text()();
  TextColumn get description => text().nullable()();
  TextColumn get client => text().nullable()();
  TextColumn get municipality => text().nullable()();
  TextColumn get location => text().nullable()();
  TextColumn get codePrefix => text()();
  TextColumn get status => text()();
  BoolColumn get openForCollection => boolean()();
  TextColumn get settingsJson => text().withDefault(const Constant('{}'))();
  TextColumn get formVersionUuid => text().nullable()();

  /// Formulário pedido ao iniciar um percurso (null = o percurso começa logo, sem perguntas).
  TextColumn get trackFormVersionUuid => text().nullable()();
  TextColumn get myRole => text().nullable()();
  DateTimeColumn get syncedAt => dateTime()();

  /// Último `sync_epoch` recebido; se o servidor mandar outro, os registos já sincronizados do projeto voltam a
  /// ser descarregados (docs/API.md). Nulo = ainda não recebido (instalação anterior à v4).
  IntColumn get syncEpoch => integer().nullable()();

  @override
  Set<Column> get primaryKey => {uuid};
}

/// Snapshots imutáveis dos formulários (um por versão).
class FormVersions extends Table {
  TextColumn get uuid => text()();
  TextColumn get projectUuid => text()();

  /// record (formulário do registo) | track (formulário do percurso): as versões numeram-se à parte.
  TextColumn get form => text().withDefault(const Constant('record'))();
  IntColumn get version => integer()();
  TextColumn get schemaJson => text()();

  @override
  Set<Column> get primaryKey => {uuid};
}

/// Estado de sincronização de um registo local.
enum SyncState {
  /// Igual ao servidor.
  synced,

  /// Criado/alterado no dispositivo, por enviar. Funciona como fila de saída.
  pending,

  /// O servidor recusou (ver syncError); fica no dispositivo até ser corrigido.
  error,

  /// Alteração em revisão pelo administrador.
  conflict,
}

class Records extends Table {
  TextColumn get uuid => text()();
  TextColumn get projectUuid => text()();

  /// Código definitivo atribuído pelo servidor (ex: SV-2026-000124).
  TextColumn get code => text().nullable()();

  /// Código provisório mostrado até à primeira sincronização (ex: SV-CN-0007).
  TextColumn get localCode => text().nullable()();

  TextColumn get userUuid => text()();
  TextColumn get userName => text()();
  BoolColumn get isMine => boolean()();
  IntColumn get formVersion => integer()();

  RealColumn get latitude => real().nullable()();
  RealColumn get longitude => real().nullable()();
  RealColumn get gpsAccuracy => real().nullable()();
  RealColumn get altitude => real().nullable()();
  DateTimeColumn get locationTimestamp => dateTime().nullable()();
  TextColumn get locationSource => text().withDefault(const Constant('gps'))();

  TextColumn get formDataJson => text().withDefault(const Constant('{}'))();
  TextColumn get status => text().withDefault(const Constant('complete'))();

  /// Última `version` confirmada pelo servidor; enviada como base_version.
  IntColumn get serverVersion => integer().nullable()();
  BoolColumn get hasConflict => boolean().withDefault(const Constant(false))();
  BoolColumn get deleted => boolean().withDefault(const Constant(false))();

  DateTimeColumn get clientCreatedAt => dateTime()();
  DateTimeColumn get clientUpdatedAt => dateTime()();

  IntColumn get syncState => intEnum<SyncState>()();
  TextColumn get syncError => text().nullable()();

  @override
  Set<Column> get primaryKey => {uuid};
}

class Photos extends Table {
  TextColumn get uuid => text()();
  TextColumn get recordUuid => text()();
  TextColumn get projectUuid => text()();

  /// Ficheiro no armazenamento da app, relativo à pasta de documentos (ex.: `photos/<registo>/<foto>.jpg`; instalações
  /// antigas têm caminhos absolutos — ver PhotoStorage.file). Nulo para fotos de colegas e para fotos enviadas há
  /// mais de 30 dias (o original apaga-se do telemóvel; vê-se a do servidor).
  TextColumn get localPath => text().nullable()();
  IntColumn get position => integer().withDefault(const Constant(0))();

  /// Número da foto no registo, dado pelo servidor pela hora em que foi tirada (código SV-2026-000040-1). Nulo
  /// até o servidor o confirmar.
  IntColumn get number => integer().nullable()();
  BoolColumn get isPrimary => boolean().withDefault(const Constant(false))();
  TextColumn get fieldKey => text().nullable()();
  RealColumn get latitude => real().nullable()();
  RealColumn get longitude => real().nullable()();
  DateTimeColumn get capturedAt => dateTime().nullable()();
  TextColumn get sha256 => text().nullable()();
  IntColumn get width => integer().nullable()();
  IntColumn get height => integer().nullable()();

  /// O servidor já tem o ficheiro.
  BoolColumn get uploaded => boolean().withDefault(const Constant(false))();
  BoolColumn get deleted => boolean().withDefault(const Constant(false))();

  /// Quando o envio foi confirmado neste telemóvel (conta os 30 dias até apagar o original).
  DateTimeColumn get uploadedAt => dateTime().nullable()();

  /// Recusa definitiva do servidor ao enviar o ficheiro (forbidden | checksum_mismatch): não se repete sozinho;
  /// aparece no ecrã Problemas para reenviar ou descartar.
  TextColumn get uploadError => text().nullable()();

  @override
  Set<Column> get primaryKey => {uuid};
}

/// Último sync_seq recebido, por projeto.
class SyncCursors extends Table {
  TextColumn get projectUuid => text()();
  IntColumn get cursor => integer()();

  @override
  Set<Column> get primaryKey => {projectUuid};
}

/// Pequenos valores persistentes (contador de códigos provisórios, última sincronização…).
class KeyValues extends Table {
  TextColumn get key => text()();
  TextColumn get value => text()();

  @override
  Set<Column> get primaryKey => {key};
}

/// Estado de um percurso no dispositivo.
enum TrackStatus {
  /// A gravar (só pode haver um).
  recording,

  /// Finalizado; enviado quando houver rede (ver [Tracks.syncState]).
  finished,
}

/// Percursos do técnico (docs/PERCURSOS.md). Ficam no telemóvel depois de enviados, para consulta offline.
class Tracks extends Table {
  TextColumn get uuid => text()();
  TextColumn get projectUuid => text()();
  TextColumn get userUuid => text()();
  DateTimeColumn get startedAt => dateTime()();
  DateTimeColumn get endedAt => dateTime().nullable()();
  IntColumn get status => intEnum<TrackStatus>()();

  RealColumn get distanceM => real().withDefault(const Constant(0))();
  IntColumn get durationS => integer().withDefault(const Constant(0))();
  IntColumn get movingS => integer().withDefault(const Constant(0))();
  IntColumn get stoppedS => integer().withDefault(const Constant(0))();
  IntColumn get stops => integer().withDefault(const Constant(0))();
  RealColumn get avgSpeedKmh => real().withDefault(const Constant(0))();
  RealColumn get avgMovingSpeedKmh => real().withDefault(const Constant(0))();
  IntColumn get pointsCount => integer().withDefault(const Constant(0))();

  /// Pausas (sem GPS) e descargas (trajeto à parte): fora das contas do circuito.
  IntColumn get pauses => integer().withDefault(const Constant(0))();
  IntColumn get pauseS => integer().withDefault(const Constant(0))();
  IntColumn get unloads => integer().withDefault(const Constant(0))();
  IntColumn get unloadS => integer().withDefault(const Constant(0))();
  RealColumn get unloadDistanceM => real().withDefault(const Constant(0))();

  /// Respostas ao formulário do percurso (se o projeto o tiver), com a versão em que foram dadas.
  IntColumn get formVersion => integer().nullable()();
  TextColumn get formVersionUuid => text().nullable()();
  TextColumn get formDataJson => text().nullable()();

  /// Segmentos movimento/parado/pausa/descarga (JSON), para o detalhe sem rede.
  TextColumn get segmentsJson => text().withDefault(const Constant('[]'))();

  IntColumn get syncState => intEnum<SyncState>()();
  TextColumn get syncError => text().nullable()();

  @override
  Set<Column> get primaryKey => {uuid};
}

class TrackPoints extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get trackUuid => text()();
  DateTimeColumn get recordedAt => dateTime()();
  RealColumn get latitude => real()();
  RealColumn get longitude => real()();
  RealColumn get accuracy => real().nullable()();
  RealColumn get altitude => real().nullable()();
  RealColumn get speed => real().nullable()();
}

/// Pausas e descargas marcadas com os botões da app (docs/PERCURSOS.md §Pausas e descargas).
/// Sem [endedAt] = a decorrer.
class TrackEvents extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get trackUuid => text()();
  TextColumn get type => text()(); // pause | unload
  DateTimeColumn get startedAt => dateTime()();
  DateTimeColumn get endedAt => dateTime().nullable()();
  RealColumn get latitude => real().nullable()();
  RealColumn get longitude => real().nullable()();
  RealColumn get endLatitude => real().nullable()();
  RealColumn get endLongitude => real().nullable()();
}
