// js/script.js
// Crumbly - client-side behaviour (vanilla JavaScript, no libraries).
// IMPORTANT: this code only makes the forms friendlier.
// The server checks everything again, because JavaScript can be switched off.

(function () {
    'use strict';

    var MAX_IMAGE_SIZE = 1048576; // 1 MB in bytes
    var ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    // ---------------------------------------------------------
    // 1) Live character counters:  <span class="char-counter" data-counter-for="title">
    // ---------------------------------------------------------
    function setupCounters() {
        var counters = document.querySelectorAll('.char-counter[data-counter-for]');

        counters.forEach(function (counter) {
            var field = document.getElementById(counter.getAttribute('data-counter-for'));
            if (!field) {
                return;
            }

            function update() {
                var max = field.maxLength; // -1 when the field has no maxlength
                counter.textContent = max > 0
                    ? field.value.length + ' / ' + max
                    : field.value.length + ' characters';
            }

            field.addEventListener('input', update);
            update(); // show the starting value (also when the form is refilled after an error)
        });
    }

    // ---------------------------------------------------------
    // 2) Photo preview and instant checks
    // ---------------------------------------------------------
    function setupImagePreview() {
        var input = document.getElementById('image');
        var preview = document.getElementById('image-preview');
        var messageBox = document.getElementById('image-error');
        if (!input || !preview || !messageBox) {
            return;
        }

        messageBox.setAttribute('aria-live', 'polite');
        var currentUrl = null;

        function clearPreview() {
            if (currentUrl) {
                URL.revokeObjectURL(currentUrl); // free the memory used by the preview
            }
            currentUrl = null;
            preview.hidden = true;
            preview.removeAttribute('src');
        }

        function reject(message) {
            messageBox.textContent = message;
            input.value = ''; // forget the chosen file
            clearPreview();
        }

        input.addEventListener('change', function () {
            messageBox.textContent = '';
            clearPreview();

            var file = input.files && input.files[0];
            if (!file) {
                return;
            }

            if (ALLOWED_IMAGE_TYPES.indexOf(file.type) === -1) {
                reject('Only JPG, PNG and WebP photos are allowed.');
                return;
            }
            if (file.size > MAX_IMAGE_SIZE) {
                reject('The photo is too large (maximum 1 MB).');
                return;
            }

            // The file is only shown in this browser, it is NOT uploaded yet
            currentUrl = URL.createObjectURL(file);
            preview.src = currentUrl;
            preview.hidden = false;
        });

        // A file can have a ".jpg" name and still not be an image. The browser cannot show it:
        preview.addEventListener('error', function () {
            if (currentUrl) {
                reject('The file is not a valid image.');
            }
        });
    }

    // ---------------------------------------------------------
    // 3) Form validation before sending: <form id="recipe-form">
    // ---------------------------------------------------------
    function setupRecipeForm() {
        var form = document.getElementById('recipe-form');
        var errorBox = document.getElementById('form-errors');
        if (!form || !errorBox) {
            return;
        }

        // We show our own messages instead of the browser bubbles.
        // If JavaScript is off, this line never runs and the browser checks the form itself.
        form.noValidate = true;

        form.addEventListener('submit', function (event) {
            var errors = [];

            var title = form.elements['title'].value.trim();
            if (title.length < 3 || title.length > 150) {
                errors.push('The title must be between 3 and 150 characters.');
            }

            if (form.elements['category_id'].value === '') {
                errors.push('Please choose a category.');
            }

            var ingredients = form.elements['ingredients'].value.trim();
            if (ingredients === '' || ingredients.length > 3000) {
                errors.push('Please enter the ingredients (maximum 3000 characters).');
            }

            var instructions = form.elements['instructions'].value.trim();
            if (instructions.length < 10 || instructions.length > 8000) {
                errors.push('The preparation steps must be between 10 and 8000 characters.');
            }

            var image = form.elements['image'];
            if (image && image.files && image.files[0]) {
                if (ALLOWED_IMAGE_TYPES.indexOf(image.files[0].type) === -1) {
                    errors.push('Only JPG, PNG and WebP photos are allowed.');
                } else if (image.files[0].size > MAX_IMAGE_SIZE) {
                    errors.push('The photo is too large (maximum 1 MB).');
                }
            }

            if (errors.length > 0) {
                event.preventDefault(); // stop the form from being sent

                errorBox.textContent = ''; // remove old messages
                var intro = document.createElement('p');
                intro.textContent = 'Error: please fix the following.';
                var list = document.createElement('ul');
                errors.forEach(function (message) {
                    var item = document.createElement('li');
                    item.textContent = message;
                    list.appendChild(item);
                });
                errorBox.appendChild(intro);
                errorBox.appendChild(list);

                errorBox.hidden = false;
                errorBox.focus(); // move the keyboard / screen reader focus to the messages
                errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                errorBox.hidden = true;
            }
        });
    }

    setupCounters();
    setupImagePreview();
    setupRecipeForm();
})();

