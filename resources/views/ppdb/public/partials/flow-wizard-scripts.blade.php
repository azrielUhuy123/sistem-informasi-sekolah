<script>
    document.addEventListener('DOMContentLoaded', () => {
        const wizard = document.querySelector('[data-ppdb-wizard]');
        if (!wizard) return;

        const steps = [...wizard.querySelectorAll('[data-ppdb-wizard-step]')];
        const connectors = [...wizard.querySelectorAll('[data-ppdb-wizard-connector]')];
        let activeIndex = 0;

        steps.forEach((step, index) => {
            step.style.setProperty(
                '--wizard-step-center',
                `${((index + 0.5) / steps.length) * 100}%`
            );
        });

        connectors.forEach((connector, index) => {
            connector.style.setProperty(
                '--wizard-connector-start',
                `${((index + 0.5) / steps.length) * 100}%`
            );
            connector.style.setProperty(
                '--wizard-connector-width',
                `${100 / steps.length}%`
            );
        });

        const renderStep = () => {
            steps.forEach((step, index) => {
                const status = index === activeIndex
                    ? 'active'
                    : index < activeIndex
                        ? 'complete'
                        : 'pending';
                const indicator = step.querySelector('[data-ppdb-step-indicator]');
                const content = step.querySelector('[data-ppdb-step-content]');
                const title = step.querySelector('[data-ppdb-step-title]')?.textContent.trim() || '';

                step.dataset.status = status;

                if (status === 'active') step.setAttribute('aria-current', 'step');
                else step.removeAttribute('aria-current');

                if (indicator) {
                    indicator.classList.remove(
                        'bi-check-circle-fill',
                        'bi-circle-fill',
                        'bi-circle'
                    );
                    const iconClass = {
                        complete: 'bi-check-circle-fill',
                        active: 'bi-circle-fill',
                        pending: 'bi-circle'
                    };

                    indicator.classList.add(iconClass[status]);
                    indicator.setAttribute(
                        'aria-label',
                        `Langkah ${index + 1}: ${title}, ${status}`
                    );
                }

                if (content) content.hidden = index !== activeIndex;
            });

            connectors.forEach((connector, index) => {
                connector.dataset.status = index < activeIndex ? 'complete' : 'pending';
            });
        };

        wizard.addEventListener('click', (event) => {
            const nextButton = event.target.closest('[data-ppdb-wizard-next]');
            const previousButton = event.target.closest('[data-ppdb-wizard-previous]');
            if (!nextButton && !previousButton) return;

            activeIndex += nextButton ? 1 : -1;
            activeIndex = Math.max(0, Math.min(activeIndex, steps.length - 1));
            renderStep();
        });

        renderStep();
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-flow-confirmation]').forEach((modal) => {
            const agreement = modal.querySelector('[data-flow-confirmation-agreement]');
            const continueButton = modal.querySelector('[data-flow-confirmation-continue]');

            if (!agreement || !continueButton) return;

            agreement.addEventListener('change', () => {
                continueButton.disabled = !agreement.checked;
            });

            continueButton.addEventListener('click', () => {
                if (agreement.checked) {
                    window.location.href = continueButton.dataset.formUrl;
                }
            });

            modal.addEventListener('hidden.bs.modal', () => {
                agreement.checked = false;
                continueButton.disabled = true;
            });
        });
    });
</script>
