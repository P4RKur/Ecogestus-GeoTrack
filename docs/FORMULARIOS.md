# Formulários por projeto

Decisão de 2026-09-29. Implementado no **M6** (painel: Projetos → projeto → separador *Formulário*).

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

| Tipo | No telemóvel | Configuração | Estado (✅ = no editor e na app) |
|---|---|---|---|
| ● Opção única | botões grandes (≤ 8 opções) ou lista | opções | ✅ (`single_select`) |
| ● Opção múltipla | botões selecionáveis | opções, mín./máx. de escolhas | ✅ (`multi_select`) |
| ● Texto | caixa de texto | curto / longo, máx. de caracteres | ✅ (`text`, `long_text`) |
| ● Número | teclado numérico | inteiro / decimal, mín./máx., **unidade** (L, kg, m³) | ✅ (`integer`, `decimal`) |
| ● Classificação | estrelas ou escala com etiquetas | 1–N (3 a 10), etiquetas opcionais (Mau … Bom) | ✅ (`rating`) |
| ● Data | calendário | — | ✅ (`date`) |
| Sim / Não | dois botões grandes | — | ✅ (`boolean`) |
| Hora | relógio | — | ✅ (`time`) |
| Percentagem / escala | barra deslizante 0–100 % | passo (ex: 25 %) | ✅ (`slider`), ex: nível de enchimento |
| Contador | botões − / + grandes | mín./máx. | ✅ (`counter`), para contar com luvas |
| Código de barras / QR | leitura pela câmara, ou escrever à mão | — | ⏳ (`barcode`) — servidor pronto; falta leitor na app |
| Fotografia específica | botão "Fotografar" dentro da pergunta | obrigatória ou não, máx. de fotos | ⏳ (`photo`) — falta captura dentro da pergunta na app |
| Telefone | teclado telefónico, validação | — | ✅ (`phone`) |
| Email | teclado de email, validação | — | ✅ (`email`) |
| Nota informativa | texto de instrução, sem resposta | texto | ✅ (`note`) |

Comum a todos os tipos: texto de ajuda, obrigatória, condição "mostrar se…" (ex: mostrar se "Tipo de local" = HORECA).

Sempre automáticos em qualquer projeto: **fotografias do registo, GPS, técnico, data/hora e projeto** (campos base, ponto 14).

## 3.1 Valores por omissão das perguntas obrigatórias

Num **registo novo**, cada pergunta **obrigatória** já vem preenchida; o técnico pode sempre alterar.
Perguntas opcionais começam vazias. Ao editar um registo existente nada é preenchido.

| Tipo | Valor por omissão |
|---|---|
| Contador | o mínimo (0 se não houver) |
| Percentagem / escala | o mínimo (0 se não houver) |
| Número inteiro / decimal | o mínimo, se definido; senão **N/A** |
| Sim / Não | **Não** |
| Opção única | a primeira opção (a primeira visível, se a primeira foi retirada) |
| Opção múltipla | só a primeira opção |
| Data / Hora | a data / a hora do momento |
| Texto, texto longo, telefone, email | **N/A** |
| Classificação | nenhum (o técnico escolhe) |
| Nota, fotografia, GPS | não se aplica |

**Valor por omissão escolhido pelo administrador.** Nas perguntas **obrigatórias** (exceto data e hora), o editor tem
a secção *Valor por omissão*: vazio = a regra da tabela acima; preenchido = esse valor (uma opção, Sim/Não, um número
dentro do mínimo/máximo, um texto ou N/A). Fica em `config.default` e segue no formulário publicado. Num formulário
já publicado muda-se como o resto: o responsável **desbloqueia**, altera e **publica nova versão** (os registos já
feitos não mudam). Se o valor deixar de ser válido (ex.: a opção foi ocultada), a app volta à regra automática.

**N/A** ("não se aplica") é uma resposta válida, escrita exatamente assim, só para números, textos, telefone e
email (`FieldType::NOT_APPLICABLE` no servidor, `kNotApplicable` na app). Nos campos numéricos da app há um botão
**N/A** para voltar a ele; nas exportações aparece como texto.

## 4. Regra técnica

Qualquer tipo novo tem de ser suportado **em simultâneo** no validador do servidor
(`backend/app/Services/Forms/FormDataValidator.php`) e no telemóvel
(`mobile/lib/core/forms/form_schema.dart` + `mobile/lib/features/forms/dynamic_form.dart`),
**antes** de o editor o oferecer. Uma app antiga que receba um tipo desconhecido mostra
"Atualize a aplicação" em vez de ignorar a pergunta.

## 5. Formulário do percurso (opcional)

Além do formulário do registo, um projeto pode ter um **formulário do percurso**: perguntas que a app faz ao
finalizar o percurso (ex.: matrícula da viatura, circuito, equipa); até estarem respondidas as obrigatórias,
o percurso continua a gravar. Sem perguntas, finaliza logo.

- Cria-se no assistente "Novo projeto" (sem formulário, modelo "Circuito de recolha" ou cópia de outro projeto) ou
  depois, no separador **Formulário do percurso** do projeto. Mesmo editor e mesmos tipos de pergunta.
- **Mesmas regras de bloqueio** (§1–2): em rascunho edita-se livremente; ao ativar o projeto é publicado (v1) se
  tiver perguntas; depois disso só o responsável desbloqueia e publica nova versão, com motivo.
- Num projeto **já ativo sem formulário do percurso**, o responsável pode criá-lo e publicá-lo ("Publicar
  formulário do percurso") sem desbloquear — não há respostas antigas a proteger.
- As versões e as chaves das perguntas numeram-se à parte das do registo (`project_form_fields.form` /
  `project_form_versions.form` = `record` | `track`).

## 6. Copiar o formulário de outro projeto

No separador **Formulário** (ou **Formulário do percurso**) de um projeto, "Copiar de outro projeto" substitui
todas as perguntas desse formulário pelas do mesmo formulário de outro projeto (pela mesma ordem, com opções,
configuração, valores por omissão e condições).

- Só aparece quando o formulário pode ser editado: em rascunho, ou desbloqueado pelo responsável (§2).
- Rascunho: fica uma cópia exata. Depois de ativo, as regras de §2 mantêm-se: perguntas já publicadas não se
  apagam — com a mesma chave e tipo são atualizadas (opções antigas que desapareçam ficam ocultas), as restantes
  ficam desativadas; uma pergunta copiada cuja chave já foi publicada com outro tipo recebe uma chave nova.
- Como qualquer alteração, só chega à app depois de "Publicar nova versão". Fica na auditoria (`form.replaced`).

