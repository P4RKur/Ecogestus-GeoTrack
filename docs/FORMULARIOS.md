# Formulários por projeto

Decisão de 2026-09-29. Implementação prevista no **M6**, junto com o painel administrativo.

## 1. Quando se define

O formulário é o **passo 2 do assistente "Novo projeto"**:

```text
1. Dados do projeto  →  2. Formulário  →  3. Equipa  →  4. Ativar
```

Ponto de partida: um **modelo** (ex: "Levantamento de Contentores", "Visita HORECA"), uma **cópia** de outro projeto, ou **em branco**.

## 2. Bloqueio: com exceção controlada

| Estado do projeto | Quem altera o formulário | Como |
|---|---|---|
| Rascunho | qualquer administrador | edição livre, sem versões |
| Ativo / em pausa | **só o administrador que criou o projeto** (`projects.created_by`) | "Desbloquear" → alterar → "Publicar nova versão", com **motivo obrigatório** |
| Concluído / arquivado | ninguém | — |

- **Transferência de posse:** qualquer administrador pode transferir a posse do projeto para outro administrador (ex: saída da empresa). Fica registado em `audit_logs` (`project.owner_transferred`).
- Ao **ativar**, o formulário é publicado como **v1** e fica bloqueado.
- Cada exceção publica uma nova versão (v2, v3…). Fica registada em `audit_logs` (`form.version_published`, com o motivo e as diferenças).
- Os telemóveis recebem a nova versão na próxima sincronização. Registos a meio, feitos offline com a versão anterior, continuam a ser aceites.
- **Registos já feitos mantêm sempre a versão com que foram preenchidos.** A exportação junta as colunas de todas as versões.

### Alterações permitidas depois de ativar

Para não partir dados já recolhidos:

| Permitido | Não permitido (criar um campo novo em vez disso) |
|---|---|
| acrescentar perguntas e secções | mudar o **tipo** de uma pergunta que já tem respostas |
| mudar o texto da pergunta e da ajuda | mudar a **chave interna** (`field_key`) |
| acrescentar opções a uma lista | apagar opções já usadas (podem ser **ocultadas**) |
| tornar obrigatória / opcional | apagar perguntas com respostas (podem ser **desativadas**) |
| alterar condições de visibilidade | |

## 3. Tipos de pergunta

Os tipos de pergunta pedidos pelo utilizador estão marcados com ●. Os restantes são propostas.

| Tipo | No telemóvel | Configuração | Estado |
|---|---|---|---|
| ● Opção única | botões grandes (≤ 8 opções) ou lista | opções | existe (`single_select`) |
| ● Opção múltipla | botões selecionáveis | opções, mín./máx. de escolhas | existe (`multi_select`) |
| ● Texto | caixa de texto | curto / longo, máx. de caracteres | existe (`text`, `long_text`) |
| ● Número | teclado numérico | inteiro / decimal, mín./máx., **unidade** (L, kg, m³) | existe (`integer`, `decimal`); falta unidade e limites |
| ● Classificação | estrelas ou escala com etiquetas | 1–N (3 a 10), etiquetas opcionais (Mau … Bom) | **novo** (`rating`) |
| ● Data | calendário | — | existe (`date`) |
| Sim / Não | dois botões grandes | — | existe (`boolean`) |
| Hora | relógio | — | existe (`time`) |
| Percentagem / escala | barra deslizante 0–100 % | passo (ex: 25 %) | **novo** (`slider`), ex: nível de enchimento |
| Contador | botões − / + grandes | mín./máx. | **novo** (`counter`), para contar com luvas |
| Código de barras / QR | leitura pela câmara, ou escrever à mão | — | **novo** (`barcode`), ex: etiqueta do contentor |
| Fotografia específica | botão "Fotografar" dentro da pergunta | obrigatória ou não, máx. de fotos | **novo na UI** (`photo`; o tipo já existe no servidor) |
| Telefone | teclado telefónico, validação | — | **novo** (`phone`) |
| Email | teclado de email, validação | — | **novo** (`email`) |
| Nota informativa | texto de instrução, sem resposta | texto | **novo** (`note`) |

Comum a todos os tipos: texto de ajuda, obrigatória, condição "mostrar se…" (ex: mostrar se "Tipo de local" = HORECA).

Sempre automáticos em qualquer projeto: **fotografias do registo, GPS, técnico, data/hora e projeto** (campos base, ponto 14).

## 4. Regra técnica

Qualquer tipo novo tem de ser suportado **em simultâneo** no validador do servidor
(`backend/app/Services/Forms/FormDataValidator.php`) e no telemóvel
(`mobile/lib/core/forms/form_schema.dart` + `mobile/lib/features/forms/dynamic_form.dart`),
**antes** de o editor o oferecer. Uma app antiga que receba um tipo desconhecido mostra
"Atualize a aplicação" em vez de ignorar a pergunta.
