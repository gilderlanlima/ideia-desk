# PROJETO VERDEDESK
## Plataforma de Help Desk, Gestão de Chamados e Atividades
### Uma solução da Ideia no Bolso LTDA.

---

# 1. VISÃO GERAL DO PROJETO

Você atuará como um Engenheiro de Software Sênior, Arquiteto de Sistemas, Especialista em UX/UI, Segurança da Informação e Desenvolvimento de plataformas SaaS.

Sua missão é desenvolver uma plataforma própria de gerenciamento de chamados, suporte técnico e controle de atividades, inspirada nas melhores funcionalidades do Asana, Jira Service Management, Freshdesk e ferramentas profissionais de Help Desk.

O nome provisório do sistema será:

**VERDEDESK**

Assinatura institucional:

**VerdeDesk | Uma solução Ideia no Bolso**

A plataforma será utilizada inicialmente pela minha operação de prestação de serviços de TI e suporte técnico, mas deverá nascer com arquitetura preparada para atender múltiplas empresas, múltiplos usuários, diferentes níveis de acesso e crescimento futuro.

O objetivo é substituir gradualmente minha utilização do Asana, centralizando em um único ambiente:

- Abertura de chamados.
- Gestão de solicitações.
- Atendimento técnico.
- Gestão de tarefas e atividades.
- Controle de prazos.
- Registro de execução dos serviços.
- Histórico de atendimento.
- Gestão de clientes e empresas.
- Acompanhamento de produtividade.
- Indicadores gerenciais.
- Comunicação entre solicitantes e suporte.
- Importação de dados históricos do Asana.

Não desenvolva um sistema simplificado de tickets. Quero uma plataforma completa, organizada, profissional e preparada para uso diário.

---

# 2. METODOLOGIA DE DESENVOLVIMENTO

Antes de iniciar a implementação:

1. Analise o ambiente de desenvolvimento disponível.
2. Verifique se já existe algum projeto ou estrutura que possa ser aproveitada.
3. Caso seja um projeto novo, estabeleça uma arquitetura organizada e escalável.
4. Elabore o planejamento técnico dos módulos.
5. Defina a estrutura do banco de dados.
6. Defina os perfis de acesso e suas permissões.
7. Planeje a estratégia de autenticação.
8. Planeje a arquitetura PWA.
9. Planeje a integração futura com e-mail.
10. Planeje o mecanismo de importação do Asana.

Não comece criando telas isoladas sem uma arquitetura consistente.

### Tecnologias

Se o projeto estiver vazio, utilize preferencialmente:

- Backend: Laravel.
- Banco de dados: MySQL.
- Frontend: Bootstrap 5.
- JavaScript para interações.
- PWA com Service Worker e Web App Manifest.
- Arquitetura responsiva.
- APIs internas bem estruturadas.

Se houver uma estrutura tecnológica existente, avalie sua qualidade antes de propor substituições.

Não introduza tecnologias desnecessárias.

O sistema deve funcionar inicialmente em ambiente local (localhost).

A arquitetura deverá permitir futura publicação em VPS, com configuração de produção independente do ambiente local.

**Regra obrigatória:** não realizar commit, publicação, deploy ou qualquer alteração no VPS sem minha autorização expressa.

---

# 3. ARQUITETURA MULTIEMPRESA

Esse é um dos pilares mais importantes.

O sistema deverá trabalhar com múltiplas empresas e usuários vinculados a diferentes organizações.

Exemplo:

- Empresa A: Ótica A.
- Empresa B: Ótica B.
- Empresa C: Outro cliente.
- Empresa D: Outro contrato de suporte.

A Ideia no Bolso será a responsável pela operação e administração da plataforma.

Cada empresa deverá possuir:

- Cadastro próprio.
- Razão social.
- Nome fantasia.
- CNPJ.
- Endereço.
- Telefone.
- E-mail.
- Logotipo.
- Usuários vinculados.
- Configurações específicas.
- Categorias de chamados.
- Regras de atendimento.
- Histórico de chamados.

### Isolamento obrigatório

Um usuário da Empresa A jamais poderá visualizar chamados, anexos, comentários, atividades ou informações internas da Empresa B.

O isolamento deve acontecer na camada de backend, banco de dados e autorização, não apenas escondendo informações na interface.

