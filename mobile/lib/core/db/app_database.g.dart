// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_database.dart';

// ignore_for_file: type=lint
class $ProjectsTable extends Projects with TableInfo<$ProjectsTable, Project> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $ProjectsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _uuidMeta = const VerificationMeta('uuid');
  @override
  late final GeneratedColumn<String> uuid = GeneratedColumn<String>(
    'uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _nameMeta = const VerificationMeta('name');
  @override
  late final GeneratedColumn<String> name = GeneratedColumn<String>(
    'name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _descriptionMeta = const VerificationMeta(
    'description',
  );
  @override
  late final GeneratedColumn<String> description = GeneratedColumn<String>(
    'description',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _clientMeta = const VerificationMeta('client');
  @override
  late final GeneratedColumn<String> client = GeneratedColumn<String>(
    'client',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _municipalityMeta = const VerificationMeta(
    'municipality',
  );
  @override
  late final GeneratedColumn<String> municipality = GeneratedColumn<String>(
    'municipality',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _locationMeta = const VerificationMeta(
    'location',
  );
  @override
  late final GeneratedColumn<String> location = GeneratedColumn<String>(
    'location',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _codePrefixMeta = const VerificationMeta(
    'codePrefix',
  );
  @override
  late final GeneratedColumn<String> codePrefix = GeneratedColumn<String>(
    'code_prefix',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _statusMeta = const VerificationMeta('status');
  @override
  late final GeneratedColumn<String> status = GeneratedColumn<String>(
    'status',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _openForCollectionMeta = const VerificationMeta(
    'openForCollection',
  );
  @override
  late final GeneratedColumn<bool> openForCollection = GeneratedColumn<bool>(
    'open_for_collection',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: true,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("open_for_collection" IN (0, 1))',
    ),
  );
  static const VerificationMeta _settingsJsonMeta = const VerificationMeta(
    'settingsJson',
  );
  @override
  late final GeneratedColumn<String> settingsJson = GeneratedColumn<String>(
    'settings_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('{}'),
  );
  static const VerificationMeta _formVersionUuidMeta = const VerificationMeta(
    'formVersionUuid',
  );
  @override
  late final GeneratedColumn<String> formVersionUuid = GeneratedColumn<String>(
    'form_version_uuid',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _trackFormVersionUuidMeta =
      const VerificationMeta('trackFormVersionUuid');
  @override
  late final GeneratedColumn<String> trackFormVersionUuid =
      GeneratedColumn<String>(
        'track_form_version_uuid',
        aliasedName,
        true,
        type: DriftSqlType.string,
        requiredDuringInsert: false,
      );
  static const VerificationMeta _myRoleMeta = const VerificationMeta('myRole');
  @override
  late final GeneratedColumn<String> myRole = GeneratedColumn<String>(
    'my_role',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _syncedAtMeta = const VerificationMeta(
    'syncedAt',
  );
  @override
  late final GeneratedColumn<DateTime> syncedAt = GeneratedColumn<DateTime>(
    'synced_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _syncEpochMeta = const VerificationMeta(
    'syncEpoch',
  );
  @override
  late final GeneratedColumn<int> syncEpoch = GeneratedColumn<int>(
    'sync_epoch',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    uuid,
    name,
    description,
    client,
    municipality,
    location,
    codePrefix,
    status,
    openForCollection,
    settingsJson,
    formVersionUuid,
    trackFormVersionUuid,
    myRole,
    syncedAt,
    syncEpoch,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'projects';
  @override
  VerificationContext validateIntegrity(
    Insertable<Project> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('uuid')) {
      context.handle(
        _uuidMeta,
        uuid.isAcceptableOrUnknown(data['uuid']!, _uuidMeta),
      );
    } else if (isInserting) {
      context.missing(_uuidMeta);
    }
    if (data.containsKey('name')) {
      context.handle(
        _nameMeta,
        name.isAcceptableOrUnknown(data['name']!, _nameMeta),
      );
    } else if (isInserting) {
      context.missing(_nameMeta);
    }
    if (data.containsKey('description')) {
      context.handle(
        _descriptionMeta,
        description.isAcceptableOrUnknown(
          data['description']!,
          _descriptionMeta,
        ),
      );
    }
    if (data.containsKey('client')) {
      context.handle(
        _clientMeta,
        client.isAcceptableOrUnknown(data['client']!, _clientMeta),
      );
    }
    if (data.containsKey('municipality')) {
      context.handle(
        _municipalityMeta,
        municipality.isAcceptableOrUnknown(
          data['municipality']!,
          _municipalityMeta,
        ),
      );
    }
    if (data.containsKey('location')) {
      context.handle(
        _locationMeta,
        location.isAcceptableOrUnknown(data['location']!, _locationMeta),
      );
    }
    if (data.containsKey('code_prefix')) {
      context.handle(
        _codePrefixMeta,
        codePrefix.isAcceptableOrUnknown(data['code_prefix']!, _codePrefixMeta),
      );
    } else if (isInserting) {
      context.missing(_codePrefixMeta);
    }
    if (data.containsKey('status')) {
      context.handle(
        _statusMeta,
        status.isAcceptableOrUnknown(data['status']!, _statusMeta),
      );
    } else if (isInserting) {
      context.missing(_statusMeta);
    }
    if (data.containsKey('open_for_collection')) {
      context.handle(
        _openForCollectionMeta,
        openForCollection.isAcceptableOrUnknown(
          data['open_for_collection']!,
          _openForCollectionMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_openForCollectionMeta);
    }
    if (data.containsKey('settings_json')) {
      context.handle(
        _settingsJsonMeta,
        settingsJson.isAcceptableOrUnknown(
          data['settings_json']!,
          _settingsJsonMeta,
        ),
      );
    }
    if (data.containsKey('form_version_uuid')) {
      context.handle(
        _formVersionUuidMeta,
        formVersionUuid.isAcceptableOrUnknown(
          data['form_version_uuid']!,
          _formVersionUuidMeta,
        ),
      );
    }
    if (data.containsKey('track_form_version_uuid')) {
      context.handle(
        _trackFormVersionUuidMeta,
        trackFormVersionUuid.isAcceptableOrUnknown(
          data['track_form_version_uuid']!,
          _trackFormVersionUuidMeta,
        ),
      );
    }
    if (data.containsKey('my_role')) {
      context.handle(
        _myRoleMeta,
        myRole.isAcceptableOrUnknown(data['my_role']!, _myRoleMeta),
      );
    }
    if (data.containsKey('synced_at')) {
      context.handle(
        _syncedAtMeta,
        syncedAt.isAcceptableOrUnknown(data['synced_at']!, _syncedAtMeta),
      );
    } else if (isInserting) {
      context.missing(_syncedAtMeta);
    }
    if (data.containsKey('sync_epoch')) {
      context.handle(
        _syncEpochMeta,
        syncEpoch.isAcceptableOrUnknown(data['sync_epoch']!, _syncEpochMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {uuid};
  @override
  Project map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Project(
      uuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}uuid'],
      )!,
      name: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}name'],
      )!,
      description: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}description'],
      ),
      client: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}client'],
      ),
      municipality: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}municipality'],
      ),
      location: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}location'],
      ),
      codePrefix: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}code_prefix'],
      )!,
      status: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}status'],
      )!,
      openForCollection: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}open_for_collection'],
      )!,
      settingsJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}settings_json'],
      )!,
      formVersionUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}form_version_uuid'],
      ),
      trackFormVersionUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}track_form_version_uuid'],
      ),
      myRole: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}my_role'],
      ),
      syncedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}synced_at'],
      )!,
      syncEpoch: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}sync_epoch'],
      ),
    );
  }

  @override
  $ProjectsTable createAlias(String alias) {
    return $ProjectsTable(attachedDatabase, alias);
  }
}

class Project extends DataClass implements Insertable<Project> {
  final String uuid;
  final String name;
  final String? description;
  final String? client;
  final String? municipality;
  final String? location;
  final String codePrefix;
  final String status;
  final bool openForCollection;
  final String settingsJson;
  final String? formVersionUuid;

  /// Formulário pedido ao iniciar um percurso (null = o percurso começa logo, sem perguntas).
  final String? trackFormVersionUuid;
  final String? myRole;
  final DateTime syncedAt;

  /// Último `sync_epoch` recebido; se o servidor mandar outro, os registos já sincronizados do projeto voltam a
  /// ser descarregados (docs/API.md). Nulo = ainda não recebido (instalação anterior à v4).
  final int? syncEpoch;
  const Project({
    required this.uuid,
    required this.name,
    this.description,
    this.client,
    this.municipality,
    this.location,
    required this.codePrefix,
    required this.status,
    required this.openForCollection,
    required this.settingsJson,
    this.formVersionUuid,
    this.trackFormVersionUuid,
    this.myRole,
    required this.syncedAt,
    this.syncEpoch,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['uuid'] = Variable<String>(uuid);
    map['name'] = Variable<String>(name);
    if (!nullToAbsent || description != null) {
      map['description'] = Variable<String>(description);
    }
    if (!nullToAbsent || client != null) {
      map['client'] = Variable<String>(client);
    }
    if (!nullToAbsent || municipality != null) {
      map['municipality'] = Variable<String>(municipality);
    }
    if (!nullToAbsent || location != null) {
      map['location'] = Variable<String>(location);
    }
    map['code_prefix'] = Variable<String>(codePrefix);
    map['status'] = Variable<String>(status);
    map['open_for_collection'] = Variable<bool>(openForCollection);
    map['settings_json'] = Variable<String>(settingsJson);
    if (!nullToAbsent || formVersionUuid != null) {
      map['form_version_uuid'] = Variable<String>(formVersionUuid);
    }
    if (!nullToAbsent || trackFormVersionUuid != null) {
      map['track_form_version_uuid'] = Variable<String>(trackFormVersionUuid);
    }
    if (!nullToAbsent || myRole != null) {
      map['my_role'] = Variable<String>(myRole);
    }
    map['synced_at'] = Variable<DateTime>(syncedAt);
    if (!nullToAbsent || syncEpoch != null) {
      map['sync_epoch'] = Variable<int>(syncEpoch);
    }
    return map;
  }

  ProjectsCompanion toCompanion(bool nullToAbsent) {
    return ProjectsCompanion(
      uuid: Value(uuid),
      name: Value(name),
      description: description == null && nullToAbsent
          ? const Value.absent()
          : Value(description),
      client: client == null && nullToAbsent
          ? const Value.absent()
          : Value(client),
      municipality: municipality == null && nullToAbsent
          ? const Value.absent()
          : Value(municipality),
      location: location == null && nullToAbsent
          ? const Value.absent()
          : Value(location),
      codePrefix: Value(codePrefix),
      status: Value(status),
      openForCollection: Value(openForCollection),
      settingsJson: Value(settingsJson),
      formVersionUuid: formVersionUuid == null && nullToAbsent
          ? const Value.absent()
          : Value(formVersionUuid),
      trackFormVersionUuid: trackFormVersionUuid == null && nullToAbsent
          ? const Value.absent()
          : Value(trackFormVersionUuid),
      myRole: myRole == null && nullToAbsent
          ? const Value.absent()
          : Value(myRole),
      syncedAt: Value(syncedAt),
      syncEpoch: syncEpoch == null && nullToAbsent
          ? const Value.absent()
          : Value(syncEpoch),
    );
  }

  factory Project.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Project(
      uuid: serializer.fromJson<String>(json['uuid']),
      name: serializer.fromJson<String>(json['name']),
      description: serializer.fromJson<String?>(json['description']),
      client: serializer.fromJson<String?>(json['client']),
      municipality: serializer.fromJson<String?>(json['municipality']),
      location: serializer.fromJson<String?>(json['location']),
      codePrefix: serializer.fromJson<String>(json['codePrefix']),
      status: serializer.fromJson<String>(json['status']),
      openForCollection: serializer.fromJson<bool>(json['openForCollection']),
      settingsJson: serializer.fromJson<String>(json['settingsJson']),
      formVersionUuid: serializer.fromJson<String?>(json['formVersionUuid']),
      trackFormVersionUuid: serializer.fromJson<String?>(
        json['trackFormVersionUuid'],
      ),
      myRole: serializer.fromJson<String?>(json['myRole']),
      syncedAt: serializer.fromJson<DateTime>(json['syncedAt']),
      syncEpoch: serializer.fromJson<int?>(json['syncEpoch']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'uuid': serializer.toJson<String>(uuid),
      'name': serializer.toJson<String>(name),
      'description': serializer.toJson<String?>(description),
      'client': serializer.toJson<String?>(client),
      'municipality': serializer.toJson<String?>(municipality),
      'location': serializer.toJson<String?>(location),
      'codePrefix': serializer.toJson<String>(codePrefix),
      'status': serializer.toJson<String>(status),
      'openForCollection': serializer.toJson<bool>(openForCollection),
      'settingsJson': serializer.toJson<String>(settingsJson),
      'formVersionUuid': serializer.toJson<String?>(formVersionUuid),
      'trackFormVersionUuid': serializer.toJson<String?>(trackFormVersionUuid),
      'myRole': serializer.toJson<String?>(myRole),
      'syncedAt': serializer.toJson<DateTime>(syncedAt),
      'syncEpoch': serializer.toJson<int?>(syncEpoch),
    };
  }

  Project copyWith({
    String? uuid,
    String? name,
    Value<String?> description = const Value.absent(),
    Value<String?> client = const Value.absent(),
    Value<String?> municipality = const Value.absent(),
    Value<String?> location = const Value.absent(),
    String? codePrefix,
    String? status,
    bool? openForCollection,
    String? settingsJson,
    Value<String?> formVersionUuid = const Value.absent(),
    Value<String?> trackFormVersionUuid = const Value.absent(),
    Value<String?> myRole = const Value.absent(),
    DateTime? syncedAt,
    Value<int?> syncEpoch = const Value.absent(),
  }) => Project(
    uuid: uuid ?? this.uuid,
    name: name ?? this.name,
    description: description.present ? description.value : this.description,
    client: client.present ? client.value : this.client,
    municipality: municipality.present ? municipality.value : this.municipality,
    location: location.present ? location.value : this.location,
    codePrefix: codePrefix ?? this.codePrefix,
    status: status ?? this.status,
    openForCollection: openForCollection ?? this.openForCollection,
    settingsJson: settingsJson ?? this.settingsJson,
    formVersionUuid: formVersionUuid.present
        ? formVersionUuid.value
        : this.formVersionUuid,
    trackFormVersionUuid: trackFormVersionUuid.present
        ? trackFormVersionUuid.value
        : this.trackFormVersionUuid,
    myRole: myRole.present ? myRole.value : this.myRole,
    syncedAt: syncedAt ?? this.syncedAt,
    syncEpoch: syncEpoch.present ? syncEpoch.value : this.syncEpoch,
  );
  Project copyWithCompanion(ProjectsCompanion data) {
    return Project(
      uuid: data.uuid.present ? data.uuid.value : this.uuid,
      name: data.name.present ? data.name.value : this.name,
      description: data.description.present
          ? data.description.value
          : this.description,
      client: data.client.present ? data.client.value : this.client,
      municipality: data.municipality.present
          ? data.municipality.value
          : this.municipality,
      location: data.location.present ? data.location.value : this.location,
      codePrefix: data.codePrefix.present
          ? data.codePrefix.value
          : this.codePrefix,
      status: data.status.present ? data.status.value : this.status,
      openForCollection: data.openForCollection.present
          ? data.openForCollection.value
          : this.openForCollection,
      settingsJson: data.settingsJson.present
          ? data.settingsJson.value
          : this.settingsJson,
      formVersionUuid: data.formVersionUuid.present
          ? data.formVersionUuid.value
          : this.formVersionUuid,
      trackFormVersionUuid: data.trackFormVersionUuid.present
          ? data.trackFormVersionUuid.value
          : this.trackFormVersionUuid,
      myRole: data.myRole.present ? data.myRole.value : this.myRole,
      syncedAt: data.syncedAt.present ? data.syncedAt.value : this.syncedAt,
      syncEpoch: data.syncEpoch.present ? data.syncEpoch.value : this.syncEpoch,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Project(')
          ..write('uuid: $uuid, ')
          ..write('name: $name, ')
          ..write('description: $description, ')
          ..write('client: $client, ')
          ..write('municipality: $municipality, ')
          ..write('location: $location, ')
          ..write('codePrefix: $codePrefix, ')
          ..write('status: $status, ')
          ..write('openForCollection: $openForCollection, ')
          ..write('settingsJson: $settingsJson, ')
          ..write('formVersionUuid: $formVersionUuid, ')
          ..write('trackFormVersionUuid: $trackFormVersionUuid, ')
          ..write('myRole: $myRole, ')
          ..write('syncedAt: $syncedAt, ')
          ..write('syncEpoch: $syncEpoch')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    uuid,
    name,
    description,
    client,
    municipality,
    location,
    codePrefix,
    status,
    openForCollection,
    settingsJson,
    formVersionUuid,
    trackFormVersionUuid,
    myRole,
    syncedAt,
    syncEpoch,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Project &&
          other.uuid == this.uuid &&
          other.name == this.name &&
          other.description == this.description &&
          other.client == this.client &&
          other.municipality == this.municipality &&
          other.location == this.location &&
          other.codePrefix == this.codePrefix &&
          other.status == this.status &&
          other.openForCollection == this.openForCollection &&
          other.settingsJson == this.settingsJson &&
          other.formVersionUuid == this.formVersionUuid &&
          other.trackFormVersionUuid == this.trackFormVersionUuid &&
          other.myRole == this.myRole &&
          other.syncedAt == this.syncedAt &&
          other.syncEpoch == this.syncEpoch);
}

class ProjectsCompanion extends UpdateCompanion<Project> {
  final Value<String> uuid;
  final Value<String> name;
  final Value<String?> description;
  final Value<String?> client;
  final Value<String?> municipality;
  final Value<String?> location;
  final Value<String> codePrefix;
  final Value<String> status;
  final Value<bool> openForCollection;
  final Value<String> settingsJson;
  final Value<String?> formVersionUuid;
  final Value<String?> trackFormVersionUuid;
  final Value<String?> myRole;
  final Value<DateTime> syncedAt;
  final Value<int?> syncEpoch;
  final Value<int> rowid;
  const ProjectsCompanion({
    this.uuid = const Value.absent(),
    this.name = const Value.absent(),
    this.description = const Value.absent(),
    this.client = const Value.absent(),
    this.municipality = const Value.absent(),
    this.location = const Value.absent(),
    this.codePrefix = const Value.absent(),
    this.status = const Value.absent(),
    this.openForCollection = const Value.absent(),
    this.settingsJson = const Value.absent(),
    this.formVersionUuid = const Value.absent(),
    this.trackFormVersionUuid = const Value.absent(),
    this.myRole = const Value.absent(),
    this.syncedAt = const Value.absent(),
    this.syncEpoch = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  ProjectsCompanion.insert({
    required String uuid,
    required String name,
    this.description = const Value.absent(),
    this.client = const Value.absent(),
    this.municipality = const Value.absent(),
    this.location = const Value.absent(),
    required String codePrefix,
    required String status,
    required bool openForCollection,
    this.settingsJson = const Value.absent(),
    this.formVersionUuid = const Value.absent(),
    this.trackFormVersionUuid = const Value.absent(),
    this.myRole = const Value.absent(),
    required DateTime syncedAt,
    this.syncEpoch = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : uuid = Value(uuid),
       name = Value(name),
       codePrefix = Value(codePrefix),
       status = Value(status),
       openForCollection = Value(openForCollection),
       syncedAt = Value(syncedAt);
  static Insertable<Project> custom({
    Expression<String>? uuid,
    Expression<String>? name,
    Expression<String>? description,
    Expression<String>? client,
    Expression<String>? municipality,
    Expression<String>? location,
    Expression<String>? codePrefix,
    Expression<String>? status,
    Expression<bool>? openForCollection,
    Expression<String>? settingsJson,
    Expression<String>? formVersionUuid,
    Expression<String>? trackFormVersionUuid,
    Expression<String>? myRole,
    Expression<DateTime>? syncedAt,
    Expression<int>? syncEpoch,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (uuid != null) 'uuid': uuid,
      if (name != null) 'name': name,
      if (description != null) 'description': description,
      if (client != null) 'client': client,
      if (municipality != null) 'municipality': municipality,
      if (location != null) 'location': location,
      if (codePrefix != null) 'code_prefix': codePrefix,
      if (status != null) 'status': status,
      if (openForCollection != null) 'open_for_collection': openForCollection,
      if (settingsJson != null) 'settings_json': settingsJson,
      if (formVersionUuid != null) 'form_version_uuid': formVersionUuid,
      if (trackFormVersionUuid != null)
        'track_form_version_uuid': trackFormVersionUuid,
      if (myRole != null) 'my_role': myRole,
      if (syncedAt != null) 'synced_at': syncedAt,
      if (syncEpoch != null) 'sync_epoch': syncEpoch,
      if (rowid != null) 'rowid': rowid,
    });
  }

  ProjectsCompanion copyWith({
    Value<String>? uuid,
    Value<String>? name,
    Value<String?>? description,
    Value<String?>? client,
    Value<String?>? municipality,
    Value<String?>? location,
    Value<String>? codePrefix,
    Value<String>? status,
    Value<bool>? openForCollection,
    Value<String>? settingsJson,
    Value<String?>? formVersionUuid,
    Value<String?>? trackFormVersionUuid,
    Value<String?>? myRole,
    Value<DateTime>? syncedAt,
    Value<int?>? syncEpoch,
    Value<int>? rowid,
  }) {
    return ProjectsCompanion(
      uuid: uuid ?? this.uuid,
      name: name ?? this.name,
      description: description ?? this.description,
      client: client ?? this.client,
      municipality: municipality ?? this.municipality,
      location: location ?? this.location,
      codePrefix: codePrefix ?? this.codePrefix,
      status: status ?? this.status,
      openForCollection: openForCollection ?? this.openForCollection,
      settingsJson: settingsJson ?? this.settingsJson,
      formVersionUuid: formVersionUuid ?? this.formVersionUuid,
      trackFormVersionUuid: trackFormVersionUuid ?? this.trackFormVersionUuid,
      myRole: myRole ?? this.myRole,
      syncedAt: syncedAt ?? this.syncedAt,
      syncEpoch: syncEpoch ?? this.syncEpoch,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (uuid.present) {
      map['uuid'] = Variable<String>(uuid.value);
    }
    if (name.present) {
      map['name'] = Variable<String>(name.value);
    }
    if (description.present) {
      map['description'] = Variable<String>(description.value);
    }
    if (client.present) {
      map['client'] = Variable<String>(client.value);
    }
    if (municipality.present) {
      map['municipality'] = Variable<String>(municipality.value);
    }
    if (location.present) {
      map['location'] = Variable<String>(location.value);
    }
    if (codePrefix.present) {
      map['code_prefix'] = Variable<String>(codePrefix.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (openForCollection.present) {
      map['open_for_collection'] = Variable<bool>(openForCollection.value);
    }
    if (settingsJson.present) {
      map['settings_json'] = Variable<String>(settingsJson.value);
    }
    if (formVersionUuid.present) {
      map['form_version_uuid'] = Variable<String>(formVersionUuid.value);
    }
    if (trackFormVersionUuid.present) {
      map['track_form_version_uuid'] = Variable<String>(
        trackFormVersionUuid.value,
      );
    }
    if (myRole.present) {
      map['my_role'] = Variable<String>(myRole.value);
    }
    if (syncedAt.present) {
      map['synced_at'] = Variable<DateTime>(syncedAt.value);
    }
    if (syncEpoch.present) {
      map['sync_epoch'] = Variable<int>(syncEpoch.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('ProjectsCompanion(')
          ..write('uuid: $uuid, ')
          ..write('name: $name, ')
          ..write('description: $description, ')
          ..write('client: $client, ')
          ..write('municipality: $municipality, ')
          ..write('location: $location, ')
          ..write('codePrefix: $codePrefix, ')
          ..write('status: $status, ')
          ..write('openForCollection: $openForCollection, ')
          ..write('settingsJson: $settingsJson, ')
          ..write('formVersionUuid: $formVersionUuid, ')
          ..write('trackFormVersionUuid: $trackFormVersionUuid, ')
          ..write('myRole: $myRole, ')
          ..write('syncedAt: $syncedAt, ')
          ..write('syncEpoch: $syncEpoch, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $FormVersionsTable extends FormVersions
    with TableInfo<$FormVersionsTable, FormVersion> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $FormVersionsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _uuidMeta = const VerificationMeta('uuid');
  @override
  late final GeneratedColumn<String> uuid = GeneratedColumn<String>(
    'uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _projectUuidMeta = const VerificationMeta(
    'projectUuid',
  );
  @override
  late final GeneratedColumn<String> projectUuid = GeneratedColumn<String>(
    'project_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _formMeta = const VerificationMeta('form');
  @override
  late final GeneratedColumn<String> form = GeneratedColumn<String>(
    'form',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('record'),
  );
  static const VerificationMeta _versionMeta = const VerificationMeta(
    'version',
  );
  @override
  late final GeneratedColumn<int> version = GeneratedColumn<int>(
    'version',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _schemaJsonMeta = const VerificationMeta(
    'schemaJson',
  );
  @override
  late final GeneratedColumn<String> schemaJson = GeneratedColumn<String>(
    'schema_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  @override
  List<GeneratedColumn> get $columns => [
    uuid,
    projectUuid,
    form,
    version,
    schemaJson,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'form_versions';
  @override
  VerificationContext validateIntegrity(
    Insertable<FormVersion> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('uuid')) {
      context.handle(
        _uuidMeta,
        uuid.isAcceptableOrUnknown(data['uuid']!, _uuidMeta),
      );
    } else if (isInserting) {
      context.missing(_uuidMeta);
    }
    if (data.containsKey('project_uuid')) {
      context.handle(
        _projectUuidMeta,
        projectUuid.isAcceptableOrUnknown(
          data['project_uuid']!,
          _projectUuidMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_projectUuidMeta);
    }
    if (data.containsKey('form')) {
      context.handle(
        _formMeta,
        form.isAcceptableOrUnknown(data['form']!, _formMeta),
      );
    }
    if (data.containsKey('version')) {
      context.handle(
        _versionMeta,
        version.isAcceptableOrUnknown(data['version']!, _versionMeta),
      );
    } else if (isInserting) {
      context.missing(_versionMeta);
    }
    if (data.containsKey('schema_json')) {
      context.handle(
        _schemaJsonMeta,
        schemaJson.isAcceptableOrUnknown(data['schema_json']!, _schemaJsonMeta),
      );
    } else if (isInserting) {
      context.missing(_schemaJsonMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {uuid};
  @override
  FormVersion map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return FormVersion(
      uuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}uuid'],
      )!,
      projectUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}project_uuid'],
      )!,
      form: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}form'],
      )!,
      version: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}version'],
      )!,
      schemaJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}schema_json'],
      )!,
    );
  }

  @override
  $FormVersionsTable createAlias(String alias) {
    return $FormVersionsTable(attachedDatabase, alias);
  }
}

class FormVersion extends DataClass implements Insertable<FormVersion> {
  final String uuid;
  final String projectUuid;

  /// record (formulário do registo) | track (formulário do percurso): as versões numeram-se à parte.
  final String form;
  final int version;
  final String schemaJson;
  const FormVersion({
    required this.uuid,
    required this.projectUuid,
    required this.form,
    required this.version,
    required this.schemaJson,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['uuid'] = Variable<String>(uuid);
    map['project_uuid'] = Variable<String>(projectUuid);
    map['form'] = Variable<String>(form);
    map['version'] = Variable<int>(version);
    map['schema_json'] = Variable<String>(schemaJson);
    return map;
  }

  FormVersionsCompanion toCompanion(bool nullToAbsent) {
    return FormVersionsCompanion(
      uuid: Value(uuid),
      projectUuid: Value(projectUuid),
      form: Value(form),
      version: Value(version),
      schemaJson: Value(schemaJson),
    );
  }

  factory FormVersion.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return FormVersion(
      uuid: serializer.fromJson<String>(json['uuid']),
      projectUuid: serializer.fromJson<String>(json['projectUuid']),
      form: serializer.fromJson<String>(json['form']),
      version: serializer.fromJson<int>(json['version']),
      schemaJson: serializer.fromJson<String>(json['schemaJson']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'uuid': serializer.toJson<String>(uuid),
      'projectUuid': serializer.toJson<String>(projectUuid),
      'form': serializer.toJson<String>(form),
      'version': serializer.toJson<int>(version),
      'schemaJson': serializer.toJson<String>(schemaJson),
    };
  }

  FormVersion copyWith({
    String? uuid,
    String? projectUuid,
    String? form,
    int? version,
    String? schemaJson,
  }) => FormVersion(
    uuid: uuid ?? this.uuid,
    projectUuid: projectUuid ?? this.projectUuid,
    form: form ?? this.form,
    version: version ?? this.version,
    schemaJson: schemaJson ?? this.schemaJson,
  );
  FormVersion copyWithCompanion(FormVersionsCompanion data) {
    return FormVersion(
      uuid: data.uuid.present ? data.uuid.value : this.uuid,
      projectUuid: data.projectUuid.present
          ? data.projectUuid.value
          : this.projectUuid,
      form: data.form.present ? data.form.value : this.form,
      version: data.version.present ? data.version.value : this.version,
      schemaJson: data.schemaJson.present
          ? data.schemaJson.value
          : this.schemaJson,
    );
  }

  @override
  String toString() {
    return (StringBuffer('FormVersion(')
          ..write('uuid: $uuid, ')
          ..write('projectUuid: $projectUuid, ')
          ..write('form: $form, ')
          ..write('version: $version, ')
          ..write('schemaJson: $schemaJson')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(uuid, projectUuid, form, version, schemaJson);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is FormVersion &&
          other.uuid == this.uuid &&
          other.projectUuid == this.projectUuid &&
          other.form == this.form &&
          other.version == this.version &&
          other.schemaJson == this.schemaJson);
}

class FormVersionsCompanion extends UpdateCompanion<FormVersion> {
  final Value<String> uuid;
  final Value<String> projectUuid;
  final Value<String> form;
  final Value<int> version;
  final Value<String> schemaJson;
  final Value<int> rowid;
  const FormVersionsCompanion({
    this.uuid = const Value.absent(),
    this.projectUuid = const Value.absent(),
    this.form = const Value.absent(),
    this.version = const Value.absent(),
    this.schemaJson = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  FormVersionsCompanion.insert({
    required String uuid,
    required String projectUuid,
    this.form = const Value.absent(),
    required int version,
    required String schemaJson,
    this.rowid = const Value.absent(),
  }) : uuid = Value(uuid),
       projectUuid = Value(projectUuid),
       version = Value(version),
       schemaJson = Value(schemaJson);
  static Insertable<FormVersion> custom({
    Expression<String>? uuid,
    Expression<String>? projectUuid,
    Expression<String>? form,
    Expression<int>? version,
    Expression<String>? schemaJson,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (uuid != null) 'uuid': uuid,
      if (projectUuid != null) 'project_uuid': projectUuid,
      if (form != null) 'form': form,
      if (version != null) 'version': version,
      if (schemaJson != null) 'schema_json': schemaJson,
      if (rowid != null) 'rowid': rowid,
    });
  }

  FormVersionsCompanion copyWith({
    Value<String>? uuid,
    Value<String>? projectUuid,
    Value<String>? form,
    Value<int>? version,
    Value<String>? schemaJson,
    Value<int>? rowid,
  }) {
    return FormVersionsCompanion(
      uuid: uuid ?? this.uuid,
      projectUuid: projectUuid ?? this.projectUuid,
      form: form ?? this.form,
      version: version ?? this.version,
      schemaJson: schemaJson ?? this.schemaJson,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (uuid.present) {
      map['uuid'] = Variable<String>(uuid.value);
    }
    if (projectUuid.present) {
      map['project_uuid'] = Variable<String>(projectUuid.value);
    }
    if (form.present) {
      map['form'] = Variable<String>(form.value);
    }
    if (version.present) {
      map['version'] = Variable<int>(version.value);
    }
    if (schemaJson.present) {
      map['schema_json'] = Variable<String>(schemaJson.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('FormVersionsCompanion(')
          ..write('uuid: $uuid, ')
          ..write('projectUuid: $projectUuid, ')
          ..write('form: $form, ')
          ..write('version: $version, ')
          ..write('schemaJson: $schemaJson, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $RecordsTable extends Records with TableInfo<$RecordsTable, Record> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $RecordsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _uuidMeta = const VerificationMeta('uuid');
  @override
  late final GeneratedColumn<String> uuid = GeneratedColumn<String>(
    'uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _projectUuidMeta = const VerificationMeta(
    'projectUuid',
  );
  @override
  late final GeneratedColumn<String> projectUuid = GeneratedColumn<String>(
    'project_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _codeMeta = const VerificationMeta('code');
  @override
  late final GeneratedColumn<String> code = GeneratedColumn<String>(
    'code',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _localCodeMeta = const VerificationMeta(
    'localCode',
  );
  @override
  late final GeneratedColumn<String> localCode = GeneratedColumn<String>(
    'local_code',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _userUuidMeta = const VerificationMeta(
    'userUuid',
  );
  @override
  late final GeneratedColumn<String> userUuid = GeneratedColumn<String>(
    'user_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _userNameMeta = const VerificationMeta(
    'userName',
  );
  @override
  late final GeneratedColumn<String> userName = GeneratedColumn<String>(
    'user_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _isMineMeta = const VerificationMeta('isMine');
  @override
  late final GeneratedColumn<bool> isMine = GeneratedColumn<bool>(
    'is_mine',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: true,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("is_mine" IN (0, 1))',
    ),
  );
  static const VerificationMeta _formVersionMeta = const VerificationMeta(
    'formVersion',
  );
  @override
  late final GeneratedColumn<int> formVersion = GeneratedColumn<int>(
    'form_version',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _latitudeMeta = const VerificationMeta(
    'latitude',
  );
  @override
  late final GeneratedColumn<double> latitude = GeneratedColumn<double>(
    'latitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _longitudeMeta = const VerificationMeta(
    'longitude',
  );
  @override
  late final GeneratedColumn<double> longitude = GeneratedColumn<double>(
    'longitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _gpsAccuracyMeta = const VerificationMeta(
    'gpsAccuracy',
  );
  @override
  late final GeneratedColumn<double> gpsAccuracy = GeneratedColumn<double>(
    'gps_accuracy',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _altitudeMeta = const VerificationMeta(
    'altitude',
  );
  @override
  late final GeneratedColumn<double> altitude = GeneratedColumn<double>(
    'altitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _locationTimestampMeta = const VerificationMeta(
    'locationTimestamp',
  );
  @override
  late final GeneratedColumn<DateTime> locationTimestamp =
      GeneratedColumn<DateTime>(
        'location_timestamp',
        aliasedName,
        true,
        type: DriftSqlType.dateTime,
        requiredDuringInsert: false,
      );
  static const VerificationMeta _locationSourceMeta = const VerificationMeta(
    'locationSource',
  );
  @override
  late final GeneratedColumn<String> locationSource = GeneratedColumn<String>(
    'location_source',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('gps'),
  );
  static const VerificationMeta _formDataJsonMeta = const VerificationMeta(
    'formDataJson',
  );
  @override
  late final GeneratedColumn<String> formDataJson = GeneratedColumn<String>(
    'form_data_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('{}'),
  );
  static const VerificationMeta _statusMeta = const VerificationMeta('status');
  @override
  late final GeneratedColumn<String> status = GeneratedColumn<String>(
    'status',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('complete'),
  );
  static const VerificationMeta _serverVersionMeta = const VerificationMeta(
    'serverVersion',
  );
  @override
  late final GeneratedColumn<int> serverVersion = GeneratedColumn<int>(
    'server_version',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _hasConflictMeta = const VerificationMeta(
    'hasConflict',
  );
  @override
  late final GeneratedColumn<bool> hasConflict = GeneratedColumn<bool>(
    'has_conflict',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("has_conflict" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _deletedMeta = const VerificationMeta(
    'deleted',
  );
  @override
  late final GeneratedColumn<bool> deleted = GeneratedColumn<bool>(
    'deleted',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("deleted" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _clientCreatedAtMeta = const VerificationMeta(
    'clientCreatedAt',
  );
  @override
  late final GeneratedColumn<DateTime> clientCreatedAt =
      GeneratedColumn<DateTime>(
        'client_created_at',
        aliasedName,
        false,
        type: DriftSqlType.dateTime,
        requiredDuringInsert: true,
      );
  static const VerificationMeta _clientUpdatedAtMeta = const VerificationMeta(
    'clientUpdatedAt',
  );
  @override
  late final GeneratedColumn<DateTime> clientUpdatedAt =
      GeneratedColumn<DateTime>(
        'client_updated_at',
        aliasedName,
        false,
        type: DriftSqlType.dateTime,
        requiredDuringInsert: true,
      );
  @override
  late final GeneratedColumnWithTypeConverter<SyncState, int> syncState =
      GeneratedColumn<int>(
        'sync_state',
        aliasedName,
        false,
        type: DriftSqlType.int,
        requiredDuringInsert: true,
      ).withConverter<SyncState>($RecordsTable.$convertersyncState);
  static const VerificationMeta _syncErrorMeta = const VerificationMeta(
    'syncError',
  );
  @override
  late final GeneratedColumn<String> syncError = GeneratedColumn<String>(
    'sync_error',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    uuid,
    projectUuid,
    code,
    localCode,
    userUuid,
    userName,
    isMine,
    formVersion,
    latitude,
    longitude,
    gpsAccuracy,
    altitude,
    locationTimestamp,
    locationSource,
    formDataJson,
    status,
    serverVersion,
    hasConflict,
    deleted,
    clientCreatedAt,
    clientUpdatedAt,
    syncState,
    syncError,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'records';
  @override
  VerificationContext validateIntegrity(
    Insertable<Record> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('uuid')) {
      context.handle(
        _uuidMeta,
        uuid.isAcceptableOrUnknown(data['uuid']!, _uuidMeta),
      );
    } else if (isInserting) {
      context.missing(_uuidMeta);
    }
    if (data.containsKey('project_uuid')) {
      context.handle(
        _projectUuidMeta,
        projectUuid.isAcceptableOrUnknown(
          data['project_uuid']!,
          _projectUuidMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_projectUuidMeta);
    }
    if (data.containsKey('code')) {
      context.handle(
        _codeMeta,
        code.isAcceptableOrUnknown(data['code']!, _codeMeta),
      );
    }
    if (data.containsKey('local_code')) {
      context.handle(
        _localCodeMeta,
        localCode.isAcceptableOrUnknown(data['local_code']!, _localCodeMeta),
      );
    }
    if (data.containsKey('user_uuid')) {
      context.handle(
        _userUuidMeta,
        userUuid.isAcceptableOrUnknown(data['user_uuid']!, _userUuidMeta),
      );
    } else if (isInserting) {
      context.missing(_userUuidMeta);
    }
    if (data.containsKey('user_name')) {
      context.handle(
        _userNameMeta,
        userName.isAcceptableOrUnknown(data['user_name']!, _userNameMeta),
      );
    } else if (isInserting) {
      context.missing(_userNameMeta);
    }
    if (data.containsKey('is_mine')) {
      context.handle(
        _isMineMeta,
        isMine.isAcceptableOrUnknown(data['is_mine']!, _isMineMeta),
      );
    } else if (isInserting) {
      context.missing(_isMineMeta);
    }
    if (data.containsKey('form_version')) {
      context.handle(
        _formVersionMeta,
        formVersion.isAcceptableOrUnknown(
          data['form_version']!,
          _formVersionMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_formVersionMeta);
    }
    if (data.containsKey('latitude')) {
      context.handle(
        _latitudeMeta,
        latitude.isAcceptableOrUnknown(data['latitude']!, _latitudeMeta),
      );
    }
    if (data.containsKey('longitude')) {
      context.handle(
        _longitudeMeta,
        longitude.isAcceptableOrUnknown(data['longitude']!, _longitudeMeta),
      );
    }
    if (data.containsKey('gps_accuracy')) {
      context.handle(
        _gpsAccuracyMeta,
        gpsAccuracy.isAcceptableOrUnknown(
          data['gps_accuracy']!,
          _gpsAccuracyMeta,
        ),
      );
    }
    if (data.containsKey('altitude')) {
      context.handle(
        _altitudeMeta,
        altitude.isAcceptableOrUnknown(data['altitude']!, _altitudeMeta),
      );
    }
    if (data.containsKey('location_timestamp')) {
      context.handle(
        _locationTimestampMeta,
        locationTimestamp.isAcceptableOrUnknown(
          data['location_timestamp']!,
          _locationTimestampMeta,
        ),
      );
    }
    if (data.containsKey('location_source')) {
      context.handle(
        _locationSourceMeta,
        locationSource.isAcceptableOrUnknown(
          data['location_source']!,
          _locationSourceMeta,
        ),
      );
    }
    if (data.containsKey('form_data_json')) {
      context.handle(
        _formDataJsonMeta,
        formDataJson.isAcceptableOrUnknown(
          data['form_data_json']!,
          _formDataJsonMeta,
        ),
      );
    }
    if (data.containsKey('status')) {
      context.handle(
        _statusMeta,
        status.isAcceptableOrUnknown(data['status']!, _statusMeta),
      );
    }
    if (data.containsKey('server_version')) {
      context.handle(
        _serverVersionMeta,
        serverVersion.isAcceptableOrUnknown(
          data['server_version']!,
          _serverVersionMeta,
        ),
      );
    }
    if (data.containsKey('has_conflict')) {
      context.handle(
        _hasConflictMeta,
        hasConflict.isAcceptableOrUnknown(
          data['has_conflict']!,
          _hasConflictMeta,
        ),
      );
    }
    if (data.containsKey('deleted')) {
      context.handle(
        _deletedMeta,
        deleted.isAcceptableOrUnknown(data['deleted']!, _deletedMeta),
      );
    }
    if (data.containsKey('client_created_at')) {
      context.handle(
        _clientCreatedAtMeta,
        clientCreatedAt.isAcceptableOrUnknown(
          data['client_created_at']!,
          _clientCreatedAtMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_clientCreatedAtMeta);
    }
    if (data.containsKey('client_updated_at')) {
      context.handle(
        _clientUpdatedAtMeta,
        clientUpdatedAt.isAcceptableOrUnknown(
          data['client_updated_at']!,
          _clientUpdatedAtMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_clientUpdatedAtMeta);
    }
    if (data.containsKey('sync_error')) {
      context.handle(
        _syncErrorMeta,
        syncError.isAcceptableOrUnknown(data['sync_error']!, _syncErrorMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {uuid};
  @override
  Record map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Record(
      uuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}uuid'],
      )!,
      projectUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}project_uuid'],
      )!,
      code: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}code'],
      ),
      localCode: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}local_code'],
      ),
      userUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}user_uuid'],
      )!,
      userName: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}user_name'],
      )!,
      isMine: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}is_mine'],
      )!,
      formVersion: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}form_version'],
      )!,
      latitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}latitude'],
      ),
      longitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}longitude'],
      ),
      gpsAccuracy: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}gps_accuracy'],
      ),
      altitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}altitude'],
      ),
      locationTimestamp: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}location_timestamp'],
      ),
      locationSource: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}location_source'],
      )!,
      formDataJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}form_data_json'],
      )!,
      status: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}status'],
      )!,
      serverVersion: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}server_version'],
      ),
      hasConflict: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}has_conflict'],
      )!,
      deleted: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}deleted'],
      )!,
      clientCreatedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}client_created_at'],
      )!,
      clientUpdatedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}client_updated_at'],
      )!,
      syncState: $RecordsTable.$convertersyncState.fromSql(
        attachedDatabase.typeMapping.read(
          DriftSqlType.int,
          data['${effectivePrefix}sync_state'],
        )!,
      ),
      syncError: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}sync_error'],
      ),
    );
  }

  @override
  $RecordsTable createAlias(String alias) {
    return $RecordsTable(attachedDatabase, alias);
  }

  static JsonTypeConverter2<SyncState, int, int> $convertersyncState =
      const EnumIndexConverter<SyncState>(SyncState.values);
}

