# Ideia Desk

Sistema de chamados, suporte técnico e atividades para quem atende várias empresas ou lojas. Cada cliente vê apenas o que é dele.

Código aberto, sob a [licença MIT](LICENSE). Feito por [Ideia no Bolso](https://ideianobolso.com).

## O que ele faz

- **Chamados** com fotos, urgência, conversa em balões, notas internas e histórico.
- **Empresas e usuários** com quatro perfis: administrador, suporte, gestor e solicitante.
- **Prazos** em horário comercial, categorias e tempo gasto.
- **Equipamentos** por empresa, com AnyDesk e TeamViewer.
- **Atividades** do dia a dia, projetos, quadro de tarefas e calendário.
- **Relatórios** com exportação para Excel e PDF.
- **E-mail** (opcional): abrir e responder chamado, avisos e recuperação de senha.
- **Segurança**: verificação em duas etapas, Cloudflare Turnstile (opcional) e auditoria.
- **Celular**: instalável pelo navegador e aplicativo Android/iPhone na pasta [`mobile/`](mobile/).
- **Importação do Asana** por CSV.

---

# Instalação

Você só precisa do **Docker**. Ele baixa e configura o restante sozinho.

## Opção A: no seu computador (Windows)

1. Instale o [Docker Desktop](https://www.docker.com/products/docker-desktop/), abra e espere aparecer "Engine running".
2. Baixe o sistema: no GitHub, botão verde **Code → Download ZIP**, e extraia a pasta.
3. Abra a pasta, clique na barra de endereço, digite `powershell` e aperte Enter.
4. Rode:

   ```powershell
   powershell -ExecutionPolicy Bypass -File instalar.ps1
   ```

5. Responda às perguntas: nome da empresa, porta (Enter aceita 8080), seu nome, e-mail e senha.
6. Abra <http://localhost:8080>.

## Opção B: em um servidor na internet (Linux)

Serve qualquer VPS com Ubuntu 22.04 ou mais novo e pelo menos 2 GB de memória.

**1. Aponte o domínio.** No painel do seu domínio, crie um registro do tipo `A` (por exemplo `suporte.suaempresa.com.br`) com o IP do servidor. Na Cloudflare, deixe como **DNS only** (nuvem cinza) na instalação.

**2. Entre no servidor e instale o Docker:**

```bash
ssh root@IP_DO_SERVIDOR
curl -fsSL https://get.docker.com | sh
apt-get install -y git
```

**3. Baixe e instale:**

```bash
git clone https://github.com/gilderlanlima/ideia-desk.git
cd ideia-desk
bash instalar.sh
```

**4. Responda às perguntas.** Informando o domínio, o certificado HTTPS é criado e renovado sozinho. As portas 80 e 443 precisam estar livres e liberadas no firewall.

**5. Acesse** `https://seu-dominio` e entre com o e-mail e a senha que você cadastrou.

> Já tem outro servidor web (Nginx, Apache, Nginx Proxy Manager) usando as portas 80 e 443? Deixe o domínio em branco, informe o endereço final com `https://` na pergunta seguinte, coloque `APP_BIND=127.0.0.1:8080` no arquivo `.env`, troque `SESSION_SECURE_COOKIE` para `true`, rode `bash instalar.sh` de novo e aponte o seu proxy para a porta 8080.

---

# Primeiros passos no sistema

1. **Empresas**: cadastre seus clientes (ou lojas).
2. **Usuários**: crie as pessoas e vincule cada uma a uma empresa, com o perfil certo.

   | Perfil | Pode |
   |---|---|
   | Solicitante | abrir e acompanhar chamados da empresa dele |
   | Suporte | atender, ver equipamentos, projetos e atividades |
   | Gestor | acompanhar indicadores, sem alterar chamados |
   | Administrador | tudo |

3. **Configurações**: horário de atendimento, prazos e categorias.
4. **Minha conta**: ligue a verificação em duas etapas.

## E-mail (opcional)

Em **Configurações → E-mail**, informe os dados do seu provedor: servidor de envio (SMTP) e de recebimento (IMAP), usuário e senha. Use **Enviar teste para mim**. No Gmail e no Microsoft 365 costuma ser preciso criar uma "senha de app".

## Cloudflare Turnstile (opcional)

Na Cloudflare, abra **Turnstile → Add widget**, informe o seu domínio e copie as chaves para **Configurações**. Se uma chave errada travar o login:

```bash
docker exec -u www-data ideiadesk-app php artisan turnstile:off
```

## Aplicativo no celular

Sem instalar nada: abra o endereço no celular e use **Adicionar à tela de início**.

Para gerar o aplicativo nativo, coloque o seu endereço em `mobile/app.json` (`expo.extra.apiUrl`) e siga o [mobile/README.md](mobile/README.md).

---

# Manutenção

Os comandos abaixo são rodados na pasta do sistema.

**Atualizar** (faça o backup antes):

```bash
git pull
bash instalar.sh          # no Windows: instalar.ps1
```

**Backup** do banco, dos anexos e da configuração:

```bash
docker exec ideiadesk-db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --no-tablespaces "$MYSQL_DATABASE"' > backup.sql
docker exec ideiadesk-app tar czf - -C /var/www/html/storage app > anexos.tgz
cp .env env.backup
```

Guarde os três fora do servidor. Sem a `APP_KEY` do `.env`, os dados criptografados se perdem.

**Restaurar** (substitui os dados atuais):

```bash
docker exec -i ideiadesk-db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < backup.sql
docker exec -i ideiadesk-app tar xzf - -C /var/www/html/storage < anexos.tgz
```

**Problemas comuns**

| Situação | O que fazer |
|---|---|
| Esqueci a senha do administrador | `docker exec -it -u www-data ideiadesk-app php artisan ideiadesk:admin` e informe o mesmo e-mail |
| Perdi o celular da verificação em duas etapas | `docker exec -u www-data ideiadesk-app php artisan 2fa:off seu@email.com` |
| A página não abre | `docker ps` para ver se os serviços estão ligados e `docker logs ideiadesk-app` |
| O HTTPS não funciona | confira o registro DNS, as portas 80/443 e `docker logs ideiadesk-https` |

---

# Para desenvolvedores

Laravel 13 (PHP 8.3), MySQL 8.4, Blade + Bootstrap 5 (Vite) e Expo/React Native no app.

```bash
composer install && npm install
cp .env.example .env       # preencha DB_PASSWORD, DB_ROOT_PASSWORD e SEED_ADMIN_*
php artisan key:generate
docker compose up -d       # MySQL local na porta 3307
php artisan migrate --seed && npm run build
php artisan serve
php artisan test
```

(Os nomes internos `verdedesk` do ambiente de desenvolvimento são o nome antigo do projeto.)

---

# Como contribuir

O Ideia Desk é aberto e toda ajuda é bem-vinda, mesmo de quem não programa.

**Sem programar**
- Instale, use no dia a dia e conte o que funcionou e o que atrapalhou.
- [Relate um erro](https://github.com/gilderlanlima/ideia-desk/issues/new): diga o que você fez, o que esperava e o que aconteceu. Uma captura de tela ajuda muito.
- [Sugira uma melhoria](https://github.com/gilderlanlima/ideia-desk/issues/new), explicando qual problema ela resolve.
- Melhore os textos das telas e este passo a passo.

**Programando**

1. Faça um *fork* do repositório e crie um ramo para a sua mudança: `git checkout -b minha-melhoria`.
2. Prepare o ambiente como em [Para desenvolvedores](#para-desenvolvedores).
3. Escreva o código no mesmo estilo do que já existe, com textos em português.
4. Acrescente um teste para o que mudou e rode `php artisan test`.
5. Abra um *pull request* contando o que mudou e por quê.

Para mudanças grandes, abra uma *issue* antes, para combinarmos o caminho.

**Ideias para começar**
- Notificações no celular com o aplicativo fechado.
- Anexos que não sejam fotos (PDF, por exemplo).
- Tela de atividades no aplicativo.
- Cadastro de categorias com subcategorias.
- Tradução para outros idiomas.

**Cuidados**
- Nunca coloque dados reais de clientes, senhas ou o arquivo `.env` em *issues* ou *pull requests*. Borre nomes nas capturas de tela.
- Encontrou uma falha de segurança? Não abra uma *issue* pública: escreva para contato@ideianobolso.com.

Ao contribuir, você concorda que a sua contribuição seja distribuída sob a [licença MIT](LICENSE).
