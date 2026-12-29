# Ideia Desk

Help desk, chamados e atividades. Uma solução Ideia no Bolso LTDA.

Nome anterior: VerdeDesk. Os nomes internos do banco e do container (`verdedesk`) continuam, para não recriar os dados.

**Situação:** Fase 1 pronta e Fase 2 parcial: abertura de chamados com fotos e urgência, atendimento, conversa, notas internas e linha do tempo, inventário de equipamentos por loja (com AnyDesk e TeamViewer) e gráficos no início. Faltam SLA, categorias, registro de tempo; e as fases de tarefas, PWA, e-mail e importação do Asana. Plano em [docs/PLANEJAMENTO.md](docs/PLANEJAMENTO.md).

## Requisitos

PHP 8.3+ (pdo_mysql, mbstring, openssl, fileinfo, gd, intl), Composer 2, Node 20+ e Docker.

## Primeira instalação

```bash
composer install
npm install
cp .env.example .env      # preencha DB_PASSWORD, DB_ROOT_PASSWORD e SEED_ADMIN_*
php artisan key:generate
docker compose up -d      # MySQL só neste computador, porta 3307
php artisan migrate --seed
npm run build
```

`SEED_ADMIN_*` cria o primeiro administrador master. O seeder nunca troca a senha de quem já existe; depois de criado, você pode apagar `SEED_ADMIN_PASSWORD` do `.env`.

## Usar no dia a dia

```bash
docker compose up -d
php artisan serve          # http://localhost:8000
```

Depois de mudar estilos ou scripts: `npm run build`.

## Testes

```bash
php artisan test
```

Usam o banco `verdedesk_test`, apagado a cada execução. Cobrem login, bloqueio, recuperação de senha, auditoria e isolamento entre empresas.

## Variáveis de ambiente principais

| Variável | Uso |
|---|---|
| `APP_URL` | endereço usado nos links dos e-mails |
| `APP_DISPLAY_TIMEZONE` | fuso mostrado nas telas (padrão `America/Sao_Paulo`) |
| `DB_*` | conexão MySQL |
| `SESSION_LIFETIME` | minutos até a sessão expirar |
| `MAIL_*` | envio. No local está em `log`: o link de redefinição de senha aparece em `storage/logs/laravel.log` |

## Backup e restauração

Guarde o banco, a pasta `storage/app/private` (anexos e logotipos) e o `.env` (sem a `APP_KEY` os dados criptografados se perdem).

```bash
docker exec verdedesk_mysql sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction verdedesk' > backup.sql
docker exec -i verdedesk_mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" verdedesk' < backup.sql
```

A restauração substitui os dados atuais.

## Publicação em VPS (planejada, não executada)

1. `.env` próprio: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com https, `SESSION_SECURE_COOKIE=true`, SMTP real e senhas novas.
2. `composer install --no-dev -o`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan db:seed --force`, `php artisan optimize`.
3. Servidor web apontando só para `public/`, HTTPS, worker de fila e `schedule:run` a cada minuto.
4. Troque a senha do administrador e ative a verificação em duas etapas (ainda a construir) antes de abrir para clientes.
5. Faça backup antes de cada atualização.
