/**
 * ReifeBuch WBCE Module - Recipe List Accordion JavaScript
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

document.addEventListener('DOMContentLoaded', function() {
    const accordionHeaders = document.querySelectorAll('.reifeschrank-accordion-header');

    accordionHeaders.forEach(header => {
        header.addEventListener('click', function(event) {
            const content = this.nextElementSibling;
            const isExpanded = this.getAttribute('aria-expanded') === 'true';
            const clickedLevel = parseInt(this.dataset.level);

            // Close other accordions on the same nesting level
            const parentContent = this.closest('.reifeschrank-accordion-content') || document.querySelector('.reifeschrank-accordion');

            if (parentContent) {
                parentContent.querySelectorAll('.reifeschrank-accordion-header[aria-expanded="true"]').forEach(openHeader => {
                    if (openHeader !== this && parseInt(openHeader.dataset.level) === clickedLevel) {
                        openHeader.setAttribute('aria-expanded', 'false');
                        openHeader.nextElementSibling.classList.remove('reifeschrank-is-open');
                    }
                });
            }

            // Toggle current accordion state
            if (isExpanded) {
                this.setAttribute('aria-expanded', 'false');
                content.classList.remove('reifeschrank-is-open');
            } else {
                this.setAttribute('aria-expanded', 'true');
                content.classList.add('reifeschrank-is-open');
            }
        });
    });
});