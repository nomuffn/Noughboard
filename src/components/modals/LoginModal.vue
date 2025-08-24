<template>
    <div class="login-modal modal-card" style="width: auto">
        <header class="modal-card-head">
            <p class="modal-card-title">Login or Register</p>
        </header>
        <section class="modal-card-body">
            <div class="field">
                <label class="label">Name (for registration)</label>
                <PInputText v-model="name" placeholder="Your Name" class="w-full" />
            </div>

            <div class="field mt-4">
                <label class="label">Email</label>
                <PInputText v-model="email" type="email" placeholder="Your Email" class="w-full" />
            </div>

            <div class="field mt-4">
                <label class="label">Password</label>
                <PInputText v-model="password" type="password" placeholder="Your Password" class="w-full" @keyup.enter.native="login" />
            </div>

            <div v-if="error" class="notification is-danger mt-4">
                {{ error }}
            </div>
        </section>
        <footer class="modal-card-foot justify-end">
            <Button
                label="Close"
                class="mx-2 ml-auto p-button-secondary"
                @click="$emit('close')"
            />
            <Button
                label="Register"
                class="mx-2"
                @click="register"
                :disabled="!email || !password || !name"
            />
            <Button
                label="Login"
                @click="login"
                :disabled="!email || !password"
            />
        </footer>
    </div>
</template>

<script>
export default {
    data() {
        return {
            name: '',
            email: '',
            password: '',
            error: null,
        };
    },
    methods: {
        login() {
            this.error = null;
            this.$emit('login', {
                email: this.email,
                password: this.password,
            });
        },
        register() {
            this.error = null;
            this.$emit('register', {
                name: this.name,
                email: this.email,
                password: this.password,
            });
        },
    },
};
</script>

<style lang="scss">
.login-modal {
    .p-inputtext {
        width: 100%;
    }
}
</style>
