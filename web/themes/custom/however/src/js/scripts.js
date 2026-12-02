(function (Drupal, once) {
  Drupal.behaviors.howeverSplide = {
    attach: function (context) {
      once('however-image-carousel', '.splide--image-carousel', context).forEach(function (el) {
        new Splide(el, {
          type: 'loop',
          arrows: true,
          pagination: true,
          accessibility: true,
        }).mount();
      });

      once('however-content-carousel', '.block-inline-blockcontent-carousel', context).forEach(function (el) {
        new Splide(el, {
          type: 'loop',
          perPage: 4,
          arrows: true,
          pagination: false,
          accessibility: true,
          breakpoints: {
            1024: { perPage: 2 },
            640:  { perPage: 1 },
          },
        }).mount();
      });
    },
  };

  /**
   * Page facsimile viewer.
   *
   * Opens a page facsimile in a modal dialog with previous and next buttons
   * that are always visible, sit outside the image, and stop at the first and
   * last page (no wrapping). Arrow keys and horizontal swipes follow the same
   * limits; Escape, the Close button, or a click on the backdrop closes it.
   * Each facsimile field is its own set of pages. Without JavaScript, the
   * thumbnail links still open the full-size image.
   */
  const facsimileViewer = {
    dialog: null,
    pages: [],
    index: 0,
    opener: null,

    build() {
      const dialog = document.createElement("dialog");
      dialog.className = "facsimile-viewer";
      dialog.setAttribute("aria-label", Drupal.t("Page facsimile viewer"));
      dialog.innerHTML = `
        <div class="facsimile-viewer__bar">
          <p class="facsimile-viewer__status" aria-live="polite"></p>
          <button type="button" class="facsimile-viewer__close">${Drupal.t("Close")}</button>
        </div>
        <div class="facsimile-viewer__stage">
          <button type="button" class="facsimile-viewer__nav facsimile-viewer__prev">
            <span aria-hidden="true">&lsaquo;</span> ${Drupal.t("Previous")}
          </button>
          <figure class="facsimile-viewer__figure">
            <img class="facsimile-viewer__image" alt="">
            <figcaption class="facsimile-viewer__caption"></figcaption>
          </figure>
          <button type="button" class="facsimile-viewer__nav facsimile-viewer__next">
            ${Drupal.t("Next")} <span aria-hidden="true">&rsaquo;</span>
          </button>
        </div>`;
      document.body.appendChild(dialog);

      dialog.querySelector(".facsimile-viewer__close").addEventListener("click", () => dialog.close());
      dialog.querySelector(".facsimile-viewer__prev").addEventListener("click", () => this.show(this.index - 1));
      dialog.querySelector(".facsimile-viewer__next").addEventListener("click", () => this.show(this.index + 1));

      // The dialog fills the screen, so a click on its empty dark area (not on
      // the image, caption, or a button) closes it.
      dialog.addEventListener("click", (e) => {
        if (e.target === dialog || e.target.matches(".facsimile-viewer__stage, .facsimile-viewer__figure, .facsimile-viewer__bar")) {
          dialog.close();
        }
      });

      dialog.addEventListener("keydown", (e) => {
        if (e.key === "ArrowLeft") {
          e.preventDefault();
          this.show(this.index - 1);
        }
        else if (e.key === "ArrowRight") {
          e.preventDefault();
          this.show(this.index + 1);
        }
      });

      // Horizontal swipe on touch screens.
      let startX = null;
      let startY = null;
      const stage = dialog.querySelector(".facsimile-viewer__stage");
      stage.addEventListener("touchstart", (e) => {
        startX = e.changedTouches[0].clientX;
        startY = e.changedTouches[0].clientY;
      }, { passive: true });
      stage.addEventListener("touchend", (e) => {
        if (startX === null) {
          return;
        }
        const dx = e.changedTouches[0].clientX - startX;
        const dy = e.changedTouches[0].clientY - startY;
        startX = null;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) {
          this.show(this.index + (dx < 0 ? 1 : -1));
        }
      });

      // Return focus to the thumbnail that opened the viewer.
      dialog.addEventListener("close", () => {
        document.documentElement.classList.remove("facsimile-viewer-open");
        this.opener?.focus();
      });

      this.dialog = dialog;
    },

    open(pages, index, opener) {
      if (!this.dialog) {
        this.build();
      }
      this.pages = pages;
      this.opener = opener;
      document.documentElement.classList.add("facsimile-viewer-open");
      this.dialog.showModal();
      this.show(index);
    },

    show(index) {
      if (index < 0 || index >= this.pages.length) {
        return;
      }
      this.index = index;
      const page = this.pages[index];
      const image = this.dialog.querySelector(".facsimile-viewer__image");
      const prev = this.dialog.querySelector(".facsimile-viewer__prev");
      const next = this.dialog.querySelector(".facsimile-viewer__next");

      image.src = page.src;
      image.alt = page.alt;
      this.dialog.querySelector(".facsimile-viewer__caption").textContent = page.alt;
      this.dialog.querySelector(".facsimile-viewer__status").textContent = Drupal.t("Page @current of @total", {
        "@current": index + 1,
        "@total": this.pages.length,
      });

      const atStart = index === 0;
      const atEnd = index === this.pages.length - 1;
      // Keep focus on a usable control when the focused button becomes disabled.
      if ((atStart && document.activeElement === prev) || (atEnd && document.activeElement === next)) {
        (atStart ? next : prev).focus();
      }
      prev.disabled = atStart;
      next.disabled = atEnd;
      if (atStart && atEnd) {
        this.dialog.querySelector(".facsimile-viewer__close").focus();
      }
    },
  };

  Drupal.behaviors.howeverFacsimileViewer = {
    attach(context) {
      once("however-facsimile-viewer", ".field--name-field-journal-page-images-media", context).forEach((field) => {
        const links = Array.from(field.querySelectorAll(".field__item > a[href]"));
        const pages = links.map((link) => ({
          src: link.href,
          alt: link.querySelector("img")?.alt || "",
        }));
        links.forEach((link, index) => {
          link.addEventListener("click", (e) => {
            // Let modified clicks (new tab, new window) behave as normal links.
            if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
              return;
            }
            e.preventDefault();
            facsimileViewer.open(pages, index, link);
          });
        });
      });
    },
  };

  Drupal.behaviors.customScripts = {
    attach: function (context, settings) {
      const setMobileMenuBodyClass = () => {
        const isOpen = document
          .getElementById("mobile-navigation")
          ?.classList.contains("active");
        document.body.classList.toggle("mobile-menu-open", Boolean(isOpen));
      };

      // Mobile menu functionality
      document
        .querySelectorAll(".mobile-menu-icon > a", context)
        .forEach((item) => {
          item.addEventListener("click", function (e) {
            e.preventDefault();
            this.classList.toggle("active");
            this.classList.toggle("inactive");
            document
              .getElementById("mobile-navigation")
              ?.classList.toggle("active");
            setMobileMenuBodyClass();
          });
        });

      // Close modal
      document.querySelectorAll(".close-modal", context).forEach((item) => {
        item.addEventListener("click", function () {
          document
            .querySelectorAll(".mobile-menu-icon > a", context)
            .forEach((menuItem) => {
              menuItem.classList.toggle("active");
              menuItem.classList.toggle("inactive");
            });
          document
            .getElementById("mobile-navigation")
            ?.classList.toggle("active");
          setMobileMenuBodyClass();
        });
      });

      // Issue tabs
      document.querySelectorAll(".issue-tabs a.tab", context).forEach((tab) => {
        tab.addEventListener("click", function (e) {
          e.preventDefault();
          document
            .querySelector(".issue-tabs a.active", context)
            ?.classList.remove("active");
          this.classList.add("active");

          let tabBody = document.querySelector(
            this.getAttribute("href"),
            context
          );
          document
            .querySelector(".tab-body.active", context)
            ?.classList.remove("active");
          tabBody?.classList.add("active");
        });
      });
    },
  };
})(Drupal, once);

