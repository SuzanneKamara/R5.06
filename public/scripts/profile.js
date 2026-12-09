function setupModal(dialogSelector, openerSelector, closeSelector) {
    const dialog = document.querySelector(dialogSelector);
    if (!(dialog instanceof HTMLDialogElement)) {
        return;
    }

    const openers = document.querySelectorAll(openerSelector);
    openers.forEach((opener) => {
        opener.addEventListener('click', () => dialog.showModal());
    });

    dialog.querySelectorAll(closeSelector).forEach((button) => {
        button.addEventListener('click', () => dialog.close());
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

setupModal('#profile-edit-modal', '[data-profile-modal-open]', '[data-profile-modal-close]');
setupModal('#wishlist-create-modal', '[data-wishlist-modal-open]', '[data-wishlist-modal-close]');

const avatarInput = document.querySelector('.profile-avatar-input');
const avatarPreview = document.querySelector('[data-profile-avatar-preview]');

if (avatarInput instanceof HTMLInputElement && avatarPreview instanceof HTMLImageElement) {
    let previewUrl = null;

    avatarInput.addEventListener('change', () => {
        const [file] = avatarInput.files ?? [];
        if (!file) {
            return;
        }

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
        previewUrl = URL.createObjectURL(file);
        avatarPreview.src = previewUrl;
    });
}

const wishlistModal = document.querySelector('#wishlist-create-modal');

if (wishlistModal instanceof HTMLDialogElement) {
    const dropdowns = Array.from(wishlistModal.querySelectorAll('[data-wishlist-dropdown]'));

    const closeDropdown = (dropdown) => {
        const toggle = dropdown.querySelector('[data-dropdown-toggle]');
        const menu = dropdown.querySelector('[data-dropdown-menu]');
        if (toggle instanceof HTMLButtonElement && menu instanceof HTMLElement) {
            toggle.setAttribute('aria-expanded', 'false');
            menu.hidden = true;
        }
    };

    const updateDropdownValue = (dropdown) => {
        const value = dropdown.querySelector('[data-dropdown-value]');
        if (!(value instanceof HTMLElement)) {
            return;
        }

        const checkedInputs = Array.from(dropdown.querySelectorAll('input:checked'));
        const selectedLabels = checkedInputs
            .map((input) => dropdown.querySelector(`label[for="${input.id}"]`))
            .filter((label) => label instanceof HTMLLabelElement)
            .map((label) => label.textContent.trim());

        if (selectedLabels.length > 0) {
            value.textContent = selectedLabels.join(', ');
        }
    };

    dropdowns.forEach((dropdown) => {
        const toggle = dropdown.querySelector('[data-dropdown-toggle]');
        const menu = dropdown.querySelector('[data-dropdown-menu]');

        if (!(toggle instanceof HTMLButtonElement) || !(menu instanceof HTMLElement)) {
            return;
        }

        toggle.addEventListener('click', () => {
            const shouldOpen = menu.hidden;
            dropdowns.forEach(closeDropdown);
            if (shouldOpen) {
                menu.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
            }
        });

        dropdown.addEventListener('change', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLInputElement)) {
                return;
            }

            if (target.type === 'checkbox') {
                const everyone = dropdown.querySelector('input[type="checkbox"][value="everyone"]');
                if (everyone instanceof HTMLInputElement) {
                    if (target === everyone && everyone.checked) {
                        dropdown.querySelectorAll('input[type="checkbox"]').forEach((input) => {
                            if (input instanceof HTMLInputElement && input !== everyone) {
                                input.checked = false;
                            }
                        });
                    } else if (target.checked) {
                        everyone.checked = false;
                    }
                }

                dropdown.querySelectorAll('[data-buyer-option]').forEach((option) => {
                    const input = option.querySelector('input[type="checkbox"]');
                    const check = option.querySelector('.wishlist-option-check');
                    if (input instanceof HTMLInputElement && check instanceof HTMLImageElement) {
                        check.hidden = !input.checked;
                    }
                });
            }

            updateDropdownValue(dropdown);
            if (target.type === 'radio') {
                closeDropdown(dropdown);
            }
        });

        const confirm = dropdown.querySelector('[data-dropdown-confirm]');
        if (confirm instanceof HTMLButtonElement) {
            confirm.addEventListener('click', () => closeDropdown(dropdown));
        }

        updateDropdownValue(dropdown);
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !wishlistModal.contains(event.target)) {
            dropdowns.forEach(closeDropdown);
            return;
        }

        dropdowns.forEach((dropdown) => {
            if (event.target instanceof Node && !dropdown.contains(event.target)) {
                closeDropdown(dropdown);
            }
        });
    });

    const tagList = wishlistModal.querySelector('[data-tag-list]');
    const addTagButton = wishlistModal.querySelector('[data-tag-add]');
    if (tagList instanceof HTMLElement && addTagButton instanceof HTMLButtonElement) {
        const removeTag = (button) => {
            button.closest('.wishlist-tag-input')?.remove();
        };

        tagList.addEventListener('click', (event) => {
            const target = event.target;
            if (target instanceof Element) {
                const removeButton = target.closest('[data-tag-remove]');
                if (removeButton instanceof HTMLButtonElement) {
                    removeTag(removeButton);
                }
            }
        });

        addTagButton.addEventListener('click', () => {
            const currentTags = tagList.querySelectorAll('.wishlist-tag-input').length;
            if (currentTags >= 8) {
                return;
            }

            const prototype = tagList.dataset.prototype;
            if (!prototype) {
                return;
            }

            const index = Number.parseInt(tagList.dataset.index ?? '0', 10);
            const wrapper = document.createElement('div');
            wrapper.className = 'wishlist-tag-input';
            wrapper.innerHTML = `${prototype.replace(/__name__/g, String(index))}<button class="wishlist-tag-remove" type="button" data-tag-remove aria-label="Retirer ce tag">×</button>`;
            tagList.append(wrapper);
            tagList.dataset.index = String(index + 1);
            wrapper.querySelector('input')?.focus();
        });
    }

    const imageInput = wishlistModal.querySelector('.wishlist-upload-input');
    const uploadZone = wishlistModal.querySelector('[data-wishlist-upload-zone]');
    const uploadPreview = wishlistModal.querySelector('[data-wishlist-upload-preview]');
    const uploadIcon = wishlistModal.querySelector('[data-wishlist-upload-icon]');

    if (
        imageInput instanceof HTMLInputElement
        && uploadZone instanceof HTMLElement
        && uploadPreview instanceof HTMLImageElement
        && uploadIcon instanceof HTMLImageElement
    ) {
        let previewUrl = null;
        const previewImage = (file) => {
            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
            }
            previewUrl = URL.createObjectURL(file);
            uploadPreview.src = previewUrl;
            uploadPreview.hidden = false;
            uploadIcon.hidden = true;
        };

        imageInput.addEventListener('change', () => previewImage(imageInput.files?.[0]));

        uploadZone.addEventListener('dragover', (event) => {
            event.preventDefault();
            uploadZone.classList.add('wishlist-upload-dragging');
        });

        uploadZone.addEventListener('dragleave', (event) => {
            if (event.target === uploadZone) {
                uploadZone.classList.remove('wishlist-upload-dragging');
            }
        });

        uploadZone.addEventListener('drop', (event) => {
            event.preventDefault();
            uploadZone.classList.remove('wishlist-upload-dragging');

            const [file] = event.dataTransfer?.files ?? [];
            if (!file) {
                return;
            }

            const transfer = new DataTransfer();
            transfer.items.add(file);
            imageInput.files = transfer.files;
            previewImage(file);
        });
    }
}
