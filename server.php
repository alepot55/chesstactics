<?php

// Le pagine e server.php stanno sullo stesso indirizzo: nessuna intestazione CORS, il cookie di sessione basta
$durata = 60 * 60 * 24 * 30;   //come i cookie della pagina
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_lifetime' => $durata, 'gc_maxlifetime' => $durata]);

$problemi = array_map('str_getcsv', file('data/problemi/puzzles.csv'));
shuffle($problemi);

// Credenziali del database: si leggono dall'ambiente (vedi README), mai scritte qui
function ambiente($nome, $predefinito) {
    $valore = getenv($nome);
    return $valore === false ? $predefinito : $valore;
}

$parametri = array(
    'host' => ambiente('DB_HOST', 'localhost'),
    'port' => ambiente('DB_PORT', '5432'),
    'dbname' => ambiente('DB_NAME', 'dbChessTactics'),
    'user' => ambiente('DB_USER', 'postgres'),
    'password' => ambiente('DB_PASSWORD', '')
);
$stringa = '';
foreach ($parametri as $chiave => $valore) {
    $stringa .= $chiave . "='" . addcslashes($valore, "'\\") . "' ";
}
$dbconn = pg_connect($stringa) or errore(500, 'Database non raggiungibile');

// Risponde con un errore e si ferma
function errore($codice, $messaggio) {
    http_response_code($codice);
    echo json_encode(array('messaggio' => $messaggio));
    exit;
}

// Esegue una query: i valori passano sempre a parte, mai dentro il testo SQL
function interroga($query, $valori = array()) {
    global $dbconn;
    $result = pg_query_params($dbconn, $query, $valori);
    if ($result === false) {
        error_log(pg_last_error($dbconn));
        errore(500, 'Errore del database');
    }
    return $result;
}

// L'utente che ha fatto l'accesso. Il nome mandato dalla pagina non fa fede
function utenteCorrente() {
    if (!isset($_SESSION['username'])) errore(401, 'Accesso richiesto');
    return $_SESSION['username'];
}

// La partita, solo per chi la gioca
function partitaDi($codice, $username) {
    $partita = pg_fetch_assoc(interroga('SELECT * FROM partite WHERE codice = $1', array($codice)));
    if (!$partita || ($partita['giocatore1'] !== $username && $partita['giocatore2'] !== $username)) {
        errore(403, 'Partita non tua');
    }
    return $partita;
}

//------------------------------------------------------------------------------funzioni per gestione degli utenti

// Funzione per verificare che la password abbia almeno 8 caratteri e contenga almeno un numero
function passwordValida($password) {
    return strlen($password) >= 8 && preg_match('/[0-9]/', $password);
}

// Funzione per calcolare la password dato un username
function password($username) {
    $result = interroga('SELECT pswd FROM utenti WHERE username = $1', array($username));
    $ret = pg_fetch_assoc($result);
    $password = $ret["pswd"] ?? null;
    if ($password === null) {
        return null;
    }

    return $password;
}

// Funzione per calcolare il punteggio dato un username
function punteggio($username) {
    $result = interroga('SELECT punteggio FROM utenti WHERE username = $1', array($username));
    $ret = pg_fetch_assoc($result);
    $punteggio = $ret["punteggio"] ?? null;
    if ($punteggio === null) {
        return null;
    }

    return $punteggio;
}

// Funzione per effettuare il login
function login($dati) {

    $username = $dati['username'];
    $password = $dati['password'];
    $dati = array();

    $passwordTrovata = password($username);

    if ($passwordTrovata === null) {
        $dati['messaggio'] = "Utente non registrato";
    } else if (password_verify($password, $passwordTrovata)) {
        session_regenerate_id(true);
        $_SESSION['username'] = $username;
        $dati['messaggio'] = "Login riuscito";
        $dati['punteggio'] = punteggio($username);
    } else {
        $dati['messaggio'] = "Password errata";
    }

    return $dati;
}

