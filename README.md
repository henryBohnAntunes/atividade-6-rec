# CRUD-e-Futebol

Aplicação CRUD de futebol em PHP com MySQL.

## Como rodar

1. Instale o XAMPP e inicie Apache e MySQL.
2. Importe o arquivo `db.sql` no phpMyAdmin para criar o banco e tabelas.
3. Ajuste a conexão em `config.php` se necessário.
4. Acesse pelo navegador:
   - `players.php`
   - `teams.php`
   - `matches.php`

## Observações

- Partidas entre o mesmo time não são permitidas.
- Número de camisa entre 1 e 99.
- Exclusão de time bloqueada se houver dependências.