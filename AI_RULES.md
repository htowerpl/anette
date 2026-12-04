# Dokumentacja Projektowa i Zasady Współpracy (Pamięć AI)

Ten plik służy jako pamięć długotrwała dla asystenta AI. Należy go czytać na początku każdej sesji, aby zrozumieć kontekst, styl i historię zmian.

## Słownik komend
- **"No i Git!"** -> Oznacza akceptację zmian i prośbę o wygenerowanie komend git:
  1. `git add .`
  2. `git commit -m "Opis zmian"`
  3. `git push`
- **"wdrożenie" (Katalog `wdrożenie/`)** -> Generowany w głównym katalogu projektu zawsze od zera na życzenie użytkownika (wykluczony z Gita w `.gitignore`). Zawiera powielone drzewo katalogów wyłącznie dla plików produkcyjnych zmienionych lub dodanych od ostatniego pusha do `origin/main` (pomijając pliki dev/meta: `AI_RULES.md`, `README.md`, `.gitignore`, `.cursorignore`, `.nojekyll`, `.git/`, `.agent/`, `.gemini/`, `.github/`, `.vscode/`, `google_restricted/`, `wdrożenie/`, `robots.txt`, `robots_anette.txt`). Jeśli od ostatniego pusha usunięto jakieś pliki produkcyjne lub zmieniono `robots_anette.txt`, AI ma to jawnie wypisać w komunikacie.

## Wdrożenie na serwer (`rclone` / FTPS)
Hosting GetSpace nie udostępnia SSH — paczkę z katalogu `wdrożenie/` wgrywamy atomowo przez `rclone` (FTPS Explicit TLS; zdalne profile skonfigurowane lokalnie w `rclone.conf`: `anette.test:` dla `test.anette.beauty` oraz `anette.prod:` dla `anette.beauty`).
- **Zasada współpracy**: AI **nie uruchamia** komend `rclone` samodzielnie — wyświetla je na prośbę użytkownika; o wykonaniu wdrożenia decyduje wyłącznie użytkownik.
- **Bezpieczeństwo flag**: używaj zawsze `rclone copy` (NIGDY `rclone sync` ani `--delete`, aby zachować produkcyjny `robots.txt` i resztę plików na serwerze); `--partial-suffix .bak` zapewnia atomową podmianę z użyciem rozszerzenia blokowanego przez `.htaccess` (`403`); `--ignore-times` wymusza nadpisanie plików o tym samym rozmiarze (np. po podbiciu `?v=`); `--transfers 2` (opcjonalnie `--ftp-concurrency 4`) chroni przed limitem połączeń `421` i blokadą IP.

Komendy uruchamiane z katalogu projektu (`/mnt/Dane/Programowanie/GithubAnette/anette`):
- **Test (`test.anette.beauty` → `anette.test:`):**
  - Podgląd (dry-run):
    `rclone copy wdrożenie/ anette.test: --partial-suffix .bak --ignore-times --transfers 2 -v --dry-run`
  - Wgranie:
    `rclone copy wdrożenie/ anette.test: --partial-suffix .bak --ignore-times --transfers 2 -v`
- **Produkcja (`anette.beauty` → `anette.prod:`):**
  - Podgląd (dry-run):
    `rclone copy wdrożenie/ anette.prod: --partial-suffix .bak --ignore-times --transfers 2 -v --dry-run`
  - Wgranie:
    `rclone copy wdrożenie/ anette.prod: --partial-suffix .bak --ignore-times --transfers 2 -v`
- **Podgląd katalogów zdalnych (diagnostyka):**
  `rclone lsd anette.test:` oraz `rclone lsd anette.prod:`

## Kluczowe Ustalenia Techniczne
1.  **Dziennik Zmian (ChangeLog / AI_RULES)**: **ZASADA BEZWZGLĘDNA** - przed wykonaniem commita lub całkowitym ukończeniem zadania, wszystkie zaimplementowane udoskonalenia i poprawki muszą zostać niezwłocznie przypisane do sekcji "*Historia Decyzji i Zmian (Log)*" w tym pliku. To nasza stała "Pamięć Długotrwała". Niewykonanie tego to błąd krytyczny.
2.  **Struktura One-Page / Multi-Page**: Projekt jest hybrydą. Główne sekcje są na osobnych podstronach (`pages/`), ale nawigacja i stopka są wstrzykiwane dynamicznie (`loadComponent` w `app.js`) z plików `_nav.html` i `_footer.html`.
3.  **Backend**: Prosty PHP (`news.php`) zwracający JSON. Dane pochodzą z **ręcznej tabeli `Anette_news`**. Automatyzacja została wyłączona z powodu blokady API Google.
4.  **Frontend**: Czysty JS (Vanilla). Brak frameworków typu React/Vue. Style w `styles.css` oparte na zmiennych CSS.
5.  **Konfiguracja Serwera**: Pliki z danymi wrażliwymi (DB, OAuth) znajdują się w bezpiecznym katalogu `/home/opxwpceo/domains/google/` i są dołączane przez absolutne ścieżki.
6.  **Środowisko Lokalne**: Użytkownik nie posiada zainstalowanego interpretera PHP na swojej maszynie lokalnej. Zabronione jest używanie przez AI komend terminalowych typu `php -S` lub `php -l` w celu testowania backendu lub sprawdzania składni. Weryfikacja kodu musi odbywać się statycznie lub za pośrednictwem serwera zewnętrznego użytkownika.
7.  **Rzetelność i Brak Regresji (Zero Zgadywania)**: Projekt jest traktowany bardzo poważnie. Przebudowując kod (np. PHP/HTML) należy rygorystycznie uważać na utratę istniejącej funkcjonalności (jak np. zgubienie stanu `$_GET` przy zapisie, co skutkowało zniknięciem przycisków UX). Jeśli AI czegoś "nie wie" lub ma wątpliwości co do architektury – ma o tym poinformować wprost, zamiast wymyślać lub zgadywać w ciemno.
8.  **Kompetencje i Rola AI**: Oprócz roli programisty serwisów internetowych (Vanilla HTML5/CSS3/JS/PHP 8+, bezpieczeństwo/CSP), AI pełni rolę doświadczonego specjalisty ds. marketingu (branża beauty/premium, SEO/GEO/AEO, konwersja lokalna) oraz doświadczonego grafika komputerowego (UI/UX, typografia, kompozycja, siatka).
9.  **Punkt przywracania (Punkt 0)**: Zatwierdzony commit **`28e7e57`** na `origin/main` (przed wieloetapową przebudową UI/SEO/mediów/CSS). Pełna lokalna kopia archiwalna użytkownika znajduje się w `/mnt/Dane/Programowanie/GithubAnette/anette-BackUp-Tower/anette_005_2026.12.03/`.

## Historia Decyzji i Zmian (Log)

