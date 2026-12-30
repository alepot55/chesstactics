## ChessTactics
**Descrizione:**

ChessTactics è una piattaforma web per gli amanti degli scacchi che offre diverse funzionalità:

* **Risoluzione di problemi di scacchi:** Affina le tue abilità con una vasta gamma di problemi di scacchi di diversa difficoltà.
* **Gioca a scacchi:** Sfida te stesso, l'IA Stockfish o un amico in partite di scacchi in diverse modalità (normale, dama, nebbia).
* **Condividi partite:** Condividi il codice della tua partita per farla giocare a un amico.
* **Classifica:** Competi con altri utenti e scala la classifica.
* **Profilo utente:** Crea un profilo personalizzato, modifica la foto del profilo, cambia le tue credenziali, elimina il tuo account e personalizza le pedine e il tema del sito.

**Tecnologie utilizzate:**

* HTML
* JavaScript
* PHP
* PostgreSQL


Visualizzazione limitata e off-line al [seguente link](https://chesstactics-91a0981af7ed.herokuapp.com/).

**Come si avvia:**

Servono PHP con l'estensione `pgsql` e PostgreSQL.

```sh
createdb dbChessTactics
psql dbChessTactics -f database_progetto.sql
DB_USER=postgres DB_PASSWORD=... php -S localhost:3000
```

Poi si apre http://localhost:3000. Le credenziali si leggono da `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASSWORD`.
