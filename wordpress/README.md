# Mecanitor em WordPress

Versão WordPress do site, para o alojamento Plesk da Mecanitor (Windows/IIS, PHP e MariaDB, sem Node.js nem PostgreSQL). O design, os endereços e os conteúdos são os do site em Payload.

O site em Payload continua na raiz do repositório, sem alterações.

| Pasta | O que é |
|---|---|
| `plugins/mecanitor-core` | Conteúdos, PT/EN, SEO, formulário e importador |
| `themes/mecanitor` | Tema |
| `tools/build.mjs` | Gera os zips de instalação a partir desta pasta e de `src/seed` |
| `dist/` | Zips gerados (fora do git) |

```bash
pnpm install
pnpm exec tsx wordpress/tools/build.mjs
```

Precisa de Node 22.2 ou superior. A instalação no Plesk está em [INSTALACAO.md](INSTALACAO.md).
