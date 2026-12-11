import { changeNavbarTitle } from "./changeTitle";

changeNavbarTitle("Artikel Maken");

const form = document.getElementById('articleForm');

if (form) {
    const tagOptions = document.getElementById('tagOptions');
    const message = document.getElementById('formMessage');
    const submitButton = document.getElementById('submitArticle');
    const addTagButton = document.getElementById('toggleTagForm');
    const addTagPanel = document.getElementById('addTagPanel');
    const newTagName = document.getElementById('newTagName');
    const saveNewTagButton = document.getElementById('saveNewTag');
    const tagMessage = document.getElementById('tagMessage');
    const maxTags = 3;

    function showMessage(text, isError = false) {
        message.textContent = text;
        message.classList.toggle('is-error', isError);
    }

    function updateTagAvailability() {
        const checkboxes = [...tagOptions.querySelectorAll('input[type="checkbox"]')];
        const limitReached = checkboxes.filter((checkbox) => checkbox.checked).length >= maxTags;

        checkboxes.forEach((checkbox) => {
            checkbox.disabled = limitReached && !checkbox.checked;
        });
    }

    function renderTag(tag, selected = false) {
        const label = document.createElement('label');
        label.className = 'tag-option';

        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.name = 'tags[]';
        checkbox.value = tag.id;
        checkbox.checked = selected;
        checkbox.addEventListener('change', updateTagAvailability);

        const text = document.createElement('span');
        text.textContent = tag.name;

        label.append(checkbox, text);
        tagOptions.append(label);
    }

    addTagButton.addEventListener('click', () => {
        const isOpen = !addTagPanel.hidden;
        addTagPanel.hidden = isOpen;
        addTagButton.setAttribute('aria-expanded', String(!isOpen));
        if (!isOpen) newTagName.focus();
    });

    saveNewTagButton.addEventListener('click', async () => {
        const name = newTagName.value.trim();
        tagMessage.textContent = '';
        tagMessage.classList.remove('is-error');

        if (!name) {
            tagMessage.textContent = 'Vul een naam in voor de tag.';
            tagMessage.classList.add('is-error');
            newTagName.focus();
            return;
        }

        saveNewTagButton.disabled = true;
        saveNewTagButton.textContent = 'Bezig met opslaan...';

        try {
            const response = await fetch('/api/tags', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ name }),
            });
            const result = await response.json();

            if (!response.ok) {
                const validationErrors = Object.values(result.errors ?? {}).flat();
                throw new Error(validationErrors[0] ?? result.message ?? 'De tag kon niet worden opgeslagen.');
            }

            if (!tagOptions.querySelector(`input[value="${result.id}"]`)) {
                const canSelect = tagOptions.querySelectorAll('input:checked').length < maxTags;
                renderTag(result, canSelect);
                updateTagAvailability();
            }

            newTagName.value = '';
            tagMessage.textContent = 'Tag toegevoegd.';
            addTagPanel.hidden = true;
            addTagButton.setAttribute('aria-expanded', 'false');
        } catch (error) {
            tagMessage.textContent = error.message;
            tagMessage.classList.add('is-error');
        } finally {
            saveNewTagButton.disabled = false;
            saveNewTagButton.textContent = 'Tag opslaan';
        }
    });

    async function loadTags() {
        try {
            const response = await fetch('/api/tags', {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('De tags konden niet worden geladen.');

            const tags = await response.json();
            tagOptions.replaceChildren();

            if (!tags.length) {
                tagOptions.innerHTML = '<p class="loading-tags">Er zijn nog geen tags beschikbaar.</p>';
                return;
            }

            tags.forEach((tag) => {
                renderTag(tag);
            });
        } catch (error) {
            tagOptions.replaceChildren();
            const errorText = document.createElement('p');
            errorText.className = 'loading-tags';
            errorText.textContent = error.message;
            tagOptions.append(errorText);
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        showMessage('');
        submitButton.disabled = true;
        submitButton.textContent = 'Bezig met aanmaken';

        const selectedTags = [...tagOptions.querySelectorAll('input:checked')]
            .map((checkbox) => Number(checkbox.value));

        try {
            const response = await fetch('/api/assignments', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    title: form.elements.title.value.trim(),
                    description: form.elements.description.value.trim(),
                    tags: selectedTags,
                }),
            });
            const result = await response.json();

            if (!response.ok) {
                const validationErrors = Object.values(result.errors ?? {}).flat();
                throw new Error(validationErrors[0] ?? result.message ?? 'Het artikel kon niet worden aangemaakt.');
            }

            form.reset();
            updateTagAvailability();
            showMessage('Artikel succesvol aangemaakt.');
        } catch (error) {
            showMessage(error.message, true);
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = 'Artikel aanmaken';
        }
    });

    loadTags();
}

