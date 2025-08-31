/**
 * ReifeBuch WBCE Module - Category Image Handler JavaScript
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

document.addEventListener('DOMContentLoaded', function() {
    const imagePathInput = document.getElementById('image_path');
    const imagePreviewContainer = document.getElementById('image_preview');
    const removeImageBtn = document.getElementById('remove_image_btn');

    let imagePreview = document.getElementById('imagePreview'); 
    if (!imagePreview) {
        imagePreview = document.createElement('img');
        imagePreview.id = 'imagePreview';
        imagePreviewContainer.appendChild(imagePreview);
    }

    // Make updateImageDisplay function globally available
    window.updateImageDisplay = function() { 
        if (imagePathInput.value) {
            imagePreview.src = imagePathInput.value;
            imagePreview.style.display = 'block';
            removeImageBtn.style.display = 'inline-block';
        } else {
            imagePreview.style.display = 'none';
            imagePreview.src = ''; 
            removeImageBtn.style.display = 'none';
        }
    };

    if (removeImageBtn) {
        removeImageBtn.addEventListener('click', function() {
            imagePathInput.value = ''; 
            updateImageDisplay(); 
        });
    }

    // Initial call on page load
    updateImageDisplay();
});