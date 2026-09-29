import 'package:flutter/widgets.dart';

/// Espaço no fim de listas em ecrãs sem barra inferior: a barra de navegação do Android
/// (Início / Voltar) desenha-se por cima do conteúdo (modo edge-to-edge), por isso
/// somamos a sua altura para o último elemento ficar visível ao fim do scroll.
double bottomScrollInset(BuildContext context, [double extra = 32]) =>
    MediaQuery.viewPaddingOf(context).bottom + extra;
