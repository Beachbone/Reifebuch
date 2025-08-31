/**
 * ReifeBuch WBCE Module - Admin Recipe List Accordion JavaScript
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

document.addEventListener('DOMContentLoaded', function() {
    const accordionHeaders = document.querySelectorAll('.accordion-header');

    accordionHeaders.forEach(header => {
        header.addEventListener('click', function(event) {
            const content = this.nextElementSibling;
            const isExpanded = this.getAttribute('aria-expanded') === 'true';
            const clickedLevel = parseInt(this.dataset.level);

            // Close other accordions on the same nesting level
            const parentContent = this.closest('.accordion-content') || document.querySelector('.reifebuch-accordion');
            
            if (parentContent) {
                parentContent.querySelectorAll('.accordion-header[aria-expanded="true"]').forEach(openHeader => {
                    if (openHeader !== this && parseInt(openHeader.dataset.level) === clickedLevel) {
                        openHeader.setAttribute('aria-expanded', 'false');
                        openHeader.nextElementSibling.classList.remove('is-open');
                    }
                });
            }

            // Toggle current accordion state
            if (isExpanded) {
                this.setAttribute('aria-expanded', 'false');
                content.classList.remove('is-open');
            } else {
                this.setAttribute('aria-expanded', 'true');
                content.classList.add('is-open');
            }
        });
    });
});