// funzione per registrare un nuovo utente
function registrazione($dati) {
    $username = $dati['username'];
    $password = $dati['password'];
    $punteggio = 0;
    $img = 'def';   //alla registrazione un utente ha l'immagine di default
    $dati = array();

    $passwordTrovata = password($username);

    if (!preg_match('/^\w{1,20}$/', $username)) {
        $dati['messaggio'] = "Lo username può avere solo lettere, numeri e _, al massimo 20";
    } else if (!passwordValida($password)) {
        $dati['messaggio'] = ("La password deve contenere almeno 8 caratteri e un numero");
    } else if ($passwordTrovata === null) {
        $result = interroga('INSERT INTO utenti VALUES ($1, $2, $3, $4)', array($username, password_hash($password, PASSWORD_DEFAULT), $punteggio, $img));

        session_regenerate_id(true);
        $_SESSION['username'] = $username;
        $dati['messaggio'] = "Registrazione riuscita";
        $dati['punteggio'] = 0;
    } else {
        $dati['messaggio'] = "Username già esistente";
    }

    return $dati;
}

// funzione per effettuare il logout
function logout($dati) {
    $dati = array();

    $_SESSION = array();
    session_destroy();
    $dati['messaggio'] = "Logout riuscito";

    return $dati;
}

// funzione per eliminare l'account
function elimina($dati) {
    $username = utenteCorrente();
    $password = $dati['password'];
    $dati = array();

    $passwordTrovata = password($username);

    if ($passwordTrovata !== null && password_verify($password, $passwordTrovata)) {
        $result = interroga('DELETE FROM utenti WHERE username = $1', array($username));

        $_SESSION = array();
        session_destroy();
        $dati['messaggio'] = "Account eliminato";
    } else {
        $dati['messaggio'] = "Password errata";
    }

    return $dati;
}

// funzione per modificare username e password
function modifica($dati) {
    $username = utenteCorrente();
    $nuovoUsername = $dati['nuovoUsername'];
    $nuovaPassword = $dati['nuovaPassword'];
    $dati = array();

    $passwordTrovata = password($nuovoUsername);

    // Modifica l'utente e la password
    if ($passwordTrovata !== null && $nuovoUsername !== $username) {
        $dati['messaggio'] = "Username già esistente";
    } else if (!preg_match('/^\w{1,20}$/', $nuovoUsername)) {
        $dati['messaggio'] = "Lo username può avere solo lettere, numeri e _, al massimo 20";
    } else if (!passwordValida($nuovaPassword)) {
        $dati['messaggio'] = "La password deve contenere almeno 8 caratteri e un numero";
    } else {
        // le partite seguono il nuovo nome da sole (on update cascade)
        $result = interroga('UPDATE utenti SET username = $1, pswd = $2 WHERE username = $3', array($nuovoUsername, password_hash($nuovaPassword, PASSWORD_DEFAULT), $username));
        $_SESSION['username'] = $nuovoUsername;

        $dati['messaggio'] = "Modifica effettuata";
    }

    return $dati;
}

// funzione per ritornare il path dell'immagine profilo dell'utente
function prendiImmagineProfilo($dati) {
    $username = $dati['username'];
    $dati = array();

    $result = interroga('SELECT * FROM utenti WHERE username = $1', array($username));
    $ret = pg_fetch_assoc($result);
    $immagine = $ret["img"] ?? null;

    if ($immagine !== null) {
        $dati['messaggio'] = "Immagine profilo trovata";
        $dati['ret'] = $immagine;                               //immagine da restituire    
    } else {
        $dati['messaggio'] = "Profilo non trovato";
    }

    return $dati;
}

// imposta immagine profilo utente
function setImmagineProfilo($dati) {
    $username = utenteCorrente();
    $immagine = $dati['immagine'];
    if (!preg_match('/^\w{1,20}$/', $immagine)) errore(400, 'Immagine non valida');
    $dati = array();

    $result = interroga('UPDATE utenti SET img = $1  WHERE username = $2', array($immagine, $username));

    $dati['messaggio'] = "Immagine profilo caricata";
    $dati['ret'] = $immagine;

    return $dati;
}

