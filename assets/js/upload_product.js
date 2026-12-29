
document.addEventListener("DOMContentLoaded", function () {

    const imageInput = document.getElementById("productImages");
    const uploadBox = document.getElementById("photoUploadBox");
    const previewGrid = document.getElementById("photoPreviewGrid");
    const photoCounter = document.getElementById("photoCounter");
    const uploadForm = document.querySelector(".upload-card form");

    const MAX_IMAGES = 5;
    const MAX_SIZE = 5 * 1024 * 1024;

    const ALLOWED_TYPES = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    let selectedFiles = [];

    // Sync selected files with the actual HTML input
    function syncInputFiles() {

        const dataTransfer = new DataTransfer();

        selectedFiles.forEach(function (file) {
            dataTransfer.items.add(file);
        });

        imageInput.files = dataTransfer.files;
    }


    // Update photo counter
    function updateCounter() {

        photoCounter.textContent =
            selectedFiles.length + " / " + MAX_IMAGES + " photos selected";

        if (selectedFiles.length === MAX_IMAGES) {
            photoCounter.classList.add("limit-reached");
        } else {
            photoCounter.classList.remove("limit-reached");
        }
    }


    // Display all selected photo previews
    function renderPreviews() {

        // Release old preview URLs
        previewGrid.querySelectorAll("img").forEach(function (img) {

            if (img.dataset.previewUrl) {
                URL.revokeObjectURL(img.dataset.previewUrl);
            }

        });

        previewGrid.innerHTML = "";

        selectedFiles.forEach(function (file, index) {

            const card = document.createElement("div");
            card.className = "photo-preview-item";

            const img = document.createElement("img");

            const imageURL = URL.createObjectURL(file);

            img.src = imageURL;
            img.alt = "Product photo " + (index + 1);
            img.dataset.previewUrl = imageURL;

            // Photo number
            const number = document.createElement("span");
            number.className = "photo-number";
            number.textContent = index + 1;

            // First image becomes main photo
            if (index === 0) {

                const mainBadge = document.createElement("span");

                mainBadge.className = "main-photo-label";
                mainBadge.textContent = "Main Photo";

                card.appendChild(mainBadge);
            }

            // Remove button
            const removeButton = document.createElement("button");

            removeButton.type = "button";
            removeButton.className = "remove-selected-photo";
            removeButton.title = "Remove photo";
            removeButton.innerHTML =
                '<i class="fa-solid fa-trash"></i>';

            removeButton.addEventListener("click", function () {

                selectedFiles.splice(index, 1);

                syncInputFiles();
                renderPreviews();
                updateCounter();

            });

            // File name
            const fileName = document.createElement("span");

            fileName.className = "photo-file-name";
            fileName.textContent = file.name;

            card.appendChild(img);
            card.appendChild(number);
            card.appendChild(removeButton);
            card.appendChild(fileName);

            previewGrid.appendChild(card);

        });

    }


    // Validate and add selected photos
    function addPhotos(files) {

        Array.from(files).forEach(function (file) {

            if (selectedFiles.length >= MAX_IMAGES) {

                alert("You can upload a maximum of 5 photos.");

                return;
            }

            if (!ALLOWED_TYPES.includes(file.type)) {

                alert(file.name + " is not a supported image.");

                return;
            }

            if (file.size > MAX_SIZE) {

                alert(file.name + " exceeds the 5 MB limit.");

                return;
            }

            // Prevent duplicate selections
            const duplicate = selectedFiles.some(function (existing) {

                return (
                    existing.name === file.name &&
                    existing.size === file.size &&
                    existing.lastModified === file.lastModified
                );

            });

            if (duplicate) {
                return;
            }

            selectedFiles.push(file);

        });

        syncInputFiles();
        renderPreviews();
        updateCounter();

    }


    // File chooser
    imageInput.addEventListener("change", function () {

        addPhotos(this.files);

    });


    // Drag and drop
    uploadBox.addEventListener("dragover", function (event) {

        event.preventDefault();

        uploadBox.classList.add("drag-active");

    });


    uploadBox.addEventListener("dragleave", function (event) {

        if (!uploadBox.contains(event.relatedTarget)) {
            uploadBox.classList.remove("drag-active");
        }

    });


    uploadBox.addEventListener("drop", function (event) {

        event.preventDefault();

        uploadBox.classList.remove("drag-active");

        addPhotos(event.dataTransfer.files);

    });


    // Require at least one photo before publishing
    uploadForm.addEventListener("submit", function (event) {

        if (selectedFiles.length === 0) {

            event.preventDefault();

            alert("Please select at least one product photo.");

            return;
        }

        syncInputFiles();

    });


    updateCounter();

});
