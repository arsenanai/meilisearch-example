<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProfileCard from '@/Components/ProfileCard.vue';
import type { Profile } from '@/types/profile';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({ layout: AuthenticatedLayout });

interface Benchmark {
  method: string;
  time: string;
  ns: number;
  count: number;
}

interface BenchmarkResponse extends Benchmark {
  profiles: Profile[];
}

const props = defineProps<{
  authUsername: string;
  flash?: {
    status?: string;
  };
}>();

const searchQuery = ref('');
const benchmarks  = ref<Benchmark[]>([]);
const profiles    = ref<Profile[]>([]);
const searching   = ref(false);

const METHODS = ['meilisearch', 'eloquent', 'rawsql', 'pdo'] as const;

async function search(): Promise<void> {
  const q = searchQuery.value.trim();
  if (!q) return;

  searching.value = true;
  benchmarks.value = [];
  profiles.value   = [];

  const results: BenchmarkResponse[] = await Promise.all(
    METHODS.map(m =>
      fetch(`/profiles/benchmark?method=${m}&q=${encodeURIComponent(q)}&limit=20`)
        .then(r => r.json()),
    ),
  );

  benchmarks.value = results.map(({ method, time, ns, count }) => ({ method, time, ns, count }));
  profiles.value   = results.find(r => r.profiles?.length > 0)?.profiles ?? [];
  searching.value  = false;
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
        <h2 class="mb-4 text-base font-semibold text-gray-800">Search Profiles across 1M entries</h2>
        <form @submit.prevent="search" class="mb-6 flex gap-3">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="e.g. user_500, User 12, Bio 999, abc, abc efg"
            class="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
          />
          <button
            type="submit"
            :disabled="searching"
            class="rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900 disabled:opacity-50"
          >
            {{ searching ? 'Searching...' : 'Search' }}
          </button>
        </form>

        <div v-if="searching" class="mb-6 text-sm text-gray-500">Running 4 searches in parallel…</div>

        <div v-if="benchmarks.length > 0" class="mb-6 rounded-lg border border-gray-200 bg-white shadow-sm overflow-hidden">
          <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="px-4 py-2 text-left font-medium text-gray-600">Method</th>
                <th class="px-4 py-2 text-right font-medium text-gray-600">Time</th>
                <th class="px-4 py-2 text-right font-medium text-gray-600">Results</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="b in benchmarks"
                :key="b.method"
                class="border-b border-gray-100 last:border-0"
                :class="b.ns === Math.min(...benchmarks.map(x => x.ns)) ? 'bg-green-50' : ''"
              >
                <td class="px-4 py-2 font-medium text-gray-800">{{ b.method }}</td>
                <td class="px-4 py-2 text-right tabular-nums" :class="b.ns === Math.min(...benchmarks.map(x => x.ns)) ? 'text-green-700 font-semibold' : 'text-gray-700'">
                  {{ b.time }}
                </td>
                <td class="px-4 py-2 text-right text-gray-500">{{ b.count }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="profiles.length > 0" class="grid gap-4">
          <ProfileCard v-for="profile in profiles" :key="profile.id" :profile="profile" />
        </div>
        <p v-else-if="benchmarks.length > 0" class="text-sm text-gray-500">
          No profiles found for "{{ searchQuery }}".
        </p>
      </section>
    </div>
  </div>
</template>