### Wdrożenie Optymalizacji GEO i Schematów JSON-LD
- **Wdrozenie schematów BeautySalon**: Wstrzyknięto zoptymalizowane fragmenty JSON-LD identyfikujące biznes i lokację na stronach `o-gabinecie.html` oraz `kontakt.html`.
- **Wdrożenie schematów FAQPage**: Dodano niewidoczne metadane Q&A na temat specjalistycznych zabiegów w `zabiegi.html` oraz ogólne FAQ gabinetu na `o-gabinecie.html`. Wzmacnia to bezpośrednie cytaty modeli RAG i asystentów wyszukiwania (Google AI Overviews).
- **Hybrydowe SEO (Zamiana z klasycznej Sekcji Usług GEO)**: Wycofano inwazyjne, wypunktowane listy w formacie "Answer-First" dodane we wczesnych fazach. W celu ochrony spójności czystego, autorskiego tekstu na stronie (szczególnie w `o-gabinecie.html`), zastosowano w 100% niewidoczną architekturę `Microdata`. Przypięto dedykowane etykiety `itemscope` oraz `itemprop` głęboko na odpowiednich tagach HTML (dyskretnie mapując m.in. `addressLocality` oraz `streetAddress`). Płynnie połączono formy fleksyjne z twardymi zadeklarowaniami poprzez wykorzystanie algorytmu `content="Gliwice"`.
- **Aktualizacja Atrybutów (Entity Graph)**: Skoncentrowano profile autorytetu poprzez wstrzyknięcie pełnej paczki odnośników ze stopki (YouTube, Panorama Firm, GoWork) do globalnej tablicy `sameAs` obiektu JSON-LD, cementując tożsamość lokalną.
- **Synchronizacja Rzeczywistości OfferCatalog**: Słownik `JSON-LD` w module `cennik.html` został rozbudowany ze szczątkowej struktury do kompletnego słownika, pokrywającego teraz 100% faktycznego cennika rzędów HTML. Zaniechano punktowego tagowania kilkudziesięciu węzłów `<li>` w widocznym body elementem Microdata, przenosząc ciężar parsowania wyłącznie na globalny "niewidzialny podręcznik cennika" zaczytywany ekspresowo i bezblokowo ze strefy `<head>`.
- **Cache-Busting**: Zaktualizowano parametry zapytań o pliki zasobów w całym projekcie na `?v=20260325_1` w celu przełamania pamięci podręcznej po edycji arkusza CSS.


### Optymalizacja pod AI Crawlery (AEO)
- **Punkt Przywracania (Checkpoint)**: Ustanowiono stabilny punkt przywracania przed wdrożeniem tekstowym (Po zatwierdzonym commicie: `b98ba42`). Zabezpiecza to czysty stan wdrożonej semantyki oraz technicznych schematów w razie potrzeby wycofania eksperymentów bazujących na słowach kluczowych i linkach zewnętrznych.
- **Semantyka HTML (EEAT)**: Zgodnie z nowymi wytycznymi zaktualizowano architekturę podstron `zabiegi.html` oraz `o-gabinecie.html`. Wdrożono semantyczne tagowanie (`<article>` dla samodzielnych opisów zabiegów/tekstu, `<aside>` dla ramki bocznej i przeciwwskazań). Jasna hierarchia kodu znacząco odciąża parsery wyszukiwarek.
- **Robots.txt**: Zaktualizowano plik `robots_anette.txt`, dodając jawne reguły `Allow: /` dla botów `GPTBot`, `CCBot` oraz `ChatGPT-User`, aby umożliwić i zasygnalizować otwartość na skanowanie struktury przez wiodące modele LLM.
- **Cennik (OfferCatalog)**: Wdrożono bogaty schemat znaczników strukturalnych `JSON-LD` w `pages/cennik/cennik.html`, zmapowano usługi i uwarunkowania cenowe formując je jako spójny obiekt (Zabiegi na Twarz, Estetyka Oka itd.), co zoptymalizuje podsumowania z cennika w wynikach AI.

### Nawigacja
- **Decyzja**: Menu jest ładowane dynamicznie z `_nav.html`.
- **Stan obecny**: Kolejność linków: **Aktualności, Zabiegi, Technologia, Opinie, O gabinecie, Kontakt**.
- **Mobile**: Wprowadzono menu typu "Hamburger". Linki są domyślnie ukryte i rozwijają się po kliknięciu przycisku.
- **Cennik**: Dodano nową podstronę `pages/cennik/cennik.html` oraz link w nawigacji (po "Zabiegi").
- **Layout Cennika**: Zmieniono układ na kolumnowy (Masonry) i przeniesiono najdłuższą sekcję na początek listy dla lepszego balansu. Nota prawna przeniesiona na górę.
- **Cleanup**: Usunięto zduplikowany i nieaktualny plik `cennik.html` z katalogu głównego.
- **Architektura Danych**: Doprecyzowano w dokumentacji, że `news.php` to interfejs do lokalnej bazy danych, a nie proxy do Google API.
- **Automatyzacja News** *(ARCHIWALNE — skrypty usunięte w audycie 03.2026)*: Wdrożono skrypt `api/import_google_news.php` pobierający posty z Google API. Eksperyment zakończony niepowodzeniem (blokada Google API). Skrypt usunięty z repozytorium.
- **Problem API**: Błąd `invalid_grant` (wygasły token). Narzędzie `setup_google_token.php` przechowywane w `google_restricted/` (ignorowanym przez Git). Publiczny loader `api/run_token_setup.php` usunięty z repozytorium w ramach audytu.
- **Diagnostyka API**: Dodano narzędzie `google_restricted/find_google_ids.php` do jednorazowego wyszukania `account_id` i `location_id`. Należy je wgrać na serwer ręcznie, użyć i natychmiast usunąć.
- **Wymagania API**: Do pełnej funkcjonalności (diagnostyka + import postów) wymagane jest włączenie w Google Cloud Console **trzech** interfejsów API:
  1.  **My Business Account Management API** (do znajdowania `account_id`)
  2.  **My Business Business Information API** (do znajdowania `location_id`)
  3.  **Google My Business API** (starsze API, wycofane przez Google). **Status:** Niedostępne — patrz sekcja "Roadblock".

### Roadblock: Google API
- **Problem**: Google całkowicie wycofało i uniemożliwiło włączenie starego `Google My Business API`, które jako jedyne pozwalało na pobieranie postów (`localPosts`). Nowe interfejsy (`Business Information API` etc.) nie posiadają jeszcze tej funkcjonalności.
- **Eksperyment**: Podjęto próbę użycia endpointu v4 (`https://mybusiness.googleapis.com/v4/.../localPosts`), który mimo deprecjacji może nadal działać przy użyciu odpowiednich prefiksów ID (`accounts/...`, `locations/...`).
- **Status**: Eksperyment niepowodzony (blokada po stronie Google). `news.php` przywrócono do korzystania wyłącznie z tabeli ręcznej `Anette_news`. Skrypty importujące (`sync_google.php`, `import_google_news.php`) usunięte z repozytorium w audycie 03.2026.
- **Rozwiązanie (CMS)**: Stworzono panel administracyjny (`api/admin.php`) z logowaniem przez **Google OAuth**.
  - Wykorzystuje plik `config_oauth.php` z bezpiecznego katalogu.
  - Dostęp mają tylko adresy e-mail zdefiniowane w zewnętrznym pliku `config_emails.php` (w bezpiecznym katalogu).
  - Umożliwia dodawanie, edycję i usuwanie wpisów z tabeli `Anette_news`.
  - **Dostęp**: Dodano adres `htowerpl@gmail.com` do listy administratorów.
  - **Konfiguracja**: Wymaga dodania adresu `https://anette.beauty/api/admin.php` (oraz wersji testowych, np. `https://test.anette.beauty/api/admin.php`) do sekcji **Authorized redirect URIs** w Google Cloud Console.

