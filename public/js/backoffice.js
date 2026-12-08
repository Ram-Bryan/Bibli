document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.add('js-enabled');

    /* ---------- Recherche différée sans rechargement de page ---------- */
    document.querySelectorAll('[data-debounce-search]').forEach(function (input) {
        var form = input.form;
        var results = document.querySelector('[data-search-results]');
        var status = document.querySelector('[data-search-status]');
        if (!form || form.method.toLowerCase() !== 'get' || !results) return;

        var delai = parseInt(input.dataset.debounceSearch, 10) || 400;
        var minuteur = null;
        var numeroRequete = 0;
        var requeteActive = null;

        var lancerRecherche = function () {
            var url = new URL(form.action, window.location.href);
            url.search = new URLSearchParams(new FormData(form)).toString();
            url.searchParams.delete('page');

            numeroRequete++;
            var numeroCourant = numeroRequete;
            if (requeteActive) requeteActive.abort();
            requeteActive = typeof AbortController === 'function' ? new AbortController() : null;
            results.setAttribute('aria-busy', 'true');
            if (status) status.textContent = 'Recherche en cours…';

            var options = { headers: { 'X-Requested-With': 'XMLHttpRequest' } };
            if (requeteActive) options.signal = requeteActive.signal;

            fetch(url.toString(), options)
                .then(function (response) {
                    if (!response.ok) throw new Error('La recherche a échoué.');
                    return response.text();
                })
                .then(function (html) {
                    if (numeroCourant !== numeroRequete) return;
                    var documentReponse = new DOMParser().parseFromString(html, 'text/html');
                    var nouveauxResultats = documentReponse.querySelector('[data-search-results]');
                    if (!nouveauxResultats) throw new Error('Résultats introuvables.');

                    results.replaceWith(nouveauxResultats);
                    results = nouveauxResultats;
                    window.history.replaceState(null, '', url.toString());
                    if (status) status.textContent = 'Résultats actualisés.';
                })
                .catch(function (erreur) {
                    if (erreur.name !== 'AbortError' && numeroCourant === numeroRequete && status) {
                        status.textContent = 'La recherche n’a pas pu aboutir. Vous pouvez réessayer ou utiliser le bouton Filtrer.';
                    }
                })
                .then(function () {
                    if (numeroCourant === numeroRequete) {
                        results.setAttribute('aria-busy', 'false');
                        requeteActive = null;
                    }
                });
        };

        input.addEventListener('input', function () {
            window.clearTimeout(minuteur);
            numeroRequete++;
            if (requeteActive) requeteActive.abort();
            results.setAttribute('aria-busy', 'false');
            if (status) status.textContent = '';
            minuteur = window.setTimeout(lancerRecherche, delai);
        });

        form.addEventListener('submit', function () {
            window.clearTimeout(minuteur);
            numeroRequete++;
            if (requeteActive) requeteActive.abort();
        });
    });

    /* ---------- Menu latéral mobile ---------- */
    var sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    var sidebarClose = document.querySelector('[data-sidebar-close]');
    var setSidebar = function (open) {
        document.body.classList.toggle('sidebar-open', open);
        if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (sidebarClose) sidebarClose.hidden = !open;
    };
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            setSidebar(!document.body.classList.contains('sidebar-open'));
        });
    }
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function () { setSidebar(false); });
    }
    document.querySelectorAll('.sidebar-nav .nav-link').forEach(function (lien) {
        lien.addEventListener('click', function () { setSidebar(false); });
    });

    /* ---------- Menu utilisateur ---------- */
    var userMenu = document.querySelector('[data-user-menu]');
    var userToggle = document.querySelector('[data-user-toggle]');
    if (userMenu && userToggle) {
        var setUserMenu = function (open) {
            userMenu.classList.toggle('open', open);
            userToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        userToggle.addEventListener('click', function (event) {
            event.stopPropagation();
            setUserMenu(!userMenu.classList.contains('open'));
        });
        document.addEventListener('click', function (event) {
            if (!userMenu.contains(event.target)) setUserMenu(false);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        setSidebar(false);
        if (userMenu) {
            userMenu.classList.remove('open');
            if (userToggle) userToggle.setAttribute('aria-expanded', 'false');
        }
    });

    /* ---------- Messages ---------- */
    document.querySelectorAll('[data-dismiss-alert]').forEach(function (button) {
        button.addEventListener('click', function () {
            var alert = button.closest('.alert');
            if (!alert) return;
            alert.style.transition = 'opacity 150ms ease, transform 150ms ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-4px)';
            window.setTimeout(function () { alert.remove(); }, 160);
        });
    });

    document.querySelectorAll('.alert--success').forEach(function (alert) {
        window.setTimeout(function () {
            if (!alert.isConnected) return;
            alert.style.transition = 'opacity 200ms ease, transform 200ms ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-4px)';
            window.setTimeout(function () { alert.remove(); }, 210);
        }, 8000);
    });

    /* ---------- Rôles : bouton d'enregistrement contextuel ---------- */
    var mettreAJourRole = function (select) {
        var form = select.closest('[data-role-form]');
        var button = form ? form.querySelector('.role-save') : null;
        if (!button) return;

        var changed = select.value !== select.dataset.initialValue;
        button.classList.toggle('role-changed', changed);
    };

    document.querySelectorAll('[data-role-form] [data-initial-value]').forEach(function (select) {
        mettreAJourRole(select);
    });
    document.addEventListener('change', function (event) {
        var select = event.target.closest ? event.target.closest('[data-role-form] [data-initial-value]') : null;
        if (select) mettreAJourRole(select);
    });

    /* ---------- Confirmation avant action destructive ---------- */
    var dialog = document.getElementById('confirm-dialog');
    var dialogTitle = document.getElementById('confirm-dialog-title');
    var dialogBody = document.getElementById('confirm-dialog-body');
    var dialogAccept = dialog ? dialog.querySelector('[data-confirm-accept]') : null;
    var dialogCancel = dialog ? dialog.querySelector('[data-confirm-cancel]') : null;
    var formEnAttente = null;

    var fermerDialog = function () {
        if (!dialog) return;
        if (typeof dialog.close === 'function') dialog.close();
        else dialog.removeAttribute('open');
        formEnAttente = null;
    };

    if (dialog && dialogAccept) {
        dialogAccept.addEventListener('click', function () {
            var form = formEnAttente;
            formEnAttente = null;
            if (typeof dialog.close === 'function') dialog.close();
            else dialog.removeAttribute('open');
            if (form) form.submit();
        });
        if (dialogCancel) dialogCancel.addEventListener('click', fermerDialog);
        dialog.addEventListener('cancel', function (event) {
            event.preventDefault();
            fermerDialog();
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches || !form.matches('form[data-confirm]') || !dialog || form.dataset.confirme === '1') return;
        event.preventDefault();
        formEnAttente = form;
        if (dialogTitle) dialogTitle.textContent = form.dataset.confirmTitle || 'Confirmer l’action';
        if (dialogBody) dialogBody.textContent = form.dataset.confirmMessage || 'Cette action est irréversible.';
        if (dialogAccept) dialogAccept.textContent = form.dataset.confirmButton || 'Confirmer';
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else dialog.setAttribute('open', 'open');
    });

    /* ---------- Anti double envoi ---------- */
    document.querySelectorAll('form[data-submit-label]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;
            var button = form.querySelector('button[type="submit"]');
            if (!button) return;
            button.disabled = true;
            var icon = button.querySelector('.material-symbols-outlined');
            if (icon) icon.textContent = 'progress_activity';
            var label = button.querySelector('[data-submit-text]');
            if (label) {
                label.textContent = form.dataset.submitLabel || 'Enregistrement…';
            } else if (!icon) {
                button.textContent = form.dataset.submitLabel || 'Enregistrement…';
            }
        });
    });

    /* ---------- Catégorie personnalisée (livre) ---------- */
    document.querySelectorAll('[data-category-select]').forEach(function (select) {
        var grid = select.closest('.form-grid') || select.closest('form');
        var wrapper = grid ? grid.querySelector('[data-custom-category]') : null;
        if (!wrapper) return;
        var input = wrapper.querySelector('input');
        var update = function () {
            var visible = select.value === '__nouvelle__';
            wrapper.hidden = !visible;
            if (input) {
                input.disabled = !visible;
                input.required = visible;
                input.placeholder = visible
                    ? 'Saisir une nouvelle catégorie'
                    : 'Choisissez « Nouvelle catégorie… » pour en créer une';
            }
            if (visible && document.activeElement === select && input) input.focus();
            if (!visible && input) input.value = '';
        };
        select.addEventListener('change', update);
        update();
    });

    /* ---------- Sélecteur de livres (nouvel emprunt) ---------- */
    var clientSearch = document.querySelector('[data-client-search]');
    var clientSelect = document.querySelector('[data-client-select]');
    var clientCount = document.querySelector('[data-client-count]');
    if (clientSearch && clientSelect) {
        var normaliserTexte = function (texte) {
            return texte.toLocaleLowerCase('fr').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        };
        var filtrerClients = function () {
            var terme = normaliserTexte(clientSearch.value.trim());
            var visibles = 0;
            Array.prototype.forEach.call(clientSelect.options, function (option) {
                if (!option.value) return;
                var correspond = normaliserTexte(option.dataset.search || option.textContent).indexOf(terme) !== -1;
                option.hidden = !correspond;
                if (correspond) visibles++;
            });
            if (clientCount) {
                clientCount.textContent = visibles
                    ? visibles + ' client' + (visibles > 1 ? 's' : '') + ' trouvé' + (visibles > 1 ? 's' : '')
                    : 'Aucun client correspondant';
            }
        };
        clientSearch.addEventListener('input', filtrerClients);
    }

    var picker = document.querySelector('[data-book-picker]');
    if (picker) {
        var search = picker.querySelector('[data-book-search]');
        var options = Array.prototype.slice.call(picker.querySelectorAll('[data-book-option]'));
        var count = picker.querySelector('[data-picker-count]');
        var selectedCount = document.querySelector('[data-selected-count]');
        var quotaBar = document.querySelector('[data-quota-bar]');
        var quotaText = document.querySelector('[data-quota-text]');
        var maxBooks = Number(picker.dataset.maxBooks || 3);
        var formulaire = picker.closest('form');
        var boutonEnvoi = formulaire ? formulaire.querySelector('button[type="submit"]') : null;

        var refreshSelection = function () {
            var checked = picker.querySelectorAll('input[type="checkbox"]:checked').length;
            if (selectedCount) selectedCount.textContent = String(checked);
            if (quotaText) quotaText.textContent = checked + ' / ' + maxBooks + ' ouvrage' + (maxBooks > 1 ? 's' : '');
            if (boutonEnvoi) boutonEnvoi.disabled = checked === 0;
            if (quotaBar) {
                quotaBar.style.width = Math.min(100, (checked / Math.max(1, maxBooks)) * 100) + '%';
                var bar = quotaBar.parentElement;
                if (bar) bar.classList.toggle('is-full', checked >= maxBooks);
            }
            options.forEach(function (option) {
                var input = option.querySelector('input[type="checkbox"]');
                if (!input) return;
                var desactiver = !input.checked && checked >= maxBooks;
                input.disabled = desactiver;
                option.classList.toggle('is-disabled', desactiver);
            });
        };

        picker.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
            input.addEventListener('change', refreshSelection);
        });

        if (search) {
            search.addEventListener('input', function () {
                var terme = search.value.trim().toLowerCase();
                var visibles = 0;
                options.forEach(function (option) {
                    var texte = (option.dataset.search || '').toLowerCase();
                    var visible = terme === '' || texte.indexOf(terme) !== -1;
                    option.hidden = !visible;
                    if (visible) visibles++;
                });
                if (count) {
                    count.textContent = visibles + ' livre' + (visibles > 1 ? 's' : '') + ' affiché' + (visibles > 1 ? 's' : '');
                }
            });
        }

        if (count) {
            count.textContent = options.length + ' livre' + (options.length > 1 ? 's' : '') + ' disponible' + (options.length > 1 ? 's' : '');
        }
        refreshSelection();
    }

    /* ---------- Auteur personnalisé (livre) ---------- */
    document.querySelectorAll('[data-author-select]').forEach(function (select) {
        var grid = select.closest('.form-grid') || select.closest('form');
        var wrapper = grid ? grid.querySelector('[data-custom-author]') : null;
        if (!wrapper) return;
        var input = wrapper.querySelector('input');
        var update = function () {
            var visible = select.value === '__nouveau__';
            wrapper.hidden = !visible;
            if (input) {
                input.disabled = !visible;
                input.required = visible;
                input.placeholder = visible
                    ? 'Saisir un nouvel auteur'
                    : 'Choisissez « Nouvel auteur… » pour en créer un';
            }
            if (visible && document.activeElement === select && input) input.focus();
            if (!visible && input) input.value = '';
        };
        select.addEventListener('change', update);
        update();
    });
});
