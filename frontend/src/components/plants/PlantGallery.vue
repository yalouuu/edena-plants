<script setup>
import { ref } from "vue";
import PlantPicture from "./PlantPicture.vue";

defineProps({ photos: { type: Array, required: true } });

const selectedIndex = ref(0);
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="aspect-[3/2] overflow-hidden rounded-lg">
      <PlantPicture :photo="photos[selectedIndex]" is-priority />
    </div>
    <ul v-if="photos.length > 1" class="grid grid-cols-3 gap-4">
      <li v-for="(photo, index) in photos" :key="photo.id">
        <button
          type="button"
          class="block aspect-square w-full cursor-pointer overflow-hidden rounded-lg border-4"
          :class="index === selectedIndex ? 'border-mint' : 'border-transparent'"
          :aria-pressed="index === selectedIndex"
          :aria-label="`Afficher la photo ${index + 1} sur ${photos.length}`"
          @click="selectedIndex = index"
        >
          <img :src="photo.path" alt="" loading="lazy" class="size-full object-cover" />
        </button>
      </li>
    </ul>
  </div>
</template>