class Record extends DataClass implements Insertable<Record> {
  final String uuid;
  final String projectUuid;

  /// Código definitivo atribuído pelo servidor (ex: SV-2026-000124).
  final String? code;

  /// Código provisório mostrado até à primeira sincronização (ex: SV-CN-0007).
  final String? localCode;
  final String userUuid;
  final String userName;
  final bool isMine;
  final int formVersion;
  final double? latitude;
  final double? longitude;
  final double? gpsAccuracy;
  final double? altitude;
  final DateTime? locationTimestamp;
  final String locationSource;
  final String formDataJson;
  final String status;

  /// Última `version` confirmada pelo servidor; enviada como base_version.
  final int? serverVersion;
  final bool hasConflict;
  final bool deleted;
  final DateTime clientCreatedAt;
  final DateTime clientUpdatedAt;
  final SyncState syncState;
  final String? syncError;
  const Record({
    required this.uuid,
    required this.projectUuid,
    this.code,
    this.localCode,
    required this.userUuid,
    required this.userName,
    required this.isMine,
    required this.formVersion,
    this.latitude,
    this.longitude,
    this.gpsAccuracy,
    this.altitude,
    this.locationTimestamp,
    required this.locationSource,
    required this.formDataJson,
    required this.status,
    this.serverVersion,
    required this.hasConflict,
    required this.deleted,
    required this.clientCreatedAt,
    required this.clientUpdatedAt,
    required this.syncState,
    this.syncError,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['uuid'] = Variable<String>(uuid);
    map['project_uuid'] = Variable<String>(projectUuid);
    if (!nullToAbsent || code != null) {
      map['code'] = Variable<String>(code);
    }
    if (!nullToAbsent || localCode != null) {
      map['local_code'] = Variable<String>(localCode);
    }
    map['user_uuid'] = Variable<String>(userUuid);
    map['user_name'] = Variable<String>(userName);
    map['is_mine'] = Variable<bool>(isMine);
    map['form_version'] = Variable<int>(formVersion);
    if (!nullToAbsent || latitude != null) {
      map['latitude'] = Variable<double>(latitude);
    }
    if (!nullToAbsent || longitude != null) {
      map['longitude'] = Variable<double>(longitude);
    }
    if (!nullToAbsent || gpsAccuracy != null) {
      map['gps_accuracy'] = Variable<double>(gpsAccuracy);
    }
    if (!nullToAbsent || altitude != null) {
      map['altitude'] = Variable<double>(altitude);
    }
    if (!nullToAbsent || locationTimestamp != null) {
      map['location_timestamp'] = Variable<DateTime>(locationTimestamp);
    }
    map['location_source'] = Variable<String>(locationSource);
    map['form_data_json'] = Variable<String>(formDataJson);
    map['status'] = Variable<String>(status);
    if (!nullToAbsent || serverVersion != null) {
      map['server_version'] = Variable<int>(serverVersion);
    }
    map['has_conflict'] = Variable<bool>(hasConflict);
    map['deleted'] = Variable<bool>(deleted);
    map['client_created_at'] = Variable<DateTime>(clientCreatedAt);
    map['client_updated_at'] = Variable<DateTime>(clientUpdatedAt);
    {
      map['sync_state'] = Variable<int>(
        $RecordsTable.$convertersyncState.toSql(syncState),
      );
    }
    if (!nullToAbsent || syncError != null) {
      map['sync_error'] = Variable<String>(syncError);
    }
    return map;
  }

  RecordsCompanion toCompanion(bool nullToAbsent) {
    return RecordsCompanion(
      uuid: Value(uuid),
      projectUuid: Value(projectUuid),
      code: code == null && nullToAbsent ? const Value.absent() : Value(code),
      localCode: localCode == null && nullToAbsent
          ? const Value.absent()
          : Value(localCode),
      userUuid: Value(userUuid),
      userName: Value(userName),
      isMine: Value(isMine),
      formVersion: Value(formVersion),
      latitude: latitude == null && nullToAbsent
          ? const Value.absent()
          : Value(latitude),
      longitude: longitude == null && nullToAbsent
          ? const Value.absent()
          : Value(longitude),
      gpsAccuracy: gpsAccuracy == null && nullToAbsent
          ? const Value.absent()
          : Value(gpsAccuracy),
      altitude: altitude == null && nullToAbsent
          ? const Value.absent()
          : Value(altitude),
      locationTimestamp: locationTimestamp == null && nullToAbsent
          ? const Value.absent()
          : Value(locationTimestamp),
      locationSource: Value(locationSource),
      formDataJson: Value(formDataJson),
      status: Value(status),
      serverVersion: serverVersion == null && nullToAbsent
          ? const Value.absent()
          : Value(serverVersion),
      hasConflict: Value(hasConflict),
      deleted: Value(deleted),
      clientCreatedAt: Value(clientCreatedAt),
      clientUpdatedAt: Value(clientUpdatedAt),
      syncState: Value(syncState),
      syncError: syncError == null && nullToAbsent
          ? const Value.absent()
          : Value(syncError),
    );
  }

  factory Record.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Record(
      uuid: serializer.fromJson<String>(json['uuid']),
      projectUuid: serializer.fromJson<String>(json['projectUuid']),
      code: serializer.fromJson<String?>(json['code']),
      localCode: serializer.fromJson<String?>(json['localCode']),
      userUuid: serializer.fromJson<String>(json['userUuid']),
      userName: serializer.fromJson<String>(json['userName']),
      isMine: serializer.fromJson<bool>(json['isMine']),
      formVersion: serializer.fromJson<int>(json['formVersion']),
      latitude: serializer.fromJson<double?>(json['latitude']),
      longitude: serializer.fromJson<double?>(json['longitude']),
      gpsAccuracy: serializer.fromJson<double?>(json['gpsAccuracy']),
      altitude: serializer.fromJson<double?>(json['altitude']),
      locationTimestamp: serializer.fromJson<DateTime?>(
        json['locationTimestamp'],
      ),
      locationSource: serializer.fromJson<String>(json['locationSource']),
      formDataJson: serializer.fromJson<String>(json['formDataJson']),
      status: serializer.fromJson<String>(json['status']),
      serverVersion: serializer.fromJson<int?>(json['serverVersion']),
      hasConflict: serializer.fromJson<bool>(json['hasConflict']),
      deleted: serializer.fromJson<bool>(json['deleted']),
      clientCreatedAt: serializer.fromJson<DateTime>(json['clientCreatedAt']),
      clientUpdatedAt: serializer.fromJson<DateTime>(json['clientUpdatedAt']),
      syncState: $RecordsTable.$convertersyncState.fromJson(
        serializer.fromJson<int>(json['syncState']),
      ),
      syncError: serializer.fromJson<String?>(json['syncError']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'uuid': serializer.toJson<String>(uuid),
      'projectUuid': serializer.toJson<String>(projectUuid),
      'code': serializer.toJson<String?>(code),
      'localCode': serializer.toJson<String?>(localCode),
      'userUuid': serializer.toJson<String>(userUuid),
      'userName': serializer.toJson<String>(userName),
      'isMine': serializer.toJson<bool>(isMine),
      'formVersion': serializer.toJson<int>(formVersion),
      'latitude': serializer.toJson<double?>(latitude),
      'longitude': serializer.toJson<double?>(longitude),
      'gpsAccuracy': serializer.toJson<double?>(gpsAccuracy),
      'altitude': serializer.toJson<double?>(altitude),
      'locationTimestamp': serializer.toJson<DateTime?>(locationTimestamp),
      'locationSource': serializer.toJson<String>(locationSource),
      'formDataJson': serializer.toJson<String>(formDataJson),
      'status': serializer.toJson<String>(status),
      'serverVersion': serializer.toJson<int?>(serverVersion),
      'hasConflict': serializer.toJson<bool>(hasConflict),
      'deleted': serializer.toJson<bool>(deleted),
      'clientCreatedAt': serializer.toJson<DateTime>(clientCreatedAt),
      'clientUpdatedAt': serializer.toJson<DateTime>(clientUpdatedAt),
      'syncState': serializer.toJson<int>(
        $RecordsTable.$convertersyncState.toJson(syncState),
      ),
      'syncError': serializer.toJson<String?>(syncError),
    };
  }

  Record copyWith({
    String? uuid,
    String? projectUuid,
    Value<String?> code = const Value.absent(),
    Value<String?> localCode = const Value.absent(),
    String? userUuid,
    String? userName,
    bool? isMine,
    int? formVersion,
    Value<double?> latitude = const Value.absent(),
    Value<double?> longitude = const Value.absent(),
    Value<double?> gpsAccuracy = const Value.absent(),
    Value<double?> altitude = const Value.absent(),
    Value<DateTime?> locationTimestamp = const Value.absent(),
    String? locationSource,
    String? formDataJson,
    String? status,
    Value<int?> serverVersion = const Value.absent(),
    bool? hasConflict,
    bool? deleted,
    DateTime? clientCreatedAt,
    DateTime? clientUpdatedAt,
    SyncState? syncState,
    Value<String?> syncError = const Value.absent(),
  }) => Record(
    uuid: uuid ?? this.uuid,
    projectUuid: projectUuid ?? this.projectUuid,
    code: code.present ? code.value : this.code,
    localCode: localCode.present ? localCode.value : this.localCode,
    userUuid: userUuid ?? this.userUuid,
    userName: userName ?? this.userName,
    isMine: isMine ?? this.isMine,
    formVersion: formVersion ?? this.formVersion,
    latitude: latitude.present ? latitude.value : this.latitude,
    longitude: longitude.present ? longitude.value : this.longitude,
    gpsAccuracy: gpsAccuracy.present ? gpsAccuracy.value : this.gpsAccuracy,
    altitude: altitude.present ? altitude.value : this.altitude,
    locationTimestamp: locationTimestamp.present
        ? locationTimestamp.value
        : this.locationTimestamp,
    locationSource: locationSource ?? this.locationSource,
    formDataJson: formDataJson ?? this.formDataJson,
    status: status ?? this.status,
    serverVersion: serverVersion.present
        ? serverVersion.value
        : this.serverVersion,
    hasConflict: hasConflict ?? this.hasConflict,
    deleted: deleted ?? this.deleted,
    clientCreatedAt: clientCreatedAt ?? this.clientCreatedAt,
    clientUpdatedAt: clientUpdatedAt ?? this.clientUpdatedAt,
    syncState: syncState ?? this.syncState,
    syncError: syncError.present ? syncError.value : this.syncError,
  );
  Record copyWithCompanion(RecordsCompanion data) {
    return Record(
      uuid: data.uuid.present ? data.uuid.value : this.uuid,
      projectUuid: data.projectUuid.present
          ? data.projectUuid.value
          : this.projectUuid,
      code: data.code.present ? data.code.value : this.code,
      localCode: data.localCode.present ? data.localCode.value : this.localCode,
      userUuid: data.userUuid.present ? data.userUuid.value : this.userUuid,
      userName: data.userName.present ? data.userName.value : this.userName,
      isMine: data.isMine.present ? data.isMine.value : this.isMine,
      formVersion: data.formVersion.present
          ? data.formVersion.value
          : this.formVersion,
      latitude: data.latitude.present ? data.latitude.value : this.latitude,
      longitude: data.longitude.present ? data.longitude.value : this.longitude,
      gpsAccuracy: data.gpsAccuracy.present
          ? data.gpsAccuracy.value
          : this.gpsAccuracy,
      altitude: data.altitude.present ? data.altitude.value : this.altitude,
      locationTimestamp: data.locationTimestamp.present
          ? data.locationTimestamp.value
          : this.locationTimestamp,
      locationSource: data.locationSource.present
          ? data.locationSource.value
          : this.locationSource,
      formDataJson: data.formDataJson.present
          ? data.formDataJson.value
          : this.formDataJson,
      status: data.status.present ? data.status.value : this.status,
      serverVersion: data.serverVersion.present
          ? data.serverVersion.value
          : this.serverVersion,
      hasConflict: data.hasConflict.present
          ? data.hasConflict.value
          : this.hasConflict,
      deleted: data.deleted.present ? data.deleted.value : this.deleted,
      clientCreatedAt: data.clientCreatedAt.present
          ? data.clientCreatedAt.value
          : this.clientCreatedAt,
      clientUpdatedAt: data.clientUpdatedAt.present
          ? data.clientUpdatedAt.value
          : this.clientUpdatedAt,
      syncState: data.syncState.present ? data.syncState.value : this.syncState,
      syncError: data.syncError.present ? data.syncError.value : this.syncError,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Record(')
          ..write('uuid: $uuid, ')
          ..write('projectUuid: $projectUuid, ')
          ..write('code: $code, ')
          ..write('localCode: $localCode, ')
          ..write('userUuid: $userUuid, ')
          ..write('userName: $userName, ')
          ..write('isMine: $isMine, ')
          ..write('formVersion: $formVersion, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('gpsAccuracy: $gpsAccuracy, ')
          ..write('altitude: $altitude, ')
          ..write('locationTimestamp: $locationTimestamp, ')
          ..write('locationSource: $locationSource, ')
          ..write('formDataJson: $formDataJson, ')
          ..write('status: $status, ')
          ..write('serverVersion: $serverVersion, ')
          ..write('hasConflict: $hasConflict, ')
          ..write('deleted: $deleted, ')
          ..write('clientCreatedAt: $clientCreatedAt, ')
          ..write('clientUpdatedAt: $clientUpdatedAt, ')
          ..write('syncState: $syncState, ')
          ..write('syncError: $syncError')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hashAll([
    uuid,
    projectUuid,
    code,
    localCode,
    userUuid,
    userName,
    isMine,
    formVersion,
    latitude,
    longitude,
    gpsAccuracy,
    altitude,
    locationTimestamp,
    locationSource,
    formDataJson,
    status,
    serverVersion,
    hasConflict,
    deleted,
    clientCreatedAt,
    clientUpdatedAt,
    syncState,
    syncError,
  ]);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Record &&
          other.uuid == this.uuid &&
          other.projectUuid == this.projectUuid &&
          other.code == this.code &&
          other.localCode == this.localCode &&
          other.userUuid == this.userUuid &&
          other.userName == this.userName &&
          other.isMine == this.isMine &&
          other.formVersion == this.formVersion &&
          other.latitude == this.latitude &&
          other.longitude == this.longitude &&
          other.gpsAccuracy == this.gpsAccuracy &&
          other.altitude == this.altitude &&
          other.locationTimestamp == this.locationTimestamp &&
          other.locationSource == this.locationSource &&
          other.formDataJson == this.formDataJson &&
          other.status == this.status &&
          other.serverVersion == this.serverVersion &&
          other.hasConflict == this.hasConflict &&
          other.deleted == this.deleted &&
          other.clientCreatedAt == this.clientCreatedAt &&
          other.clientUpdatedAt == this.clientUpdatedAt &&
          other.syncState == this.syncState &&
          other.syncError == this.syncError);
}

class RecordsCompanion extends UpdateCompanion<Record> {
  final Value<String> uuid;
  final Value<String> projectUuid;
  final Value<String?> code;
  final Value<String?> localCode;
  final Value<String> userUuid;
  final Value<String> userName;
  final Value<bool> isMine;
  final Value<int> formVersion;
  final Value<double?> latitude;
  final Value<double?> longitude;
  final Value<double?> gpsAccuracy;
  final Value<double?> altitude;
  final Value<DateTime?> locationTimestamp;
  final Value<String> locationSource;
  final Value<String> formDataJson;
  final Value<String> status;
  final Value<int?> serverVersion;
  final Value<bool> hasConflict;
  final Value<bool> deleted;
  final Value<DateTime> clientCreatedAt;
  final Value<DateTime> clientUpdatedAt;
  final Value<SyncState> syncState;
  final Value<String?> syncError;
  final Value<int> rowid;
  const RecordsCompanion({
    this.uuid = const Value.absent(),
    this.projectUuid = const Value.absent(),
    this.code = const Value.absent(),
    this.localCode = const Value.absent(),
    this.userUuid = const Value.absent(),
    this.userName = const Value.absent(),
    this.isMine = const Value.absent(),
    this.formVersion = const Value.absent(),
    this.latitude = const Value.absent(),
    this.longitude = const Value.absent(),
    this.gpsAccuracy = const Value.absent(),
    this.altitude = const Value.absent(),
    this.locationTimestamp = const Value.absent(),
    this.locationSource = const Value.absent(),
    this.formDataJson = const Value.absent(),
    this.status = const Value.absent(),
    this.serverVersion = const Value.absent(),
    this.hasConflict = const Value.absent(),
    this.deleted = const Value.absent(),
    this.clientCreatedAt = const Value.absent(),
    this.clientUpdatedAt = const Value.absent(),
    this.syncState = const Value.absent(),
    this.syncError = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  RecordsCompanion.insert({
    required String uuid,
    required String projectUuid,
    this.code = const Value.absent(),
    this.localCode = const Value.absent(),
    required String userUuid,
    required String userName,
    required bool isMine,
    required int formVersion,
    this.latitude = const Value.absent(),
    this.longitude = const Value.absent(),
    this.gpsAccuracy = const Value.absent(),
    this.altitude = const Value.absent(),
    this.locationTimestamp = const Value.absent(),
    this.locationSource = const Value.absent(),
    this.formDataJson = const Value.absent(),
    this.status = const Value.absent(),
    this.serverVersion = const Value.absent(),
    this.hasConflict = const Value.absent(),
    this.deleted = const Value.absent(),
    required DateTime clientCreatedAt,
    required DateTime clientUpdatedAt,
    required SyncState syncState,
    this.syncError = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : uuid = Value(uuid),
       projectUuid = Value(projectUuid),
       userUuid = Value(userUuid),
       userName = Value(userName),
       isMine = Value(isMine),
       formVersion = Value(formVersion),
       clientCreatedAt = Value(clientCreatedAt),
       clientUpdatedAt = Value(clientUpdatedAt),
       syncState = Value(syncState);
  static Insertable<Record> custom({
    Expression<String>? uuid,
    Expression<String>? projectUuid,
    Expression<String>? code,
    Expression<String>? localCode,
    Expression<String>? userUuid,
    Expression<String>? userName,
    Expression<bool>? isMine,
    Expression<int>? formVersion,
    Expression<double>? latitude,
    Expression<double>? longitude,
    Expression<double>? gpsAccuracy,
    Expression<double>? altitude,
    Expression<DateTime>? locationTimestamp,
    Expression<String>? locationSource,
    Expression<String>? formDataJson,
    Expression<String>? status,
    Expression<int>? serverVersion,
    Expression<bool>? hasConflict,
    Expression<bool>? deleted,
    Expression<DateTime>? clientCreatedAt,
    Expression<DateTime>? clientUpdatedAt,
    Expression<int>? syncState,
    Expression<String>? syncError,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (uuid != null) 'uuid': uuid,
      if (projectUuid != null) 'project_uuid': projectUuid,
      if (code != null) 'code': code,
      if (localCode != null) 'local_code': localCode,
      if (userUuid != null) 'user_uuid': userUuid,
      if (userName != null) 'user_name': userName,
      if (isMine != null) 'is_mine': isMine,
      if (formVersion != null) 'form_version': formVersion,
      if (latitude != null) 'latitude': latitude,
      if (longitude != null) 'longitude': longitude,
      if (gpsAccuracy != null) 'gps_accuracy': gpsAccuracy,
      if (altitude != null) 'altitude': altitude,
      if (locationTimestamp != null) 'location_timestamp': locationTimestamp,
      if (locationSource != null) 'location_source': locationSource,
      if (formDataJson != null) 'form_data_json': formDataJson,
      if (status != null) 'status': status,
      if (serverVersion != null) 'server_version': serverVersion,
      if (hasConflict != null) 'has_conflict': hasConflict,
      if (deleted != null) 'deleted': deleted,
      if (clientCreatedAt != null) 'client_created_at': clientCreatedAt,
      if (clientUpdatedAt != null) 'client_updated_at': clientUpdatedAt,
      if (syncState != null) 'sync_state': syncState,
      if (syncError != null) 'sync_error': syncError,
      if (rowid != null) 'rowid': rowid,
    });
  }

  RecordsCompanion copyWith({
    Value<String>? uuid,
    Value<String>? projectUuid,
    Value<String?>? code,
    Value<String?>? localCode,
    Value<String>? userUuid,
    Value<String>? userName,
    Value<bool>? isMine,
    Value<int>? formVersion,
    Value<double?>? latitude,
    Value<double?>? longitude,
    Value<double?>? gpsAccuracy,
    Value<double?>? altitude,
    Value<DateTime?>? locationTimestamp,
    Value<String>? locationSource,
    Value<String>? formDataJson,
    Value<String>? status,
    Value<int?>? serverVersion,
    Value<bool>? hasConflict,
    Value<bool>? deleted,
    Value<DateTime>? clientCreatedAt,
    Value<DateTime>? clientUpdatedAt,
    Value<SyncState>? syncState,
    Value<String?>? syncError,
    Value<int>? rowid,
  }) {
    return RecordsCompanion(
      uuid: uuid ?? this.uuid,
      projectUuid: projectUuid ?? this.projectUuid,
      code: code ?? this.code,
      localCode: localCode ?? this.localCode,
      userUuid: userUuid ?? this.userUuid,
      userName: userName ?? this.userName,
      isMine: isMine ?? this.isMine,
      formVersion: formVersion ?? this.formVersion,
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      gpsAccuracy: gpsAccuracy ?? this.gpsAccuracy,
      altitude: altitude ?? this.altitude,
      locationTimestamp: locationTimestamp ?? this.locationTimestamp,
      locationSource: locationSource ?? this.locationSource,
      formDataJson: formDataJson ?? this.formDataJson,
      status: status ?? this.status,
      serverVersion: serverVersion ?? this.serverVersion,
      hasConflict: hasConflict ?? this.hasConflict,
      deleted: deleted ?? this.deleted,
      clientCreatedAt: clientCreatedAt ?? this.clientCreatedAt,
      clientUpdatedAt: clientUpdatedAt ?? this.clientUpdatedAt,
      syncState: syncState ?? this.syncState,
      syncError: syncError ?? this.syncError,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (uuid.present) {
      map['uuid'] = Variable<String>(uuid.value);
    }
    if (projectUuid.present) {
      map['project_uuid'] = Variable<String>(projectUuid.value);
    }
    if (code.present) {
      map['code'] = Variable<String>(code.value);
    }
    if (localCode.present) {
      map['local_code'] = Variable<String>(localCode.value);
    }
    if (userUuid.present) {
      map['user_uuid'] = Variable<String>(userUuid.value);
    }
    if (userName.present) {
      map['user_name'] = Variable<String>(userName.value);
    }
    if (isMine.present) {
      map['is_mine'] = Variable<bool>(isMine.value);
    }
    if (formVersion.present) {
      map['form_version'] = Variable<int>(formVersion.value);
    }
    if (latitude.present) {
      map['latitude'] = Variable<double>(latitude.value);
    }
    if (longitude.present) {
      map['longitude'] = Variable<double>(longitude.value);
    }
    if (gpsAccuracy.present) {
      map['gps_accuracy'] = Variable<double>(gpsAccuracy.value);
    }
    if (altitude.present) {
      map['altitude'] = Variable<double>(altitude.value);
    }
    if (locationTimestamp.present) {
      map['location_timestamp'] = Variable<DateTime>(locationTimestamp.value);
    }
    if (locationSource.present) {
      map['location_source'] = Variable<String>(locationSource.value);
    }
    if (formDataJson.present) {
      map['form_data_json'] = Variable<String>(formDataJson.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (serverVersion.present) {
      map['server_version'] = Variable<int>(serverVersion.value);
    }
    if (hasConflict.present) {
      map['has_conflict'] = Variable<bool>(hasConflict.value);
    }
    if (deleted.present) {
      map['deleted'] = Variable<bool>(deleted.value);
    }
    if (clientCreatedAt.present) {
      map['client_created_at'] = Variable<DateTime>(clientCreatedAt.value);
    }
    if (clientUpdatedAt.present) {
      map['client_updated_at'] = Variable<DateTime>(clientUpdatedAt.value);
    }
    if (syncState.present) {
      map['sync_state'] = Variable<int>(
        $RecordsTable.$convertersyncState.toSql(syncState.value),
      );
    }
    if (syncError.present) {
      map['sync_error'] = Variable<String>(syncError.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('RecordsCompanion(')
          ..write('uuid: $uuid, ')
          ..write('projectUuid: $projectUuid, ')
          ..write('code: $code, ')
          ..write('localCode: $localCode, ')
          ..write('userUuid: $userUuid, ')
          ..write('userName: $userName, ')
          ..write('isMine: $isMine, ')
          ..write('formVersion: $formVersion, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('gpsAccuracy: $gpsAccuracy, ')
          ..write('altitude: $altitude, ')
          ..write('locationTimestamp: $locationTimestamp, ')
          ..write('locationSource: $locationSource, ')
          ..write('formDataJson: $formDataJson, ')
          ..write('status: $status, ')
          ..write('serverVersion: $serverVersion, ')
          ..write('hasConflict: $hasConflict, ')
          ..write('deleted: $deleted, ')
          ..write('clientCreatedAt: $clientCreatedAt, ')
          ..write('clientUpdatedAt: $clientUpdatedAt, ')
          ..write('syncState: $syncState, ')
          ..write('syncError: $syncError, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $PhotosTable extends Photos with TableInfo<$PhotosTable, Photo> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $PhotosTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _uuidMeta = const VerificationMeta('uuid');
  @override
  late final GeneratedColumn<String> uuid = GeneratedColumn<String>(
    'uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _recordUuidMeta = const VerificationMeta(
    'recordUuid',
  );
  @override
  late final GeneratedColumn<String> recordUuid = GeneratedColumn<String>(
    'record_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _projectUuidMeta = const VerificationMeta(
    'projectUuid',
  );
  @override
  late final GeneratedColumn<String> projectUuid = GeneratedColumn<String>(
    'project_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _localPathMeta = const VerificationMeta(
    'localPath',
  );
  @override
  late final GeneratedColumn<String> localPath = GeneratedColumn<String>(
    'local_path',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _positionMeta = const VerificationMeta(
    'position',
  );
  @override
  late final GeneratedColumn<int> position = GeneratedColumn<int>(
    'position',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _numberMeta = const VerificationMeta('number');
  @override
  late final GeneratedColumn<int> number = GeneratedColumn<int>(
    'number',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _isPrimaryMeta = const VerificationMeta(
    'isPrimary',
  );
  @override
  late final GeneratedColumn<bool> isPrimary = GeneratedColumn<bool>(
    'is_primary',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("is_primary" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _fieldKeyMeta = const VerificationMeta(
    'fieldKey',
  );
  @override
  late final GeneratedColumn<String> fieldKey = GeneratedColumn<String>(
    'field_key',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _latitudeMeta = const VerificationMeta(
    'latitude',
  );
  @override
  late final GeneratedColumn<double> latitude = GeneratedColumn<double>(
    'latitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _longitudeMeta = const VerificationMeta(
    'longitude',
  );
  @override
  late final GeneratedColumn<double> longitude = GeneratedColumn<double>(
    'longitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _capturedAtMeta = const VerificationMeta(
    'capturedAt',
  );
  @override
  late final GeneratedColumn<DateTime> capturedAt = GeneratedColumn<DateTime>(
    'captured_at',
    aliasedName,
    true,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _sha256Meta = const VerificationMeta('sha256');
  @override
  late final GeneratedColumn<String> sha256 = GeneratedColumn<String>(
    'sha256',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _widthMeta = const VerificationMeta('width');
  @override
  late final GeneratedColumn<int> width = GeneratedColumn<int>(
    'width',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _heightMeta = const VerificationMeta('height');
  @override
  late final GeneratedColumn<int> height = GeneratedColumn<int>(
    'height',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _uploadedMeta = const VerificationMeta(
    'uploaded',
  );
  @override
  late final GeneratedColumn<bool> uploaded = GeneratedColumn<bool>(
    'uploaded',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("uploaded" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _deletedMeta = const VerificationMeta(
    'deleted',
  );
  @override
  late final GeneratedColumn<bool> deleted = GeneratedColumn<bool>(
    'deleted',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("deleted" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _uploadedAtMeta = const VerificationMeta(
    'uploadedAt',
  );
  @override
  late final GeneratedColumn<DateTime> uploadedAt = GeneratedColumn<DateTime>(
    'uploaded_at',
    aliasedName,
    true,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _uploadErrorMeta = const VerificationMeta(
    'uploadError',
  );
  @override
  late final GeneratedColumn<String> uploadError = GeneratedColumn<String>(
    'upload_error',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    uuid,
    recordUuid,
    projectUuid,
    localPath,
    position,
    number,
    isPrimary,
    fieldKey,
    latitude,
    longitude,
    capturedAt,
    sha256,
    width,
    height,
    uploaded,
    deleted,
    uploadedAt,
    uploadError,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'photos';
  @override
  VerificationContext validateIntegrity(
    Insertable<Photo> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('uuid')) {
      context.handle(
        _uuidMeta,
        uuid.isAcceptableOrUnknown(data['uuid']!, _uuidMeta),
      );
    } else if (isInserting) {
      context.missing(_uuidMeta);
    }
    if (data.containsKey('record_uuid')) {
      context.handle(
        _recordUuidMeta,
        recordUuid.isAcceptableOrUnknown(data['record_uuid']!, _recordUuidMeta),
      );
    } else if (isInserting) {
      context.missing(_recordUuidMeta);
    }
    if (data.containsKey('project_uuid')) {
      context.handle(
        _projectUuidMeta,
        projectUuid.isAcceptableOrUnknown(
          data['project_uuid']!,
          _projectUuidMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_projectUuidMeta);
    }
    if (data.containsKey('local_path')) {
      context.handle(
        _localPathMeta,
        localPath.isAcceptableOrUnknown(data['local_path']!, _localPathMeta),
      );
    }
    if (data.containsKey('position')) {
      context.handle(
        _positionMeta,
        position.isAcceptableOrUnknown(data['position']!, _positionMeta),
      );
    }
    if (data.containsKey('number')) {
      context.handle(
        _numberMeta,
        number.isAcceptableOrUnknown(data['number']!, _numberMeta),
      );
    }
    if (data.containsKey('is_primary')) {
      context.handle(
        _isPrimaryMeta,
        isPrimary.isAcceptableOrUnknown(data['is_primary']!, _isPrimaryMeta),
      );
    }
    if (data.containsKey('field_key')) {
      context.handle(
        _fieldKeyMeta,
        fieldKey.isAcceptableOrUnknown(data['field_key']!, _fieldKeyMeta),
      );
    }
    if (data.containsKey('latitude')) {
      context.handle(
        _latitudeMeta,
        latitude.isAcceptableOrUnknown(data['latitude']!, _latitudeMeta),
      );
    }
    if (data.containsKey('longitude')) {
      context.handle(
        _longitudeMeta,
        longitude.isAcceptableOrUnknown(data['longitude']!, _longitudeMeta),
      );
    }
    if (data.containsKey('captured_at')) {
      context.handle(
        _capturedAtMeta,
        capturedAt.isAcceptableOrUnknown(data['captured_at']!, _capturedAtMeta),
      );
    }
    if (data.containsKey('sha256')) {
      context.handle(
        _sha256Meta,
        sha256.isAcceptableOrUnknown(data['sha256']!, _sha256Meta),
      );
    }
    if (data.containsKey('width')) {
      context.handle(
        _widthMeta,
        width.isAcceptableOrUnknown(data['width']!, _widthMeta),
      );
    }
    if (data.containsKey('height')) {
      context.handle(
        _heightMeta,
        height.isAcceptableOrUnknown(data['height']!, _heightMeta),
      );
    }
    if (data.containsKey('uploaded')) {
      context.handle(
        _uploadedMeta,
        uploaded.isAcceptableOrUnknown(data['uploaded']!, _uploadedMeta),
      );
    }
    if (data.containsKey('deleted')) {
      context.handle(
        _deletedMeta,
        deleted.isAcceptableOrUnknown(data['deleted']!, _deletedMeta),
      );
    }
    if (data.containsKey('uploaded_at')) {
      context.handle(
        _uploadedAtMeta,
        uploadedAt.isAcceptableOrUnknown(data['uploaded_at']!, _uploadedAtMeta),
      );
    }
    if (data.containsKey('upload_error')) {
      context.handle(
        _uploadErrorMeta,
        uploadError.isAcceptableOrUnknown(
          data['upload_error']!,
          _uploadErrorMeta,
        ),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {uuid};
  @override
  Photo map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Photo(
      uuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}uuid'],
      )!,
      recordUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}record_uuid'],
      )!,
      projectUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}project_uuid'],
      )!,
      localPath: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}local_path'],
      ),
      position: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}position'],
      )!,
      number: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}number'],
      ),
      isPrimary: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}is_primary'],
      )!,
      fieldKey: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}field_key'],
      ),
      latitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}latitude'],
      ),
      longitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}longitude'],
      ),
      capturedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}captured_at'],
      ),
      sha256: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}sha256'],
      ),
      width: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}width'],
      ),
      height: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}height'],
      ),
      uploaded: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}uploaded'],
      )!,
      deleted: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}deleted'],
      )!,
      uploadedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}uploaded_at'],
      ),
      uploadError: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}upload_error'],
      ),
    );
  }

  @override
  $PhotosTable createAlias(String alias) {
    return $PhotosTable(attachedDatabase, alias);
  }
}