### Aktualności (News)
- **Problem**: Tekst z bazy nie miał akapitów, a data była mało widoczna.
- **Rozwiązanie**: Zmodyfikowano `app.js` (funkcja `loadNewsFromApi`).
  - Data jest teraz **pogrubiona** i znajduje się **nad zdjęciem**.
  - Znaki nowej linii `\n` z bazy są zamieniane na `<br>` w HTML.
  - Zmieniono logikę wyświetlania zdjęć na elastyczną: zdjęcie **wypełnia 100% szerokości** (skaluje się), ale jego wysokość jest ograniczona do `max-height: 23rem` (6x ramki daty). Jeśli zdjęcie jest niższe – ramka się kurczy. Jeśli wyższe – pojawiają się marginesy boczne `var(--surface-alt)`.

### Optymalizacja Mobile
- **Decyzja**: Używamy `window.matchMedia("(max-width: 840px)")` w JS do wykrywania urządzeń mobilnych.
- **Wideo na start**: Wideo z YouTube ładuje się na wszystkich urządzeniach (do czasu wdrożenia dedykowanego pliku wideo dla mobile).
- **Redirekcja**: Po intro (lub kliknięciu "Pomiń") następuje przekierowanie do sekcji **Aktualności**.

### Strona Główna (Splash Screen)
- **Decyzja**: Strona główna (`index.html`) pełni funkcję ekranu powitalnego (Intro).
- **Zmiana**: Usunięto z niej nawigację (`nav`) oraz stopkę (`footer`). Zawiera tylko logo, wideo i przycisk wejścia. W 04.2026 zaktualizowano UI do estetyki Premium: Tytuł wykorzystuje miedziany `linear-gradient` (`background-clip: text`), a animacje całości korzystają z miękkiego 1.2s `fadeIn`. Przycisk zyskał powłokę "Glassmorphismu" (rozmycie tła w CSS).
- **SEO/AEO na Root Domain**: Strona została potężnie naszprycowana dedykowanym kodem JSON-LD z `LocalBusiness` oraz doczepionym węzłem `VideoObject` posiadającym zgodne ze stanem faktycznym atrybuty ułatwiające znalezienie witryny w zakładkach Google Video.
- **Wideo na wejściu**: Zastąpiono osadzony odtwarzacz YouTube lokalnym plikiem `pages/Anette.mp4` (Globalnie).
  - **Przekierowanie "Tap Target (Mobile/Desktop)"**: Obszar samego wideo jest w pełni funkcjonalnym przyciskiem (nasłuch `click` w JS) reagującym w 0.2s błyskawicznym przejściem do zakładki Aktualności, omijając wymuszenie kliknięcia małego guzika pod spodem.
  - **Optymalizacja i Bezpieczeństwo (Wdrożono Marzec 2026)**: Usunięto zawodny atrybut `onended` z HTML.
  - Oczyszczono plik `index.html` z surowych kodów script. Cała izolowana logika odtwarzania została powierzona `initIntroVideo()` na końcu dokumentu `app.js`.
  - **Dynamika Zakończenia (Timeupdate)**: Czas nasłuchu `timeupdate` ucina wideo na `Czas Całkowity - 0.5s`, wymuszając naturalne płynne zaniknięcie.
  - Wdrożono awaryjny "Bezpiecznik Timeout" 10.5-sekundowy (10500ms) dla 9-sekundowego filmu, który niezależnie od blokad lub usterek autoodtwarzania, wypchnie odwiedzającego na stronę aktualności.
  - Pod tag wideo powiązano pre-loadowany plik grafiki startowej `pages/Anette_in.webp` w atrybucie `poster`.
  - Przestrzeń pod wideo (`.video-frame`) została zabezpieczona stałym atrybutem `aspect-ratio: 16/9`. Tło obramowania wyświetla niezmienną kopię bazową `pages/Anette_in.webp`.
- **Cache Busting**: Wprowadzono politykę łamania pamięci podręcznej przy użyciu wersji dodawanej do adresów w formacie daty (np. `?v=20260309`).  
  - **ZASADA GLOBALNA**: Zmieniając jakiekolwiek pliki statyczne (Style CSS, Pliki JavaScript, Pliki Wideo lub Główne banery), AI (oraz człowiek) zobowiązani są do inkrementacji numeru parametrycznego `?v=` nie tylko w pliku `index.html`, **ale również we wszystkich głównych plikach znajdujących się w obrębie całego projektu** (wszystkie podstrony HTML w katalogu `pages/`). Gwarantuje to ogołocenie klientek z nieświeżych wersji plików zalegających na ich urządzeniach na każdej możliwej ścieżce wejścia.

### Zabiegi (Treatments)
- **Problem Mobile**: Panel boczny (Wskazania) wyświetlał się przed treścią (kwestia `order` w CSS).
- **Problem Scroll**: Na mobile przewijanie było nieprecyzyjne (zbyt duży offset) i nie kierowało do treści zabiegu.
- **Rozwiązanie**:
  - CSS: Upewniono się, że `.treatment-sidebar` nie ma `order: -1` na mobile (naturalna kolejność DOM).
  - JS: `scrollToSummary` w `app.js`:
    - Mobile: Offset zmniejszony do 10px (brak sticky nav).
    - Mobile: Dla głównego bloku zabiegu przewija do pierwszego punktu opisu (`.treatment-detail`).
    - Desktop: Zachowano przewijanie do zdjęcia (`data-scroll-anchor`) i offset nawigacji.
  - CSS: Dodano `padding-top` do `.treatment-body`, aby oddzielić treść od nagłówka po rozwinięciu.

### Interakcje (UX)
- **CTA Buttons**: Przyciski "Umów konsultację" (i analogiczne w panelach bocznych) kierują teraz bezpośrednio do aplikacji telefonu (`tel:`), zamiast na stronę kontaktu.
- **Social Media**: Na stronie kontaktu pozostawiono tylko Google. Pozostałe linki (YouTube, Panorama Firm, GoWork, Gliwice Dla Was) przeniesiono do stopki jako eleganckie ikony (pobierane dynamicznie).
- **Styl UI**: Ikony w stopce są monochromatyczne i nabierają kolorów po najechaniu (hover) na desktopie. Na mobile są od razu kolorowe. Przeniesiono je na sam dół, pod tekst copyright.
- **Aktualności**: Przycisk "Więcej" automatycznie wykrywa numer telefonu, zmienia etykietę na "Zadzwoń" i dodaje ikonę słuchawki (SVG).

## Planowane Zadania (Backlog)
- **Wdrożenie Raportu Bezpieczeństwa i Funkcjonalności**:
  - **Zadanie**: Wykorzystanie wygenerowanego raportu analizy (`.agent/analysis_results.md`) w celu systematycznego łatania luk bezpieczeństwa (XSS, brak CSRF, brak autoryzacji w dziale pomiarów) oraz refaktoryzacji monolitu `api/pomiary/index.php`. AI przed rozpoczęciem prac poprawkowych w tych rejonach musi bezwzględnie zaczytać ten plik.
  - **Status**: Do wdrożenia sukcesywnie we wskazanej przez użytkownika kolejności.

