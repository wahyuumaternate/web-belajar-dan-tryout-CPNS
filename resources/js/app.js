import 'flowbite';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import confirmDialog from './confirm-dialog';
import quizExam from './quiz-exam';
import initLandingEffects from './landing-effects';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('confirmDialog', confirmDialog);
Alpine.data('quizExam', quizExam);

Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLandingEffects);
} else {
    initLandingEffects();
}