Um usuário poderá estar vinculado a mais de uma empresa, caso receba autorização específica.

Nesse cenário, deverá existir um seletor de empresa no sistema.

A troca de empresa deverá atualizar todos os dados exibidos, respeitando as permissões correspondentes.

---

# 4. NÍVEIS DE ACESSO E PERFIS

Crie um sistema de permissões robusto baseado em papéis (RBAC).

Teremos inicialmente quatro perfis principais.

## 4.1. ADMINISTRADOR MASTER — IDEIA NO BOLSO

Perfil de administração completa.

Responsabilidades:

- Cadastrar empresas.
- Editar empresas.
- Cadastrar usuários.
- Vincular usuários às empresas.
- Criar categorias.
- Configurar prioridades.
- Configurar prazos.
- Gerenciar técnicos.
- Visualizar todos os chamados.
- Visualizar todos os dashboards.
- Consultar todos os históricos.
- Configurar integrações.
- Gerenciar e-mails.
- Importar dados do Asana.
- Gerenciar parâmetros globais.
- Consultar relatórios.
- Configurar regras de automação.

Esse perfil terá acesso administrativo completo.

## 4.2. SUPORTE / HELP DESK

Esse será meu perfil operacional.

Responsabilidades:

- Visualizar chamados de todas as empresas às quais estiver autorizado.
- Receber novos chamados.
- Assumir chamados.
- Alterar status.
- Definir prioridade.
- Registrar diagnósticos.
- Adicionar comentários.
- Registrar atividades realizadas.
- Anexar fotografias e documentos.
- Registrar tempo de atendimento.
- Definir previsão de conclusão.
- Resolver chamados.
- Encerrar chamados.
- Reabrir chamados quando necessário.
- Consultar histórico de atendimentos.

O suporte deverá possuir uma central operacional própria, com foco em produtividade.

## 4.3. GESTOR / SUPERVISOR

Esse perfil será exclusivamente gerencial.

O gestor não deverá atuar na resolução dos chamados por padrão.

Ele poderá:

- Visualizar o dashboard completo das empresas autorizadas.
- Acompanhar chamados abertos.
- Acompanhar chamados concluídos.
- Consultar chamados atrasados.
- Consultar produtividade dos técnicos.
- Visualizar tempo médio de resolução.
- Consultar volume de chamados por empresa.
- Consultar histórico de atendimento.
- Analisar cumprimento de prazos.
- Acompanhar indicadores.
- Exportar relatórios.

O gestor não poderá alterar o conteúdo dos chamados, registrar soluções ou executar atendimentos, salvo se receber uma permissão administrativa adicional.

## 4.4. SOLICITANTE / CLIENTE

Cada empresa terá seus próprios usuários solicitantes.

Esses usuários poderão:

- Abrir chamados.
- Informar título.
- Descrever o problema.
- Selecionar categoria.
- Informar prioridade, quando permitido.
- Anexar fotografias.
- Anexar documentos.
- Consultar seus chamados.
- Acompanhar o andamento.
- Visualizar previsões de conclusão.
- Adicionar informações complementares.
- Responder solicitações do suporte.
- Consultar chamados concluídos.
- Consultar histórico.
- Avaliar o atendimento.

O solicitante deverá visualizar somente os chamados que possui autorização para acompanhar.

Implemente dois escopos possíveis:

1. Chamados próprios: visualiza somente os chamados que abriu.
2. Chamados da empresa: visualiza os chamados de todos os usuários da empresa.

O administrador da empresa poderá receber a segunda permissão.

---

# 5. CENTRAL DE CHAMADOS

Desenvolva uma central completa de abertura e gerenciamento de chamados.

Cada chamado deverá receber automaticamente um identificador único.

Exemplo:

VD-2027-000001

A numeração não poderá apresentar duplicidade.

### Campos do chamado

- Número do chamado.
- Empresa.
- Solicitante.
- E-mail do solicitante.
- Título.
- Descrição detalhada.
- Categoria.
- Subcategoria.
- Prioridade.
- Status.
- Técnico responsável.
- Data de abertura.
- Hora de abertura.
- Prazo previsto.
- Data de início do atendimento.
- Data de conclusão.
- Hora de conclusão.
- Tempo total de resolução.
- Tempo efetivo de trabalho.
- Origem do chamado.
- Anexos.
- Comentários.
- Histórico de alterações.