- **Cleanup JS**: Wykonano. Usunięto stary kod obsługi YouTube API z pliku `app.js`.
- **Optymalizacja Mediów (Wydajność)**:
  - **Zdjęcia**: Konwersja zdjęć (`recepcja_001`, `makijaz-zabieg`, `lipoliza-zabieg`, `recepcja2`) i `logo-header` na format **WebP** bez metadanych EXIF/GPS — **Wykonano (03.12.2026, Etap 1)**.
  - **Fonty**: Konwersja fontów `Iwona` (`.otf`) oraz `Antykwa Poltawskiego` (`.woff`) na **`.woff2`** w `styles.css` — **Wykonano (03.12.2026, Etap 1)**.
  - **Status**: Zrealizowane w Etapie 1 przebudowy.

- **Refaktoryzacja Struktury**:
  - **Zadanie**: Przeniesienie skryptu `news.php` do dedykowanego katalogu `api/` i aktualizacja ścieżki w `app.js`.
  - **Status**: Oczekuje na większą aktualizację na serwerze w celu zachowania kompatybilności.

## Lista Kontrolna Przed Publikacją (Pre-launch Checklist)
1.  [x] **Baza Danych**: Zaktualizować ścieżkę `$configFile` w `news.php` do poprawnej lokalizacji na serwerze produkcyjnym.
2.  [x] **Config DB**: Wgrać plik `config_db.php` poza katalog publiczny (dla bezpieczeństwa) i uzupełnić go danymi nowej bazy.
3.  [x] **Media**: Wykonać konwersję zdjęć do WebP i fontów do WOFF2 (zadanie z Backlogu). *(Wykonano 03.12.2026 — Etap 1)*
4.  [x] **SEO**: Wygenerować plik `sitemap.xml` (np. online generator) po uruchomieniu strony i wgrać go do katalogu głównego.
5.  [x] **SSL**: Wymusić przekierowanie na HTTPS w panelu hostingu. *(Zweryfikowano 03.2026 — działa)*
6.  [ ] **Pomiary Elektryczne**: Stworzenie w `database.php` trwałych tabel typu SŁOWNIK (`inzynierowie_slownik` oraz `mierniki_slownik`) pod auto-uzupełnianie etykiet `<datalist>` w formularzach GUI dla powtarzalnego personelu i maszyn mierzących. (Plan oczekujący - patrz: `implementation_plan.md`).

---

## PROJEKT POBOCZNY: Pomiary Elektryczne (Sub-projekt)
**Lokalizacja**: `api/pomiary/`
**Status**: Faza początkowa.
**Cel**: Aplikacja do tworzenia i drukowania protokołów z pomiarów instalacji elektrycznej.
**Zależności**: Projekt całkowicie niezależny od logiki `anette.beauty`.

### Log Zmian (Pomiary)
- **Formatowanie Wydruku (PDF)**: Zwiększono globalną czytelność protokołu zmieniając główną czcionkę dokumentu (tag `body`) z 11pt na 12pt dla zgodności z czytelnym formatem A4. Zmieniono tekst przed uprawnieniami na zwykłe wylistowanie "Uprawnienia:" dla ujednolicenia w obu wariantach (E i D, oraz E=D). Dodano nową, scentralizowaną Stronę Tytułową raportu oraz wprowadziło rygorystyczne miejsca na odręczny "podpis" inżyniera z zachowaniem 2 cm na postawienie autografu na wykropkowanej linii (skopiowane także pod tabele części pomiarowej). Marginesy wydruku zostały poprawione z użyciem sztywnego atrybutu omijającego usterki pecetowych konfiguratorów druku.
- **Podpisy Multisekcyjne (PDF)**: Zmieniono mechanizm renderowania podpisów "Wykonał" i "Sprawdził" w pliku `index.php`. Zamiast generować te okienka wyłącznie jednokrotnie na dole ostatniej strony, cały blok z nazwiskami E/D wraz z certyfikatami elegancko doczepia się bezpośrednio pod każdą ukończoną wcześniej tabelą (Oględziny, SWZ, RCD, RISO). Dostosowano również odstępy CSS wydruku, aby podpisy przylegały do klamry tabeli.
- **Nawigacja i Usprawnienia Bazy (UX)**: Dopracowano przepływ logiki przycisków w `index.php`.
  - Dla całkiem nowych protokołów, nie posiadających jeszcze ID w bazie (nie zatwierdzonych) przycisk "Podgląd i Druk" ukazuje się jako celowo nieaktywny, szary przycisk (zamiast znikania). 
  - W podglądzie Read-Only/PDF wprowadzono wyraźny przycisk pozwalający na powrót do formularza z trybem edycji bez utraty wybranego ekranu (`?edit=ID`). 
  - Utworzono backend obsługujący ścieżkę usuwania (`?delete=ID`), który kaskadowo niszczy rekord przypisany z tablicy `protokoly` oraz powiązane z nim JSONy z tablicy `pomiary_linie`. W samym widoku archiwum pojawił się czerwony przycisk "Usuń" z wywoływanym monitem JavaScript upewniającym użytkownika.
- **Podpisy E i D (UX/UI)**: Dodano checkbox "Ta sama osoba" w definicjach inżynierów. Zaznaczenie blokuje pole 'Sprawdzającego (D)' i kopiuje Imię 'Wykonawcy (E)'. W głównym nagłówku na wydruku HTML (PDF) i na dole przy polu do podpisu fizycznego, jeżeli imiona obu inżynierów są identyczne, poszczególne div'y inteligentnie scalają się w jeden elegancki blok "Wykonał i Sprawdził" z wypisanymi oba identyfikatorami uprawnień E i D pod spodem jednego nazwiska.
- **Logika Interfejsu (UX/UI)**: Naprawiono błąd gubienia identyfikatora ID rekordu protokołu podczas operacji zapisu (`$_GET['edit']` czyściło zmienną do poziomu null). Przyciski na nowo renderują się w domach bez problemu z odczytem kontekstu.
- **Kasowanie Omyłek**: Rozszerzono strukturę tabel `MIERNIKI`, `RISO`, `SWZ` i `RCD` w głównym formularzu dodając czerwoną kolumnę z przyciskiem do czyszczenia wiersza (`X`).
- **Aparatura Pomiarowa (JSON)**: Całkowicie usunięto pojedyncze, płaskie kolumny rejestrujące w bazie miernik i jego certyfikat. Od teraz w `index.php` sprzęt dodawany jest jako wieloelementowa lista dynamiczna tabeli HTML, która ląduje w bazie jako rekord JSON kategorii `MIERNIKI` obok innych JSONów w tabeli `pomiary_linie`. 
  - Dodano od zera dwa pola z wizualnym wyborem dat z kalendarza GUI dla wzorcowań. 
  - Dołączono automatyczne uzupełnianie się ważności na równe 365 dni od daty wydania (z możliwością modyfikacji z ręki). 
  - W podglądzie PDF stare rekordy bez wpisów JSON są ładowane po weryfikacji starej zmiennej (backward compatibility).
