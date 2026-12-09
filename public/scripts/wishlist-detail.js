function setupDialog(dialog, openers, closers) {
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    openers.forEach((opener) => {
        opener.addEventListener('click', () => dialog.showModal());
    });

    closers.forEach((closer) => {
        closer.addEventListener('click', () => dialog.close());
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    if (dialog.dataset.openOnLoad === 'true') {
        dialog.showModal();
    }
}

const productModal = document.querySelector('#product-create-modal');
setupDialog(
    productModal,
    document.querySelectorAll('[data-product-modal-open]'),
    document.querySelectorAll('[data-product-modal-close]'),
);

const productForm = document.querySelector('#product-create-form');
const productSearch = document.querySelector('[data-product-search]');
const searchResults = document.querySelector('[data-product-search-results]');
const searchStatus = document.querySelector('[data-product-search-status]');
const categoryDropdown = document.querySelector('[data-product-category-dropdown]');
const sourceProductId = document.querySelector('[data-product-source-id]');
const imageInput = document.querySelector('[data-product-image-input]');
const imagePreview = document.querySelector('[data-product-image-preview]');
const uploadIcon = document.querySelector('[data-product-upload-icon]');
const uploadZone = document.querySelector('[data-product-upload-zone]');
let searchTimer;
let searchController;
let previewUrl;

const showSearchStatus = (message) => {
    if (!(searchStatus instanceof HTMLElement)) {
        return;
    }

    searchStatus.textContent = message;
    searchStatus.hidden = '' === message;
};

const setSearchExpanded = (expanded) => {
    if (productSearch instanceof HTMLInputElement) {
        productSearch.setAttribute('aria-expanded', String(expanded));
    }
};

const showImagePreview = (url) => {
    if (!(imagePreview instanceof HTMLImageElement) || !(uploadIcon instanceof HTMLImageElement)) {
        return;
    }

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }

    if (url) {
        imagePreview.src = url;
        imagePreview.hidden = false;
        uploadIcon.hidden = true;
    } else {
        imagePreview.removeAttribute('src');
        imagePreview.hidden = true;
        uploadIcon.hidden = false;
    }
};

const updateCategoryDropdownValue = () => {
    if (!(categoryDropdown instanceof HTMLElement)) {
        return;
    }

    const selected = categoryDropdown.querySelector('input[type="radio"]:checked');
    const label = selected instanceof HTMLInputElement
        ? categoryDropdown.querySelector(`label[for="${selected.id}"]`)
        : null;
    const value = categoryDropdown.querySelector('[data-dropdown-value]');

    if (value instanceof HTMLElement) {
        value.textContent = label instanceof HTMLLabelElement ? label.textContent.trim() : 'Catégorie *';
    }
};

const setProductCategory = (categoryId) => {
    if (!(categoryDropdown instanceof HTMLElement)) {
        return;
    }

    const selectedValue = String(categoryId ?? '');
    categoryDropdown.querySelectorAll('[data-product-category-radio]').forEach((option) => {
        if (option instanceof HTMLInputElement) {
            option.checked = option.value === selectedValue;
        }
    });
    updateCategoryDropdownValue();
};

if (categoryDropdown instanceof HTMLElement) {
    const toggle = categoryDropdown.querySelector('[data-dropdown-toggle]');
    const menu = categoryDropdown.querySelector('[data-dropdown-menu]');

    if (toggle instanceof HTMLButtonElement && menu instanceof HTMLElement) {
        const closeDropdown = () => {
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', () => {
            const shouldOpen = menu.hidden;
            menu.hidden = !shouldOpen;
            toggle.setAttribute('aria-expanded', String(shouldOpen));
            if (shouldOpen) {
                const selected = menu.querySelector('input[type="radio"]:checked');
                const first = menu.querySelector('input[type="radio"]');
                (selected instanceof HTMLInputElement ? selected : first)?.focus();
            }
        });

        categoryDropdown.addEventListener('change', (event) => {
            if (event.target instanceof HTMLInputElement && event.target.matches('[data-product-category-radio]')) {
                updateCategoryDropdownValue();
                closeDropdown();
                toggle.focus();
            }
        });

        document.addEventListener('click', (event) => {
            if (event.target instanceof Node && !categoryDropdown.contains(event.target)) {
                closeDropdown();
            }
        });

        document.addEventListener('keydown', (event) => {
            if ('Escape' === event.key && !menu.hidden) {
                event.preventDefault();
                closeDropdown();
                toggle.focus();
            }
        });
    }

    updateCategoryDropdownValue();
}

const makeSearchResult = (product) => {
    const option = document.createElement('button');
    option.className = 'product-search-result';
    option.type = 'button';
    option.setAttribute('role', 'option');

    const name = document.createElement('strong');
    name.textContent = product.name;
    option.append(name);

    if (product.brand) {
        const brand = document.createElement('span');
        brand.textContent = product.brand;
        option.append(brand);
    }

    option.addEventListener('click', () => {
        if (!(productForm instanceof HTMLFormElement) || !(sourceProductId instanceof HTMLInputElement)) {
            return;
        }

        sourceProductId.value = String(product.id);
        productSearch.value = product.name;
        ['name', 'brand', 'link', 'color', 'size', 'description'].forEach((fieldName) => {
            const field = productForm.querySelector(`[data-product-field="${fieldName}"]`);
            if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) {
                field.value = product[fieldName] ?? '';
            }
        });
        setProductCategory(product.categoryId);

        if (imageInput instanceof HTMLInputElement) {
            imageInput.value = '';
        }
        showImagePreview(product.imageUrl);
        searchResults.replaceChildren();
        searchResults.hidden = true;
        setSearchExpanded(false);
        showSearchStatus('Les champs ont été préremplis. Vérifiez-les puis cliquez sur « Créer ».');
    });

    return option;
};