class Photo extends DataClass implements Insertable<Photo> {
  final String uuid;
  final String recordUuid;
  final String projectUuid;

  /// Ficheiro no armazenamento da app, relativo à pasta de documentos (ex.: `photos/<registo>/<foto>.jpg`; instalações
  /// antigas têm caminhos absolutos — ver PhotoStorage.file). Nulo para fotos de colegas e para fotos enviadas há
  /// mais de 30 dias (o original apaga-se do telemóvel; vê-se a do servidor).
  final String? localPath;
  final int position;

  /// Número da foto no registo, dado pelo servidor pela hora em que foi tirada (código SV-2026-000040-1). Nulo
  /// até o servidor o confirmar.
  final int? number;
  final bool isPrimary;
  final String? fieldKey;
  final double? latitude;
  final double? longitude;
  final DateTime? capturedAt;
  final String? sha256;
  final int? width;
  final int? height;

  /// O servidor já tem o ficheiro.
  final bool uploaded;
  final bool deleted;

  /// Quando o envio foi confirmado neste telemóvel (conta os 30 dias até apagar o original).
  final DateTime? uploadedAt;

  /// Recusa definitiva do servidor ao enviar o ficheiro (forbidden | checksum_mismatch): não se repete sozinho;
  /// aparece no ecrã Problemas para reenviar ou descartar.
  final String? uploadError;
  const Photo({
    required this.uuid,
    required this.recordUuid,
    required this.projectUuid,
    this.localPath,
    required this.position,
    this.number,
    required this.isPrimary,
    this.fieldKey,
    this.latitude,
    this.longitude,
    this.capturedAt,
    this.sha256,
    this.width,
    this.height,
    required this.uploaded,
    required this.deleted,
    this.uploadedAt,
    this.uploadError,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['uuid'] = Variable<String>(uuid);
    map['record_uuid'] = Variable<String>(recordUuid);
    map['project_uuid'] = Variable<String>(projectUuid);
    if (!nullToAbsent || localPath != null) {
      map['local_path'] = Variable<String>(localPath);
    }
    map['position'] = Variable<int>(position);
    if (!nullToAbsent || number != null) {
      map['number'] = Variable<int>(number);
    }
    map['is_primary'] = Variable<bool>(isPrimary);
    if (!nullToAbsent || fieldKey != null) {
      map['field_key'] = Variable<String>(fieldKey);
    }
    if (!nullToAbsent || latitude != null) {
      map['latitude'] = Variable<double>(latitude);
    }
    if (!nullToAbsent || longitude != null) {
      map['longitude'] = Variable<double>(longitude);
    }
    if (!nullToAbsent || capturedAt != null) {
      map['captured_at'] = Variable<DateTime>(capturedAt);
    }
    if (!nullToAbsent || sha256 != null) {
      map['sha256'] = Variable<String>(sha256);
    }
    if (!nullToAbsent || width != null) {
      map['width'] = Variable<int>(width);
    }
    if (!nullToAbsent || height != null) {
      map['height'] = Variable<int>(height);
    }
    map['uploaded'] = Variable<bool>(uploaded);
    map['deleted'] = Variable<bool>(deleted);
    if (!nullToAbsent || uploadedAt != null) {
      map['uploaded_at'] = Variable<DateTime>(uploadedAt);
    }
    if (!nullToAbsent || uploadError != null) {
      map['upload_error'] = Variable<String>(uploadError);
    }
    return map;
  }

  PhotosCompanion toCompanion(bool nullToAbsent) {
    return PhotosCompanion(
      uuid: Value(uuid),
      recordUuid: Value(recordUuid),
      projectUuid: Value(projectUuid),
      localPath: localPath == null && nullToAbsent
          ? const Value.absent()
          : Value(localPath),
      position: Value(position),
      number: number == null && nullToAbsent
          ? const Value.absent()
          : Value(number),
      isPrimary: Value(isPrimary),
      fieldKey: fieldKey == null && nullToAbsent
          ? const Value.absent()
          : Value(fieldKey),
      latitude: latitude == null && nullToAbsent
          ? const Value.absent()
          : Value(latitude),
      longitude: longitude == null && nullToAbsent
          ? const Value.absent()
          : Value(longitude),
      capturedAt: capturedAt == null && nullToAbsent
          ? const Value.absent()
          : Value(capturedAt),
      sha256: sha256 == null && nullToAbsent
          ? const Value.absent()
          : Value(sha256),
      width: width == null && nullToAbsent
          ? const Value.absent()
          : Value(width),
      height: height == null && nullToAbsent
          ? const Value.absent()
          : Value(height),
      uploaded: Value(uploaded),
      deleted: Value(deleted),
      uploadedAt: uploadedAt == null && nullToAbsent
          ? const Value.absent()
          : Value(uploadedAt),
      uploadError: uploadError == null && nullToAbsent
          ? const Value.absent()
          : Value(uploadError),
    );
  }

  factory Photo.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Photo(
      uuid: serializer.fromJson<String>(json['uuid']),
      recordUuid: serializer.fromJson<String>(json['recordUuid']),
      projectUuid: serializer.fromJson<String>(json['projectUuid']),
      localPath: serializer.fromJson<String?>(json['localPath']),
      position: serializer.fromJson<int>(json['position']),
      number: serializer.fromJson<int?>(json['number']),
      isPrimary: serializer.fromJson<bool>(json['isPrimary']),
      fieldKey: serializer.fromJson<String?>(json['fieldKey']),
      latitude: serializer.fromJson<double?>(json['latitude']),
      longitude: serializer.fromJson<double?>(json['longitude']),
      capturedAt: serializer.fromJson<DateTime?>(json['capturedAt']),
      sha256: serializer.fromJson<String?>(json['sha256']),
      width: serializer.fromJson<int?>(json['width']),
      height: serializer.fromJson<int?>(json['height']),
      uploaded: serializer.fromJson<bool>(json['uploaded']),
      deleted: serializer.fromJson<bool>(json['deleted']),
      uploadedAt: serializer.fromJson<DateTime?>(json['uploadedAt']),
      uploadError: serializer.fromJson<String?>(json['uploadError']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'uuid': serializer.toJson<String>(uuid),
      'recordUuid': serializer.toJson<String>(recordUuid),
      'projectUuid': serializer.toJson<String>(projectUuid),
      'localPath': serializer.toJson<String?>(localPath),
      'position': serializer.toJson<int>(position),
      'number': serializer.toJson<int?>(number),
      'isPrimary': serializer.toJson<bool>(isPrimary),
      'fieldKey': serializer.toJson<String?>(fieldKey),
      'latitude': serializer.toJson<double?>(latitude),
      'longitude': serializer.toJson<double?>(longitude),
      'capturedAt': serializer.toJson<DateTime?>(capturedAt),
      'sha256': serializer.toJson<String?>(sha256),
      'width': serializer.toJson<int?>(width),
      'height': serializer.toJson<int?>(height),
      'uploaded': serializer.toJson<bool>(uploaded),
      'deleted': serializer.toJson<bool>(deleted),
      'uploadedAt': serializer.toJson<DateTime?>(uploadedAt),
      'uploadError': serializer.toJson<String?>(uploadError),
    };
  }

  Photo copyWith({
    String? uuid,
    String? recordUuid,
    String? projectUuid,
    Value<String?> localPath = const Value.absent(),
    int? position,
    Value<int?> number = const Value.absent(),
    bool? isPrimary,
    Value<String?> fieldKey = const Value.absent(),
    Value<double?> latitude = const Value.absent(),
    Value<double?> longitude = const Value.absent(),
    Value<DateTime?> capturedAt = const Value.absent(),
    Value<String?> sha256 = const Value.absent(),
    Value<int?> width = const Value.absent(),
    Value<int?> height = const Value.absent(),
    bool? uploaded,
    bool? deleted,
    Value<DateTime?> uploadedAt = const Value.absent(),
    Value<String?> uploadError = const Value.absent(),
  }) => Photo(
    uuid: uuid ?? this.uuid,
    recordUuid: recordUuid ?? this.recordUuid,
    projectUuid: projectUuid ?? this.projectUuid,
    localPath: localPath.present ? localPath.value : this.localPath,
    position: position ?? this.position,
    number: number.present ? number.value : this.number,
    isPrimary: isPrimary ?? this.isPrimary,
    fieldKey: fieldKey.present ? fieldKey.value : this.fieldKey,
    latitude: latitude.present ? latitude.value : this.latitude,
    longitude: longitude.present ? longitude.value : this.longitude,
    capturedAt: capturedAt.present ? capturedAt.value : this.capturedAt,
    sha256: sha256.present ? sha256.value : this.sha256,
    width: width.present ? width.value : this.width,
    height: height.present ? height.value : this.height,
    uploaded: uploaded ?? this.uploaded,
    deleted: deleted ?? this.deleted,
    uploadedAt: uploadedAt.present ? uploadedAt.value : this.uploadedAt,
    uploadError: uploadError.present ? uploadError.value : this.uploadError,
  );
  Photo copyWithCompanion(PhotosCompanion data) {
    return Photo(
      uuid: data.uuid.present ? data.uuid.value : this.uuid,
      recordUuid: data.recordUuid.present
          ? data.recordUuid.value
          : this.recordUuid,
      projectUuid: data.projectUuid.present
          ? data.projectUuid.value
          : this.projectUuid,
      localPath: data.localPath.present ? data.localPath.value : this.localPath,
      position: data.position.present ? data.position.value : this.position,
      number: data.number.present ? data.number.value : this.number,
      isPrimary: data.isPrimary.present ? data.isPrimary.value : this.isPrimary,
      fieldKey: data.fieldKey.present ? data.fieldKey.value : this.fieldKey,
      latitude: data.latitude.present ? data.latitude.value : this.latitude,
      longitude: data.longitude.present ? data.longitude.value : this.longitude,
      capturedAt: data.capturedAt.present
          ? data.capturedAt.value
          : this.capturedAt,
      sha256: data.sha256.present ? data.sha256.value : this.sha256,
      width: data.width.present ? data.width.value : this.width,
      height: data.height.present ? data.height.value : this.height,
      uploaded: data.uploaded.present ? data.uploaded.value : this.uploaded,
      deleted: data.deleted.present ? data.deleted.value : this.deleted,
      uploadedAt: data.uploadedAt.present
          ? data.uploadedAt.value
          : this.uploadedAt,
      uploadError: data.uploadError.present
          ? data.uploadError.value
          : this.uploadError,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Photo(')
          ..write('uuid: $uuid, ')
          ..write('recordUuid: $recordUuid, ')
          ..write('projectUuid: $projectUuid, ')
          ..write('localPath: $localPath, ')
          ..write('position: $position, ')
          ..write('number: $number, ')
          ..write('isPrimary: $isPrimary, ')
          ..write('fieldKey: $fieldKey, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('capturedAt: $capturedAt, ')
          ..write('sha256: $sha256, ')
          ..write('width: $width, ')
          ..write('height: $height, ')
          ..write('uploaded: $uploaded, ')
          ..write('deleted: $deleted, ')
          ..write('uploadedAt: $uploadedAt, ')
          ..write('uploadError: $uploadError')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    uuid,
    recordUuid,
    projectUuid,
    localPath,
    position,
    number,
    isPrimary,
    fieldKey,
    latitude,
    longitude,
    capturedAt,
    sha256,
    width,
    height,
    uploaded,
    deleted,
    uploadedAt,
    uploadError,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Photo &&
          other.uuid == this.uuid &&
          other.recordUuid == this.recordUuid &&
          other.projectUuid == this.projectUuid &&
          other.localPath == this.localPath &&
          other.position == this.position &&
          other.number == this.number &&
          other.isPrimary == this.isPrimary &&
          other.fieldKey == this.fieldKey &&
          other.latitude == this.latitude &&
          other.longitude == this.longitude &&
          other.capturedAt == this.capturedAt &&
          other.sha256 == this.sha256 &&
          other.width == this.width &&
          other.height == this.height &&
          other.uploaded == this.uploaded &&
          other.deleted == this.deleted &&
          other.uploadedAt == this.uploadedAt &&
          other.uploadError == this.uploadError);
}

class PhotosCompanion extends UpdateCompanion<Photo> {
  final Value<String> uuid;
  final Value<String> recordUuid;
  final Value<String> projectUuid;
  final Value<String?> localPath;
  final Value<int> position;
  final Value<int?> number;
  final Value<bool> isPrimary;
  final Value<String?> fieldKey;
  final Value<double?> latitude;
  final Value<double?> longitude;
  final Value<DateTime?> capturedAt;
  final Value<String?> sha256;
  final Value<int?> width;
  final Value<int?> height;
  final Value<bool> uploaded;
  final Value<bool> deleted;
  final Value<DateTime?> uploadedAt;
  final Value<String?> uploadError;
  final Value<int> rowid;
  const PhotosCompanion({
    this.uuid = const Value.absent(),
    this.recordUuid = const Value.absent(),
    this.projectUuid = const Value.absent(),
    this.localPath = const Value.absent(),
    this.position = const Value.absent(),
    this.number = const Value.absent(),
    this.isPrimary = const Value.absent(),
    this.fieldKey = const Value.absent(),
    this.latitude = const Value.absent(),
    this.longitude = const Value.absent(),
    this.capturedAt = const Value.absent(),
    this.sha256 = const Value.absent(),
    this.width = const Value.absent(),
    this.height = const Value.absent(),
    this.uploaded = const Value.absent(),
    this.deleted = const Value.absent(),
    this.uploadedAt = const Value.absent(),
    this.uploadError = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  PhotosCompanion.insert({
    required String uuid,
    required String recordUuid,
    required String projectUuid,
    this.localPath = const Value.absent(),
    this.position = const Value.absent(),
    this.number = const Value.absent(),
    this.isPrimary = const Value.absent(),
    this.fieldKey = const Value.absent(),
    this.latitude = const Value.absent(),
    this.longitude = const Value.absent(),
    this.capturedAt = const Value.absent(),
    this.sha256 = const Value.absent(),
    this.width = const Value.absent(),
    this.height = const Value.absent(),
    this.uploaded = const Value.absent(),
    this.deleted = const Value.absent(),
    this.uploadedAt = const Value.absent(),
    this.uploadError = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : uuid = Value(uuid),
       recordUuid = Value(recordUuid),
       projectUuid = Value(projectUuid);
  static Insertable<Photo> custom({
    Expression<String>? uuid,
    Expression<String>? recordUuid,
    Expression<String>? projectUuid,
    Expression<String>? localPath,
    Expression<int>? position,
    Expression<int>? number,
    Expression<bool>? isPrimary,
    Expression<String>? fieldKey,
    Expression<double>? latitude,
    Expression<double>? longitude,
    Expression<DateTime>? capturedAt,
    Expression<String>? sha256,
    Expression<int>? width,
    Expression<int>? height,
    Expression<bool>? uploaded,
    Expression<bool>? deleted,
    Expression<DateTime>? uploadedAt,
    Expression<String>? uploadError,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (uuid != null) 'uuid': uuid,
      if (recordUuid != null) 'record_uuid': recordUuid,
      if (projectUuid != null) 'project_uuid': projectUuid,
      if (localPath != null) 'local_path': localPath,
      if (position != null) 'position': position,
      if (number != null) 'number': number,
      if (isPrimary != null) 'is_primary': isPrimary,
      if (fieldKey != null) 'field_key': fieldKey,
      if (latitude != null) 'latitude': latitude,
      if (longitude != null) 'longitude': longitude,
      if (capturedAt != null) 'captured_at': capturedAt,
      if (sha256 != null) 'sha256': sha256,
      if (width != null) 'width': width,
      if (height != null) 'height': height,
      if (uploaded != null) 'uploaded': uploaded,
      if (deleted != null) 'deleted': deleted,
      if (uploadedAt != null) 'uploaded_at': uploadedAt,
      if (uploadError != null) 'upload_error': uploadError,
      if (rowid != null) 'rowid': rowid,
    });
  }

  PhotosCompanion copyWith({
    Value<String>? uuid,
    Value<String>? recordUuid,
    Value<String>? projectUuid,
    Value<String?>? localPath,
    Value<int>? position,
    Value<int?>? number,
    Value<bool>? isPrimary,
    Value<String?>? fieldKey,
    Value<double?>? latitude,
    Value<double?>? longitude,
    Value<DateTime?>? capturedAt,
    Value<String?>? sha256,
    Value<int?>? width,
    Value<int?>? height,
    Value<bool>? uploaded,
    Value<bool>? deleted,
    Value<DateTime?>? uploadedAt,
    Value<String?>? uploadError,
    Value<int>? rowid,
  }) {
    return PhotosCompanion(
      uuid: uuid ?? this.uuid,
      recordUuid: recordUuid ?? this.recordUuid,
      projectUuid: projectUuid ?? this.projectUuid,
      localPath: localPath ?? this.localPath,
      position: position ?? this.position,
      number: number ?? this.number,
      isPrimary: isPrimary ?? this.isPrimary,
      fieldKey: fieldKey ?? this.fieldKey,
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      capturedAt: capturedAt ?? this.capturedAt,
      sha256: sha256 ?? this.sha256,
      width: width ?? this.width,
      height: height ?? this.height,
      uploaded: uploaded ?? this.uploaded,
      deleted: deleted ?? this.deleted,
      uploadedAt: uploadedAt ?? this.uploadedAt,
      uploadError: uploadError ?? this.uploadError,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (uuid.present) {
      map['uuid'] = Variable<String>(uuid.value);
    }
    if (recordUuid.present) {
      map['record_uuid'] = Variable<String>(recordUuid.value);
    }
    if (projectUuid.present) {
      map['project_uuid'] = Variable<String>(projectUuid.value);
    }
    if (localPath.present) {
      map['local_path'] = Variable<String>(localPath.value);
    }
    if (position.present) {
      map['position'] = Variable<int>(position.value);
    }
    if (number.present) {
      map['number'] = Variable<int>(number.value);
    }
    if (isPrimary.present) {
      map['is_primary'] = Variable<bool>(isPrimary.value);
    }
    if (fieldKey.present) {
      map['field_key'] = Variable<String>(fieldKey.value);
    }
    if (latitude.present) {
      map['latitude'] = Variable<double>(latitude.value);
    }
    if (longitude.present) {
      map['longitude'] = Variable<double>(longitude.value);
    }
    if (capturedAt.present) {
      map['captured_at'] = Variable<DateTime>(capturedAt.value);
    }
    if (sha256.present) {
      map['sha256'] = Variable<String>(sha256.value);
    }
    if (width.present) {
      map['width'] = Variable<int>(width.value);
    }
    if (height.present) {
      map['height'] = Variable<int>(height.value);
    }
    if (uploaded.present) {
      map['uploaded'] = Variable<bool>(uploaded.value);
    }
    if (deleted.present) {
      map['deleted'] = Variable<bool>(deleted.value);
    }
    if (uploadedAt.present) {
      map['uploaded_at'] = Variable<DateTime>(uploadedAt.value);
    }
    if (uploadError.present) {
      map['upload_error'] = Variable<String>(uploadError.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('PhotosCompanion(')
          ..write('uuid: $uuid, ')
          ..write('recordUuid: $recordUuid, ')
          ..write('projectUuid: $projectUuid, ')
          ..write('localPath: $localPath, ')
          ..write('position: $position, ')
          ..write('number: $number, ')
          ..write('isPrimary: $isPrimary, ')
          ..write('fieldKey: $fieldKey, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('capturedAt: $capturedAt, ')
          ..write('sha256: $sha256, ')
          ..write('width: $width, ')
          ..write('height: $height, ')
          ..write('uploaded: $uploaded, ')
          ..write('deleted: $deleted, ')
          ..write('uploadedAt: $uploadedAt, ')
          ..write('uploadError: $uploadError, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $SyncCursorsTable extends SyncCursors
    with TableInfo<$SyncCursorsTable, SyncCursor> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $SyncCursorsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _projectUuidMeta = const VerificationMeta(
    'projectUuid',
  );
  @override
  late final GeneratedColumn<String> projectUuid = GeneratedColumn<String>(
    'project_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _cursorMeta = const VerificationMeta('cursor');
  @override
  late final GeneratedColumn<int> cursor = GeneratedColumn<int>(
    'cursor',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  @override
  List<GeneratedColumn> get $columns => [projectUuid, cursor];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'sync_cursors';
  @override
  VerificationContext validateIntegrity(
    Insertable<SyncCursor> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('project_uuid')) {
      context.handle(
        _projectUuidMeta,
        projectUuid.isAcceptableOrUnknown(
          data['project_uuid']!,
          _projectUuidMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_projectUuidMeta);
    }
    if (data.containsKey('cursor')) {
      context.handle(
        _cursorMeta,
        cursor.isAcceptableOrUnknown(data['cursor']!, _cursorMeta),
      );
    } else if (isInserting) {
      context.missing(_cursorMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {projectUuid};
  @override
  SyncCursor map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return SyncCursor(
      projectUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}project_uuid'],
      )!,
      cursor: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}cursor'],
      )!,
    );
  }

  @override
  $SyncCursorsTable createAlias(String alias) {
    return $SyncCursorsTable(attachedDatabase, alias);
  }
}

class SyncCursor extends DataClass implements Insertable<SyncCursor> {
  final String projectUuid;
  final int cursor;
  const SyncCursor({required this.projectUuid, required this.cursor});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['project_uuid'] = Variable<String>(projectUuid);
    map['cursor'] = Variable<int>(cursor);
    return map;
  }

  SyncCursorsCompanion toCompanion(bool nullToAbsent) {
    return SyncCursorsCompanion(
      projectUuid: Value(projectUuid),
      cursor: Value(cursor),
    );
  }

  factory SyncCursor.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return SyncCursor(
      projectUuid: serializer.fromJson<String>(json['projectUuid']),
      cursor: serializer.fromJson<int>(json['cursor']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'projectUuid': serializer.toJson<String>(projectUuid),
      'cursor': serializer.toJson<int>(cursor),
    };
  }

  SyncCursor copyWith({String? projectUuid, int? cursor}) => SyncCursor(
    projectUuid: projectUuid ?? this.projectUuid,
    cursor: cursor ?? this.cursor,
  );
  SyncCursor copyWithCompanion(SyncCursorsCompanion data) {
    return SyncCursor(
      projectUuid: data.projectUuid.present
          ? data.projectUuid.value
          : this.projectUuid,
      cursor: data.cursor.present ? data.cursor.value : this.cursor,
    );
  }

  @override
  String toString() {
    return (StringBuffer('SyncCursor(')
          ..write('projectUuid: $projectUuid, ')
          ..write('cursor: $cursor')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(projectUuid, cursor);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is SyncCursor &&
          other.projectUuid == this.projectUuid &&
          other.cursor == this.cursor);
}

class SyncCursorsCompanion extends UpdateCompanion<SyncCursor> {
  final Value<String> projectUuid;
  final Value<int> cursor;
  final Value<int> rowid;
  const SyncCursorsCompanion({
    this.projectUuid = const Value.absent(),
    this.cursor = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  SyncCursorsCompanion.insert({
    required String projectUuid,
    required int cursor,
    this.rowid = const Value.absent(),
  }) : projectUuid = Value(projectUuid),
       cursor = Value(cursor);
  static Insertable<SyncCursor> custom({
    Expression<String>? projectUuid,
    Expression<int>? cursor,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (projectUuid != null) 'project_uuid': projectUuid,
      if (cursor != null) 'cursor': cursor,
      if (rowid != null) 'rowid': rowid,
    });
  }

  SyncCursorsCompanion copyWith({
    Value<String>? projectUuid,
    Value<int>? cursor,
    Value<int>? rowid,
  }) {
    return SyncCursorsCompanion(
      projectUuid: projectUuid ?? this.projectUuid,
      cursor: cursor ?? this.cursor,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (projectUuid.present) {
      map['project_uuid'] = Variable<String>(projectUuid.value);
    }
    if (cursor.present) {
      map['cursor'] = Variable<int>(cursor.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('SyncCursorsCompanion(')
          ..write('projectUuid: $projectUuid, ')
          ..write('cursor: $cursor, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $KeyValuesTable extends KeyValues
    with TableInfo<$KeyValuesTable, KeyValue> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $KeyValuesTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _keyMeta = const VerificationMeta('key');
  @override
  late final GeneratedColumn<String> key = GeneratedColumn<String>(
    'key',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _valueMeta = const VerificationMeta('value');
  @override
  late final GeneratedColumn<String> value = GeneratedColumn<String>(
    'value',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  @override
  List<GeneratedColumn> get $columns => [key, value];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'key_values';
  @override
  VerificationContext validateIntegrity(
    Insertable<KeyValue> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('key')) {
      context.handle(
        _keyMeta,
        key.isAcceptableOrUnknown(data['key']!, _keyMeta),
      );
    } else if (isInserting) {
      context.missing(_keyMeta);
    }
    if (data.containsKey('value')) {
      context.handle(
        _valueMeta,
        value.isAcceptableOrUnknown(data['value']!, _valueMeta),
      );
    } else if (isInserting) {
      context.missing(_valueMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {key};
  @override
  KeyValue map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return KeyValue(
      key: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}key'],
      )!,
      value: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}value'],
      )!,
    );
  }

  @override
  $KeyValuesTable createAlias(String alias) {
    return $KeyValuesTable(attachedDatabase, alias);
  }
}

class KeyValue extends DataClass implements Insertable<KeyValue> {
  final String key;
  final String value;
  const KeyValue({required this.key, required this.value});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['key'] = Variable<String>(key);
    map['value'] = Variable<String>(value);
    return map;
  }

  KeyValuesCompanion toCompanion(bool nullToAbsent) {
    return KeyValuesCompanion(key: Value(key), value: Value(value));
  }

  factory KeyValue.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return KeyValue(
      key: serializer.fromJson<String>(json['key']),
      value: serializer.fromJson<String>(json['value']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'key': serializer.toJson<String>(key),
      'value': serializer.toJson<String>(value),
    };
  }

  KeyValue copyWith({String? key, String? value}) =>
      KeyValue(key: key ?? this.key, value: value ?? this.value);
  KeyValue copyWithCompanion(KeyValuesCompanion data) {
    return KeyValue(
      key: data.key.present ? data.key.value : this.key,
      value: data.value.present ? data.value.value : this.value,
    );
  }

  @override
  String toString() {
    return (StringBuffer('KeyValue(')
          ..write('key: $key, ')
          ..write('value: $value')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(key, value);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is KeyValue && other.key == this.key && other.value == this.value);
}

class KeyValuesCompanion extends UpdateCompanion<KeyValue> {
  final Value<String> key;
  final Value<String> value;
  final Value<int> rowid;
  const KeyValuesCompanion({
    this.key = const Value.absent(),
    this.value = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  KeyValuesCompanion.insert({
    required String key,
    required String value,
    this.rowid = const Value.absent(),
  }) : key = Value(key),
       value = Value(value);
  static Insertable<KeyValue> custom({
    Expression<String>? key,
    Expression<String>? value,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (key != null) 'key': key,
      if (value != null) 'value': value,
      if (rowid != null) 'rowid': rowid,
    });
  }

  KeyValuesCompanion copyWith({
    Value<String>? key,
    Value<String>? value,
    Value<int>? rowid,
  }) {
    return KeyValuesCompanion(
      key: key ?? this.key,
      value: value ?? this.value,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (key.present) {
      map['key'] = Variable<String>(key.value);
    }
    if (value.present) {
      map['value'] = Variable<String>(value.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('KeyValuesCompanion(')
          ..write('key: $key, ')
          ..write('value: $value, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $TracksTable extends Tracks with TableInfo<$TracksTable, Track> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TracksTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _uuidMeta = const VerificationMeta('uuid');
  @override
  late final GeneratedColumn<String> uuid = GeneratedColumn<String>(
    'uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _projectUuidMeta = const VerificationMeta(
    'projectUuid',
  );
  @override
  late final GeneratedColumn<String> projectUuid = GeneratedColumn<String>(
    'project_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _userUuidMeta = const VerificationMeta(
    'userUuid',
  );
  @override
  late final GeneratedColumn<String> userUuid = GeneratedColumn<String>(
    'user_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _startedAtMeta = const VerificationMeta(
    'startedAt',
  );
  @override
  late final GeneratedColumn<DateTime> startedAt = GeneratedColumn<DateTime>(
    'started_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _endedAtMeta = const VerificationMeta(
    'endedAt',
  );
  @override
  late final GeneratedColumn<DateTime> endedAt = GeneratedColumn<DateTime>(
    'ended_at',
    aliasedName,
    true,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: false,
  );
  @override
  late final GeneratedColumnWithTypeConverter<TrackStatus, int> status =
      GeneratedColumn<int>(
        'status',
        aliasedName,
        false,
        type: DriftSqlType.int,
        requiredDuringInsert: true,
      ).withConverter<TrackStatus>($TracksTable.$converterstatus);
  static const VerificationMeta _distanceMMeta = const VerificationMeta(
    'distanceM',
  );
  @override
  late final GeneratedColumn<double> distanceM = GeneratedColumn<double>(
    'distance_m',
    aliasedName,
    false,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _durationSMeta = const VerificationMeta(
    'durationS',
  );
  @override
  late final GeneratedColumn<int> durationS = GeneratedColumn<int>(
    'duration_s',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _movingSMeta = const VerificationMeta(
    'movingS',
  );
  @override
  late final GeneratedColumn<int> movingS = GeneratedColumn<int>(
    'moving_s',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _stoppedSMeta = const VerificationMeta(
    'stoppedS',
  );
  @override
  late final GeneratedColumn<int> stoppedS = GeneratedColumn<int>(
    'stopped_s',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _stopsMeta = const VerificationMeta('stops');
  @override
  late final GeneratedColumn<int> stops = GeneratedColumn<int>(
    'stops',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _avgSpeedKmhMeta = const VerificationMeta(
    'avgSpeedKmh',
  );
  @override
  late final GeneratedColumn<double> avgSpeedKmh = GeneratedColumn<double>(
    'avg_speed_kmh',
    aliasedName,
    false,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _avgMovingSpeedKmhMeta = const VerificationMeta(
    'avgMovingSpeedKmh',
  );
  @override
  late final GeneratedColumn<double> avgMovingSpeedKmh =
      GeneratedColumn<double>(
        'avg_moving_speed_kmh',
        aliasedName,
        false,
        type: DriftSqlType.double,
        requiredDuringInsert: false,
        defaultValue: const Constant(0),
      );
  static const VerificationMeta _pointsCountMeta = const VerificationMeta(
    'pointsCount',
  );
  @override
  late final GeneratedColumn<int> pointsCount = GeneratedColumn<int>(
    'points_count',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _pausesMeta = const VerificationMeta('pauses');
  @override
  late final GeneratedColumn<int> pauses = GeneratedColumn<int>(
    'pauses',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _pauseSMeta = const VerificationMeta('pauseS');
  @override
  late final GeneratedColumn<int> pauseS = GeneratedColumn<int>(
    'pause_s',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _unloadsMeta = const VerificationMeta(
    'unloads',
  );
  @override
  late final GeneratedColumn<int> unloads = GeneratedColumn<int>(
    'unloads',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _unloadSMeta = const VerificationMeta(
    'unloadS',
  );
  @override
  late final GeneratedColumn<int> unloadS = GeneratedColumn<int>(
    'unload_s',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _unloadDistanceMMeta = const VerificationMeta(
    'unloadDistanceM',
  );
  @override
  late final GeneratedColumn<double> unloadDistanceM = GeneratedColumn<double>(
    'unload_distance_m',
    aliasedName,
    false,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _formVersionMeta = const VerificationMeta(
    'formVersion',
  );
  @override
  late final GeneratedColumn<int> formVersion = GeneratedColumn<int>(
    'form_version',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _formVersionUuidMeta = const VerificationMeta(
    'formVersionUuid',
  );
  @override
  late final GeneratedColumn<String> formVersionUuid = GeneratedColumn<String>(
    'form_version_uuid',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _formDataJsonMeta = const VerificationMeta(
    'formDataJson',
  );
  @override
  late final GeneratedColumn<String> formDataJson = GeneratedColumn<String>(
    'form_data_json',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _segmentsJsonMeta = const VerificationMeta(
    'segmentsJson',
  );
  @override
  late final GeneratedColumn<String> segmentsJson = GeneratedColumn<String>(
    'segments_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('[]'),
  );
  @override
  late final GeneratedColumnWithTypeConverter<SyncState, int> syncState =
      GeneratedColumn<int>(
        'sync_state',
        aliasedName,
        false,
        type: DriftSqlType.int,
        requiredDuringInsert: true,
      ).withConverter<SyncState>($TracksTable.$convertersyncState);
  static const VerificationMeta _syncErrorMeta = const VerificationMeta(
    'syncError',
  );
  @override
  late final GeneratedColumn<String> syncError = GeneratedColumn<String>(
    'sync_error',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    uuid,
    projectUuid,
    userUuid,
    startedAt,
    endedAt,
    status,
    distanceM,
    durationS,
    movingS,
    stoppedS,
    stops,
    avgSpeedKmh,
    avgMovingSpeedKmh,
    pointsCount,
    pauses,
    pauseS,
    unloads,
    unloadS,
    unloadDistanceM,
    formVersion,
    formVersionUuid,
    formDataJson,
    segmentsJson,
    syncState,
    syncError,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'tracks';
  @override
  VerificationContext validateIntegrity(
    Insertable<Track> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('uuid')) {
      context.handle(
        _uuidMeta,
        uuid.isAcceptableOrUnknown(data['uuid']!, _uuidMeta),
      );
    } else if (isInserting) {
      context.missing(_uuidMeta);
    }
    if (data.containsKey('project_uuid')) {
      context.handle(
        _projectUuidMeta,
        projectUuid.isAcceptableOrUnknown(
          data['project_uuid']!,
          _projectUuidMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_projectUuidMeta);
    }
    if (data.containsKey('user_uuid')) {
      context.handle(
        _userUuidMeta,
        userUuid.isAcceptableOrUnknown(data['user_uuid']!, _userUuidMeta),
      );
    } else if (isInserting) {
      context.missing(_userUuidMeta);
    }
    if (data.containsKey('started_at')) {
      context.handle(
        _startedAtMeta,
        startedAt.isAcceptableOrUnknown(data['started_at']!, _startedAtMeta),
      );
    } else if (isInserting) {
      context.missing(_startedAtMeta);
    }
    if (data.containsKey('ended_at')) {
      context.handle(
        _endedAtMeta,
        endedAt.isAcceptableOrUnknown(data['ended_at']!, _endedAtMeta),
      );
    }
    if (data.containsKey('distance_m')) {
      context.handle(
        _distanceMMeta,
        distanceM.isAcceptableOrUnknown(data['distance_m']!, _distanceMMeta),
      );
    }
    if (data.containsKey('duration_s')) {
      context.handle(
        _durationSMeta,
        durationS.isAcceptableOrUnknown(data['duration_s']!, _durationSMeta),
      );
    }
    if (data.containsKey('moving_s')) {
      context.handle(
        _movingSMeta,
        movingS.isAcceptableOrUnknown(data['moving_s']!, _movingSMeta),
      );
    }
    if (data.containsKey('stopped_s')) {
      context.handle(
        _stoppedSMeta,
        stoppedS.isAcceptableOrUnknown(data['stopped_s']!, _stoppedSMeta),
      );
    }
    if (data.containsKey('stops')) {
      context.handle(
        _stopsMeta,
        stops.isAcceptableOrUnknown(data['stops']!, _stopsMeta),
      );
    }
    if (data.containsKey('avg_speed_kmh')) {
      context.handle(
        _avgSpeedKmhMeta,
        avgSpeedKmh.isAcceptableOrUnknown(
          data['avg_speed_kmh']!,
          _avgSpeedKmhMeta,
        ),
      );
    }
    if (data.containsKey('avg_moving_speed_kmh')) {
      context.handle(
        _avgMovingSpeedKmhMeta,
        avgMovingSpeedKmh.isAcceptableOrUnknown(
          data['avg_moving_speed_kmh']!,
          _avgMovingSpeedKmhMeta,
        ),
      );
    }
    if (data.containsKey('points_count')) {
      context.handle(
        _pointsCountMeta,
        pointsCount.isAcceptableOrUnknown(
          data['points_count']!,
          _pointsCountMeta,
        ),
      );
    }
    if (data.containsKey('pauses')) {
      context.handle(
        _pausesMeta,
        pauses.isAcceptableOrUnknown(data['pauses']!, _pausesMeta),
      );
    }
    if (data.containsKey('pause_s')) {
      context.handle(
        _pauseSMeta,
        pauseS.isAcceptableOrUnknown(data['pause_s']!, _pauseSMeta),
      );
    }
    if (data.containsKey('unloads')) {
      context.handle(
        _unloadsMeta,
        unloads.isAcceptableOrUnknown(data['unloads']!, _unloadsMeta),
      );
    }
    if (data.containsKey('unload_s')) {
      context.handle(
        _unloadSMeta,
        unloadS.isAcceptableOrUnknown(data['unload_s']!, _unloadSMeta),
      );
    }
    if (data.containsKey('unload_distance_m')) {
      context.handle(
        _unloadDistanceMMeta,
        unloadDistanceM.isAcceptableOrUnknown(
          data['unload_distance_m']!,
          _unloadDistanceMMeta,
        ),
      );
    }
    if (data.containsKey('form_version')) {
      context.handle(
        _formVersionMeta,
        formVersion.isAcceptableOrUnknown(
          data['form_version']!,
          _formVersionMeta,
        ),
      );
    }
    if (data.containsKey('form_version_uuid')) {
      context.handle(
        _formVersionUuidMeta,
        formVersionUuid.isAcceptableOrUnknown(
          data['form_version_uuid']!,
          _formVersionUuidMeta,
        ),
      );
    }
    if (data.containsKey('form_data_json')) {
      context.handle(
        _formDataJsonMeta,
        formDataJson.isAcceptableOrUnknown(
          data['form_data_json']!,
          _formDataJsonMeta,
        ),
      );
    }
    if (data.containsKey('segments_json')) {
      context.handle(
        _segmentsJsonMeta,
        segmentsJson.isAcceptableOrUnknown(
          data['segments_json']!,
          _segmentsJsonMeta,
        ),
      );
    }
    if (data.containsKey('sync_error')) {
      context.handle(
        _syncErrorMeta,
        syncError.isAcceptableOrUnknown(data['sync_error']!, _syncErrorMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {uuid};
  @override
  Track map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Track(
      uuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}uuid'],
      )!,
      projectUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}project_uuid'],
      )!,
      userUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}user_uuid'],
      )!,
      startedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}started_at'],
      )!,
      endedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}ended_at'],
      ),
      status: $TracksTable.$converterstatus.fromSql(
        attachedDatabase.typeMapping.read(
          DriftSqlType.int,
          data['${effectivePrefix}status'],
        )!,
      ),
      distanceM: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}distance_m'],
      )!,
      durationS: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}duration_s'],
      )!,
      movingS: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}moving_s'],
      )!,
      stoppedS: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}stopped_s'],
      )!,
      stops: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}stops'],
      )!,
      avgSpeedKmh: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}avg_speed_kmh'],
      )!,
      avgMovingSpeedKmh: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}avg_moving_speed_kmh'],
      )!,
      pointsCount: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}points_count'],
      )!,
      pauses: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}pauses'],
      )!,
      pauseS: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}pause_s'],
      )!,
      unloads: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}unloads'],
      )!,
      unloadS: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}unload_s'],
      )!,
      unloadDistanceM: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}unload_distance_m'],
      )!,
      formVersion: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}form_version'],
      ),
      formVersionUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}form_version_uuid'],
      ),
      formDataJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}form_data_json'],
      ),
      segmentsJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}segments_json'],
      )!,
      syncState: $TracksTable.$convertersyncState.fromSql(
        attachedDatabase.typeMapping.read(
          DriftSqlType.int,
          data['${effectivePrefix}sync_state'],
        )!,
      ),
      syncError: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}sync_error'],
      ),
    );
  }

  @override
  $TracksTable createAlias(String alias) {
    return $TracksTable(attachedDatabase, alias);
  }

  static JsonTypeConverter2<TrackStatus, int, int> $converterstatus =
      const EnumIndexConverter<TrackStatus>(TrackStatus.values);
  static JsonTypeConverter2<SyncState, int, int> $convertersyncState =
      const EnumIndexConverter<SyncState>(SyncState.values);
}