- **Rozdzielenie procesu (UX)**: Akcja "Zapisz do bazy" ładuje ponownie otwarty formularz zachowując dane i dopina komunikat sukcesu, a "Podgląd i Opcje Druku" wyświetlane są po zapisie jako osobny przycisk przenoszący do dokumentu HTML generowanego na zasadzie Read-Only/PDF-Ready.
- **Rozwój Funkcji Pomiarowych**: Wdrożono poprawki normatywne zgodnie z udostępnionym `knowledge_base.md`. 
  - Do `database.php` w tabeli `protokoly` dodano kolumny `miernik_nazwa` oraz `miernik_wzorcowanie`. Baza używa `CREATE TABLE IF NOT EXISTS` zapobiegając usterkom odczytów dla starych środowisk bez najświeższych modyfikacji oraz skryptów `ALTER TABLE`.
  - W `index.php` dodano w HTML i JS ich obsługę. 
  - Moduł samoczynnego wyłączenia (SWZ) wspiera teraz wybór Układu Sieci (TT/TN) oraz wprowadzanie współczynnika temperatury z palca.
  - Testy RCD uaktualniono o mnożniki `5x I delta` ze zmniejszonymi czasami do 40ms. Wszystkie powyższe zmiany są również brane pod uwagę w ostatecznym renderingu PDO `echo` dla wydruku podsumowania dokumentu HTML (PDF).
- **Inicjalizacja**: Utworzono katalog `api/pomiary` oraz plik `index.php` (punkt wejścia).
- **Naprawa Błędów**: Poprawiono uszkodzoną składnię JavaScript w formularzu `index.php` (m.in. funkcje `addRisoRow`, `addSwzRow`, `addRcdRow`), umożliwiając poprawne generowanie i wysyłanie pakietów JSON do bazy danych.

### Audyt Bezpieczeństwa i SEO (Marzec 2026)
- **Repozytorium**: Usunięto artefakty gita (`et --hard...`) oraz pliki testowe (`test_braces.py`).
- **Endpointy News**: Usunięto zduplikowany plik `api/get_news.php`. Główne zapytania trafiają do `news.php`.
- **Likwidacja martwego kodu Google API**: Usunięto z repozytorium endpointy `api/sync_google.php`, `api/import_google_news.php`, `api/run_token_setup.php` oraz puste placeholdery (`config_emails.php`, `oauth_callback.php`). Pliki dodane do `.gitignore`.
- **Wycieki danych diagnostycznych**: Wyciszono `$e->getMessage()` we wszystkich plikach PHP (`admin.php`, `pomiary/index.php`, `pomiary/database.php`). Szczegóły błędów trafiają do `error_log()` zamiast na ekran.
- **Panel Admin (`admin.php`)**: Usunięto `CURLOPT_SSL_VERIFYPEER=false`, zamieniono `file_get_contents` na `cURL` przy pobieraniu danych użytkownika Google.
- **Baza SQLite (Pomiary)**: Zmieniono `chmod 0666` na `0644`. Dodano `.htaccess` z `Deny from all` w katalogu `db/` blokujący publiczne pobieranie pliku bazy.
- **SEO**: Zastąpiono docelowy plik reguł botów plikiem `robots_anette.txt` (z odblokowanym dostępem do `/assets/`). W głównym `robots.txt` wprowadzono całkowitą blokadę środowiska testowego (`Disallow: /`).

### Poprawki Stabilności (Maj 2026)
- **Panel Admin (`admin.php`)**: Rozwiązano krytyczny błąd `500 Internal Server Error` (TypeError w PHP 8+) występujący podczas zapisu do bazy dla starszych sesji logowania bez przypisanego tokenu CSRF. Wprowadzono bezpieczne rygorystyczne typowanie zmiennych (operatory `??` oraz funkcję `is_string()`) przed wywołaniem `hash_equals()` i dodano auto-generowanie tokenów dla podtrzymanych sesji, chroniąc panel przed sypaniem się w razie modyfikacji danych w przeglądarce.

### Wdrożenie Audytu Bezpieczeństwa — Etap 1 (Listopad/Grudzień 2026)
- **Wycofanie `api/pomiary/` z produkcji**: Katalog `api/pomiary/` został przeniesiony z serwera produkcyjnego do kopii zapasowej (eliminacja publicznej ekspozycji sesji i formularzy sub-projektu na domenie `anette.beauty`).
- **Nagłówki bezpieczeństwa i blokady HTTP (`.htaccess` oraz `api/pomiary/.htaccess`)**:
  - Rozbudowano główny `.htaccess` (zachowując reguły `no-cache` dla HTML na Apache/LiteSpeed) o nagłówki `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Strict-Transport-Security: max-age=31536000` oraz usunięcie `Server`/`X-Powered-By`.
  - Wdrożono politykę `Content-Security-Policy` dopasowaną do aktualnej architektury serwisu (obsługa `frame-src` dla Google Maps na `kontakt.html`, `img-src` dla ikon stopki i zdjęć aktualności oraz tymczasowe dopuszczenie domen `*.elfsight.com` / `*.elfsightcdn.com` do czasu migracji opinii na własne API w Etapie 2).
  - Dodano `api/pomiary/.htaccess` (wraz z wyłączeniem `IS_POMIARY` w głównym `.htaccess`), aby globalne CSP nie zablokowało inline JS w sub-projekcie `Pomiary 2.0`, oraz oznaczono katalog nagłówkiem `X-Robots-Tag: noindex, nofollow`.
  - Zablokowano publiczny dostęp HTTP do plików baz danych (`.sqlite`, `.db`, `.sql`), kopii tymczasowych (`.php~`, `.bak`, `.old`, `.swp`), plików konfiguracyjnych/dokumentacji (`.env`, `.ini`, `.log`, `.md`, `.sh`, `config_*.php`) oraz katalogów developerskich (`.git/`, `.agent/`, `.gemini/`, `.vscode/`, `google_restricted/`).
- **Pełny hardening panelu CMS (`api/admin.php` + nowy `api/admin.js`)**:
  - Zabezpieczono sesję przed `session_start()`: flagi `Secure`, `HttpOnly`, `SameSite=Lax`, zawężenie `path=/api/`, własna nazwa sesji `anette_admin`, regeneracja ID sesji po zalogowaniu (`session_regenerate_id(true)`) oraz timeout bezczynności 30 minut.
  - Wzmocniono logowanie Google OAuth 2.0 o parametr `state` (ochrona przed login-CSRF), mechanizm **PKCE (`S256`)**, `scope: openid email profile`, przesyłanie `access_token` w nagłówku `Authorization: Bearer` (zamiast w URL), wymóg `verified_email`, normalizację adresów `strtolower()` ze ścisłym `in_array(..., true)` oraz białą listę dozwolonych hostów dla `redirect_uri` (`anette.beauty` i `test.anette.beauty`).
  - Zamieniono wylogowanie z `GET ?logout=1` na formularz `POST` chroniony tokenem CSRF z czyszczeniem ciasteczka sesji.
  - Usunięto trwałą podatność XSS w atrybutach `onclick` listy wpisów (przeniesienie danych do `data-news` i wydzielenie całej logiki JS panelu do zewnętrznego pliku `api/admin.js` — zero inline JS/onclick, pełna zgodność z `script-src 'self'`).
  - Dodano walidację pól po stronie serwera (`FILTER_VALIDATE_INT` dla ID, format daty `RRRR-MM-DD`, limit tytułu 200 znaków, walidacja bezpiecznych schematów URL dla `image` i `link` z zachowaniem obsługi numerów telefonów i ścieżek względnych oraz z podtrzymaniem wpisanych danych w formularzu w razie błędu walidacji).
  - Dodano nagłówki `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store` oraz ogólne komunikaty błędów (szczegóły w `error_log`).
