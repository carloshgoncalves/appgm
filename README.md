# GM - Gestao de Menus

Aplicacao PHP sem banco de dados para construir, versionar e publicar menus compartilhados entre projetos.

## Recursos

- login com sessao, CSRF, senha em hash e bloqueio apos tentativas repetidas;
- projetos com raiz fisica, raiz web e destino FTP ou FTPS;
- senha FTP criptografada nos arquivos locais com Sodium Secretbox;
- editor em quatro niveis: modulo, menu, grupo e submenu;
- IDs numericos estaveis, compativeis com tabelas de acesso existentes;
- reordenacao, mudanca de pai, duplicacao de subarvore e exclusao sem reutilizar IDs;
- diagnostico, visualizacao do JSON e historico das publicacoes;
- publicacao local com bloqueio e substituicao atomica quando permitida, alem de envio remoto em modo binario;
- `menu.bin` assinado com SHA-256.

## Acesso local

- URL: `http://localhost/appgm/`
- Usuario: `admin`
- Senha inicial: `GM@123456`

Altere a senha em **Meu perfil** no primeiro acesso.

## Arquivos locais

- `data/users.json`: usuario e hash da senha;
- `data/projects.json`: projetos e destinos, com senha FTP criptografada;
- `data/menus/{project-id}.json`: fonte editavel de cada menu;
- `data/history/{project-id}/`: versoes publicadas;
- `config/app.php`: chave local, fuso e raizes fisicas permitidas.

O Apache deve expor somente `public/`. O diretorio `data/` nao pode ser publicado.

## Contrato menu.bin

O arquivo usa JSON apesar da extensao `.bin`, para manter leitura simples e validacao segura:

```json
{
  "schema": "gm-menu/v1",
  "project": {
    "slug": "apprpg",
    "base_path": "/apprpg"
  },
  "version": 1,
  "generated_at": "2026-07-15T22:30:00-03:00",
  "checksum": "sha256:...",
  "items": [
    {
      "id": 21,
      "id_menu_pai": null,
      "nome": "Jogo",
      "rota": "",
      "icone": "fa-solid fa-dungeon",
      "ordem": 0,
      "status": "Ativo",
      "tipo": "Separador",
      "nivel": "module",
      "chave_permissao": "menu:21"
    }
  ]
}
```

Os IDs nunca sao recalculados. Assim, tabelas de perfil e acesso podem continuar referenciando `id_menu` no banco de cada projeto.

## Comandos

```bash
php bin/import-apprpg.php
php bin/publish-local.php apprpg
php bin/test-remote.php apprpg
php tests/run.php
```

O importador e uma ferramenta de migracao unica. Apos a importacao, o GM usa apenas os arquivos locais.

## Permissoes

O usuario do Apache (`www-data`) precisa escrever em `data/`. Para publicacao local, o `menu.bin` do projeto de destino tambem precisa permitir escrita para esse usuario. Nao e necessario conceder acesso de escrita ao restante do projeto.