if (
    productSearch instanceof HTMLInputElement
    && searchResults instanceof HTMLElement
    && productForm instanceof HTMLFormElement
) {
    productSearch.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchController?.abort();

        if (sourceProductId instanceof HTMLInputElement) {
            sourceProductId.value = '';
        }
        if (!(imageInput instanceof HTMLInputElement) || imageInput.files?.length === 0) {
            showImagePreview(null);
        }
        showSearchStatus('');

        const query = productSearch.value.trim();
        if (query.length < 2) {
            searchResults.replaceChildren();
            searchResults.hidden = true;
            setSearchExpanded(false);
            return;
        }

        searchTimer = window.setTimeout(async () => {
            const suggestionsUrl = new URL(productSearch.dataset.suggestionsUrl, window.location.origin);
            suggestionsUrl.searchParams.set('q', query);
            searchController = new AbortController();

            try {
                const response = await fetch(suggestionsUrl, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: searchController.signal,
                });
                if (!response.ok) {
                    throw new Error(`Product suggestions failed: ${response.status}`);
                }

                const data = await response.json();
                const products = Array.isArray(data.products) ? data.products : [];
                searchResults.replaceChildren(...products.map(makeSearchResult));
                searchResults.hidden = products.length === 0;
                setSearchExpanded(products.length > 0);
                if (products.length === 0) {
                    showSearchStatus('Aucun produit trouvé.');
                }
            } catch (error) {
                if (error instanceof DOMException && 'AbortError' === error.name) {
                    return;
                }
                searchResults.replaceChildren();
                searchResults.hidden = true;
                setSearchExpanded(false);
                showSearchStatus('La recherche est momentanément indisponible.');
            }
        }, 180);
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !productSearch.contains(event.target) && !searchResults.contains(event.target)) {
            searchResults.hidden = true;
            setSearchExpanded(false);
        }
    });
}

if (
    imageInput instanceof HTMLInputElement
    && imagePreview instanceof HTMLImageElement
    && uploadZone instanceof HTMLElement
) {
    const previewUploadedImage = (file) => {
        if (!file || !file.type.startsWith('image/')) {
            return;
        }

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
        previewUrl = URL.createObjectURL(file);
        imagePreview.src = previewUrl;
        imagePreview.hidden = false;
        if (uploadIcon instanceof HTMLImageElement) {
            uploadIcon.hidden = true;
        }
    };

    imageInput.addEventListener('change', () => previewUploadedImage(imageInput.files?.[0]));
    uploadZone.addEventListener('dragover', (event) => {
        event.preventDefault();
        uploadZone.classList.add('product-upload-dragging');
    });
    uploadZone.addEventListener('dragleave', (event) => {
        if (event.target === uploadZone) {
            uploadZone.classList.remove('product-upload-dragging');
        }
    });
    uploadZone.addEventListener('drop', (event) => {
        event.preventDefault();
        uploadZone.classList.remove('product-upload-dragging');

        const [file] = event.dataTransfer?.files ?? [];
        if (!file) {
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(file);
        imageInput.files = transfer.files;
        previewUploadedImage(file);
    });
}

const wishlistPicker = document.querySelector('#wishlist-picker-modal');
const pickerForms = Array.from(document.querySelectorAll('[data-product-copy-form]'));
const closePickerButtons = document.querySelectorAll('[data-wishlist-picker-close]');

if (wishlistPicker instanceof HTMLDialogElement) {
    document.querySelectorAll('[data-product-save-open]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!(button instanceof HTMLButtonElement)) {
                return;
            }

            pickerForms.forEach((form) => {
                const sourceIdField = form.querySelector('[data-product-copy-id]');
                const tokenField = form.querySelector('[data-product-copy-token]');
                if (sourceIdField instanceof HTMLInputElement && tokenField instanceof HTMLInputElement) {
                    sourceIdField.value = button.dataset.productId ?? '';
                    tokenField.value = button.dataset.productToken ?? '';
                    form.action = button.dataset.productAction ?? '#';
                }
            });
            wishlistPicker.showModal();
        });
    });

    closePickerButtons.forEach((button) => {
        button.addEventListener('click', () => wishlistPicker.close());
    });

    wishlistPicker.addEventListener('click', (event) => {
        if (event.target === wishlistPicker) {
            wishlistPicker.close();
        }
    });
}

const purchaseModal = document.querySelector('#product-purchase-modal');
const purchaseForm = document.querySelector('#product-purchase-form');
const purchaseToken = purchaseForm?.querySelector('[data-purchase-token]');
const purchaseProductName = purchaseForm?.querySelector('[data-purchase-product-name]');

if (
    purchaseModal instanceof HTMLDialogElement
    && purchaseForm instanceof HTMLFormElement
    && purchaseToken instanceof HTMLInputElement
    && purchaseProductName instanceof HTMLElement
) {
    document.querySelectorAll('[data-purchase-confirm-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            event.preventDefault();
            const token = form.querySelector('input[name="_token"]');
            if (!(token instanceof HTMLInputElement)) {
                return;
            }

            purchaseForm.action = form.action;
            purchaseToken.value = token.value;
            purchaseProductName.textContent = form.dataset.productName ?? '';
            purchaseModal.showModal();
        });
    });

    document.querySelectorAll('[data-purchase-modal-close]').forEach((button) => {
        button.addEventListener('click', () => purchaseModal.close());
    });

    purchaseModal.addEventListener('click', (event) => {
        if (event.target === purchaseModal) {
            purchaseModal.close();
        }
    });
}