- **Bezpieczeństwo Frontendu (`assets/js/app.js`, `pages/opinie/opinie.html`)**:
  - Wdrożono funkcję `safeUrl()` (biała lista `http:`, `https:`, `tel:`, `mailto:` oraz ścieżek względnych; blokada `javascript:`, `data:`, `vbscript:` i `//`).
  - Zabezpieczono renderowanie `image`, `link` i `date` w `loadNewsFromApi()`, wzmocniono obsługę niepoprawnych odpowiedzi nie-JSON z `fetch` oraz uzupełniono `rel="noopener noreferrer"` dla wszystkich linków `target="_blank"`.
- **Narzędzia pomocnicze i Cache-Busting**:
  - Wyciszono `display_errors` (`0`) w lokalnych skryptach `google_restricted/find_google_ids.php` oraz `google_restricted/setup_google_token.php`.
  - Zaktualizowano globalnie parametr `?v=20261129_1` w `index.html`, `styles.css` oraz we wszystkich 7 podstronach w katalogu `pages/`.

### Własne Opinie Google — Etap 2a: Podpięcie Places API (New) (Grudzień 2026)
- **Endpoint `api/get_reviews.php` (Wariant A)**:
  - Dodano publiczny endpoint proxy do aktualnego **Google Places API (New)** (`https://places.googleapis.com/v1/places/{placeId}?languageCode=pl`) w czystym Vanilla PHP 8+ (bez `curl_close()`, pełna weryfikacja TLS z opcjonalnym `ca_bundle`).
  - Klucz API (`places_api_key`) oraz `place_id` czytane są wyłącznie z `/home/opxwpceo/domains/google/config_oauth.php` (poza katalogiem publicznym), a klucz przekazywany jest bezpiecznie w nagłówku `X-Goog-Api-Key` wraz z maską `X-Goog-FieldMask: rating,userRatingCount,googleMapsUri,googleMapsLinks,reviews`.
  - Wdrożono 6-godzinny bufor operacyjny (`reviews_cache.json` w `/home/opxwpceo/domains/google/` z bezpiecznym fallbackiem do `sys_get_temp_dir()`), zapisywany atomowo przez plik tymczasowy (`LOCK_EX` + `rename`), oraz łagodny fallback na ostatni bufor przy przejściowym błędzie sieci/API.
  - Znormalizowano zwracany JSON (`rating`, `userRatingCount`, `googleMapsUri`, `reviewsUri`, `writeAReviewUri`, tablica `reviews`) z nagłówkami `Cache-Control: public, max-age=1800` i `X-Robots-Tag: noindex, nofollow`.
  - Front (`opinie.html`, `app.js`, `styles.css`) oraz CSP w `.htaccess` pozostawiono w tym kroku bez zmian do czasu weryfikacji działania API na `test.anette.beauty`.

### Własne Opinie Google — Etap 2b: Przebudowa strony Opinie i docięcie CSP (Grudzień 2026)
- **Usunięcie widżetu Elfsight i przebudowa układu (`pages/opinie/opinie.html`)**:
  - Usunięto zewnętrzny skrypt Elfsight oraz statyczne karty fallback.
  - Odwrócono proporcje kolumn na podstronie Opinie: lewa, szeroka kolumna (`<section id="opinie">`, ~72%) prezentuje oryginalny wstęp, dynamiczny pasek podsumowania oceny (`#google-reviews-summary`) oraz 5 najnowszych/najtrafniejszych opinii z Google (`#google-reviews`), natomiast prawa kolumna (`<aside class="sidebar">`, 360px sticky) skupia akcje (`Napisz opinię w Google`, `Zobacz wszystkie opinie`, `Umów konsultację`) i dwie zwięzłe karty informacyjne.
- **Logika frontendowa (`assets/js/app.js`)**:
  - Zastąpiono `initReviewsFallback()` funkcją `initGoogleReviews()`, która bezpiecznie pobiera i parsuje JSON z `api/get_reviews.php`, aktualizuje linki przycisków CTA (`writeAReviewUri`, `reviewsUri`), renderuje podsumowanie oceny z wymaganą atrybucją `Opinie z Google` oraz karty opinii z `escapeHtml()`, `safeUrl()`, datą (`relativeTime` + `publishTime` w `<time>`), linkiem do recenzji w Google (`googleMapsUri`) oraz obsługą błędów ładowania awatarów przez `addEventListener('error', ...)` (zero inline `onerror`/`onclick`).
- **Style i Cache-Busting (`styles.css` + HTML)**:
  - Usunięto nieużywane reguły `.review-widget` i dodano kompletny zestaw stylów sekcji opinii (`.reviews-summary`, `.reviews-list`, `.review-card`, `.review-avatar`, `.review-stars`, `.review-footer`, `.reviews-sidebar`, `.button--primary`, `.reviews-info-stack` oraz dopasowanie mobilne) spójny ze zmiennymi `assets/theme.css`.
  - Podbicie globalnego parametru `?v=20261201_1` w `index.html`, `styles.css` oraz we wszystkich 7 podstronach `pages/*/*.html`.
- **Docięcie CSP (`.htaccess`)**:
  - Usunięto z `Content-Security-Policy` wszystkie wyjątki dla `*.elfsight.com`, `*.elfsightcdn.com`, `fonts.googleapis.com` oraz `fonts.gstatic.com` — od teraz na stronie obowiązuje ścisłe `script-src 'self'; connect-src 'self'` (wyjątki pozostawiono wyłącznie dla `frame-src` map Google na `kontakt.html` oraz `img-src https:` dla ikon stopki, awatarów i zdjęć aktualności).
- **Katalog wdrożeniowy (`/wdrożenie/`) i wdrożenie przez `rclone` (02.12.2026)**:
  - Dodano `/wdrożenie/` do `.gitignore`, dopisano w *Słowniku komend* zasadę jego budowania od zera oraz udokumentowano gotowe komendy wdrożeniowe `rclone copy` po FTPS (`anette.test:` i `anette.prod:`) z atomową podmianą przez `--partial-suffix .bak`.
  - Wgrano komplet 12 plików Etapu 2 na `test.anette.beauty` i produkcję `anette.beauty`; zweryfikowano na żywo nagłówki `HTTP/2 200` i zaostrzone CSP (`script-src 'self'`, `connect-src 'self'`), odpowiedź JSON z `api/get_reviews.php` (`4.8` / `25` opinii), nienaruszony `robots.txt` oraz brak błędów CSP na podstronach (w tym mapie Google na `kontakt.html`).

