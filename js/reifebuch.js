/**
 * ReifeBuch WBCE Module - Recipe Portion Calculator JavaScript
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

document.addEventListener("DOMContentLoaded", function() {
    const servingsInput = document.getElementById("servings-input");

    if (servingsInput) {
        const ingredientAmountSpans = document.querySelectorAll(".ingredient-amount");
        const originalServings = parseFloat(servingsInput.value); 

        // Format numbers with up to 3 decimal places and comma as decimal separator
        function formatIngredientAmount(amount) {
            let formatted = amount.toFixed(3);

            // Remove trailing zeros
            if (formatted.endsWith('.000')) {
                formatted = formatted.slice(0, -4);
            } else {
                formatted = formatted.replace(/(\.\d*?[1-9])0+$/, '$1');
            }
            
            // Replace dot with comma for German display
            return formatted.replace('.', ',');
        }

        // Update ingredient quantities based on serving input
        function updateIngredientQuantities() {
            let displayValue = servingsInput.value.trim();

            let calculatedServings;
            if (displayValue === '' || isNaN(parseFloat(displayValue))) {
                calculatedServings = 0; 
            } else {
                calculatedServings = parseFloat(displayValue);
                if (calculatedServings < 0) {
                    calculatedServings = 0;
                }
            }

            // Prevent division by zero
            if (originalServings === 0) {
                console.warn("Original servings are 0. Ingredients cannot be scaled.");
                ingredientAmountSpans.forEach(span => {
                    span.textContent = formatIngredientAmount(0);
                });
                return;
            }

            const conversionFactor = calculatedServings / originalServings;

            ingredientAmountSpans.forEach(span => {
                const originalAmount = parseFloat(span.dataset.originalAmount);
                const newAmount = originalAmount * conversionFactor;
                span.textContent = formatIngredientAmount(newAmount);
            });
        }

        // Add event listener for input changes
        servingsInput.addEventListener('input', updateIngredientQuantities);

        // Initial call to ensure correct display on page load
        updateIngredientQuantities();
    }
});