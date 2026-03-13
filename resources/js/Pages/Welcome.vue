<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();
</script>

<template>
    <Head title="OF Profile Scraper" />
    <div class="min-h-screen bg-gray-50 text-gray-900">
        <header class="flex items-center justify-between px-8 py-5 bg-white border-b border-gray-200">
            <span class="text-lg font-semibold tracking-tight">OF Profile Scraper</span>
            <nav v-if="canLogin" class="flex gap-3">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="rounded-md px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700"
                >
                    Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="rounded-md px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 hover:bg-gray-100"
                    >
                        Log in
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="rounded-md px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700"
                    >
                        Register
                    </Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto max-w-3xl px-6 py-24 text-center">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">OnlyFans Profile Scraper</h1>
            <p class="text-lg text-gray-500 mb-10">
                Scrape and search OnlyFans creator profiles. Register to get started.
            </p>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3 text-left mb-12">
                <div class="rounded-lg bg-white border border-gray-200 p-6 shadow-sm">
                    <div class="text-2xl mb-3">🔍</div>
                    <h2 class="font-semibold text-gray-800 mb-1">Scrape Profiles</h2>
                    <p class="text-sm text-gray-500">Submit an OnlyFans username and queue a background scrape job.</p>
                </div>
                <div class="rounded-lg bg-white border border-gray-200 p-6 shadow-sm">
                    <div class="text-2xl mb-3">💾</div>
                    <h2 class="font-semibold text-gray-800 mb-1">Store Results</h2>
                    <p class="text-sm text-gray-500">Profile data including name, bio, and stats are persisted to the database.</p>
                </div>
                <div class="rounded-lg bg-white border border-gray-200 p-6 shadow-sm">
                    <div class="text-2xl mb-3">🔎</div>
                    <h2 class="font-semibold text-gray-800 mb-1">Search</h2>
                    <p class="text-sm text-gray-500">Full-text search across scraped profiles by username, name, or bio.</p>
                </div>
            </div>

            <div v-if="!$page.props.auth.user" class="flex justify-center gap-4">
                <Link
                    v-if="canRegister"
                    :href="route('register')"
                    class="rounded-md px-6 py-3 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700"
                >
                    Get Started
                </Link>
                <Link
                    v-if="canLogin"
                    :href="route('login')"
                    class="rounded-md px-6 py-3 text-sm font-medium text-gray-700 border border-gray-300 hover:bg-gray-100"
                >
                    Log in
                </Link>
            </div>
            <div v-else>
                <Link
                    :href="route('profiles.index')"
                    class="rounded-md px-6 py-3 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700"
                >
                    Go to Scraper
                </Link>
            </div>
        </main>
    </div>
</template>
