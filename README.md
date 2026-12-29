# Sofra · Restaurant Review Blog

**Project Task 07** · Portal për publikimin dhe vlerësimin e restoranteve

Studenti: ____________________ · Afati: ____________________

Vizitorët zbulojnë restorante, lexojnë vlerësimet dhe artikujt e blogut. Përdoruesit e regjistruar japin 1–5 yje dhe koment. Administratori menaxhon restorantet, kategoritë dhe blogun, dhe i modereron vlerësimet.

Të gjitha restorantet, përdoruesit dhe vlerësimet në databazë janë **fiktive**.

| Lista e restoranteve | Faqja e restorantit |
|---|---|
| ![Lista e restoranteve](docs/restorantet.jpg) | ![Faqja e restorantit](docs/restoranti.jpg) |

---

## Teknologjitë

- PHP 8.0 ose më i ri (testuar me PHP 8.3), me PDO dhe prepared statements
- MySQL 8 ose MariaDB 10.4+ (testuar me MariaDB 10.11)
- HTML5 dhe CSS3 pa framework; ndërfaqja është responsive për telefon dhe desktop
- XAMPP ose Laragon

## Instalimi

### XAMPP

1. Kopjo dosjen `restaurant-review-blog` te `C:\xampp\htdocs\`.
2. Nis **Apache** dhe **MySQL** nga XAMPP Control Panel.
3. Hap `http://localhost/phpmyadmin` → **Import** → zgjidh `database.sql` → **Import**.
   Skedari e krijon vetë databazën `restaurant_review_db`.
4. Hap `http://localhost/restaurant-review-blog/`.

### Laragon

1. Kopjo dosjen te `C:\laragon\www\`.
2. Kliko **Start All**.
3. Importo `database.sql` me phpMyAdmin ose me HeidiSQL (**File → Run SQL file**).
4. Hap `http://restaurant-review-blog.test/` ose `http://localhost/restaurant-review-blog/`.

### Konfigurimi

Vlerat e lidhjes me databazën janë te `config.php`. Për XAMPP dhe Laragon ato janë gati: `root` pa fjalëkalim. Nëse `config.php` mungon, kopjo `config.example.php` si `config.php`.

**Ngarkimi i fotove:** projekti pranon foto deri në 5 MB. Nëse serveri ka kufi më të vogël, faqja e tregon këtë në mesazhin e gabimit. Në atë rast, te `php.ini` vendos `upload_max_filesize = 6M` dhe `post_max_size = 8M`, pastaj rinis Apache-n. XAMPP e ka kufirin 40M si parazgjedhje.

### Online (Wasmer)