/**
 * Legacy content fixes for migrated HTML.
 */
document.addEventListener("DOMContentLoaded", function () {
  /**
   * Fix legacy spacer GIFs used for indentation.
   *
   * Selects all <img> elements with src="0.gif", reads their width and hspace
   * attributes, and converts them to margin-left spacing while hiding the image.
   * This preserves the original indentation visually.
   */
  const spacerImages = document.querySelectorAll('img[src="0.gif"]');

  spacerImages.forEach(function (img) {
    const widthAttr = img.getAttribute("width");
    const hspaceAttr = img.getAttribute("hspace");

    const width = parseInt(widthAttr, 10) || 0;
    const hspace = parseInt(hspaceAttr, 10) || 0;
    const totalIndent = width + hspace;

    img.style.marginLeft = totalIndent + "px";
    img.style.marginRight = "0";
    img.style.width = "0";
    img.style.height = "0";
    img.style.pointerEvents = "none";
  });

  /**
   * Fix relative image paths missing leading slash.
   *
   * Converts src="images/..." to src="/images/..." so paths resolve
   * correctly from any URL depth.
   */
  const relativeImages = document.querySelectorAll('img[src^="images/"]');

  relativeImages.forEach(function (img) {
    img.setAttribute("src", "/" + img.getAttribute("src"));
  });
});
