(function () {
  function escapeHtml(unsafe) {
      if(!unsafe) return '';
      return unsafe.toString()
           .replace(/&/g, "&amp;")
           .replace(/</g, "&lt;")
           .replace(/>/g, "&gt;")
           .replace(/"/g, "&quot;")
           .replace(/'/g, "&#039;");
  }

  // Walidacja schematu URL — blokuje javascript:, data:, vbscript: oraz adresy protocol-relative (//)
  function safeUrl(url) {
      if (!url) return '';
      var value = url.toString().replace(/[\x00-\x1F\x7F]/g, '').trim();
      if (!value || value.indexOf('//') === 0) return '';
      var allowed = ['http:', 'https:', 'tel:', 'mailto:'];
      if (/^[a-z][a-z0-9+.-]*:/i.test(value)) {
          var scheme = value.slice(0, value.indexOf(':') + 1).toLowerCase();
          if (allowed.indexOf(scheme) === -1) return '';
      }
      return value;
  }

  function resolveNewsAssetUrl(url, isMedia) {
      if (!url) return '';
      var value = url.toString().replace(/[\x00-\x1F\x7F]/g, '').trim();
      if (!value) return '';
      if (/^(?:[a-z][a-z0-9+.-]*:|\/\/|\/|#)/i.test(value)) {
          return safeUrl(value);
      }
      var prefix = getBasePath();
      if (isMedia && value.indexOf('media/') === 0) {
          prefix += 'pages/aktualnosci/';
      }
      return safeUrl(prefix + value);
  }

  function updateYearStamp() {
    var stamp = document.getElementById("year");
    if (stamp) {
      stamp.textContent = new Date().getFullYear();
    }
  }

  function scrollToSummary(detailsEl) {
    var summary = detailsEl.querySelector(":scope > summary");
    var anchorSelector = detailsEl.getAttribute("data-scroll-anchor");
    
    var isMobile = window.matchMedia("(max-width: 840px)").matches;
    var targetElement = summary;

    if (!isMobile && anchorSelector) {
      targetElement = document.querySelector(anchorSelector) || summary;
    } else if (isMobile) {
      // Na mobile dla głównego bloku zabiegu przewijamy do pierwszego punktu opisu
      if (detailsEl.classList.contains('treatment-block')) {
        var firstDetail = detailsEl.querySelector('.treatment-detail');
        if (firstDetail) {
          targetElement = firstDetail;
        }
      }
    }

    if (!targetElement) {
      return;
    }
    requestAnimationFrame(function () {
      var nav = document.querySelector("nav");
      // Na mobile nawigacja nie jest sticky, więc nie odejmujemy jej wysokości
      var offset = (nav && !isMobile) ? nav.offsetHeight + 16 : 10;
      var target = targetElement.getBoundingClientRect().top + window.pageYOffset - offset;
      window.scrollTo({ top: target, behavior: "smooth" });
    });
  }

  function setupAccordion(attribute) {
    var groups = document.querySelectorAll("[" + attribute + "]");
    if (!groups.length) {
      return;
    }

    groups.forEach(function (group) {
      group.addEventListener("toggle", function () {
        if (!group.open) {
          return;
        }

        var groupName = group.getAttribute(attribute);
        document
          .querySelectorAll("[" + attribute + "='" + groupName + "']")
          .forEach(function (panel) {
            if (panel !== group) {
              panel.open = false;
            }
          });

        scrollToSummary(group);
      });
    });
  }

  function initGoogleReviews() {
    var container = document.getElementById('google-reviews');
    if (!container) {
      return;
    }

    var summaryEl = document.getElementById('google-reviews-summary');
    var writeBtn = document.getElementById('write-review-btn');
    var allBtn = document.getElementById('all-reviews-btn');
    var apiUrl = getBasePath() + "api/get_reviews.php";

    var setMessage = function (msg) {
      container.innerHTML = '<div class="reviews-loading"><p>' + escapeHtml(msg) + '</p></div>';
    };

    var renderStars = function (rating) {
      var r = Math.max(0, Math.min(5, parseInt(rating, 10) || 0));
      return '★★★★★'.slice(0, r) + '☆☆☆☆☆'.slice(0, 5 - r);
    };

    fetch(apiUrl)
      .then(function (response) {
        return response.text().then(function (rawText) {
          var parsed = null;
          try {
            parsed = JSON.parse(rawText);
          } catch (e) {
            throw new Error(response.ok ? 'Nieprawidłowa odpowiedź serwera' : 'Błąd HTTP ' + response.status);
          }
          if (!response.ok) {
            throw new Error((parsed && parsed.error) || 'Błąd HTTP ' + response.status);
          }
          return parsed;
        });
      })
      .then(function (data) {
        if (!data || typeof data !== 'object' || data.error) {
          throw new Error((data && data.error) || 'Brak danych opinii');
        }

        if (writeBtn && data.writeAReviewUri) {
          var safeWrite = safeUrl(data.writeAReviewUri);
          if (safeWrite) {
            writeBtn.setAttribute('href', safeWrite);
          }
        }
        if (allBtn && data.reviewsUri) {
          var safeAll = safeUrl(data.reviewsUri);
          if (safeAll) {
            allBtn.setAttribute('href', safeAll);
          }
        }

        if (summaryEl && data.rating !== null && data.rating !== undefined && !isNaN(Number(data.rating))) {
          var ratingNum = Number(data.rating);
          var scoreText = ratingNum.toFixed(1).replace('.', ',');
          var roundedStars = Math.round(ratingNum);
          var countNum = parseInt(data.userRatingCount, 10) || 0;
          var countHtml = countNum > 0
            ? '<span class="reviews-summary__count">na podstawie ' + escapeHtml(String(countNum)) + ' opinii</span>'
            : '';

          summaryEl.innerHTML =
            '<div class="reviews-summary__main">' +
              '<span class="reviews-summary__score">' + escapeHtml(scoreText) + '</span>' +
              '<span class="reviews-summary__stars" aria-label="Średnia ocena: ' + escapeHtml(scoreText) + ' na 5 gwiazdek">' + renderStars(roundedStars) + '</span>' +
              countHtml +
            '</div>' +
            '<div class="reviews-summary__brand">' +
              '<svg class="reviews-summary__google-icon" width="16" height="16" viewBox="0 0 48 48" aria-hidden="true">' +
                '<path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"></path>' +
                '<path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"></path>' +
                '<path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"></path>' +
                '<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"></path>' +
              '</svg>' +
              '<span>Opinie z Google</span>' +
            '</div>';
          summaryEl.removeAttribute('hidden');
        }

        var items = Array.isArray(data.reviews) ? data.reviews : [];
        if (items.length === 0) {
          setMessage('Brak opinii do wyświetlenia. Zobacz wszystkie recenzje bezpośrednio na Google.');
          return;
        }

        var html = '';
        items.forEach(function (item) {
          if (!item || typeof item !== 'object') return;

          var authorRaw = (item.author || 'Klient Google').toString().trim() || 'Klient Google';
          var initial = (authorRaw.charAt(0) || '?').toUpperCase();
          var safePhoto = escapeHtml(safeUrl(item.photoUri));
          var avatarHtml = safePhoto
            ? '<img src="' + safePhoto + '" alt="" width="46" height="46" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-initial="' + escapeHtml(initial) + '">'
            : escapeHtml(initial);

          var safeAuthorUri = escapeHtml(safeUrl(item.authorUri));
          var authorHtml = safeAuthorUri
            ? '<a class="review-author" href="' + safeAuthorUri + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(authorRaw) + '</a>'
            : '<span class="review-author">' + escapeHtml(authorRaw) + '</span>';

          var formattedDate = '';
          if (item.publishTime) {
            var d = new Date(item.publishTime);
            if (!isNaN(d.getTime())) {
              formattedDate = d.toLocaleDateString('pl-PL', { day: 'numeric', month: 'short', year: 'numeric' });
            }
          }
          var displayDate = (item.relativeTime || '').toString().trim() || formattedDate;
          var dateHtml = '';
          if (displayDate) {
            var dtAttr = item.publishTime ? ' datetime="' + escapeHtml(item.publishTime) + '"' : '';
            var titleAttr = formattedDate ? ' title="' + escapeHtml(formattedDate) + '"' : '';
            dateHtml = '<time class="review-date"' + dtAttr + titleAttr + '>' + escapeHtml(displayDate) + '</time>';
          }

          var r = Math.max(0, Math.min(5, parseInt(item.rating, 10) || 0));
          var textHtml = item.text
            ? '<p class="review-text">' + escapeHtml(item.text).replace(/\r\n|\r|\n/g, '<br>') + '</p>'
            : '';

          var safeReviewUri = escapeHtml(safeUrl(item.reviewUri));
          var footerHtml = safeReviewUri
            ? '<div class="review-footer"><a class="review-source-link" href="' + safeReviewUri + '" target="_blank" rel="noopener noreferrer">Zobacz opinię w Google ↗</a></div>'
            : '';

          html +=
            '<article class="review-card">' +
              '<div class="review-header">' +
                '<div class="review-author-wrap">' +
                  '<div class="review-avatar" aria-hidden="true">' + avatarHtml + '</div>' +
                  '<div class="review-meta">' +
                    authorHtml +
                    dateHtml +
                  '</div>' +
                '</div>' +
                '<div class="review-stars" aria-label="Ocena: ' + r + ' na 5 gwiazdek">' + renderStars(r) + '</div>' +
              '</div>' +
              textHtml +
              footerHtml +
            '</article>';
        });

        container.innerHTML = html;

        container.querySelectorAll('.review-avatar img').forEach(function (img) {
          img.addEventListener('error', function () {
            var parent = img.parentNode;
            if (parent) {
              parent.textContent = img.getAttribute('data-initial') || '?';
            }
          });
        });
      })
      .catch(function (error) {
        console.warn('Nie udało się pobrać opinii Google:', error);
        setMessage('Nie udało się załadować opinii w tej chwili. Zobacz wszystkie recenzje bezpośrednio na Google.');
      });
  }

  function loadNewsFromApi() {
    const container = document.getElementById('news-container');
    if (!container) return;

    const PAGE_SIZE = 3;
    const LOAD_MORE_LABEL = 'Zobacz więcej aktualności';
    const loadMoreWrap = document.getElementById('news-load-more');
    const loadMoreBtn = document.getElementById('news-load-more-btn');
    const loadMoreStatus = document.getElementById('news-load-more-status');

    // Ustal ścieżkę do API względem obecnej lokalizacji
    // getBasePath() zwraca np. "../../" dla podstron, więc API będzie szukane w "../../news.php"
    const apiUrl = getBasePath() + "news.php";

    let nextOffset = 0;
    let isLoading = false;
    let legacyAllItems = null;

    const setLoadMoreError = (message) => {
      if (!loadMoreStatus) return;
      if (message) {
        loadMoreStatus.textContent = message;
        loadMoreStatus.removeAttribute('hidden');
      } else {
        loadMoreStatus.textContent = '';
        loadMoreStatus.setAttribute('hidden', '');
      }
    };

    const updateLoadMoreVisibility = (hasMore) => {
      if (!loadMoreWrap || !loadMoreBtn) return;
      if (hasMore) {
        loadMoreBtn.disabled = false;
        loadMoreBtn.textContent = LOAD_MORE_LABEL;
        loadMoreWrap.removeAttribute('hidden');
      } else {
        loadMoreWrap.setAttribute('hidden', '');
      }
    };

    const renderNewsCard = (item, isLcp) => {
      if (!item || typeof item !== 'object') return '';

      // Zabezpieczenie przed brakiem obrazka i niebezpiecznym URL
      const safeImage = escapeHtml(resolveNewsAssetUrl(item.image, true));
      const imgAttrs = isLcp ? 'fetchpriority="high" decoding="async"' : 'loading="lazy" decoding="async"';
      const imageHtml = safeImage
        ? `<div class="news-card__image"><img src="${safeImage}" alt="Zdjęcie aktualności" ${imgAttrs}></div>`
        : '';

      // Formatowanie daty (zakładamy format YYYY-MM-DD)
      const dateObj = new Date(item.date);
      const dateStr = isNaN(dateObj.getTime())
        ? escapeHtml(item.date || '')
        : dateObj.toLocaleDateString('pl-PL', { day: 'numeric', month: 'short', year: 'numeric' });

      // Zamiana znaków nowej linii (\n) na znaczniki HTML <br> po uprzedniej sanitizacji
      const escapedContent = item.content ? escapeHtml(item.content) : '';
      const contentHtml = escapedContent.replace(/\r\n|\r|\n/g, '<br>');
      const escapedTitle = item.title ? escapeHtml(item.title) : '';

      let linkHtml = '';
      if (item.link) {
        let href = item.link;
        let target = 'target="_blank"';
        let label = 'Więcej';
        // Jeśli link wygląda jak numer telefonu (cyfry, plus, spacje, myślniki) i nie ma liter
        if ((/^[+\d\s-]+$/.test(item.link) && /\d/.test(item.link)) || item.link.startsWith('tel:')) {
          if (!item.link.startsWith('tel:')) {
            href = 'tel:' + item.link.replace(/\s/g, '');
          }
          target = '';
          label = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.05 12.05 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.05 12.05 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg> Zadzwoń`;
        }
        const safeHref = escapeHtml(resolveNewsAssetUrl(href, false));
        if (safeHref) {
          const rel = target ? 'rel="noopener noreferrer"' : '';
          linkHtml = `<a class="button news-card__cta" href="${safeHref}" ${target} ${rel}>${label}</a>`;
        }
      }

      return `
        <article class="news-card">
          <div class="news-card__header">
            <time datetime="${escapeHtml(item.date || '')}">${dateStr}</time>
          </div>
          ${imageHtml}
          <div class="news-card__body">
            ${escapedTitle ? `<p class="news-card__tagline">${escapedTitle}</p>` : ''}
            <p>${contentHtml}</p>
            ${linkHtml}
          </div>
        </article>
      `;
    };

    const appendItems = (items, isInitial) => {
      const html = items.map((item, idx) => renderNewsCard(item, isInitial && idx === 0)).join('');
      if (isInitial) {
        container.innerHTML = html;
      } else {
        container.insertAdjacentHTML('beforeend', html);
      }
    };

    const fetchNewsPage = (isInitial) => {
      if (isLoading) return;
      isLoading = true;
      setLoadMoreError('');

      if (!isInitial && loadMoreBtn) {
        loadMoreBtn.disabled = true;
        loadMoreBtn.textContent = 'Ładowanie...';
      }

      if (legacyAllItems !== null) {
        const batch = legacyAllItems.slice(nextOffset, nextOffset + PAGE_SIZE);
        if (batch.length > 0) {
          appendItems(batch, false);
          nextOffset += batch.length;
        }
        updateLoadMoreVisibility(nextOffset < legacyAllItems.length);
        isLoading = false;
        return;
      }

      const pageUrl = `${apiUrl}?limit=${PAGE_SIZE}&offset=${nextOffset}`;

      fetch(pageUrl)
        .then(response => {
          return response.text().then(rawText => {
            let parsed = null;
            try {
              parsed = JSON.parse(rawText);
            } catch (e) {
              throw new Error(response.ok ? 'Nieprawidłowa odpowiedź serwera' : `Błąd HTTP ${response.status}`);
            }
            if (!response.ok) {
              throw new Error((parsed && parsed.error) || `Błąd HTTP ${response.status}`);
            }
            return parsed;
          });
        })
        .then(data => {
          if (data && data.error) {
            throw new Error(data.error);
          }

          if (data && typeof data === 'object' && !Array.isArray(data) && Array.isArray(data.items)) {
            const items = data.items;
            if (isInitial && items.length === 0) {
              const loadingText = container.querySelector('.loading-state p');
              if (loadingText) loadingText.textContent = "Brak aktualności do wyświetlenia.";
              updateLoadMoreVisibility(false);
              return;
            }
            if (items.length > 0) {
              appendItems(items, isInitial);
            }
            nextOffset = typeof data.nextOffset === 'number' ? data.nextOffset : (nextOffset + items.length);
            updateLoadMoreVisibility(Boolean(data.hasMore) && items.length > 0);
            return;
          }

          // Kompatybilność wsteczna: gdyby serwer zwrócił płaską tablicę
          let items = Array.isArray(data) ? data : [];
          if (!Array.isArray(data) && typeof data === 'object' && data !== null) {
            items = Object.values(data);
          }

          if (items.length === 0) {
            if (isInitial) {
              const loadingText = container.querySelector('.loading-state p');
              if (loadingText) loadingText.textContent = "Brak aktualności do wyświetlenia.";
            }
            updateLoadMoreVisibility(false);
            return;
          }

          legacyAllItems = items;
          const batch = legacyAllItems.slice(0, PAGE_SIZE);
          appendItems(batch, isInitial);
          nextOffset = batch.length;
          updateLoadMoreVisibility(nextOffset < legacyAllItems.length);
        })
        .catch(error => {
          console.warn("Nie udało się pobrać aktualności:", error);
          if (isInitial) {
            const loadingText = container.querySelector('.loading-state p');
            if (loadingText) {
              loadingText.textContent = `Nie udało się załadować aktualności: ${error.message}`;
            }
            updateLoadMoreVisibility(false);
          } else {
            if (loadMoreBtn) {
              loadMoreBtn.disabled = false;
              loadMoreBtn.textContent = LOAD_MORE_LABEL;
            }
            setLoadMoreError('Nie udało się wczytać kolejnych aktualności. Spróbuj ponownie.');
          }
        })
        .finally(() => {
          isLoading = false;
        });
    };

    if (loadMoreBtn) {
      loadMoreBtn.addEventListener('click', () => {
        fetchNewsPage(false);
      });
    }

    fetchNewsPage(true);
  }

  // --- Nowy kod do wstrzykiwania komponentów ---

  const navEl = document.getElementById("main-nav");
  const footerEl = document.getElementById("main-footer");

  // Funkcja pomocnicza do ustalania ścieżki bazowej
  const getBasePath = () => {
    // Dynamicznie pobierz ścieżkę na podstawie lokalizacji skryptu app.js
    const script = document.querySelector('script[src*="assets/js/app.js"]');
    if (script) {
      const src = script.getAttribute('src');
      return src.split("assets/js/app.js")[0];
    }
    return "";
  };

  // Funkcja do wczytywania i wstawiania HTML
  const loadComponent = (url, element) => {
    if (!element) return;
    fetch(url)
      .then((response) => {
        if (!response.ok) throw new Error("Network response was not ok");
        return response.text();
      })
      .then((data) => {
        // Automatycznie napraw ścieżki relatywne wewnątrz komponentu (dla podstron)
        // Zamienia href="plik" na href="../../plik" jeśli jesteśmy w podkatalogu
        const basePath = getBasePath();
        const adjustedData = data.replace(/(href|src)="(?!(?:https?:\/\/|#|\/|mailto:|tel:))/g, `$1="${basePath}`);
        element.innerHTML = adjustedData;

        // Po załadowaniu komponentów, wykonaj odpowiednie akcje
        if (element.id === "main-nav") {
          setActiveNavLink();
          initMobileNav(); // Inicjalizacja hamburgera po załadowaniu HTML
        }
        if (element.id === "main-footer") {
          // Ponownie wywołaj funkcję do aktualizacji roku w nowo dodanej stopce
          updateYearStamp(); 
        }
      })
      .catch((error) => {
        console.error(`Error loading component from ${url}:`, error);
        element.innerHTML = `<p class="component-error">Błąd ładowania komponentu.</p>`;
      });
  };

  // Funkcja do oznaczania aktywnego linku w nawigacji
  const setActiveNavLink = () => {
    const navLinks = document.querySelectorAll("#main-nav .nav-links a");
    // Normalizacja URL: usuń parametry, index.html i końcowy slash
    const normalize = (url) => url.split(/[?#]/)[0].replace(/\/index\.html$/, "").replace(/\/$/, "");
    const currentUrl = normalize(window.location.href);

    navLinks.forEach((link) => {
      if (normalize(link.href) === currentUrl) {
        link.setAttribute("aria-current", "page");
      }
    });
  };

  // Funkcja obsługująca mobilne menu (Hamburger)
  const initMobileNav = () => {
    const toggleBtn = document.querySelector(".nav-toggle");
    const navLinks = document.querySelector(".nav-links");

    if (!toggleBtn || !navLinks) return;

    toggleBtn.addEventListener("click", function () {
      const isExpanded = toggleBtn.getAttribute("aria-expanded") === "true";
      toggleBtn.setAttribute("aria-expanded", !isExpanded);
      toggleBtn.classList.toggle("active");
      navLinks.classList.toggle("active");
    });

    // Zamknij menu po kliknięciu w link
    navLinks.querySelectorAll("a").forEach(link => {
      link.addEventListener("click", () => {
        toggleBtn.setAttribute("aria-expanded", "false");
        toggleBtn.classList.remove("active");
        navLinks.classList.remove("active");
      });
    });
  };

  // Funkcja obsługująca otwieranie sekcji (accordion) na podstawie hasha w URL
  const handleHashNavigation = () => {
    if (window.location.hash) {
      const targetId = window.location.hash.substring(1);
      const targetElement = document.getElementById(targetId);

      if (targetElement) {
        // Jeśli element jest wewnątrz <details>, otwórz go
        const parentDetails = targetElement.closest('details');
        if (parentDetails) {
          parentDetails.open = true;
        }
        
        // Przewiń do elementu z uwzględnieniem offsetu nawigacji
        setTimeout(() => {
          const nav = document.querySelector("nav");
          const isMobile = window.matchMedia("(max-width: 840px)").matches;
          const offset = (nav && !isMobile) ? nav.offsetHeight + 20 : 20;
          const elementPosition = targetElement.getBoundingClientRect().top;
          const offsetPosition = elementPosition + window.pageYOffset - offset;
          window.scrollTo({ top: offsetPosition, behavior: "smooth" });
        }, 100);
      }
    }
  };

  // --- Obsługa Intro Video na Stronie Głównej ---
  const initIntroVideo = () => {
    const video = document.getElementById("intro-video");
    if (!video) return; // Funkcja odpala się tylko na index.html

    const targetUrl = "pages/aktualnosci/aktualnosci.html";
    
    let redirected = false;
    const redirect = function() {
      if (!redirected) {
        redirected = true;
        window.location.href = targetUrl;
      }
    };

    // 1. Zabezpieczenie na wypadek niezaładowania 
    setTimeout(redirect, 10500);

    // 2. Dynamiczne wcześniejsze zakończenie odtwarzania (0.5s przed końcem) symulujące dawny efekt z YouTube
    video.addEventListener("timeupdate", function() {
      if (video.duration && video.currentTime >= video.duration - 0.5 && !redirected) {
        video.classList.add('is-fading');
        setTimeout(redirect, 300); // Czas płynnego opacity w CSS - 0.3s
      }
    });
    
    // Fallback gwarancyjny
    video.addEventListener("ended", function() {
      if (!redirected) {
        video.classList.add('is-fading');
        setTimeout(redirect, 300);
      }
    });

    // Tap Target Redirect (Wideo działa jak przycisk na mobile i desktop)
    video.addEventListener("click", function() {
      if (!redirected) {
        video.classList.add('is-fading');
        setTimeout(redirect, 200);
      }
    });

    // 3. Próba wymuszenia startu i kontrola restrykcji autoplay w urządzeniach mobilnych
    const playPromise = video.play();
    if (playPromise !== undefined) {
      playPromise.catch(error => {
        console.warn("Autoplay zablokowany bez interakcji z użytkownikiem. Za 10.5 sekundy klient zostanie przekierowany z postera wideo do domyślnych Aktualności. Błąd:", error);
      });
    }
  };

  // --- Koniec nowego kodu ---
  
  document.addEventListener("DOMContentLoaded", function () {
    // Wczytaj nawigację i stopkę
    const basePath = getBasePath();
    loadComponent(basePath + "_nav.html", navEl);
    loadComponent(basePath + "_footer.html", footerEl);

    // Inicjalizuj pozostałe skrypty
    setupAccordion("data-detail-group");
    initGoogleReviews();
    loadNewsFromApi();
    handleHashNavigation();
    initIntroVideo(); // Ładuje skrypt powitalny z wideo jeśli idziemy ze Strony Głównej
  });
})();
