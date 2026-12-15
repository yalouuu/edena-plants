<script setup>
import { RouterView } from 'vue-router'
import NavBar from '@/components/nav-bar.vue'
import Footer_ from './components/footer_.vue';
</script>

<template>
  <NavBar />

  <RouterView />

  <Footer_ />
</template>