1. Te [wasmer.io](https://wasmer.io) krijo një aplikacion nga ky repo, me databazë **MySQL**. `app.yaml` dhe `wasmer.toml` janë gati.
2. Te cilësimet e aplikacionit shto një **secret** me emrin `ADMIN_KEY` (së paku 16 shenja të rastësishme) dhe bëj deploy përsëri. Mos e shkruaj kurrë në GitHub.
3. Hap `/install.php`, shkruaj çelësin, zgjidh email-in dhe fjalëkalimin e adminit dhe kliko **Instalo**. Pa çelës instalimi është i bllokuar.
4. Hap `/admin_login.php#ADMIN_KEY` (vlerën tënde pas `#`), shko te **Siguria** dhe kliko **Krijo link të ri**. Ruaje linkun: nga ky moment `ADMIN_KEY` nuk e hap më panelin.

Të dhënat e databazës i jep vetë Wasmer. Sesionet dhe fotot e reja ruhen në MySQL, sepse disku i serverit zbrazet me çdo deploy.

## Llogaritë demo

| Roli | Email | Fjalëkalimi |
|---|---|---|
| Admin | `admin@demo.test` | `Admin123!` |
| User | `arta@demo.test` | `User123!` |
| User | `blerim@demo.test` | `User123!` |
| User | `drita@demo.test` | `User123!` |
| User | `ermal@demo.test` | `User123!` |

Këto fjalëkalime vlejnë **vetëm në kompjuterin lokal**, kur importohet `database.sql`. Në faqen online `install.php` i zëvendëson: admini merr email-in dhe fjalëkalimin që zgjedh ti, kurse llogaritë e tjera demo mbyllen.

Admini krijohet paraprakisht nga `database.sql`. Regjistrimi publik krijon gjithmonë rolin `user`.

## Struktura e projektit

```
restaurant-review-blog/
├── index.php            Lista e restoranteve: kërkim, filtrim, renditje
├── restaurant.php       Detajet, vlerësimet e miratuara, forma e vlerësimit
├── blog.php, post.php   Blogu (vetëm artikujt e publikuar)
├── register.php, login.php, logout.php
├── kushtet.php, privatesia.php, cookies.php  Faqet ligjore
├── account.php          Llogaria ime: ndërrimi i fjalëkalimit dhe fshirja e llogarisë
├── my_reviews.php       Vlerësimet e përdoruesit me statusin e tyre
├── review_delete.php    Fshirja e vlerësimit të vet
├── admin_login.php      Hyrja e adminit me linkun e fshehtë (vetëm në hosting)
├── install.php          Instalimi i parë online (bllokohet pasi të ketë admin)
├── image.php            Shfaq fotot e ruajtura në MySQL
├── admin/
│   ├── index.php        Dashboard me numrat
│   ├── restaurants.php, restaurant_form.php, restaurant_delete.php
│   ├── categories.php   Shto, riemërto, fshi
│   ├── reviews.php      Moderimi: mirato ose refuzo
│   ├── posts.php, post_form.php, post_delete.php
│   └── link.php, link.js Siguria: linku i hyrjes dhe regjistri i hyrjeve (vetëm në hosting)
├── includes/
│   ├── app.php          Ngarkon gjithçka; çdo faqe e fillon me të
│   ├── db.php           Lidhja PDO dhe funksionet db_all/db_one/db_run
│   ├── auth.php         Sesioni, rolet, CSRF, njoftimet
│   ├── guard.php        Kufiri i provave dhe kontrolli i fjalëkalimeve
│   ├── admin_access.php Linku i adminit dhe regjistri i hyrjeve (vetëm në hosting)
│   ├── legal.php        Pjesët e përbashkëta të faqeve ligjore
│   ├── session_store.php Sesionet në MySQL (vetëm në hosting)
│   ├── uploads.php      Kontrolli dhe ruajtja e fotove
│   ├── layout.php, admin_layout.php
│   └── helpers.php      Escaping, validimi, formatimi
├── css/style.css, css/admin.css
├── uploads/restaurants/ Fotot (.htaccess ndalon ekzekutimin e skripteve)
├── docs/                Pamjet për README
├── tests/test_portal.py Testet automatike (opsionale)
├── database.sql
├── app.yaml, wasmer.toml Konfigurimi për Wasmer
└── config.php, config.example.php
```

## Databaza `restaurant_review_db`

| Tabela | Kolonat |
|---|---|
| `users` | id (PK), name, email (UNIQUE), password (hash), role (`admin`/`user`), created_at |
| `categories` | id (PK), name (UNIQUE) |
| `restaurants` | id (PK), category_id (FK), name, city, address, description, image, created_at |
| `reviews` | id (PK), restaurant_id (FK), user_id (FK), rating (1–5), comment, status (`pending`/`approved`/`rejected`), created_at, updated_at; **UNIQUE(restaurant_id, user_id)** |
| `posts` | id (PK), restaurant_id (FK), user_id (FK), title, content, status (`draft`/`published`), created_at |

```
categories 1 ──< N restaurants 1 ──< N reviews >── 1 users
                               1 ──< N posts   >── 1 users
```

Çfarë ndodh kur fshihet diçka:

- **Kategoria** nuk fshihet sa ka restorante (`RESTRICT`).
- **Restoranti** fshihet bashkë me vlerësimet e tij (`CASCADE`). Nuk fshihet sa ka artikuj blogu (`RESTRICT`).
- **Përdoruesi** fshihet bashkë me vlerësimet e tij.

`CHECK (rating BETWEEN 1 AND 5)` e mbron edhe databazën nga yjet e pavlefshëm.

## Funksionalitetet

| Kërkesa | Ku gjendet |
|---|---|
| Register, Login, Logout me PHP Sessions | `register.php`, `login.php`, `logout.php` (dalja vetëm me POST + CSRF) |
| Dashboard i adminit | `admin/index.php`: restorante, artikuj, përdorues, vlerësime në pritje |
| CRUD për kategoritë dhe restorantet, me foto | `admin/categories.php`, `admin/restaurant_form.php` |
| Kërkim sipas emrit, filtrim sipas qytetit, kategorisë dhe vlerësimit | `index.php` |
| 1–5 yje dhe koment, një vlerësim për përdorues për restorant | `restaurant.php` dhe `UNIQUE(restaurant_id, user_id)` |
| Ndryshimi e kthen vlerësimin në pritje | `restaurant.php`: `status = 'pending'` pas çdo ndryshimi |
| Moderimi: mirato ose refuzo | `admin/reviews.php` dhe butonat te paneli |
| Shfaqen vetëm vlerësimet e miratuara; mesatarja llogaritet automatikisht | `AVG(rating)` vetëm mbi `status = 'approved'` (`APPROVED_STATS_JOIN` te `db.php`) |
| Blogu: krijo, ndrysho, publiko, fshi | `admin/posts.php`, `admin/post_form.php`; vizitorët shohin vetëm `published` |
| Përdoruesi menaxhon vetëm vlerësimet e veta | `my_reviews.php`, `review_delete.php` (`WHERE id = ? AND user_id = ?`) |

**Bonus:** renditja sipas popullaritetit (numri i vlerësimeve të miratuara), renditja sipas yjeve dhe shpërndarja e yjeve te çdo restorant.

## Siguria

- **Prepared statements** në të gjitha pyetjet. Renditja zgjidhet vetëm nga një listë e lejuar, jo nga teksti i përdoruesit.
- **Fjalëkalimet:** ruhen me `password_hash()` dhe kontrollohen me `password_verify()`. ID-ja e sesionit rigjenerohet pas hyrjes.
- **CSRF token** në çdo formular POST, përfshirë daljen.
- **Kontrolli i roleve:** `require_admin()` në çdo faqe të `admin/`. Përdoruesi i thjeshtë merr 403.
- **Kontrolli i pronësisë:** përdoruesi gjen, ndryshon dhe fshin vetëm vlerësimet ku `user_id` është i tiji.
- **Escaping:** i gjithë teksti del përmes `e()` (`htmlspecialchars`), prandaj `<script>` në koment shfaqet si tekst.
- **Validimi në server:** yjet 1–5, gjatësitë e teksteve, email-i, ekzistenca e kategorisë dhe e restorantit.
- **Fotot:**
  - Pranohen vetëm JPG dhe PNG deri në 5 MB. Lloji kontrollohet nga përmbajtja me `getimagesize()`, jo nga emri i skedarit.
  - Ruhen me emër të rastësishëm.
  - `.htaccess` ndalon ekzekutimin e PHP-së te `uploads/`.
- **Linku i adminit:** në hosting admini hyn vetëm me linkun e vet, pa email dhe fjalëkalim. Çelësi i linkut ka 192 bit rastësi dhe në databazë ruhet vetëm hash-i i tij, prandaj linkun nuk e zbulon as databaza, as variablat e serverit. Kush e ka linkun është admin. Te paneli, **Siguria**, krijohet link i ri me një klik: i vjetri pushon dhe pajisjet tjera nxirren jashtë.
- **Regjistri i hyrjeve:** te **Siguria** shihen hyrjet e fundit të adminit (koha dhe pajisja) dhe numri i provave me link të gabuar.
- **Kufiri i provave:** pas 8 provave të gabuara për një llogari, hyrja bllokohet 15 minuta. Koha e përgjigjes është e njëjtë edhe kur email-i nuk ekziston.
- **Fjalëkalimet e dobëta** refuzohen: të zakonshmet, ato me emrin ose email-in dhe ato me shenja të përsëritura.
- **Robotët:** regjistrimi ka një fushë të fshehur dhe kufi prej 100 llogarive në orë për krejt faqen.
- **Llogaria ime:** përdoruesi e ndërron fjalëkalimin dhe e fshin llogarinë vetë. Pas ndërrimit të fjalëkalimit, pajisjet tjera nxirren jashtë.
- **Sesioni:** cookie me `HttpOnly`, `Secure`, `SameSite=Lax` dhe në hosting me parashtesën `__Host-`. Hyrja skadon pas 24 minutash pa përdorim dhe më së shumti pas 12 orësh.
- **Header-at:** `Content-Security-Policy` pa skripte ose stile brenda HTML-së dhe pa burime nga jashtë, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Permissions-Policy` dhe në hosting `Strict-Transport-Security`.

## Testimi

Projekti u testua më 15.12.2026 në dy mjedise:

- serveri i integruar i PHP 8.3 + MariaDB 10.11;
- Apache 2.4 + mod_php, i njëjti mjedis si në XAMPP.

**Rezultati: 68 nga 68 testet kaluan në të dy mjediset.**

Më 29.12.2026 u shtuan 14 teste të sigurisë. Rezultati i ri, me serverin e integruar të PHP 8.3 dhe MariaDB 10.11: **82 nga 82 teste kaluan**.

| Grupi | Çfarë u testua | Rezultati |
|---|---|---|
| Autentikimi | Regjistrimi, email i përsëritur ose i pavlefshëm, fjalëkalim i shkurtër, fusha `role` e shtuar me dorë injorohet, hyrja me fjalëkalim të gabuar, dalja | ✔ 11/11 |
| Qasja e paautorizuar | Vizitori → paneli dërgohet te hyrja; user → paneli merr 403; user nuk miraton dot vlerësime; kërkesa pa CSRF refuzohet; draftet japin 404; dalja me GET nuk vepron | ✔ 8/8 |
| Vlerësimet | 0, 6 ose tekst në vend të yjeve refuzohen; komenti i shkurtër refuzohet; vlerësimi i ri del në pritje; vetëm një për përdorues; ndryshimi kthehet në pritje | ✔ 8/8 |
| Moderimi dhe mesatarja | Miratimi e shfaq vlerësimin; mesatarja 4,0 → 2,5 → 1,0 → 3,0 → 5,0 sipas miratimeve dhe refuzimeve; përputhet me `AVG()` në SQL | ✔ 7/7 |
| Pronësia dhe XSS | User nuk sheh dhe nuk fshin vlerësimin e huaj; fshin të vetin; admini nuk lë vlerësim; `<script>` shfaqet i escape-uar | ✔ 5/5 |
| CRUD kategori dhe restorante | Shto, riemërto, fshi; dublikatat refuzohen; kategoria me restorante dhe restoranti me artikuj nuk fshihen; CASCADE i vlerësimeve | ✔ 9/9 |
| Fotot | PNG/JPG pranohen; skedari PHP i riemërtuar `.jpg` refuzohet; GIF refuzohet; mbi 5 MB refuzohet; fotoja e vjetër fshihet nga disku kur zëvendësohet; "Hiq foton" | ✔ 7/7 |
| Blogu | Krijo si draft, drafti i padukshëm, publiko, ndrysho, validimi, fshi | ✔ 6/6 |
| Kërkimi dhe filtrat | Emri, qyteti, kategoria, vlerësimi minimal, renditja sipas popullaritetit, `%` dhe `_` në kërkim | ✔ 6/6 |
| Paneli | Numrat e dashboard-it përputhen me databazën | ✔ 1/1 |
| Siguria | Fjalëkalimet e dobëta dhe robotët refuzohen; ndërrimi i fjalëkalimit i nxjerr jashtë pajisjet tjera; fshirja e llogarisë; bllokimi pas 8 provave; CSP pa stile dhe skripte brenda HTML-së | ✔ 14/14 |

### Testet automatike (opsionale)

Kërkojnë Python 3 me `requests` dhe `Pillow`, si dhe komandën `mysql` në PATH.

```
python tests/test_portal.py http://localhost/restaurant-review-blog
```

Testet shtojnë dhe fshijnë të dhëna. Pas tyre importo sërish `database.sql` për të rikthyer të dhënat demo.

## Demonstrimi: publikimi dhe miratimi i një vlerësimi

1. Hyr si `arta@demo.test` / `User123!`.
2. Hap **Shtëpia e Bletës**, zgjidh 4 yje, shkruaj komentin dhe kliko **Dërgo vlerësimin**.
   Vlerësimi shfaqet me statusin **Në pritje** dhe nuk duket ende publikisht.
3. Kliko **Dil** dhe hyr si `admin@demo.test` / `Admin123!`.
   Te paneli, numri **Vlerësime në pritje** është rritur me një.
4. Kliko **Mirato** te vlerësimi i Artës.
5. Hap faqen e restorantit. Vlerësimi tani shfaqet dhe mesatarja ndryshon nga 4,0 me 1 vlerësim në 4,0 me 2 vlerësime. Nëse zgjodhe 5 yje, mesatarja bëhet 4,5.
6. Hyr përsëri si Arta dhe ndryshoje vlerësimin: ai kthehet në **Në pritje** dhe zhduket nga faqja derisa ta miratojë sërish admini.
