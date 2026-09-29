import '../db/app_database.dart';

/// Papel do utilizador num projeto (vem do servidor em `my_role`).
/// Espelho das regras do servidor (backend/app/Services/Sync/PushService.php).
extension ProjectPermissions on Project {
  bool get isManager => myRole == 'manager';

  bool get isViewer => myRole == 'viewer';

  /// Pode criar registos novos neste projeto agora?
  bool get canCollect => openForCollection && !isViewer;

  /// Pode alterar este registo? O autor, ou um gestor do projeto (registos da equipa).
  bool canEdit(Record r) => r.isMine || isManager;
}