### Categorias

Permita que o administrador cadastre categorias e subcategorias personalizadas.

Exemplos iniciais:

- Suporte técnico.
- Sistemas.
- ERP.
- PDV.
- Impressoras.
- Equipamentos.
- Rede e internet.
- E-mail.
- Cadastro.
- Financeiro.
- Solicitação de melhoria.
- Dúvidas.
- Manutenção.
- Outros.

Não deixe as categorias fixas no código.

### Prioridades

Crie:

- Baixa.
- Normal.
- Alta.
- Urgente.
- Crítica.

Cada prioridade deverá ter identificação visual própria.

### Status

Crie inicialmente:

- Novo.
- Aberto.
- Em triagem.
- Em atendimento.
- Aguardando solicitante.
- Aguardando terceiro.
- Em execução.
- Resolvido.
- Concluído.
- Cancelado.

Diferencie claramente chamado resolvido de chamado concluído.

Um chamado resolvido poderá aguardar confirmação do solicitante antes do encerramento definitivo.

O sistema deverá registrar todas as transições de status.

---

# 6. PRAZOS E SLA

Esse módulo é fundamental.

O sistema deverá permitir configurar prazos de atendimento e conclusão.

Cada chamado deverá apresentar:

- Data de abertura.
- Horário de abertura.
- Previsão de primeiro atendimento.
- Previsão de conclusão.
- Tempo decorrido.
- Tempo de atendimento.
- Tempo de espera.
- Data e hora de resolução.
- Data e hora de encerramento.

### Configuração de SLA

O administrador poderá configurar regras por:

- Empresa.
- Categoria.
- Prioridade.
- Tipo de chamado.

Exemplo:

| Prioridade | Primeiro atendimento | Resolução |
|---|---:|---:|
| Crítica | 15 minutos | 2 horas |
| Urgente | 30 minutos | 4 horas |
| Alta | 2 horas | 8 horas |
| Normal | 4 horas | 2 dias úteis |
| Baixa | 8 horas | 5 dias úteis |

Os valores acima são exemplos iniciais, totalmente configuráveis.

Considere também:

- Horário comercial.
- Dias úteis.
- Feriados.
- Fuso horário.
- Pausas por dependência do solicitante.
- Pausas por dependência de terceiros.

Não confunda tempo corrido com tempo efetivo de atendimento.

O sistema deverá apresentar claramente quando um chamado estiver próximo de vencer ou atrasado.

---

# 7. REGISTRO DE ATIVIDADES — ESTILO ASANA

Esse é um dos maiores diferenciais que quero no VerdeDesk.

Não quero que o sistema seja limitado à abertura e conclusão de tickets.

Preciso de um controle detalhado de todas as atividades realizadas.

Cada chamado deverá funcionar também como uma tarefa com histórico completo.

### Registro de atividades

O suporte deverá conseguir registrar:

- Atividade realizada.
- Descrição do procedimento.
- Diagnóstico.
- Problema identificado.
- Solução aplicada.
- Tempo gasto.
- Data e horário.
- Responsável.
- Fotografias.
- Documentos.
- Observações.

Exemplo:

**Chamado VD-2027-000125**

Histórico:

- 08:32 — Chamado aberto pelo solicitante.
- 08:35 — Chamado recebido pelo suporte.
- 08:48 — Iniciado diagnóstico.
- 09:05 — Solicitado acesso remoto.
- 09:20 — Acesso disponibilizado.
- 09:45 — Problema identificado.
- 10:10 — Procedimento executado.
- 10:25 — Solução aplicada.
- 10:30 — Chamado resolvido.
- 11:00 — Chamado encerrado.

Todos os eventos devem ser registrados automaticamente ou pelo usuário responsável.

### Linha do tempo

Crie uma timeline visual dentro de cada chamado.

A timeline deverá mostrar:

- Abertura.
- Alteração de status.
- Alteração de prioridade.
- Atribuição de responsável.
- Comentários.
- Anexos.
- Atividades técnicas.
- Mudanças de prazo.
- Resolução.
- Encerramento.

O histórico não poderá ser apagado ou alterado livremente.

Utilize registros de auditoria para preservar a rastreabilidade.

### Comentários e atividades internas

Diferencie:

1. Comentário público: visível ao solicitante.
2. Nota interna: visível apenas ao suporte e aos gestores autorizados.

Essa diferenciação é obrigatória.

---

# 8. GESTÃO DE TAREFAS E ATIVIDADES INDEPENDENTES

Além dos chamados, crie um módulo de atividades.

A intenção é aproximar a experiência do Asana.

Nem toda atividade precisa nascer de um chamado.

Permita cadastrar:

- Tarefa.
- Projeto.
- Atividade recorrente.
- Demanda interna.
- Melhoria.
- Pendência.
- Acompanhamento.

Cada tarefa deverá permitir:

- Título.
- Descrição.
- Empresa relacionada.
- Responsável.
- Prioridade.
- Status.
- Data de criação.
- Data de início.
- Prazo.
- Data de conclusão.
- Comentários.
- Anexos.
- Checklist.
- Subtarefas.
- Tempo investido.
- Histórico.

### Visualizações

Desenvolva:

- Lista.
- Kanban.
- Calendário.
- Minhas atividades.
- Atividades por empresa.
- Atividades atrasadas.
- Atividades concluídas.

Permita transformar uma atividade em chamado e um chamado em atividade, preservando os vínculos e históricos.

Não misture visualmente tarefas internas com chamados de clientes.

---

# 9. DASHBOARD DO SUPORTE

Crie um dashboard operacional.

Indicadores principais:

- Chamados novos.
- Chamados abertos.
- Chamados em atendimento.
- Chamados aguardando resposta.
- Chamados atrasados.
- Chamados concluídos hoje.
- Chamados concluídos no mês.
- Tempo médio de primeira resposta.
- Tempo médio de resolução.
- Chamados por prioridade.
- Chamados por empresa.
- Chamados por categoria.

Inclua filtros por:

- Período.
- Empresa.
- Técnico.
- Status.
- Categoria.
- Prioridade.

Crie uma área de atendimento rápido, permitindo identificar imediatamente quais chamados precisam de atenção.

---

# 10. DASHBOARD GERENCIAL

O gestor deverá possuir uma visão executiva.

Crie gráficos e indicadores para acompanhar:

- Volume de chamados por período.
- Evolução mensal.
- Chamados por empresa.
- Chamados por categoria.
- Chamados por prioridade.
- Cumprimento de SLA.
- Percentual de chamados atrasados.
- Tempo médio de conclusão.
- Produtividade do suporte.
- Quantidade de atividades realizadas.
- Tempo investido por empresa.
- Demandas recorrentes.
- Chamados reabertos.
- Satisfação dos solicitantes.

Permita comparar períodos.

Exemplo:

Dezembro de 2026 x Janeiro de 2027.

O gestor deverá conseguir identificar quais empresas demandam mais suporte, quais categorias concentram problemas e onde estão os gargalos operacionais.

Os indicadores devem ser calculados com base nos registros reais do sistema.

Não apresente dados fictícios no ambiente de produção.

---

# 11. PORTAL DO SOLICITANTE

Desenvolva uma interface simplificada para quem abre chamados.

A prioridade é facilidade de utilização.

O usuário deverá conseguir abrir um chamado em poucos passos.

### Tela inicial

Apresente:

- Botão destacado: Novo chamado.
- Meus chamados abertos.
- Chamados aguardando resposta.
- Chamados concluídos.
- Histórico recente.

### Formulário de abertura

Campos:

- Título.
- Categoria.
- Descrição.
- Prioridade, se permitida.
- Fotografias.
- Documentos.

Permita fotografar diretamente pelo celular e anexar a imagem ao chamado.

Implemente visualização dos arquivos antes do envio.

Permita adicionar múltiplas imagens.

O usuário deverá receber uma confirmação com o número do chamado após a abertura.

### Acompanhamento

Dentro de cada chamado, o solicitante deverá conseguir consultar:

- Número.
- Status.
- Responsável, quando aplicável.
- Data de abertura.
- Prazo previsto.
- Última atualização.
- Comentários públicos.
- Histórico permitido.
- Data de resolução.
- Data de encerramento.

Não exiba notas internas ou informações administrativas.

---

# 12. INTEGRAÇÃO COM E-MAIL — ABERTURA AUTOMÁTICA DE CHAMADOS

Esse módulo será uma das funcionalidades mais importantes.