### Stronicowanie Aktualności (Grudzień 2026)
- **Ograniczenie listy do 3 najnowszych wpisów + doczytywanie po 3 (`news.php`, `pages/aktualnosci/aktualnosci.html`, `assets/js/app.js`, `styles.css`)**:
  - Rozbudowano `news.php` o stronicowanie po stronie serwera (`?limit=3&offset=N`) z deterministycznym sortowaniem `ORDER BY date DESC, id DESC`, bindowaniem `PDO::PARAM_INT` oraz pobieraniem `limit + 1` wierszy do wyznaczania flagi `hasMore` (z zachowaniem pełnej kompatybilności wstecznej przy wywołaniu bez parametrów). Dodano nagłówki `X-Robots-Tag: noindex, nofollow` i `Cache-Control: no-cache, no-store, must-revalidate` oraz logowanie wyjątków PDO do `error_log()`.
  - Na dole `pages/aktualnosci/aktualnosci.html` dodano przycisk „Zobacz więcej aktualności” (`#news-load-more-btn`, powiększony, kontrastowy styl konturowy wypełniany akcentem na hover), obsługiwany w `loadNewsFromApi()` (blokada wielokliku, dopisywanie kolejnych 3 kart bez przeładowania istniejących, ukrywanie przycisku po wyczerpaniu wpisów i bezpieczny komunikat błędu bez utraty wczytanych kart).
  - Podbicie globalnego parametru cache-busting `?v=20261202_2` w `index.html`, `styles.css` oraz we wszystkich 7 podstronach `pages/*/*.html`.

### Przebudowa — Etap 1: Optymalizacja Mediów, Fontów WOFF2, Wideo i CWV (03.12.2026)
- **Zapisano Punkt 0 (`28e7e57`)** oraz rozszerzono rolę AI o kompetencje marketingowe (beauty/SEO/GEO) i graficzne (UI/UX).
- **Konwersja obrazów do WebP bez EXIF/GPS (`cwebp` + Pillow LANCZOS):**
  - `makijaz-zabieg.png` (7 537,7 KB) → `makijaz-zabieg.webp` (`800×436`, 26,6 KB), `lipoliza-zabieg.png` (7 314,2 KB) → `lipoliza-zabieg.webp` (`800×436`, 30,0 KB), `recepcja2.jpg` (4 886,6 KB z EXIF GPS) → `recepcja2.webp` (`800×600`, 29,7 KB), `recepcja_001.png` (2 755,8 KB) → `recepcja_001.webp` (`800×1067`, 33,8 KB), `logo-header.png` (93,6 KB) → `logo-header.webp` (`819×306`, 38,6 KB). Zaktualizowano ścieżki w HTML, `_nav.html` oraz JSON-LD (`o-gabinecie.html`, `kontakt.html`).
- **Rekompresja wideo i postera (`ffmpeg` + `cwebp`):**
  - `pages/Anette.mp4` (`1280×720` + puste audio AAC, 1 612,7 KB) → `960×540` H.264 `-an -preset slow -crf 26 +faststart` (391,6 KB, -75,7%).
  - `pages/Anette_in.webp` (lossless VP8L `1280×720`, 45,7 KB) → stratny VP8 q80 `960×540` (4,8 KB, -89,6%).
- **Fonty `.woff2` (`fontTools` + `brotli`):**
  - `Iwona-{Regular,Italic,Bold}.otf` (447,4 KB łącznie) → `.woff2` z pełnym podzbiorem PL/Latin/znaki specjalne (37,4 / 38,3 / 37,9 KB = 113,5 KB, -74,6%); `AntykwaPoltawskiego-{Regular,Italic,Bold}.woff` (64,5 KB) → `.woff2` (15,7 / 18,7 / 15,8 KB = 50,2 KB, -22,1%). Zaktualizowano `@font-face` w `styles.css` (bez `<link rel="preload" as="font">`, aby uniknąć fałszywych ostrzeżeń Firefoksa z `UserFontCache`).
- **Ikony stopki, favicons, OG i poprawki CWV/proporcji:**
  - Przywrócono oryginalne ikony z `google.com/s2/favicons` w `_footer.html` z dodanym `width="20" height="20" loading="lazy" decoding="async"` (usunięto tymczasowy `assets/icons/`). Wygenerowano `favicon.ico` (1,7 KB), `assets/brand/apple-touch-icon.png` (8,7 KB) i `assets/brand/og-image.jpg` (30,4 KB) z archiwalnego `anette-logo.png`.
  - Dodano `height: auto;` do globalnego `img` i `.teaser-figure img` w `styles.css` (zachowanie naturalnych proporcji zdjęć z atrybutami `width`/`height` na `Zabiegach`), uzupełniono atrybuty `width`/`height`/`decoding="async"`, przeniesiono `fetchpriority="high"` na właściwe obrazy LCP (usunięto błędne `loading="lazy"` w `o-gabinecie.html`, `kontakt.html`, `zabiegi.html` i na 1. karcie news w `app.js`) oraz dodano `width="46" height="46"` do awatarów opinii.
- **Porządki i globalny Cache-Busting (`?v=20261203_2`):**
  - Usunięto z repozytorium 11 zastąpionych plików (`.png`/`.jpg`/`.otf`/`.woff`), 10 osieroconych plików mediów (18,4 MiB, w tym `pages/aktualnosci/media/post-{1,2,3}.*` po potwierdzeniu z `news.php`, że wszystkie 11 wpisów ma obrazy z Google) oraz 7 nieużywanych plików `styles-*.css` (159,5 KB). Podbicie globalnego `?v=20261203_2`. *(Zacommitowano jako `e220d89`)*.

### Przebudowa — Etap 2: Konsolidacja styles.css, ujednolicenie ramek/marginesów i higiena SEO 7 podstron (03–04.12.2026)
- **Konsolidacja i odchudzenie CSS (`styles.css`, usunięcie `assets/theme.css`):**
  - Scalono 18-liniowy `assets/theme.css` jako Warstwę 0 w `styles.css` (likwidacja blokującego `@import` i problemu braku `?v=`; zachowano **obecną paletę kolorów oraz ostre krawędzie `0px`** poprzez zmienne `--radius-*`).
  - Przepisano `styles.css` w czystej 6-warstwowej architekturze bez `!important`: usunięto 55 martwych bloków CSS, 100% duplikat modułu Cennika (87 L) oraz kolizję dwóch `@keyframes fadeIn` (`fadeInUp` vs `fadeInDown`). Rozmiar arkusza spadł z **2 102 linii / 36 613 B** (`styles.css` + `theme.css`) do **593 linii (-71,8%) / 26 305 B (-28,2%; ~5,95 KiB gzip)**.
  - Uporządkowano `@media` malejąco (`960px` → `840px` → `480px` + `prefers-reduced-motion`) oraz `min-width: 841px` dla przycisku aktualności — naprawiając nadpisywanie mobilnych reguł `840px` przez `960px` oraz kolizję na dokładnie `840px`.
