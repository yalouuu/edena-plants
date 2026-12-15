<script setup>
import { request } from "@/api/client";
import PageTitle from "@/components/ui/PageTitle.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";
import { CARE_TIP_ICONS } from "@/utils/careTipIcons";

const { data: tips, error, isLoading, load } = useRequest(() => request("GET", "/care_tips"));
load();

/** 1 becomes "01", as in the mock-up. */
const stepNumber = (index) => String(index + 1).padStart(2, "0");
</script>

<template>
  <section class="bg-forest px-5 py-12 text-cream">
    <PageTitle>À la réception</PageTitle>

    <!-- The loading and error texts are dark, so they need a light background here. -->
    <div :class="{ 'mx-auto mt-10 max-w-xl rounded-lg bg-cream text-ink': isLoading || error }">
      <RequestState :is-loading="isLoading" :error="error" @retry="load">
        <ol class="mx-auto mt-10 grid max-w-6xl gap-8 sm:grid-cols-2 lg:grid-cols-3">
          <li
            v-for="(tip, index) in tips"
            :key="tip.id"
            class="flex flex-col gap-3 rounded-lg border border-cream/40 bg-moss p-6"
          >
            <span class="font-display text-2xl" aria-hidden="true">{{ stepNumber(index) }}</span>
            <component
              :is="(CARE_TIP_ICONS[tip.icon] ?? CARE_TIP_ICONS.leaf).component"
              class="size-7"
              aria-hidden="true"
            />
            <h2 class="text-xl text-current">{{ tip.title }}</h2>
            <p class="whitespace-pre-line">{{ tip.content }}</p>
          </li>
        </ol>
      </RequestState>
    </div>
  </section>
</template>
