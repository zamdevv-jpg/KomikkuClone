/* ManhwaDex — interaksi ringan tanpa dependensi */
(function () {
    "use strict";

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "";
    const toastRegion = document.getElementById("toast-region");

    function showToast(message) {
        if (!toastRegion || !message) {
            return;
        }

        const toast = document.createElement("div");
        toast.className = "toast";
        toast.innerHTML = '<span class="toast__dot"></span><span></span>';
        toast.lastElementChild.textContent = message;
        toastRegion.appendChild(toast);

        window.setTimeout(function () {
            toast.classList.add("is-leaving");
            window.setTimeout(function () {
                toast.remove();
            }, 220);
        }, 3200);
    }

    window.manhwaDexToast = showToast;

    /* ------------------------------------------------------------ mobile nav */
    const menuToggle = document.querySelector("[data-menu-toggle]");
    const mobilePanel = document.querySelector("[data-mobile-panel]");

    if (menuToggle && mobilePanel) {
        mobilePanel.hidden = false;

        menuToggle.addEventListener("click", function () {
            const isOpen = mobilePanel.classList.toggle("is-open");
            menuToggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
            menuToggle.setAttribute("aria-label", isOpen ? "Tutup menu" : "Buka menu");
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && mobilePanel.classList.contains("is-open")) {
                mobilePanel.classList.remove("is-open");
                menuToggle.setAttribute("aria-expanded", "false");
            }
        });
    }

    /* ----------------------------------------------------------------- tabs */
    document.querySelectorAll("[data-tabs]").forEach(function (tabs) {
        const buttons = Array.from(tabs.querySelectorAll("[data-tab-target]"));
        const panels = Array.from(tabs.querySelectorAll("[data-tab-panel]"));

        buttons.forEach(function (button) {
            button.addEventListener("click", function () {
                buttons.forEach(function (item) {
                    const active = item === button;
                    item.classList.toggle("is-active", active);
                    item.setAttribute("aria-selected", active ? "true" : "false");
                });

                panels.forEach(function (panel) {
                    panel.hidden = panel.id !== button.dataset.tabTarget;
                });
            });
        });
    });

    /* -------------------------------------------------------------- synopsis */
    document.querySelectorAll("[data-expand]").forEach(function (box) {
        const toggle = box.parentElement?.querySelector("[data-expand-toggle]");

        if (!toggle) {
            return;
        }

        if (box.scrollHeight <= 210) {
            box.classList.remove("is-collapsed");
            toggle.hidden = true;

            return;
        }

        toggle.addEventListener("click", function () {
            const collapsed = box.classList.toggle("is-collapsed");
            toggle.textContent = collapsed ? "Selengkapnya" : "Sembunyikan";
        });
    });

    /* -------------------------------------------------------------- bookmark */
    document.querySelectorAll("[data-bookmark-url]").forEach(function (button) {
        button.addEventListener("click", async function () {
            if (button.disabled) {
                return;
            }

            button.disabled = true;

            try {
                const response = await fetch(button.dataset.bookmarkUrl, {
                    method: "POST",
                    headers: {
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": csrfToken,
                    },
                });

                if (!response.ok) {
                    throw new Error("Request failed");
                }

                const data = await response.json();
                const saved = Boolean(data.bookmarked);

                button.classList.toggle("is-active", saved);
                button.dataset.bookmarked = saved ? "true" : "false";
                button.setAttribute("aria-pressed", saved ? "true" : "false");

                const label = button.querySelector("[data-bookmark-label]");
                const iconPath = button.querySelector("svg path");

                if (label) {
                    label.textContent = saved ? "Tersimpan" : "Bookmark";
                }

                if (iconPath) {
                    iconPath.setAttribute("fill", saved ? "currentColor" : "none");
                }

                showToast(data.message || "Bookmark diperbarui.");
            } catch (error) {
                showToast("Gagal memperbarui bookmark. Coba lagi.");
            } finally {
                button.disabled = false;
            }
        });
    });

    /* ----------------------------------------------------------------- reader */
    /* -------------------------------------------------------------------- like */
    document.querySelectorAll("[data-like-url]").forEach(function (button) {
        button.addEventListener("click", async function () {
            if (button.disabled) {
                return;
            }

            button.disabled = true;

            try {
                const response = await fetch(button.dataset.likeUrl, {
                    method: "POST",
                    headers: {
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": csrfToken,
                    },
                });

                if (!response.ok) {
                    throw new Error("Request failed");
                }

                const data = await response.json();
                const liked = Boolean(data.liked);

                button.classList.toggle("is-active", liked);
                button.dataset.liked = liked ? "true" : "false";
                button.setAttribute("aria-pressed", liked ? "true" : "false");

                const label = button.querySelector("[data-like-label]");
                const iconPath = button.querySelector("svg path");
                const counter = document.querySelector("[data-like-count]");

                if (label) {
                    label.textContent = liked ? "Disukai" : "Suka";
                }

                if (iconPath) {
                    iconPath.setAttribute("fill", liked ? "currentColor" : "none");
                }

                if (counter) {
                    counter.textContent = data.likes_label ?? String(data.likes_count ?? "");
                }

                showToast(data.message || "Suka diperbarui.");
            } catch (error) {
                showToast("Gagal memperbarui suka. Coba lagi.");
            } finally {
                button.disabled = false;
            }
        });
    });

    /* ---------------------------------------------------------------- comments */
    document.querySelectorAll("[data-comments]").forEach(initComments);

    function initComments(root) {
        const form = root.querySelector("[data-comment-form]");
        const list = root.querySelector("[data-comment-list]");
        const count = root.querySelector("[data-comment-count]");
        const empty = root.querySelector("[data-comment-empty]");

        if (!list) {
            return;
        }

        let parentId = null;

        function setReply(id, name) {
            parentId = id;
            const chip = form?.querySelector("[data-reply-chip]");
            const nameNode = form?.querySelector("[data-reply-name]");
            const input = form?.querySelector("[data-comment-input]");

            if (!chip) {
                return;
            }

            chip.hidden = !id;

            if (nameNode) {
                nameNode.textContent = name || "";
            }

            if (id && input) {
                input.focus();
                input.placeholder = "Balas " + (name || "komentar") + "...";
            } else if (input) {
                input.placeholder = "Tulis komentar, teori, atau reaksi Anda...";
            }
        }

        list.addEventListener("click", async function (event) {
            const reply = event.target.closest("[data-reply-to]");

            if (reply) {
                setReply(reply.dataset.replyTo, reply.dataset.replyName);
                return;
            }

            const cancel = event.target.closest("[data-reply-cancel]");

            if (cancel) {
                setReply(null);
                return;
            }

            const remove = event.target.closest("[data-delete-url]");

            if (!remove) {
                return;
            }

            if (!window.confirm("Hapus komentar ini?")) {
                return;
            }

            remove.disabled = true;

            try {
                const response = await fetch(remove.dataset.deleteUrl, {
                    method: "DELETE",
                    headers: {
                        "Accept": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": csrfToken,
                    },
                });

                if (!response.ok) {
                    throw new Error("Request failed");
                }

                const data = await response.json();
                remove.closest("[data-comment-id]")?.remove();

                if (count) {
                    count.textContent = String(data.count ?? count.textContent);
                }

                if (list.querySelectorAll("[data-comment-id]").length === 0 && empty) {
                    empty.hidden = false;
                }

                showToast(data.message || "Komentar dihapus.");
            } catch (error) {
                remove.disabled = false;
                showToast("Gagal menghapus komentar. Coba lagi.");
            }
        });

        if (!form) {
            return;
        }

        form.querySelector("[data-reply-cancel]")?.addEventListener("click", function () {
            setReply(null);
        });

        const input = form.querySelector("[data-comment-input]");
        const submit = form.querySelector("[data-comment-submit]");
        const hint = form.querySelector("[data-comment-hint]");
        const defaultHint = hint ? hint.textContent : "";

        input?.addEventListener("input", function () {
            if (hint) {
                hint.textContent = input.value.length + " / 1000 karakter";
            }
        });

        form.addEventListener("submit", async function (event) {
            event.preventDefault();

            const body = (input?.value || "").trim();

            if (body.length < 2) {
                showToast("Komentar minimal 2 karakter.");
                return;
            }

            if (submit) {
                submit.disabled = true;
                submit.textContent = "Mengirim...";
            }

            try {
                const response = await fetch(root.dataset.storeUrl, {
                    method: "POST",
                    headers: {
                        "Accept": "application/json",
                        "Content-Type": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-CSRF-TOKEN": csrfToken,
                    },
                    body: JSON.stringify({
                        body: body,
                        chapter_id: root.dataset.chapterId || null,
                        parent_id: parentId,
                    }),
                });

                const data = await response.json().catch(function () {
                    return {};
                });

                if (!response.ok) {
                    throw new Error(data.message || (data.errors && Object.values(data.errors)[0]?.[0]) || "Gagal mengirim komentar.");
                }

                if (parentId) {
                    const target = root.querySelector('[data-comment-id="' + parentId + '"] [data-replies]');

                    if (target) {
                        target.insertAdjacentHTML("beforeend", data.html);
                    } else {
                        list.insertAdjacentHTML("afterbegin", data.html);
                    }
                } else {
                    list.insertAdjacentHTML("afterbegin", data.html);
                }

                if (empty) {
                    empty.hidden = true;
                }

                if (count) {
                    count.textContent = String(data.count ?? count.textContent);
                }

                form.reset();
                setReply(null);

                if (hint) {
                    hint.textContent = defaultHint;
                }

                showToast(data.message || "Komentar terkirim.");
            } catch (error) {
                showToast(error.message || "Gagal mengirim komentar.");
            } finally {
                if (submit) {
                    submit.disabled = false;
                    submit.textContent = "Kirim komentar";
                }
            }
        });
    }

    /* --------------------------------------------------------------- settings */
    const avatarInput = document.querySelector('input[name="avatar"]');

    if (avatarInput) {
        avatarInput.addEventListener("change", function () {
            const file = avatarInput.files && avatarInput.files[0];

            if (!file) {
                return;
            }

            const avatar = document.querySelector(".settings-avatar-row .avatar");

            if (!avatar) {
                return;
            }

            const reader = new FileReader();

            reader.addEventListener("load", function () {
                let image = avatar.querySelector("img");

                if (!image) {
                    image = document.createElement("img");
                    image.alt = "";
                    avatar.prepend(image);
                }

                image.src = String(reader.result);
            });

            reader.readAsDataURL(file);
        });
    }

    const reader = document.querySelector("[data-reader]");

    if (reader) {
        initReader(reader);
    }

    function initReader(root) {
        const pages = Array.from(root.querySelectorAll("[data-page]"));
        const totalPages = Number(root.dataset.totalPages || pages.length || 0);
        const progressBar = document.querySelector("[data-read-progress]");
        const pageLabel = document.querySelector("[data-page-label]");
        const saveState = document.querySelector("[data-save-state]");
        const authenticated = root.dataset.authenticated === "true";
        const progressUrl = root.dataset.progressUrl;
        const comicId = root.dataset.comicId;
        const chapterId = root.dataset.chapterId;
        const previousUrl = root.dataset.prevUrl || "";
        const nextUrl = root.dataset.nextUrl || "";

        let currentPage = 1;
        let lastSavedPage = Number(root.dataset.savedPage || 1);
        let saveTimer = null;
        let saveStateTimer = null;

        const widthModes = ["fit", "wide", "original"];
        const widthToggle = document.querySelector("[data-width-toggle]");
        const storedWidth = window.localStorage.getItem("manhwadex:reader-width");
        let widthIndex = Math.max(0, widthModes.indexOf(storedWidth || "fit"));

        function applyWidth() {
            widthModes.forEach(function (mode) {
                root.classList.remove("reader--" + mode);
            });
            root.classList.add("reader--" + widthModes[widthIndex]);

            if (widthToggle) {
                widthToggle.title = "Lebar gambar: " + ["Pas layar", "Lebar", "Ukuran asli"][widthIndex];
            }
        }

        applyWidth();

        function pageElement(number) {
            return pages.find(function (page) {
                return Number(page.dataset.page) === number;
            });
        }

        function scrollToPage(number, smooth) {
            const target = pageElement(number);

            if (!target) {
                return;
            }

            const top = target.getBoundingClientRect().top + window.scrollY - 64;
            window.scrollTo({ top: Math.max(0, top), behavior: smooth ? "smooth" : "auto" });
        }

        function pageFromScroll() {
            if (pages.length === 0) {
                return 1;
            }

            const marker = window.scrollY + window.innerHeight * 0.45;
            let result = 1;

            for (const page of pages) {
                const top = page.getBoundingClientRect().top + window.scrollY;

                if (top <= marker) {
                    result = Number(page.dataset.page);
                } else {
                    break;
                }
            }

            return result;
        }

        function setSaveState(message) {
            if (!saveState) {
                return;
            }

            saveState.textContent = message;
            window.clearTimeout(saveStateTimer);
            saveStateTimer = window.setTimeout(function () {
                saveState.textContent = "Progres tersimpan otomatis";
            }, 2600);
        }

        function saveProgress(page, completed) {
            if (!authenticated || !progressUrl) {
                return;
            }

            fetch(progressUrl, {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN": csrfToken,
                },
                body: JSON.stringify({
                    comic_id: comicId,
                    chapter_id: chapterId,
                    page: page,
                    total_pages: totalPages,
                    completed: completed ? 1 : 0,
                }),
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error("Gagal menyimpan");
                    }

                    lastSavedPage = page;
                    setSaveState("Tersimpan di halaman " + page);
                })
                .catch(function () {
                    if (saveState) {
                        saveState.textContent = "Gagal menyimpan progres";
                    }
                });
        }

        function queueSave(page, completed) {
            if (!authenticated) {
                return;
            }

            window.clearTimeout(saveTimer);
            saveTimer = window.setTimeout(function () {
                saveProgress(page, completed);
            }, 1100);
        }

        let ticking = false;

        function onScroll() {
            if (ticking) {
                return;
            }

            ticking = true;

            window.requestAnimationFrame(function () {
                ticking = false;

                const scrollable = document.documentElement.scrollHeight - window.innerHeight;
                const percent = scrollable > 0 ? Math.min(100, Math.max(0, (window.scrollY / scrollable) * 100)) : 0;

                if (progressBar) {
                    progressBar.style.width = percent + "%";
                }

                const page = pageFromScroll();

                if (page !== currentPage) {
                    currentPage = page;

                    if (pageLabel) {
                        pageLabel.textContent = "Halaman " + currentPage + " / " + totalPages;
                    }

                    queueSave(currentPage, currentPage >= totalPages);
                }
            });
        }

        window.addEventListener("scroll", onScroll, { passive: true });

        if (widthToggle) {
            widthToggle.addEventListener("click", function () {
                widthIndex = (widthIndex + 1) % widthModes.length;
                window.localStorage.setItem("manhwadex:reader-width", widthModes[widthIndex]);
                applyWidth();
            });
        }

        const chapterSelect = document.querySelector("[data-chapter-select]");

        if (chapterSelect) {
            chapterSelect.addEventListener("change", function () {
                if (chapterSelect.value) {
                    window.location.href = chapterSelect.value;
                }
            });
        }

        const resumeButton = document.querySelector("[data-resume]");

        if (resumeButton) {
            resumeButton.addEventListener("click", function () {
                scrollToPage(lastSavedPage, true);
                document.querySelector(".resume-bar")?.remove();
            });
        }

        document.addEventListener("keydown", function (event) {
            const tag = (event.target.tagName || "").toLowerCase();

            if (["input", "select", "textarea"].includes(tag) || event.metaKey || event.ctrlKey || event.altKey) {
                return;
            }

            if (event.key === "ArrowLeft" && previousUrl) {
                window.location.href = previousUrl;
            } else if (event.key === "ArrowRight" && nextUrl) {
                window.location.href = nextUrl;
            } else if (event.key.toLowerCase() === "f") {
                widthIndex = (widthIndex + 1) % widthModes.length;
                window.localStorage.setItem("manhwadex:reader-width", widthModes[widthIndex]);
                applyWidth();
            }
        });

        pages.forEach(function (page) {
            const image = page.querySelector("img");

            if (!image) {
                return;
            }

            image.addEventListener("error", function () {
                page.classList.add("is-broken");

                if (page.querySelector("[data-retry-image]")) {
                    return;
                }

                const retry = document.createElement("button");
                retry.type = "button";
                retry.className = "button button--ghost button--sm";
                retry.dataset.retryImage = "";
                retry.textContent = "Muat ulang gambar";
                retry.addEventListener("click", function () {
                    page.classList.remove("is-broken");
                    retry.remove();

                    try {
                        const url = new URL(image.src);
                        url.searchParams.set("retry", String(Date.now()));
                        image.src = url.href;
                    } catch (error) {
                        image.src = image.src;
                    }
                });

                page.appendChild(retry);
            });
        });

        const requestedPage = Number(new URLSearchParams(window.location.search).get("page") || 0);

        if (requestedPage > 1) {
            scrollToPage(requestedPage, false);
            window.addEventListener("load", function () {
                scrollToPage(requestedPage, false);
            });
        }

        if (totalPages > 0) {
            onScroll();
        }
    }

    /* --------------------------------------------------------------- scroller */
    document.querySelectorAll("[data-scroller]").forEach(function (scroller) {
        let isDown = false;
        let startX = 0;
        let startScroll = 0;

        scroller.addEventListener("pointerdown", function (event) {
            if (event.pointerType !== "mouse") {
                return;
            }

            isDown = true;
            startX = event.clientX;
            startScroll = scroller.scrollLeft;
        });

        scroller.addEventListener("pointermove", function (event) {
            if (!isDown) {
                return;
            }

            const delta = event.clientX - startX;

            if (Math.abs(delta) > 6) {
                scroller.scrollLeft = startScroll - delta;
            }
        });

        ["pointerup", "pointerleave", "pointercancel"].forEach(function (name) {
            scroller.addEventListener(name, function () {
                isDown = false;
            });
        });
    });
})();