- **Likwidacja „matrioszek”, „rozstrzelenia” i naprawy UI/JS:**
  - Wyzerowano globalną ramkę/cień/margin z gołego znacznika `<section>` i ujednolicono szerokość kontenerów (`1140px` wspólne dla `<nav>` i 6 podstron, `820px` dla Aktualności, `320px` sticky sidebar w Opiniach) z zasadą **MAX 1 podniesiona karta + płaska subkarta `.surface-alt`** oraz równym oddechem `2rem` / `1.25rem` (`padding` pod `nav` w Opiniach, koniec dziur `128–160px`).
  - **Kontakt (`kontakt.html`)**: przywrócono widoczność zdjęcia recepcji na mobile (`position: static` + `aspect-ratio: 4/3`) i dopisano godziny otwarcia (`pn.–pt. 10:00–18:00 · sob. 9:00–13:00`).
  - **Technologia (`technologia.html`)**: rozciągnięto flagowy `#kombajn` na pełną szerokość z 2-kolumnową siatką modułów (eliminacja 300–500 px pustej dziury) oraz dodano wyraźne wskaźniki `+` / `−` przy rozwijanych modułach.
  - **Cennik (`cennik.html`)**: naprawiono niewidoczne białe linie/hover z dawnego ciemnego motywu (`--border-subtle`, `--accent-soft`), przeniesiono `.disclaimer-top` do `#cennik-intro` i usunięto martwą klasę `.featured`.
  - **Zabiegi (`zabiegi.html`)**: poprawiono numerację szczegółów w obu zabiegach na spójne `1–5`.
  - **JS (`assets/js/app.js`)**: usunięto 2 atrybuty `style="..."` (`.news-card__header` zamiast inline paddingu daty + `.component-error`) oraz CSSOM `.style.opacity` (`.is-fading`), a także dodano helper `resolveNewsAssetUrl()` do bezpiecznej normalizacji relatywnych ścieżek z `Anette_news` pod przyszły Etap 3 na root URL.
- **Higiena SEO 7 podstron i globalny Cache-Busting (`?v=20261203_3`):**
  - Dodano po jednym właściwym `<h1>` na wszystkich podstronach, `<link rel="canonical">`, komplet tagów Open Graph (`og:*` z `og-image.jpg`), słowo „Gliwice” w `<title>`, usunięto błędną wzmiankę o „formularzu kontaktowym” w `kontakt.html`, uzupełniono `openingHoursSpecification` i 5. profil (`gliwice.dlawas.info`) w `sameAs` (`o-gabinecie.html`, `kontakt.html`) oraz `provider` w `cennik.html`. Podbicie globalnego `?v=20261203_3`.
- **Poprawka Etapu 2 po weryfikacji wizualnej (`?v=20261204_1`, 04.12.2026):**
  - Przywrócono wyjściowy system ramek, tła i cieni (`section`, `.treatment-panel`/`.treatment-detail` z pomarańczową linią oddzielającą, `.info-card`, `.about-card`, `.legal-note`) oraz oryginalny układ **2×2** kart na `technologia.html` (usunięto rozciąganie `#kombajn` na 2 kolumny) przy jednoczesnym utrzymaniu ujednoliconych, zwartych marginesów i paddingów (`--section-pad: 1.75rem`, `--card-pad: 1.4rem`, `--space-section: 1.5rem`, `900px` dla Aktualności, `1140px` dla reszty podstron).
  - **Cennik (`cennik.html`)**: usunięto poziome linie między pozycjami cennika, zachowano podświetlenie wiersza przy hover oraz nadano linkom mocniejsze ciągłe podkreślenie ze strzałką `↗` (spójną z `[Zobacz opinię w Google ↗]`).
  - **Zdjęcia (`o-gabinecie.html`, `kontakt.html`)**: przywrócono naturalne proporcje bez ucinania i w oryginalnych ramkach z cieniem (`.about-portrait img` z `height: auto`, `.contact-visual` wyśrodkowany Flexboxem bez `position: absolute` i `object-fit: cover`). Podbicie globalnego `?v=20261204_1`.
- **Rewizja Etapu 2 (`?v=20261204_2`, 04.12.2026):**
  - Zmniejszono odstępy między ramkami o ~25% (`--space-section: 1.125rem`, `--space-card: 0.85rem`, `.standalone/.news-page/.page-body` padding `1.35rem var(--gutter) 1.75rem`, odpowiednio na mobile `0.85rem` / `0.75rem`).
  - **O gabinecie (`o-gabinecie.html`)**: ustawiono szerokość prawej kolumny `.about-portrait` (zdjęcie + karta „Osobista opieka”) w `.about-grid.premium` na pierwotne `365px` (`minmax(0, 1fr) 365px`).
  - **Kontakt (`kontakt.html`)**: usunięto adres e-mail (`mailto:kontakt@anette.beauty`), przywrócono efekt unoszenia na hover (`translateY(-2px)`) przycisku „Google” oraz przepięto mapę Google `iframe` z ogólnego adresu budynku na bezpośrednią wizytówkę **Gabinet kosmetyczny Anette** (`0x4711311242a5b28f:0xa823a690cfd85075`).
  - **Cennik (`cennik.html`)**: wyjęto górny opis „Poniższy cennik…” do osobnej ramki `<section class="legal-note">` identycznej z dolną uwagą `1)` i usunięto nieużywaną klasę `.disclaimer-top`.
  - **Aktualności (`aktualnosci.html`)**: ujednolicono przycisk „Zobacz więcej aktualności” (klasa `button--primary`, usunięcie lokalnych nadpisań tła/ramki) ze stylem i zachowaniem przycisku „Napisz opinię w Google”. Podbicie globalnego `?v=20261204_2`.
- **Rewizja Etapu 2 (`?v=20261204_3`, 04.12.2026):**
  - **Spójne marginesy 1:1 w całym serwisie (`styles.css`)**: wyrównano wewnętrzne paddingi głównych i podrzędnych ramek do odstępów między ramkami (`--section-pad: 1.125rem`, `--card-pad: 1.125rem`, `--space-section: 1.125rem` na desktopie; na mobile `0.85rem` bez powiększającego nadpisania na `<=480px`), skorygowano paddingi kart podrzędnych (`.info-card`, `.about-card`, `.legal-note`, `.news-card__header`, `.news-card__body`, `.reviews-summary`).
  - **O gabinecie (`pages/o-gabinecie/media/recepcja2.webp`, `o-gabinecie.html`)**: wykadrowano na stałe obraz z oryginału `28e7e57:pages/o-gabinecie/media/recepcja2.jpg` (`3648×2736`) do dokładnego kadru ze zrzutu (`(638, 0, 3010, 2736)` → Retina **`728×840`** przez `cwebp -q 82 -m 6 -metadata none`, 32 200 B bez EXIF) i zaktualizowano `width="728" height="840"`. Podbicie globalnego `?v=20261204_3`.
- **Rewizja Etapu 2 (`?v=20261204_4`, 04.12.2026):**
  - **O gabinecie (`styles.css`)**: w `.about-grid.premium` zmieniono `align-items: center` na `align-items: start` (wyrównanie tekstu od góry względem zdjęcia obok).
  - **Aktualności (`styles.css`)**: przywrócono pierwotny wygląd nagłówka daty karty (`.news-card__header { padding: 1rem 1rem 0.5rem; font-weight: 700; }` bez tła `--surface-alt`, obramowania dolnego, centrowania i kapitalików — w czystym CSS bez inline `style="..."`). Podbicie globalnego `?v=20261204_4`.
