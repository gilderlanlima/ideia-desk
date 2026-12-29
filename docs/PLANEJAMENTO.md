# Ideia Desk: análise técnica e planejamento

Uma solução Ideia no Bolso LTDA. Documento de 28/12/2026. A especificação completa está em [ESPECIFICACAO.md](ESPECIFICACAO.md).

## Análise do ambiente

A pasta estava vazia, então é projeto novo. Disponíveis: PHP 8.3, Composer 2.11, Node 24 e Docker. Adotado: **Laravel 13, MySQL 8.4 (em Docker, porta 3307), Blade com Bootstrap 5 compilado pelo Vite**. Sem framework de JavaScript e sem serviços externos para fontes ou ícones, o que também facilita o PWA.

## 1. Arquitetura

Aplicação única (monólito), renderizada no servidor:

| Camada | Responsabilidade |
|---|---|
| Rotas e middleware | autenticação, estado da conta, empresa em uso, cabeçalhos de segurança |
| Form Requests e Gates | validação e autorização, sempre no servidor |
| Controllers | orquestração curta |
| Services (a partir da Fase 2) | numeração, SLA, transições de status, e-mail, importação |
| Models | consultas com escopo por empresa |
| Fila (banco) e agendador | e-mail, notificações, prazos, importação |

**Interface:** modo claro e escuro em todas as telas. Segue o aparelho na primeira vez e lembra a escolha; toda tela nova precisa funcionar nos dois.

## 2. Módulos

Acesso · Empresas · Usuários e permissões · Auditoria · Chamados · SLA · Atividades e projetos · Dashboards · Relatórios · Notificações · E-mail · Importação Asana · PWA.

## 3. Modelagem

**Fase 1 (criada):** `users`, `companies`, `roles`, `permissions`, `permission_role`, `company_user` (o vínculo, com perfil e escopo), `company_user_permission`, `audit_logs`, além de sessões, cache e filas do Laravel.

**Fase 2:** `ticket_categories` (subcategoria é uma categoria com `parent_id`), `ticket_priorities`, `ticket_statuses`, `tickets`, `ticket_sequences`, `ticket_comments` (com `is_internal`), `ticket_activities`, `ticket_events` (linha do tempo, somente inclusão), `attachments`, `sla_policies`, `business_hours`, `holidays`, `sla_pauses`, `time_entries`.

**Fases 3 a 6:** `projects`, `tasks` (subtarefa é tarefa com `parent_id`), `task_checklists`, `notifications`, `notification_preferences`, `push_subscriptions`, `email_accounts`, `email_messages`, `email_processing_logs`, `imports`, `import_items`.

Regras de integridade:

- Toda tabela de dados de cliente tem `company_id`, com índice começando por ele.
- Filhas de `tickets` usam chave estrangeira composta `(company_id, ticket_id)`, para o banco recusar mistura entre empresas.
- Chamados e auditoria não são apagados.
- Datas gravadas em UTC e exibidas no fuso da empresa.
- Numeração `VD-AAAA-000001`: contador por ano travado na transação, com índice único. A sequência é global; um cliente consegue estimar o volume total pelos números. Se isso for um problema, a alternativa é uma sequência por empresa.

## 4. Autenticação e permissões

**Implementado:** sessão no servidor (criptografada, 2 horas), sem cadastro público, senha forte com hash bcrypt, bloqueio após 5 erros por minuto, recuperação por link com resposta que não revela quem existe, encerramento das outras sessões na troca de senha, CSRF, CSP e demais cabeçalhos, auditoria de entradas e alterações.

**Planejado:** verificação em duas etapas (TOTP) para master e suporte, antes de publicar.

| Perfil | Onde fica | Fase 1 |
|---|---|---|
| Administrador master | `users.is_master` | tudo |
| Suporte | vínculo por empresa | vê empresa e usuários dela |
| Gestor | vínculo por empresa | vê a empresa; não altera nada |
| Solicitante | vínculo por empresa, escopo "próprios" ou "da empresa" | sem telas de administração |

