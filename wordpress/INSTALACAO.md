# Mecanitor: instalar no Plesk

Alojamento: Windows/IIS, PHP 8.4, MariaDB. Não precisa de SSH.

## Ficheiros

| Ficheiro | Destino |
|---|---|
| `mecanitor-core.zip` | wp-admin > Plugins (instalar primeiro) |
| `mecanitor-tema.zip` | wp-admin > Apresentação > Temas |
| `mecanitor-conteudos-1/2/3.zip` | `httpdocs/wp-content/uploads/` |

## 1. Ver o site antes de mudar o DNS

Em `C:\Windows\System32\drivers\etc\hosts`, como administrador:

```
94.126.169.202 mecanitor.com www.mecanitor.com
```

O browser avisa do certificado até o DNS mudar: é esperado.

## 2. WordPress

1. Plesk > mecanitor.com > **PHP**: `memory_limit` 256M, `upload_max_filesize` 16M, `post_max_size` 32M, `max_execution_time` 120. Extensões `gd`, `mysqli`, `mbstring`, `exif`.
2. Plesk > **Databases** > Add Database (MariaDB).
3. Instalar o WordPress em `httpdocs`, pelo WP Toolkit se existir, ou pelo zip de <https://pt.wordpress.org/download/>. Endereço: `https://mecanitor.com`. Não usar `admin` como utilizador.
4. Definições > Geral: idioma Português.

## 3. Plugin, tema e conteúdos

1. Instalar e activar `mecanitor-core.zip`, depois `mecanitor-tema.zip`.
2. Plesk > **Files** > `httpdocs/wp-content/uploads`: enviar os três zips de conteúdos e usar **Extract Files** em cada um. Ficam todos na mesma pasta `mecanitor-import`. Apagar os zips.
3. wp-admin > **Ferramentas > Importar Mecanitor** > Importar. São 443 imagens, uma de cada vez. Se parar, recarregar a página e repetir: continua de onde ficou.
4. Definições > **Ligações permanentes** > Guardar. Abrir `/pt/services/laser-welding/`.
5. Apagar a "Página de exemplo", os plugins de origem que não forem usados e a pasta `uploads/mecanitor-import`.

Se só a página inicial abrir e as restantes derem 404, o `web.config` não foi escrito. Criar `httpdocs/web.config` com:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<configuration>
  <system.webServer>
    <rewrite>
      <rules>
        <rule name="WordPress" patternSyntax="Wildcard">
          <match url="*" />
          <conditions>
            <add input="{REQUEST_FILENAME}" matchType="IsFile" negate="true" />
            <add input="{REQUEST_FILENAME}" matchType="IsDirectory" negate="true" />
          </conditions>
          <action type="Rewrite" url="index.php" />
        </rule>
      </rules>
    </rewrite>
  </system.webServer>
</configuration>
```

Se já existir um `web.config`, juntar só a regra.

## 4. E-mail do formulário

As mensagens ficam sempre em wp-admin > **Mensagens**, mesmo que o aviso por e-mail falhe.

O SPF do domínio só autoriza o Microsoft 365 (`-all`), por isso o e-mail enviado directamente pelo servidor pode ser recusado. Pedir ao informático credenciais SMTP e pôr no `wp-config.php`, antes de `/* That's all */`:

```php
define( 'MEC_SMTP_HOST', '…' );
define( 'MEC_SMTP_PORT', 587 );
define( 'MEC_SMTP_USER', '…' );
define( 'MEC_SMTP_PASS', '…' );
define( 'MEC_MAIL_FROM', 'site@mecanitor.com' );
```

Destinatário: **Textos do site > Formulário**. Testar com um PDF em anexo.

Confirmar também que os anexos estão fechados: `https://mecanitor.com/wp-content/uploads/mecanitor-privado/web.config` tem de dar erro 403 ou 404.

## 5. Passagem a produção

1. Backup do site antigo no cPanel (ficheiros e base de dados).
2. Mudar **só** os registos A de `mecanitor.com` e `www` para `94.126.169.202`. Não tocar em MX nem TXT. Se mudarem os nameservers, copiar primeiro a zona toda.
3. Plesk > **SSL/TLS Certificates** > Let's Encrypt, com `www` incluído. Pedir logo a seguir ao DNS.
4. Retirar a linha do ficheiro `hosts`.
5. Definições > Leitura: confirmar que os motores de busca **não** estão desencorajados. Enviar `https://mecanitor.com/wp-sitemap.xml` ao Google Search Console.
6. Activar backups agendados no Plesk e actualizações automáticas do WordPress.

## Editar o site

- **Serviços** e **Equipamentos**: textos PT/EN, imagem, galeria e ordem.
- **Textos do site**: página inicial, contactos, formulário, menu, rodapé e texto do Google.
- **Mensagens**: contactos recebidos e anexos.
- Campo EN vazio: aparece o texto português.
- Valores "Por confirmar": visíveis só no painel, escondidos no site.

Para o cliente, criar um utilizador com o papel **Editor**.
