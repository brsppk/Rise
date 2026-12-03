<template>
    <div class="alert alert-success">
        <h4>✅ Vue is Working!</h4>
        <p>{{ message }}</p>
        <button class="btn btn-primary" @click="changeMessage">
            Click to Test
        </button>
    </div>
</template>

<script>
export default {
    name: 'VueTest', // Add name to component
    data() {
        return {
            message: 'Hello from Vue component!'
        }
    },
    methods: {
        changeMessage() {
            this.message = 'Vue is successfully installed and working!';
        }
    }
}
</script>
