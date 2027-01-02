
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
    let previewURLs = [];


    // Sync selected files with the form input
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
            selectedFiles.length + " / 5 photos selected";

        photoCounter.classList.toggle(
            "limit-reached",
            selectedFiles.length === MAX_IMAGES
        );
    }


    // Display photo previews
    function renderPreviews() {

        previewURLs.forEach(function (url) {
            URL.revokeObjectURL(url);
        });

        previewURLs = [];

        previewGrid.innerHTML = "";

        selectedFiles.forEach(function (file, index) {

            const card = document.createElement("div");
            card.className = "photo-preview-item";

            const img = document.createElement("img");

            const url = URL.createObjectURL(file);

            previewURLs.push(url);

            img.src = url;
            img.alt = "Product photo " + (index + 1);

            const number = document.createElement("span");

            number.className = "photo-number";
            number.textContent = index + 1;

            card.appendChild(img);
            card.appendChild(number);


            // First photo is the main photo
            if (index === 0) {

                const badge = document.createElement("span");

                badge.className = "main-photo-label";
                badge.textContent = "Main Photo";

                card.appendChild(badge);
            }


            // Remove photo button
            const removeButton = document.createElement("button");

            removeButton.type = "button";
            removeButton.className = "remove-selected-photo";
            removeButton.title = "Remove Photo";

            removeButton.innerHTML =
                '<i class="fa-solid fa-trash"></i>';

            removeButton.addEventListener("click", function () {

                selectedFiles.splice(index, 1);

                syncInputFiles();
                renderPreviews();
                updateCounter();

            });

            card.appendChild(removeButton);


            // File name
            const fileName = document.createElement("span");

            fileName.className = "photo-file-name";
            fileName.textContent = file.name;

            card.appendChild(fileName);

            previewGrid.appendChild(card);

        });
    }


    // Validate and add photos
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


            // Prevent duplicate photos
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


    // Browse photos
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


    // Validate before publishing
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