Quero que os usuários possam abrir chamados diretamente por e-mail.

Endereço inicial pretendido:

**suporte@ideianobolso.com**

O endereço deverá ser configurável.

### Funcionamento esperado

1. O usuário envia um e-mail para suporte@ideianobolso.com.
2. O sistema recebe a mensagem.
3. Identifica o remetente.
4. Verifica se o endereço está vinculado a uma empresa cadastrada.
5. Extrai o assunto.
6. Utiliza o corpo da mensagem como descrição.
7. Processa anexos.
8. Cria automaticamente um chamado.
9. Gera o número de identificação.
10. Calcula a previsão de atendimento e conclusão.
11. Envia um e-mail de confirmação ao solicitante.

Exemplo de retorno:

Assunto: Chamado VD-2027-000125 recebido.

Corpo:

Seu chamado foi registrado com sucesso.

Número: VD-2027-000125

Empresa: Empresa A

Status: Novo

Previsão de atendimento: [data e horário]

Previsão de conclusão: [data e horário]

Acompanhe o andamento pelo portal VerdeDesk.

### Respostas por e-mail

Planeje também a possibilidade de o solicitante responder ao e-mail de confirmação.

Quando houver uma resposta vinculada a um chamado existente, o sistema deverá adicionar a mensagem como comentário público, em vez de criar outro chamado.

Utilize identificadores confiáveis de conversação, como Message-ID, In-Reply-To e References.

### Segurança do e-mail

- Validar remetentes.
- Evitar duplicidade de mensagens.
- Validar anexos.
- Limitar tamanho dos arquivos.
- Bloquear arquivos perigosos.
- Registrar falhas de processamento.
- Prevenir loops de e-mail.
- Tratar mensagens não reconhecidas.

Se o remetente não estiver cadastrado, não associe automaticamente o chamado a uma empresa por suposição.

Crie uma fila de mensagens pendentes de identificação para análise do administrador.

### Arquitetura de integração

Implemente uma arquitetura que permita trabalhar com provedores diferentes.

Avalie:

- IMAP.
- SMTP.
- Microsoft 365.
- Gmail / Google Workspace.
- Provedores de hospedagem.
- Webhooks de recebimento de e-mail.

O sistema deverá permitir configurar diferentes contas de recebimento, sem ficar preso a um único provedor.

Não implemente uma integração fictícia. Documente as credenciais e os requisitos necessários para ativação real.

---

# 13. PWA — APLICATIVO PARA CELULAR

Essa funcionalidade é obrigatória.

Quero que o VerdeDesk funcione como um aplicativo instalável no celular.

Desenvolva uma PWA completa.

Requisitos:

- Web App Manifest.
- Service Worker.
- Ícones próprios.
- Splash screen.
- Instalação na tela inicial.
- Layout responsivo.
- Navegação adaptada ao celular.
- Sessão segura.
- Upload de fotografias.
- Abertura de chamados rápida.
- Consulta de chamados.
- Registro de atividades.
- Interface otimizada para toque.

### Experiência mobile

Priorize:

- Botões grandes.
- Formulários simples.
- Navegação intuitiva.
- Menus acessíveis.
- Poucos cliques.
- Carregamento rápido.
- Boa experiência em telas pequenas.

A abertura de chamado deverá funcionar de maneira extremamente simples.

Quero conseguir entrar pelo celular, fazer login, clicar em Novo Chamado, escrever o problema, tirar uma fotografia e enviar.

### Funcionamento offline

Avalie recursos offline para rascunhos e consultas previamente armazenadas.

Não permita que uma ação seja apresentada como concluída no servidor quando estiver apenas armazenada localmente.

Quando a conexão retornar, sincronize os dados de maneira segura, evitando duplicidades.

---

# 14. NOTIFICAÇÕES E COMUNICAÇÃO

Crie uma estrutura de notificações.

Inicialmente:

- Novo chamado.
- Chamado atribuído.
- Alteração de status.
- Comentário recebido.
- Solicitação de informação.
- Chamado próximo do vencimento.
- Chamado atrasado.
- Chamado resolvido.
- Chamado concluído.

Permita configurar quais notificações cada perfil receberá.

Planeje suporte a:

- Notificações internas.
- E-mail.
- Push notifications da PWA.

Não envie notificações desnecessárias.