class Track extends DataClass implements Insertable<Track> {
  final String uuid;
  final String projectUuid;
  final String userUuid;
  final DateTime startedAt;
  final DateTime? endedAt;
  final TrackStatus status;
  final double distanceM;
  final int durationS;
  final int movingS;
  final int stoppedS;
  final int stops;
  final double avgSpeedKmh;
  final double avgMovingSpeedKmh;
  final int pointsCount;

  /// Pausas (sem GPS) e descargas (trajeto à parte): fora das contas do circuito.
  final int pauses;
  final int pauseS;
  final int unloads;
  final int unloadS;
  final double unloadDistanceM;

  /// Respostas ao formulário do percurso (se o projeto o tiver), com a versão em que foram dadas.
  final int? formVersion;
  final String? formVersionUuid;
  final String? formDataJson;

  /// Segmentos movimento/parado/pausa/descarga (JSON), para o detalhe sem rede.
  final String segmentsJson;
  final SyncState syncState;
  final String? syncError;
  const Track({
    required this.uuid,
    required this.projectUuid,
    required this.userUuid,
    required this.startedAt,
    this.endedAt,
    required this.status,
    required this.distanceM,
    required this.durationS,
    required this.movingS,
    required this.stoppedS,
    required this.stops,
    required this.avgSpeedKmh,
    required this.avgMovingSpeedKmh,
    required this.pointsCount,
    required this.pauses,
    required this.pauseS,
    required this.unloads,
    required this.unloadS,
    required this.unloadDistanceM,
    this.formVersion,
    this.formVersionUuid,
    this.formDataJson,
    required this.segmentsJson,
    required this.syncState,
    this.syncError,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['uuid'] = Variable<String>(uuid);
    map['project_uuid'] = Variable<String>(projectUuid);
    map['user_uuid'] = Variable<String>(userUuid);
    map['started_at'] = Variable<DateTime>(startedAt);
    if (!nullToAbsent || endedAt != null) {
      map['ended_at'] = Variable<DateTime>(endedAt);
    }
    {
      map['status'] = Variable<int>(
        $TracksTable.$converterstatus.toSql(status),
      );
    }
    map['distance_m'] = Variable<double>(distanceM);
    map['duration_s'] = Variable<int>(durationS);
    map['moving_s'] = Variable<int>(movingS);
    map['stopped_s'] = Variable<int>(stoppedS);
    map['stops'] = Variable<int>(stops);
    map['avg_speed_kmh'] = Variable<double>(avgSpeedKmh);
    map['avg_moving_speed_kmh'] = Variable<double>(avgMovingSpeedKmh);
    map['points_count'] = Variable<int>(pointsCount);
    map['pauses'] = Variable<int>(pauses);
    map['pause_s'] = Variable<int>(pauseS);
    map['unloads'] = Variable<int>(unloads);
    map['unload_s'] = Variable<int>(unloadS);
    map['unload_distance_m'] = Variable<double>(unloadDistanceM);
    if (!nullToAbsent || formVersion != null) {
      map['form_version'] = Variable<int>(formVersion);
    }
    if (!nullToAbsent || formVersionUuid != null) {
      map['form_version_uuid'] = Variable<String>(formVersionUuid);
    }
    if (!nullToAbsent || formDataJson != null) {
      map['form_data_json'] = Variable<String>(formDataJson);
    }
    map['segments_json'] = Variable<String>(segmentsJson);
    {
      map['sync_state'] = Variable<int>(
        $TracksTable.$convertersyncState.toSql(syncState),
      );
    }
    if (!nullToAbsent || syncError != null) {
      map['sync_error'] = Variable<String>(syncError);
    }
    return map;
  }

  TracksCompanion toCompanion(bool nullToAbsent) {
    return TracksCompanion(
      uuid: Value(uuid),
      projectUuid: Value(projectUuid),
      userUuid: Value(userUuid),
      startedAt: Value(startedAt),
      endedAt: endedAt == null && nullToAbsent
          ? const Value.absent()
          : Value(endedAt),
      status: Value(status),
      distanceM: Value(distanceM),
      durationS: Value(durationS),
      movingS: Value(movingS),
      stoppedS: Value(stoppedS),
      stops: Value(stops),
      avgSpeedKmh: Value(avgSpeedKmh),
      avgMovingSpeedKmh: Value(avgMovingSpeedKmh),
      pointsCount: Value(pointsCount),
      pauses: Value(pauses),
      pauseS: Value(pauseS),
      unloads: Value(unloads),
      unloadS: Value(unloadS),
      unloadDistanceM: Value(unloadDistanceM),
      formVersion: formVersion == null && nullToAbsent
          ? const Value.absent()
          : Value(formVersion),
      formVersionUuid: formVersionUuid == null && nullToAbsent
          ? const Value.absent()
          : Value(formVersionUuid),
      formDataJson: formDataJson == null && nullToAbsent
          ? const Value.absent()
          : Value(formDataJson),
      segmentsJson: Value(segmentsJson),
      syncState: Value(syncState),
      syncError: syncError == null && nullToAbsent
          ? const Value.absent()
          : Value(syncError),
    );
  }

  factory Track.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Track(
      uuid: serializer.fromJson<String>(json['uuid']),
      projectUuid: serializer.fromJson<String>(json['projectUuid']),
      userUuid: serializer.fromJson<String>(json['userUuid']),
      startedAt: serializer.fromJson<DateTime>(json['startedAt']),
      endedAt: serializer.fromJson<DateTime?>(json['endedAt']),
      status: $TracksTable.$converterstatus.fromJson(
        serializer.fromJson<int>(json['status']),
      ),
      distanceM: serializer.fromJson<double>(json['distanceM']),
      durationS: serializer.fromJson<int>(json['durationS']),
      movingS: serializer.fromJson<int>(json['movingS']),
      stoppedS: serializer.fromJson<int>(json['stoppedS']),
      stops: serializer.fromJson<int>(json['stops']),
      avgSpeedKmh: serializer.fromJson<double>(json['avgSpeedKmh']),
      avgMovingSpeedKmh: serializer.fromJson<double>(json['avgMovingSpeedKmh']),
      pointsCount: serializer.fromJson<int>(json['pointsCount']),
      pauses: serializer.fromJson<int>(json['pauses']),
      pauseS: serializer.fromJson<int>(json['pauseS']),
      unloads: serializer.fromJson<int>(json['unloads']),
      unloadS: serializer.fromJson<int>(json['unloadS']),
      unloadDistanceM: serializer.fromJson<double>(json['unloadDistanceM']),
      formVersion: serializer.fromJson<int?>(json['formVersion']),
      formVersionUuid: serializer.fromJson<String?>(json['formVersionUuid']),
      formDataJson: serializer.fromJson<String?>(json['formDataJson']),
      segmentsJson: serializer.fromJson<String>(json['segmentsJson']),
      syncState: $TracksTable.$convertersyncState.fromJson(
        serializer.fromJson<int>(json['syncState']),
      ),
      syncError: serializer.fromJson<String?>(json['syncError']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'uuid': serializer.toJson<String>(uuid),
      'projectUuid': serializer.toJson<String>(projectUuid),
      'userUuid': serializer.toJson<String>(userUuid),
      'startedAt': serializer.toJson<DateTime>(startedAt),
      'endedAt': serializer.toJson<DateTime?>(endedAt),
      'status': serializer.toJson<int>(
        $TracksTable.$converterstatus.toJson(status),
      ),
      'distanceM': serializer.toJson<double>(distanceM),
      'durationS': serializer.toJson<int>(durationS),
      'movingS': serializer.toJson<int>(movingS),
      'stoppedS': serializer.toJson<int>(stoppedS),
      'stops': serializer.toJson<int>(stops),
      'avgSpeedKmh': serializer.toJson<double>(avgSpeedKmh),
      'avgMovingSpeedKmh': serializer.toJson<double>(avgMovingSpeedKmh),
      'pointsCount': serializer.toJson<int>(pointsCount),
      'pauses': serializer.toJson<int>(pauses),
      'pauseS': serializer.toJson<int>(pauseS),
      'unloads': serializer.toJson<int>(unloads),
      'unloadS': serializer.toJson<int>(unloadS),
      'unloadDistanceM': serializer.toJson<double>(unloadDistanceM),
      'formVersion': serializer.toJson<int?>(formVersion),
      'formVersionUuid': serializer.toJson<String?>(formVersionUuid),
      'formDataJson': serializer.toJson<String?>(formDataJson),
      'segmentsJson': serializer.toJson<String>(segmentsJson),
      'syncState': serializer.toJson<int>(
        $TracksTable.$convertersyncState.toJson(syncState),
      ),
      'syncError': serializer.toJson<String?>(syncError),
    };
  }

  Track copyWith({
    String? uuid,
    String? projectUuid,
    String? userUuid,
    DateTime? startedAt,
    Value<DateTime?> endedAt = const Value.absent(),
    TrackStatus? status,
    double? distanceM,
    int? durationS,
    int? movingS,
    int? stoppedS,
    int? stops,
    double? avgSpeedKmh,
    double? avgMovingSpeedKmh,
    int? pointsCount,
    int? pauses,
    int? pauseS,
    int? unloads,
    int? unloadS,
    double? unloadDistanceM,
    Value<int?> formVersion = const Value.absent(),
    Value<String?> formVersionUuid = const Value.absent(),
    Value<String?> formDataJson = const Value.absent(),
    String? segmentsJson,
    SyncState? syncState,
    Value<String?> syncError = const Value.absent(),
  }) => Track(
    uuid: uuid ?? this.uuid,
    projectUuid: projectUuid ?? this.projectUuid,
    userUuid: userUuid ?? this.userUuid,
    startedAt: startedAt ?? this.startedAt,
    endedAt: endedAt.present ? endedAt.value : this.endedAt,
    status: status ?? this.status,
    distanceM: distanceM ?? this.distanceM,
    durationS: durationS ?? this.durationS,
    movingS: movingS ?? this.movingS,
    stoppedS: stoppedS ?? this.stoppedS,
    stops: stops ?? this.stops,
    avgSpeedKmh: avgSpeedKmh ?? this.avgSpeedKmh,
    avgMovingSpeedKmh: avgMovingSpeedKmh ?? this.avgMovingSpeedKmh,
    pointsCount: pointsCount ?? this.pointsCount,
    pauses: pauses ?? this.pauses,
    pauseS: pauseS ?? this.pauseS,
    unloads: unloads ?? this.unloads,
    unloadS: unloadS ?? this.unloadS,
    unloadDistanceM: unloadDistanceM ?? this.unloadDistanceM,
    formVersion: formVersion.present ? formVersion.value : this.formVersion,
    formVersionUuid: formVersionUuid.present
        ? formVersionUuid.value
        : this.formVersionUuid,
    formDataJson: formDataJson.present ? formDataJson.value : this.formDataJson,
    segmentsJson: segmentsJson ?? this.segmentsJson,
    syncState: syncState ?? this.syncState,
    syncError: syncError.present ? syncError.value : this.syncError,
  );
  Track copyWithCompanion(TracksCompanion data) {
    return Track(
      uuid: data.uuid.present ? data.uuid.value : this.uuid,
      projectUuid: data.projectUuid.present
          ? data.projectUuid.value
          : this.projectUuid,
      userUuid: data.userUuid.present ? data.userUuid.value : this.userUuid,
      startedAt: data.startedAt.present ? data.startedAt.value : this.startedAt,
      endedAt: data.endedAt.present ? data.endedAt.value : this.endedAt,
      status: data.status.present ? data.status.value : this.status,
      distanceM: data.distanceM.present ? data.distanceM.value : this.distanceM,
      durationS: data.durationS.present ? data.durationS.value : this.durationS,
      movingS: data.movingS.present ? data.movingS.value : this.movingS,
      stoppedS: data.stoppedS.present ? data.stoppedS.value : this.stoppedS,
      stops: data.stops.present ? data.stops.value : this.stops,
      avgSpeedKmh: data.avgSpeedKmh.present
          ? data.avgSpeedKmh.value
          : this.avgSpeedKmh,
      avgMovingSpeedKmh: data.avgMovingSpeedKmh.present
          ? data.avgMovingSpeedKmh.value
          : this.avgMovingSpeedKmh,
      pointsCount: data.pointsCount.present
          ? data.pointsCount.value
          : this.pointsCount,
      pauses: data.pauses.present ? data.pauses.value : this.pauses,
      pauseS: data.pauseS.present ? data.pauseS.value : this.pauseS,
      unloads: data.unloads.present ? data.unloads.value : this.unloads,
      unloadS: data.unloadS.present ? data.unloadS.value : this.unloadS,
      unloadDistanceM: data.unloadDistanceM.present
          ? data.unloadDistanceM.value
          : this.unloadDistanceM,
      formVersion: data.formVersion.present
          ? data.formVersion.value
          : this.formVersion,
      formVersionUuid: data.formVersionUuid.present
          ? data.formVersionUuid.value
          : this.formVersionUuid,
      formDataJson: data.formDataJson.present
          ? data.formDataJson.value
          : this.formDataJson,
      segmentsJson: data.segmentsJson.present
          ? data.segmentsJson.value
          : this.segmentsJson,
      syncState: data.syncState.present ? data.syncState.value : this.syncState,
      syncError: data.syncError.present ? data.syncError.value : this.syncError,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Track(')
          ..write('uuid: $uuid, ')
          ..write('projectUuid: $projectUuid, ')
          ..write('userUuid: $userUuid, ')
          ..write('startedAt: $startedAt, ')
          ..write('endedAt: $endedAt, ')
          ..write('status: $status, ')
          ..write('distanceM: $distanceM, ')
          ..write('durationS: $durationS, ')
          ..write('movingS: $movingS, ')
          ..write('stoppedS: $stoppedS, ')
          ..write('stops: $stops, ')
          ..write('avgSpeedKmh: $avgSpeedKmh, ')
          ..write('avgMovingSpeedKmh: $avgMovingSpeedKmh, ')
          ..write('pointsCount: $pointsCount, ')
          ..write('pauses: $pauses, ')
          ..write('pauseS: $pauseS, ')
          ..write('unloads: $unloads, ')
          ..write('unloadS: $unloadS, ')
          ..write('unloadDistanceM: $unloadDistanceM, ')
          ..write('formVersion: $formVersion, ')
          ..write('formVersionUuid: $formVersionUuid, ')
          ..write('formDataJson: $formDataJson, ')
          ..write('segmentsJson: $segmentsJson, ')
          ..write('syncState: $syncState, ')
          ..write('syncError: $syncError')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hashAll([
    uuid,
    projectUuid,
    userUuid,
    startedAt,
    endedAt,
    status,
    distanceM,
    durationS,
    movingS,
    stoppedS,
    stops,
    avgSpeedKmh,
    avgMovingSpeedKmh,
    pointsCount,
    pauses,
    pauseS,
    unloads,
    unloadS,
    unloadDistanceM,
    formVersion,
    formVersionUuid,
    formDataJson,
    segmentsJson,
    syncState,
    syncError,
  ]);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Track &&
          other.uuid == this.uuid &&
          other.projectUuid == this.projectUuid &&
          other.userUuid == this.userUuid &&
          other.startedAt == this.startedAt &&
          other.endedAt == this.endedAt &&
          other.status == this.status &&
          other.distanceM == this.distanceM &&
          other.durationS == this.durationS &&
          other.movingS == this.movingS &&
          other.stoppedS == this.stoppedS &&
          other.stops == this.stops &&
          other.avgSpeedKmh == this.avgSpeedKmh &&
          other.avgMovingSpeedKmh == this.avgMovingSpeedKmh &&
          other.pointsCount == this.pointsCount &&
          other.pauses == this.pauses &&
          other.pauseS == this.pauseS &&
          other.unloads == this.unloads &&
          other.unloadS == this.unloadS &&
          other.unloadDistanceM == this.unloadDistanceM &&
          other.formVersion == this.formVersion &&
          other.formVersionUuid == this.formVersionUuid &&
          other.formDataJson == this.formDataJson &&
          other.segmentsJson == this.segmentsJson &&
          other.syncState == this.syncState &&
          other.syncError == this.syncError);
}

class TracksCompanion extends UpdateCompanion<Track> {
  final Value<String> uuid;
  final Value<String> projectUuid;
  final Value<String> userUuid;
  final Value<DateTime> startedAt;
  final Value<DateTime?> endedAt;
  final Value<TrackStatus> status;
  final Value<double> distanceM;
  final Value<int> durationS;
  final Value<int> movingS;
  final Value<int> stoppedS;
  final Value<int> stops;
  final Value<double> avgSpeedKmh;
  final Value<double> avgMovingSpeedKmh;
  final Value<int> pointsCount;
  final Value<int> pauses;
  final Value<int> pauseS;
  final Value<int> unloads;
  final Value<int> unloadS;
  final Value<double> unloadDistanceM;
  final Value<int?> formVersion;
  final Value<String?> formVersionUuid;
  final Value<String?> formDataJson;
  final Value<String> segmentsJson;
  final Value<SyncState> syncState;
  final Value<String?> syncError;
  final Value<int> rowid;
  const TracksCompanion({
    this.uuid = const Value.absent(),
    this.projectUuid = const Value.absent(),
    this.userUuid = const Value.absent(),
    this.startedAt = const Value.absent(),
    this.endedAt = const Value.absent(),
    this.status = const Value.absent(),
    this.distanceM = const Value.absent(),
    this.durationS = const Value.absent(),
    this.movingS = const Value.absent(),
    this.stoppedS = const Value.absent(),
    this.stops = const Value.absent(),
    this.avgSpeedKmh = const Value.absent(),
    this.avgMovingSpeedKmh = const Value.absent(),
    this.pointsCount = const Value.absent(),
    this.pauses = const Value.absent(),
    this.pauseS = const Value.absent(),
    this.unloads = const Value.absent(),
    this.unloadS = const Value.absent(),
    this.unloadDistanceM = const Value.absent(),
    this.formVersion = const Value.absent(),
    this.formVersionUuid = const Value.absent(),
    this.formDataJson = const Value.absent(),
    this.segmentsJson = const Value.absent(),
    this.syncState = const Value.absent(),
    this.syncError = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  TracksCompanion.insert({
    required String uuid,
    required String projectUuid,
    required String userUuid,
    required DateTime startedAt,
    this.endedAt = const Value.absent(),
    required TrackStatus status,
    this.distanceM = const Value.absent(),
    this.durationS = const Value.absent(),
    this.movingS = const Value.absent(),
    this.stoppedS = const Value.absent(),
    this.stops = const Value.absent(),
    this.avgSpeedKmh = const Value.absent(),
    this.avgMovingSpeedKmh = const Value.absent(),
    this.pointsCount = const Value.absent(),
    this.pauses = const Value.absent(),
    this.pauseS = const Value.absent(),
    this.unloads = const Value.absent(),
    this.unloadS = const Value.absent(),
    this.unloadDistanceM = const Value.absent(),
    this.formVersion = const Value.absent(),
    this.formVersionUuid = const Value.absent(),
    this.formDataJson = const Value.absent(),
    this.segmentsJson = const Value.absent(),
    required SyncState syncState,
    this.syncError = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : uuid = Value(uuid),
       projectUuid = Value(projectUuid),
       userUuid = Value(userUuid),
       startedAt = Value(startedAt),
       status = Value(status),
       syncState = Value(syncState);
  static Insertable<Track> custom({
    Expression<String>? uuid,
    Expression<String>? projectUuid,
    Expression<String>? userUuid,
    Expression<DateTime>? startedAt,
    Expression<DateTime>? endedAt,
    Expression<int>? status,
    Expression<double>? distanceM,
    Expression<int>? durationS,
    Expression<int>? movingS,
    Expression<int>? stoppedS,
    Expression<int>? stops,
    Expression<double>? avgSpeedKmh,
    Expression<double>? avgMovingSpeedKmh,
    Expression<int>? pointsCount,
    Expression<int>? pauses,
    Expression<int>? pauseS,
    Expression<int>? unloads,
    Expression<int>? unloadS,
    Expression<double>? unloadDistanceM,
    Expression<int>? formVersion,
    Expression<String>? formVersionUuid,
    Expression<String>? formDataJson,
    Expression<String>? segmentsJson,
    Expression<int>? syncState,
    Expression<String>? syncError,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (uuid != null) 'uuid': uuid,
      if (projectUuid != null) 'project_uuid': projectUuid,
      if (userUuid != null) 'user_uuid': userUuid,
      if (startedAt != null) 'started_at': startedAt,
      if (endedAt != null) 'ended_at': endedAt,
      if (status != null) 'status': status,
      if (distanceM != null) 'distance_m': distanceM,
      if (durationS != null) 'duration_s': durationS,
      if (movingS != null) 'moving_s': movingS,
      if (stoppedS != null) 'stopped_s': stoppedS,
      if (stops != null) 'stops': stops,
      if (avgSpeedKmh != null) 'avg_speed_kmh': avgSpeedKmh,
      if (avgMovingSpeedKmh != null) 'avg_moving_speed_kmh': avgMovingSpeedKmh,
      if (pointsCount != null) 'points_count': pointsCount,
      if (pauses != null) 'pauses': pauses,
      if (pauseS != null) 'pause_s': pauseS,
      if (unloads != null) 'unloads': unloads,
      if (unloadS != null) 'unload_s': unloadS,
      if (unloadDistanceM != null) 'unload_distance_m': unloadDistanceM,
      if (formVersion != null) 'form_version': formVersion,
      if (formVersionUuid != null) 'form_version_uuid': formVersionUuid,
      if (formDataJson != null) 'form_data_json': formDataJson,
      if (segmentsJson != null) 'segments_json': segmentsJson,
      if (syncState != null) 'sync_state': syncState,
      if (syncError != null) 'sync_error': syncError,
      if (rowid != null) 'rowid': rowid,
    });
  }

  TracksCompanion copyWith({
    Value<String>? uuid,
    Value<String>? projectUuid,
    Value<String>? userUuid,
    Value<DateTime>? startedAt,
    Value<DateTime?>? endedAt,
    Value<TrackStatus>? status,
    Value<double>? distanceM,
    Value<int>? durationS,
    Value<int>? movingS,
    Value<int>? stoppedS,
    Value<int>? stops,
    Value<double>? avgSpeedKmh,
    Value<double>? avgMovingSpeedKmh,
    Value<int>? pointsCount,
    Value<int>? pauses,
    Value<int>? pauseS,
    Value<int>? unloads,
    Value<int>? unloadS,
    Value<double>? unloadDistanceM,
    Value<int?>? formVersion,
    Value<String?>? formVersionUuid,
    Value<String?>? formDataJson,
    Value<String>? segmentsJson,
    Value<SyncState>? syncState,
    Value<String?>? syncError,
    Value<int>? rowid,
  }) {
    return TracksCompanion(
      uuid: uuid ?? this.uuid,
      projectUuid: projectUuid ?? this.projectUuid,
      userUuid: userUuid ?? this.userUuid,
      startedAt: startedAt ?? this.startedAt,
      endedAt: endedAt ?? this.endedAt,
      status: status ?? this.status,
      distanceM: distanceM ?? this.distanceM,
      durationS: durationS ?? this.durationS,
      movingS: movingS ?? this.movingS,
      stoppedS: stoppedS ?? this.stoppedS,
      stops: stops ?? this.stops,
      avgSpeedKmh: avgSpeedKmh ?? this.avgSpeedKmh,
      avgMovingSpeedKmh: avgMovingSpeedKmh ?? this.avgMovingSpeedKmh,
      pointsCount: pointsCount ?? this.pointsCount,
      pauses: pauses ?? this.pauses,
      pauseS: pauseS ?? this.pauseS,
      unloads: unloads ?? this.unloads,
      unloadS: unloadS ?? this.unloadS,
      unloadDistanceM: unloadDistanceM ?? this.unloadDistanceM,
      formVersion: formVersion ?? this.formVersion,
      formVersionUuid: formVersionUuid ?? this.formVersionUuid,
      formDataJson: formDataJson ?? this.formDataJson,
      segmentsJson: segmentsJson ?? this.segmentsJson,
      syncState: syncState ?? this.syncState,
      syncError: syncError ?? this.syncError,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (uuid.present) {
      map['uuid'] = Variable<String>(uuid.value);
    }
    if (projectUuid.present) {
      map['project_uuid'] = Variable<String>(projectUuid.value);
    }
    if (userUuid.present) {
      map['user_uuid'] = Variable<String>(userUuid.value);
    }
    if (startedAt.present) {
      map['started_at'] = Variable<DateTime>(startedAt.value);
    }
    if (endedAt.present) {
      map['ended_at'] = Variable<DateTime>(endedAt.value);
    }
    if (status.present) {
      map['status'] = Variable<int>(
        $TracksTable.$converterstatus.toSql(status.value),
      );
    }
    if (distanceM.present) {
      map['distance_m'] = Variable<double>(distanceM.value);
    }
    if (durationS.present) {
      map['duration_s'] = Variable<int>(durationS.value);
    }
    if (movingS.present) {
      map['moving_s'] = Variable<int>(movingS.value);
    }
    if (stoppedS.present) {
      map['stopped_s'] = Variable<int>(stoppedS.value);
    }
    if (stops.present) {
      map['stops'] = Variable<int>(stops.value);
    }
    if (avgSpeedKmh.present) {
      map['avg_speed_kmh'] = Variable<double>(avgSpeedKmh.value);
    }
    if (avgMovingSpeedKmh.present) {
      map['avg_moving_speed_kmh'] = Variable<double>(avgMovingSpeedKmh.value);
    }
    if (pointsCount.present) {
      map['points_count'] = Variable<int>(pointsCount.value);
    }
    if (pauses.present) {
      map['pauses'] = Variable<int>(pauses.value);
    }
    if (pauseS.present) {
      map['pause_s'] = Variable<int>(pauseS.value);
    }
    if (unloads.present) {
      map['unloads'] = Variable<int>(unloads.value);
    }
    if (unloadS.present) {
      map['unload_s'] = Variable<int>(unloadS.value);
    }
    if (unloadDistanceM.present) {
      map['unload_distance_m'] = Variable<double>(unloadDistanceM.value);
    }
    if (formVersion.present) {
      map['form_version'] = Variable<int>(formVersion.value);
    }
    if (formVersionUuid.present) {
      map['form_version_uuid'] = Variable<String>(formVersionUuid.value);
    }
    if (formDataJson.present) {
      map['form_data_json'] = Variable<String>(formDataJson.value);
    }
    if (segmentsJson.present) {
      map['segments_json'] = Variable<String>(segmentsJson.value);
    }
    if (syncState.present) {
      map['sync_state'] = Variable<int>(
        $TracksTable.$convertersyncState.toSql(syncState.value),
      );
    }
    if (syncError.present) {
      map['sync_error'] = Variable<String>(syncError.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TracksCompanion(')
          ..write('uuid: $uuid, ')
          ..write('projectUuid: $projectUuid, ')
          ..write('userUuid: $userUuid, ')
          ..write('startedAt: $startedAt, ')
          ..write('endedAt: $endedAt, ')
          ..write('status: $status, ')
          ..write('distanceM: $distanceM, ')
          ..write('durationS: $durationS, ')
          ..write('movingS: $movingS, ')
          ..write('stoppedS: $stoppedS, ')
          ..write('stops: $stops, ')
          ..write('avgSpeedKmh: $avgSpeedKmh, ')
          ..write('avgMovingSpeedKmh: $avgMovingSpeedKmh, ')
          ..write('pointsCount: $pointsCount, ')
          ..write('pauses: $pauses, ')
          ..write('pauseS: $pauseS, ')
          ..write('unloads: $unloads, ')
          ..write('unloadS: $unloadS, ')
          ..write('unloadDistanceM: $unloadDistanceM, ')
          ..write('formVersion: $formVersion, ')
          ..write('formVersionUuid: $formVersionUuid, ')
          ..write('formDataJson: $formDataJson, ')
          ..write('segmentsJson: $segmentsJson, ')
          ..write('syncState: $syncState, ')
          ..write('syncError: $syncError, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $TrackPointsTable extends TrackPoints
    with TableInfo<$TrackPointsTable, TrackPoint> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TrackPointsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
    'id',
    aliasedName,
    false,
    hasAutoIncrement: true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'PRIMARY KEY AUTOINCREMENT',
    ),
  );
  static const VerificationMeta _trackUuidMeta = const VerificationMeta(
    'trackUuid',
  );
  @override
  late final GeneratedColumn<String> trackUuid = GeneratedColumn<String>(
    'track_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _recordedAtMeta = const VerificationMeta(
    'recordedAt',
  );
  @override
  late final GeneratedColumn<DateTime> recordedAt = GeneratedColumn<DateTime>(
    'recorded_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _latitudeMeta = const VerificationMeta(
    'latitude',
  );
  @override
  late final GeneratedColumn<double> latitude = GeneratedColumn<double>(
    'latitude',
    aliasedName,
    false,
    type: DriftSqlType.double,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _longitudeMeta = const VerificationMeta(
    'longitude',
  );
  @override
  late final GeneratedColumn<double> longitude = GeneratedColumn<double>(
    'longitude',
    aliasedName,
    false,
    type: DriftSqlType.double,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _accuracyMeta = const VerificationMeta(
    'accuracy',
  );
  @override
  late final GeneratedColumn<double> accuracy = GeneratedColumn<double>(
    'accuracy',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _altitudeMeta = const VerificationMeta(
    'altitude',
  );
  @override
  late final GeneratedColumn<double> altitude = GeneratedColumn<double>(
    'altitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _speedMeta = const VerificationMeta('speed');
  @override
  late final GeneratedColumn<double> speed = GeneratedColumn<double>(
    'speed',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    trackUuid,
    recordedAt,
    latitude,
    longitude,
    accuracy,
    altitude,
    speed,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'track_points';
  @override
  VerificationContext validateIntegrity(
    Insertable<TrackPoint> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('track_uuid')) {
      context.handle(
        _trackUuidMeta,
        trackUuid.isAcceptableOrUnknown(data['track_uuid']!, _trackUuidMeta),
      );
    } else if (isInserting) {
      context.missing(_trackUuidMeta);
    }
    if (data.containsKey('recorded_at')) {
      context.handle(
        _recordedAtMeta,
        recordedAt.isAcceptableOrUnknown(data['recorded_at']!, _recordedAtMeta),
      );
    } else if (isInserting) {
      context.missing(_recordedAtMeta);
    }
    if (data.containsKey('latitude')) {
      context.handle(
        _latitudeMeta,
        latitude.isAcceptableOrUnknown(data['latitude']!, _latitudeMeta),
      );
    } else if (isInserting) {
      context.missing(_latitudeMeta);
    }
    if (data.containsKey('longitude')) {
      context.handle(
        _longitudeMeta,
        longitude.isAcceptableOrUnknown(data['longitude']!, _longitudeMeta),
      );
    } else if (isInserting) {
      context.missing(_longitudeMeta);
    }
    if (data.containsKey('accuracy')) {
      context.handle(
        _accuracyMeta,
        accuracy.isAcceptableOrUnknown(data['accuracy']!, _accuracyMeta),
      );
    }
    if (data.containsKey('altitude')) {
      context.handle(
        _altitudeMeta,
        altitude.isAcceptableOrUnknown(data['altitude']!, _altitudeMeta),
      );
    }
    if (data.containsKey('speed')) {
      context.handle(
        _speedMeta,
        speed.isAcceptableOrUnknown(data['speed']!, _speedMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  TrackPoint map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return TrackPoint(
      id: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}id'],
      )!,
      trackUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}track_uuid'],
      )!,
      recordedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}recorded_at'],
      )!,
      latitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}latitude'],
      )!,
      longitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}longitude'],
      )!,
      accuracy: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}accuracy'],
      ),
      altitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}altitude'],
      ),
      speed: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}speed'],
      ),
    );
  }

  @override
  $TrackPointsTable createAlias(String alias) {
    return $TrackPointsTable(attachedDatabase, alias);
  }
}

class TrackPoint extends DataClass implements Insertable<TrackPoint> {
  final int id;
  final String trackUuid;
  final DateTime recordedAt;
  final double latitude;
  final double longitude;
  final double? accuracy;
  final double? altitude;
  final double? speed;
  const TrackPoint({
    required this.id,
    required this.trackUuid,
    required this.recordedAt,
    required this.latitude,
    required this.longitude,
    this.accuracy,
    this.altitude,
    this.speed,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['track_uuid'] = Variable<String>(trackUuid);
    map['recorded_at'] = Variable<DateTime>(recordedAt);
    map['latitude'] = Variable<double>(latitude);
    map['longitude'] = Variable<double>(longitude);
    if (!nullToAbsent || accuracy != null) {
      map['accuracy'] = Variable<double>(accuracy);
    }
    if (!nullToAbsent || altitude != null) {
      map['altitude'] = Variable<double>(altitude);
    }
    if (!nullToAbsent || speed != null) {
      map['speed'] = Variable<double>(speed);
    }
    return map;
  }

  TrackPointsCompanion toCompanion(bool nullToAbsent) {
    return TrackPointsCompanion(
      id: Value(id),
      trackUuid: Value(trackUuid),
      recordedAt: Value(recordedAt),
      latitude: Value(latitude),
      longitude: Value(longitude),
      accuracy: accuracy == null && nullToAbsent
          ? const Value.absent()
          : Value(accuracy),
      altitude: altitude == null && nullToAbsent
          ? const Value.absent()
          : Value(altitude),
      speed: speed == null && nullToAbsent
          ? const Value.absent()
          : Value(speed),
    );
  }

  factory TrackPoint.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return TrackPoint(
      id: serializer.fromJson<int>(json['id']),
      trackUuid: serializer.fromJson<String>(json['trackUuid']),
      recordedAt: serializer.fromJson<DateTime>(json['recordedAt']),
      latitude: serializer.fromJson<double>(json['latitude']),
      longitude: serializer.fromJson<double>(json['longitude']),
      accuracy: serializer.fromJson<double?>(json['accuracy']),
      altitude: serializer.fromJson<double?>(json['altitude']),
      speed: serializer.fromJson<double?>(json['speed']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'trackUuid': serializer.toJson<String>(trackUuid),
      'recordedAt': serializer.toJson<DateTime>(recordedAt),
      'latitude': serializer.toJson<double>(latitude),
      'longitude': serializer.toJson<double>(longitude),
      'accuracy': serializer.toJson<double?>(accuracy),
      'altitude': serializer.toJson<double?>(altitude),
      'speed': serializer.toJson<double?>(speed),
    };
  }

  TrackPoint copyWith({
    int? id,
    String? trackUuid,
    DateTime? recordedAt,
    double? latitude,
    double? longitude,
    Value<double?> accuracy = const Value.absent(),
    Value<double?> altitude = const Value.absent(),
    Value<double?> speed = const Value.absent(),
  }) => TrackPoint(
    id: id ?? this.id,
    trackUuid: trackUuid ?? this.trackUuid,
    recordedAt: recordedAt ?? this.recordedAt,
    latitude: latitude ?? this.latitude,
    longitude: longitude ?? this.longitude,
    accuracy: accuracy.present ? accuracy.value : this.accuracy,
    altitude: altitude.present ? altitude.value : this.altitude,
    speed: speed.present ? speed.value : this.speed,
  );
  TrackPoint copyWithCompanion(TrackPointsCompanion data) {
    return TrackPoint(
      id: data.id.present ? data.id.value : this.id,
      trackUuid: data.trackUuid.present ? data.trackUuid.value : this.trackUuid,
      recordedAt: data.recordedAt.present
          ? data.recordedAt.value
          : this.recordedAt,
      latitude: data.latitude.present ? data.latitude.value : this.latitude,
      longitude: data.longitude.present ? data.longitude.value : this.longitude,
      accuracy: data.accuracy.present ? data.accuracy.value : this.accuracy,
      altitude: data.altitude.present ? data.altitude.value : this.altitude,
      speed: data.speed.present ? data.speed.value : this.speed,
    );
  }

  @override
  String toString() {
    return (StringBuffer('TrackPoint(')
          ..write('id: $id, ')
          ..write('trackUuid: $trackUuid, ')
          ..write('recordedAt: $recordedAt, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('accuracy: $accuracy, ')
          ..write('altitude: $altitude, ')
          ..write('speed: $speed')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    id,
    trackUuid,
    recordedAt,
    latitude,
    longitude,
    accuracy,
    altitude,
    speed,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is TrackPoint &&
          other.id == this.id &&
          other.trackUuid == this.trackUuid &&
          other.recordedAt == this.recordedAt &&
          other.latitude == this.latitude &&
          other.longitude == this.longitude &&
          other.accuracy == this.accuracy &&
          other.altitude == this.altitude &&
          other.speed == this.speed);
}

class TrackPointsCompanion extends UpdateCompanion<TrackPoint> {
  final Value<int> id;
  final Value<String> trackUuid;
  final Value<DateTime> recordedAt;
  final Value<double> latitude;
  final Value<double> longitude;
  final Value<double?> accuracy;
  final Value<double?> altitude;
  final Value<double?> speed;
  const TrackPointsCompanion({
    this.id = const Value.absent(),
    this.trackUuid = const Value.absent(),
    this.recordedAt = const Value.absent(),
    this.latitude = const Value.absent(),
    this.longitude = const Value.absent(),
    this.accuracy = const Value.absent(),
    this.altitude = const Value.absent(),
    this.speed = const Value.absent(),
  });
  TrackPointsCompanion.insert({
    this.id = const Value.absent(),
    required String trackUuid,
    required DateTime recordedAt,
    required double latitude,
    required double longitude,
    this.accuracy = const Value.absent(),
    this.altitude = const Value.absent(),
    this.speed = const Value.absent(),
  }) : trackUuid = Value(trackUuid),
       recordedAt = Value(recordedAt),
       latitude = Value(latitude),
       longitude = Value(longitude);
  static Insertable<TrackPoint> custom({
    Expression<int>? id,
    Expression<String>? trackUuid,
    Expression<DateTime>? recordedAt,
    Expression<double>? latitude,
    Expression<double>? longitude,
    Expression<double>? accuracy,
    Expression<double>? altitude,
    Expression<double>? speed,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (trackUuid != null) 'track_uuid': trackUuid,
      if (recordedAt != null) 'recorded_at': recordedAt,
      if (latitude != null) 'latitude': latitude,
      if (longitude != null) 'longitude': longitude,
      if (accuracy != null) 'accuracy': accuracy,
      if (altitude != null) 'altitude': altitude,
      if (speed != null) 'speed': speed,
    });
  }

  TrackPointsCompanion copyWith({
    Value<int>? id,
    Value<String>? trackUuid,
    Value<DateTime>? recordedAt,
    Value<double>? latitude,
    Value<double>? longitude,
    Value<double?>? accuracy,
    Value<double?>? altitude,
    Value<double?>? speed,
  }) {
    return TrackPointsCompanion(
      id: id ?? this.id,
      trackUuid: trackUuid ?? this.trackUuid,
      recordedAt: recordedAt ?? this.recordedAt,
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      accuracy: accuracy ?? this.accuracy,
      altitude: altitude ?? this.altitude,
      speed: speed ?? this.speed,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (trackUuid.present) {
      map['track_uuid'] = Variable<String>(trackUuid.value);
    }
    if (recordedAt.present) {
      map['recorded_at'] = Variable<DateTime>(recordedAt.value);
    }
    if (latitude.present) {
      map['latitude'] = Variable<double>(latitude.value);
    }
    if (longitude.present) {
      map['longitude'] = Variable<double>(longitude.value);
    }
    if (accuracy.present) {
      map['accuracy'] = Variable<double>(accuracy.value);
    }
    if (altitude.present) {
      map['altitude'] = Variable<double>(altitude.value);
    }
    if (speed.present) {
      map['speed'] = Variable<double>(speed.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TrackPointsCompanion(')
          ..write('id: $id, ')
          ..write('trackUuid: $trackUuid, ')
          ..write('recordedAt: $recordedAt, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('accuracy: $accuracy, ')
          ..write('altitude: $altitude, ')
          ..write('speed: $speed')
          ..write(')'))
        .toString();
  }
}

class $TrackEventsTable extends TrackEvents
    with TableInfo<$TrackEventsTable, TrackEvent> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TrackEventsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
    'id',
    aliasedName,
    false,
    hasAutoIncrement: true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'PRIMARY KEY AUTOINCREMENT',
    ),
  );
  static const VerificationMeta _trackUuidMeta = const VerificationMeta(
    'trackUuid',
  );
  @override
  late final GeneratedColumn<String> trackUuid = GeneratedColumn<String>(
    'track_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _typeMeta = const VerificationMeta('type');
  @override
  late final GeneratedColumn<String> type = GeneratedColumn<String>(
    'type',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _startedAtMeta = const VerificationMeta(
    'startedAt',
  );
  @override
  late final GeneratedColumn<DateTime> startedAt = GeneratedColumn<DateTime>(
    'started_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _endedAtMeta = const VerificationMeta(
    'endedAt',
  );
  @override
  late final GeneratedColumn<DateTime> endedAt = GeneratedColumn<DateTime>(
    'ended_at',
    aliasedName,
    true,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _latitudeMeta = const VerificationMeta(
    'latitude',
  );
  @override
  late final GeneratedColumn<double> latitude = GeneratedColumn<double>(
    'latitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _longitudeMeta = const VerificationMeta(
    'longitude',
  );
  @override
  late final GeneratedColumn<double> longitude = GeneratedColumn<double>(
    'longitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _endLatitudeMeta = const VerificationMeta(
    'endLatitude',
  );
  @override
  late final GeneratedColumn<double> endLatitude = GeneratedColumn<double>(
    'end_latitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _endLongitudeMeta = const VerificationMeta(
    'endLongitude',
  );
  @override
  late final GeneratedColumn<double> endLongitude = GeneratedColumn<double>(
    'end_longitude',
    aliasedName,
    true,
    type: DriftSqlType.double,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    trackUuid,
    type,
    startedAt,
    endedAt,
    latitude,
    longitude,
    endLatitude,
    endLongitude,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'track_events';
  @override
  VerificationContext validateIntegrity(
    Insertable<TrackEvent> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('track_uuid')) {
      context.handle(
        _trackUuidMeta,
        trackUuid.isAcceptableOrUnknown(data['track_uuid']!, _trackUuidMeta),
      );
    } else if (isInserting) {
      context.missing(_trackUuidMeta);
    }
    if (data.containsKey('type')) {
      context.handle(
        _typeMeta,
        type.isAcceptableOrUnknown(data['type']!, _typeMeta),
      );
    } else if (isInserting) {
      context.missing(_typeMeta);
    }
    if (data.containsKey('started_at')) {
      context.handle(
        _startedAtMeta,
        startedAt.isAcceptableOrUnknown(data['started_at']!, _startedAtMeta),
      );
    } else if (isInserting) {
      context.missing(_startedAtMeta);
    }
    if (data.containsKey('ended_at')) {
      context.handle(
        _endedAtMeta,
        endedAt.isAcceptableOrUnknown(data['ended_at']!, _endedAtMeta),
      );
    }
    if (data.containsKey('latitude')) {
      context.handle(
        _latitudeMeta,
        latitude.isAcceptableOrUnknown(data['latitude']!, _latitudeMeta),
      );
    }
    if (data.containsKey('longitude')) {
      context.handle(
        _longitudeMeta,
        longitude.isAcceptableOrUnknown(data['longitude']!, _longitudeMeta),
      );
    }
    if (data.containsKey('end_latitude')) {
      context.handle(
        _endLatitudeMeta,
        endLatitude.isAcceptableOrUnknown(
          data['end_latitude']!,
          _endLatitudeMeta,
        ),
      );
    }
    if (data.containsKey('end_longitude')) {
      context.handle(
        _endLongitudeMeta,
        endLongitude.isAcceptableOrUnknown(
          data['end_longitude']!,
          _endLongitudeMeta,
        ),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  TrackEvent map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return TrackEvent(
      id: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}id'],
      )!,
      trackUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}track_uuid'],
      )!,
      type: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}type'],
      )!,
      startedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}started_at'],
      )!,
      endedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}ended_at'],
      ),
      latitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}latitude'],
      ),
      longitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}longitude'],
      ),
      endLatitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}end_latitude'],
      ),
      endLongitude: attachedDatabase.typeMapping.read(
        DriftSqlType.double,
        data['${effectivePrefix}end_longitude'],
      ),
    );
  }

  @override
  $TrackEventsTable createAlias(String alias) {
    return $TrackEventsTable(attachedDatabase, alias);
  }
}

