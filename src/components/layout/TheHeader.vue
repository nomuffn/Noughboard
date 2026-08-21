<template>
    <div class="flex self-center items-center">
        <Button
            icon="pi pi-angle-left"
            class="m-3 p-button-text"
            @click="$emit('select-dashboard', false)"
        />

        <Dropdown
            class="dashboard-selector"
            :value="selectedDashboard"
            @input="onSelect"
            @change="onSelect($event.value)"
            :options="dashboards"
            optionLabel="title"
        />

        <Button
            icon="pi pi-angle-right"
            class="m-3 p-button-text"
            @click="$emit('select-dashboard', true)"
        />

        <div class="ml-auto flex items-center">
            <!-- <Button v-if="!user" label="Login" @click="$emit('show-login-modal')" /> -->
            <div v-if="user" class="flex items-center">
                <span class="mr-4">Welcome, {{ user.name }}</span>
                <Button label="Logout" @click="$emit('logout')" class="p-button-secondary" />
            </div>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        dashboards: {
            type: Array,
            required: true,
        },
        selectedDashboard: {
            type: Object,
            default: null,
        },
        user: {
            type: Object,
            default: null,
        },
    },
    emits: ['select-dashboard', 'update:selectedDashboard', 'show-login-modal', 'logout'],
    methods: {
        onSelect(val) {
            if (val) {
                this.$emit('update:selectedDashboard', val)
            }
        },
    },
}
</script>