---

# 15. IDENTIDADE VISUAL E INTERFACE

O sistema deverá ter identidade própria.

Nome:

**VerdeDesk**

Assinatura:

**Uma solução Ideia no Bolso**

### Direção visual

A principal cor deverá ser verde.

Crie uma identidade moderna, tecnológica e profissional.

Referências de experiência:

- Linear.
- Asana.
- Freshdesk.
- Jira Service Management.
- Monday.com.

Não copie interfaces.

Utilize essas referências para construir uma experiência própria.

### Paleta sugerida

- Verde principal: #16A34A.
- Verde escuro: #166534.
- Verde suave: #DCFCE7.
- Fundo: #F8FAFC.
- Branco: #FFFFFF.
- Texto principal: #1E293B.
- Texto secundário: #64748B.
- Bordas: #E2E8F0.

As cores poderão ser refinadas para obter melhor contraste e harmonia.

### Layout

Desenvolva:

- Sidebar lateral.
- Cabeçalho superior.
- Dashboard com cards.
- Tabelas modernas.
- Filtros inteligentes.
- Busca global.
- Modais funcionais.
- Timeline.
- Kanban.
- Formulários organizados.
- Indicadores visuais de prioridade e status.

A sidebar deverá ser adaptável ao celular.

Utilize ícones consistentes e tipografia profissional.

Evite interfaces poluídas.

O layout deverá ser responsivo desde a primeira implementação.

### Identidade institucional

No rodapé e nas telas institucionais, inserir:

**VerdeDesk**
Uma solução Ideia no Bolso LTDA.

Não inserir logotipos fictícios. Deixe preparada a estrutura para utilização da identidade visual oficial da Ideia no Bolso.

---

# 16. SEGURANÇA E CONTROLE DE ACESSO

A segurança é requisito obrigatório.

Implemente:

- Senhas com hash seguro.
- Login protegido.
- Controle de sessão.
- Proteção contra CSRF.
- Proteção contra XSS.
- Proteção contra SQL Injection.
- Rate limiting.
- Controle de tentativas de login.
- Recuperação segura de senha.
- Verificação de permissões no backend.
- Isolamento multiempresa.
- Validação de arquivos.
- Proteção de rotas.
- Logs de autenticação.
- Auditoria de ações.
- Encerramento de sessões.
- Política de expiração de sessão.

Avalie autenticação em dois fatores para administradores e equipe de suporte.

Não exponha anexos privados por URLs públicas permanentes.

Os arquivos deverão respeitar as permissões do chamado.

Aplique princípios da LGPD, com controle de acesso, retenção, rastreabilidade e proteção de dados pessoais.

---

# 17. IMPORTAÇÃO DO ASANA — MIGRAÇÃO HISTÓRICA

Essa será uma segunda etapa importante do projeto.

Atualmente utilizo o Asana e quero migrar minhas atividades para o VerdeDesk.

Não quero perder o histórico de trabalho.

Desenvolva um módulo próprio de importação.

### Objetivo

Importar os dados históricos do Asana para o VerdeDesk, preservando o máximo possível das informações originais.

Avalie os formatos de exportação disponíveis no Asana, especialmente CSV e JSON, quando disponíveis.

### Informações que devem ser importadas

- Nome da tarefa.
- Descrição.
- Responsável.
- Projeto.
- Seção.
- Data de criação.
- Prazo.
- Data de conclusão.
- Status.
- Comentários.
- Subtarefas.
- Anexos, quando disponíveis.
- Identificadores originais.
- Histórico, quando disponível no formato de exportação.

Não prometa importar informações que o arquivo de origem não disponibiliza.

### REGRA FUNDAMENTAL DA MIGRAÇÃO

Todos os registros importados deverão ser considerados históricos e concluídos por padrão.

Exemplo:

Uma tarefa que estava concluída no Asana deverá entrar no VerdeDesk como concluída.

Uma tarefa que estava em andamento, pendente ou aberta no Asana também deverá entrar como concluída por padrão, pois estou migrando o histórico do sistema antigo.

**EXCEÇÃO: tarefas que eu selecionar expressamente para permanecerem abertas.**

### Processo de importação

Crie uma tela de importação com:

1. Upload do arquivo exportado do Asana.
2. Leitura e validação.
3. Pré-visualização dos registros.
4. Identificação de projetos.
5. Identificação de tarefas.
6. Identificação de subtarefas.
7. Identificação de datas.
8. Identificação de comentários.
9. Seleção das tarefas que permanecerão abertas.
10. Confirmação da importação.

Apresente um resumo antes de executar.

Exemplo:

- 450 tarefas identificadas.
- 380 tarefas importadas como concluídas.
- 70 tarefas selecionadas para permanecer abertas.
- 12 projetos identificados.
- 35 subtarefas identificadas.

Os números acima são ilustrativos.

### Preservação histórica

Crie uma identificação de origem:

Origem: Asana.

Mantenha, sempre que possível, o identificador original.

Registre a data da importação.

Permita consultar o conteúdo original.

Crie mecanismos para evitar importação duplicada.

A migração deverá ser transacional, com tratamento de falhas e possibilidade de retomada segura.

Não apague nem altere os dados originais do Asana.

---

# 18. PESQUISA E BUSCA GLOBAL

Implemente um mecanismo de pesquisa global.

Deverá ser possível pesquisar por:

- Número do chamado.
- Título.
- Descrição.
- Empresa.
- Solicitante.
- Responsável.
- Categoria.
- Palavra-chave.
- Data.
- Status.

Respeite rigorosamente as permissões do usuário durante as pesquisas.

O suporte autorizado poderá consultar chamados de diferentes empresas.

O solicitante não poderá pesquisar informações de outras empresas.

---

# 19. RELATÓRIOS E EXPORTAÇÕES

Crie relatórios para:

- Chamados por empresa.
- Chamados por período.
- Chamados por status.
- Chamados por prioridade.
- Chamados atrasados.
- Tempo de resolução.
- Produtividade.
- Atividades realizadas.
- Horas investidas.
- Histórico de atendimento.
- Demandas recorrentes.

Permita exportar relatórios em CSV, Excel e PDF, conforme o tipo de relatório.

Crie filtros por período e empresa.

Os relatórios deverão utilizar dados reais.

---

# 20. BANCO DE DADOS E MODELAGEM

Planeje uma estrutura relacional consistente.

Considere entidades como:

- users.
- companies.
- company_users.
- roles.
- permissions.
- tickets.
- ticket_categories.
- ticket_subcategories.
- ticket_priorities.
- ticket_statuses.
- ticket_assignments.
- ticket_comments.
- ticket_activities.
- ticket_attachments.
- ticket_history.
- sla_policies.
- tasks.
- projects.
- task_subtasks.
- task_comments.
- task_checklists.
- time_entries.
- email_accounts.
- email_messages.
- email_processing_logs.
- notifications.
- audit_logs.
- asana_imports.
- asana_import_items.

Essa lista é uma referência inicial, não uma obrigação de criar tabelas desnecessárias.

Defina relacionamentos, índices, chaves estrangeiras e políticas de integridade.

Garanta isolamento multiempresa.

Utilize migrations e seeders organizados.

---

# 21. REGRAS DE QUALIDADE E EXPERIÊNCIA

O sistema precisa ser rápido, estável e fácil de usar.

Não quero:

- Telas sem funcionalidade.
- Botões decorativos.
- Dados fictícios em produção.
- Formulários que não salvam.
- Filtros que não funcionam.
- Permissões somente visuais.
- Informações duplicadas.
- Páginas excessivamente carregadas.
- Recursos implementados pela metade.

Todos os módulos deverão ter validação, tratamento de erros e estados de carregamento.

Implemente paginação e consultas eficientes.

Crie mensagens claras de sucesso e erro.

Garanta acessibilidade básica e contraste adequado.

---

# 22. FASES DE DESENVOLVIMENTO

Organize o projeto em fases.

## FASE 1 — FUNDAÇÃO

- Arquitetura.
- Banco de dados.
- Login.
- Segurança.
- Cadastro de empresas.
- Cadastro de usuários.
- Perfis e permissões.
- Layout principal.

## FASE 2 — HELP DESK

- Abertura de chamados.
- Gestão de chamados.
- Categorias.
- Prioridades.
- Status.
- SLA.
- Atribuição.
- Comentários.
- Anexos.
- Timeline.
- Registro de atividades.

## FASE 3 — GESTÃO

