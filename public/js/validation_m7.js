document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form.js-validate');

    forms.forEach((form) => {
        form.addEventListener('submit', (e) => {
            let isValid = true;
            const inputs = form.querySelectorAll('[data-rules]');

            inputs.forEach((input) => {
                const rules = input.dataset.rules.split('|');
                const val = input.value.trim();
                const errorEl = input.closest('.field')?.querySelector('.field-error');
                let errorMsg = '';

                for (const rule of rules) {
                    if (rule === 'required' && val === '') {
                        errorMsg = 'Ce champ est obligatoire.';
                        break;
                    }
                    if (rule.startsWith('minlen:')) {
                        const minLen = parseInt(rule.split(':')[1], 10);
                        if (val.length < minLen) {
                            errorMsg = `Minimum ${minLen} caractères requis.`;
                            break;
                        }
                    }
                    if (rule === 'number' && (val === '' || isNaN(Number(val)))) {
                        errorMsg = 'Veuillez saisir un nombre valide.';
                        break;
                    }
                    if (rule.startsWith('min:')) {
                        const minVal = parseFloat(rule.split(':')[1]);
                        if (parseFloat(val) < minVal) {
                            errorMsg = `La valeur doit être supérieure ou égale à ${minVal}.`;
                            break;
                        }
                    }
                    if (rule.startsWith('max:')) {
                        const maxVal = parseFloat(rule.split(':')[1]);
                        if (parseFloat(val) > maxVal) {
                            errorMsg = `La valeur ne doit pas dépasser ${maxVal}.`;
                            break;
                        }
                    }
                    if (rule === 'future_date' && val !== '') {
                        const today = new Date().toISOString().split('T')[0];
                        if (val < today) {
                            errorMsg = 'La date ne peut pas être dans le passé.';
                            break;
                        }
                    }
                }

                if (errorEl) {
                    errorEl.textContent = errorMsg;
                    errorEl.style.color = '#d32f2f';
                }
                if (errorMsg !== '') {
                    input.style.borderColor = '#d32f2f';
                    isValid = false;
                } else {
                    input.style.borderColor = '';
                }
            });

            if (!isValid) {
                e.preventDefault();
            }
        });
    });
});
