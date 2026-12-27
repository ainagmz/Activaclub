# ActivaClub

Aplicació web per gestionar les activitats i les inscripcions d'un club esportiu de barri.
Projecte 2 de Programació d'Aplicacions en Tecnologia Web (104740), Grau en Comunicació Interactiva, UAB.

Grup: Aina Gómez Linares, Apolo Piqué Cuesta i Janna Picas.

## Arquitectura

SPA en JavaScript que crida una API REST en PHP. El codi del servidor està separat en capes:

| Capa | Carpeta | Què fa |
|---|---|---|
| Presentació | `public/` | HTML, CSS, Bootstrap 5 i mòduls JavaScript. Pinta les vistes al navegador (CSR) |
| API REST | `src/Api/` | Encaminador, sessió, autorització per rol i controladors |
| Negoci | `src/Negoci/` | Validació, sanejament i regles del club |
| Dades | `src/Dades/` | Un DAO per taula. És l'única capa que conté SQL |

Base de dades: `usuaris`, `installacions`, `activitats` i `inscripcions` (`database/schema.sql`).

## Provar-la en local (XAMPP)

Cal PHP 8.2 o superior i MySQL 8 o MariaDB 10.4 o superior.

1. Copieu la carpeta a `htdocs/activaclub`.
2. Creeu la base de dades `activaclub` a phpMyAdmin i importeu-hi `database/schema.sql` i després `database/dades_prova.sql`.
3. Copieu `config/config.example.php` com a `config/config.php` i ompliu-lo.
4. Obriu `http://localhost/activaclub/`.

Comptes de prova (les persones són fictícies):

| Rol | Correu | Contrasenya |
|---|---|---|
| Administració | admin@activaclub.test | AdminClub2026 |
| Persona sòcia | marta@activaclub.test | SociClub2026 |

## Pujar-la a GitHub

```bash
git init -b main
git add .
git status          # comproveu que config/config.php NO hi surt
git commit -m "ActivaClub: aplicació web de gestió d'un club esportiu"
git remote add origin https://github.com/USUARI/activaclub.git
git push -u origin main
```

A cada `push`, GitHub Actions executa PHPStan i PHPUnit (pestanya *Actions* del repositori).

## Desplegar-la a InfinityFree

1. Creeu un compte d'allotjament i trieu PHP 8.2 o superior al tauler.
2. A *MySQL Databases*, creeu una base de dades. Apunteu el servidor, el nom, l'usuari i la contrasenya.
3. Obriu phpMyAdmin, **seleccioneu la base de dades** i importeu `schema.sql` i després `dades_prova.sql`.
4. Creeu `config/config.php` amb aquestes dades. `localhost` no funciona: poseu-hi el servidor `sqlXXX.infinityfree.com`.
5. Amb FileZilla, pugeu **el contingut** de la carpeta dins de `htdocs`: `.htaccess`, `config/`, `src/` i `public/`.
   Activeu «Mostra els fitxers ocults», perquè sense els `.htaccess` no funciona.
   No cal pujar `tests/`, `database/` ni `.github/`.
6. Activeu el certificat SSL gratuït i obriu el web per `https://`.

InfinityFree només accepta GET i POST. Per això el client envia PUT i DELETE com a POST amb la capçalera
`X-HTTP-Method-Override`, i `src/Api/Peticio.php` en restaura el verb.

Comprovacions després de pujar-la: `/api/activitats` ha de tornar JSON i `/config/config.php` ha de donar error 403 o 404.

## Proves

```bash
composer install
mysql -u root -e "CREATE DATABASE activaclub_test CHARACTER SET utf8mb4"
vendor/bin/phpunit           # variables opcionals: DB_HOST, DB_PORT, DB_USUARI, DB_CONTRASENYA
vendor/bin/phpstan analyse
```

Les proves esborren i tornen a crear `activaclub_test`. No toquen la base de dades de l'aplicació.

## API

| Verb i ruta | Rol |
|---|---|
| `GET / POST / DELETE  /api/sessio` | Tothom |
| `POST /api/usuaris` (registre) | Tothom |
| `GET /api/activitats` · `/api/activitats/{id}` · `/api/installacions` | Tothom |
| `POST / DELETE  /api/activitats/{id}/inscripcio` | Sòcia |
| `GET /api/inscripcions/meves` · `PUT /api/perfil` · `PUT /api/perfil/contrasenya` | Sòcia |
| `POST / PUT / DELETE  /api/activitats` · `/api/installacions` | Admin |
| `GET /api/activitats/{id}/inscripcions` · `DELETE /api/inscripcions/{id}` | Admin |
| `GET / PUT  /api/usuaris` | Admin |
