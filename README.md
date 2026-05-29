# Gestionale Pro — Documentazione Completa

> Software gestionale web professionale full-stack  
> Stack: PHP 8+ · MySQL · Bootstrap 5 · jQuery · PDO

---

## Indice

1. [Panoramica](#panoramica)
2. [Struttura progetto](#struttura-progetto)
3. [Requisiti di sistema](#requisiti-di-sistema)
4. [Installazione con XAMPP / Laragon](#installazione)
5. [Configurazione](#configurazione)
6. [Flusso autenticazione](#flusso-autenticazione)
7. [Funzionalità](#funzionalità)
8. [Architettura](#architettura)
9. [Sicurezza](#sicurezza)
10. [AJAX e ricerca live](#ajax)
11. [Ruoli utente](#ruoli)
12. [Estensibilità](#estensibilità)
13. [Credenziali demo](#credenziali-demo)
14. [Changelog](#changelog)

---

## Panoramica

**Gestionale Pro** è un'applicazione web MVC-like costruita senza framework,
che offre autenticazione, gestione ruoli, CRUD completo con AJAX, ricerca live,
filtri dinamici, ordinamento colonne, paginazione ed esportazione CSV.

---

## Struttura progetto

```
gestionale/
├── index.php                   ← Entry point (redirect auto)
├── .htaccess                   ← Sicurezza Apache
├── README.md
│
├── config/
│   ├── database.php            ← Credenziali DB + funzione getDB()
│   ├── app.php                 ← Costanti applicazione
│   └── .htaccess               ← Blocca accesso diretto
│
├── includes/
│   ├── session.php             ← Avvio sessione + helper auth
│   ├── functions.php           ← Helper globali (e(), fmtDate(), ecc.)
│   ├── header.php              ← Navbar + apertura layout
│   ├── footer.php              ← Script JS + chiusura layout
│   └── .htaccess               ← Blocca accesso diretto
│
├── auth/
│   ├── login.php               ← Form login (AJAX)
│   ├── login_process.php       ← Endpoint verifica credenziali
│   ├── logout.php              ← Distrugge sessione
│   ├── register.php            ← Registrazione nuovo utente
│   └── forgot_password.php     ← Recupero password (simulato)
│
├── dashboard/
│   ├── index.php               ← Dashboard KPI + grafici
│   ├── logs.php                ← Log accessi (solo admin)
│   └── ajax_stats.php          ← Endpoint JSON statistiche live
│
├── data/
│   ├── list.php                ← Lista con filtri/sort/pagina
│   ├── create.php              ← Endpoint AJAX creazione
│   ├── update.php              ← Endpoint AJAX aggiornamento
│   ├── delete.php              ← Endpoint AJAX eliminazione
│   ├── export.php              ← Esporta CSV
│   └── partials/
│       ├── tbody.php           ← Righe tabella (usato anche da AJAX)
│       └── filters.php         ← Barra filtri riutilizzabile
│
├── users/
│   ├── list.php                ← Gestione utenti (solo admin)
│   ├── create.php              ← Endpoint AJAX crea utente
│   ├── delete.php              ← Endpoint AJAX elimina utente
│   ├── toggle.php              ← Endpoint AJAX toggle stato/ruolo
│   └── profile.php             ← Profilo utente loggato
│
├── database/
│   ├── schema.sql              ← DDL completo + seed
│   └── seed.php                ← Script setup automatico
│
└── assets/
    ├── css/
    │   └── app.css             ← Stile principale (CSS custom vars)
    ├── js/
    │   └── app.js              ← jQuery: AJAX, live search, modali, ecc.
    └── images/
        └── (uploads futuri)
```

---

## Requisiti di sistema

| Componente | Versione minima |
|-----------|----------------|
| PHP        | 8.0+           |
| MySQL      | 5.7+ / MariaDB 10.3+ |
| Apache     | 2.4+ (mod_rewrite) |
| Browser    | Chrome 90+, Firefox 90+, Edge 90+ |

---

## Installazione

### Con XAMPP

```bash
# 1. Scarica XAMPP da https://www.apachefriends.org/
# 2. Avvia i moduli Apache e MySQL dal Control Panel
# 3. Copia la cartella del progetto in:
C:\xampp\htdocs\gestionale\

# 4. Apri il browser e vai su:
http://localhost/gestionale/database/seed.php
# Questo creerà automaticamente il database e le tabelle.

# 5. Accedi all'applicazione:
http://localhost/gestionale/
```

### Con WampServer ⭐ (consigliato su Windows)

```bash
# 1. Scarica WampServer da https://www.wampserver.com/
# 2. Installa e avvia WampServer — l'icona nella tray deve diventare VERDE
# 3. Copia la cartella del progetto in:
C:\wamp64\www\gestionale\

# 4. Verifica che mod_rewrite sia abilitato:
#    - Clic sinistro sull'icona WampServer nella tray
#    - Apache → Apache Modules → cerca "rewrite_module" e assicurati che sia spuntato
#    - Se non lo era, WampServer si riavvia automaticamente

# 5. Apri il browser e vai su:
http://localhost/gestionale/database/seed.php
# Questo creerà automaticamente il database "gestionale_db" e tutte le tabelle.

# 6. Accedi all'applicazione:
http://localhost/gestionale/
```

> **Nota password MySQL su WampServer:** di default l'utente è `root` con password vuota.
> Se hai impostato una password, aggiornala in `config/database.php` → `DB_PASS`.

> **phpMyAdmin:** puoi verificare il database aprendo `http://localhost/phpmyadmin/`
> e cercando il database `gestionale_db` nell'elenco a sinistra.

---

### Con Laragon

```bash
# 1. Scarica Laragon da https://laragon.org/
# 2. Copia la cartella in:
C:\laragon\www\gestionale\

# 3. Esegui il seed via browser:
http://gestionale.test/database/seed.php
# (Laragon crea automaticamente il virtual host gestionale.test)

# 4. Accedi:
http://gestionale.test/
```

### Con MAMP (macOS)

```bash
# Copia in:
/Applications/MAMP/htdocs/gestionale/

# Seed:
http://localhost:8888/gestionale/database/seed.php

# App:
http://localhost:8888/gestionale/
```

### Alternativa manuale (MySQL CLI)

```bash
mysql -u root -p < database/schema.sql
```

---

## Configurazione

Modifica `config/database.php` con i tuoi parametri:

```php
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'gestionale_db');
define('DB_USER',    'root');       // ← il tuo utente MySQL
define('DB_PASS',    '');           // ← la tua password MySQL
```

Modifica anche `APP_URL` per corrispondere al tuo ambiente:

```php
define('APP_URL', 'http://localhost/gestionale');
// Laragon:  'http://gestionale.test'
// MAMP:     'http://localhost:8888/gestionale'
```

---

## Flusso autenticazione

```
[Browser] → GET /auth/login.php
         ← Form login

[Browser] → POST /auth/login_process.php  (AJAX JSON)
           - Sanitizza email + password
           - Query PDO prepared statement (no SQL injection)
           - password_verify() contro hash bcrypt
           - session_regenerate_id() (anti session fixation)
           - Imposta $_SESSION[user_id, nome, ruolo, last_activity]
         ← JSON {success: true, redirect: "..."}

[jQuery] → window.location = redirect URL

[Ogni pagina protetta]
  - include session.php → requireLogin()
  - Controlla $_SESSION['user_id']
  - Controlla timeout (SESSION_TIMEOUT = 1800s)
  - Redirige a login se necessario
```

---

## Funzionalità

### CRUD Dati

| Operazione | Metodo | Endpoint | Risposta |
|-----------|--------|----------|---------|
| Lista     | GET    | `/data/list.php` | HTML |
| Crea      | POST   | `/data/create.php` | JSON |
| Aggiorna  | POST   | `/data/update.php` | JSON |
| Elimina   | POST   | `/data/delete.php` | JSON |
| Esporta   | GET    | `/data/export.php` | CSV |

### Filtri disponibili

- **Ricerca testo** (titolo + descrizione) con debounce 320ms
- **Stato** (attivo / archiviato / bozza)
- **Categoria** (lookup dinamico)
- **Priorità** (alta / media / bassa)
- **Ordinamento** su tutte le colonne (ASC/DESC)
- **Paginazione** (default 10 record/pagina, modificabile in `config/database.php`)

---

## Architettura

Il progetto segue un pattern **Page Controller** senza framework:

```
Request → PHP Page (router implicito)
           ↓
         session.php (auth guard)
           ↓
         Business logic inline (query PDO)
           ↓
         include header.php → HTML → include footer.php
```

Ogni endpoint AJAX risponde esclusivamente JSON (`Content-Type: application/json`).
I partial HTML (`partials/tbody.php`) vengono restituiti tal quali per le richieste
`?ajax=1` dalla ricerca live.

---

## Sicurezza

| Misura | Implementazione |
|--------|----------------|
| SQL Injection | PDO prepared statements su tutte le query |
| XSS | `htmlspecialchars()` su ogni output (`e()`) |
| Session Fixation | `session_regenerate_id(true)` al login |
| Session Timeout | 30 min inattività → logout automatico |
| Password hashing | `password_hash(bcrypt, cost=12)` |
| Accesso diretto | `.htaccess` blocca `/config/` e `/includes/` |
| Protezione metodi | Tutti gli endpoint POST verificano `$_SERVER['REQUEST_METHOD']` |
| Autorizzazione | Ogni endpoint verifica ruolo (admin/user) |
| Audit trail | Tabella `sessioni_log` per login/logout/failed |
| Header HTTP | X-Frame-Options, X-Content-Type-Options, CSP |

---

## AJAX

Tutte le operazioni distruttive e i form avvengono via jQuery AJAX:

```javascript
// Esempio: eliminazione record
$.post('/data/delete.php', { id: 42 }, function(resp) {
    if (resp.success) {
        $('tr').fadeOut(); // aggiornamento DOM senza refresh
    }
}, 'json');
```

La **ricerca live** usa un debounce di 320ms e un partial PHP che restituisce
solo il `<tbody>` aggiornato, minimizzando il payload.

---

## Ruoli

| Funzione | User | Admin |
|---------|------|-------|
| Dashboard | ✓ (propri dati) | ✓ (tutti i dati) |
| Inserimento dati | ✓ | ✓ |
| Modifica/Elimina | Solo propri | Tutti |
| Esportazione CSV | ✓ (propri) | ✓ (tutti) |
| Gestione utenti | ✗ | ✓ |
| Log accessi | ✗ | ✓ |
| Statistiche aggregate | ✗ | ✓ |

---

## Estensibilità

Per aggiungere un nuovo modulo (es. "Clienti"):

1. Crea `/clienti/list.php`, `create.php`, `update.php`, `delete.php`
2. Aggiungi il link in `includes/header.php`
3. Aggiungi la tabella `clienti` in `database/schema.sql`
4. Usa sempre `getDB()`, `requireLogin()`, prepared statements e `e()`

---

## Credenziali demo

| Ruolo | Email | Password |
|-------|-------|----------|
| Admin | admin@gestionale.it | `Admin@1234` |
| User  | mario@gestionale.it | `User@1234`  |

> ⚠ Cambia le password prima di andare in produzione.

---

## Changelog

### v1.0.0 (2024)
- Release iniziale
- Autenticazione con bcrypt e session management
- CRUD completo con AJAX
- Ricerca live, filtri, ordinamento, paginazione
- Esportazione CSV (BOM UTF-8)
- Pannello admin: gestione utenti, log accessi
- Recupero password simulato (con token in sessione)
- Design dark premium con CSS custom properties
- Protezione .htaccess su cartelle sensibili
