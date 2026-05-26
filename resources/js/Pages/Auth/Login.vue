<script setup>
import { useForm, Head } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Log in" />

        <div class="mb-4 text-center">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Welcome back</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Please enter your details to sign in.</p>
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <label for="email" class="form-label">Email Address</label>
                <input 
                    id="email" 
                    type="email" 
                    class="input mt-1" 
                    :class="{ 'error': form.errors.email }"
                    v-model="form.email" 
                    required 
                    autofocus 
                    autocomplete="username" 
                />
                <div v-if="form.errors.email" class="form-error mt-1">{{ form.errors.email }}</div>
            </div>

            <div>
                <label for="password" class="form-label">Password</label>
                <input 
                    id="password" 
                    type="password" 
                    class="input mt-1" 
                    :class="{ 'error': form.errors.password }"
                    v-model="form.password" 
                    required 
                    autocomplete="current-password" 
                />
                <div v-if="form.errors.password" class="form-error mt-1">{{ form.errors.password }}</div>
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center">
                    <input type="checkbox" name="remember" v-model="form.remember" class="checkbox" />
                    <span class="ml-2 text-sm font-medium text-gray-600">Remember me</span>
                </label>
                
                <a href="#" class="text-sm font-semibold text-teal-dark hover:text-teal-darker transition-colors">
                    Forgot password?
                </a>
            </div>

            <div>
                <button 
                    type="submit" 
                    class="btn btn-primary w-full"
                    :disabled="form.processing"
                >
                    Sign in
                </button>
            </div>
        </form>
    </GuestLayout>
</template>
