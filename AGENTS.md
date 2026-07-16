# AGENTS.md

## Escopo

O appgm e um gerenciador central de menus em PHP 8.3 sem banco de dados.

## Regras de arquitetura

- Exponha pelo Apache somente `public/`.
- Toda persistencia deve permanecer em JSON dentro de `data/`.
- Use `JsonStore` para gravacoes atomicas dos arquivos internos.
- Nunca grave senha FTP em texto puro; use `Secret`.
- Nao introduza MySQL, SQLite ou outro banco neste projeto.
- Preserve os IDs numericos dos menus. Eles sao referenciados por tabelas de acesso dos projetos consumidores.
- IDs excluidos nao podem ser reutilizados.
- O formato publicado deve continuar compativel com `gm-menu/v1` ou receber uma nova versao de schema.
- O `checksum` cobre exatamente o array `items` do arquivo publicado.
- Uma publicacao com falha nao pode incrementar a versao.
- Restrinja diretorios locais a `allowed_project_roots` de `config/app.php`.
- Mantenha CSRF em todas as operacoes POST e escape toda saida HTML.

## Integracao APPRPG

- O APPRPG le `menu.bin` por `cMenuArquivo.php`.
- Perfis, usuarios e acessos continuam no MySQL.
- O campo `id` do arquivo corresponde a `id_menu` das tabelas de acesso.
- Se `menu.bin` nao existir, `cMenu.php` preserva a leitura legada no MySQL.
- Quando `menu.bin` existe, alteracoes pelo cadastro antigo do APPRPG devem permanecer bloqueadas.

## Validacao

Execute:

```bash
php tests/run.php
php -l public/index.php
node --check public/assets/app.js
apache2ctl configtest
```