// Funzione per aggiungere punti all'utente
function aggiungiPunti($dati) {
    $username = utenteCorrente();
    $punti = intval($dati['punti']);
    $dati = array();

    $result = interroga('UPDATE utenti SET punteggio = punteggio + $2 WHERE username = $1', array($username, $punti));

    $result = interroga('SELECT punteggio FROM utenti WHERE username = $1', array($username));
    $ret = pg_fetch_assoc($result);
    $punteggio = $ret["punteggio"] ?? null;

    $dati['messaggio'] = "Punti aggiunti";
    $dati['punteggio'] = $punteggio;

    return $dati;
}

//------------------------------------------------------------------------------funzioni per gestione delle partite

function creaPartita($dati) {
    $username = utenteCorrente();
    $protezione = $dati['protezione'];
    $dati = array();

    $result = interroga('SELECT * FROM partite WHERE giocatore1 <> $2 AND giocatore2 IS NULL AND incorso = true AND protezione = $1 ORDER BY codice DESC LIMIT 1', array($protezione, $username));
    $ret = pg_fetch_assoc($result);
    $codice = $ret["codice"] ?? null;

    if ($codice !== null) {  //il risultato non è vuoto

        $result = interroga('UPDATE partite SET giocatore2 = $1 WHERE codice = $2', array($username, $codice));

        $dati['codice'] = $codice;
        $dati['colore'] = 'b';
        $dati['iniziata'] = true;
        $dati['avversario'] = $ret["giocatore1"] ?? null;
        return $dati;
    }

    $result = interroga('SELECT * FROM partite ORDER BY codice DESC');
    $ret = pg_fetch_assoc($result);
    $codice = $ret["codice"] ?? null;
    if ($codice === null) {
        $codice = 0;
    } else {
        $codice = $codice + 1;
    }

    $result = interroga('INSERT INTO partite VALUES ($1, $2, NULL, NULL, $3, true, NULL)', array($codice, $username, $protezione));

    $dati['codice'] = $codice;
    $dati['colore'] = 'w';
    $dati['iniziata'] = false;

    return $dati;
}

function aspettaGiocatori($dati) {
    $username = utenteCorrente();
    $codice = intval($dati['codice']);
    $dati = array();

    $ret = partitaDi($codice, $username);
    $incorso = $ret["incorso"] ?? null;
    $g2 = $ret["giocatore2"] ?? null;
    if ($incorso === 'f') {
        $dati['annullata'] = true;
    } else if ($g2 !== null) {
        $dati['iniziata'] = true;
    } else {
        $dati['iniziata'] = false;
    }
    $dati['avversario'] = $g2;
    $dati['incorso'] = $incorso;

    return $dati;
}

function faiMossa($dati) {
    $username = utenteCorrente();
    $codice = intval($dati['codice']);
    $mossa = $dati['mossa'];
    $dati = array();
    partitaDi($codice, $username);

    $result = interroga('UPDATE partite SET ultimaMossa = $1 WHERE codice = $2', array($mossa, $codice));

    $result = interroga('SELECT * FROM mosse ORDER BY numero_mossa DESC LIMIT 1');
    $ret = pg_fetch_assoc($result);
    $numero_mossa = $ret["numero_mossa"] ?? null;

    $numero_mossa = $numero_mossa + 1;

    $result = interroga('INSERT INTO mosse VALUES ($1, $2, $3)', array($codice, $mossa, $numero_mossa));

    return $dati;
}

function aspettaMossa($dati) {
    $codice = intval($dati['codice']);
    $username = utenteCorrente();
    $dati = array();

    $ret = partitaDi($codice, $username);
    $mossa = $ret["ultimamossa"] ?? null;

    $dati['mossa'] = $mossa;

    $incorso = $ret["incorso"] ?? null;
    $numero = ($username === $ret['giocatore1']) ? '1' : '2';
    if ($incorso === 'f' && $ret["vittoria"] === $numero) {
        $dati['annullata'] = true;
    } else {
        $dati['annullata'] = false;
    }

    return $dati;
}

function annullaPartita($dati) {
    $username = utenteCorrente();
    $codice = intval($dati['codice']);
    $ret = partitaDi($codice, $username);
    $g2 = $ret["giocatore2"] ?? null;
    if ($g2 === null) {
        $dati = array();
        $result = interroga('DELETE FROM partite WHERE codice = $1', array($codice));
        return $dati;
    } else {
        $dati['vittoria'] = 2;
        return finePartita($dati);
    }
}

