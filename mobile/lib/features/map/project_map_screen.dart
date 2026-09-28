import 'package:flutter/material.dart';

/// Mapa do projeto — implementado no M4 (flutter_map + clustering).
class ProjectMapScreen extends StatelessWidget {
  const ProjectMapScreen({super.key, required this.projectUuid});

  final String projectUuid;

  @override
  Widget build(BuildContext context) {
    return const Center(
      child: Padding(
        padding: EdgeInsets.all(32),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Icon(Icons.map_outlined, size: 64),
          SizedBox(height: 12),
          Text('O mapa dos registos chega na próxima etapa.', textAlign: TextAlign.center),
        ]),
      ),
    );
  }
}
