/**
 * ReifeBuch WBCE Module - Image Browser Handler JavaScript
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Get HTML element references
    const imagePathInput = document.getElementById('image_path');
    const browseImageBtn = document.getElementById('browse_image_btn');
    const imagePreview = document.getElementById('image_preview');
    const removeImageBtn = document.getElementById('remove_image_btn');

    // Get modal element references
    const imageBrowserModal = document.getElementById('imageBrowserModal');
    const imageBrowserContent = document.getElementById('imageBrowserContent');
    const closeImageBrowserModal = document.getElementById('closeImageBrowserModal');
    const cancelImageBrowser = document.getElementById('cancelImageBrowser');

    // Update image preview in form
    function updateImagePreview(path) {
        if (imagePreview) {
            if (path) {
                imagePreview.innerHTML = `<img src="${path}" style="max-width: 150px; height: auto; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">`;
            } else {
                imagePreview.innerHTML = '';
            }
        }
    }

    // Load and display image browser
    function loadImageBrowser(currentDir = '') {
        if (!imageBrowserContent) {
            console.error('imageBrowserContent element not found. Cannot load file browser.');
            return;
        }

        imageBrowserContent.innerHTML = '<p>Bilder werden geladen...</p>';

        const baseUrl = `${WB_URL_JS}/modules/mod_reifebuch/admin/image_browser.php`;
        const fetchUrl = currentDir ? `${baseUrl}?dir=${encodeURIComponent(currentDir)}` : baseUrl;

        fetch(fetchUrl)
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => {
                        throw new Error(err.error || `HTTP-Fehler! Status: ${response.status}`);
                    });
                }
                return response.json();
            })
            .then(data => {
                imageBrowserContent.innerHTML = '';

                // Display current path
                const currentPathDisplay = document.createElement('p');
                currentPathDisplay.classList.add('current-path-display');
                const relativePathForDisplay = data.display_path_relative_to_media_root === '' ? '/' : data.display_path_relative_to_media_root;
                currentPathDisplay.textContent = `Aktueller Ordner: /media${relativePathForDisplay}`;
                imageBrowserContent.appendChild(currentPathDisplay);

                // Back button to parent directory
                if (data.parent_dir_url) {
                    const backButton = document.createElement('button');
                    backButton.textContent = '↑ Übergeordnetes Verzeichnis';
                    backButton.classList.add('image-browser-nav-button', 'back-button');
                    backButton.addEventListener('click', () => {
                        const parentPath = data.parent_dir_url.replace(`${WB_URL_JS}/media/`, '');
                        loadImageBrowser(parentPath);
                    });
                    imageBrowserContent.appendChild(backButton);
                }

                // Display folders
                if (data.folders && data.folders.length > 0) {
                    const foldersContainer = document.createElement('div');
                    foldersContainer.classList.add('image-browser-folders');
                    data.folders.forEach(folder => {
                        const folderDiv = document.createElement('div');
                        folderDiv.classList.add('image-browser-folder');
                        folderDiv.innerHTML = `
                            <span class="dashicons dashicons-portfolio"></span>
                            <span class="folder-name">${folder.name}</span>
                        `;
                        folderDiv.addEventListener('click', () => {
                            loadImageBrowser(folder.path);
                        });
                        foldersContainer.appendChild(folderDiv);
                    });
                    imageBrowserContent.appendChild(foldersContainer);
                } else {
                    const noFolders = document.createElement('p');
                    noFolders.textContent = 'Keine Unterordner vorhanden.';
                    noFolders.classList.add('no-items-message');
                    imageBrowserContent.appendChild(noFolders);
                }
                
                // Display images
                if (data.images && data.images.length > 0) {
                    const imagesContainer = document.createElement('div');
                    imagesContainer.classList.add('image-browser-grid');
                    data.images.forEach(imagePath => {
                        const imgContainer = document.createElement('div');
                        imgContainer.classList.add('image-browser-item');
                
                        const img = document.createElement('img');
                        img.src = imagePath;
                        img.alt = 'Bild';
                        imgContainer.appendChild(img);
                
                        const fileName = document.createElement('div');
                        fileName.textContent = imagePath.split('/').pop();
                        fileName.style.fontSize = '0.8em';
                        fileName.style.marginTop = '5px';
                        fileName.style.wordBreak = 'break-all';
                        imgContainer.appendChild(fileName);
                
                        imgContainer.addEventListener('click', () => {
                            if (imagePathInput) {
                                imagePathInput.value = imagePath;
                                updateImagePreview(imagePath);
                            }
                            if (imageBrowserModal) {
                                imageBrowserModal.style.display = 'none';
                            }
                        });
                        imagesContainer.appendChild(imgContainer);
                    });
                    imageBrowserContent.appendChild(imagesContainer);
                } else {
                    const noImages = document.createElement('p');
                    noImages.textContent = 'Keine Bilder im aktuellen Ordner gefunden.';
                    noImages.classList.add('no-items-message');
                    imageBrowserContent.appendChild(noImages);
                }
            })
            .catch(error => {
                console.error('Fehler beim Laden des Dateibrowsers:', error);
                if (imageBrowserContent) {
                    imageBrowserContent.innerHTML = `<p style="color: red;">Fehler beim Laden des Dateibrowsers: ${error.message}. Bitte Server-Logs prüfen.</p>`;
                }
            });
    }

    // Event listener for "Browse Images" button
    if (browseImageBtn) {
        browseImageBtn.addEventListener('click', () => {
            if (imageBrowserModal) {
                imageBrowserModal.style.display = 'block';
                loadImageBrowser();
            } else {
                console.warn('imageBrowserModal element not found. Cannot open image browser.');
            }
        });
    }

    // Event listener for "Remove Image" button
    if (removeImageBtn) {
        if (imagePathInput) {
            removeImageBtn.addEventListener('click', () => {
                imagePathInput.value = '';
                updateImagePreview('');
            });
        }
    }

    // Modal close functions
    if (closeImageBrowserModal) {
        closeImageBrowserModal.addEventListener('click', () => {
            imageBrowserModal.style.display = 'none';
        });
    }
    if (cancelImageBrowser) {
        cancelImageBrowser.addEventListener('click', () => {
            imageBrowserModal.style.display = 'none';
        });
    }
    
    if (imageBrowserModal) {
        window.addEventListener('click', (event) => {
            if (event.target == imageBrowserModal) {
                imageBrowserModal.style.display = 'none';
            }
        });
    }

    // Initialize image preview on page load
    if (imagePathInput && imagePreview) {
        updateImagePreview(imagePathInput.value);
    }
});