class TrackEvent extends DataClass implements Insertable<TrackEvent> {
  final int id;
  final String trackUuid;
  final String type;
  final DateTime startedAt;
  final DateTime? endedAt;
  final double? latitude;
  final double? longitude;
  final double? endLatitude;
  final double? endLongitude;
  const TrackEvent({
    required this.id,
    required this.trackUuid,
    required this.type,
    required this.startedAt,
    this.endedAt,
    this.latitude,
    this.longitude,
    this.endLatitude,
    this.endLongitude,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['track_uuid'] = Variable<String>(trackUuid);
    map['type'] = Variable<String>(type);
    map['started_at'] = Variable<DateTime>(startedAt);
    if (!nullToAbsent || endedAt != null) {
      map['ended_at'] = Variable<DateTime>(endedAt);
    }
    if (!nullToAbsent || latitude != null) {
      map['latitude'] = Variable<double>(latitude);
    }
    if (!nullToAbsent || longitude != null) {
      map['longitude'] = Variable<double>(longitude);
    }
    if (!nullToAbsent || endLatitude != null) {
      map['end_latitude'] = Variable<double>(endLatitude);
    }
    if (!nullToAbsent || endLongitude != null) {
      map['end_longitude'] = Variable<double>(endLongitude);
    }
    return map;
  }

  TrackEventsCompanion toCompanion(bool nullToAbsent) {
    return TrackEventsCompanion(
      id: Value(id),
      trackUuid: Value(trackUuid),
      type: Value(type),
      startedAt: Value(startedAt),
      endedAt: endedAt == null && nullToAbsent
          ? const Value.absent()
          : Value(endedAt),
      latitude: latitude == null && nullToAbsent
          ? const Value.absent()
          : Value(latitude),
      longitude: longitude == null && nullToAbsent
          ? const Value.absent()
          : Value(longitude),
      endLatitude: endLatitude == null && nullToAbsent
          ? const Value.absent()
          : Value(endLatitude),
      endLongitude: endLongitude == null && nullToAbsent
          ? const Value.absent()
          : Value(endLongitude),
    );
  }

  factory TrackEvent.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return TrackEvent(
      id: serializer.fromJson<int>(json['id']),
      trackUuid: serializer.fromJson<String>(json['trackUuid']),
      type: serializer.fromJson<String>(json['type']),
      startedAt: serializer.fromJson<DateTime>(json['startedAt']),
      endedAt: serializer.fromJson<DateTime?>(json['endedAt']),
      latitude: serializer.fromJson<double?>(json['latitude']),
      longitude: serializer.fromJson<double?>(json['longitude']),
      endLatitude: serializer.fromJson<double?>(json['endLatitude']),
      endLongitude: serializer.fromJson<double?>(json['endLongitude']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'trackUuid': serializer.toJson<String>(trackUuid),
      'type': serializer.toJson<String>(type),
      'startedAt': serializer.toJson<DateTime>(startedAt),
      'endedAt': serializer.toJson<DateTime?>(endedAt),
      'latitude': serializer.toJson<double?>(latitude),
      'longitude': serializer.toJson<double?>(longitude),
      'endLatitude': serializer.toJson<double?>(endLatitude),
      'endLongitude': serializer.toJson<double?>(endLongitude),
    };
  }

  TrackEvent copyWith({
    int? id,
    String? trackUuid,
    String? type,
    DateTime? startedAt,
    Value<DateTime?> endedAt = const Value.absent(),
    Value<double?> latitude = const Value.absent(),
    Value<double?> longitude = const Value.absent(),
    Value<double?> endLatitude = const Value.absent(),
    Value<double?> endLongitude = const Value.absent(),
  }) => TrackEvent(
    id: id ?? this.id,
    trackUuid: trackUuid ?? this.trackUuid,
    type: type ?? this.type,
    startedAt: startedAt ?? this.startedAt,
    endedAt: endedAt.present ? endedAt.value : this.endedAt,
    latitude: latitude.present ? latitude.value : this.latitude,
    longitude: longitude.present ? longitude.value : this.longitude,
    endLatitude: endLatitude.present ? endLatitude.value : this.endLatitude,
    endLongitude: endLongitude.present ? endLongitude.value : this.endLongitude,
  );
  TrackEvent copyWithCompanion(TrackEventsCompanion data) {
    return TrackEvent(
      id: data.id.present ? data.id.value : this.id,
      trackUuid: data.trackUuid.present ? data.trackUuid.value : this.trackUuid,
      type: data.type.present ? data.type.value : this.type,
      startedAt: data.startedAt.present ? data.startedAt.value : this.startedAt,
      endedAt: data.endedAt.present ? data.endedAt.value : this.endedAt,
      latitude: data.latitude.present ? data.latitude.value : this.latitude,
      longitude: data.longitude.present ? data.longitude.value : this.longitude,
      endLatitude: data.endLatitude.present
          ? data.endLatitude.value
          : this.endLatitude,
      endLongitude: data.endLongitude.present
          ? data.endLongitude.value
          : this.endLongitude,
    );
  }

  @override
  String toString() {
    return (StringBuffer('TrackEvent(')
          ..write('id: $id, ')
          ..write('trackUuid: $trackUuid, ')
          ..write('type: $type, ')
          ..write('startedAt: $startedAt, ')
          ..write('endedAt: $endedAt, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('endLatitude: $endLatitude, ')
          ..write('endLongitude: $endLongitude')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    id,
    trackUuid,
    type,
    startedAt,
    endedAt,
    latitude,
    longitude,
    endLatitude,
    endLongitude,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is TrackEvent &&
          other.id == this.id &&
          other.trackUuid == this.trackUuid &&
          other.type == this.type &&
          other.startedAt == this.startedAt &&
          other.endedAt == this.endedAt &&
          other.latitude == this.latitude &&
          other.longitude == this.longitude &&
          other.endLatitude == this.endLatitude &&
          other.endLongitude == this.endLongitude);
}

class TrackEventsCompanion extends UpdateCompanion<TrackEvent> {
  final Value<int> id;
  final Value<String> trackUuid;
  final Value<String> type;
  final Value<DateTime> startedAt;
  final Value<DateTime?> endedAt;
  final Value<double?> latitude;
  final Value<double?> longitude;
  final Value<double?> endLatitude;
  final Value<double?> endLongitude;
  const TrackEventsCompanion({
    this.id = const Value.absent(),
    this.trackUuid = const Value.absent(),
    this.type = const Value.absent(),
    this.startedAt = const Value.absent(),
    this.endedAt = const Value.absent(),
    this.latitude = const Value.absent(),
    this.longitude = const Value.absent(),
    this.endLatitude = const Value.absent(),
    this.endLongitude = const Value.absent(),
  });
  TrackEventsCompanion.insert({
    this.id = const Value.absent(),
    required String trackUuid,
    required String type,
    required DateTime startedAt,
    this.endedAt = const Value.absent(),
    this.latitude = const Value.absent(),
    this.longitude = const Value.absent(),
    this.endLatitude = const Value.absent(),
    this.endLongitude = const Value.absent(),
  }) : trackUuid = Value(trackUuid),
       type = Value(type),
       startedAt = Value(startedAt);
  static Insertable<TrackEvent> custom({
    Expression<int>? id,
    Expression<String>? trackUuid,
    Expression<String>? type,
    Expression<DateTime>? startedAt,
    Expression<DateTime>? endedAt,
    Expression<double>? latitude,
    Expression<double>? longitude,
    Expression<double>? endLatitude,
    Expression<double>? endLongitude,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (trackUuid != null) 'track_uuid': trackUuid,
      if (type != null) 'type': type,
      if (startedAt != null) 'started_at': startedAt,
      if (endedAt != null) 'ended_at': endedAt,
      if (latitude != null) 'latitude': latitude,
      if (longitude != null) 'longitude': longitude,
      if (endLatitude != null) 'end_latitude': endLatitude,
      if (endLongitude != null) 'end_longitude': endLongitude,
    });
  }

  TrackEventsCompanion copyWith({
    Value<int>? id,
    Value<String>? trackUuid,
    Value<String>? type,
    Value<DateTime>? startedAt,
    Value<DateTime?>? endedAt,
    Value<double?>? latitude,
    Value<double?>? longitude,
    Value<double?>? endLatitude,
    Value<double?>? endLongitude,
  }) {
    return TrackEventsCompanion(
      id: id ?? this.id,
      trackUuid: trackUuid ?? this.trackUuid,
      type: type ?? this.type,
      startedAt: startedAt ?? this.startedAt,
      endedAt: endedAt ?? this.endedAt,
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      endLatitude: endLatitude ?? this.endLatitude,
      endLongitude: endLongitude ?? this.endLongitude,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (trackUuid.present) {
      map['track_uuid'] = Variable<String>(trackUuid.value);
    }
    if (type.present) {
      map['type'] = Variable<String>(type.value);
    }
    if (startedAt.present) {
      map['started_at'] = Variable<DateTime>(startedAt.value);
    }
    if (endedAt.present) {
      map['ended_at'] = Variable<DateTime>(endedAt.value);
    }
    if (latitude.present) {
      map['latitude'] = Variable<double>(latitude.value);
    }
    if (longitude.present) {
      map['longitude'] = Variable<double>(longitude.value);
    }
    if (endLatitude.present) {
      map['end_latitude'] = Variable<double>(endLatitude.value);
    }
    if (endLongitude.present) {
      map['end_longitude'] = Variable<double>(endLongitude.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TrackEventsCompanion(')
          ..write('id: $id, ')
          ..write('trackUuid: $trackUuid, ')
          ..write('type: $type, ')
          ..write('startedAt: $startedAt, ')
          ..write('endedAt: $endedAt, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('endLatitude: $endLatitude, ')
          ..write('endLongitude: $endLongitude')
          ..write(')'))
        .toString();
  }
}

abstract class _$AppDatabase extends GeneratedDatabase {
  _$AppDatabase(QueryExecutor e) : super(e);
  $AppDatabaseManager get managers => $AppDatabaseManager(this);
  late final $ProjectsTable projects = $ProjectsTable(this);
  late final $FormVersionsTable formVersions = $FormVersionsTable(this);
  late final $RecordsTable records = $RecordsTable(this);
  late final $PhotosTable photos = $PhotosTable(this);
  late final $SyncCursorsTable syncCursors = $SyncCursorsTable(this);
  late final $KeyValuesTable keyValues = $KeyValuesTable(this);
  late final $TracksTable tracks = $TracksTable(this);
  late final $TrackPointsTable trackPoints = $TrackPointsTable(this);
  late final $TrackEventsTable trackEvents = $TrackEventsTable(this);
  @override
  Iterable<TableInfo<Table, Object?>> get allTables =>
      allSchemaEntities.whereType<TableInfo<Table, Object?>>();
  @override
  List<DatabaseSchemaEntity> get allSchemaEntities => [
    projects,
    formVersions,
    records,
    photos,
    syncCursors,
    keyValues,
    tracks,
    trackPoints,
    trackEvents,
  ];
}

typedef $$ProjectsTableCreateCompanionBuilder = ProjectsCompanion Function({
  required String uuid,
  required String name,
  Value<String?> description,
  Value<String?> client,
  Value<String?> municipality,
  Value<String?> location,
  required String codePrefix,
  required String status,
  required bool openForCollection,
  Value<String> settingsJson,
  Value<String?> formVersionUuid,
  Value<String?> trackFormVersionUuid,
  Value<String?> myRole,
  required DateTime syncedAt,
  Value<int?> syncEpoch,
  Value<int> rowid,
});
typedef $$ProjectsTableUpdateCompanionBuilder = ProjectsCompanion Function({
  Value<String> uuid,
  Value<String> name,
  Value<String?> description,
  Value<String?> client,
  Value<String?> municipality,
  Value<String?> location,
  Value<String> codePrefix,
  Value<String> status,
  Value<bool> openForCollection,
  Value<String> settingsJson,
  Value<String?> formVersionUuid,
  Value<String?> trackFormVersionUuid,
  Value<String?> myRole,
  Value<DateTime> syncedAt,
  Value<int?> syncEpoch,
  Value<int> rowid,
});

class $$ProjectsTableFilterComposer
    extends Composer<_$AppDatabase, $ProjectsTable> {
  $$ProjectsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get name => $composableBuilder(
    column: $table.name,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get description => $composableBuilder(
    column: $table.description,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get client => $composableBuilder(
    column: $table.client,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get municipality => $composableBuilder(
    column: $table.municipality,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get location => $composableBuilder(
    column: $table.location,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get codePrefix => $composableBuilder(
    column: $table.codePrefix,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get openForCollection => $composableBuilder(
    column: $table.openForCollection,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get settingsJson => $composableBuilder(
    column: $table.settingsJson,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get formVersionUuid => $composableBuilder(
    column: $table.formVersionUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get trackFormVersionUuid => $composableBuilder(
    column: $table.trackFormVersionUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get myRole => $composableBuilder(
    column: $table.myRole,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get syncedAt => $composableBuilder(
    column: $table.syncedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get syncEpoch => $composableBuilder(
    column: $table.syncEpoch,
    builder: (column) => ColumnFilters(column),
  );
}

class $$ProjectsTableOrderingComposer
    extends Composer<_$AppDatabase, $ProjectsTable> {
  $$ProjectsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get name => $composableBuilder(
    column: $table.name,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get description => $composableBuilder(
    column: $table.description,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get client => $composableBuilder(
    column: $table.client,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get municipality => $composableBuilder(
    column: $table.municipality,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get location => $composableBuilder(
    column: $table.location,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get codePrefix => $composableBuilder(
    column: $table.codePrefix,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get openForCollection => $composableBuilder(
    column: $table.openForCollection,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get settingsJson => $composableBuilder(
    column: $table.settingsJson,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get formVersionUuid => $composableBuilder(
    column: $table.formVersionUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get trackFormVersionUuid => $composableBuilder(
    column: $table.trackFormVersionUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get myRole => $composableBuilder(
    column: $table.myRole,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get syncedAt => $composableBuilder(
    column: $table.syncedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get syncEpoch => $composableBuilder(
    column: $table.syncEpoch,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$ProjectsTableAnnotationComposer
    extends Composer<_$AppDatabase, $ProjectsTable> {
  $$ProjectsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get uuid =>
      $composableBuilder(column: $table.uuid, builder: (column) => column);

  GeneratedColumn<String> get name =>
      $composableBuilder(column: $table.name, builder: (column) => column);

  GeneratedColumn<String> get description => $composableBuilder(
    column: $table.description,
    builder: (column) => column,
  );

  GeneratedColumn<String> get client =>
      $composableBuilder(column: $table.client, builder: (column) => column);

  GeneratedColumn<String> get municipality => $composableBuilder(
    column: $table.municipality,
    builder: (column) => column,
  );

  GeneratedColumn<String> get location =>
      $composableBuilder(column: $table.location, builder: (column) => column);

  GeneratedColumn<String> get codePrefix => $composableBuilder(
    column: $table.codePrefix,
    builder: (column) => column,
  );

  GeneratedColumn<String> get status =>
      $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<bool> get openForCollection => $composableBuilder(
    column: $table.openForCollection,
    builder: (column) => column,
  );

  GeneratedColumn<String> get settingsJson => $composableBuilder(
    column: $table.settingsJson,
    builder: (column) => column,
  );

  GeneratedColumn<String> get formVersionUuid => $composableBuilder(
    column: $table.formVersionUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get trackFormVersionUuid => $composableBuilder(
    column: $table.trackFormVersionUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get myRole =>
      $composableBuilder(column: $table.myRole, builder: (column) => column);

  GeneratedColumn<DateTime> get syncedAt =>
      $composableBuilder(column: $table.syncedAt, builder: (column) => column);

  GeneratedColumn<int> get syncEpoch =>
      $composableBuilder(column: $table.syncEpoch, builder: (column) => column);
}

class $$ProjectsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $ProjectsTable,
          Project,
          $$ProjectsTableFilterComposer,
          $$ProjectsTableOrderingComposer,
          $$ProjectsTableAnnotationComposer,
          $$ProjectsTableCreateCompanionBuilder,
          $$ProjectsTableUpdateCompanionBuilder,
          (Project, BaseReferences<_$AppDatabase, $ProjectsTable, Project>),
          Project,
          PrefetchHooks Function()
        > {
  $$ProjectsTableTableManager(_$AppDatabase db, $ProjectsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$ProjectsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$ProjectsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$ProjectsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> uuid = const Value.absent(),
                Value<String> name = const Value.absent(),
                Value<String?> description = const Value.absent(),
                Value<String?> client = const Value.absent(),
                Value<String?> municipality = const Value.absent(),
                Value<String?> location = const Value.absent(),
                Value<String> codePrefix = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<bool> openForCollection = const Value.absent(),
                Value<String> settingsJson = const Value.absent(),
                Value<String?> formVersionUuid = const Value.absent(),
                Value<String?> trackFormVersionUuid = const Value.absent(),
                Value<String?> myRole = const Value.absent(),
                Value<DateTime> syncedAt = const Value.absent(),
                Value<int?> syncEpoch = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => ProjectsCompanion(
                uuid: uuid,
                name: name,
                description: description,
                client: client,
                municipality: municipality,
                location: location,
                codePrefix: codePrefix,
                status: status,
                openForCollection: openForCollection,
                settingsJson: settingsJson,
                formVersionUuid: formVersionUuid,
                trackFormVersionUuid: trackFormVersionUuid,
                myRole: myRole,
                syncedAt: syncedAt,
                syncEpoch: syncEpoch,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String uuid,
                required String name,
                Value<String?> description = const Value.absent(),
                Value<String?> client = const Value.absent(),
                Value<String?> municipality = const Value.absent(),
                Value<String?> location = const Value.absent(),
                required String codePrefix,
                required String status,
                required bool openForCollection,
                Value<String> settingsJson = const Value.absent(),
                Value<String?> formVersionUuid = const Value.absent(),
                Value<String?> trackFormVersionUuid = const Value.absent(),
                Value<String?> myRole = const Value.absent(),
                required DateTime syncedAt,
                Value<int?> syncEpoch = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => ProjectsCompanion.insert(
                uuid: uuid,
                name: name,
                description: description,
                client: client,
                municipality: municipality,
                location: location,
                codePrefix: codePrefix,
                status: status,
                openForCollection: openForCollection,
                settingsJson: settingsJson,
                formVersionUuid: formVersionUuid,
                trackFormVersionUuid: trackFormVersionUuid,
                myRole: myRole,
                syncedAt: syncedAt,
                syncEpoch: syncEpoch,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$ProjectsTable, Project>(table),
                  BaseReferences<_$AppDatabase, $ProjectsTable, Project>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$ProjectsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $ProjectsTable,
      Project,
      $$ProjectsTableFilterComposer,
      $$ProjectsTableOrderingComposer,
      $$ProjectsTableAnnotationComposer,
      $$ProjectsTableCreateCompanionBuilder,
      $$ProjectsTableUpdateCompanionBuilder,
      (Project, BaseReferences<_$AppDatabase, $ProjectsTable, Project>),
      Project,
      PrefetchHooks Function()
    >;
typedef $$FormVersionsTableCreateCompanionBuilder =
    FormVersionsCompanion Function({
      required String uuid,
      required String projectUuid,
      Value<String> form,
      required int version,
      required String schemaJson,
      Value<int> rowid,
    });
typedef $$FormVersionsTableUpdateCompanionBuilder =
    FormVersionsCompanion Function({
      Value<String> uuid,
      Value<String> projectUuid,
      Value<String> form,
      Value<int> version,
      Value<String> schemaJson,
      Value<int> rowid,
    });

class $$FormVersionsTableFilterComposer
    extends Composer<_$AppDatabase, $FormVersionsTable> {
  $$FormVersionsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get form => $composableBuilder(
    column: $table.form,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get version => $composableBuilder(
    column: $table.version,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get schemaJson => $composableBuilder(
    column: $table.schemaJson,
    builder: (column) => ColumnFilters(column),
  );
}

class $$FormVersionsTableOrderingComposer
    extends Composer<_$AppDatabase, $FormVersionsTable> {
  $$FormVersionsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get form => $composableBuilder(
    column: $table.form,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get version => $composableBuilder(
    column: $table.version,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get schemaJson => $composableBuilder(
    column: $table.schemaJson,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$FormVersionsTableAnnotationComposer
    extends Composer<_$AppDatabase, $FormVersionsTable> {
  $$FormVersionsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get uuid =>
      $composableBuilder(column: $table.uuid, builder: (column) => column);

  GeneratedColumn<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get form =>
      $composableBuilder(column: $table.form, builder: (column) => column);

  GeneratedColumn<int> get version =>
      $composableBuilder(column: $table.version, builder: (column) => column);

  GeneratedColumn<String> get schemaJson => $composableBuilder(
    column: $table.schemaJson,
    builder: (column) => column,
  );
}

class $$FormVersionsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $FormVersionsTable,
          FormVersion,
          $$FormVersionsTableFilterComposer,
          $$FormVersionsTableOrderingComposer,
          $$FormVersionsTableAnnotationComposer,
          $$FormVersionsTableCreateCompanionBuilder,
          $$FormVersionsTableUpdateCompanionBuilder,
          (
            FormVersion,
            BaseReferences<_$AppDatabase, $FormVersionsTable, FormVersion>,
          ),
          FormVersion,
          PrefetchHooks Function()
        > {
  $$FormVersionsTableTableManager(_$AppDatabase db, $FormVersionsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$FormVersionsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$FormVersionsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$FormVersionsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> uuid = const Value.absent(),
                Value<String> projectUuid = const Value.absent(),
                Value<String> form = const Value.absent(),
                Value<int> version = const Value.absent(),
                Value<String> schemaJson = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => FormVersionsCompanion(
                uuid: uuid,
                projectUuid: projectUuid,
                form: form,
                version: version,
                schemaJson: schemaJson,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String uuid,
                required String projectUuid,
                Value<String> form = const Value.absent(),
                required int version,
                required String schemaJson,
                Value<int> rowid = const Value.absent(),
              }) => FormVersionsCompanion.insert(
                uuid: uuid,
                projectUuid: projectUuid,
                form: form,
                version: version,
                schemaJson: schemaJson,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$FormVersionsTable, FormVersion>(table),
                  BaseReferences<
                    _$AppDatabase,
                    $FormVersionsTable,
                    FormVersion
                  >(db, table, e),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$FormVersionsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $FormVersionsTable,
      FormVersion,
      $$FormVersionsTableFilterComposer,
      $$FormVersionsTableOrderingComposer,
      $$FormVersionsTableAnnotationComposer,
      $$FormVersionsTableCreateCompanionBuilder,
      $$FormVersionsTableUpdateCompanionBuilder,
      (
        FormVersion,
        BaseReferences<_$AppDatabase, $FormVersionsTable, FormVersion>,
      ),
      FormVersion,
      PrefetchHooks Function()
    >;
typedef $$RecordsTableCreateCompanionBuilder = RecordsCompanion Function({
  required String uuid,
  required String projectUuid,
  Value<String?> code,
  Value<String?> localCode,
  required String userUuid,
  required String userName,
  required bool isMine,
  required int formVersion,
  Value<double?> latitude,
  Value<double?> longitude,
  Value<double?> gpsAccuracy,
  Value<double?> altitude,
  Value<DateTime?> locationTimestamp,
  Value<String> locationSource,
  Value<String> formDataJson,
  Value<String> status,
  Value<int?> serverVersion,
  Value<bool> hasConflict,
  Value<bool> deleted,
  required DateTime clientCreatedAt,
  required DateTime clientUpdatedAt,
  required SyncState syncState,
  Value<String?> syncError,
  Value<int> rowid,
});
typedef $$RecordsTableUpdateCompanionBuilder = RecordsCompanion Function({
  Value<String> uuid,
  Value<String> projectUuid,
  Value<String?> code,
  Value<String?> localCode,
  Value<String> userUuid,
  Value<String> userName,
  Value<bool> isMine,
  Value<int> formVersion,
  Value<double?> latitude,
  Value<double?> longitude,
  Value<double?> gpsAccuracy,
  Value<double?> altitude,
  Value<DateTime?> locationTimestamp,
  Value<String> locationSource,
  Value<String> formDataJson,
  Value<String> status,
  Value<int?> serverVersion,
  Value<bool> hasConflict,
  Value<bool> deleted,
  Value<DateTime> clientCreatedAt,
  Value<DateTime> clientUpdatedAt,
  Value<SyncState> syncState,
  Value<String?> syncError,
  Value<int> rowid,
});

class $$RecordsTableFilterComposer
    extends Composer<_$AppDatabase, $RecordsTable> {
  $$RecordsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get code => $composableBuilder(
    column: $table.code,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get localCode => $composableBuilder(
    column: $table.localCode,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get userUuid => $composableBuilder(
    column: $table.userUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get userName => $composableBuilder(
    column: $table.userName,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get isMine => $composableBuilder(
    column: $table.isMine,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get formVersion => $composableBuilder(
    column: $table.formVersion,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get latitude => $composableBuilder(
    column: $table.latitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get longitude => $composableBuilder(
    column: $table.longitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get gpsAccuracy => $composableBuilder(
    column: $table.gpsAccuracy,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get altitude => $composableBuilder(
    column: $table.altitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get locationTimestamp => $composableBuilder(
    column: $table.locationTimestamp,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get locationSource => $composableBuilder(
    column: $table.locationSource,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get formDataJson => $composableBuilder(
    column: $table.formDataJson,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get serverVersion => $composableBuilder(
    column: $table.serverVersion,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get hasConflict => $composableBuilder(
    column: $table.hasConflict,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get deleted => $composableBuilder(
    column: $table.deleted,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get clientCreatedAt => $composableBuilder(
    column: $table.clientCreatedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get clientUpdatedAt => $composableBuilder(
    column: $table.clientUpdatedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnWithTypeConverterFilters<SyncState, SyncState, int> get syncState =>
      $composableBuilder(
        column: $table.syncState,
        builder: (column) => ColumnWithTypeConverterFilters(column),
      );

  ColumnFilters<String> get syncError => $composableBuilder(
    column: $table.syncError,
    builder: (column) => ColumnFilters(column),
  );
}

class $$RecordsTableOrderingComposer
    extends Composer<_$AppDatabase, $RecordsTable> {
  $$RecordsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get code => $composableBuilder(
    column: $table.code,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get localCode => $composableBuilder(
    column: $table.localCode,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get userUuid => $composableBuilder(
    column: $table.userUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get userName => $composableBuilder(
    column: $table.userName,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get isMine => $composableBuilder(
    column: $table.isMine,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get formVersion => $composableBuilder(
    column: $table.formVersion,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get latitude => $composableBuilder(
    column: $table.latitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get longitude => $composableBuilder(
    column: $table.longitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get gpsAccuracy => $composableBuilder(
    column: $table.gpsAccuracy,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get altitude => $composableBuilder(
    column: $table.altitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get locationTimestamp => $composableBuilder(
    column: $table.locationTimestamp,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get locationSource => $composableBuilder(
    column: $table.locationSource,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get formDataJson => $composableBuilder(
    column: $table.formDataJson,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get serverVersion => $composableBuilder(
    column: $table.serverVersion,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get hasConflict => $composableBuilder(
    column: $table.hasConflict,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get deleted => $composableBuilder(
    column: $table.deleted,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get clientCreatedAt => $composableBuilder(
    column: $table.clientCreatedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get clientUpdatedAt => $composableBuilder(
    column: $table.clientUpdatedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get syncState => $composableBuilder(
    column: $table.syncState,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get syncError => $composableBuilder(
    column: $table.syncError,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$RecordsTableAnnotationComposer
    extends Composer<_$AppDatabase, $RecordsTable> {
  $$RecordsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get uuid =>
      $composableBuilder(column: $table.uuid, builder: (column) => column);

  GeneratedColumn<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get code =>
      $composableBuilder(column: $table.code, builder: (column) => column);

  GeneratedColumn<String> get localCode =>
      $composableBuilder(column: $table.localCode, builder: (column) => column);

  GeneratedColumn<String> get userUuid =>
      $composableBuilder(column: $table.userUuid, builder: (column) => column);

  GeneratedColumn<String> get userName =>
      $composableBuilder(column: $table.userName, builder: (column) => column);

  GeneratedColumn<bool> get isMine =>
      $composableBuilder(column: $table.isMine, builder: (column) => column);

  GeneratedColumn<int> get formVersion => $composableBuilder(
    column: $table.formVersion,
    builder: (column) => column,
  );

  GeneratedColumn<double> get latitude =>
      $composableBuilder(column: $table.latitude, builder: (column) => column);

  GeneratedColumn<double> get longitude =>
      $composableBuilder(column: $table.longitude, builder: (column) => column);

  GeneratedColumn<double> get gpsAccuracy => $composableBuilder(
    column: $table.gpsAccuracy,
    builder: (column) => column,
  );

  GeneratedColumn<double> get altitude =>
      $composableBuilder(column: $table.altitude, builder: (column) => column);

  GeneratedColumn<DateTime> get locationTimestamp => $composableBuilder(
    column: $table.locationTimestamp,
    builder: (column) => column,
  );

  GeneratedColumn<String> get locationSource => $composableBuilder(
    column: $table.locationSource,
    builder: (column) => column,
  );

  GeneratedColumn<String> get formDataJson => $composableBuilder(
    column: $table.formDataJson,
    builder: (column) => column,
  );

  GeneratedColumn<String> get status =>
      $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<int> get serverVersion => $composableBuilder(
    column: $table.serverVersion,
    builder: (column) => column,
  );

  GeneratedColumn<bool> get hasConflict => $composableBuilder(
    column: $table.hasConflict,
    builder: (column) => column,
  );

  GeneratedColumn<bool> get deleted =>
      $composableBuilder(column: $table.deleted, builder: (column) => column);

  GeneratedColumn<DateTime> get clientCreatedAt => $composableBuilder(
    column: $table.clientCreatedAt,
    builder: (column) => column,
  );

  GeneratedColumn<DateTime> get clientUpdatedAt => $composableBuilder(
    column: $table.clientUpdatedAt,
    builder: (column) => column,
  );

  GeneratedColumnWithTypeConverter<SyncState, int> get syncState =>
      $composableBuilder(column: $table.syncState, builder: (column) => column);

  GeneratedColumn<String> get syncError =>
      $composableBuilder(column: $table.syncError, builder: (column) => column);
}

class $$RecordsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $RecordsTable,
          Record,
          $$RecordsTableFilterComposer,
          $$RecordsTableOrderingComposer,
          $$RecordsTableAnnotationComposer,
          $$RecordsTableCreateCompanionBuilder,
          $$RecordsTableUpdateCompanionBuilder,
          (Record, BaseReferences<_$AppDatabase, $RecordsTable, Record>),
          Record,
          PrefetchHooks Function()
        > {
  $$RecordsTableTableManager(_$AppDatabase db, $RecordsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$RecordsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$RecordsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$RecordsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> uuid = const Value.absent(),
                Value<String> projectUuid = const Value.absent(),
                Value<String?> code = const Value.absent(),
                Value<String?> localCode = const Value.absent(),
                Value<String> userUuid = const Value.absent(),
                Value<String> userName = const Value.absent(),
                Value<bool> isMine = const Value.absent(),
                Value<int> formVersion = const Value.absent(),
                Value<double?> latitude = const Value.absent(),
                Value<double?> longitude = const Value.absent(),
                Value<double?> gpsAccuracy = const Value.absent(),
                Value<double?> altitude = const Value.absent(),
                Value<DateTime?> locationTimestamp = const Value.absent(),
                Value<String> locationSource = const Value.absent(),
                Value<String> formDataJson = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<int?> serverVersion = const Value.absent(),
                Value<bool> hasConflict = const Value.absent(),
                Value<bool> deleted = const Value.absent(),
                Value<DateTime> clientCreatedAt = const Value.absent(),
                Value<DateTime> clientUpdatedAt = const Value.absent(),
                Value<SyncState> syncState = const Value.absent(),
                Value<String?> syncError = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => RecordsCompanion(
                uuid: uuid,
                projectUuid: projectUuid,
                code: code,
                localCode: localCode,
                userUuid: userUuid,
                userName: userName,
                isMine: isMine,
                formVersion: formVersion,
                latitude: latitude,
                longitude: longitude,
                gpsAccuracy: gpsAccuracy,
                altitude: altitude,
                locationTimestamp: locationTimestamp,
                locationSource: locationSource,
                formDataJson: formDataJson,
                status: status,
                serverVersion: serverVersion,
                hasConflict: hasConflict,
                deleted: deleted,
                clientCreatedAt: clientCreatedAt,
                clientUpdatedAt: clientUpdatedAt,
                syncState: syncState,
                syncError: syncError,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String uuid,
                required String projectUuid,
                Value<String?> code = const Value.absent(),
                Value<String?> localCode = const Value.absent(),
                required String userUuid,
                required String userName,
                required bool isMine,
                required int formVersion,
                Value<double?> latitude = const Value.absent(),
                Value<double?> longitude = const Value.absent(),
                Value<double?> gpsAccuracy = const Value.absent(),
                Value<double?> altitude = const Value.absent(),
                Value<DateTime?> locationTimestamp = const Value.absent(),
                Value<String> locationSource = const Value.absent(),
                Value<String> formDataJson = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<int?> serverVersion = const Value.absent(),
                Value<bool> hasConflict = const Value.absent(),
                Value<bool> deleted = const Value.absent(),
                required DateTime clientCreatedAt,
                required DateTime clientUpdatedAt,
                required SyncState syncState,
                Value<String?> syncError = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => RecordsCompanion.insert(
                uuid: uuid,
                projectUuid: projectUuid,
                code: code,
                localCode: localCode,
                userUuid: userUuid,
                userName: userName,
                isMine: isMine,
                formVersion: formVersion,
                latitude: latitude,
                longitude: longitude,
                gpsAccuracy: gpsAccuracy,
                altitude: altitude,
                locationTimestamp: locationTimestamp,
                locationSource: locationSource,
                formDataJson: formDataJson,
                status: status,
                serverVersion: serverVersion,
                hasConflict: hasConflict,
                deleted: deleted,
                clientCreatedAt: clientCreatedAt,
                clientUpdatedAt: clientUpdatedAt,
                syncState: syncState,
                syncError: syncError,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$RecordsTable, Record>(table),
                  BaseReferences<_$AppDatabase, $RecordsTable, Record>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$RecordsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $RecordsTable,
      Record,
      $$RecordsTableFilterComposer,
      $$RecordsTableOrderingComposer,
      $$RecordsTableAnnotationComposer,
      $$RecordsTableCreateCompanionBuilder,
      $$RecordsTableUpdateCompanionBuilder,
      (Record, BaseReferences<_$AppDatabase, $RecordsTable, Record>),
      Record,
      PrefetchHooks Function()
    >;
typedef $$PhotosTableCreateCompanionBuilder = PhotosCompanion Function({
  required String uuid,
  required String recordUuid,
  required String projectUuid,
  Value<String?> localPath,
  Value<int> position,
  Value<int?> number,
  Value<bool> isPrimary,
  Value<String?> fieldKey,
  Value<double?> latitude,
  Value<double?> longitude,
  Value<DateTime?> capturedAt,
  Value<String?> sha256,
  Value<int?> width,
  Value<int?> height,
  Value<bool> uploaded,
  Value<bool> deleted,
  Value<DateTime?> uploadedAt,
  Value<String?> uploadError,
  Value<int> rowid,
});
typedef $$PhotosTableUpdateCompanionBuilder = PhotosCompanion Function({
  Value<String> uuid,
  Value<String> recordUuid,
  Value<String> projectUuid,
  Value<String?> localPath,
  Value<int> position,
  Value<int?> number,
  Value<bool> isPrimary,
  Value<String?> fieldKey,
  Value<double?> latitude,
  Value<double?> longitude,
  Value<DateTime?> capturedAt,
  Value<String?> sha256,
  Value<int?> width,
  Value<int?> height,
  Value<bool> uploaded,
  Value<bool> deleted,
  Value<DateTime?> uploadedAt,
  Value<String?> uploadError,
  Value<int> rowid,
});

class $$PhotosTableFilterComposer
    extends Composer<_$AppDatabase, $PhotosTable> {
  $$PhotosTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get recordUuid => $composableBuilder(
    column: $table.recordUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get localPath => $composableBuilder(
    column: $table.localPath,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get position => $composableBuilder(
    column: $table.position,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get number => $composableBuilder(
    column: $table.number,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get isPrimary => $composableBuilder(
    column: $table.isPrimary,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get fieldKey => $composableBuilder(
    column: $table.fieldKey,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get latitude => $composableBuilder(
    column: $table.latitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get longitude => $composableBuilder(
    column: $table.longitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get capturedAt => $composableBuilder(
    column: $table.capturedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get sha256 => $composableBuilder(
    column: $table.sha256,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get width => $composableBuilder(
    column: $table.width,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get height => $composableBuilder(
    column: $table.height,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get uploaded => $composableBuilder(
    column: $table.uploaded,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get deleted => $composableBuilder(
    column: $table.deleted,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get uploadedAt => $composableBuilder(
    column: $table.uploadedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get uploadError => $composableBuilder(
    column: $table.uploadError,
    builder: (column) => ColumnFilters(column),
  );
}

class $$PhotosTableOrderingComposer
    extends Composer<_$AppDatabase, $PhotosTable> {
  $$PhotosTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get recordUuid => $composableBuilder(
    column: $table.recordUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get localPath => $composableBuilder(
    column: $table.localPath,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get position => $composableBuilder(
    column: $table.position,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get number => $composableBuilder(
    column: $table.number,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get isPrimary => $composableBuilder(
    column: $table.isPrimary,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get fieldKey => $composableBuilder(
    column: $table.fieldKey,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get latitude => $composableBuilder(
    column: $table.latitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get longitude => $composableBuilder(
    column: $table.longitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get capturedAt => $composableBuilder(
    column: $table.capturedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get sha256 => $composableBuilder(
    column: $table.sha256,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get width => $composableBuilder(
    column: $table.width,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get height => $composableBuilder(
    column: $table.height,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get uploaded => $composableBuilder(
    column: $table.uploaded,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get deleted => $composableBuilder(
    column: $table.deleted,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get uploadedAt => $composableBuilder(
    column: $table.uploadedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get uploadError => $composableBuilder(
    column: $table.uploadError,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$PhotosTableAnnotationComposer
    extends Composer<_$AppDatabase, $PhotosTable> {
  $$PhotosTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get uuid =>
      $composableBuilder(column: $table.uuid, builder: (column) => column);

  GeneratedColumn<String> get recordUuid => $composableBuilder(
    column: $table.recordUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get localPath =>
      $composableBuilder(column: $table.localPath, builder: (column) => column);

  GeneratedColumn<int> get position =>
      $composableBuilder(column: $table.position, builder: (column) => column);

  GeneratedColumn<int> get number =>
      $composableBuilder(column: $table.number, builder: (column) => column);

  GeneratedColumn<bool> get isPrimary =>
      $composableBuilder(column: $table.isPrimary, builder: (column) => column);

  GeneratedColumn<String> get fieldKey =>
      $composableBuilder(column: $table.fieldKey, builder: (column) => column);

  GeneratedColumn<double> get latitude =>
      $composableBuilder(column: $table.latitude, builder: (column) => column);

  GeneratedColumn<double> get longitude =>
      $composableBuilder(column: $table.longitude, builder: (column) => column);

  GeneratedColumn<DateTime> get capturedAt => $composableBuilder(
    column: $table.capturedAt,
    builder: (column) => column,
  );

  GeneratedColumn<String> get sha256 =>
      $composableBuilder(column: $table.sha256, builder: (column) => column);

  GeneratedColumn<int> get width =>
      $composableBuilder(column: $table.width, builder: (column) => column);

  GeneratedColumn<int> get height =>
      $composableBuilder(column: $table.height, builder: (column) => column);

  GeneratedColumn<bool> get uploaded =>
      $composableBuilder(column: $table.uploaded, builder: (column) => column);

  GeneratedColumn<bool> get deleted =>
      $composableBuilder(column: $table.deleted, builder: (column) => column);

  GeneratedColumn<DateTime> get uploadedAt => $composableBuilder(
    column: $table.uploadedAt,
    builder: (column) => column,
  );

  GeneratedColumn<String> get uploadError => $composableBuilder(
    column: $table.uploadError,
    builder: (column) => column,
  );
}

class $$PhotosTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $PhotosTable,
          Photo,
          $$PhotosTableFilterComposer,
          $$PhotosTableOrderingComposer,
          $$PhotosTableAnnotationComposer,
          $$PhotosTableCreateCompanionBuilder,
          $$PhotosTableUpdateCompanionBuilder,
          (Photo, BaseReferences<_$AppDatabase, $PhotosTable, Photo>),
          Photo,
          PrefetchHooks Function()
        > {
  $$PhotosTableTableManager(_$AppDatabase db, $PhotosTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$PhotosTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$PhotosTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$PhotosTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> uuid = const Value.absent(),
                Value<String> recordUuid = const Value.absent(),
                Value<String> projectUuid = const Value.absent(),
                Value<String?> localPath = const Value.absent(),
                Value<int> position = const Value.absent(),
                Value<int?> number = const Value.absent(),
                Value<bool> isPrimary = const Value.absent(),
                Value<String?> fieldKey = const Value.absent(),
                Value<double?> latitude = const Value.absent(),
                Value<double?> longitude = const Value.absent(),
                Value<DateTime?> capturedAt = const Value.absent(),
                Value<String?> sha256 = const Value.absent(),
                Value<int?> width = const Value.absent(),
                Value<int?> height = const Value.absent(),
                Value<bool> uploaded = const Value.absent(),
                Value<bool> deleted = const Value.absent(),
                Value<DateTime?> uploadedAt = const Value.absent(),
                Value<String?> uploadError = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => PhotosCompanion(
                uuid: uuid,
                recordUuid: recordUuid,
                projectUuid: projectUuid,
                localPath: localPath,
                position: position,
                number: number,
                isPrimary: isPrimary,
                fieldKey: fieldKey,
                latitude: latitude,
                longitude: longitude,
                capturedAt: capturedAt,
                sha256: sha256,
                width: width,
                height: height,
                uploaded: uploaded,
                deleted: deleted,
                uploadedAt: uploadedAt,
                uploadError: uploadError,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String uuid,
                required String recordUuid,
                required String projectUuid,
                Value<String?> localPath = const Value.absent(),
                Value<int> position = const Value.absent(),
                Value<int?> number = const Value.absent(),
                Value<bool> isPrimary = const Value.absent(),
                Value<String?> fieldKey = const Value.absent(),
                Value<double?> latitude = const Value.absent(),
                Value<double?> longitude = const Value.absent(),
                Value<DateTime?> capturedAt = const Value.absent(),
                Value<String?> sha256 = const Value.absent(),
                Value<int?> width = const Value.absent(),
                Value<int?> height = const Value.absent(),
                Value<bool> uploaded = const Value.absent(),
                Value<bool> deleted = const Value.absent(),
                Value<DateTime?> uploadedAt = const Value.absent(),
                Value<String?> uploadError = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => PhotosCompanion.insert(
                uuid: uuid,
                recordUuid: recordUuid,
                projectUuid: projectUuid,
                localPath: localPath,
                position: position,
                number: number,
                isPrimary: isPrimary,
                fieldKey: fieldKey,
                latitude: latitude,
                longitude: longitude,
                capturedAt: capturedAt,
                sha256: sha256,
                width: width,
                height: height,
                uploaded: uploaded,
                deleted: deleted,
                uploadedAt: uploadedAt,
                uploadError: uploadError,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$PhotosTable, Photo>(table),
                  BaseReferences<_$AppDatabase, $PhotosTable, Photo>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$PhotosTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $PhotosTable,
      Photo,
      $$PhotosTableFilterComposer,
      $$PhotosTableOrderingComposer,
      $$PhotosTableAnnotationComposer,
      $$PhotosTableCreateCompanionBuilder,
      $$PhotosTableUpdateCompanionBuilder,
      (Photo, BaseReferences<_$AppDatabase, $PhotosTable, Photo>),
      Photo,
      PrefetchHooks Function()
    >;
typedef $$SyncCursorsTableCreateCompanionBuilder =
    SyncCursorsCompanion Function({
      required String projectUuid,
      required int cursor,
      Value<int> rowid,
    });
typedef $$SyncCursorsTableUpdateCompanionBuilder =
    SyncCursorsCompanion Function({
      Value<String> projectUuid,
      Value<int> cursor,
      Value<int> rowid,
    });

class $$SyncCursorsTableFilterComposer
    extends Composer<_$AppDatabase, $SyncCursorsTable> {
  $$SyncCursorsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get cursor => $composableBuilder(
    column: $table.cursor,
    builder: (column) => ColumnFilters(column),
  );
}

class $$SyncCursorsTableOrderingComposer
    extends Composer<_$AppDatabase, $SyncCursorsTable> {
  $$SyncCursorsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get cursor => $composableBuilder(
    column: $table.cursor,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$SyncCursorsTableAnnotationComposer
    extends Composer<_$AppDatabase, $SyncCursorsTable> {
  $$SyncCursorsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => column,
  );

  GeneratedColumn<int> get cursor =>
      $composableBuilder(column: $table.cursor, builder: (column) => column);
}

class $$SyncCursorsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $SyncCursorsTable,
          SyncCursor,
          $$SyncCursorsTableFilterComposer,
          $$SyncCursorsTableOrderingComposer,
          $$SyncCursorsTableAnnotationComposer,
          $$SyncCursorsTableCreateCompanionBuilder,
          $$SyncCursorsTableUpdateCompanionBuilder,
          (
            SyncCursor,
            BaseReferences<_$AppDatabase, $SyncCursorsTable, SyncCursor>,
          ),
          SyncCursor,
          PrefetchHooks Function()
        > {
  $$SyncCursorsTableTableManager(_$AppDatabase db, $SyncCursorsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$SyncCursorsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$SyncCursorsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$SyncCursorsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> projectUuid = const Value.absent(),
                Value<int> cursor = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => SyncCursorsCompanion(
                projectUuid: projectUuid,
                cursor: cursor,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String projectUuid,
                required int cursor,
                Value<int> rowid = const Value.absent(),
              }) => SyncCursorsCompanion.insert(
                projectUuid: projectUuid,
                cursor: cursor,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$SyncCursorsTable, SyncCursor>(table),
                  BaseReferences<_$AppDatabase, $SyncCursorsTable, SyncCursor>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$SyncCursorsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $SyncCursorsTable,
      SyncCursor,
      $$SyncCursorsTableFilterComposer,
      $$SyncCursorsTableOrderingComposer,
      $$SyncCursorsTableAnnotationComposer,
      $$SyncCursorsTableCreateCompanionBuilder,
      $$SyncCursorsTableUpdateCompanionBuilder,
      (
        SyncCursor,
        BaseReferences<_$AppDatabase, $SyncCursorsTable, SyncCursor>,
      ),
      SyncCursor,
      PrefetchHooks Function()
    >;
typedef $$KeyValuesTableCreateCompanionBuilder = KeyValuesCompanion Function({
  required String key,
  required String value,
  Value<int> rowid,
});
typedef $$KeyValuesTableUpdateCompanionBuilder = KeyValuesCompanion Function({
  Value<String> key,
  Value<String> value,
  Value<int> rowid,
});

class $$KeyValuesTableFilterComposer
    extends Composer<_$AppDatabase, $KeyValuesTable> {
  $$KeyValuesTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get key => $composableBuilder(
    column: $table.key,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get value => $composableBuilder(
    column: $table.value,
    builder: (column) => ColumnFilters(column),
  );
}

class $$KeyValuesTableOrderingComposer
    extends Composer<_$AppDatabase, $KeyValuesTable> {
  $$KeyValuesTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get key => $composableBuilder(
    column: $table.key,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get value => $composableBuilder(
    column: $table.value,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$KeyValuesTableAnnotationComposer
    extends Composer<_$AppDatabase, $KeyValuesTable> {
  $$KeyValuesTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get key =>
      $composableBuilder(column: $table.key, builder: (column) => column);

  GeneratedColumn<String> get value =>
      $composableBuilder(column: $table.value, builder: (column) => column);
}

class $$KeyValuesTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $KeyValuesTable,
          KeyValue,
          $$KeyValuesTableFilterComposer,
          $$KeyValuesTableOrderingComposer,
          $$KeyValuesTableAnnotationComposer,
          $$KeyValuesTableCreateCompanionBuilder,
          $$KeyValuesTableUpdateCompanionBuilder,
          (KeyValue, BaseReferences<_$AppDatabase, $KeyValuesTable, KeyValue>),
          KeyValue,
          PrefetchHooks Function()
        > {
  $$KeyValuesTableTableManager(_$AppDatabase db, $KeyValuesTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$KeyValuesTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$KeyValuesTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$KeyValuesTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback: ({
            Value<String> key = const Value.absent(),
            Value<String> value = const Value.absent(),
            Value<int> rowid = const Value.absent(),
          }) => KeyValuesCompanion(key: key, value: value, rowid: rowid),
          createCompanionCallback: ({
            required String key,
            required String value,
            Value<int> rowid = const Value.absent(),
          }) => KeyValuesCompanion.insert(key: key, value: value, rowid: rowid),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$KeyValuesTable, KeyValue>(table),
                  BaseReferences<_$AppDatabase, $KeyValuesTable, KeyValue>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$KeyValuesTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $KeyValuesTable,
      KeyValue,
      $$KeyValuesTableFilterComposer,
      $$KeyValuesTableOrderingComposer,
      $$KeyValuesTableAnnotationComposer,
      $$KeyValuesTableCreateCompanionBuilder,
      $$KeyValuesTableUpdateCompanionBuilder,
      (KeyValue, BaseReferences<_$AppDatabase, $KeyValuesTable, KeyValue>),
      KeyValue,
      PrefetchHooks Function()
    >;
typedef $$TracksTableCreateCompanionBuilder = TracksCompanion Function({
  required String uuid,
  required String projectUuid,
  required String userUuid,
  required DateTime startedAt,
  Value<DateTime?> endedAt,
  required TrackStatus status,
  Value<double> distanceM,
  Value<int> durationS,
  Value<int> movingS,
  Value<int> stoppedS,
  Value<int> stops,
  Value<double> avgSpeedKmh,
  Value<double> avgMovingSpeedKmh,
  Value<int> pointsCount,
  Value<int> pauses,
  Value<int> pauseS,
  Value<int> unloads,
  Value<int> unloadS,
  Value<double> unloadDistanceM,
  Value<int?> formVersion,
  Value<String?> formVersionUuid,
  Value<String?> formDataJson,
  Value<String> segmentsJson,
  required SyncState syncState,
  Value<String?> syncError,
  Value<int> rowid,
});
typedef $$TracksTableUpdateCompanionBuilder = TracksCompanion Function({
  Value<String> uuid,
  Value<String> projectUuid,
  Value<String> userUuid,
  Value<DateTime> startedAt,
  Value<DateTime?> endedAt,
  Value<TrackStatus> status,
  Value<double> distanceM,
  Value<int> durationS,
  Value<int> movingS,
  Value<int> stoppedS,
  Value<int> stops,
  Value<double> avgSpeedKmh,
  Value<double> avgMovingSpeedKmh,
  Value<int> pointsCount,
  Value<int> pauses,
  Value<int> pauseS,
  Value<int> unloads,
  Value<int> unloadS,
  Value<double> unloadDistanceM,
  Value<int?> formVersion,
  Value<String?> formVersionUuid,
  Value<String?> formDataJson,
  Value<String> segmentsJson,
  Value<SyncState> syncState,
  Value<String?> syncError,
  Value<int> rowid,
});

class $$TracksTableFilterComposer
    extends Composer<_$AppDatabase, $TracksTable> {
  $$TracksTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get userUuid => $composableBuilder(
    column: $table.userUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get startedAt => $composableBuilder(
    column: $table.startedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get endedAt => $composableBuilder(
    column: $table.endedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnWithTypeConverterFilters<TrackStatus, TrackStatus, int> get status =>
      $composableBuilder(
        column: $table.status,
        builder: (column) => ColumnWithTypeConverterFilters(column),
      );

  ColumnFilters<double> get distanceM => $composableBuilder(
    column: $table.distanceM,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get durationS => $composableBuilder(
    column: $table.durationS,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get movingS => $composableBuilder(
    column: $table.movingS,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get stoppedS => $composableBuilder(
    column: $table.stoppedS,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get stops => $composableBuilder(
    column: $table.stops,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get avgSpeedKmh => $composableBuilder(
    column: $table.avgSpeedKmh,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get avgMovingSpeedKmh => $composableBuilder(
    column: $table.avgMovingSpeedKmh,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get pointsCount => $composableBuilder(
    column: $table.pointsCount,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get pauses => $composableBuilder(
    column: $table.pauses,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get pauseS => $composableBuilder(
    column: $table.pauseS,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get unloads => $composableBuilder(
    column: $table.unloads,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get unloadS => $composableBuilder(
    column: $table.unloadS,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get unloadDistanceM => $composableBuilder(
    column: $table.unloadDistanceM,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get formVersion => $composableBuilder(
    column: $table.formVersion,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get formVersionUuid => $composableBuilder(
    column: $table.formVersionUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get formDataJson => $composableBuilder(
    column: $table.formDataJson,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get segmentsJson => $composableBuilder(
    column: $table.segmentsJson,
    builder: (column) => ColumnFilters(column),
  );

  ColumnWithTypeConverterFilters<SyncState, SyncState, int> get syncState =>
      $composableBuilder(
        column: $table.syncState,
        builder: (column) => ColumnWithTypeConverterFilters(column),
      );

  ColumnFilters<String> get syncError => $composableBuilder(
    column: $table.syncError,
    builder: (column) => ColumnFilters(column),
  );
}

class $$TracksTableOrderingComposer
    extends Composer<_$AppDatabase, $TracksTable> {
  $$TracksTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get uuid => $composableBuilder(
    column: $table.uuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get userUuid => $composableBuilder(
    column: $table.userUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get startedAt => $composableBuilder(
    column: $table.startedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get endedAt => $composableBuilder(
    column: $table.endedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get distanceM => $composableBuilder(
    column: $table.distanceM,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get durationS => $composableBuilder(
    column: $table.durationS,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get movingS => $composableBuilder(
    column: $table.movingS,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get stoppedS => $composableBuilder(
    column: $table.stoppedS,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get stops => $composableBuilder(
    column: $table.stops,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get avgSpeedKmh => $composableBuilder(
    column: $table.avgSpeedKmh,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get avgMovingSpeedKmh => $composableBuilder(
    column: $table.avgMovingSpeedKmh,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get pointsCount => $composableBuilder(
    column: $table.pointsCount,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get pauses => $composableBuilder(
    column: $table.pauses,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get pauseS => $composableBuilder(
    column: $table.pauseS,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get unloads => $composableBuilder(
    column: $table.unloads,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get unloadS => $composableBuilder(
    column: $table.unloadS,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get unloadDistanceM => $composableBuilder(
    column: $table.unloadDistanceM,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get formVersion => $composableBuilder(
    column: $table.formVersion,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get formVersionUuid => $composableBuilder(
    column: $table.formVersionUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get formDataJson => $composableBuilder(
    column: $table.formDataJson,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get segmentsJson => $composableBuilder(
    column: $table.segmentsJson,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get syncState => $composableBuilder(
    column: $table.syncState,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get syncError => $composableBuilder(
    column: $table.syncError,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$TracksTableAnnotationComposer
    extends Composer<_$AppDatabase, $TracksTable> {
  $$TracksTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get uuid =>
      $composableBuilder(column: $table.uuid, builder: (column) => column);

  GeneratedColumn<String> get projectUuid => $composableBuilder(
    column: $table.projectUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get userUuid =>
      $composableBuilder(column: $table.userUuid, builder: (column) => column);

  GeneratedColumn<DateTime> get startedAt =>
      $composableBuilder(column: $table.startedAt, builder: (column) => column);

  GeneratedColumn<DateTime> get endedAt =>
      $composableBuilder(column: $table.endedAt, builder: (column) => column);

  GeneratedColumnWithTypeConverter<TrackStatus, int> get status =>
      $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<double> get distanceM =>
      $composableBuilder(column: $table.distanceM, builder: (column) => column);

  GeneratedColumn<int> get durationS =>
      $composableBuilder(column: $table.durationS, builder: (column) => column);

  GeneratedColumn<int> get movingS =>
      $composableBuilder(column: $table.movingS, builder: (column) => column);

  GeneratedColumn<int> get stoppedS =>
      $composableBuilder(column: $table.stoppedS, builder: (column) => column);

  GeneratedColumn<int> get stops =>
      $composableBuilder(column: $table.stops, builder: (column) => column);

  GeneratedColumn<double> get avgSpeedKmh => $composableBuilder(
    column: $table.avgSpeedKmh,
    builder: (column) => column,
  );

  GeneratedColumn<double> get avgMovingSpeedKmh => $composableBuilder(
    column: $table.avgMovingSpeedKmh,
    builder: (column) => column,
  );

  GeneratedColumn<int> get pointsCount => $composableBuilder(
    column: $table.pointsCount,
    builder: (column) => column,
  );

  GeneratedColumn<int> get pauses =>
      $composableBuilder(column: $table.pauses, builder: (column) => column);

  GeneratedColumn<int> get pauseS =>
      $composableBuilder(column: $table.pauseS, builder: (column) => column);

  GeneratedColumn<int> get unloads =>
      $composableBuilder(column: $table.unloads, builder: (column) => column);

  GeneratedColumn<int> get unloadS =>
      $composableBuilder(column: $table.unloadS, builder: (column) => column);

  GeneratedColumn<double> get unloadDistanceM => $composableBuilder(
    column: $table.unloadDistanceM,
    builder: (column) => column,
  );

  GeneratedColumn<int> get formVersion => $composableBuilder(
    column: $table.formVersion,
    builder: (column) => column,
  );

  GeneratedColumn<String> get formVersionUuid => $composableBuilder(
    column: $table.formVersionUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get formDataJson => $composableBuilder(
    column: $table.formDataJson,
    builder: (column) => column,
  );

  GeneratedColumn<String> get segmentsJson => $composableBuilder(
    column: $table.segmentsJson,
    builder: (column) => column,
  );

  GeneratedColumnWithTypeConverter<SyncState, int> get syncState =>
      $composableBuilder(column: $table.syncState, builder: (column) => column);

  GeneratedColumn<String> get syncError =>
      $composableBuilder(column: $table.syncError, builder: (column) => column);
}

class $$TracksTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $TracksTable,
          Track,
          $$TracksTableFilterComposer,
          $$TracksTableOrderingComposer,
          $$TracksTableAnnotationComposer,
          $$TracksTableCreateCompanionBuilder,
          $$TracksTableUpdateCompanionBuilder,
          (Track, BaseReferences<_$AppDatabase, $TracksTable, Track>),
          Track,
          PrefetchHooks Function()
        > {
  $$TracksTableTableManager(_$AppDatabase db, $TracksTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TracksTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$TracksTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TracksTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> uuid = const Value.absent(),
                Value<String> projectUuid = const Value.absent(),
                Value<String> userUuid = const Value.absent(),
                Value<DateTime> startedAt = const Value.absent(),
                Value<DateTime?> endedAt = const Value.absent(),
                Value<TrackStatus> status = const Value.absent(),
                Value<double> distanceM = const Value.absent(),
                Value<int> durationS = const Value.absent(),
                Value<int> movingS = const Value.absent(),
                Value<int> stoppedS = const Value.absent(),
                Value<int> stops = const Value.absent(),
                Value<double> avgSpeedKmh = const Value.absent(),
                Value<double> avgMovingSpeedKmh = const Value.absent(),
                Value<int> pointsCount = const Value.absent(),
                Value<int> pauses = const Value.absent(),
                Value<int> pauseS = const Value.absent(),
                Value<int> unloads = const Value.absent(),
                Value<int> unloadS = const Value.absent(),
                Value<double> unloadDistanceM = const Value.absent(),
                Value<int?> formVersion = const Value.absent(),
                Value<String?> formVersionUuid = const Value.absent(),
                Value<String?> formDataJson = const Value.absent(),
                Value<String> segmentsJson = const Value.absent(),
                Value<SyncState> syncState = const Value.absent(),
                Value<String?> syncError = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => TracksCompanion(
                uuid: uuid,
                projectUuid: projectUuid,
                userUuid: userUuid,
                startedAt: startedAt,
                endedAt: endedAt,
                status: status,
                distanceM: distanceM,
                durationS: durationS,
                movingS: movingS,
                stoppedS: stoppedS,
                stops: stops,
                avgSpeedKmh: avgSpeedKmh,
                avgMovingSpeedKmh: avgMovingSpeedKmh,
                pointsCount: pointsCount,
                pauses: pauses,
                pauseS: pauseS,
                unloads: unloads,
                unloadS: unloadS,
                unloadDistanceM: unloadDistanceM,
                formVersion: formVersion,
                formVersionUuid: formVersionUuid,
                formDataJson: formDataJson,
                segmentsJson: segmentsJson,
                syncState: syncState,
                syncError: syncError,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String uuid,
                required String projectUuid,
                required String userUuid,
                required DateTime startedAt,
                Value<DateTime?> endedAt = const Value.absent(),
                required TrackStatus status,
                Value<double> distanceM = const Value.absent(),
                Value<int> durationS = const Value.absent(),
                Value<int> movingS = const Value.absent(),
                Value<int> stoppedS = const Value.absent(),
                Value<int> stops = const Value.absent(),
                Value<double> avgSpeedKmh = const Value.absent(),
                Value<double> avgMovingSpeedKmh = const Value.absent(),
                Value<int> pointsCount = const Value.absent(),
                Value<int> pauses = const Value.absent(),
                Value<int> pauseS = const Value.absent(),
                Value<int> unloads = const Value.absent(),
                Value<int> unloadS = const Value.absent(),
                Value<double> unloadDistanceM = const Value.absent(),
                Value<int?> formVersion = const Value.absent(),
                Value<String?> formVersionUuid = const Value.absent(),
                Value<String?> formDataJson = const Value.absent(),
                Value<String> segmentsJson = const Value.absent(),
                required SyncState syncState,
                Value<String?> syncError = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => TracksCompanion.insert(
                uuid: uuid,
                projectUuid: projectUuid,
                userUuid: userUuid,
                startedAt: startedAt,
                endedAt: endedAt,
                status: status,
                distanceM: distanceM,
                durationS: durationS,
                movingS: movingS,
                stoppedS: stoppedS,
                stops: stops,
                avgSpeedKmh: avgSpeedKmh,
                avgMovingSpeedKmh: avgMovingSpeedKmh,
                pointsCount: pointsCount,
                pauses: pauses,
                pauseS: pauseS,
                unloads: unloads,
                unloadS: unloadS,
                unloadDistanceM: unloadDistanceM,
                formVersion: formVersion,
                formVersionUuid: formVersionUuid,
                formDataJson: formDataJson,
                segmentsJson: segmentsJson,
                syncState: syncState,
                syncError: syncError,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$TracksTable, Track>(table),
                  BaseReferences<_$AppDatabase, $TracksTable, Track>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$TracksTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $TracksTable,
      Track,
      $$TracksTableFilterComposer,
      $$TracksTableOrderingComposer,
      $$TracksTableAnnotationComposer,
      $$TracksTableCreateCompanionBuilder,
      $$TracksTableUpdateCompanionBuilder,
      (Track, BaseReferences<_$AppDatabase, $TracksTable, Track>),
      Track,
      PrefetchHooks Function()
    >;
typedef $$TrackPointsTableCreateCompanionBuilder =
    TrackPointsCompanion Function({
      Value<int> id,
      required String trackUuid,
      required DateTime recordedAt,
      required double latitude,
      required double longitude,
      Value<double?> accuracy,
      Value<double?> altitude,
      Value<double?> speed,
    });
typedef $$TrackPointsTableUpdateCompanionBuilder =
    TrackPointsCompanion Function({
      Value<int> id,
      Value<String> trackUuid,
      Value<DateTime> recordedAt,
      Value<double> latitude,
      Value<double> longitude,
      Value<double?> accuracy,
      Value<double?> altitude,
      Value<double?> speed,
    });

class $$TrackPointsTableFilterComposer
    extends Composer<_$AppDatabase, $TrackPointsTable> {
  $$TrackPointsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get trackUuid => $composableBuilder(
    column: $table.trackUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get recordedAt => $composableBuilder(
    column: $table.recordedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get latitude => $composableBuilder(
    column: $table.latitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get longitude => $composableBuilder(
    column: $table.longitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get accuracy => $composableBuilder(
    column: $table.accuracy,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get altitude => $composableBuilder(
    column: $table.altitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get speed => $composableBuilder(
    column: $table.speed,
    builder: (column) => ColumnFilters(column),
  );
}

class $$TrackPointsTableOrderingComposer
    extends Composer<_$AppDatabase, $TrackPointsTable> {
  $$TrackPointsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get trackUuid => $composableBuilder(
    column: $table.trackUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get recordedAt => $composableBuilder(
    column: $table.recordedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get latitude => $composableBuilder(
    column: $table.latitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get longitude => $composableBuilder(
    column: $table.longitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get accuracy => $composableBuilder(
    column: $table.accuracy,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get altitude => $composableBuilder(
    column: $table.altitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get speed => $composableBuilder(
    column: $table.speed,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$TrackPointsTableAnnotationComposer
    extends Composer<_$AppDatabase, $TrackPointsTable> {
  $$TrackPointsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get trackUuid =>
      $composableBuilder(column: $table.trackUuid, builder: (column) => column);

  GeneratedColumn<DateTime> get recordedAt => $composableBuilder(
    column: $table.recordedAt,
    builder: (column) => column,
  );

  GeneratedColumn<double> get latitude =>
      $composableBuilder(column: $table.latitude, builder: (column) => column);

  GeneratedColumn<double> get longitude =>
      $composableBuilder(column: $table.longitude, builder: (column) => column);

  GeneratedColumn<double> get accuracy =>
      $composableBuilder(column: $table.accuracy, builder: (column) => column);

  GeneratedColumn<double> get altitude =>
      $composableBuilder(column: $table.altitude, builder: (column) => column);

  GeneratedColumn<double> get speed =>
      $composableBuilder(column: $table.speed, builder: (column) => column);
}

class $$TrackPointsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $TrackPointsTable,
          TrackPoint,
          $$TrackPointsTableFilterComposer,
          $$TrackPointsTableOrderingComposer,
          $$TrackPointsTableAnnotationComposer,
          $$TrackPointsTableCreateCompanionBuilder,
          $$TrackPointsTableUpdateCompanionBuilder,
          (
            TrackPoint,
            BaseReferences<_$AppDatabase, $TrackPointsTable, TrackPoint>,
          ),
          TrackPoint,
          PrefetchHooks Function()
        > {
  $$TrackPointsTableTableManager(_$AppDatabase db, $TrackPointsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TrackPointsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$TrackPointsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TrackPointsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> trackUuid = const Value.absent(),
                Value<DateTime> recordedAt = const Value.absent(),
                Value<double> latitude = const Value.absent(),
                Value<double> longitude = const Value.absent(),
                Value<double?> accuracy = const Value.absent(),
                Value<double?> altitude = const Value.absent(),
                Value<double?> speed = const Value.absent(),
              }) => TrackPointsCompanion(
                id: id,
                trackUuid: trackUuid,
                recordedAt: recordedAt,
                latitude: latitude,
                longitude: longitude,
                accuracy: accuracy,
                altitude: altitude,
                speed: speed,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String trackUuid,
                required DateTime recordedAt,
                required double latitude,
                required double longitude,
                Value<double?> accuracy = const Value.absent(),
                Value<double?> altitude = const Value.absent(),
                Value<double?> speed = const Value.absent(),
              }) => TrackPointsCompanion.insert(
                id: id,
                trackUuid: trackUuid,
                recordedAt: recordedAt,
                latitude: latitude,
                longitude: longitude,
                accuracy: accuracy,
                altitude: altitude,
                speed: speed,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$TrackPointsTable, TrackPoint>(table),
                  BaseReferences<_$AppDatabase, $TrackPointsTable, TrackPoint>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$TrackPointsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $TrackPointsTable,
      TrackPoint,
      $$TrackPointsTableFilterComposer,
      $$TrackPointsTableOrderingComposer,
      $$TrackPointsTableAnnotationComposer,
      $$TrackPointsTableCreateCompanionBuilder,
      $$TrackPointsTableUpdateCompanionBuilder,
      (
        TrackPoint,
        BaseReferences<_$AppDatabase, $TrackPointsTable, TrackPoint>,
      ),
      TrackPoint,
      PrefetchHooks Function()
    >;
typedef $$TrackEventsTableCreateCompanionBuilder =
    TrackEventsCompanion Function({
      Value<int> id,
      required String trackUuid,
      required String type,
      required DateTime startedAt,
      Value<DateTime?> endedAt,
      Value<double?> latitude,
      Value<double?> longitude,
      Value<double?> endLatitude,
      Value<double?> endLongitude,
    });
typedef $$TrackEventsTableUpdateCompanionBuilder =
    TrackEventsCompanion Function({
      Value<int> id,
      Value<String> trackUuid,
      Value<String> type,
      Value<DateTime> startedAt,
      Value<DateTime?> endedAt,
      Value<double?> latitude,
      Value<double?> longitude,
      Value<double?> endLatitude,
      Value<double?> endLongitude,
    });

class $$TrackEventsTableFilterComposer
    extends Composer<_$AppDatabase, $TrackEventsTable> {
  $$TrackEventsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get trackUuid => $composableBuilder(
    column: $table.trackUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get type => $composableBuilder(
    column: $table.type,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get startedAt => $composableBuilder(
    column: $table.startedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get endedAt => $composableBuilder(
    column: $table.endedAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get latitude => $composableBuilder(
    column: $table.latitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get longitude => $composableBuilder(
    column: $table.longitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get endLatitude => $composableBuilder(
    column: $table.endLatitude,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<double> get endLongitude => $composableBuilder(
    column: $table.endLongitude,
    builder: (column) => ColumnFilters(column),
  );
}

class $$TrackEventsTableOrderingComposer
    extends Composer<_$AppDatabase, $TrackEventsTable> {
  $$TrackEventsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get trackUuid => $composableBuilder(
    column: $table.trackUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get type => $composableBuilder(
    column: $table.type,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get startedAt => $composableBuilder(
    column: $table.startedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get endedAt => $composableBuilder(
    column: $table.endedAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get latitude => $composableBuilder(
    column: $table.latitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get longitude => $composableBuilder(
    column: $table.longitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get endLatitude => $composableBuilder(
    column: $table.endLatitude,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<double> get endLongitude => $composableBuilder(
    column: $table.endLongitude,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$TrackEventsTableAnnotationComposer
    extends Composer<_$AppDatabase, $TrackEventsTable> {
  $$TrackEventsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get trackUuid =>
      $composableBuilder(column: $table.trackUuid, builder: (column) => column);

  GeneratedColumn<String> get type =>
      $composableBuilder(column: $table.type, builder: (column) => column);

  GeneratedColumn<DateTime> get startedAt =>
      $composableBuilder(column: $table.startedAt, builder: (column) => column);

  GeneratedColumn<DateTime> get endedAt =>
      $composableBuilder(column: $table.endedAt, builder: (column) => column);

  GeneratedColumn<double> get latitude =>
      $composableBuilder(column: $table.latitude, builder: (column) => column);

  GeneratedColumn<double> get longitude =>
      $composableBuilder(column: $table.longitude, builder: (column) => column);

  GeneratedColumn<double> get endLatitude => $composableBuilder(
    column: $table.endLatitude,
    builder: (column) => column,
  );

  GeneratedColumn<double> get endLongitude => $composableBuilder(
    column: $table.endLongitude,
    builder: (column) => column,
  );
}

class $$TrackEventsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $TrackEventsTable,
          TrackEvent,
          $$TrackEventsTableFilterComposer,
          $$TrackEventsTableOrderingComposer,
          $$TrackEventsTableAnnotationComposer,
          $$TrackEventsTableCreateCompanionBuilder,
          $$TrackEventsTableUpdateCompanionBuilder,
          (
            TrackEvent,
            BaseReferences<_$AppDatabase, $TrackEventsTable, TrackEvent>,
          ),
          TrackEvent,
          PrefetchHooks Function()
        > {
  $$TrackEventsTableTableManager(_$AppDatabase db, $TrackEventsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TrackEventsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$TrackEventsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TrackEventsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> trackUuid = const Value.absent(),
                Value<String> type = const Value.absent(),
                Value<DateTime> startedAt = const Value.absent(),
                Value<DateTime?> endedAt = const Value.absent(),
                Value<double?> latitude = const Value.absent(),
                Value<double?> longitude = const Value.absent(),
                Value<double?> endLatitude = const Value.absent(),
                Value<double?> endLongitude = const Value.absent(),
              }) => TrackEventsCompanion(
                id: id,
                trackUuid: trackUuid,
                type: type,
                startedAt: startedAt,
                endedAt: endedAt,
                latitude: latitude,
                longitude: longitude,
                endLatitude: endLatitude,
                endLongitude: endLongitude,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String trackUuid,
                required String type,
                required DateTime startedAt,
                Value<DateTime?> endedAt = const Value.absent(),
                Value<double?> latitude = const Value.absent(),
                Value<double?> longitude = const Value.absent(),
                Value<double?> endLatitude = const Value.absent(),
                Value<double?> endLongitude = const Value.absent(),
              }) => TrackEventsCompanion.insert(
                id: id,
                trackUuid: trackUuid,
                type: type,
                startedAt: startedAt,
                endedAt: endedAt,
                latitude: latitude,
                longitude: longitude,
                endLatitude: endLatitude,
                endLongitude: endLongitude,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$TrackEventsTable, TrackEvent>(table),
                  BaseReferences<_$AppDatabase, $TrackEventsTable, TrackEvent>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$TrackEventsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $TrackEventsTable,
      TrackEvent,
      $$TrackEventsTableFilterComposer,
      $$TrackEventsTableOrderingComposer,
      $$TrackEventsTableAnnotationComposer,
      $$TrackEventsTableCreateCompanionBuilder,
      $$TrackEventsTableUpdateCompanionBuilder,
      (
        TrackEvent,
        BaseReferences<_$AppDatabase, $TrackEventsTable, TrackEvent>,
      ),
      TrackEvent,
      PrefetchHooks Function()
    >;

class $AppDatabaseManager {
  final _$AppDatabase _db;
  $AppDatabaseManager(this._db);
  $$ProjectsTableTableManager get projects =>
      $$ProjectsTableTableManager(_db, _db.projects);
  $$FormVersionsTableTableManager get formVersions =>
      $$FormVersionsTableTableManager(_db, _db.formVersions);
  $$RecordsTableTableManager get records =>
      $$RecordsTableTableManager(_db, _db.records);
  $$PhotosTableTableManager get photos =>
      $$PhotosTableTableManager(_db, _db.photos);
  $$SyncCursorsTableTableManager get syncCursors =>
      $$SyncCursorsTableTableManager(_db, _db.syncCursors);
  $$KeyValuesTableTableManager get keyValues =>
      $$KeyValuesTableTableManager(_db, _db.keyValues);
  $$TracksTableTableManager get tracks =>
      $$TracksTableTableManager(_db, _db.tracks);
  $$TrackPointsTableTableManager get trackPoints =>
      $$TrackPointsTableTableManager(_db, _db.trackPoints);
  $$TrackEventsTableTableManager get trackEvents =>
      $$TrackEventsTableTableManager(_db, _db.trackEvents);
}