- Dashboard operacional.
- Dashboard gerencial.
- Relatórios.
- Produtividade.
- Controle de tempo.
- Gestão de tarefas.
- Projetos.
- Kanban.
- Calendário.

## FASE 4 — PWA

- Instalação.
- Manifest.
- Service Worker.
- Responsividade.
- Upload de fotografias.
- Notificações.
- Experiência mobile.
- Rascunhos offline.

## FASE 5 — E-MAIL

- Configuração de contas.
- Recebimento automático.
- Criação de chamados.
- Processamento de anexos.
- Respostas vinculadas.
- Notificações.
- Tratamento de mensagens não reconhecidas.

## FASE 6 — MIGRAÇÃO ASANA

- Importador.
- Validação de arquivos.
- Mapeamento de dados.
- Pré-visualização.
- Seleção de tarefas abertas.
- Importação histórica.
- Verificação de integridade.

## FASE 7 — HOMOLOGAÇÃO

- Testes funcionais.
- Testes de permissões.
- Testes multiempresa.
- Testes de segurança.
- Testes mobile.
- Testes PWA.
- Testes de integração.
- Testes de desempenho.
- Validação de relatórios.
- Documentação.

---

# 23. TESTES OBRIGATÓRIOS

Crie cenários de testes para validar:

1. Empresa A não visualiza chamados da Empresa B.
2. Solicitante não visualiza notas internas.
3. Gestor não consegue executar alterações operacionais sem permissão.
4. Suporte consegue atender empresas autorizadas.
5. Chamado recebe numeração única.
6. SLA é calculado corretamente.
7. Alterações ficam registradas.
8. Anexos respeitam as permissões.
9. E-mail cria chamado corretamente.
10. Resposta de e-mail é vinculada ao chamado existente.
11. Importação do Asana não duplica registros.
12. Registros históricos entram concluídos por padrão.
13. Tarefas selecionadas permanecem abertas.
14. PWA funciona em dispositivos móveis.
15. Usuários não conseguem acessar informações por manipulação de URLs ou requisições.

Não considere o sistema pronto apenas porque as telas carregam.

---

# 24. DOCUMENTAÇÃO E PREPARAÇÃO PARA VPS

Prepare o projeto para implantação futura.

Crie documentação contendo:

- Arquitetura.
- Requisitos.
- Instalação local.
- Configuração do banco.
- Variáveis de ambiente.
- Configuração de e-mail.
- Configuração PWA.
- Comandos de execução.
- Rotinas de backup.
- Procedimento de restauração.
- Estratégia de deploy.
- Configuração de produção.

Crie um arquivo README.md completo.

Utilize arquivos de ambiente e nunca exponha credenciais no código.

A implantação em VPS deverá ser planejada, mas não executada sem autorização.

---

# 25. DIRETRIZ FINAL DE EXECUÇÃO

Quero que você trabalhe como responsável técnico pelo projeto.

Não simplifique a arquitetura para entregar algo rápido e incompleto.

Priorize segurança, organização, experiência do usuário, escalabilidade e confiabilidade.

Antes de desenvolver, apresente:

1. Arquitetura proposta.
2. Estrutura dos módulos.
3. Modelagem inicial do banco.
4. Estratégia de autenticação e permissões.
5. Estratégia multiempresa.
6. Estratégia de PWA.
7. Estratégia de integração com e-mail.
8. Estratégia de importação do Asana.
9. Cronograma de implementação por fases.

Depois, inicie o desenvolvimento no ambiente local.

**IMPORTANTE:**

- Não faça deploy.
- Não publique em VPS.
- Não faça commit sem autorização.
- Não apague arquivos existentes sem analisar sua finalidade.
- Não substitua tecnologias sem justificativa.
- Não considere funcionalidades simuladas como concluídas.
- Não utilize dados reais de clientes em testes sem autorização.

Ao concluir cada fase, apresente um relatório objetivo contendo:

- O que foi desenvolvido.
- O que foi testado.
- O que está funcionando.
- O que ainda está pendente.
- Eventuais riscos encontrados.

O resultado esperado é uma plataforma própria, profissional e funcional de Help Desk e Gestão de Atividades, capaz de substituir o Asana na minha operação e centralizar todo o histórico de atendimento da Ideia no Bolso.

**Comece pela análise técnica e pelo planejamento da Fase 1.**
