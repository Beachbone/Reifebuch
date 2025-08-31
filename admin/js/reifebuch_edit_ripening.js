/**
 * ReifeBuch WBCE Module - Ripening Program Editor JavaScript
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

document.addEventListener('DOMContentLoaded', function() {
    const enableRipeningProgramCheckbox = document.getElementById('reifebuch-enableRipeningProgram');
    const ripeningProgramDetails = document.getElementById('reifebuch-ripeningProgramDetails');
    const addRipeningStepBtn = document.getElementById('reifebuch-addRipeningStepBtn');
    const ripeningProgramStepsList = document.getElementById('reifebuch-ripeningProgramStepsList');
    const accordionHeader = document.querySelector('.reifebuch-accordion-header');

    // Toggle ripening program section visibility
    function toggleRipeningProgramSection() {
        if (enableRipeningProgramCheckbox.checked) {
            ripeningProgramDetails.style.display = 'block';
            accordionHeader.classList.add('is-open');
            accordionHeader.setAttribute('aria-expanded', 'true');
        } else {
            ripeningProgramDetails.style.display = 'none';
            accordionHeader.classList.remove('is-open');
            accordionHeader.setAttribute('aria-expanded', 'false');
        }
    }

    // Set initial state on page load
    toggleRipeningProgramSection();

    // Event listener for checkbox
    if (enableRipeningProgramCheckbox) {
        enableRipeningProgramCheckbox.addEventListener('change', toggleRipeningProgramSection);
        
        // Event listener for accordion header click (but not on checkbox itself)
        if (accordionHeader) {
            accordionHeader.addEventListener('click', function(event) {
                if (event.target !== enableRipeningProgramCheckbox && event.target.tagName !== 'LABEL') {
                    enableRipeningProgramCheckbox.checked = !enableRipeningProgramCheckbox.checked;
                    toggleRipeningProgramSection();
                }
            });
        }
    }

    // Add new ripening step field
    let stepIndex = ripeningProgramStepsList.children.length;

    function addRipeningStepField(initialData = {}) {
        const newStepItem = document.createElement('div');
        newStepItem.classList.add('reifebuch-ripening-step-item');

        newStepItem.innerHTML = `
            <h5>Schritt <span class="reifebuch-step-number">${stepIndex + 1}</span></h5>
            <div class="reifebuch-row reifebuch-three-cols">
                <div class="reifebuch-form-group">
                    <label for="reifebuch-stepDuration-${stepIndex}">Dauer (Stunden):</label>
                    <input type="number" id="reifebuch-stepDuration-${stepIndex}" name="reifebuch_step_duration[]" class="reifebuch-step-duration" value="${initialData.duration_h || ''}" required>
                </div>
                <div class="reifebuch-form-group">
                    <label for="reifebuch-stepTemp-${stepIndex}">Zieltemperatur (°C):</label>
                    <input type="number" step="0.1" id="reifebuch-stepTemp-${stepIndex}" name="reifebuch_step_temp[]" class="reifebuch-step-temp" value="${initialData.target_temp || ''}">
                </div>
                <div class="reifebuch-form-group">
                    <label for="reifebuch-stepHumidity-${stepIndex}">Zielluftfeuchtigkeit (%):</label>
                    <input type="number" step="1" id="reifebuch-stepHumidity-${stepIndex}" name="reifebuch_step_humidity[]" class="reifebuch-step-humidity" value="${initialData.target_humidity || ''}">
                </div>
            </div>
            <div class="reifebuch-row reifebuch-two-cols">
               <div class="reifebuch-form-group reifebuch-mode-input-col">
                    <label for="reifebuch-stepModeId-${stepIndex}">Modus ID:</label>
                    <input type="number" id="reifebuch-stepModeId-${stepIndex}" name="reifebuch_step_mode_id[]" class="reifebuch-step-mode-id" value="${initialData.mode_id || ''}" list="reifebuch-mode-suggestions">
                </div>
                <div class="reifebuch-mode-info-col">
                    <small>Modus 1: Vollregelung</small><br>
                    <small>Modus 2: nur Temperatur</small>
                </div>
            </div>
            <div class="reifebuch-form-group">
                <label for="reifebuch-stepNotes-${stepIndex}">Notizen:</label>
                <textarea id="reifebuch-stepNotes-${stepIndex}" name="reifebuch_step_notes[]" class="reifebuch-step-notes" rows="2">${initialData.notes || ''}</textarea>
            </div>
            <button type="button" class="reifebuch-remove-step-btn reifebuch-action-btn reifebuch-cancel-btn">Schritt entfernen</button>
        `;
        
        ripeningProgramStepsList.appendChild(newStepItem);

        // Event listener for "Remove Step" button
        newStepItem.querySelector('.reifebuch-remove-step-btn').addEventListener('click', function() {
            newStepItem.remove();
            updateStepNumbers();
        });

        updateStepNumbers();
    }

    // Event listener for "Add Step" button
    if (addRipeningStepBtn) {
        addRipeningStepBtn.addEventListener('click', function() {
            addRipeningStepField();
        });
    }

    // Update step numbers and name attributes
    function updateStepNumbers() {
        const stepItems = ripeningProgramStepsList.querySelectorAll('.reifebuch-ripening-step-item');
        stepItems.forEach((item, index) => {
            // Update displayed step number
            item.querySelector('.reifebuch-step-number').textContent = index + 1;

            // Update id and name attributes of input fields
            item.querySelector('.reifebuch-step-duration').id = `reifebuch-stepDuration-${index}`;
            item.querySelector('.reifebuch-step-duration').name = `reifebuch_step_duration[${index}]`;

            item.querySelector('.reifebuch-step-temp').id = `reifebuch-stepTemp-${index}`;
            item.querySelector('.reifebuch-step-temp').name = `reifebuch_step_temp[${index}]`;

            item.querySelector('.reifebuch-step-humidity').id = `reifebuch-stepHumidity-${index}`;
            item.querySelector('.reifebuch-step-humidity').name = `reifebuch_step_humidity[${index}]`;

            item.querySelector('.reifebuch-step-mode-id').id = `reifebuch-stepModeId-${index}`;
            item.querySelector('.reifebuch-step-mode-id').name = `reifebuch_step_mode_id[${index}]`;

            item.querySelector('.reifebuch-step-notes').id = `reifebuch-stepNotes-${index}`;
            item.querySelector('.reifebuch-step-notes').name = `reifebuch_step_notes[${index}]`;

            item.dataset.stepIndex = index;
        });
    }
    
    // Event listeners for existing "Remove Step" buttons (on page load)
    ripeningProgramStepsList.querySelectorAll('.reifebuch-remove-step-btn').forEach(button => {
        button.addEventListener('click', function() {
            this.closest('.reifebuch-ripening-step-item').remove();
            updateStepNumbers();
        });
    });

    // Render existing steps on page load (if passed by PHP)
    if (typeof reifebuch_initial_ripening_steps !== 'undefined' && reifebuch_initial_ripening_steps.length > 0) {
        reifebuch_initial_ripening_steps.forEach(step => {
            addRipeningStepField(step);
        });
    }
    
    // Ensure step numbers are correct after loading initial steps
    updateStepNumbers();   
});