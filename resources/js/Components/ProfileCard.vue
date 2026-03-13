<script setup lang="ts">
import type { Profile } from '@/types/profile';

defineProps<{ profile: Profile }>();
</script>

<template>
  <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
    <p class="text-sm font-semibold text-gray-900">@{{ profile.username }}</p>
    <p v-if="profile.name" class="mt-1 text-sm text-gray-700">{{ profile.name }}</p>
    <p v-if="profile.bio" class="mt-2 text-xs text-gray-500 line-clamp-3">{{ profile.bio }}</p>
    <p class="mt-2 text-xs text-gray-400">
      Likes: {{ profile.likes_count.toLocaleString() }}
    </p>
  </div>
</template>
