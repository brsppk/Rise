import { createApp } from 'vue';
import Test from './components/Test.vue'
import AddUserForm from './components/AddUserForm.vue'
import PWRDashboard from './components/PWRDashboard.vue'

import './bootstrap';
/*
  Add custom scripts here
*/
import.meta.glob([
  '../assets/img/**',
  // '../assets/json/**',
  '../assets/vendor/fonts/**'
]);

const app = createApp({});

// Register component
app.component('vue-test', Test);
app.component('add-user-form', AddUserForm);
app.component('pwr-dashboard',PWRDashboard);


// Mount on class - Vue will work inside any element with this class
document.addEventListener('DOMContentLoaded', function() {
    const elements = document.querySelectorAll('.vue-app');
    elements.forEach(element => {
        app.mount(element);
    });
});
