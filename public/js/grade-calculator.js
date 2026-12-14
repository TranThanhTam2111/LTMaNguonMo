for (const form of document.querySelectorAll('[data-grade-form]')) {
    const weightOptions = JSON.parse(form.dataset.weightOptions);
    const midtermInput = form.querySelector('[data-midterm-share]');
    const midtermWeightLabel = form.querySelector('[data-midterm-weight]');
    const finalWeightLabel = form.querySelector('[data-final-weight]');
    const rows = form.querySelectorAll('[data-grade-row]');

    function currentWeights() {
        return weightOptions[midtermInput.value || form.dataset.savedShare];
    }

    function updateRow(row, [attendanceWeight, midtermWeight, finalWeight]) {
        const scores = [...row.querySelectorAll('[data-grade-component]')].map(input =>
            input.validity.valid ? Math.round(input.valueAsNumber * 100) : NaN
        );
        const [attendance, midterm, final] = scores;
        const weighted = attendance * attendanceWeight + midterm * midtermWeight + final * finalWeight;
        row.querySelector('[data-grade-overall]').value = Number.isFinite(weighted)
            ? (Math.round(weighted / 100000) / 10).toFixed(1)
            : '';
    }

    function updateWeights() {
        const weights = currentWeights();
        const [, midtermWeight, finalWeight] = weights;
        midtermWeightLabel.textContent = `${midtermWeight / 100}%`;
        finalWeightLabel.textContent = `${finalWeight / 100}%`;

        for (const row of rows) {
            updateRow(row, weights);
        }
    }

    midtermInput.addEventListener('change', updateWeights);
    form.addEventListener('input', event => {
        const input = event.target;
        if (input.matches('[data-grade-component]')) {
            updateRow(input.closest('[data-grade-row]'), currentWeights());
        }
    });

    updateWeights();
}