function finePartita($dati) {
    $codice = intval($dati['codice']);
    $vittoria = intval($dati['vittoria']);
    $username = utenteCorrente();
    $dati = array();

    // Verifica se username è giocatore1 o giocatore2
    $ret = partitaDi($codice, $username);
    $g2 = $ret["giocatore2"] ?? null;
    if ($g2 === $username) {
        $vittoria = ($vittoria === 1) ? 2 : ($vittoria === 2 ? 1 : 0);
    }

    // incorso = false e vittoria = vittoria
    $result = interroga('UPDATE partite SET incorso = false, vittoria = $1 WHERE codice = $2', array($vittoria, $codice));

    $dati['vittoria'] = $vittoria;
    $dati['codice'] = $codice;

    return $dati;
}

// -----------------------------------------------------------------------------funzioni per gestione dei problemi

function problema($dati) {
    $indice = $dati['indice'];
    global $problemi;
    $dati = array();

    $dati['problema'] = $problemi[$indice];

    return $dati;
}

// -----------------------------------------------------------------------------funzioni per gestione delle classifiche

function classifica($dati) {
    $dati = array();

    $result = interroga('SELECT username, punteggio, img FROM utenti ORDER BY punteggio DESC');
    $classifica = array();
    while ($row = pg_fetch_assoc($result)) {
        $classifica[] = $row;
    }

    $dati['classifica'] = $classifica;

    return $dati;
}

// funzioni che restituisce le partite giocate da un utente
function partiteGiocate($dati) {
    $username = $_SESSION['username'] ?? null;     //senza accesso la cronologia è vuota
    $dati = array();

    $result = interroga('SELECT * FROM partite WHERE giocatore1 = $1 OR giocatore2 = $2 ORDER BY codice DESC', array($username, $username));
    $partite = array();
    while ($row = pg_fetch_assoc($result)) {
        if ($username === $row['giocatore1']) {
            $avversario = $row['giocatore2'];
            $vittoria = intval($row['vittoria']);
        } else {
            $avversario = $row['giocatore1'];
            $vittoria = (intval($row['vittoria']) === 1) ? 2 : (intval($row['vittoria']) === 2 ? 1 : 0);
        }
        $row['avversario'] = $avversario;
        $row['punteggio_avversario'] = punteggio($avversario);
        $row['vittoria'] = $vittoria;
        $partite[] = $row;
    }

    $dati['partite'] = $partite;


    return $dati;
}

// funzione che data una partita restituisce le mosse fatte
function mossePartita($dati) {
    $username = utenteCorrente();
    $codice = intval($dati['codice']);
    $dati = array();

    // prendi le mosse della partita
    $result = interroga('SELECT * FROM mosse WHERE codice = $1 ORDER BY numero_mossa', array($codice));
    $mosse = array();
    while ($row = pg_fetch_assoc($result)) {
        $mosse[] = $row;
    }

    // prendi l'orientamento della scacchiera per username
    $ret = partitaDi($codice, $username);
    $orientamento = ($username === $ret['giocatore1']) ? 'w' : 'b';

    $dati['orientamento'] = $orientamento;
    $dati['mosse'] = $mosse;

    return $dati;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Solo queste funzioni si possono chiamare dalla pagina
    $operazioni = array(
        'login', 'registrazione', 'logout', 'elimina', 'modifica',
        'prendiImmagineProfilo', 'setImmagineProfilo', 'aggiungiPunti',
        'creaPartita', 'aspettaGiocatori', 'faiMossa', 'aspettaMossa', 'annullaPartita', 'finePartita',
        'problema', 'classifica', 'partiteGiocate', 'mossePartita'
    );
    $azione = $_POST['operazione'] ?? '';
    if (!in_array($azione, $operazioni, true)) errore(400, 'Operazione non valida');
    header('Content-Type: application/json');
    $dati = $azione($_POST);
    echo json_encode($dati);
}