Permissões extras são concedidas por vínculo. Cadastro e edição de empresas e usuários são exclusivos do master.

## 5. Multiempresa

Banco único, isolamento por `company_id`.

- A empresa escolhida no seletor é conferida contra os vínculos **a cada requisição**.
- Listagens passam por `visibleTo()`; acesso direto a empresa alheia responde 404.
- Permissão de uma empresa não vale em outra.
- Anexos e logotipos ficam fora da pasta pública e passam por rota autorizada.
- Na Fase 2 entra um escopo global nos modelos de chamado, que sem contexto de usuário não devolve nada.

## 6. PWA

Manifest e Service Worker próprios. O cache guarda só a parte estática (estilos, scripts, ícones e uma tela "sem conexão"); páginas com dados não ficam no aparelho por padrão. Rascunhos em IndexedDB com um identificador gerado no celular, para o reenvio não duplicar o chamado. A tela diz claramente "salvo no aparelho" até o servidor confirmar. Fotos pela câmera com `capture`, reduzidas antes do envio. Push com chaves VAPID; no iPhone só funciona com o app instalado. Instalação e push exigem HTTPS fora do localhost.

## 7. E-mail

Um contrato único (`buscar mensagens`, `marcar processada`) com um adaptador por provedor: IMAP, Microsoft Graph, Gmail API e webhook. Envio por SMTP.

- Deduplicação por `Message-ID` (índice único).
- Resposta ligada ao chamado por `In-Reply-To` e `References`, e um código assinado como reserva.
- Remetente desconhecido vai para uma fila de análise; nunca é associado por suposição.
- Anti-loop: ignorar `Auto-Submitted`, `Precedence: bulk` e o próprio endereço; limitar respostas por remetente.
- Anexos com lista de tipos permitidos e tamanho máximo.

O `From` de um e-mail pode ser falsificado; vamos conferir SPF, DKIM e DMARC informados pelo provedor antes de abrir chamado automaticamente.

**Preciso saber:** onde está hospedado o e-mail de `ideianobolso.com`. Microsoft 365 e Google exigem OAuth, não apenas senha.

## 8. Importação do Asana

Etapas: enviar arquivo, validar, pré-visualizar, escolher o que fica aberto, confirmar, importar em fila e conferir.

- Tudo entra **concluído**, exceto o que você marcar.
- O identificador original é guardado e é único, o que impede importar duas vezes.
- A linha original fica armazenada para consulta.
- Importação em lotes transacionais, com retomada.

O CSV do Asana traz tarefas, datas, responsável, seção, projeto, notas e tarefa-mãe. Até onde sei, **comentários e anexos não vêm no CSV**; para trazê-los provavelmente será preciso a API do Asana, com um token seu. Confirmo isso com uma exportação real antes de prometer.

## 9. Cronograma por fases

O tempo é uma estimativa do meu trabalho, sem contar a sua validação entre as fases.

| Fase | Entrega | Estimativa | Depende de você |
|---|---|---|---|
| 1. Fundação | acesso, empresas, usuários, permissões, layout | feita | validar |
| 2. Help desk | **parcial:** chamados, comentários, fotos e linha do tempo feitos; faltam categorias, SLA e tempo gasto | 1 h restante | horário comercial e feriados |
| 3. Gestão | dashboards, relatórios, tarefas, Kanban, calendário | 1 a 2 h | |
| 4. PWA | instalação, fotos, push, rascunhos | 30 a 60 min | testar no seu celular |
| 5. E-mail | abertura e respostas por e-mail | 1 h | conta e credenciais |
| 6. Asana | importador | 45 min | exportação real |
| 7. Homologação | testes completos e documentação | 1 h | usar e apontar falhas |

## Decisões em aberto

1. Numeração global ou por empresa.
2. Provedor do e-mail de suporte.
3. Horário comercial padrão para o SLA.
4. Usar a identidade oficial da Ideia no Bolso (arquivo do logotipo).
