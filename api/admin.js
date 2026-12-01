(function () {
  function loadNews(data) {
    if (!data || typeof data !== "object") return;

    var idEl = document.getElementById("id");
    var dateEl = document.getElementById("date");
    var titleEl = document.getElementById("title");
    var contentEl = document.getElementById("content");
    var imageEl = document.getElementById("image");
    var linkEl = document.getElementById("link");
    var formTitleEl = document.getElementById("formTitle");
    var submitBtnEl = document.getElementById("submitBtn");
    var deleteFormEl = document.getElementById("deleteForm");
    var deleteIdEl = document.getElementById("delete_id");

    if (idEl) idEl.value = data.id || "";
    if (dateEl) dateEl.value = data.date || "";
    if (titleEl) titleEl.value = data.title || "";
    if (contentEl) contentEl.value = data.content || "";
    if (imageEl) imageEl.value = data.image || "";
    if (linkEl) linkEl.value = data.link || "";

    if (formTitleEl) formTitleEl.textContent = "Edytuj wpis (ID: " + data.id + ")";
    if (submitBtnEl) submitBtnEl.textContent = "Zapisz zmiany";

    if (deleteFormEl) deleteFormEl.style.display = "block";
    if (deleteIdEl) deleteIdEl.value = data.id || "";

    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function resetForm() {
    var formEl = document.getElementById("newsForm");
    if (formEl) formEl.reset();

    var idEl = document.getElementById("id");
    var dateEl = document.getElementById("date");
    var titleEl = document.getElementById("title");
    var contentEl = document.getElementById("content");
    var imageEl = document.getElementById("image");
    var linkEl = document.getElementById("link");
    var formTitleEl = document.getElementById("formTitle");
    var submitBtnEl = document.getElementById("submitBtn");
    var deleteFormEl = document.getElementById("deleteForm");
    var deleteIdEl = document.getElementById("delete_id");

    if (idEl) idEl.value = "";
    if (dateEl) dateEl.value = new Date().toISOString().split("T")[0];
    if (titleEl) titleEl.value = "";
    if (contentEl) contentEl.value = "";
    if (imageEl) imageEl.value = "";
    if (linkEl) linkEl.value = "";

    if (formTitleEl) formTitleEl.textContent = "Dodaj nową aktualność";
    if (submitBtnEl) submitBtnEl.textContent = "Opublikuj";
    if (deleteFormEl) deleteFormEl.style.display = "none";
    if (deleteIdEl) deleteIdEl.value = "";
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".news-item[data-news]").forEach(function (el) {
      el.addEventListener("click", function () {
        try {
          var payload = JSON.parse(el.getAttribute("data-news") || "{}");
          loadNews(payload);
        } catch (err) {
          console.error("Nie udało się odczytać danych wpisu:", err);
        }
      });
    });

    var resetBtn = document.getElementById("resetBtn");
    if (resetBtn) {
      resetBtn.addEventListener("click", resetForm);
    }

    var deleteForm = document.getElementById("deleteForm");
    if (deleteForm) {
      deleteForm.addEventListener("submit", function (event) {
        if (!window.confirm("Czy na pewno usunąć ten wpis?")) {
          event.preventDefault();
        }
      });
    }
  });
})();
