import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

const PALETTE = {
    green: '#059669',
    greenSoft: 'rgba(16, 185, 129, 0.14)',
    lime: '#84cc16',
    amber: '#f59e0b',
    rose: '#e11d48',
    sky: '#0ea5e9',
    slate: '#64748b',
};

const MEAL_TYPES = [
    { value: 'breakfast', label: 'Desayuno' },
    { value: 'morning_snack', label: 'Colación matutina' },
    { value: 'lunch', label: 'Comida' },
    { value: 'afternoon_snack', label: 'Colación vespertina' },
    { value: 'dinner', label: 'Cena' },
];

const EQUIVALENCE_GROUPS = [
    'Cereales y tubérculos',
    'Leguminosas',
    'Proteínas animales',
    'Lácteos',
    'Frutas',
    'Verduras',
    'Grasas saludables',
    'Libre / ocasional',
];

let uidCounter = 0;

Alpine.data('mealPlanBuilder', (config = {}) => ({
    daysCount: config.daysCount || 5,
    activeDay: 1,
    items: (config.items || []).map((item) => ({
        uid: ++uidCounter,
        day_number: Number(item.day_number) || 1,
        meal_type: item.meal_type || 'breakfast',
        food: item.food || '',
        portion: item.portion || '',
        equivalence_group: item.equivalence_group || '',
        calories: Number(item.calories) || 0,
        protein_g: Number(item.protein_g) || 0,
        carbs_g: Number(item.carbs_g) || 0,
        fat_g: Number(item.fat_g) || 0,
    })),
    mealTypes: MEAL_TYPES,
    equivalenceGroups: EQUIVALENCE_GROUPS,

    init() {
        this.$watch('daysCount', (value) => {
            const count = Math.min(7, Math.max(1, Number(value) || 1));
            this.items = this.items.filter((item) => item.day_number <= count);
            if (this.activeDay > count) {
                this.activeDay = count;
            }
        });
    },

    newItem(mealType) {
        return {
            uid: ++uidCounter,
            day_number: this.activeDay,
            meal_type: mealType,
            food: '',
            portion: '',
            equivalence_group: '',
            calories: 0,
            protein_g: 0,
            carbs_g: 0,
            fat_g: 0,
        };
    },

    addItem(mealType) {
        this.items.push(this.newItem(mealType));
        this.$nextTick(() => {
            const rows = this.$root.querySelectorAll(`[data-meal="${mealType}"][data-day="${this.activeDay}"] input[data-field="food"]`);
            const last = rows[rows.length - 1];
            if (last) {
                last.focus();
            }
        });
    },

    removeItem(uid) {
        this.items = this.items.filter((item) => item.uid !== uid);
    },

    itemsFor(day, mealType) {
        return this.items.filter((item) => item.day_number === day && item.meal_type === mealType);
    },

    mealTotals(day, mealType) {
        return this.itemsFor(day, mealType).reduce(
            (totals, item) => ({
                calories: totals.calories + (Number(item.calories) || 0),
                protein_g: totals.protein_g + (Number(item.protein_g) || 0),
                carbs_g: totals.carbs_g + (Number(item.carbs_g) || 0),
                fat_g: totals.fat_g + (Number(item.fat_g) || 0),
            }),
            { calories: 0, protein_g: 0, carbs_g: 0, fat_g: 0 },
        );
    },

    dayTotals(day) {
        return this.mealTypes.reduce(
            (totals, meal) => {
                const partial = this.mealTotals(day, meal.value);
                return {
                    calories: totals.calories + partial.calories,
                    protein_g: totals.protein_g + partial.protein_g,
                    carbs_g: totals.carbs_g + partial.carbs_g,
                    fat_g: totals.fat_g + partial.fat_g,
                };
            },
            { calories: 0, protein_g: 0, carbs_g: 0, fat_g: 0 },
        );
    },

    get planTotals() {
        let calories = 0;
        let protein = 0;
        let carbs = 0;
        let fat = 0;
        this.items.forEach((item) => {
            calories += Number(item.calories) || 0;
            protein += Number(item.protein_g) || 0;
            carbs += Number(item.carbs_g) || 0;
            fat += Number(item.fat_g) || 0;
        });
        return { calories, protein_g: protein, carbs_g: carbs, fat_g: fat };
    },

    get averageCalories() {
        return Math.round(this.planTotals.calories / Math.max(1, Number(this.daysCount) || 1));
    },

    get averageProtein() {
        return Math.round(this.planTotals.protein_g / Math.max(1, Number(this.daysCount) || 1));
    },

    get averageCarbs() {
        return Math.round(this.planTotals.carbs_g / Math.max(1, Number(this.daysCount) || 1));
    },

    get averageFat() {
        return Math.round(this.planTotals.fat_g / Math.max(1, Number(this.daysCount) || 1));
    },

    dayLabel(day) {
        return `Día ${day}`;
    },

    mealLabel(value) {
        return this.mealTypes.find((meal) => meal.value === value)?.label || value;
    },

    format(value) {
        return new Intl.NumberFormat('es-MX').format(Math.round(Number(value) || 0));
    },

    addDaysToDate(dateString, days) {
        if (!dateString) {
            return '';
        }
        const date = new Date(`${dateString}T12:00:00`);
        date.setDate(date.getDate() + Number(days || 0));
        return date.toISOString().slice(0, 10);
    },
}));

const initCharts = () => {
    document.querySelectorAll('script[data-chart-config]').forEach((script) => {
        const canvas = document.getElementById(script.dataset.chartConfig);
        if (!canvas || canvas.dataset.chartReady === '1') {
            return;
        }

        let config;
        try {
            config = JSON.parse(script.textContent);
        } catch {
            return;
        }

        if (typeof config?.type !== 'string') {
            return;
        }

        canvas.dataset.chartReady = '1';
        new Chart(canvas, config);
    });
};

initCharts();
document.addEventListener('DOMContentLoaded', initCharts);

Alpine.start();

window.NutriDesk = { PALETTE };
