<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProfileCard from '@/Components/ProfileCard.vue';
import type { Profile } from '@/types/profile';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps<{
  query: string;
  profiles: Profile[];
  authUsername: string;
  flash?: {
    status?: string;
  };
}>();

const searchQuery = ref('');
function search(): void {
  router.get('/profiles', { q: searchQuery.value }, { preserveState: true });
}

const scrapeForm = useForm({ username: props.authUsername ?? '' });
function submitScrape(): void {
  scrapeForm.post('/profiles', {
    onSuccess: () => { scrapeForm.reset(); },
  });
}
</script>

<template>
  <div class="min-h-screen bg-gray-50 py-10">
    <div class="mx-auto max-w-3xl px-4">
      <h1 class="mb-8 text-2xl font-bold text-gray-900">OnlyFans Profile Scraper</h1>

      <section class="mb-8 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-base font-semibold text-gray-800">Scrape a Profile</h2>
        <form @submit.prevent="submitScrape" class="flex gap-3">
          <input
            v-model="scrapeForm.username"
            type="text"
            placeholder="OnlyFans username"
            class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
            required
          />
          <button
            type="submit"
            :disabled="scrapeForm.processing"
            class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
          >
            {{ scrapeForm.processing ? 'Queuing...' : 'Scrape' }}
          </button>
        </form>
        <p v-if="scrapeForm.errors.username" class="mt-2 text-xs text-red-500">
          {{ scrapeForm.errors.username }}
        </p>
        <p v-if="$page.props.flash?.status" class="mt-2 text-xs text-green-600">
          {{ $page.props.flash.status }}
        </p>
      </section>

      <section>
        <h2 class="mb-4 text-base font-semibold text-gray-800">Search Profiles</h2>
        <form @submit.prevent="search" class="mb-6 flex gap-3">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search by username, name or bio..."
            class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
          />
          <button
            type="submit"
            class="rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900"
          >
            Search
          </button>
        </form>

        <div v-if="profiles.length > 0" class="grid gap-4">
          <ProfileCard v-for="profile in profiles" :key="profile.id" :profile="profile" />
        </div>
        <p v-else-if="query" class="text-sm text-gray-500">
          No profiles found for "{{ query }}".
        </p>
      </section>
    </div>
  </div>
</template>
