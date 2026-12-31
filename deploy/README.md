# Studio en un sol servidor

Els serveis web, API i Reverb comparteixen una màquina. Caddy termina TLS i només exposa els ports 80 i 443. La web parla amb l’API a través del subdomini api. El canal WebSocket públic és /app/* i la publicació d’esdeveniments de Laravel a Reverb es manté a la xarxa interna. La web només rep la clau pública de Reverb. Cada participant ha d’entrar amb el seu compte i el codi de la sala.

El paquet està pensat per a una primera instal·lació petita amb un únic node, un volum SQLite i Docker Compose v2. Les imatges de prova del Mac són arm64. Per a un VPS amd64 cal generar les imatges per a amd64, preferiblement fora del VPS. No s’ha mesurat la capacitat màxima de jugadors.

## Abans d’obrir el servei

- Conserva els registres DNS actuals, els certificats gestionats, la versió de les imatges i una còpia verificada de la base anterior. Confirma la propietat del servidor de destinació. No apuntis el domini a una IP d’una subscripció caducada.
- Si hi havia comptes a l’API anterior, recupera primer la base, la configuració del correu i APP_KEY. Si la base és MySQL o PostgreSQL, adapta la connexió i el controlador PHP abans de fer la migració. No presentis una base buida com una restauració.
- Situa els dos repositoris com a directoris germans studio-back i studio-front. Es pot substituir STUDIO_WEB per la ruta del client. Revisa els canvis del codi i usa les versions provades de tots dos repositoris.
- A studio-back/deploy crea production.env amb permisos de lectura i escriptura només per al propietari a partir de production.env.example. L’APP_KEY d’una instal·lació nova és una clau Laravel de 32 bytes en base64 amb el prefix base64:. Les dues claus de Reverb són aleatòries i diferents. La secreta i el correu de Resend només van al servidor. Verifica el remitent i prova alta, verificació i inici de sessió amb un compte de prova propi abans d’obrir l’accés.

## Construcció i comprovació

Des de studio-back/deploy amb el fitxer d’entorn configurat i la mateixa etiqueta de versió als dos equips.

```sh
export RELEASE=vall-1
sh check.sh
docker compose --env-file production.env build api web
```

Per traslladar les imatges ja compilades a una màquina de la mateixa arquitectura, usa docker image save i docker image load amb studio-api i studio-web i les seves etiquetes. No cal publicar-les en un registre públic. Al servidor, prepara o restaura primer el volum de dades de Studio i comprova els permisos del propietari www-data. Les dades persisteixen al volum studio_records. Només inicialitza una base nova quan aquesta sigui la destinació prevista.

```sh
export RELEASE=vall-1
sh check.sh
docker compose --env-file production.env run --rm --no-deps migrate
docker compose --env-file production.env up -d --no-build api realtime web edge
docker compose --env-file production.env ps
```

Comprova la web i l’API abans del canvi de trànsit. En activar el domini, actualitza els registres A i els AAAA si escau de guillemvila.com, www i api. Verifica el certificat, la resposta 200 de /up a l’API, el 401 de /api/me sense sessió i la negociació WebSocket de /app amb l’origen www. Comprova l’RSS, el joc, dos comptes, el xat i una reconnexió. El compte de cada jugador conserva l’accés a la sala. El progrés del joc es desa al navegador. Si canvia el domini de la web canvia l’origen de l’emmagatzematge. Mantén www.guillemvila.com.

## Recuperació

Fes una còpia consistent de SQLite amb el mecanisme de backup de SQLite o aturant abans les escriptures. Desa una còpia xifrada fora del servidor i prova de restaurar-la. Mantén les claus fora de Git. Si falla el canvi, restaura els registres DNS, recupera la versió anterior de RELEASE i torna a aixecar els serveis sense recompilar. Si l’esquema no és compatible, atura les escriptures i recupera la còpia verificada abans de reobrir. No eliminis els volums en canviar de versió.

Documentació de [Reverb](https://laravel.com/php/docs/12.x/reverb), [Laravel](https://laravel.com/php/docs/12.x/deployment) i [Nuxt Content amb Docker](https://content.nuxt.com/docs/deploy/docker).
